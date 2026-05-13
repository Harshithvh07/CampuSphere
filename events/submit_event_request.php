<?php

require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

if(!isset($_SESSION['user_id'])){
    die("Login required");
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    die("Invalid request");
}

$user_id = $_SESSION['user_id'];

$club_id          = $_POST['club_id'];
$title            = $_POST['title'];
$description      = $_POST['description'];
$event_type       = $_POST['event_type'];
$badge            = $_POST['badge'];
$event_date       = $_POST['event_date'];
$start_time       = $_POST['start_time'];
$end_time         = $_POST['end_time'];
$venue            = $_POST['venue'];
$max_participants = $_POST['max_participants'] ?: NULL;

/* ── AUTO-APPROVE if the requester is a club admin ──────────────
   Club admins host events on behalf of their club — no need for
   a second admin to approve what they already control.
   Regular members still go through pending → admin approval.
──────────────────────────────────────────────────────────────── */
$adminCheck = $pdo->prepare("
    SELECT 1 FROM club_members
    WHERE club_id = ? AND user_id = ? AND role = 'admin' AND status = 'approved'
");
$adminCheck->execute([$club_id, $user_id]);
$isAdmin       = (bool) $adminCheck->fetchColumn();
$initialStatus = $isAdmin ? 'active' : 'pending';

/* Insert event — same columns, same order, only status value differs */
$stmt = $pdo->prepare("
    INSERT INTO events
    (club_id, created_by, title, description, event_type, badge,
     event_date, start_time, end_time, venue, max_participants, status)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
");

$stmt->execute([
    $club_id,
    $user_id,
    $title,
    $description,
    $event_type,
    $badge,
    $event_date,
    $start_time,
    $end_time,
    $venue,
    $max_participants,
    $initialStatus
]);

$newEventId = $pdo->lastInsertId();

/* ── Auto-register the event creator as 'accepted' ─────────────
   The host is always attending their own event.
──────────────────────────────────────────────────────────────── */
$pdo->prepare("
    INSERT INTO event_registrations (event_id, user_id, status)
    VALUES (?, ?, 'accepted')
")->execute([$newEventId, $user_id]);

if ($isAdmin) {
    echo "<h3>✅ Event published successfully!</h3>";
    echo "<p>You've been automatically registered as the host.</p>";
} else {
    echo "<h3>✅ Event request submitted!</h3>";
    echo "<p>Your request is pending approval from the club admin.</p>";
}
echo "<a href='index.php'>Back to Events</a>";