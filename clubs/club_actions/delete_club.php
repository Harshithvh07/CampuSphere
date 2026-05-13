<?php
require "../../config/database.php";
require "../../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$club_id = $_POST['club_id'] ?? null;

if (!$club_id) die("Invalid club");

/* Admin check */
$stmt = $pdo->prepare("
    SELECT role FROM club_members
    WHERE club_id = ? AND user_id = ? AND role = 'admin'
");
$stmt->execute([$club_id, $user_id]);

if (!$stmt->fetch()) {
    die("Unauthorized");
}

/* Transaction for safety */
$pdo->beginTransaction();

try {
    /* Delete posts data */
    $pdo->prepare("DELETE FROM post_likes WHERE post_id IN (SELECT id FROM posts WHERE club_id = ?)")
        ->execute([$club_id]);

    $pdo->prepare("DELETE FROM post_comments WHERE post_id IN (SELECT id FROM posts WHERE club_id = ?)")
        ->execute([$club_id]);

    $pdo->prepare("DELETE FROM posts WHERE club_id = ?")
        ->execute([$club_id]);

    /* Delete members */
    $pdo->prepare("DELETE FROM club_members WHERE club_id = ?")
        ->execute([$club_id]);

    /* Delete club */
    $pdo->prepare("DELETE FROM clubs WHERE id = ?")
        ->execute([$club_id]);

    $pdo->commit();
    echo "ok";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "error";
}
