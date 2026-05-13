<?php
require_once "helpers.php";
requireLogin();

$user_id  = $_SESSION['user_id'];
$group_id = (int)($_GET['group_id'] ?? 0);

if (!$group_id) jsonResponse(["error" => "Invalid group"]);

/* Only members can see the member list */
$group = getGroup($pdo, $group_id, $user_id);
if (!$group) jsonResponse(["error" => "Not a member of this group"]);

$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.name,
        u.profile_image,
        u.degree,
        u.batch_year,
        gm.role,
        gm.joined_at
    FROM group_members gm
    JOIN users u ON u.id = gm.user_id
    WHERE gm.group_id = ?
    ORDER BY FIELD(gm.role,'admin','member'), u.name ASC
");
$stmt->execute([$group_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(array_map(function($r) {
    return [
        'id'            => (int)$r['id'],
        'name'          => $r['name'],
        'profile_image' => avatarUrl($r['profile_image']),
        'degree'        => $r['degree'],
        'batch_year'    => $r['batch_year'],
        'role'          => $r['role'],
        'joined_at'     => $r['joined_at'],
    ];
}, $rows));