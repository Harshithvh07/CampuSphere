<?php
require_once "helpers.php";
requireLogin();

$user_id  = $_SESSION['user_id'];
$group_id = (int)($_GET['group_id'] ?? 0);

if (!$group_id) jsonResponse(["error" => "Invalid group"]);

/* Only members can fetch group info */
$group = getGroup($pdo, $group_id, $user_id);
if (!$group) jsonResponse(["error" => "Not a member of this group"]);

/* Is this user an admin? */
$isAdmin = isGroupAdmin($pdo, $group_id, $user_id);

jsonResponse([
    "id"          => (int)$group['id'],
    "name"        => $group['name'],
    "description" => $group['description'] ?? '',
    "avatar"      => $group['avatar'] ? '/campus/' . ltrim($group['avatar'], '/') : null,
    "created_by"  => (int)$group['created_by'],
    "is_admin"    => $isAdmin,
]);