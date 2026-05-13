<?php
require "../../config/database.php";
require "../../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$club_id = $_POST['club_id'] ?? null;
$target_id = $_POST['user_id'] ?? null;

if (!$club_id || !$target_id) {
    die("Invalid request");
}

if ($user_id == $target_id) {
    die("Use leave club instead");
}

/* Check admin */
$stmt = $pdo->prepare("
    SELECT role FROM club_members
    WHERE club_id = ? AND user_id = ? AND role = 'admin'
");
$stmt->execute([$club_id, $user_id]);

if (!$stmt->fetch()) {
    die("Unauthorized");
}

/* Prevent removing another admin */
$stmt = $pdo->prepare("
    SELECT role FROM club_members
    WHERE club_id = ? AND user_id = ?
");
$stmt->execute([$club_id, $target_id]);
$target = $stmt->fetch();

if (!$target || $target['role'] === 'admin') {
    die("Cannot remove admin");
}

/* Remove member */
$stmt = $pdo->prepare("
    DELETE FROM club_members
    WHERE club_id = ? AND user_id = ?
");
$stmt->execute([$club_id, $target_id]);

echo "ok";
