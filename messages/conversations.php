<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

/*
 * Returns ACCEPTED conversations (normal chats) AND BLOCKED ones
 * so the UI can render an unblock button for blocked users.
 * The 'type' field will be 'direct' for both; 'status' tells them apart.
 */
$stmt = $pdo->prepare("
    SELECT
        c.id,
        c.status,
        u.name,
        u.profile_image,
        (
            SELECT m2.message
            FROM messages m2
            WHERE m2.conversation_id = c.id
            ORDER BY m2.id DESC
            LIMIT 1
        ) AS last_message,
        (
            SELECT m3.media_type
            FROM messages m3
            WHERE m3.conversation_id = c.id
            ORDER BY m3.id DESC
            LIMIT 1
        ) AS last_media_type,
        (
            SELECT m4.created_at
            FROM messages m4
            WHERE m4.conversation_id = c.id
            ORDER BY m4.id DESC
            LIMIT 1
        ) AS last_at
    FROM conversations c
    JOIN users u
        ON u.id = IF(c.user_one = ?, c.user_two, c.user_one)
    WHERE (c.user_one = ? OR c.user_two = ?)
      AND c.status IN ('accepted', 'blocked')
    ORDER BY
        FIELD(c.status, 'accepted', 'blocked'),
        last_at DESC,
        c.id DESC
");
$stmt->execute([$user_id, $user_id, $user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$base = '/campus/';
echo json_encode(array_map(function($r) use ($base) {
    $preview = '';
    if ($r['last_message']) {
        $preview = mb_substr($r['last_message'], 0, 40) . (mb_strlen($r['last_message']) > 40 ? '…' : '');
    } elseif ($r['last_media_type'] === 'image') { $preview = '📷 Image';
    } elseif ($r['last_media_type'] === 'video') { $preview = '🎬 Video';
    } elseif ($r['last_media_type'] === 'audio') { $preview = '🎵 Audio'; }

    return [
        'id'            => (int)$r['id'],
        'title'         => $r['name'],
        'profile_image' => $r['profile_image']
            ? $base . ltrim($r['profile_image'], '/')
            : $base . 'assets/images/default_image.png',
        'last_message'  => $preview,
        'last_at'       => $r['last_at'],
        'status'        => $r['status'],   // 'accepted' | 'blocked'
        'type'          => 'direct',
    ];
}, $rows));