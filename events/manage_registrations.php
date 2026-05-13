<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';
require_once __DIR__.'/helpers/event_permissions.php';

requireLogin();

$eventId=$_POST['event_id'];
$userId=$_POST['user_id'];
$action=$_POST['action'];

$stmt=$pdo->prepare("SELECT club_id FROM events WHERE id=?");
$stmt->execute([$eventId]);

$clubId=$stmt->fetchColumn();

if(!isClubAdmin($pdo,$_SESSION['user_id'],$clubId)){
exit('Access denied');
}

$status=$action==='accept'?'accepted':'rejected';

$pdo->prepare("
UPDATE event_registrations
SET status=?
WHERE event_id=? AND user_id=?
")->execute([$status,$eventId,$userId]);

echo "updated";