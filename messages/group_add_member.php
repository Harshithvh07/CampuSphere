<?php
require_once "helpers.php";
requireLogin();

$user_id        = $_SESSION['user_id'];
$group_id       = (int)($_POST['group_id']    ?? 0);
$target_user_id = (int)($_POST['user_id']     ?? 0);

if (!$group_id || !$target_user_id) {
    jsonResponse(["error" => "Invalid parameters"]);
}

/* Only admins can add members */
if (!isGroupAdmin($pdo, $group_id, $user_id)) {
    jsonResponse(["error" => "Only group admins can add members"]);
}

/* Check if target user is already a member */
$check = $pdo->prepare("
    SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?
");
$check->execute([$group_id, $target_user_id]);
if ($check->fetchColumn()) {
    jsonResponse(["error" => "User is already in the group"]);
}

$pdo->prepare("
    INSERT INTO group_members (group_id, user_id, role)
    VALUES (?, ?, 'member')
")->execute([$group_id, $target_user_id]);

jsonResponse(["status" => "added"]);