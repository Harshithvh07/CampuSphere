<?php
require_once "helpers.php";
requireLogin();

header("Content-Type: application/json");

$user_id  = $_SESSION['user_id'];
$group_id = (int)($_POST['group_id'] ?? 0);
$message  = trim($_POST['message'] ?? '');

if (!$group_id) {
    echo json_encode(["error" => "Invalid group"]);
    exit;
}

$hasMedia = !empty($_FILES['media']['name']) && $_FILES['media']['error'] === UPLOAD_ERR_OK;

if ($message === '' && !$hasMedia) {
    echo json_encode(["error" => "Empty message"]);
    exit;
}

/* Verify membership */
$group = getGroup($pdo, $group_id, $user_id);
if (!$group) {
    echo json_encode(["error" => "Not a member of this group"]);
    exit;
}

$type = 'text';
$path = null;

if ($hasMedia) {
    $result = uploadMediaFile($_FILES['media'], MSG_UPLOAD_DIR);
    if (!$result) {
        echo json_encode(["error" => "Unsupported file or too large (max 50 MB)"]);
        exit;
    }
    $type = $result['type'];
    $path = $result['path'];
}

$stmt = $pdo->prepare("
    INSERT INTO group_messages
        (group_id, sender_id, message, media_type, media_path)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$group_id, $user_id, $message, $type, $path]);
$msgId = (int)$pdo->lastInsertId();

echo json_encode([
    "status"     => "sent",
    "id"         => $msgId,
    "media_type" => $type,
    "media_url"  => $path ? mediaUrl($path) : null,
]);
exit;