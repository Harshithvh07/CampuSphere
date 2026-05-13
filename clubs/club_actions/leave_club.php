<?php
require "../../config/database.php";
require "../../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$club_id = $_POST['club_id'] ?? null;

if (!$club_id) {
    die("Invalid club");
}

/* Check membership */
$stmt = $pdo->prepare("
    SELECT role FROM club_members
    WHERE club_id = ? AND user_id = ?
");
$stmt->execute([$club_id, $user_id]);
$member = $stmt->fetch();

if (!$member) {
    die("Not a member");
}

/* Admins cannot leave directly */
if ($member['role'] === 'admin') {
    die("Admin cannot leave club");
}

/* Remove membership */
$stmt = $pdo->prepare("
    DELETE FROM club_members
    WHERE club_id = ? AND user_id = ?
");
$stmt->execute([$club_id, $user_id]);

echo "ok";
