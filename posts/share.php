<?php
require "../config/session.php";
requireLogin();
require "../config/database.php";
require "helpers.php";

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$target_club = (int)($_POST['club_id'] ?? 0);

if (!isClubMember($pdo, $user_id, $target_club)) {
    exit("Not allowed");
}

$pdo->prepare("
    INSERT INTO post_shares (post_id, shared_by, shared_to_club)
    VALUES (?, ?, ?)
")->execute([$post_id, $user_id, $target_club]);

echo "Post shared";
