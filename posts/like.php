<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT club_id FROM posts WHERE id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) exit("Invalid post");

/* Toggle like */
$stmt = $pdo->prepare("
    SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?
");
$stmt->execute([$post_id, $user_id]);

if ($stmt->fetch()) {
    $pdo->prepare("
        DELETE FROM post_likes WHERE post_id = ? AND user_id = ?
    ")->execute([$post_id, $user_id]);
} else {
    $pdo->prepare("
        INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)
    ")->execute([$post_id, $user_id]);
}

$count = $pdo->query("
    SELECT COUNT(*) FROM post_likes WHERE post_id = $post_id
")->fetchColumn();

echo $count;
