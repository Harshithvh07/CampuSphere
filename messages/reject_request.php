<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$conversation_id = (int)($_POST['conversation_id'] ?? 0);

$stmt = $pdo->prepare("
    UPDATE conversations
    SET status = 'rejected'
    WHERE id = ?
      AND user_two = ?
");
$stmt->execute([$conversation_id, $user_id]);

echo "rejected";
