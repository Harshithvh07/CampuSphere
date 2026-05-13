<?php
require_once "helpers.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$conv_id = (int)($_GET['conversation_id'] ?? 0);

if (!$conv_id) jsonResponse([]);

$conv = getConversation($pdo, $conv_id, $user_id);
if (!$conv) jsonResponse([]);

$stmt = $pdo->prepare("
    SELECT
        m.id,
        m.message,
        m.media_type,
        m.media_path,
        m.created_at,
        m.sender_id,
        u.name,
        u.profile_image
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.conversation_id = ?
    ORDER BY m.id ASC
");
$stmt->execute([$conv_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(array_map(function($m) {
    return [
        'id'          => (int)$m['id'],
        'sender_id'   => (int)$m['sender_id'],
        'name'        => $m['name'],
        'profile_image' => avatarUrl($m['profile_image']),
        'message'     => $m['message'],
        'media_type'  => $m['media_type'],
        'media_url'   => $m['media_path'] ? mediaUrl($m['media_path']) : null,
        'created_at'  => $m['created_at'],
    ];
}, $rows));