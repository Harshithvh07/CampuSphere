<?php
require_once "helpers.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$conv_id = (int)($_POST['conversation_id'] ?? 0);

if (!$conv_id) {
    jsonResponse(["error" => "Invalid conversation"]);
}

/* Verify user is part of this conversation */
$conv = getConversation($pdo, $conv_id, $user_id);
if (!$conv) {
    jsonResponse(["error" => "Unauthorized"]);
}

$pdo->prepare("
    UPDATE conversations
    SET status = 'blocked'
    WHERE id = ? AND (user_one = ? OR user_two = ?)
")->execute([$conv_id, $user_id, $user_id]);

jsonResponse(["status" => "blocked"]);