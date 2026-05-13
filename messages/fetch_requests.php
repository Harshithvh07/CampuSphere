<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        c.id,
        u.name,
        u.profile_image,
        (
            SELECT m.message
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.id ASC
            LIMIT 1
        ) AS intro_message
    FROM conversations c
    JOIN users u ON u.id = c.user_one
    WHERE c.user_two = ?
      AND c.status = 'pending'
    ORDER BY c.id DESC
");
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$base = '/campus/';
echo json_encode(array_map(function($r) use ($base) {
    return [
        'id'            => (int)$r['id'],
        'name'          => $r['name'],
        'profile_image' => $r['profile_image']
            ? $base . ltrim($r['profile_image'], '/')
            : $base . 'assets/images/default_image.png',
        'intro_message' => $r['intro_message'] ?? '',
    ];
}, $rows));