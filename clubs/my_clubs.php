<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.description, cm.role
    FROM clubs c
    JOIN club_members cm ON c.id = cm.club_id
    WHERE cm.user_id = ? AND cm.status = 'approved'
");
$stmt->execute([$user_id]);

echo json_encode($stmt->fetchAll());
