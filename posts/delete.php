<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";
require "helpers.php";

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT user_id, club_id FROM posts WHERE id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (
    !$post ||
    ($post['user_id'] != $user_id && !isClubAdmin($pdo, $user_id, $post['club_id']))
) {
    http_response_code(403);
    exit("Unauthorized");
}

$pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$post_id]);
echo "Post deleted";
