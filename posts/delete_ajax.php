<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$post_id = $_POST['post_id'] ?? null;

$stmt = $pdo->prepare("DELETE FROM posts WHERE id=? AND user_id=?");
$stmt->execute([$post_id, $user_id]);

echo "ok";
