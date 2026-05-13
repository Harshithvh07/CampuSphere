<?php
require "config/database.php";
require "config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

/* Fetch current user data */
$stmt = $pdo->prepare("SELECT name, degree, batch_year, bio, profile_image, email FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) die("User not found");

define('BASE_URL', '/campus/');

$profile_image = (!empty($user['profile_image']))
    ? BASE_URL . ltrim($user['profile_image'], '/')
    : '';   /* empty = show initial avatar */

/* First letter of name for initial avatar */
$initial = strtoupper(mb_substr(trim($user['name']), 0, 1));

/* Success / error messages from redirect */
$success = isset($_GET['success']) && $_GET['success'] == '1';
$removed = isset($_GET['removed']) && $_GET['removed'] == '1';
$error   = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile — CampuSphere</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,opsz,wght@0,9..144,700;0,9..144,900;1,9..144,700;1,9..144,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/profile_edit.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
</head>
<body>

<!-- ════════════════════ NAVBAR ════════════════════ -->
<header class="navbar">
    <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
    <div class="nav-right">
        <a href="profile.php" class="profile-link">
            <?php if ($profile_image): ?>
                <img src="<?= htmlspecialchars($profile_image) ?>" alt="Profile" class="nav-profile-img">
            <?php else: ?>
                <div class="nav-profile-img" style="background:linear-gradient(135deg,#4F46E5,#7C3AED);display:flex;align-items:center;justify-content:center;color:white;font-weight:800;font-size:14px;border:2px solid #4F46E5;">
                    <?= htmlspecialchars($initial) ?>
                </div>
            <?php endif; ?>
            <?= strtoupper(htmlspecialchars($user['name'])) ?>
        </a>
        <a href="auth/logout.php" class="logout btn-logout">Logout</a>
    </div>
</header>

<!-- ════════════════════ PAGE BODY ════════════════════ -->
<div class="edit-page-body">

    <!-- Page Header -->
    <div class="edit-page-header">
        <div>
            <!-- Breadcrumb -->
            <div class="edit-breadcrumb">
                <a href="dashboard.php">Dashboard</a>
                <span class="sep">›</span>
                <a href="profile.php">My Profile</a>
                <span class="sep">›</span>
                <span>Edit</span>
            </div>
            <!-- Title -->
            <div class="edit-page-title" style="margin-top:10px;">
                <div class="title-icon">✏️</div>
                Edit Profile
            </div>
        </div>

        <a href="dashboard.php" class="btn-back">
            ← Back to Dashboard
        </a>
    </div>

    <!-- ── Alert Banners ── -->
    <?php if ($success): ?>
    <div class="alert-banner success">
        <span class="alert-icon">✅</span>
        <div>
            <strong>Profile updated!</strong> Your changes have been saved successfully.
        </div>
    </div>
    <?php endif; ?>

    <?php if ($removed): ?>
    <div class="alert-banner success">
        <span class="alert-icon">🗑️</span>
        <div>
            <strong>Photo removed!</strong> Your profile now shows your initials.
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert-banner error">
        <span class="alert-icon">⚠️</span>
        <div><?= htmlspecialchars(urldecode($error)) ?></div>
    </div>
    <?php endif; ?>


    <!-- ════════════════════════════════════════
         EDIT LAYOUT: Avatar Panel + Form
    ════════════════════════════════════════ -->
    <div class="edit-layout">

        <!-- ── LEFT: Avatar Panel ── -->
        <div class="avatar-panel">
            <div class="avatar-panel-cover"></div>

            <div class="avatar-panel-body">
                <!-- Avatar preview (live JS preview on file select) -->
                <div class="avatar-preview-wrap" id="avatarWrap">
                    <?php if ($profile_image): ?>
                        <img
                            src="<?= htmlspecialchars($profile_image) ?>"
                            alt="Profile"
                            class="avatar-preview"
                            id="avatarPreview"
                            onerror="showInitialAvatar()">
                    <?php else: ?>
                        <div class="avatar-initial" id="avatarInitial"><?= htmlspecialchars($initial) ?></div>
                    <?php endif; ?>

                    <!-- Camera icon overlay to trigger file input -->
                    <div class="avatar-change-overlay" onclick="document.getElementById('fileInputHidden').click()" title="Change photo">
                        📷
                    </div>
                </div>

                <div class="avatar-name" id="previewName"><?= htmlspecialchars($user['name']) ?></div>
                <div class="avatar-degree" id="previewDegree"><?= htmlspecialchars($user['degree'] ?: 'Student') ?></div>

                <!-- Hidden real file input (controlled by main form) -->
                <input type="file" id="fileInputHidden" accept="image/*" onchange="previewPhoto(this)">

                <div class="avatar-btn-group">
                    <button type="button" class="btn-upload-photo" onclick="document.getElementById('fileInputHidden').click()">
                        🖼️ Change Photo
                    </button>

                    <!-- Remove photo form — posts to profile_update.php with remove_photo flag -->
                    <form method="POST" action="profile_update.php" id="removePhotoForm" style="display:contents;">
                        <input type="hidden" name="remove_photo" value="1">
                        <button type="submit" class="btn-remove-photo" onclick="return confirmRemove()">
                            🗑️ Remove Photo
                        </button>
                    </form>
                </div>

                <div class="selected-file-name" id="selectedFileName"></div>

                <div class="avatar-panel-divider"></div>

                <!-- Quick info preview -->
                <div class="avatar-panel-info">
                    <div class="avatar-info-row">
                        <div class="avatar-info-icon">📧</div>
                        <div class="avatar-info-text">
                            <div class="avatar-info-label">Email</div>
                            <div class="avatar-info-val"><?= htmlspecialchars($user['email']) ?></div>
                        </div>
                    </div>
                    <div class="avatar-info-row">
                        <div class="avatar-info-icon">📅</div>
                        <div class="avatar-info-text">
                            <div class="avatar-info-label">Batch Year</div>
                            <div class="avatar-info-val" id="previewBatch"><?= htmlspecialchars($user['batch_year'] ?: '—') ?></div>
                        </div>
                    </div>
                    <div class="avatar-info-row">
                        <div class="avatar-info-icon">🔒</div>
                        <div class="avatar-info-text">
                            <div class="avatar-info-label">Account</div>
                            <div class="avatar-info-val">@kristujayanti.com</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── RIGHT: Edit Form ── -->
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-header-icon">📝</div>
                <div>
                    <div class="form-card-header-title">Personal Information</div>
                    <div class="form-card-header-sub">Update your profile details below</div>
                </div>
            </div>

            <div class="form-body">
                <form method="POST" action="profile_update.php" enctype="multipart/form-data" id="editProfileForm" onsubmit="handleSubmit(this)">

                    <!-- Hidden: synced file from sidebar picker -->
                    <input type="hidden" name="remove_photo" value="0" id="removePhotoFlag">

                    <!-- ── Full Name ── -->
                    <div class="field-group">
                        <label class="field-label" for="nameInput">
                            <span class="field-label-icon">👤</span>
                            Full Name <span class="field-required">*</span>
                        </label>
                        <div class="field-input-wrap">
                            <span class="field-icon">✏️</span>
                            <input
                                type="text"
                                id="nameInput"
                                name="name"
                                class="field-input"
                                value="<?= htmlspecialchars($user['name']) ?>"
                                placeholder="Your full name"
                                required
                                oninput="syncName(this.value)">
                        </div>
                    </div>

                    <!-- ── Degree + Batch (two-col) ── -->
                    <div class="field-row">
                        <div class="field-group">
                            <label class="field-label" for="degreeInput">
                                <span class="field-label-icon">🎓</span>
                                Degree <span class="field-required">*</span>
                            </label>
                            <div class="field-input-wrap">
                                <span class="field-icon">📚</span>
                                <input
                                    type="text"
                                    id="degreeInput"
                                    name="degree"
                                    class="field-input"
                                    value="<?= htmlspecialchars($user['degree']) ?>"
                                    placeholder="e.g. B.Sc Computer Science"
                                    required
                                    oninput="syncDegree(this.value)">
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="field-label" for="batchInput">
                                <span class="field-label-icon">📅</span>
                                Batch Year <span class="field-required">*</span>
                            </label>
                            <div class="field-input-wrap">
                                <span class="field-icon">🗓️</span>
                                <input
                                    type="number"
                                    id="batchInput"
                                    name="batch_year"
                                    class="field-input"
                                    value="<?= htmlspecialchars($user['batch_year']) ?>"
                                    placeholder="e.g. 2024"
                                    min="2000" max="2035"
                                    required
                                    oninput="syncBatch(this.value)">
                            </div>
                        </div>
                    </div>

                    <!-- ── Bio ── -->
                    <div class="field-group">
                        <label class="field-label" for="bioInput">
                            <span class="field-label-icon">💬</span>
                            Bio
                        </label>
                        <textarea
                            id="bioInput"
                            name="bio"
                            class="field-input"
                            placeholder="Tell everyone something about yourself… your vibe, your interests, your campus story ✨"
                            maxlength="300"
                            oninput="updateCharCount(this)"
                        ><?= htmlspecialchars($user['bio']) ?></textarea>
                        <div class="field-hint">
                            <span class="field-hint-text">Max 300 characters</span>
                            <span class="char-counter" id="charCounter">
                                <?= mb_strlen($user['bio']) ?>/300
                            </span>
                        </div>
                    </div>

                    <!-- ── Profile Photo (hidden, synced from sidebar) ── -->
                    <input type="file" name="profile_image" id="formPhotoInput" style="display:none;" accept="image/*">

                    <div class="form-divider"></div>

                    <!-- ── Footer ── -->
                    <div class="form-footer">
                        <div>
                            <a href="profile.php" class="btn-discard">✕ Discard Changes</a>
                        </div>
                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                            <span class="form-footer-note">🔒 Changes are saved securely</span>
                            <button type="submit" class="btn-submit" id="submitBtn">
                                <span class="btn-text">Save Changes ✦</span>
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
        <!-- / FORM CARD -->

    </div>
    <!-- / EDIT LAYOUT -->

</div>
<!-- / PAGE BODY -->

<!-- Toast -->
<div class="edit-toast" id="editToast"></div>

<!-- Cropper Modal -->
<div id="cropperModal" style="display:none;position:fixed;inset:0;z-index:999;background:rgba(0,0,0,0.8);align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--surface);padding:20px;border-radius:24px;width:100%;max-width:500px;box-shadow:0 10px 40px rgba(0,0,0,0.3);">
        <h3 style="margin-top:0;font-family:'Fraunces',serif;color:var(--navy);">Crop Photo</h3>
        <div style="width:100%;max-height:50vh;overflow:hidden;background:#f1f5f9;border-radius:12px;">
            <img id="cropperImage" style="max-width:100%;display:block;">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:20px;">
            <button type="button" onclick="cancelCrop()" class="btn-discard" style="padding:10px 20px;border-radius:99px;border:none;background:var(--surface-2);color:var(--text);font-weight:700;cursor:pointer;">Cancel</button>
            <button type="button" onclick="applyCrop()" class="btn-submit" style="padding:10px 20px;border-radius:99px;border:none;background:linear-gradient(135deg,var(--indigo),var(--violet));color:white;font-weight:700;cursor:pointer;">Crop & Apply</button>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
/* ──────────────────────────────────────────────
   Live sidebar preview syncs
────────────────────────────────────────────── */
function syncName(val) {
    document.getElementById('previewName').textContent = val || '—';
    // Also update initial if no photo shown
    const ini = document.getElementById('avatarInitial');
    if (ini) ini.textContent = (val || 'U')[0].toUpperCase();
}
function syncDegree(val) {
    document.getElementById('previewDegree').textContent = val || 'Student';
}
function syncBatch(val) {
    document.getElementById('previewBatch').textContent = val || '—';
}

/* ──────────────────────────────────────────────
   Bio character counter
────────────────────────────────────────────── */
function updateCharCount(el) {
    const len   = el.value.length;
    const max   = 300;
    const counter = document.getElementById('charCounter');
    counter.textContent = len + '/' + max;
    counter.classList.toggle('near-limit', len >= 240 && len < max);
    counter.classList.toggle('at-limit',   len >= max);
}

let cropper = null;
let currentFile = null;

function previewPhoto(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];

    if (!file.type.startsWith('image/')) {
        showToast('⚠️ Please select an image file', 'danger'); return;
    }
    if (file.size > 5 * 1024 * 1024) {
        showToast('⚠️ Image must be under 5 MB', 'danger'); return;
    }

    currentFile = file;
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('cropperModal').style.display = 'flex';
        const image = document.getElementById('cropperImage');
        image.src = e.target.result;
        
        if (cropper) cropper.destroy();
        cropper = new Cropper(image, {
            aspectRatio: 1,
            viewMode: 1,
            autoCropArea: 1,
            background: false
        });
    };
    reader.readAsDataURL(file);
}

function cancelCrop() {
    document.getElementById('cropperModal').style.display = 'none';
    if (cropper) cropper.destroy();
    document.getElementById('fileInputHidden').value = '';
}

function applyCrop() {
    if (!cropper) return;
    
    cropper.getCroppedCanvas({
        width: 400,
        height: 400
    }).toBlob(function(blob) {
        // Create preview
        const previewUrl = URL.createObjectURL(blob);
        const wrap = document.getElementById('avatarWrap');
        const ini = document.getElementById('avatarInitial');
        
        if (ini) {
            const img = document.createElement('img');
            img.src = previewUrl;
            img.className = 'avatar-preview';
            img.id = 'avatarPreview';
            img.alt = 'Preview';
            ini.replaceWith(img);
        } else {
            document.getElementById('avatarPreview').src = previewUrl;
        }

        document.getElementById('selectedFileName').textContent = '📎 Cropped image applied';

        // Transfer to form input
        try {
            const file = new File([blob], currentFile.name || "cropped.jpg", { type: currentFile.type || "image/jpeg" });
            const dt = new DataTransfer();
            dt.items.add(file);
            document.getElementById('formPhotoInput').files = dt.files;
        } catch(e) { }

        document.getElementById('removePhotoFlag').value = '0';
        document.getElementById('cropperModal').style.display = 'none';
        cropper.destroy();
        showToast('📸 Photo cropped — save to apply', 'success');
    }, currentFile.type || 'image/jpeg', 0.9);
}

/* Show initial if avatar image breaks */
function showInitialAvatar() {
    const img = document.getElementById('avatarPreview');
    if (!img) return;
    const initial = (document.getElementById('previewName').textContent || 'U')[0].toUpperCase();
    const div = document.createElement('div');
    div.className = 'avatar-initial';
    div.id = 'avatarInitial';
    div.textContent = initial;
    img.replaceWith(div);
}

/* ──────────────────────────────────────────────
   Confirm remove photo
────────────────────────────────────────────── */
function confirmRemove() {
    if (!confirm('Remove your profile photo? Your initial will be shown instead.')) return false;
    return true;
}

/* ──────────────────────────────────────────────
   Submit loading state
────────────────────────────────────────────── */
function handleSubmit(form) {
    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
}

/* ──────────────────────────────────────────────
   Toast
────────────────────────────────────────────── */
function showToast(msg, type = '') {
    const t = document.getElementById('editToast');
    t.textContent = msg;
    t.className = 'edit-toast show' + (type ? ' ' + type : '');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.className = 'edit-toast', 3000);
}

/* Auto-show success/error from URL */
<?php if ($success): ?>
showToast('✅ Profile updated successfully!', 'success');
<?php elseif ($removed): ?>
showToast('🗑️ Profile photo removed!', 'success');
<?php elseif ($error): ?>
showToast('⚠️ <?= addslashes(urldecode($error)) ?>', 'danger');
<?php endif; ?>

/* Init char counter */
(function() {
    const bio = document.getElementById('bioInput');
    if (bio) updateCharCount(bio);
})();
</script>

</body>
</html>