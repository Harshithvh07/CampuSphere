<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$admin_id = $_SESSION['user_id'];

$member_id = $_POST['member_id'] ?? null;
$action    = $_POST['action'] ?? null; // approved | rejected

if (!$member_id || !in_array($action, ['approved', 'rejected'])) {
    die("Invalid request");
}

$stmt = $pdo->prepare("
    UPDATE club_members cm
    JOIN clubs c ON cm.club_id = c.id
    SET cm.status = ?
    WHERE cm.id = ?
      AND c.created_by = ?
");
$stmt->execute([$action, $member_id, $admin_id]);

if ($stmt->rowCount() === 0) {
    die("Not authorized");
}

echo "Request $action";
