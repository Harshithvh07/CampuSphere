<?php
date_default_timezone_set("Asia/Kolkata");

require "config/database.php";
require "config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT name, email, degree, batch_year, profile_image
    FROM users
    WHERE id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) die("User not found");

define('BASE_URL', '/campus/');

$profile_img = (!empty($user['profile_image']))
    ? BASE_URL . ltrim($user['profile_image'], '/')
    : BASE_URL . 'assets/images/default_image.png';

// Time-based greeting
$hour = date("H");
if ($hour >= 5 && $hour < 12) {
    $timeGreeting = "Good morning";   $timeGreetingIcon = "☀️";
} elseif ($hour >= 12 && $hour < 17) {
    $timeGreeting = "Good afternoon"; $timeGreetingIcon = "🌤️";
} elseif ($hour >= 17 && $hour < 21) {
    $timeGreeting = "Good evening";   $timeGreetingIcon = "🌙";
} else {
    $timeGreeting = "Good night";     $timeGreetingIcon = "🌌";
}

// Fun lines
$funLines = [
    "😏 Back to CampuSphere because Instagram replies got a little too quiet?",
    "📚 Group study or soft-launching a crush today?",
    "Opened CampuSphere for clubs… stayed for the people 👀",
    "✨ Someone here might become your favourite distraction.",
    "Because campus life hits different when you know people 💫",
    "Your GPA can wait. Social life can't 😌",
    "That one person you keep bumping into? Yeah… maybe today 👀",
    "Back here because your situationship needs space? Respect 😶‍🌫️",
    "Attendance is temporary. Campus drama is forever 🎭",
    "You're not procrastinating — you're networking 😎",
    "Be honest… you came here to see who's active right now 👁️",
    "💬 Your next group chat might start today.",
    "Low battery, low motivation, still logged in 🔋 Classic.",
    "Here to join a club or accidentally join someone's life? 😏",
    "CampuSphere: where group projects *almost* turn into friendships 🤝",
    "You opened this app before replying to *that* message, didn't you? 😌",
    "Someone from your department is probably online 👀 Just saying.",
    "Back again? Campus boredom really said 'download feelings' 📲",
    "Study motivation loading… social curiosity already at 100% ⚡",
    "This app won't fix your love life, but it might make it interesting 😏",
    "Because stalking LinkedIn classmates felt too professional 💼",
    "😈 Your crush might not be here, but chaos definitely is.",
    "Group study today, emotional damage tomorrow 💀",
    "Campus life without knowing people is just buildings 🏢",
    "You're one club away from becoming socially active 🚀",
    "Not here for attendance. Definitely here for vibes ✨",
    "This app exists because WhatsApp groups are scary 😬",
    "You miss campus even when you're on campus 🤡 Weird.",
    "Joining clubs like: 'I'll just observe' 👀",
    "Back here because silence was getting loud 🔕",
    "That one notification you're hoping for? Same 📱",
    "CampuSphere — for when lectures end but stories don't 🌙",
    "You're not lost. You're just socially exploring 🧭",
    "Campus friendships start awkward. This helps 😌",
    "Someone just joined a club. Could be your type of chaos 🔥",
    "Scrolling here counts as social interaction 😭 Kinda.",
    "Because making friends after first year is hard 🫠",
    "You didn't open this accidentally. Admit it 😏",
    "Your next inside joke hasn't happened yet 🤭",
    "Here to look busy while avoiding eye contact on campus 🙃",
    "Low attendance, high social curiosity 📉📈",
    "Because campus life is better when shared 💛",
    "You're early. Or avoiding something 👀 Either way, welcome.",
    "CampuSphere understands your campus era ✨",
    "That 'I'll just check once' moment 😬",
    "Here before the next lecture ruins the mood ⏳",
    "Social battery low, curiosity high 🔋",
    "Not every connection needs a reason 🌱",
    "Campus life but with fewer awkward silences 😌"
];
$randomFunLine = $funLines[array_rand($funLines)];

// Stats
$stmtCC = $pdo->prepare("SELECT COUNT(*) FROM club_members WHERE user_id = ? AND status = 'approved'");
$stmtCC->execute([$user_id]); $clubCount = $stmtCC->fetchColumn();

$stmtPC = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$stmtPC->execute([$user_id]); $postCount = $stmtPC->fetchColumn();

$stmtLC = $pdo->prepare("SELECT COUNT(*) FROM post_likes pl JOIN posts p ON p.id = pl.post_id WHERE p.user_id = ?");
$stmtLC->execute([$user_id]); $likesReceived = $stmtLC->fetchColumn();

$stmtEC = $pdo->prepare("SELECT COUNT(*) FROM events WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmtEC->execute(); $upcomingEvents = $stmtEC->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampuSphere — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/posts.css">
    <link rel="stylesheet" href="assets/css/messages.css">
    <link rel="stylesheet" href="assets/css/events.css">
    <link rel="stylesheet" href="assets/css/trends.css">
</head>
<body>

<!-- ═══════════════════════════
     NAVBAR  (z-index: 200)
═══════════════════════════ -->
<header class="navbar">
    <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
    <div class="nav-right">
        <button id="themeToggleBtn" class="theme-toggle-btn" title="Toggle Dark/Light Mode">🌙</button>
        <a href="profile.php" class="profile-link">
            <img src="<?= htmlspecialchars($profile_img) ?>" alt="Profile" class="nav-profile-img">
            <?= strtoupper(htmlspecialchars($user['name'])) ?>
        </a>
        <a href="auth/logout.php" class="logout btn-logout">Logout</a>
    </div>
</header>

<!-- ══════════════════════════════════════════════════════════
     MESSAGES FAB  (z-index 150 — below navbar, fixed bottom-right)
══════════════════════════════════════════════════════════ -->
<button class="msg-btn" onclick="toggleMessages()">
    💬 Messages
    <span class="request-dot hidden-dot" id="msgRequestDot"></span>
</button>

<!-- ══════════════════════════════════════════════════════════
     MESSAGES PANEL  (z-index 180 — slides in from right, below navbar)

     NEW in v2:
       #chatHeader      → active conversation name + avatar + block/member buttons
       #mediaInput      → hidden file input (image/video/audio)
       #mediaPreview    → preview strip above input bar
       #recordBtn       → microphone button (toggleRecording())
       #groupModal      → create group / add member / member list modal
       groups supported → JS calls fetch_groups.php, fetch_group_messages.php, etc.
══════════════════════════════════════════════════════════ -->
<section id="messagesPanel" class="messages-wrapper hidden">

    <!-- ── Panel Header ── -->
    <div class="messages-header">
        <h2>💬 Messages</h2>
        <button class="close-btn" onclick="toggleMessages()">✕ Close</button>
    </div>

    <!-- ── Panel Body ── -->
    <div class="messages-container">
        <div class="messages-layout">

            <!-- LEFT: Search + Conversations + Groups list -->
            <div class="conversations-panel">

                <!-- Heading + New Group button -->
                <div class="conv-panel-top">
                    <h3>Chats</h3>
                    <button class="new-group-btn" onclick="showCreateGroup()" title="Create a new group chat">
                        ＋ Group
                    </button>
                </div>

                <input
                    type="text"
                    id="search"
                    class="user-search"
                    placeholder="🔍 Search people…"
                    autocomplete="off">

                <div id="searchResults" class="search-results"></div>
                <div id="conversations" class="conversations-list"></div>
            </div>

            <!-- CENTRE: Active chat window -->
            <div class="chat-panel">

                <!-- Chat header (name + avatar + actions) — hidden until chat opens -->
                <div id="chatHeader" class="chat-panel-header" style="display:none;"></div>

                <!-- Messages area -->
                <div id="messages" class="chat-messages">
                    <div class="msg-empty-state">
                        <div class="msg-empty-icon">💬</div>
                        <div class="msg-empty-title">Your messages</div>
                        <div class="msg-empty-sub">Search for someone or pick a chat to start messaging</div>
                    </div>
                </div>

                <!-- Media preview strip (shown when file is selected) -->
                <div id="mediaPreview" style="display:none;padding:6px 14px;background:var(--m-surface);border-top:1px solid var(--m-border);"></div>

                <!-- Input row -->
                <div class="chat-input">
                    <!-- Hidden file input — accepts image, video, audio -->
                    <input
                        type="file"
                        id="mediaInput"
                        style="display:none;"
                        accept="image/*,video/*,audio/*,.mp3,.ogg,.wav,.m4a,.aac,.opus,.webm">

                    <!-- Attachment button -->
                    <button
                        onclick="triggerMediaPicker()"
                        title="Attach image, video or audio"
                        class="chat-icon-btn" aria-label="Attach file">
                        <i class="fa-solid fa-paperclip"></i>
                    </button>

                    <!-- Audio record button -->
                    <button
                        id="recordBtn"
                        onclick="toggleRecording()"
                        title="Record voice message"
                        class="chat-icon-btn" aria-label="Record audio">
                        <i class="fa-solid fa-microphone"></i>
                    </button>

                    <!-- Text input -->
                    <input
                        type="text"
                        id="msg"
                        placeholder="Type a message…"
                        autocomplete="off"
                        style="flex:1;">

                    <!-- Send button -->
                    <button onclick="sendMsg()" class="chat-send-btn"><i class="fa-solid fa-paper-plane"></i></button>
                </div>
            </div>

            <!-- RIGHT: Message requests -->
            <div class="requests-panel">
                <h3>Requests</h3>
                <div id="requests"></div>
            </div>

        </div>
    </div>
</section>

<!-- Group modal (create / add member / member list) — JS fills innerHTML -->
<div id="groupModal" style="display:none;position:fixed;inset:0;z-index:500;align-items:center;justify-content:center;"></div>

<!-- Share modal -->
<div id="shareModal" style="display:none;position:fixed;inset:0;z-index:600;align-items:center;justify-content:center;">
    <div class="gm-overlay" onclick="closeShareModal()"></div>
    <div class="gm-card" style="width:380px;">
        <div class="gm-header">
            <h3>🔗 Share Post</h3>
            <button onclick="closeShareModal()" class="gm-close-btn">✕</button>
        </div>
        <div class="gm-body">
            <p style="font-size:13px; color:var(--text-muted); margin-bottom:12px;">Send to a chat or copy link.</p>
            <div style="display:flex; gap:8px; margin-bottom:16px;">
                <input id="shareUrl" readonly style="flex:1; padding:8px 12px; border:1px solid var(--border); border-radius:var(--r-md); background:var(--surface-2); color:var(--text); font-size:13px; outline:none;">
                <button onclick="copyShareUrl()" style="padding:8px 14px; border-radius:var(--r-md); background:var(--indigo); color:white; border:none; font-weight:700; cursor:pointer;">Copy</button>
            </div>
            <hr style="border:none; border-top:1px solid var(--border-soft); margin-bottom:12px;">
            <p style="font-size:12px; font-weight:800; color:var(--navy); margin-bottom:8px;">SEND IN MESSAGE</p>
            <div id="shareConversationsList" style="max-height:220px; overflow-y:auto; display:flex; flex-direction:column; gap:6px;">
            </div>
        </div>
    </div>
</div>

<!-- Report modal -->
<div id="reportModal" style="display:none;position:fixed;inset:0;z-index:600;align-items:center;justify-content:center;">
    <div class="gm-overlay" onclick="closeReportModal()"></div>
    <div class="gm-card" style="width:380px;">
        <div class="gm-header">
            <h3>🚩 Report Post</h3>
            <button onclick="closeReportModal()" class="gm-close-btn">✕</button>
        </div>
        <div class="gm-body">
            <p style="font-size:13px; color:var(--text-muted); margin-bottom:12px;">Why are you reporting this post?</p>
            <textarea id="reportReason" placeholder="Describe the issue..." style="width:100%; height:90px; padding:10px; border:1px solid var(--border); border-radius:var(--r-md); background:var(--surface-2); color:var(--text); font-family:inherit; outline:none; resize:vertical; margin-bottom:14px;"></textarea>
            <button onclick="submitReport()" id="reportSubmitBtn" style="width:100%; padding:10px; border-radius:var(--r-full); background:linear-gradient(135deg, var(--danger), #EF4444); color:white; border:none; font-weight:700; cursor:pointer; box-shadow:0 4px 14px rgba(220,38,38,0.3);">Submit Report</button>
        </div>
    </div>
</div>

<!-- ═══════════════════════════
     HERO WELCOME BANNER
═══════════════════════════ -->
<section class="welcome-hero">
    <div class="welcome-content">
        <div class="time-badge">
            <span class="time-icon"><?= $timeGreetingIcon ?></span>
            <?= $timeGreeting ?>, <?= strtoupper(htmlspecialchars($user['name'])) ?>
        </div>
        <h1 class="welcome-title">
            Welcome back to <span class="brand-name">CampuSphere</span>
        </h1>
        <p class="welcome-sub">Your campus, your people, your space.</p>
        <div class="welcome-fun-line">
            <span>✦</span>
            <?= htmlspecialchars($randomFunLine) ?>
        </div>
    </div>
    <div class="welcome-deco">
        <div class="deco-circles">
            <div class="deco-ring"></div>
            <div class="deco-ring"></div>
            <div class="deco-ring"></div>
            <div class="deco-center">🎓</div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════
     STATS ROW
═══════════════════════════ -->
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon">🏛️</div>
        <div class="stat-info">
            <div class="stat-num"><?= $clubCount ?></div>
            <div class="stat-label">Clubs Joined</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📝</div>
        <div class="stat-info">
            <div class="stat-num"><?= $postCount ?></div>
            <div class="stat-label">Posts Created</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">❤️</div>
        <div class="stat-info">
            <div class="stat-num"><?= $likesReceived ?></div>
            <div class="stat-label">Likes Received</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-info">
            <div class="stat-num"><?= $upcomingEvents ?></div>
            <div class="stat-label">Recent Events</div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════
     2-COLUMN DASHBOARD BODY
═══════════════════════════ -->
<div class="dashboard-body">

    <!-- ══════════════════════════════════════
         CENTER FEED
    ═══════════════════════════════════════ -->
    <main class="center-feed">

        <div class="feed-heading">
            <div class="feed-heading-left">
                <div class="feed-accent-bar"></div>
                <h2>Club Feed</h2>
            </div>
        </div>

        <?php
        require_once "posts/helpers.php";
        $stmt = $pdo->prepare("
            SELECT c.id, c.name
            FROM clubs c
            JOIN club_members cm ON cm.club_id = c.id
            WHERE cm.user_id = ? AND cm.status = 'approved'
        ");
        $stmt->execute([$user_id]);
        $userClubs = $stmt->fetchAll();
        ?>

        <!-- CREATE POST CARD -->
        <div class="create-post-card" id="createPostCard">

            <div class="create-post-top" id="createPostTop">
                <img src="<?= htmlspecialchars($profile_img) ?>" alt="You" class="create-post-avatar">
                <button
                    type="button"
                    class="create-post-prompt"
                    onclick="openCreatePost()"
                    id="createPostPromptBtn">
                    What's on your mind, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>? <i class="fa-regular fa-pen-to-square" style="margin-left:6px;opacity:0.5;"></i>
                </button>
            </div>

            <form id="createPostForm" class="create-post-form" enctype="multipart/form-data">

                <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
                    <img src="<?= htmlspecialchars($profile_img) ?>" alt="You" class="create-post-avatar">
                    <div>
                        <div style="font-weight:700;font-size:14px;color:var(--navy);"><?= htmlspecialchars($user['name']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);">Posting to club feed</div>
                    </div>
                </div>

                <textarea name="content" rows="3" placeholder="Share something with your club..."></textarea>

                <div class="create-post-row">
                    <select name="club_id" required>
                        <option value="">📌 Select a Club</option>
                        <?php foreach ($userClubs as $club): ?>
                            <option value="<?= $club['id'] ?>"><?= htmlspecialchars($club['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="media_type" id="mediaTypeSelect">
                        <option value="text">📄 Text only</option>
                        <option value="image">🖼️ Image</option>
                        <option value="video">🎬 Video</option>
                    </select>
                </div>

                <div id="mediaFileRow" style="display:none;">
                    <input type="file" name="media" id="mediaFileInput">
                </div>

                <div class="create-post-footer">
                    <label class="anon-label">
                        <input type="checkbox" name="is_anonymous"> <i class="fa-solid fa-mask" style="font-size:13px;"></i> Post anonymously
                    </label>
                    <p id="postMsg"></p>
                    <div style="display:flex;gap:8px;">
                        <button type="button" class="post-cancel-btn" onclick="closeCreatePost()">Cancel</button>
                        <button type="submit" class="post-submit-btn"><i class="fa-solid fa-paper-plane"></i> Post to Feed</button>
                    </div>
                </div>
            </form>
        </div>

        <?php
        $clubIds = getUserClubIds($pdo, $user_id);

        if ($clubIds):
            $placeholders = implode(',', array_fill(0, count($clubIds), '?'));
            $stmt = $pdo->prepare("
                SELECT
                    p.*,
                    u.name          AS user_name,
                    u.profile_image AS user_avatar,
                    (SELECT COUNT(*) FROM post_likes    WHERE post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) AS comments
                FROM posts p
                JOIN users u ON u.id = p.user_id
                WHERE p.club_id IN ($placeholders)
                ORDER BY p.created_at DESC
            ");
            $stmt->execute($clubIds);
            $posts = $stmt->fetchAll();
        ?>

        <?php foreach ($posts as $post):
            $avatarSrc = (!empty($post['user_avatar']))
                ? BASE_URL . ltrim($post['user_avatar'], '/')
                : BASE_URL . 'assets/images/default_image.png';
        ?>

        <div class="post-card" id="post-<?= $post['id'] ?>">
            <div class="post-inner">

                <div class="post-header">
                    <?php if ($post['is_anonymous']): ?>
                        <div class="post-avatar-anon"><i class="fa-solid fa-mask"></i></div>
                    <?php else: ?>
                        <img
                            src="<?= htmlspecialchars($avatarSrc) ?>"
                            alt="<?= htmlspecialchars($post['user_name']) ?>"
                            class="post-avatar"
                            onerror="this.src='<?= BASE_URL ?>assets/images/default_image.png'">
                    <?php endif; ?>

                    <div class="post-meta">
                        <span class="post-user">
                            <?= $post['is_anonymous'] ? "Anonymous" : htmlspecialchars($post['user_name']) ?>
                        </span>
                        <span class="post-time">
                            <?= date("d M Y · h:i A", strtotime($post['created_at'])) ?>
                        </span>
                    </div>

                    <span class="post-badge"><i class="fa-solid fa-thumbtack" style="font-size:10px;"></i> Club Post</span>
                </div>

                <div class="post-content">
                    <?= nl2br(htmlspecialchars($post['content'])) ?>
                </div>

                <?php if ($post['media_path']): ?>
                    <div class="post-media">
                        <?php if ($post['media_type'] === 'image'): ?>
                            <img src="<?= htmlspecialchars($post['media_path']) ?>" alt="Post image">
                        <?php elseif ($post['media_type'] === 'video'): ?>
                            <video controls>
                                <source src="<?= htmlspecialchars($post['media_path']) ?>">
                            </video>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="post-actions">

                    <button class="action-btn like-btn" onclick="likePost(<?= $post['id'] ?>)">
                        <i class="fa-regular fa-heart like-icon"></i>
                        <span id="like-count-<?= $post['id'] ?>"><?= $post['likes'] ?></span>
                    </button>

                    <button class="action-btn comment-btn" onclick="toggleComments(<?= $post['id'] ?>)">
                        <i class="fa-regular fa-comment comment-icon"></i>
                        <span><?= $post['comments'] ?></span>
                    </button>

                    <button class="action-btn share-btn" onclick="sharePost(<?= $post['id'] ?>)">
                        <i class="fa-solid fa-share-nodes share-icon"></i>
                        Share
                    </button>

                    <?php if ($post['user_id'] != $user_id): ?>
                        <button class="action-btn report-btn" onclick="reportPost(<?= $post['id'] ?>)">
                            <i class="fa-solid fa-flag"></i> Report
                        </button>
                    <?php endif; ?>

                    <?php if ($post['user_id'] == $user_id): ?>
                        <button class="action-btn del-btn" onclick="deletePost(<?= $post['id'] ?>)">
                            <i class="fa-regular fa-trash-can"></i> Delete
                        </button>
                    <?php endif; ?>

                </div>
            </div>

            <div class="comments-section">
                <div id="comments-<?= $post['id'] ?>" class="comments-list"></div>

                <form class="comment-form" onsubmit="submitComment(event, <?= $post['id'] ?>)">
                    <img
                        src="<?= htmlspecialchars($profile_img) ?>"
                        alt="You"
                        class="comment-input-avatar"
                        onerror="this.src='<?= BASE_URL ?>assets/images/default_image.png'">
                    <div class="comment-input-wrap">
                        <input name="comment" placeholder="Write a comment..." required>
                        <button type="submit" class="comment-send-btn" title="Post comment"><i class="fa-solid fa-paper-plane"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <?php endforeach; ?>

        <?php else: ?>
            <div class="feed-empty">
                <div class="feed-empty-icon"><i class="fa-solid fa-seedling" style="font-size:48px;color:var(--indigo);"></i></div>
                <p>Join a club to see posts in your feed</p>
                <small>Discover clubs using the panel on the right →</small>
            </div>
        <?php endif; ?>

    </main>

    <!-- ── RIGHT SIDEBAR (consolidated) ── -->
    <aside class="sidebar-right">

        <!-- Upcoming Events -->
        <div class="panel-card">
            <div class="panel-card-header">
                <h3 class="panel-card-title">
                    <span class="title-icon"><i class="fa-regular fa-calendar"></i></span>
                    Upcoming Events
                </h3>
                <a href="events/index.php" class="link-btn">View All</a>
            </div>
            <div id="eventsList" class="events-list">
                <p class="muted">Loading events...</p>
            </div>
        </div>
        <a href="events/manage_event_requests.php" class="manage-event-btn">
            <i class="fa-solid fa-gear"></i> Manage Event Requests
        </a>

        <!-- Campus Trends -->
        <div class="tr-card">
            <div class="tr-header">
                <div class="tr-header-left">
                    <span class="tr-header-icon"><i class="fa-solid fa-fire-flame-curved"></i></span>
                    <span class="tr-header-title">Campus Trends</span>
                </div>
                <span class="tr-header-badge">Live</span>
            </div>
            <div class="tr-tabs" role="tablist">
                <button class="tr-tab active" data-tab="clubs" role="tab"><i class="fa-solid fa-building-columns"></i> Clubs</button>
                <button class="tr-tab"        data-tab="posts" role="tab"><i class="fa-regular fa-file-lines"></i> Posts</button>
                <button class="tr-tab"        data-tab="events" role="tab"><i class="fa-regular fa-calendar-check"></i> Events</button>
            </div>
            <div class="tr-body">
                <div class="tr-section active" data-section="clubs" id="trClubs">
                    <div class="tr-skeleton">
                        <div class="tr-skeleton-row med"></div>
                        <div class="tr-skeleton-row short"></div>
                        <div class="tr-skeleton-row med"></div>
                    </div>
                </div>
                <div class="tr-section" data-section="posts" id="trPosts">
                    <div class="tr-skeleton">
                        <div class="tr-skeleton-row med"></div>
                        <div class="tr-skeleton-row short"></div>
                    </div>
                </div>
                <div class="tr-section" data-section="events" id="trEvents">
                    <div class="tr-skeleton">
                        <div class="tr-skeleton-row med"></div>
                        <div class="tr-skeleton-row short"></div>
                    </div>
                </div>
            </div>
            <div class="tr-refresh-row">
                <button class="tr-refresh-btn" title="Refresh trends">
                    <span class="tr-spin">↺</span> Refresh
                </button>
            </div>
        </div>

        <!-- Create a Club -->
        <div class="panel-card">
            <div class="panel-card-header">
                <h3 class="panel-card-title">
                    <span class="title-icon"><i class="fa-solid fa-plus"></i></span>
                    Create a Club
                </h3>
            </div>
            <form id="createClubForm">
                <input name="name" placeholder="Club name..." required>
                <input name="description" placeholder="Short description...">
                <button type="submit" style="width:100%;margin-top:6px;"><i class="fa-solid fa-rocket"></i> Create Club</button>
                <p id="createClubMsg" class="muted" style="margin-top:6px;"></p>
            </form>
        </div>

        <!-- My Clubs -->
        <div class="panel-card">
            <div class="panel-card-header">
                <h3 class="panel-card-title collapsible" onclick="toggleSection('myClubsList')">
                    <span class="title-icon"><i class="fa-solid fa-building-columns"></i></span>
                    My Clubs <i class="fa-solid fa-chevron-down" style="font-size:10px;margin-left:4px;"></i>
                </h3>
            </div>
            <div id="myClubsList" class="collapsible-content">
                <?php
                $stmt = $pdo->prepare("
                    SELECT c.id, c.name, c.description, c.image
                    FROM clubs c
                    JOIN club_members cm ON cm.club_id = c.id
                    WHERE cm.user_id = ? AND cm.status = 'approved'
                ");
                $stmt->execute([$user_id]);
                $clubs = $stmt->fetchAll();
                if ($clubs) {
                    foreach ($clubs as $club) { 
                        $club_img = (!empty($club['image'])) ? BASE_URL . ltrim($club['image'], '/') : BASE_URL . 'assets/images/default_image.png';
                        ?>
                        <div class="club-item">
                            <a href="clubs/club.php?id=<?= $club['id'] ?>" class="club-link" style="display:flex; gap:10px; align-items:center;">
                                <img src="<?= htmlspecialchars($club_img) ?>" alt="Club Image" style="width:36px; height:36px; border-radius:50%; object-fit:cover; border: 1.5px solid var(--lavender-mid);">
                                <div>
                                    <h4><?= htmlspecialchars($club['name']) ?></h4>
                                    <p><?= htmlspecialchars($club['description']) ?></p>
                                </div>
                            </a>
                        </div>
                    <?php }
                } else {
                    echo "<p class='muted'>No clubs joined yet.</p>";
                }
                ?>
            </div>
        </div>

        <!-- Discover Clubs -->
        <div class="panel-card">
            <div class="panel-card-header">
                <h3 class="panel-card-title">
                    <span class="title-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    Discover Clubs
                </h3>
            </div>
            <div class="search-box">
                <input id="clubSearch" placeholder="Search clubs...">
                <button type="button" onclick="searchClubs()"><i class="fa-solid fa-search"></i></button>
            </div>
            <div id="clubSearchResults" style="margin-top:10px;"></div>
        </div>

        <!-- Pending Requests -->
        <div class="panel-card">
            <div class="panel-card-header">
                <h3 class="panel-card-title">
                    <span class="title-icon"><i class="fa-solid fa-hourglass-half"></i></span>
                    Pending Requests
                    <span id="requestDot" class="hidden-dot" style="color:#EF4444;font-size:14px;margin-left:2px;">●</span>
                </h3>
            </div>
            <div id="pendingRequests">
                <?php
                $stmt = $pdo->prepare("
                    SELECT cm.id, u.name, c.name AS club
                    FROM club_members cm
                    JOIN users u ON u.id = cm.user_id
                    JOIN clubs c ON c.id = cm.club_id
                    WHERE cm.status='pending' AND c.created_by=?
                ");
                $stmt->execute([$user_id]);
                $pending = $stmt->fetchAll();
                if ($pending) {
                    foreach ($pending as $p) { ?>
                        <div class="request-row" id="req-<?= $p['id'] ?>">
                            <span class="request-text"><?= htmlspecialchars($p['name']) ?> → <?= htmlspecialchars($p['club']) ?></span>
                            <div class="request-actions">
                                <button class="success" onclick="handleRequest(<?= $p['id'] ?>,'approved')"><i class="fa-solid fa-check"></i></button>
                                <button class="danger"  onclick="handleRequest(<?= $p['id'] ?>,'rejected')"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                    <?php }
                    if (count($pending) > 0)
                        echo "<script>document.getElementById('requestDot').classList.remove('hidden-dot');</script>";
                } else {
                    echo "<p class='muted'>No pending requests.</p>";
                }
                ?>
            </div>
        </div>

    </aside>
</div><!-- .dashboard-body -->

<!-- Share toast notification -->
<div class="share-toast" id="shareToast"><i class="fa-solid fa-link"></i> Link copied to clipboard!</div>
<script>
const CURRENT_USER_ID = <?= $_SESSION['user_id'] ?>;

// Dark/Light Mode Toggle Logic
const themeBtn = document.getElementById('themeToggleBtn');
if (localStorage.getItem('theme') === 'dark') {
    document.body.classList.add('dark-mode');
    if(themeBtn) themeBtn.textContent = '☀️';
}
if(themeBtn) {
    themeBtn.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('theme', 'dark');
            themeBtn.textContent = '☀️';
        } else {
            localStorage.setItem('theme', 'light');
            themeBtn.textContent = '🌙';
        }
    });
}

function openCreatePost() {
    const form = document.getElementById('createPostForm');
    const top  = document.getElementById('createPostTop');
    form.classList.add('open');
    top.style.display = 'none';
}

function closeCreatePost() {
    const form = document.getElementById('createPostForm');
    const top  = document.getElementById('createPostTop');
    form.classList.remove('open');
    top.style.display = 'flex';
    form.reset();
    document.getElementById('postMsg').textContent = '';
    document.getElementById('mediaFileRow').style.display = 'none';
}

// Media type toggle — hide file input for text-only
document.getElementById('mediaTypeSelect')?.addEventListener('change', function() {
    const row = document.getElementById('mediaFileRow');
    row.style.display = this.value === 'text' ? 'none' : 'block';
});

function showShareToast(msg) {
    const t = document.getElementById('shareToast');
    if (msg) t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2800);
}
</script>

<script src="assets/js/clubs.js"></script>
<script src="assets/js/posts.js"></script>
<script src="assets/js/messages.js"></script>
<script src="assets/js/events.js"></script>
<script src="assets/js/trends.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@twemoji/api@latest/dist/twemoji.min.js" crossorigin="anonymous"></script>
<script>if(typeof twemoji!=='undefined') twemoji.parse(document.body,{folder:'svg',ext:'.svg'});</script>

</body>
</html>
