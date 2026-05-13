<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";
require "helpers.php";

$user_id = $_SESSION['user_id'];

$club_id = (int)($_POST['club_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
$is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
$media_type = $_POST['media_type'] ?? 'text';
$media_path = null;

if (!$club_id || !isClubMember($pdo, $user_id, $club_id)) {
    http_response_code(403);
    exit("Not authorized");
}

/* Media handling (basic – extend later) */
if (!empty($_FILES['media']['name'])) {
    $uploadDir = "../uploads/posts/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $ext = pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION);
    $filename = uniqid("post_", true) . "." . $ext;
    $target = $uploadDir . $filename;

    move_uploaded_file($_FILES['media']['tmp_name'], $target);
    $media_path = "uploads/posts/" . $filename;
}

$stmt = $pdo->prepare("
    INSERT INTO posts (user_id, club_id, content, media_type, media_path, is_anonymous)
    VALUES (?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $user_id,
    $club_id,
    $content,
    $media_type,
    $media_path,
    $is_anonymous
]);

echo "Post created";
