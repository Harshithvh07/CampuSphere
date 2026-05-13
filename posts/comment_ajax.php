<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$post_id = $_POST['post_id'] ?? null;
$comment = trim($_POST['comment'] ?? '');

$parent_id = $_POST['parent_id'] ?? null;

if (!$post_id || !$comment) exit("Invalid");

$stmt = $pdo->prepare("
    INSERT INTO post_comments (post_id, user_id, comment, parent_id)
    VALUES (?, ?, ?, ?)
");
$stmt->execute([$post_id, $user_id, $comment, $parent_id]);

echo "ok";
