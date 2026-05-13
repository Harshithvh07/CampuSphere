<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$club_id  = $_GET['club_id'] ?? null;
$admin_id = $_SESSION['user_id'];

if (!$club_id) {
    die("Club ID missing");
}

/* Verify admin */
$stmt = $pdo->prepare("
    SELECT id FROM clubs
    WHERE id = ? AND created_by = ?
");
$stmt->execute([$club_id, $admin_id]);

if (!$stmt->fetch()) {
    die("Access denied");
}

/* Fetch members */
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, cm.role
    FROM club_members cm
    JOIN users u ON u.id = cm.user_id
    WHERE cm.club_id = ?
      AND cm.status = 'approved'
");
$stmt->execute([$club_id]);

echo json_encode($stmt->fetchAll());
