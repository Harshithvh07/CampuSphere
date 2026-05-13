<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$conversation_id = (int)($_POST['conversation_id'] ?? 0);

if (!$conversation_id) {
    exit("invalid");
}

/* 🔒 Verify THIS user is the receiver */
$stmt = $pdo->prepare("
    SELECT id
    FROM conversations
    WHERE id = ?
      AND user_two = ?
      AND status = 'pending'
");
$stmt->execute([$conversation_id, $user_id]);

if (!$stmt->fetch()) {
    exit("unauthorized");
}

/* ✅ Accept */
$stmt = $pdo->prepare("
    UPDATE conversations
    SET status = 'accepted'
    WHERE id = ?
");
$stmt->execute([$conversation_id]);

echo "accepted";
