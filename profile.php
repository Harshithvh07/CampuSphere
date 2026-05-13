<?php
require "config/database.php";
require "config/session.php";
requireLogin();

$user_id = $_GET['id'] ?? $_SESSION['user_id'];

/* Fetch current user data */
$stmt = $pdo->prepare("SELECT name, degree, batch_year, bio, profile_image, email FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) die("User not found");

$profile_image = $user['profile_image'] ?: "assets/images/default_.png";

define('BASE_URL', '/campus/');
$profile_img_full = (!empty($user['profile_image']))
    ? BASE_URL . ltrim($user['profile_image'], '/')
    : BASE_URL . 'assets/images/default_.png';

/* ── Extra stats queries ── */
$stmtClubs = $pdo->prepare("
    SELECT c.id, c.name FROM clubs c
    JOIN club_members cm ON cm.club_id = c.id
    WHERE cm.user_id = ? AND cm.status = 'approved'
");
$stmtClubs->execute([$user_id]);
$userClubs = $stmtClubs->fetchAll();

$stmtPosts = $pdo->prepare("
    SELECT p.id, p.content, p.created_at, p.is_anonymous,
           (SELECT COUNT(*) FROM post_likes  WHERE post_id = p.id) AS likes,
           (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) AS comments
    FROM posts p
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stmtPosts->execute([$user_id]);
$userPosts = $stmtPosts->fetchAll();

$stmtPostCount = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$stmtPostCount->execute([$user_id]);
$totalPosts = $stmtPostCount->fetchColumn();

$stmtLikes = $pdo->prepare("SELECT COUNT(*) FROM post_likes pl JOIN posts p ON p.id = pl.post_id WHERE p.user_id = ?");
$stmtLikes->execute([$user_id]);
$totalLikes = $stmtLikes->fetchColumn();

$totalClubs = count($userClubs);

/* Is this the logged-in user's own profile? */
$isOwnProfile = ($user_id == $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user['name']) ?> — CampuSphere</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,opsz,wght@0,9..144,700;0,9..144,900;1,9..144,700;1,9..144,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/profile.css">
</head>
<body>

<!-- ═══════════════════════ NAVBAR ═══════════════════════ -->
<header class="navbar">
    <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
    <div class="nav-right">
        <a href="dashboard.php" class="back-to-dash"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
        <a href="profile.php" class="profile-link">
            <img src="<?= htmlspecialchars($profile_img_full) ?>" alt="Profile" class="nav-profile-img">
            <?= strtoupper(htmlspecialchars($user['name'])) ?>
        </a>
        <a href="auth/logout.php" class="logout btn-logout">Logout</a>
    </div>
</header>

<!-- ═══════════════════════ PAGE BODY ═══════════════════════ -->
<div class="profile-page-body">

    <!-- ══════════════════════════════════════════════
         HERO: COVER + CARD
    ═══════════════════════════════════════════════ -->
    <div class="profile-hero">

        <!-- Cover Banner -->
        <div class="profile-cover">
            <div class="cover-dots">
                <div class="cover-dot"></div>
                <div class="cover-dot"></div>
                <div class="cover-dot"></div>
                <div class="cover-dot"></div>
                <div class="cover-dot"></div>
            </div>
            <?php if ($user['batch_year']): ?>
            <div class="cover-batch-chip">
                🎓 Batch of <?= htmlspecialchars($user['batch_year']) ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- White Card below cover -->
        <div class="profile-card">

            <!-- Avatar + Action Buttons row -->
            <div class="profile-avatar-area">
                <div class="profile-avatar-wrap">
                    <img
                        src="<?= htmlspecialchars($profile_img_full) ?>"
                        alt="<?= htmlspecialchars($user['name']) ?>"
                        class="profile-avatar"
                        onerror="this.src='<?= BASE_URL ?>assets/images/default_.png'">
                    <div class="avatar-status" title="Online"></div>
                </div>

                <div class="profile-actions">
                    <?php if ($isOwnProfile): ?>
                    <a href="profile_edit.php" class="btn-edit-profile">
                        ✏️ Edit Profile
                    </a>
                    <?php endif; ?>
                    <button class="btn-share-profile" onclick="shareProfile()">
                        🔗 Share Profile
                    </button>
                </div>
            </div>

            <!-- Name + Degree + Email + Bio -->
            <div class="profile-identity">
                <h1 class="profile-name"><?= htmlspecialchars($user['name']) ?></h1>

                <?php if ($user['degree']): ?>
                <div class="profile-degree-badge">
                    🎓 <?= htmlspecialchars($user['degree']) ?>
                </div>
                <?php endif; ?>

                <div class="profile-email-row">
                    <div class="email-icon">📧</div>
                    <?= htmlspecialchars($user['email']) ?>
                </div>

                <div class="profile-bio <?= empty($user['bio']) ? 'empty' : '' ?>">
                    <?= htmlspecialchars($user['bio'] ?: 'No bio added yet. Click Edit Profile to tell everyone about yourself!') ?>
                </div>
            </div>

        </div>
    </div>
    <!-- / HERO -->


    <!-- ══════════════════════════════════════════════
         INFO GRID
    ═══════════════════════════════════════════════ -->
    <div class="profile-body">

        <!-- ── Card 1: Academic Info ── -->
        <div class="info-card">
            <div class="info-card-header">
                <div class="info-card-icon">🏫</div>
                <div class="info-card-title">Academic Details</div>
            </div>

            <div class="info-row">
                <div class="info-row-icon">👤</div>
                <div class="info-row-content">
                    <div class="info-row-label">Full Name</div>
                    <div class="info-row-value"><?= htmlspecialchars($user['name']) ?></div>
                </div>
            </div>

            <div class="info-row">
                <div class="info-row-icon">📚</div>
                <div class="info-row-content">
                    <div class="info-row-label">Degree Programme</div>
                    <div class="info-row-value"><?= htmlspecialchars($user['degree'] ?: '—') ?></div>
                </div>
            </div>

            <div class="info-row">
                <div class="info-row-icon">📅</div>
                <div class="info-row-content">
                    <div class="info-row-label">Batch Year</div>
                    <div class="info-row-value"><?= htmlspecialchars($user['batch_year'] ?: '—') ?></div>
                </div>
            </div>

            <div class="info-row">
                <div class="info-row-icon">📧</div>
                <div class="info-row-content">
                    <div class="info-row-label">College Email</div>
                    <div class="info-row-value"><?= htmlspecialchars($user['email']) ?></div>
                </div>
            </div>
        </div>

        <!-- ── Card 2: Activity Stats ── -->
        <div class="activity-card">
            <div class="activity-header">
                <div class="info-card-icon" style="background:linear-gradient(135deg,#7C3AED,#a855f7)">⚡</div>
                <div class="activity-title">Campus Activity</div>
            </div>
            <div class="stat-grid">
                <div class="stat-pill">
                    <div class="sp-num"><?= $totalPosts ?></div>
                    <div class="sp-label">Posts</div>
                </div>
                <div class="stat-pill">
                    <div class="sp-num"><?= $totalLikes ?></div>
                    <div class="sp-label">Likes Got</div>
                </div>
                <div class="stat-pill">
                    <div class="sp-num"><?= $totalClubs ?></div>
                    <div class="sp-label">Clubs</div>
                </div>
            </div>
        </div>

        <!-- ── Card 3: Clubs ── -->
        <div class="clubs-card">
            <div class="clubs-header">
                <div class="info-card-icon" style="background:linear-gradient(135deg,#059669,#10B981)">🏛️</div>
                <div class="clubs-title">Clubs & Communities</div>
            </div>
            <?php if ($userClubs): ?>
            <div class="clubs-chips">
                <?php foreach ($userClubs as $club): ?>
                <a href="clubs/club.php?id=<?= $club['id'] ?>" class="club-chip">
                    <span class="club-chip-dot"></span>
                    <?= htmlspecialchars($club['name']) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="no-clubs-msg">✨ Not a member of any clubs yet.</p>
            <?php endif; ?>
        </div>

        <!-- ── Digital ID Card ── -->
        <div class="id-card-visual">
            <div class="id-card-visual-header">
                <div class="id-card-visual-title">
                    <div class="title-chip"></div>
                    Digital Campus ID
                </div>
            </div>

            <div class="digital-id">
                <div class="id-left">
                    <img
                        src="<?= htmlspecialchars($profile_img_full) ?>"
                        alt="ID Photo"
                        class="id-avatar"
                        onerror="this.src='<?= BASE_URL ?>assets/images/default_.png'">
                    <div class="id-college-badge">KJC</div>
                </div>

                <div class="id-right">
                    <div>
                        <div class="id-institution">Kristu Jayanti College · CampuSphere</div>
                        <div class="id-name"><?= htmlspecialchars($user['name']) ?></div>
                        <div class="id-degree"><?= htmlspecialchars($user['degree'] ?: 'Student') ?></div>

                        <div class="id-fields">
                            <div class="id-field">
                                <div class="id-field-label">Email</div>
                                <div class="id-field-value"><?= htmlspecialchars($user['email']) ?></div>
                            </div>
                            <div class="id-field">
                                <div class="id-field-label">Batch</div>
                                <div class="id-field-value"><?= htmlspecialchars($user['batch_year'] ?: '—') ?></div>
                            </div>
                            <div class="id-field">
                                <div class="id-field-label">Clubs</div>
                                <div class="id-field-value"><?= $totalClubs ?> joined</div>
                            </div>
                        </div>
                    </div>

                    <div class="id-bottom">
                        <div class="id-barcode">
                            <?php for ($i = 0; $i < 24; $i++): ?>
                            <div class="id-bar"></div>
                            <?php endfor; ?>
                        </div>
                        <div class="id-valid">
                            ID #<?= str_pad($user_id, 5, '0', STR_PAD_LEFT) ?>
                            <span>● ACTIVE</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Recent Posts ── -->
        <div class="posts-card">
            <div class="posts-header">
                <div class="posts-title">
                    <div class="posts-title-icon">📝</div>
                    Recent Posts
                </div>
                <a href="dashboard.php" class="view-all-link">View Feed →</a>
            </div>

            <?php if ($userPosts): ?>
            <div class="mini-posts">
                <?php foreach ($userPosts as $post): ?>
                <div class="mini-post">
                    <img
                        src="<?= htmlspecialchars($profile_img_full) ?>"
                        alt="Avatar"
                        class="mini-post-avatar"
                        onerror="this.src='<?= BASE_URL ?>assets/images/default_.png'">
                    <div class="mini-post-content">
                        <div class="mini-post-text">
                            <?= htmlspecialchars($post['is_anonymous'] ? 'Anonymous post' : $post['content']) ?>
                        </div>
                        <div class="mini-post-meta">
                            <span>❤️ <?= $post['likes'] ?></span>
                            <span>💬 <?= $post['comments'] ?></span>
                            <span>🕐 <?= date("d M Y", strtotime($post['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-posts-msg">
                <span class="no-posts-icon">🌱</span>
                No posts yet. Join a club and start sharing!
            </div>
            <?php endif; ?>
        </div>

    </div>
    <!-- / PROFILE BODY GRID -->

</div>
<!-- / PAGE BODY -->

<!-- Toast -->
<div class="profile-toast" id="profileToast">🔗 Profile link copied!</div>

<script>
function shareProfile() {
    const url = window.location.href;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => showToast('🔗 Profile link copied!'));
    } else {
        const t = document.createElement('textarea');
        t.value = url; document.body.appendChild(t);
        t.select(); document.execCommand('copy');
        document.body.removeChild(t);
        showToast('🔗 Profile link copied!');
    }
}

function showToast(msg) {
    const t = document.getElementById('profileToast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2800);
}
</script>

</body>
</html>