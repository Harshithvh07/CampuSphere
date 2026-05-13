<?php
require_once "helpers.php";
requireLogin();

$user_id  = $_SESSION['user_id'];
$group_id = (int)($_GET['group_id'] ?? 0);

if (!$group_id) jsonResponse([]);

/* Verify membership */
$group = getGroup($pdo, $group_id, $user_id);
if (!$group) jsonResponse(["error" => "Not a member"]);

$stmt = $pdo->prepare("
    SELECT
        gm.id,
        gm.sender_id,
        gm.message,
        gm.media_type,
        gm.media_path,
        gm.created_at,
        u.name,
        u.profile_image
    FROM group_messages gm
    JOIN users u ON u.id = gm.sender_id
    WHERE gm.group_id = ?
    ORDER BY gm.id ASC
");
$stmt->execute([$group_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(array_map(function($m) {
    return [
        'id'            => (int)$m['id'],
        'sender_id'     => (int)$m['sender_id'],
        'name'          => $m['name'],
        'profile_image' => avatarUrl($m['profile_image']),
        'message'       => $m['message'],
        'media_type'    => $m['media_type'],
        'media_url'     => $m['media_path'] ? mediaUrl($m['media_path']) : null,
        'created_at'    => $m['created_at'],
    ];
}, $rows));