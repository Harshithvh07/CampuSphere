<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$q       = trim($_GET['q'] ?? '');
$user_id = $_SESSION['user_id'];

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

/*
 * Search all users (not self) whose name matches.
 * Also return whether a conversation already exists with them
 * and what its status is — so the JS can decide whether to show
 * "Send request" or "Open chat" or "Blocked".
 *
 * LEFT JOIN the conversations table in BOTH directions
 * (current user could be user_one OR user_two).
 */
$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.name,
        u.profile_image,
        GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') AS clubs,
        conv.id     AS conversation_id,
        conv.status AS conversation_status
    FROM users u
    LEFT JOIN club_members cm
        ON cm.user_id = u.id AND cm.status = 'approved'
    LEFT JOIN clubs c
        ON c.id = cm.club_id
    LEFT JOIN conversations conv
        ON (
               (conv.user_one = ? AND conv.user_two = u.id)
            OR (conv.user_two = ? AND conv.user_one = u.id)
        )
    WHERE u.name LIKE ?
      AND u.id != ?
    GROUP BY u.id, conv.id, conv.status
    LIMIT 10
");

$stmt->execute([$user_id, $user_id, "%$q%", $user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Normalise profile_image to a full URL */
$base = '/campus/';
echo json_encode(array_map(function($r) use ($base) {
    return [
        'id'                  => (int)$r['id'],
        'name'                => $r['name'],
        'profile_image'       => $r['profile_image']
            ? $base . ltrim($r['profile_image'], '/')
            : $base . 'assets/images/default_image.png',
        'clubs'               => $r['clubs'] ?? '',
        'conversation_id'     => $r['conversation_id'] ? (int)$r['conversation_id'] : null,
        'conversation_status' => $r['conversation_status'],
    ];
}, $rows));