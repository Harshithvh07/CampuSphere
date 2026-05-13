<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';
require_once __DIR__.'/helpers/event_permissions.php';

requireLogin();

$user_id = $_SESSION['user_id'];

/* Get events that belong to clubs where user is admin */
$stmt = $pdo->prepare("
    SELECT e.*, c.name AS club_name
    FROM events e
    JOIN clubs c ON e.club_id = c.id
    JOIN club_members m ON c.id = m.club_id
    WHERE m.user_id = ?
    AND m.role = 'admin'
    AND e.status = 'pending'
    ORDER BY e.created_at DESC
");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Event Requests — CampuSphere</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/events.css">
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
    <div class="nav-right">
        <a href="index.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            All Events
        </a>
        <a href="../dashboard.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            ← Dashboard
        </a>
    </div>
</header>

<!-- PAGE BODY -->
<div class="ev-page">

    <!-- Hero -->
    <div class="ev-hero">
        <div class="ev-hero-content">
            <div class="ev-hero-eyebrow">Admin Panel</div>
            <div class="ev-hero-title">⚙ Manage Event Requests</div>
            <div class="ev-hero-sub">
                <?= count($requests) ?> pending request<?= count($requests) != 1 ? 's' : '' ?> across your clubs
            </div>
        </div>
    </div>

    <!-- Requests list -->
    <?php if (empty($requests)): ?>

        <div class="ev-manage-empty">
            <span class="ev-manage-empty-icon">✅</span>
            <h3>All caught up!</h3>
            <p>No pending event requests for your clubs right now.</p>
        </div>

    <?php else: ?>

        <div class="ev-manage-grid">
            <?php foreach ($requests as $event): ?>

            <div class="ev-request-card" id="req-<?= $event['id'] ?>">
                <div class="ev-request-body">

                    <!-- Title + pending badge -->
                    <div class="ev-request-top">
                        <div class="ev-request-title">
                            <?= htmlspecialchars($event['title']) ?>
                        </div>
                        <div class="ev-pending-badge">
                            ⏳ Pending Review
                        </div>
                    </div>

                    <!-- Meta -->
                    <div class="ev-request-meta">
                        <span>🏛️ <?= htmlspecialchars($event['club_name']) ?></span>
                        <span>📅 <?= date('d M Y', strtotime($event['event_date'])) ?></span>
                        <span>⏰ <?= substr($event['start_time'], 0, 5) ?> – <?= substr($event['end_time'], 0, 5) ?></span>
                        <span>📍 <?= htmlspecialchars($event['venue']) ?></span>
                        <?php if (!empty($event['event_type'])): ?>
                        <span>🏷️ <?= htmlspecialchars($event['event_type']) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($event['description'])): ?>
                    <div style="
                        font-size:13.5px; color:var(--text-muted); line-height:1.55;
                        padding:10px 14px; background:var(--surface-2);
                        border:1px solid var(--border-soft); border-radius:var(--r-md);
                        margin-top:4px;
                    ">
                        <?= nl2br(htmlspecialchars(mb_substr($event['description'], 0, 200))) ?>
                        <?= mb_strlen($event['description']) > 200 ? '…' : '' ?>
                    </div>
                    <?php endif; ?>

                </div>

                <!-- Action footer -->
                <div class="ev-request-footer">
                    <!-- Backend unchanged: same form action, same name attributes -->
                    <form method="POST" action="approve_event.php" style="display:contents;">
                        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                        <button
                            name="action" value="approve"
                            class="ev-btn ev-btn-success ev-btn-sm"
                            onclick="return confirm('Approve this event request?')">
                            ✓ Approve
                        </button>
                        <button
                            name="action" value="reject"
                            class="ev-btn ev-btn-danger ev-btn-sm"
                            onclick="return confirm('Reject this event request?')">
                            ✕ Reject
                        </button>
                    </form>
                </div>
            </div>

            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

</body>
</html>