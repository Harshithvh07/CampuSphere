<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

if (!isset($_SESSION['user_id'])) {
    die("Login required");
}

$user_id = $_SESSION['user_id'];

/* Fetch only clubs user belongs to */
$stmt = $pdo->prepare("
    SELECT c.id, c.name
    FROM clubs c
    JOIN club_members m ON c.id = m.club_id
    WHERE m.user_id = ?
    AND m.status = 'approved'
    ORDER BY c.name
");
$stmt->execute([$user_id]);
$clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Event — CampuSphere</title>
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
        <a href="index.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            ← All Events
        </a>
        <a href="../dashboard.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            Dashboard
        </a>
    </div>
</header>

<!-- PAGE BODY -->
<div class="ev-page narrow">

    <!-- Hero -->
    <div class="ev-hero">
        <div class="ev-hero-content">
            <div class="ev-hero-eyebrow">Campus Events</div>
            <div class="ev-hero-title">✦ Request an Event</div>
            <div class="ev-hero-sub">
                Submit a request to host a club event — your admin will review it.
            </div>
        </div>
    </div>

    <?php if (empty($clubs)): ?>

        <div class="ev-no-clubs">
            <span class="ev-no-clubs-icon">🏛️</span>
            <p>You're not a member of any clubs yet. Join a club first to request an event.</p>
            <a href="../dashboard.php" class="ev-btn ev-btn-primary" style="margin-top:16px;display:inline-flex;">
                ← Back to Dashboard
            </a>
        </div>

    <?php else: ?>

        <div class="ev-form-card">
            <div class="ev-form-header">
                <div class="ev-form-header-icon">📋</div>
                <div>
                    <div class="ev-form-header-title">Event Request Form</div>
                    <div class="ev-form-header-sub">Fill in the details below — your club admin will approve or reject</div>
                </div>
            </div>

            <div class="ev-form-body">
                <!-- Backend unchanged: same action, same name attributes -->
                <form method="POST" action="submit_event_request.php">

                    <!-- Club -->
                    <div class="ev-field">
                        <label class="ev-label" for="club_id">
                            <span class="ev-label-icon">🏛️</span>
                            Select Club <span class="ev-required">*</span>
                        </label>
                        <select id="club_id" name="club_id" class="ev-select" required>
                            <option value="">— Choose a club —</option>
                            <?php foreach ($clubs as $club): ?>
                                <option value="<?= $club['id'] ?>">
                                    <?= htmlspecialchars($club['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Event Title -->
                    <div class="ev-field">
                        <label class="ev-label" for="title">
                            <span class="ev-label-icon">✏️</span>
                            Event Title <span class="ev-required">*</span>
                        </label>
                        <input
                            type="text" id="title" name="title"
                            class="ev-input"
                            placeholder="e.g. Annual Tech Hackathon"
                            required>
                    </div>

                    <!-- Description -->
                    <div class="ev-field">
                        <label class="ev-label" for="description">
                            <span class="ev-label-icon">📝</span>
                            Description <span class="ev-required">*</span>
                        </label>
                        <textarea
                            id="description" name="description"
                            class="ev-textarea"
                            placeholder="Describe what this event is about, what attendees will do, and why it matters…"
                            required></textarea>
                    </div>

                    <div class="ev-form-row">
                        <!-- Event Type -->
                        <div class="ev-field">
                            <label class="ev-label" for="event_type">
                                <span class="ev-label-icon">🏷️</span>
                                Event Type <span class="ev-required">*</span>
                            </label>
                            <select id="event_type" name="event_type" class="ev-select" required>
                                <option value="">Select type</option>
                                <option value="Workshop">Workshop</option>
                                <option value="Competition">Competition</option>
                                <option value="Seminar">Seminar</option>
                                <option value="Cultural">Cultural</option>
                                <option value="Sports">Sports</option>
                                <option value="Technical">Technical</option>
                            </select>
                        </div>

                        <!-- Badge -->
                        <div class="ev-field">
                            <label class="ev-label" for="badge">
                                <span class="ev-label-icon">🎖️</span>
                                Badge <span class="ev-required">*</span>
                            </label>
                            <select id="badge" name="badge" class="ev-select" required>
                                <option value="">Select badge</option>
                                <option value="Tech">Tech</option>
                                <option value="Cultural">Cultural</option>
                                <option value="Sports">Sports</option>
                                <option value="Management">Management</option>
                                <option value="Food">Food</option>
                                <option value="General">General</option>
                            </select>
                        </div>
                    </div>

                    <div class="ev-form-divider"></div>

                    <div class="ev-form-row">
                        <!-- Event Date -->
                        <div class="ev-field">
                            <label class="ev-label" for="event_date">
                                <span class="ev-label-icon">📅</span>
                                Event Date <span class="ev-required">*</span>
                            </label>
                            <input
                                type="date" id="event_date" name="event_date"
                                class="ev-input" required>
                        </div>

                        <!-- Venue -->
                        <div class="ev-field">
                            <label class="ev-label" for="venue">
                                <span class="ev-label-icon">📍</span>
                                Venue <span class="ev-required">*</span>
                            </label>
                            <input
                                type="text" id="venue" name="venue"
                                class="ev-input"
                                placeholder="e.g. Seminar Hall B"
                                required>
                        </div>
                    </div>

                    <div class="ev-form-row">
                        <!-- Start Time -->
                        <div class="ev-field">
                            <label class="ev-label" for="start_time">
                                <span class="ev-label-icon">⏰</span>
                                Start Time <span class="ev-required">*</span>
                            </label>
                            <input
                                type="time" id="start_time" name="start_time"
                                class="ev-input" required>
                        </div>

                        <!-- End Time -->
                        <div class="ev-field">
                            <label class="ev-label" for="end_time">
                                <span class="ev-label-icon">🏁</span>
                                End Time <span class="ev-required">*</span>
                            </label>
                            <input
                                type="time" id="end_time" name="end_time"
                                class="ev-input" required>
                        </div>
                    </div>

                    <!-- Max Participants -->
                    <div class="ev-field">
                        <label class="ev-label" for="max_participants">
                            <span class="ev-label-icon">👥</span>
                            Max Participants
                        </label>
                        <input
                            type="number" id="max_participants" name="max_participants"
                            class="ev-input"
                            placeholder="Leave blank for unlimited"
                            min="1">
                    </div>

                    <div class="ev-form-divider"></div>

                    <div class="ev-form-footer">
                        <span class="ev-form-footer-note">🔒 Your request will be reviewed by your club admin</span>
                        <button type="submit" class="ev-btn ev-btn-primary" style="padding:12px 30px;font-size:14.5px;">
                            Submit Request ✦
                        </button>
                    </div>

                </form>
            </div>
        </div>

    <?php endif; ?>

</div>

</body>
</html>