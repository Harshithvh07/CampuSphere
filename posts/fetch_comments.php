<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$post_id = $_GET['post_id'] ?? null;
if (!$post_id) exit;

$stmt = $pdo->prepare("
    SELECT pc.id, pc.comment, pc.created_at, u.name, pc.parent_id,
           (SELECT u2.name FROM post_comments pc2 JOIN users u2 ON u2.id = pc2.user_id WHERE pc2.id = pc.parent_id) AS parent_name
    FROM post_comments pc
    JOIN users u ON u.id = pc.user_id
    WHERE pc.post_id = ?
    ORDER BY pc.created_at ASC
");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($comments);
