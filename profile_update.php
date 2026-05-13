<?php
require "config/database.php";
require "config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: profile_edit.php");
    exit;
}

/* ══════════════════════════════════════════
   HANDLE: Remove photo (set to NULL)
   Triggered by the "Remove Photo" button
═══════════════════════════════════════════ */
if (isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1') {
    $stmt = $pdo->prepare("UPDATE users SET profile_image = NULL WHERE id = ?");
    $stmt->execute([$user_id]);
    header("Location: profile_edit.php?removed=1");
    exit;
}

/* ══════════════════════════════════════════
   HANDLE: Full profile update
═══════════════════════════════════════════ */
$name       = trim($_POST['name']       ?? '');
$degree     = trim($_POST['degree']     ?? '');
$batch_year = trim($_POST['batch_year'] ?? '');
$bio        = trim($_POST['bio']        ?? '');

/* Basic validation */
if (!$name || !$degree || !$batch_year) {
    header("Location: profile_edit.php?error=" . urlencode("Name, Degree, and Batch Year are required."));
    exit;
}

/* Batch year must be a 4-digit number */
if (!preg_match('/^\d{4}$/', $batch_year) || (int)$batch_year < 2000 || (int)$batch_year > 2035) {
    header("Location: profile_edit.php?error=" . urlencode("Please enter a valid batch year (2000–2035)."));
    exit;
}

/* Bio max length */
if (mb_strlen($bio) > 300) {
    header("Location: profile_edit.php?error=" . urlencode("Bio cannot exceed 300 characters."));
    exit;
}

/* Name sanity */
if (mb_strlen($name) > 100) {
    header("Location: profile_edit.php?error=" . urlencode("Name is too long (max 100 characters)."));
    exit;
}

/* ── Handle profile image upload ── */
$profile_image_path = null;
$upload_error       = null;

$file = $_FILES['profile_image'] ?? null;
$has_new_file = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;

if ($has_new_file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $upload_error = "Image upload failed (error code " . $file['error'] . ").";
    } else {

        /* Validate file type via MIME (not just extension) */
        $allowed_mime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $mime         = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed_mime)) {
            $upload_error = "Only JPG, PNG, GIF, and WEBP images are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $upload_error = "Image must be under 5 MB.";
        } else {
            /* Build safe filename */
            $ext_map = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];
            $ext      = $ext_map[$mime];
            $dir      = "uploads/profiles/";
            $new_name = $dir . "profile_" . $user_id . "." . $ext;

            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            /* Remove any old uploads for this user (different extension) */
            foreach (['jpg','jpeg','png','gif','webp'] as $old_ext) {
                $old = $dir . "profile_" . $user_id . "." . $old_ext;
                if (file_exists($old) && $old !== $new_name) {
                    @unlink($old);
                }
            }

            if (!move_uploaded_file($file['tmp_name'], $new_name)) {
                $upload_error = "Failed to save image. Please try again.";
            } else {
                $profile_image_path = $new_name;
            }
        }
    }
}

if ($upload_error) {
    header("Location: profile_edit.php?error=" . urlencode($upload_error));
    exit;
}

/* ── Update database ── */
if ($profile_image_path) {
    /* New photo uploaded */
    $stmt = $pdo->prepare("UPDATE users SET name=?, degree=?, batch_year=?, bio=?, profile_image=? WHERE id=?");
    $stmt->execute([$name, $degree, (int)$batch_year, $bio, $profile_image_path, $user_id]);
} else {
    /* No photo change */
    $stmt = $pdo->prepare("UPDATE users SET name=?, degree=?, batch_year=?, bio=? WHERE id=?");
    $stmt->execute([$name, $degree, (int)$batch_year, $bio, $user_id]);
}

header("Location: profile_edit.php?success=1");
exit;