<?php
/**
 * club_actions/update_club.php
 * Handles: description update, image upload, image removal
 * Expected POST fields:
 *   club_id      (int)
 *   description  (string)
 *   remove_image (0|1)
 *   club_image   (file, optional)
 */
require "../../config/database.php";
require "../../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$club_id = (int)($_POST['club_id'] ?? 0);

if (!$club_id) { echo "Invalid club"; exit; }

/* Verify the caller is admin of this club */
$stmt = $pdo->prepare("
    SELECT cm.role FROM club_members cm
    WHERE cm.club_id = ? AND cm.user_id = ? AND cm.status = 'approved'
");
$stmt->execute([$club_id, $user_id]);
$row = $stmt->fetch();
if (!$row || $row['role'] !== 'admin') { echo "Unauthorized"; exit; }

/* Fetch current image path so we can delete the file if replaced/removed */
$stmt = $pdo->prepare("SELECT image FROM clubs WHERE id = ?");
$stmt->execute([$club_id]);
$current = $stmt->fetchColumn();

$description  = trim($_POST['description'] ?? '');
$remove_image = ($_POST['remove_image'] ?? '0') === '1';
$new_img_path = null;

/* ── Handle image upload ── */
$file = $_FILES['club_image'] ?? null;
$has_file = $file && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;

if ($has_file && !$remove_image) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo "Upload error (code " . $file['error'] . ")"; exit;
    }

    /* Validate MIME */
    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed)) { echo "Only JPG, PNG, GIF or WEBP allowed"; exit; }
    if ($file['size'] > 2 * 1024 * 1024) { echo "Image must be under 2 MB"; exit; }

    $ext_map = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    $ext     = $ext_map[$mime];
    $dir     = "clubs/uploads/";
    $fname   = "club_" . $club_id . "." . $ext;
    $dest    = $dir . $fname;

    /* Build path relative to project root (one level up from club_actions) */
    $root     = dirname(__DIR__);   /* /path/to/project/clubs */
    $root_dir = dirname($root) . "/" . $dir;
    if (!is_dir($root_dir)) mkdir($root_dir, 0755, true);

    /* Remove old files with different extensions */
    foreach (['jpg','jpeg','png','gif','webp'] as $old_ext) {
        $old = dirname($root) . "/" . $dir . "club_" . $club_id . "." . $old_ext;
        if (file_exists($old)) @unlink($old);
    }

    if (!move_uploaded_file($file['tmp_name'], dirname($root) . "/" . $dest)) {
        echo "Failed to save image"; exit;
    }

    $new_img_path = $dest;
}

/* ── Remove image (set to NULL, delete file) ── */
if ($remove_image) {
    if ($current) {
        $full = dirname(dirname(__DIR__)) . "/" . $current;
        if (file_exists($full)) @unlink($full);
    }
    $stmt = $pdo->prepare("UPDATE clubs SET description=?, image=NULL WHERE id=?");
    $stmt->execute([$description, $club_id]);
    echo "ok"; exit;
}

/* ── Update with or without new image ── */
if ($new_img_path) {
    /* Delete old file if different */
    if ($current && $current !== $new_img_path) {
        $full = dirname(dirname(__DIR__)) . "/" . $current;
        if (file_exists($full)) @unlink($full);
    }
    $stmt = $pdo->prepare("UPDATE clubs SET description=?, image=? WHERE id=?");
    $stmt->execute([$description, $new_img_path, $club_id]);
} else {
    $stmt = $pdo->prepare("UPDATE clubs SET description=? WHERE id=?");
    $stmt->execute([$description, $club_id]);
}

echo "ok";