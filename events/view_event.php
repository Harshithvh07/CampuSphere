<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

if (!isset($_GET['id'])) { echo "Event not found"; exit; }

$event_id = (int) $_GET['id'];
$user_id  = $_SESSION['user_id'] ?? null;

$stmt = $pdo->prepare("
    SELECT e.*, c.name AS club_name
    FROM events e
    JOIN clubs c ON e.club_id = c.id
    WHERE e.id = ?
");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if (!$event) { echo "Event not found"; exit; }

/* ── Is current user the event host (creator)? ── */
$isHost = $user_id && ((int)$event['created_by'] === (int)$user_id);

/* ── Registration count ── */
$countStmt = $pdo->prepare("
    SELECT COUNT(*) FROM event_registrations
    WHERE event_id = ? AND status IN ('pending','accepted')
");
$countStmt->execute([$event_id]);
$regCount = (int) $countStmt->fetchColumn();

$maxCap  = !empty($event['max_participants']) ? (int)$event['max_participants'] : null;
$isFull  = $maxCap !== null && $regCount >= $maxCap;
$fillPct = $maxCap ? min(100, round($regCount / $maxCap * 100)) : 0;

/* ── Current user's registration status (skip for host — they're always in) ── */
$userStatus = null;
if ($user_id && !$isHost) {
    $usStmt = $pdo->prepare(
        "SELECT status FROM event_registrations WHERE event_id = ? AND user_id = ?"
    );
    $usStmt->execute([$event_id, $user_id]);
    $userStatus = $usStmt->fetchColumn() ?: null;
}

/* ── Is current user a club admin? (show Registrations link) ── */
$isAdmin = false;
if ($user_id) {
    $adminStmt = $pdo->prepare("
        SELECT 1 FROM club_members
        WHERE club_id = ? AND user_id = ? AND role = 'admin' AND status = 'approved'
    ");
    $adminStmt->execute([$event['club_id'], $user_id]);
    $isAdmin = (bool) $adminStmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($event['title']) ?> — CampuSphere</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/events.css">
</head>
<body>

<header class="navbar">
    <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
    <div class="nav-right">
        <a href="index.php"        class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">← All Events</a>
        <a href="../dashboard.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">Dashboard</a>
    </div>
</header>

<div class="ev-page">

    <!-- Hero -->
    <div class="ev-hero">
        <div class="ev-hero-content">
            <div class="ev-hero-eyebrow"><?= htmlspecialchars($event['club_name']) ?></div>
            <div class="ev-hero-title">🎉 <?= htmlspecialchars($event['title']) ?></div>
            <div class="ev-hero-sub">
                <?= date('l, d F Y', strtotime($event['event_date'])) ?> &nbsp;·&nbsp;
                <?= date("g:i A", strtotime($event['start_time'])) ?> – <?= date("g:i A", strtotime($event['end_time'])) ?>
            </div>
        </div>
        <div class="ev-hero-actions">
            <?php if ($isHost): ?>
                <!-- Host badge — no register button, they organised this -->
                <div class="ev-btn ev-btn-host">🎤 You're the Host</div>
            <?php elseif ($isFull): ?>
                <div class="ev-btn ev-btn-full" style="cursor:not-allowed;">🔒 Registration Closed</div>
            <?php elseif ($userStatus === 'pending'): ?>
                <div class="ev-btn ev-btn-registered">⏳ Pending Approval</div>
            <?php elseif ($userStatus === 'accepted'): ?>
                <div class="ev-btn ev-btn-registered" style="background:rgba(5,150,105,0.25);border-color:rgba(167,243,208,0.5);">✅ You're Registered</div>
            <?php elseif ($user_id): ?>
                <button class="ev-btn ev-btn-white" id="heroRegBtn" onclick="doRegister(<?= $event['id'] ?>)">
                    ✦ Register Now
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Two-column layout -->
    <div class="ev-view-grid">

        <!-- LEFT: Detail card -->
        <div class="ev-detail-card">
            <div class="ev-detail-header">
                <div class="ev-tags" style="margin-bottom:14px;">
                    <span class="ev-tag ev-tag-club">🏛️ <?= htmlspecialchars($event['club_name']) ?></span>
                    <span class="ev-tag ev-tag-type"><?= htmlspecialchars($event['event_type']) ?></span>
                    <span class="ev-tag ev-tag-badge"><?= htmlspecialchars($event['badge']) ?></span>
                </div>
                <div class="ev-detail-title"><?= htmlspecialchars($event['title']) ?></div>
            </div>

            <?php if (!empty($event['description'])): ?>
            <div class="ev-detail-body">
                <div class="ev-detail-desc-label">About this event</div>
                <div class="ev-detail-desc"><?= nl2br(htmlspecialchars($event['description'])) ?></div>
            </div>
            <?php endif; ?>

            <!-- Admin link: shown for any club admin of this club -->
            <?php if ($isAdmin || $isHost): ?>
            <div style="padding:16px 28px 20px;border-top:1px solid var(--border-soft);">
                <a href="event_registrations.php?id=<?= $event['id'] ?>" class="ev-btn ev-btn-primary ev-btn-sm">
                    👥 View All Registrations →
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Info sidebar -->
        <div>
            <div class="ev-info-card">
                <div class="ev-info-card-header">
                    <span style="font-size:16px;">📋</span>
                    <div class="ev-info-card-title">Event Details</div>
                </div>
                <div class="ev-info-rows">

                    <div class="ev-info-row">
                        <div class="ev-info-row-icon">📅</div>
                        <div class="ev-info-row-content">
                            <div class="ev-info-row-label">Date</div>
                            <div class="ev-info-row-value"><?= date("F j, Y", strtotime($event['event_date'])) ?></div>
                        </div>
                    </div>

                    <div class="ev-info-row">
                        <div class="ev-info-row-icon">⏰</div>
                        <div class="ev-info-row-content">
                            <div class="ev-info-row-label">Time</div>
                            <div class="ev-info-row-value">
                                <?= date("g:i A", strtotime($event['start_time'])) ?> –
                                <?= date("g:i A", strtotime($event['end_time'])) ?>
                            </div>
                        </div>
                    </div>

                    <div class="ev-info-row">
                        <div class="ev-info-row-icon">📍</div>
                        <div class="ev-info-row-content">
                            <div class="ev-info-row-label">Venue</div>
                            <div class="ev-info-row-value"><?= htmlspecialchars($event['venue']) ?></div>
                        </div>
                    </div>

                    <div class="ev-info-row">
                        <div class="ev-info-row-icon">🏛️</div>
                        <div class="ev-info-row-content">
                            <div class="ev-info-row-label">Organised by</div>
                            <div class="ev-info-row-value"><?= htmlspecialchars($event['club_name']) ?></div>
                        </div>
                    </div>

                    <div class="ev-info-row">
                        <div class="ev-info-row-icon">🏷️</div>
                        <div class="ev-info-row-content">
                            <div class="ev-info-row-label">Type</div>
                            <div class="ev-info-row-value"><?= htmlspecialchars($event['event_type']) ?></div>
                        </div>
                    </div>

                    <?php if ($maxCap): ?>
                    <div class="ev-info-row">
                        <div class="ev-info-row-icon">👥</div>
                        <div class="ev-info-row-content">
                            <div class="ev-info-row-label">Capacity</div>
                            <div class="ev-info-row-value" id="capText">
                                <?= $regCount ?> / <?= $maxCap ?> registered
                            </div>
                            <div class="ev-cap-bar-wrap">
                                <div class="ev-cap-bar-track">
                                    <div class="ev-cap-bar-fill <?= $isFull ? 'full' : ($fillPct >= 80 ? 'near' : '') ?>"
                                         style="width:<?= $fillPct ?>%" id="capBar"></div>
                                </div>
                                <span class="ev-cap-pct" id="capPct"><?= $fillPct ?>%</span>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Sidebar action: host sees manage panel link, others see register/status -->
            <div style="margin-top:14px;" id="sidebarAction">
                <?php if ($isHost): ?>
                    <!-- Host: no register button, link straight to manage registrations -->
                    <a href="event_registrations.php?id=<?= $event['id'] ?>"
                       class="ev-btn ev-btn-primary ev-full-block" style="padding:13px;justify-content:center;">
                        👥 Manage Registrations
                    </a>
                <?php elseif ($isFull): ?>
                    <div class="ev-btn ev-btn-full ev-full-block" style="cursor:not-allowed;">🔒 Registration Closed</div>
                <?php elseif ($userStatus === 'pending'): ?>
                    <div class="ev-registered-notice pending">
                        <span class="reg-notice-icon">⏳</span>
                        <div><strong>Registration Pending</strong><p>Your request is awaiting the host's approval.</p></div>
                    </div>
                <?php elseif ($userStatus === 'accepted'): ?>
                    <div class="ev-registered-notice accepted">
                        <span class="reg-notice-icon">✅</span>
                        <div><strong>You're Registered!</strong><p>Your spot is confirmed for this event.</p></div>
                    </div>
                <?php elseif ($user_id): ?>
                    <button id="sidebarRegBtn" onclick="doRegister(<?= $event['id'] ?>)"
                            class="ev-btn ev-btn-primary ev-full-block" style="padding:13px;">
                        ✦ Register for this Event
                    </button>
                <?php else: ?>
                    <a href="../index.php" class="ev-btn ev-btn-ghost ev-full-block"
                       style="padding:13px;justify-content:center;">Login to Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div id="evPopup" class="ev-popup"></div>

<script>
const MAX_CAP  = <?= $maxCap ?? 'null' ?>;
let   regCount = <?= $regCount ?>;
const IS_HOST  = <?= $isHost ? 'true' : 'false' ?>;

function doRegister(eventId) {
    if (IS_HOST) return; /* host can never click this — guard just in case */

    const btns = ['heroRegBtn','sidebarRegBtn'].map(id => document.getElementById(id)).filter(Boolean);
    btns.forEach(b => { b.disabled = true; b.textContent = '⏳ Registering…'; });

    fetch("register_event.php?id=" + eventId)
        .then(r => r.text())
        .then(msg => {
            msg = msg.trim();
            const isError = /already|error|not|denied|capacity|maximum|host/i.test(msg);

            showPopup(msg, isError ? 'danger' : 'success');

            if (!isError) {
                /* Swap button states to "pending" */
                btns.forEach(b => {
                    b.disabled = true;
                    b.textContent = '⏳ Pending Approval';
                    b.className = b.className
                        .replace('ev-btn-white','').replace('ev-btn-primary','')
                        + ' ev-btn-registered';
                    b.style.cursor = 'default';
                });

                /* Swap sidebar to pending notice */
                const sa = document.getElementById('sidebarAction');
                if (sa) {
                    sa.innerHTML = `<div class="ev-registered-notice pending">
                        <span class="reg-notice-icon">⏳</span>
                        <div><strong>Registration Pending</strong>
                        <p>Your request is awaiting the host's approval.</p></div>
                    </div>`;
                }

                /* Update capacity bar */
                if (MAX_CAP) {
                    regCount++;
                    const pct   = Math.min(100, Math.round(regCount / MAX_CAP * 100));
                    const bar   = document.getElementById('capBar');
                    const pctEl = document.getElementById('capPct');
                    const txt   = document.getElementById('capText');
                    if (bar)   { bar.style.width = pct + '%'; bar.className = 'ev-cap-bar-fill' + (pct >= 100 ? ' full' : pct >= 80 ? ' near' : ''); }
                    if (pctEl) pctEl.textContent = pct + '%';
                    if (txt)   txt.textContent   = regCount + ' / ' + MAX_CAP + ' registered';
                }
            } else {
                btns.forEach(b => { b.disabled = false; b.textContent = '✦ Register Now'; });
            }
        });
}

function showPopup(msg, type) {
    const p = document.getElementById('evPopup');
    p.textContent = msg;
    p.className   = 'ev-popup show ' + type;
    clearTimeout(p._t);
    p._t = setTimeout(() => { p.className = 'ev-popup'; }, 3600);
}
</script>

</body>
</html>