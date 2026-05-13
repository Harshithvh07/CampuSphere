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
    die("Cannot promote yourself");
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

/* Promote */
$stmt = $pdo->prepare("
    UPDATE club_members
    SET role = 'admin'
    WHERE club_id = ? AND user_id = ? AND role = 'member'
");
$stmt->execute([$club_id, $target_id]);

echo "ok";
