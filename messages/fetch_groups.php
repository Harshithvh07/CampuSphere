<?php
require_once "helpers.php";
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        g.id,
        g.name,
        g.description,
        g.avatar,
        g.created_by,
        gm.role,
        (SELECT COUNT(*) FROM group_members gm2 WHERE gm2.group_id = g.id) AS member_count,
        (
            SELECT gm2.message
            FROM group_messages gm2
            WHERE gm2.group_id = g.id
            ORDER BY gm2.id DESC
            LIMIT 1
        ) AS last_message,
        (
            SELECT gm2.media_type
            FROM group_messages gm2
            WHERE gm2.group_id = g.id
            ORDER BY gm2.id DESC
            LIMIT 1
        ) AS last_media_type,
        (
            SELECT gm2.created_at
            FROM group_messages gm2
            WHERE gm2.group_id = g.id
            ORDER BY gm2.id DESC
            LIMIT 1
        ) AS last_at
    FROM `groups` g
    JOIN group_members gm ON gm.group_id = g.id
    WHERE gm.user_id = ?
    ORDER BY last_at DESC, g.id DESC
");
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(array_map(function($r) {
    $preview = '';
    if ($r['last_message']) {
        $preview = mb_substr($r['last_message'], 0, 40) . (mb_strlen($r['last_message']) > 40 ? '…' : '');
    } elseif ($r['last_media_type'] === 'image') { $preview = '📷 Image';
    } elseif ($r['last_media_type'] === 'video') { $preview = '🎬 Video';
    } elseif ($r['last_media_type'] === 'audio') { $preview = '🎵 Audio'; }

    return [
        'id'           => (int)$r['id'],
        'title'        => $r['name'],
        'description'  => $r['description'],
        'avatar'       => avatarUrl($r['avatar'], 'assets/images/default_group.png'),
        'role'         => $r['role'],
        'member_count' => (int)$r['member_count'],
        'last_message' => $preview,
        'last_at'      => $r['last_at'],
        'type'         => 'group',
    ];
}, $rows));