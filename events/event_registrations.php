<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) { echo "Event not found"; exit; }
$event_id = (int) $_GET['id'];

/* Fetch event */
$stmt = $pdo->prepare("
    SELECT e.*, c.name AS club_name, c.id AS club_id
    FROM events e
    JOIN clubs c ON e.club_id = c.id
    WHERE e.id = ?
");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if (!$event) { echo "Event not found"; exit; }

/* ── Only the club admin for this event can view this page ── */
$adminCheck = $pdo->prepare("
    SELECT 1 FROM club_members
    WHERE club_id = ? AND user_id = ? AND role = 'admin' AND status = 'approved'
");
$adminCheck->execute([$event['club_id'], $user_id]);
if (!$adminCheck->fetchColumn()) {
    echo "Access denied. Only club admins can view registrations."; exit;
}

/* ── Fetch all registrations with user profile ── */
$regStmt = $pdo->prepare("
    SELECT
        er.id         AS reg_id,
        er.status     AS reg_status,
        u.id          AS user_id,
        u.name        AS user_name,
        u.email       AS user_email,
        u.degree,
        u.batch_year,
        u.profile_image
    FROM event_registrations er
    JOIN users u ON u.id = er.user_id
    WHERE er.event_id = ?
    ORDER BY
        FIELD(er.status,'accepted','pending','rejected'),
        u.name ASC
");
$regStmt->execute([$event_id]);
$registrations = $regStmt->fetchAll(PDO::FETCH_ASSOC);

/* ── Capacity stats ── */
$maxCap      = !empty($event['max_participants']) ? (int)$event['max_participants'] : null;
$totalRegs   = count($registrations);
$accepted    = array_filter($registrations, fn($r) => $r['reg_status'] === 'accepted');
$pending     = array_filter($registrations, fn($r) => $r['reg_status'] === 'pending');
$rejected    = array_filter($registrations, fn($r) => $r['reg_status'] === 'rejected');
$activeCount = count($accepted) + count($pending); /* counts toward capacity */
$fillPct     = $maxCap ? min(100, round($activeCount / $maxCap * 100)) : 0;
$isFull      = $maxCap && $activeCount >= $maxCap;

define('BASE_URL', '/campus/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrations — <?= htmlspecialchars($event['title']) ?></title>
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
        <a href="view_event.php?id=<?= $event_id ?>" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            ← Back to Event
        </a>
        <a href="../dashboard.php" class="ev-btn ev-btn-ghost" style="padding:7px 16px;font-size:13px;border-radius:999px;">
            Dashboard
        </a>
    </div>
</header>

<div class="ev-page">

    <!-- Hero -->
    <div class="ev-hero">
        <div class="ev-hero-content">
            <div class="ev-hero-eyebrow">Admin Panel · <?= htmlspecialchars($event['club_name']) ?></div>
            <div class="ev-hero-title">👥 Registrations</div>
            <div class="ev-hero-sub">
                <?= htmlspecialchars($event['title']) ?> &nbsp;·&nbsp;
                <?= date('d M Y', strtotime($event['event_date'])) ?>
            </div>
        </div>
        <div class="ev-hero-actions">
            <div class="ev-hero-stat-chip">
                <span><?= $totalRegs ?> total</span>
            </div>
        </div>
    </div>

    <!-- ═══════ CAPACITY OVERVIEW CARD ═══════ -->
    <div class="ev-reg-overview-card">

        <!-- Stat pills -->
        <div class="ev-reg-stats">
            <div class="ev-reg-stat ev-reg-stat-total">
                <div class="ev-reg-stat-num" id="stat-total"><?= $totalRegs ?></div>
                <div class="ev-reg-stat-label">Total</div>
            </div>
            <div class="ev-reg-stat ev-reg-stat-accepted">
                <div class="ev-reg-stat-num" id="stat-accepted"><?= count($accepted) ?></div>
                <div class="ev-reg-stat-label">Accepted</div>
            </div>
            <div class="ev-reg-stat ev-reg-stat-pending">
                <div class="ev-reg-stat-num" id="stat-pending"><?= count($pending) ?></div>
                <div class="ev-reg-stat-label">Pending</div>
            </div>
            <div class="ev-reg-stat ev-reg-stat-rejected">
                <div class="ev-reg-stat-num" id="stat-rejected"><?= count($rejected) ?></div>
                <div class="ev-reg-stat-label">Rejected</div>
            </div>
            <?php if ($maxCap): ?>
            <div class="ev-reg-stat ev-reg-stat-cap">
                <div class="ev-reg-stat-num" id="stat-spots"><?= $maxCap - $activeCount < 0 ? 0 : $maxCap - $activeCount ?></div>
                <div class="ev-reg-stat-label">Spots Left</div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($maxCap): ?>
        <!-- Capacity progress bar -->
        <div class="ev-reg-cap-section">
            <div class="ev-reg-cap-header">
                <span class="ev-reg-cap-label">Capacity</span>
                <span class="ev-reg-cap-fraction" id="capFraction"><?= $activeCount ?> / <?= $maxCap ?></span>
            </div>
            <div class="ev-cap-bar-track ev-cap-bar-lg">
                <div class="ev-cap-bar-fill <?= $isFull ? 'full' : ($fillPct >= 80 ? 'near' : '') ?>"
                     style="width:<?= $fillPct ?>%"
                     id="capBarFill"></div>
            </div>
            <?php if ($isFull): ?>
            <div class="ev-cap-full-notice">🔒 This event has reached its maximum capacity. New registrations are closed.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>
    <!-- / CAPACITY OVERVIEW -->

    <?php if (empty($registrations)): ?>
        <div class="ev-manage-empty">
            <span class="ev-manage-empty-icon">📋</span>
            <h3>No registrations yet</h3>
            <p>People who register for this event will appear here.</p>
        </div>

    <?php else: ?>

    <!-- ═══════ REGISTRANT CARDS ═══════ -->
    <div class="ev-reg-list" id="regList">
        <?php
        $slotCounter = 0;
        foreach ($registrations as $i => $reg):
            $avatar = (!empty($reg['profile_image']))
                ? BASE_URL . ltrim($reg['profile_image'], '/')
                : BASE_URL . 'assets/images/default_image.png';
            $statusClass = 'reg-status-' . $reg['reg_status'];
            $statusLabel = match($reg['reg_status']) {
                'accepted' => '✅ Accepted',
                'pending'  => '⏳ Pending',
                'rejected' => '✕ Rejected',
                default    => ucfirst($reg['reg_status'])
            };
            if ($reg['reg_status'] !== 'rejected') $slotCounter++;
        ?>
        <div class="ev-reg-card <?= $reg['reg_status'] === 'rejected' ? 'ev-reg-card-rejected' : '' ?>"
             id="reg-card-<?= $reg['user_id'] ?>"
             style="animation-delay:<?= $i * 0.04 ?>s">

            <!-- Slot number -->
            <div class="ev-reg-slot">
                <?php if ($maxCap && $reg['reg_status'] !== 'rejected'): ?>
                    <?php echo $slotCounter <= $maxCap
                        ? '<span class="slot-num">' . $slotCounter . '</span>'
                        : '<span class="slot-num slot-over">+</span>'; ?>
                <?php else: ?>
                    <span class="slot-dash">—</span>
                <?php endif; ?>
            </div>

            <!-- Avatar -->
            <div class="ev-reg-avatar-wrap">
                <img
                    src="<?= htmlspecialchars($avatar) ?>"
                    alt="<?= htmlspecialchars($reg['user_name']) ?>"
                    class="ev-reg-avatar"
                    onerror="this.src='<?= BASE_URL ?>assets/images/default_image.png'">
                <div class="ev-reg-status-dot <?= $statusClass ?>" id="dot-<?= $reg['user_id'] ?>"></div>
            </div>

            <!-- Info -->
            <div class="ev-reg-info">
                <div class="ev-reg-name">
                    <a href="../profile.php?id=<?= $reg['user_id'] ?>" class="ev-reg-name-link">
                        <?= htmlspecialchars($reg['user_name']) ?>
                    </a>
                </div>
                <div class="ev-reg-meta">
                    <span>📧 <?= htmlspecialchars($reg['user_email']) ?></span>
                    <?php if ($reg['degree']): ?>
                        <span>🎓 <?= htmlspecialchars($reg['degree']) ?></span>
                    <?php endif; ?>
                    <?php if ($reg['batch_year']): ?>
                        <span>📅 Batch <?= htmlspecialchars($reg['batch_year']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right side: status badge + action buttons for pending -->
            <div class="ev-reg-right" id="right-<?= $reg['user_id'] ?>">

                <!-- Status badge -->
                <div class="ev-reg-status-badge <?= $statusClass ?>" id="badge-<?= $reg['user_id'] ?>">
                    <?= $statusLabel ?>
                </div>

                <?php if ((int)$reg['user_id'] === (int)$event['created_by']): ?>
                    <!-- This IS the host row — show host chip, no action buttons -->
                    <div class="ev-host-chip">🎤 Host</div>

                <?php elseif ($reg['reg_status'] === 'pending'): ?>
                    <!-- Approve / Reject buttons for non-host pending registrations -->
                    <div class="ev-reg-actions" id="actions-<?= $reg['user_id'] ?>">
                        <button
                            class="ev-reg-action-btn ev-reg-accept"
                            onclick="handleReg(<?= $event_id ?>, <?= $reg['user_id'] ?>, 'accept')"
                            title="Accept registration">
                            ✓ Accept
                        </button>
                        <button
                            class="ev-reg-action-btn ev-reg-reject"
                            onclick="handleReg(<?= $event_id ?>, <?= $reg['user_id'] ?>, 'reject')"
                            title="Reject registration">
                            ✕ Reject
                        </button>
                    </div>
                <?php endif; ?>

            </div>

        </div>
        <?php endforeach; ?>
    </div>
    <!-- / REGISTRANT CARDS -->

    <?php endif; ?>

</div>

<!-- Toast -->
<div id="regToast" class="ev-popup"></div>

<script>
const EVENT_ID  = <?= $event_id ?>;
const MAX_CAP   = <?= $maxCap ?? 'null' ?>;

/* Live counters in DOM */
let counts = {
    total:    <?= $totalRegs ?>,
    accepted: <?= count($accepted) ?>,
    pending:  <?= count($pending) ?>,
    rejected: <?= count($rejected) ?>
};

function handleReg(eventId, userId, action) {
    /* Disable both buttons on this card immediately */
    const actionsEl = document.getElementById('actions-' + userId);
    if (actionsEl) actionsEl.querySelectorAll('button').forEach(b => b.disabled = true);

    const body = new URLSearchParams();
    body.append('event_id', eventId);
    body.append('user_id',  userId);
    body.append('action',   action);   /* 'accept' or 'reject' — matches manage_registrations.php */

    fetch('manage_registrations.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(r => r.text())
    .then(resp => {
        if (resp.trim() !== 'updated') {
            showToast('⚠️ Something went wrong. Please try again.', 'danger');
            if (actionsEl) actionsEl.querySelectorAll('button').forEach(b => b.disabled = false);
            return;
        }

        const newStatus = action === 'accept' ? 'accepted' : 'rejected';

        /* Update the card visually */
        updateCard(userId, newStatus);

        /* Update stat counters */
        counts.pending--;
        if (newStatus === 'accepted') counts.accepted++;
        else                          counts.rejected++;
        refreshCounters();

        showToast(
            action === 'accept'
                ? '✅ Registration approved!'
                : '✕ Registration rejected.',
            action === 'accept' ? 'success' : 'danger'
        );
    })
    .catch(() => {
        showToast('⚠️ Network error. Please try again.', 'danger');
        if (actionsEl) actionsEl.querySelectorAll('button').forEach(b => b.disabled = false);
    });
}

function updateCard(userId, newStatus) {
    const card    = document.getElementById('reg-card-' + userId);
    const badge   = document.getElementById('badge-'    + userId);
    const dot     = document.getElementById('dot-'      + userId);
    const actions = document.getElementById('actions-'  + userId);

    if (!card) return;

    /* Remove old status classes, add new */
    ['reg-status-pending','reg-status-accepted','reg-status-rejected'].forEach(c => {
        badge?.classList.remove(c);
        dot?.classList.remove(c);
    });

    const newClass = 'reg-status-' + newStatus;
    badge?.classList.add(newClass);
    dot?.classList.add(newClass);

    const labels = { accepted: '✅ Accepted', rejected: '✕ Rejected' };
    if (badge) badge.textContent = labels[newStatus] || newStatus;

    /* Remove action buttons — they've been actioned */
    actions?.remove();

    /* Fade rejected cards */
    if (newStatus === 'rejected') {
        card.classList.add('ev-reg-card-rejected');
    } else {
        card.classList.remove('ev-reg-card-rejected');
    }
}

function refreshCounters() {
    /* Update the four stat pill numbers */
    const map = {
        'stat-total':    counts.total,
        'stat-accepted': counts.accepted,
        'stat-pending':  counts.pending,
        'stat-rejected': counts.rejected
    };
    Object.entries(map).forEach(([id, val]) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    });

    /* Update capacity bar */
    if (MAX_CAP) {
        const active = counts.accepted + counts.pending;
        const pct    = Math.min(100, Math.round(active / MAX_CAP * 100));
        const spotsEl = document.getElementById('stat-spots');
        if (spotsEl) spotsEl.textContent = Math.max(0, MAX_CAP - active);
        const bar   = document.getElementById('capBarFill');
        const frac  = document.getElementById('capFraction');
        if (bar) {
            bar.style.width = pct + '%';
            bar.className = 'ev-cap-bar-fill' + (pct >= 100 ? ' full' : pct >= 80 ? ' near' : '');
        }
        if (frac) frac.textContent = active + ' / ' + MAX_CAP;
    }
}

function showToast(msg, type) {
    const t = document.getElementById('regToast');
    t.textContent = msg;
    t.className   = 'ev-popup show ' + (type || '');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => { t.className = 'ev-popup'; }, 3200);
}
</script>

</body>
</html>