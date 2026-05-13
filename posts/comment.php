<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";
require "helpers.php";

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

$stmt = $pdo->prepare("
    SELECT club_id FROM posts WHERE id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post || !isClubMember($pdo, $user_id, $post['club_id'])) {
    http_response_code(403);
    exit("Not allowed");
}

$pdo->prepare("
    INSERT INTO post_comments (post_id, user_id, comment)
    VALUES (?, ?, ?)
")->execute([$post_id, $user_id, $comment]);

echo "Comment added";
