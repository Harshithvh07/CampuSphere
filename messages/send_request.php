<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$sender_id   = $_SESSION['user_id'];
$receiver_id = (int)($_POST['user_id'] ?? 0);
$message     = trim($_POST['message'] ?? '');

if (!$receiver_id || $receiver_id === $sender_id) {
    exit("invalid");
}

/*
 * Check if a conversation already exists in EITHER direction.
 * (Original only checked sender→receiver, not receiver→sender)
 */
$stmt = $pdo->prepare("
    SELECT id, status FROM conversations
    WHERE (user_one = ? AND user_two = ?)
       OR (user_one = ? AND user_two = ?)
");
$stmt->execute([$sender_id, $receiver_id, $receiver_id, $sender_id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    /* If already accepted, just return the conversation id so JS can open it */
    if ($existing['status'] === 'accepted') {
        echo json_encode(["status" => "already_accepted", "conversation_id" => (int)$existing['id']]);
    } else {
        echo "already_sent";
    }
    exit;
}

/* Insert conversation */
$stmt = $pdo->prepare("
    INSERT INTO conversations (user_one, user_two, status)
    VALUES (?, ?, 'pending')
");
$stmt->execute([$sender_id, $receiver_id]);
$conversation_id = $pdo->lastInsertId();

/* Store initial message if provided */
if ($message !== '') {
    $stmt = $pdo->prepare("
        INSERT INTO messages (conversation_id, sender_id, message)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$conversation_id, $sender_id, $message]);
}

echo "sent";