<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$club_id = $_GET['id'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$club_id) die("Club not found");

define('BASE_URL', '/campus/');

/* Club info */
$stmt = $pdo->prepare("SELECT name, description, image, created_by FROM clubs WHERE id = ?");
$stmt->execute([$club_id]);
$club = $stmt->fetch();
if (!$club) die("Club not found");

/* Current user */
$stmtMe = $pdo->prepare("SELECT name, profile_image FROM users WHERE id = ?");
$stmtMe->execute([$user_id]);
$me = $stmtMe->fetch();
$my_avatar = (!empty($me['profile_image']))
    ? BASE_URL . ltrim($me['profile_image'], '/')
    : BASE_URL . 'assets/images/default_image.png';

/* Members */
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.profile_image, cm.role
    FROM club_members cm
    JOIN users u ON u.id = cm.user_id
    WHERE cm.club_id = ? AND cm.status = 'approved'
    ORDER BY cm.role DESC, u.name
");
$stmt->execute([$club_id]);
$members = $stmt->fetchAll();

/* Detect admin (no extra query) */
$isAdmin = false;
foreach ($members as $m) {
    if ($m['id'] == $user_id && $m['role'] === 'admin') { $isAdmin = true; break; }
}

/* Club image */
$clubImgPath = '';
if (!empty($club['image'])) {
    $fullPath = "../" . $club['image'];
    if (file_exists($fullPath)) {
        $clubImgPath = BASE_URL . ltrim($club['image'], '/');
    }
}
$clubInitial = strtoupper(mb_substr(trim($club['name']), 0, 1));

/* Posts — include poster avatar */
$stmt = $pdo->prepare("
    SELECT p.*, u.name AS user_name, u.profile_image AS user_avatar,
           (SELECT COUNT(*) FROM post_likes    WHERE post_id = p.id) AS likes,
           (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) AS comments
    FROM posts p
    JOIN users u ON u.id = p.user_id
    WHERE p.club_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$club_id]);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($club['name']) ?> — CampuSphere</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/club.css">
    <link rel="stylesheet" href="../assets/css/posts.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <div class="navbar-left">
        <a href="/campus/dashboard.php" style="text-decoration:none;"><h2>🎓 CampuSphere</h2></a>
        <a href="../dashboard.php" class="btn-back">← Dashboard</a>
    </div>
    <div class="nav-right">
        <a href="../profile.php" class="profile-link">
            <?php if (!empty($me['profile_image'])): ?>
                <img src="<?= htmlspecialchars($my_avatar) ?>" alt="Profile" class="nav-profile-img">
            <?php else: ?>
                <div class="nav-profile-img" style="background:linear-gradient(135deg,#4F46E5,#7C3AED);display:flex;align-items:center;justify-content:center;color:white;font-weight:800;font-size:14px;border:2px solid #4F46E5;">
                    <?= strtoupper(mb_substr($me['name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <?= strtoupper(htmlspecialchars($me['name'])) ?>
        </a>
        <a href="../auth/logout.php" class="logout btn-logout">Logout</a>
    </div>
</header>

<!-- CLUB HERO -->
<div class="club-hero">
    <div class="club-hero-img-wrap">
        <?php if ($clubImgPath): ?>
            <img src="<?= htmlspecialchars($clubImgPath) ?>" alt="<?= htmlspecialchars($club['name']) ?>" class="club-hero-img" id="heroClubImg">
        <?php else: ?>
            <div class="club-hero-initial" id="heroClubInitial"><?= htmlspecialchars($clubInitial) ?></div>
        <?php endif; ?>
    </div>
    <div class="club-hero-content">
        <div class="club-hero-name"><?= htmlspecialchars($club['name']) ?></div>
        <?php if ($club['description']): ?>
            <div class="club-hero-desc" id="heroClubDesc"><?= htmlspecialchars($club['description']) ?></div>
        <?php endif; ?>
        <div class="club-hero-meta">
            <div class="club-hero-chip">👥 <?= count($members) ?> member<?= count($members) != 1 ? 's' : '' ?></div>
            <div class="club-hero-chip">📝 <?= count($posts) ?> post<?= count($posts) != 1 ? 's' : '' ?></div>
            <?php if ($isAdmin): ?><div class="club-hero-chip">👑 You're an Admin</div><?php endif; ?>
        </div>
    </div>
</div>

<!-- ACTION BAR -->
<div class="club-actions-bar">
    <?php if ($isAdmin): ?>
        <button class="club-btn club-btn-primary" onclick="openEditClub()">✏️ Edit Club</button>
        <button class="club-btn club-btn-danger"  onclick="deleteClub()">🗑️ Delete Club</button>
    <?php else: ?>
        <button class="club-btn club-btn-danger"  onclick="leaveClub()">🚪 Leave Club</button>
    <?php endif; ?>
</div>

<!-- MAIN LAYOUT -->
<div class="club-layout">

    <!-- MEMBERS -->
    <aside class="members-panel">
        <div class="members-card">
            <div class="members-card-header">
                <div class="members-card-title">
                    <div class="members-title-icon">👥</div>
                    Members
                </div>
                <div class="members-count-badge"><?= count($members) ?></div>
            </div>
            <div class="members-list">
                <?php foreach ($members as $m):
                    $mAvatar = (!empty($m['profile_image']))
                        ? BASE_URL . ltrim($m['profile_image'], '/')
                        : BASE_URL . 'assets/images/default_image.png';
                ?>
                <div class="member-card" data-user="<?= $m['id'] ?>">
                    <div class="member-avatar-wrap">
                        <img src="<?= htmlspecialchars($mAvatar) ?>"
                             alt="<?= htmlspecialchars($m['name']) ?>"
                             class="member-avatar"
                             onerror="this.src='<?= BASE_URL ?>assets/images/default_image.png'">
                        <?php if ($m['role'] === 'admin'): ?>
                            <div class="member-crown" title="Admin">👑</div>
                        <?php endif; ?>
                    </div>
                    <div class="member-info">
                        <a href="../profile.php?id=<?= $m['id'] ?>" class="member-name-link">
                            <?= htmlspecialchars($m['name']) ?>
                        </a>
                        <div class="member-role <?= htmlspecialchars($m['role']) ?>">
                            <?= $m['role'] === 'admin' ? '👑' : '🎓' ?>
                            <?= ucfirst(htmlspecialchars($m['role'])) ?>
                        </div>
                    </div>
                    <?php if ($isAdmin && $m['id'] != $user_id): ?>
                    <div class="member-actions">
                        <?php if ($m['role'] === 'member'): ?>
                            <button class="member-action-btn promote-btn"
                                    onclick="promoteMember(<?= $m['id'] ?>)"
                                    title="Promote to Admin">⬆️</button>
                        <?php endif; ?>
                        <button class="member-action-btn remove-btn"
                                onclick="removeMember(<?= $m['id'] ?>)"
                                title="Remove member">✕</button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>

    <!-- FEED (read-only — no like/comment/share buttons) -->
    <main class="club-feed">
        <div class="feed-heading">
            <div class="feed-heading-left">
                <div class="feed-accent-bar"></div>
                <h3>Club Posts</h3>
            </div>
            <div class="feed-post-count"><?= count($posts) ?> post<?= count($posts) != 1 ? 's' : '' ?></div>
        </div>

        <?php if ($posts): ?>
            <?php foreach ($posts as $post):
                $posterAvatar = (!empty($post['user_avatar']))
                    ? BASE_URL . ltrim($post['user_avatar'], '/')
                    : BASE_URL . 'assets/images/default_image.png';
            ?>
            <div class="post-card" id="post-<?= $post['id'] ?>">
                <div class="post-inner">

                    <!-- Header: avatar + name + time (from posts.css) -->
                    <div class="post-header">
                        <?php if ($post['is_anonymous']): ?>
                            <div class="post-avatar-anon">🎭</div>
                        <?php else: ?>
                            <img src="<?= htmlspecialchars($posterAvatar) ?>"
                                 alt="<?= htmlspecialchars($post['user_name']) ?>"
                                 class="post-avatar"
                                 onerror="this.src='<?= BASE_URL ?>assets/images/default_image.png'">
                        <?php endif; ?>
                        <div class="post-meta">
                            <span class="post-user">
                                <?= $post['is_anonymous'] ? 'Anonymous' : htmlspecialchars($post['user_name']) ?>
                            </span>
                            <span class="post-time">
                                <?= date("d M Y · h:i A", strtotime($post['created_at'])) ?>
                            </span>
                        </div>
                        <span class="post-badge">📌 <?= htmlspecialchars($club['name']) ?></span>
                    </div>

                    <!-- Content -->
                    <div class="post-content">
                        <?= nl2br(htmlspecialchars($post['content'])) ?>
                    </div>

                    <!-- Media -->
                    <?php if ($post['media_path']): ?>
                        <div class="post-media">
                            <?php if ($post['media_type'] === 'image'): ?>
                                <img src="../<?= htmlspecialchars($post['media_path']) ?>" alt="Post image">
                            <?php elseif ($post['media_type'] === 'video'): ?>
                                <video controls>
                                    <source src="../<?= htmlspecialchars($post['media_path']) ?>">
                                </video>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- READ-ONLY footer: no buttons, just stat chips + label -->
                <div class="post-readonly-footer">
                    <div class="post-readonly-label">
                        <span class="post-readonly-dot"></span>
                        Read-only view
                    </div>
                    <div class="post-stat-chips">
                        <span class="post-stat-chip">❤️ <?= $post['likes'] ?></span>
                        <span class="post-stat-chip">💬 <?= $post['comments'] ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

        <?php else: ?>
            <div class="feed-empty">
                <span class="feed-empty-icon">💭</span>
                <h4>No posts yet</h4>
                <p>Be the first to post in <?= htmlspecialchars($club['name']) ?> from the dashboard!</p>
            </div>
        <?php endif; ?>
    </main>

</div><!-- .club-layout -->


<!-- EDIT CLUB MODAL -->
<div id="editClubModal" class="modal-overlay hidden">
    <div class="modal-box">

        <div class="modal-header">
            <div class="modal-header-icon">✏️</div>
            <div>
                <div class="modal-header-title">Edit Club</div>
                <div class="modal-header-sub">Update your club's information</div>
            </div>
        </div>

        <div class="modal-body">

            <!-- Club Name (read-only) -->
            <div class="modal-field">
                <label class="modal-label">
                    <span class="modal-label-icon">🏛️</span>
                    Club Name
                </label>
                <div class="modal-readonly"><?= htmlspecialchars($club['name']) ?></div>
            </div>

            <!-- Description -->
            <div class="modal-field">
                <label class="modal-label" for="clubDesc">
                    <span class="modal-label-icon">📝</span>
                    Description
                </label>
                <textarea id="clubDesc" class="modal-textarea"
                          placeholder="Update club description..."><?= htmlspecialchars($club['description']) ?></textarea>
            </div>

            <!-- Club Image picker with live preview -->
            <div class="modal-field">
                <label class="modal-label">
                    <span class="modal-label-icon">🖼️</span>
                    Club Photo
                </label>

                <div class="club-img-picker">

                    <!-- Live preview / initial -->
                    <?php if ($clubImgPath): ?>
                        <img src="<?= htmlspecialchars($clubImgPath) ?>"
                             alt="Club photo"
                             class="club-img-preview"
                             id="modalImgPreview">
                    <?php else: ?>
                        <div class="club-img-initial" id="modalImgInitial">
                            <?= htmlspecialchars($clubInitial) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Buttons -->
                    <div class="club-img-controls">
                        <!-- Hidden file input -->
                        <input type="file" id="clubImageInput" accept="image/*"
                               onchange="previewClubImage(this)">

                        <button type="button" class="btn-choose-photo"
                                onclick="document.getElementById('clubImageInput').click()">
                            📷 Choose Photo
                        </button>

                        <button type="button" class="btn-remove-photo"
                                id="btnRemovePhoto"
                                onclick="removeClubPhoto()"
                                <?= empty($club['image']) ? 'disabled' : '' ?>>
                            🗑️ Remove Photo
                        </button>

                        <span class="img-file-hint">PNG, JPG, WEBP · Max 2 MB</span>
                    </div>
                </div>
            </div>

        </div>

        <div class="modal-footer">
            <button class="modal-btn-cancel" onclick="closeEditClub()">✕ Cancel</button>
            <button class="modal-btn-save" id="btnSaveClub" onclick="saveClub()">💾 Save Changes</button>
        </div>

    </div>
</div>

<!-- Toast -->
<div class="club-toast" id="clubToast"></div>

<!-- Cropper Modal -->
<div id="cropperModal" style="display:none;position:fixed;inset:0;z-index:999;background:rgba(0,0,0,0.8);align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--surface);padding:20px;border-radius:24px;width:100%;max-width:500px;box-shadow:0 10px 40px rgba(0,0,0,0.3);">
        <h3 style="margin-top:0;font-family:'Fraunces',serif;color:var(--navy);">Crop Club Photo</h3>
        <div style="width:100%;max-height:50vh;overflow:hidden;background:#f1f5f9;border-radius:12px;">
            <img id="cropperImage" style="max-width:100%;display:block;">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:20px;">
            <button type="button" onclick="cancelCrop()" class="modal-btn-cancel" style="border:none;background:var(--surface-2);color:var(--text);font-weight:700;cursor:pointer;">Cancel</button>
            <button type="button" onclick="applyCrop()" class="modal-btn-save" style="border:none;background:linear-gradient(135deg,var(--indigo),var(--violet));color:white;font-weight:700;cursor:pointer;">Crop & Apply</button>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
const CURRENT_USER_ID = <?= $user_id ?>;
const CLUB_ID         = <?= $club_id ?>;
const CLUB_INITIAL    = '<?= addslashes($clubInitial) ?>';

/* Track state */
let _removePhoto = false;   // flag: user wants to remove the photo

/* ── Toast ─────────────────────────────────── */
function showToast(msg, type = '') {
    const t = document.getElementById('clubToast');
    t.textContent = msg;
    t.className = 'club-toast show' + (type ? ' ' + type : '');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => (t.className = 'club-toast'), 3200);
}

/* ── Modal open/close ───────────────────────── */
function openEditClub() {
    _removePhoto = false;
    document.getElementById('editClubModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeEditClub() {
    document.getElementById('editClubModal').classList.add('hidden');
    document.body.style.overflow = '';
    // Reset file input
    document.getElementById('clubImageInput').value = '';
}
document.getElementById('editClubModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditClub();
});

let cropper = null;
let currentFile = null;

/* ── Live image preview ─────────────────────── */
function previewClubImage(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];

    if (!file.type.startsWith('image/')) {
        showToast('⚠️ Please select an image file', 'danger'); return;
    }
    if (file.size > 2 * 1024 * 1024) {
        showToast('⚠️ Image must be under 2 MB', 'danger'); return;
    }

    currentFile = file;
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('cropperModal').style.display = 'flex';
        const image = document.getElementById('cropperImage');
        image.src = e.target.result;
        
        if (cropper) cropper.destroy();
        cropper = new Cropper(image, {
            aspectRatio: 16 / 9,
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
    document.getElementById('clubImageInput').value = '';
}

function applyCrop() {
    if (!cropper) return;
    
    cropper.getCroppedCanvas({
        width: 800,
        height: 450
    }).toBlob(function(blob) {
        const previewUrl = URL.createObjectURL(blob);
        
        swapToImgPreview(previewUrl, 'modalImgPreview', 'modalImgInitial');
        swapToImgPreview(previewUrl, 'heroClubImg', 'heroClubInitial');

        try {
            const file = new File([blob], currentFile.name || "cropped.jpg", { type: currentFile.type || "image/jpeg" });
            const dt = new DataTransfer();
            dt.items.add(file);
            document.getElementById('clubImageInput').files = dt.files;
        } catch(e) {}

        _removePhoto = false;
        document.getElementById('btnRemovePhoto').disabled = false;
        
        document.getElementById('cropperModal').style.display = 'none';
        cropper.destroy();
        showToast('📸 Photo cropped — save to apply', 'success');
    }, currentFile.type || 'image/jpeg', 0.9);
}

/* Helper: swap initial div -> img, or update existing img src */
function swapToImgPreview(src, imgId, initId) {
    const existing = document.getElementById(imgId);
    const initEl   = document.getElementById(initId);

    if (existing) {
        existing.src = src;
    } else if (initEl) {
        const img = document.createElement('img');
        img.src       = src;
        img.className = initEl.className.replace('club-img-initial', 'club-img-preview').replace('club-hero-initial', 'club-hero-img');
        img.id        = imgId;
        img.alt       = 'Club photo';
        initEl.replaceWith(img);
    }
}

/* ── Remove photo ───────────────────────────── */
function removeClubPhoto() {
    _removePhoto = true;

    // Show initial in modal
    const preview = document.getElementById('modalImgPreview');
    const initial = document.getElementById('modalImgInitial');
    if (preview) {
        const div = document.createElement('div');
        div.className = 'club-img-initial';
        div.id        = 'modalImgInitial';
        div.textContent = CLUB_INITIAL;
        preview.replaceWith(div);
    } else if (initial) {
        initial.textContent = CLUB_INITIAL;
    }

    // Show initial in hero too
    const heroImg = document.getElementById('heroClubImg');
    if (heroImg) {
        const div = document.createElement('div');
        div.className   = 'club-hero-initial';
        div.id          = 'heroClubInitial';
        div.textContent = CLUB_INITIAL;
        heroImg.replaceWith(div);
    }

    // Clear file input, disable remove btn
    document.getElementById('clubImageInput').value = '';
    document.getElementById('btnRemovePhoto').disabled = true;

    showToast('🗑️ Photo will be removed when you save', 'success');
}

/* ── Save club ──────────────────────────────── */
function saveClub() {
    const desc     = document.getElementById('clubDesc').value.trim();
    const imgInput = document.getElementById('clubImageInput');
    const formData = new FormData();

    formData.append('club_id',     CLUB_ID);
    formData.append('description', desc);
    formData.append('remove_image', _removePhoto ? '1' : '0');

    if (!_removePhoto && imgInput.files.length > 0) {
        formData.append('club_image', imgInput.files[0]);
    }

    const btn = document.getElementById('btnSaveClub');
    btn.textContent = '⏳ Saving…';
    btn.disabled = true;

    fetch('club_actions/update_club.php', { method: 'POST', body: formData })
        .then(r => r.text())
        .then(text => {
            btn.textContent = '💾 Save Changes';
            btn.disabled = false;

            if (text.trim() !== 'ok') {
                showToast('⚠️ ' + text, 'danger'); return;
            }

            closeEditClub();
            showToast('✅ Club updated successfully!', 'success');

            // Update description shown in hero
            const descEl = document.getElementById('heroClubDesc');
            if (descEl) descEl.textContent = desc;
        })
        .catch(() => {
            btn.textContent = '💾 Save Changes';
            btn.disabled = false;
            showToast('⚠️ Network error. Please try again.', 'danger');
        });
}

/* ── Member actions ─────────────────────────── */
async function promoteMember(userId) {
    if (!confirm('Promote this member to admin?')) return;
    const res  = await fetch('club_actions/promote_member.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'club_id=' + CLUB_ID + '&user_id=' + userId
    });
    const text = await res.text();
    if (text.trim() !== 'ok') { showToast('⚠️ ' + text, 'danger'); return; }

    const card = document.querySelector('.member-card[data-user="' + userId + '"]');
    if (!card) return;
    const roleEl = card.querySelector('.member-role');
    roleEl.textContent = '👑 Admin';
    roleEl.className   = 'member-role admin';
    const pb = card.querySelector('.promote-btn');
    if (pb) pb.remove();
    const wrap = card.querySelector('.member-avatar-wrap');
    if (wrap && !wrap.querySelector('.member-crown')) {
        const c = document.createElement('div');
        c.className = 'member-crown'; c.title = 'Admin'; c.textContent = '👑';
        wrap.appendChild(c);
    }
    showToast('👑 Member promoted to admin!', 'success');
}

function removeMember(id) {
    if (!confirm('Remove this member from the club?')) return;
    fetch('club_actions/remove_member.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'club_id=' + CLUB_ID + '&user_id=' + id
    }).then(r => r.text()).then(t => {
        if (t.trim() !== 'ok') { showToast('⚠️ ' + t, 'danger'); return; }
        const card = document.querySelector('.member-card[data-user="' + id + '"]');
        if (card) card.remove();
        showToast('✅ Member removed.', 'success');
    });
}

function leaveClub() {
    if (!confirm('Are you sure you want to leave this club?')) return;
    fetch('club_actions/leave_club.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'club_id=' + CLUB_ID
    }).then(() => window.location.href = '../dashboard.php');
}

function deleteClub() {
    if (!confirm('Permanently delete this club? This cannot be undone.')) return;
    fetch('club_actions/delete_club.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'club_id=' + CLUB_ID
    }).then(() => window.location.href = '../dashboard.php');
}
</script>

</body>
</html>