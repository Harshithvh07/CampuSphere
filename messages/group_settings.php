<?php
require_once "helpers.php";
requireLogin();

$user_id  = $_SESSION['user_id'];
$group_id = (int)($_POST['group_id'] ?? 0);

if (!$group_id) jsonResponse(["error" => "Invalid group"]);

/* Only admins can change settings */
if (!isGroupAdmin($pdo, $group_id, $user_id)) {
    jsonResponse(["error" => "Only group admins can change settings"]);
}

/* Fetch current group row */
$gStmt = $pdo->prepare("SELECT * FROM `groups` WHERE id = ?");
$gStmt->execute([$group_id]);
$group = $gStmt->fetch(PDO::FETCH_ASSOC);
if (!$group) jsonResponse(["error" => "Group not found"]);

$name         = trim($_POST['name']         ?? $group['name']);
$description  = trim($_POST['description']  ?? $group['description'] ?? '');
$removeAvatar = !empty($_POST['remove_avatar']); // send "1" to delete avatar

if ($name === '') jsonResponse(["error" => "Group name cannot be empty"]);

$avatarPath = $group['avatar']; // keep existing unless changed

/* ── Remove avatar ── */
if ($removeAvatar) {
    if ($avatarPath) {
        $fullPath = __DIR__ . '/../' . $avatarPath;
        if (file_exists($fullPath)) @unlink($fullPath);
    }
    $avatarPath = null;
}

/* ── Upload new avatar ── */
if (!$removeAvatar && !empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $result = uploadMedia($_FILES['avatar'], 'groups');
    if ($result && $result['type'] === 'image') {
        /* Delete old avatar file */
        if ($group['avatar']) {
            $old = __DIR__ . '/../' . $group['avatar'];
            if (file_exists($old)) @unlink($old);
        }
        $avatarPath = $result['path'];
    } else {
        jsonResponse(["error" => "Avatar must be an image (jpg, png, gif, webp) under 50 MB"]);
    }
}

/* Save */
$pdo->prepare("
    UPDATE `groups` SET name = ?, description = ?, avatar = ? WHERE id = ?
")->execute([$name, $description, $avatarPath, $group_id]);

jsonResponse([
    "status"      => "updated",
    "name"        => $name,
    "description" => $description,
    "avatar"      => $avatarPath ? '/campus/' . $avatarPath : null,
]);