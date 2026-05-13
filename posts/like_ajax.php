<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$post_id = $_POST['post_id'] ?? null;

if (!$post_id) exit;

$check = $pdo->prepare("SELECT id FROM post_likes WHERE post_id=? AND user_id=?");
$check->execute([$post_id, $user_id]);

if ($check->rowCount()) {
    $pdo->prepare("DELETE FROM post_likes WHERE post_id=? AND user_id=?")
        ->execute([$post_id, $user_id]);
} else {
    $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?,?)")
        ->execute([$post_id, $user_id]);
}

$count = $pdo->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id=?");
$count->execute([$post_id]);

echo $count->fetchColumn();
