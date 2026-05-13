<?php

require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';
require_once __DIR__.'/helpers/event_permissions.php';

requireLogin();

$eventId = $_POST['event_id'];
$action = $_POST['action'];

/* Find club */

$stmt = $pdo->prepare("SELECT club_id FROM events WHERE id=?");
$stmt->execute([$eventId]);

$clubId = $stmt->fetchColumn();

/* Check admin */

if(!isClubAdmin($pdo,$_SESSION['user_id'],$clubId)){
exit("Access denied");
}

/* Update */

$status = $action === "approve" ? "active" : "rejected";

$pdo->prepare("
UPDATE events
SET status=?
WHERE id=?
")->execute([$status,$eventId]);

header("Location: manage_event_requests.php");
exit;