<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

$club_id = $_POST['club_id'] ?? null;
$content = trim($_POST['content'] ?? '');
$media_type = $_POST['media_type'] ?? 'text';
$is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;

$media_path = null;

if (!empty($_FILES['media']['name'])) {
    $ext = pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION);
    $file = "uploads/posts/" . uniqid() . "." . $ext;
    move_uploaded_file($_FILES['media']['tmp_name'], "../".$file);
    $media_path = $file;
}

$stmt = $pdo->prepare("
    INSERT INTO posts (club_id, user_id, content, media_type, media_path, is_anonymous)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([$club_id, $user_id, $content, $media_type, $media_path, $is_anonymous]);

echo "ok";
