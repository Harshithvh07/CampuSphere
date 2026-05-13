<?php
require_once "helpers.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$conv_id = (int)($_POST['conversation_id'] ?? 0);

if (!$conv_id) {
    jsonResponse(["error" => "Invalid conversation"]);
}

/* Verify user is part of this conversation */
$stmt = $pdo->prepare("
    SELECT id FROM conversations
    WHERE id = ? AND (user_one = ? OR user_two = ?)
");
$stmt->execute([$conv_id, $user_id, $user_id]);

if (!$stmt->fetch()) {
    jsonResponse(["error" => "Unauthorized"]);
}

$pdo->prepare("
    UPDATE conversations
    SET status = 'accepted'
    WHERE id = ?
      AND (user_one = ? OR user_two = ?)
      AND status = 'blocked'
")->execute([$conv_id, $user_id, $user_id]);

jsonResponse(["status" => "unblocked"]);