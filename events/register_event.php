<?php

require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

if(!isset($_SESSION['user_id'])){
    http_response_code(403);
    echo "Login required";
    exit;
}

if(!isset($_GET['id'])){
    http_response_code(400);
    echo "Event not found";
    exit;
}

$user_id  = $_SESSION['user_id'];
$event_id = (int) $_GET['id'];

/* Check if event exists */
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if(!$event){
    echo "Event does not exist";
    exit;
}

/* ── HOST CHECK ─────────────────────────────────────────────────
   The person who created the event is the host.
   submit_event_request.php already inserted an 'accepted' row for
   them, so they'll hit the duplicate check below. This flag handles
   the edge case where no row exists yet.
──────────────────────────────────────────────────────────────── */
$isHost = ((int)$event['created_by'] === (int)$user_id);

/* Prevent duplicate registration (everyone including host) */
$check = $pdo->prepare(
    "SELECT status FROM event_registrations WHERE event_id = ? AND user_id = ?"
);
$check->execute([$event_id, $user_id]);
$existingStatus = $check->fetchColumn();

if($existingStatus !== false){
    if ($isHost) {
        echo "You're the host — already confirmed for your own event.";
    } else {
        echo "You already registered for this event.";
    }
    exit;
}

/* Host edge case: no row exists yet — insert as accepted */
if($isHost){
    $pdo->prepare("
        INSERT INTO event_registrations (event_id, user_id, status)
        VALUES (?, ?, 'accepted')
    ")->execute([$event_id, $user_id]);
    echo "You're registered as the event host!";
    exit;
}

/* ── CAPACITY CHECK (regular attendees only) ─────────────────── */
if(!empty($event['max_participants'])){
    $capStmt = $pdo->prepare("
        SELECT COUNT(*) FROM event_registrations
        WHERE event_id = ? AND status IN ('pending','accepted')
    ");
    $capStmt->execute([$event_id]);
    $currentCount = (int) $capStmt->fetchColumn();

    if($currentCount >= (int) $event['max_participants']){
        echo "Sorry, this event has reached its maximum capacity.";
        exit;
    }
}

/* Regular attendee — pending until host/admin approves */
$pdo->prepare("
    INSERT INTO event_registrations (event_id, user_id, status)
    VALUES (?, ?, 'pending')
")->execute([$event_id, $user_id]);

echo "Registration requested successfully!";