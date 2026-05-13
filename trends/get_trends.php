<?php
/* ================================================================
   CampuSphere — trends/get_trends.php
   Returns JSON: { clubs: [...], posts: [...], events: [...] }

   Access control:
   - Posts:  only from clubs where the logged-in user is an
             approved member (same rule as the main feed)
   - Clubs:  ranked by post activity this week (no created_at
             assumption on club_members table)
   - Events: public active events, sorted by registration count
================================================================ */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

requireLogin();

header('Content-Type: application/json');
header('Cache-Control: no-store');

$user_id = (int) $_SESSION['user_id'];

/* ── 1. TRENDING CLUBS ─────────────────────────────────────────
   Ranked by number of posts created in the last 7 days.
   This avoids any dependency on club_members.created_at.
   Falls back to total post count for clubs with no recent posts.
   Shows top 5. Also returns is_member for the current user.
────────────────────────────────────────────────────────────── */
$clubStmt = $pdo->prepare("
    SELECT
        c.id,
        c.name,
        c.description,
        COUNT(DISTINCT cm_all.user_id)                          AS total_members,
        COUNT(DISTINCT CASE
            WHEN p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            THEN p.id END)                                      AS posts_this_week,
        COUNT(DISTINCT p.id)                                    AS total_posts,
        MAX(CASE WHEN cm_me.user_id IS NOT NULL THEN 1 ELSE 0 END) AS is_member
    FROM clubs c
    LEFT JOIN club_members cm_all
        ON cm_all.club_id = c.id
       AND cm_all.status  = 'approved'
    LEFT JOIN posts p
        ON p.club_id = c.id
    LEFT JOIN club_members cm_me
        ON cm_me.club_id = c.id
       AND cm_me.user_id  = ?
       AND cm_me.status   = 'approved'
    GROUP BY c.id, c.name, c.description
    ORDER BY posts_this_week DESC, total_members DESC
    LIMIT 5
");
$clubStmt->execute([$user_id]);
$trendingClubs = $clubStmt->fetchAll(PDO::FETCH_ASSOC);

/* ── 2. TRENDING POSTS ─────────────────────────────────────────
   ACCESS CONTROL: only posts from clubs the user belongs to.
   Ranked by (likes × 2 + comments) in the last 7 days.
   Shows top 5.
────────────────────────────────────────────────────────────── */
$postStmt = $pdo->prepare("
    SELECT
        p.id,
        p.content,
        p.is_anonymous,
        p.created_at,
        u.name            AS author_name,
        u.profile_image   AS author_avatar,
        c.id              AS club_id,
        c.name            AS club_name,
        COUNT(DISTINCT pl.id) AS like_count,
        COUNT(DISTINCT pc.id) AS comment_count,
        (COUNT(DISTINCT pl.id) * 2 + COUNT(DISTINCT pc.id)) AS score
    FROM posts p
    JOIN clubs c
        ON c.id = p.club_id
    JOIN users u
        ON u.id = p.user_id
    /* Access control: current user must be an approved member */
    JOIN club_members cm
        ON cm.club_id = p.club_id
       AND cm.user_id = ?
       AND cm.status  = 'approved'
    LEFT JOIN post_likes    pl ON pl.post_id = p.id
    LEFT JOIN post_comments pc ON pc.post_id = p.id
    WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY p.id, p.content, p.is_anonymous, p.created_at,
             u.name, u.profile_image, c.id, c.name
    ORDER BY score DESC, p.created_at DESC
    LIMIT 5
");
$postStmt->execute([$user_id]);
$trendingPosts = $postStmt->fetchAll(PDO::FETCH_ASSOC);

/* ── 3. TRENDING EVENTS ────────────────────────────────────────
   Ranked by number of registrations (pending + accepted).
   Only active events on or after today.
   Shows top 4.
────────────────────────────────────────────────────────────── */
$eventStmt = $pdo->prepare("
    SELECT
        e.id,
        e.title,
        e.event_date,
        e.venue,
        e.event_type,
        e.badge,
        c.name       AS club_name,
        COUNT(er.id) AS reg_count
    FROM events e
    JOIN clubs c
        ON c.id = e.club_id
    LEFT JOIN event_registrations er
        ON er.event_id = e.id
       AND er.status IN ('pending', 'accepted')
    WHERE e.status     = 'active'
      AND e.event_date >= CURDATE()
    GROUP BY e.id, e.title, e.event_date, e.venue,
             e.event_type, e.badge, c.name
    ORDER BY reg_count DESC, e.event_date ASC
    LIMIT 4
");
$eventStmt->execute();
$trendingEvents = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

/* ── Normalise post data ── */
$baseUrl = '/campus/';
$trendingPosts = array_map(function ($p) use ($baseUrl) {
    $p['author_avatar'] = !empty($p['author_avatar'])
        ? $baseUrl . ltrim($p['author_avatar'], '/')
        : $baseUrl . 'assets/images/default_image.png';
    $p['preview'] = mb_substr(strip_tags($p['content']), 0, 80)
                  . (mb_strlen(strip_tags($p['content'])) > 80 ? '…' : '');
    return $p;
}, $trendingPosts);

echo json_encode([
    'clubs'  => array_values($trendingClubs),
    'posts'  => array_values($trendingPosts),
    'events' => array_values($trendingEvents),
], JSON_UNESCAPED_UNICODE);