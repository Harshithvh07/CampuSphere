<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";
require "helpers.php";

$user_id = $_SESSION['user_id'];
$clubIds = getUserClubIds($pdo, $user_id);

if (empty($clubIds)) {
    echo json_encode([]);
    exit;
}

$placeholders = implode(',', array_fill(0, count($clubIds), '?'));

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        u.name,
        (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) AS like_count,
        (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) AS comment_count
    FROM posts p
    JOIN users u ON u.id = p.user_id
    WHERE p.club_id IN ($placeholders)
    ORDER BY p.created_at DESC
");

$stmt->execute($clubIds);
$posts = $stmt->fetchAll();

/* Hide author if anonymous */
foreach ($posts as &$post) {
    if ($post['is_anonymous']) {
        $post['name'] = "Anonymous";
        $post['user_id'] = null;
    }
}

echo json_encode($posts);
