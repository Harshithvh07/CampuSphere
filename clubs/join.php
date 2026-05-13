<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request");
}

$club_id = $_POST['club_id'] ?? null;
if (!$club_id) {
    die("Invalid club");
}

/* Prevent duplicate requests */
$stmt = $pdo->prepare("
    SELECT id FROM club_members
    WHERE club_id = ? AND user_id = ?
");
$stmt->execute([$club_id, $user_id]);

if ($stmt->fetch()) {
    die("Already requested or member");
}

/* Insert as PENDING */
$stmt = $pdo->prepare("
    INSERT INTO club_members (club_id, user_id, role, status)
    VALUES (?, ?, 'member', 'pending')
");
$stmt->execute([$club_id, $user_id]);

echo "Join request sent";
