<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$reason  = trim($_POST['reason'] ?? '');

if ($post_id <= 0 || $reason === '') {
    echo "Invalid request";
    exit;
}

/* Prevent duplicate report */
$check = $pdo->prepare("
    SELECT id FROM post_reports
    WHERE post_id = ? AND reporter_id = ?
");
$check->execute([$post_id, $user_id]);

if ($check->fetch()) {
    echo "⚠️ You already reported this post";
    exit;
}

/* Insert report */
$stmt = $pdo->prepare("
    INSERT INTO post_reports (post_id, reporter_id, reason)
    VALUES (?, ?, ?)
");
$stmt->execute([$post_id, $user_id, $reason]);

echo "🚩 Post reported successfully";
