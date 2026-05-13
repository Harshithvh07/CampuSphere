<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$conversation_id = (int)$_GET['conversation_id'];

$stmt = $pdo->prepare("
    SELECT *
    FROM conversations
    WHERE id = ?
      AND (user_one = ? OR user_two = ?)
      AND status = 'accepted'
");
$stmt->execute([$conversation_id, $user_id, $user_id]);

if (!$stmt->fetch()) {
    exit("unauthorized");
}

$stmt = $pdo->prepare("
    SELECT m.*, u.name
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.conversation_id = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$conversation_id]);

echo json_encode($stmt->fetchAll());
