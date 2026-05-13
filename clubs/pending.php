<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$admin_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT 
        cm.id AS member_id,
        u.name,
        u.email,
        c.name AS club_name
    FROM club_members cm
    JOIN users u ON u.id = cm.user_id
    JOIN clubs c ON c.id = cm.club_id
    WHERE cm.status = 'pending'
      AND c.created_by = ?
");
$stmt->execute([$admin_id]);

echo json_encode($stmt->fetchAll());
