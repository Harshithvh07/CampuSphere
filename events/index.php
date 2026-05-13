<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$stmt = $pdo->query("
    SELECT e.*, c.name AS club_name
    FROM events e
    JOIN clubs c ON e.club_id = c.id
    WHERE e.status = 'active' AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC, e.start_time ASC
");

$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Events — CampuSphere</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/events.css">
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
    <div class="nav-right">
        <a href="../dashboard.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            ← Dashboard
        </a>
    </div>
</header>

<!-- PAGE BODY -->
<div class="ev-page">

    <!-- Hero Header -->
    <div class="ev-hero">
        <div class="ev-hero-content">
            <div class="ev-hero-eyebrow">CampuSphere</div>
            <div class="ev-hero-title">📅 Campus Events</div>
            <div class="ev-hero-sub">
                <?= count($events) ?> upcoming event<?= count($events) != 1 ? 's' : '' ?> across all clubs
            </div>
        </div>
        <div class="ev-hero-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="request_event.php" class="ev-btn ev-btn-white">
                    ✦ Request an Event
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Events List -->
    <?php if (empty($events)): ?>

        <div class="ev-empty">
            <span class="ev-empty-icon">🗓️</span>
            <h3>No upcoming events</h3>
            <p>Check back soon — events from your clubs will appear here.</p>
        </div>

    <?php else: ?>

        <div class="ev-grid">
            <?php foreach ($events as $event): ?>

            <div class="ev-card">
                <div class="ev-card-body">

                    <!-- Title + Badge -->
                    <div class="ev-card-top">
                        <div class="ev-card-title">
                            <?= htmlspecialchars($event['title']) ?>
                        </div>
                        <div class="ev-card-badge">
                            <?= htmlspecialchars($event['badge']) ?>
                        </div>
                    </div>

                    <!-- Meta: date, time, venue -->
                    <div class="ev-card-meta">
                        <span class="ev-meta-item">
                            <span class="meta-icon">📅</span>
                            <?= date('d M Y', strtotime($event['event_date'])) ?>
                        </span>
                        <span class="ev-meta-item">
                            <span class="meta-icon">⏰</span>
                            <?= substr($event['start_time'], 0, 5) ?> – <?= substr($event['end_time'], 0, 5) ?>
                        </span>
                        <span class="ev-meta-item">
                            <span class="meta-icon">📍</span>
                            <?= htmlspecialchars($event['venue']) ?>
                        </span>
                    </div>

                    <!-- Tags -->
                    <div class="ev-tags">
                        <span class="ev-tag ev-tag-club">
                            🏛️ <?= htmlspecialchars($event['club_name']) ?>
                        </span>
                        <span class="ev-tag ev-tag-type">
                            <?= htmlspecialchars($event['event_type']) ?>
                        </span>
                    </div>

                </div>

                <!-- Card footer -->
                <div class="ev-card-footer">
                    <a href="view_event.php?id=<?= $event['id'] ?>" class="ev-btn ev-btn-primary ev-btn-sm">
                        View Details →
                    </a>
                </div>
            </div>

            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

</body>
</html>