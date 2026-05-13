<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/session.php";

define('MSG_BASE_URL',    '/campus/');
define('MSG_UPLOAD_DIR',  __DIR__ . '/../uploads/messages/');
define('GROUP_UPLOAD_DIR', __DIR__ . '/../uploads/groups/');

define('ALLOWED_IMAGE', ['jpg','jpeg','png','gif','webp']);
define('ALLOWED_VIDEO', ['mp4','mov','webm','mkv']);
define('ALLOWED_AUDIO', ['mp3','ogg','wav','m4a','aac','opus','webm']);

/* ── JSON response helper ── */
function jsonResponse($data) {
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}

/* ── Direct conversation helpers ── */
function getConversation($pdo, $conv_id, $user_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM conversations
        WHERE id = ? AND (user_one = ? OR user_two = ?)
    ");
    $stmt->execute([$conv_id, $user_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function sharedClubsExist($pdo, $u1, $u2) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM club_members cm1
        JOIN club_members cm2 ON cm1.club_id = cm2.club_id
        WHERE cm1.user_id = ? AND cm2.user_id = ?
          AND cm1.status='approved' AND cm2.status='approved'
        LIMIT 1
    ");
    $stmt->execute([$u1, $u2]);
    return $stmt->fetchColumn();
}

function isClubMember($pdo, $club_id, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM club_members
        WHERE club_id=? AND user_id=? AND status='approved'
    ");
    $stmt->execute([$club_id, $user_id]);
    return $stmt->fetchColumn();
}

/* ── Group helpers ── */
function getGroup($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("
        SELECT g.* FROM `groups` g
        JOIN group_members gm ON gm.group_id = g.id
        WHERE g.id = ? AND gm.user_id = ?
    ");
    $stmt->execute([$group_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function isGroupAdmin($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM group_members
        WHERE group_id = ? AND user_id = ? AND role = 'admin'
    ");
    $stmt->execute([$group_id, $user_id]);
    return (bool)$stmt->fetchColumn();
}

/* ================================================================
   uploadMedia($file, $target)
   $file   = $_FILES['fieldname']
   $target = 'messages' | 'groups'

   Returns: ['type' => 'image'|'video'|'audio', 'path' => 'uploads/...']
            or null on failure
================================================================ */
function uploadMedia($file, $target = 'messages') {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) return null;

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $size = $file['size'];

    if ($size > 50 * 1024 * 1024) return null; // 50 MB cap

    if (in_array($ext, ALLOWED_IMAGE))      $type = 'image';
    elseif (in_array($ext, ALLOWED_VIDEO))  $type = 'video';
    elseif (in_array($ext, ALLOWED_AUDIO))  $type = 'audio';
    else return null;

    $dir = ($target === 'groups') ? GROUP_UPLOAD_DIR : MSG_UPLOAD_DIR;
    $sub = ($target === 'groups') ? 'uploads/groups/' : 'uploads/messages/';

    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $filename = uniqid('msg_', true) . '.' . $ext;
    $destFull = $dir . $filename;
    $destRel  = $sub . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destFull)) return null;

    return ['type' => $type, 'path' => $destRel];
}

/* Keep old name as alias so any file using uploadMediaFile() still works */
function uploadMediaFile($file, $dir) { return uploadMedia($file, 'messages'); }

/* ── URL helpers ── */
function mediaUrl($path) {
    if (!$path) return null;
    return MSG_BASE_URL . ltrim($path, '/');
}

function avatarUrl($path, $fallback = null) {
    if ($path) return MSG_BASE_URL . ltrim($path, '/');
    /* Return null — JS will render an SVG placeholder instead of
       a broken image URL like default_group.png */
    return null;
}