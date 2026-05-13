<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

/* For now just log */
$pdo->prepare("
    INSERT INTO reports (user_id, post_id, reason)
    VALUES (?, ?, 'Reported by user')
")->execute([$user_id, $post_id]);

echo "Reported";
