<?php
require_once "helpers.php";
requireLogin();

$user_id     = $_SESSION['user_id'];
$name        = trim($_POST['name']        ?? '');
$description = trim($_POST['description'] ?? '');

if ($name === '') jsonResponse(["error" => "Group name is required"]);

/* Optional avatar upload */
$avatarPath = null;
if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $result = uploadMedia($_FILES['avatar'], 'groups');
    if ($result && $result['type'] === 'image') {
        $avatarPath = $result['path'];
    }
}

/* Insert group */
$stmt = $pdo->prepare("
    INSERT INTO `groups` (name, description, avatar, created_by)
    VALUES (?, ?, ?, ?)
");
$stmt->execute([$name, $description, $avatarPath, $user_id]);
$group_id = (int)$pdo->lastInsertId();

/* Add creator as admin */
$pdo->prepare("
    INSERT INTO group_members (group_id, user_id, role)
    VALUES (?, ?, 'admin')
")->execute([$group_id, $user_id]);

jsonResponse([
    "status"   => "created",
    "group_id" => $group_id,
    "name"     => $name,
    "avatar"   => $avatarPath ? '/campus/' . $avatarPath : null,
]);