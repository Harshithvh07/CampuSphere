<?php
require_once "helpers.php";
requireLogin();

header("Content-Type: application/json");

$user_id = $_SESSION['user_id'];
$conv_id = (int)($_POST['conversation_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

if (!$conv_id) {
    echo json_encode(["error" => "Invalid conversation"]);
    exit;
}

/* Message OR media must be present */
$hasMedia = !empty($_FILES['media']['name']) && $_FILES['media']['error'] === UPLOAD_ERR_OK;
if ($message === '' && !$hasMedia) {
    echo json_encode(["error" => "Empty message"]);
    exit;
}

/* Verify the user is part of this accepted conversation */
$conv = getConversation($pdo, $conv_id, $user_id);
if (!$conv || $conv['status'] !== 'accepted') {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$type = 'text';
$path = null;

/* Handle media upload (image / video / audio) */
if ($hasMedia) {
    $result = uploadMediaFile($_FILES['media'], MSG_UPLOAD_DIR);
    if (!$result) {
        echo json_encode(["error" => "Unsupported file type or too large (max 50 MB)"]);
        exit;
    }
    $type = $result['type'];
    $path = $result['path'];
}

$stmt = $pdo->prepare("
    INSERT INTO messages
        (conversation_id, sender_id, message, media_type, media_path)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$conv_id, $user_id, $message, $type, $path]);
$msgId = $pdo->lastInsertId();

echo json_encode([
    "status"     => "sent",
    "id"         => (int)$msgId,
    "media_type" => $type,
    "media_path" => $path ? mediaUrl($path) : null,
]);
exit;