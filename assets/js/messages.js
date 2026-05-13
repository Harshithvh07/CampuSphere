/* ================================================================
   CampuSphere — messages.js  (v2.1)
   Fixes in this version:
     ✓ Group modal z-index raised so it overlays the messages panel
     ✓ "New Group" button wired to showCreateGroup()
     ✓ unblockConv() added + blockConv() shows unblock option
     ✓ Blocked conversations appear in chat list with "Unblock" chip
     ✓ Add Members / View Members buttons visible in group chat header
================================================================ */

/* ── DOM refs ── */
const searchInput      = document.getElementById("search");
const searchResults    = document.getElementById("searchResults");
const conversationsBox = document.getElementById("conversations");

/* ── Active chat state ── */
let activeConvId   = null;
let activeGroupId  = null;
let activeType     = null;
let activeGroupData = null;  /* caches current group info for settings modal */
let pollTimer      = null;
let mediaRecorder  = null;
let audioChunks    = [];
let isRecording    = false;

/* ── Constants ── */
const BASE        = '/campus/';
const MSG_BASE    = BASE + 'messages/';
const DEFAULT_AVT = BASE + 'assets/images/default_image.png';

/* SVG avatar for groups that have no uploaded image — no file dependency */
function groupSvgAvatar(name) {
    const letter = (name || '?').charAt(0).toUpperCase();
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 38 38">
        <rect width="38" height="38" rx="10" fill="#4F46E5"/>
        <text x="19" y="24" font-family="sans-serif" font-size="17" font-weight="700"
              fill="white" text-anchor="middle">${letter}</text>
    </svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}

/* ================================================================
   PANEL TOGGLE
================================================================ */
function toggleMessages() {
    const panel = document.getElementById("messagesPanel");
    panel.classList.toggle("hidden");
    if (!panel.classList.contains("hidden")) {
        loadChats();
        loadRequests();
    }
}

/* ================================================================
   SEARCH USERS
   Friends → click opens chat directly
   Strangers → "Say hi…" + Send request
   Blocked / Pending → labelled chip
================================================================ */
if (searchInput) {
    let searchTimeout = null;
    searchInput.addEventListener("keyup", e => {
        clearTimeout(searchTimeout);
        const q = e.target.value.trim();
        if (q.length < 2) { searchResults.innerHTML = ""; return; }
        searchTimeout = setTimeout(() => runSearch(q), 280);
    });
}

async function runSearch(q) {
    try {
        const res   = await fetch(MSG_BASE + "search_users.php?q=" + encodeURIComponent(q));
        const users = await res.json();

        if (!users.length) {
            searchResults.innerHTML = `<p style="padding:10px 12px;font-size:13px;color:var(--m-faint);">No users found</p>`;
            return;
        }

        searchResults.innerHTML = users.map(u => {
            const status = u.conversation_status;
            const convId = u.conversation_id;
            const clubs  = u.clubs
                ? `<small style="display:block;font-size:11px;color:var(--m-faint);margin-top:1px;">${escHtml(u.clubs)}</small>`
                : '';

            if (status === 'accepted') {
                return `
                <div class="item" onclick="openDirectChat(${convId},'${escHtml(u.name).replace(/'/g,"\\'")}','${u.profile_image}')">
                    <img src="${u.profile_image}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                    <div style="flex:1;min-width:0;"><b>${escHtml(u.name)}</b>${clubs}</div>
                    <span style="font-size:11px;font-weight:700;color:var(--m-indigo);white-space:nowrap;">💬 Open</span>
                </div>`;
            }
            if (status === 'pending') {
                return `
                <div class="item">
                    <img src="${u.profile_image}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                    <div style="flex:1;min-width:0;"><b>${escHtml(u.name)}</b>${clubs}</div>
                    <span style="font-size:11px;color:var(--m-faint);white-space:nowrap;">⏳ Pending</span>
                </div>`;
            }
            if (status === 'blocked') {
                return `
                <div class="item">
                    <img src="${u.profile_image}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                    <div style="flex:1;min-width:0;"><b>${escHtml(u.name)}</b>${clubs}</div>
                    <span style="font-size:11px;font-weight:700;color:#EF4444;white-space:nowrap;">🔒 Blocked</span>
                </div>`;
            }
            /* New user — send a request */
            return `
            <div class="item" style="flex-direction:column;align-items:flex-start;gap:8px;">
                <div style="display:flex;align-items:center;gap:10px;width:100%;">
                    <img src="${u.profile_image}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                    <div style="flex:1;min-width:0;"><b>${escHtml(u.name)}</b>${clubs}</div>
                </div>
                <div style="display:flex;gap:7px;width:100%;">
                    <input id="hi-${u.id}" placeholder="Say hi…"
                        style="flex:1;padding:7px 11px;border:1.5px solid var(--m-border);border-radius:var(--m-r-full);font-size:13px;outline:none;font-family:inherit;background:var(--m-surface-2);color:var(--m-text);">
                    <button onclick="sendReq(${u.id})"
                        style="padding:7px 14px;border-radius:var(--m-r-full);background:linear-gradient(135deg,var(--m-indigo),var(--m-violet));color:white;border:none;font-size:12.5px;font-weight:700;cursor:pointer;">Send</button>
                </div>
            </div>`;
        }).join("");
    } catch(e) {
        searchResults.innerHTML = `<p style="padding:10px 12px;font-size:13px;color:var(--m-faint);">Search failed</p>`;
    }
}

/* ================================================================
   SEND REQUEST
================================================================ */
async function sendReq(uid) {
    const inputEl = document.getElementById("hi-" + uid);
    const message = inputEl ? inputEl.value.trim() : "";

    const res  = await fetch(MSG_BASE + "send_request.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "user_id=" + uid + "&message=" + encodeURIComponent(message)
    });
    const text = await res.text();

    /* If already accepted from other side, open existing chat */
    try {
        const json = JSON.parse(text);
        if (json.status === "already_accepted" && json.conversation_id) {
            openDirectChat(json.conversation_id, "", DEFAULT_AVT);
            searchResults.innerHTML = "";
            if (searchInput) searchInput.value = "";
            return;
        }
    } catch(_) {}

    if (text.trim() === "sent") {
        showNotif("✅ Request sent!");
        const item = inputEl?.closest(".item");
        if (item) item.innerHTML = `<span style="font-size:13px;color:var(--m-faint);padding:4px 0;">Request sent ✓</span>`;
    } else {
        showNotif("⚠️ " + text.trim(), "danger");
    }
}

/* ================================================================
   LOAD REQUESTS  (right panel)
================================================================ */
async function loadRequests() {
    const box = document.getElementById("requests");
    if (!box) return;

    try {
        const res  = await fetch(MSG_BASE + "fetch_requests.php");
        const data = await res.json();

        const dot = document.getElementById("msgRequestDot");
        if (dot) dot.style.visibility = data.length ? 'visible' : 'hidden';

        const reqPanel = document.querySelector(".requests-panel");
        const layout = document.querySelector(".messages-layout");

        if (!data.length) {
            if (reqPanel) reqPanel.style.display = 'none';
            if (layout) layout.style.gridTemplateColumns = '280px 1fr';
            box.innerHTML = '';
            return;
        } else {
            if (reqPanel) reqPanel.style.display = 'block';
            if (layout) layout.style.gridTemplateColumns = '280px 1fr 220px';
        }

        box.innerHTML = data.map(r => `
            <div class="item" style="flex-direction:column;align-items:flex-start;gap:8px;" id="req-item-${r.id}">
                <div style="display:flex;align-items:center;gap:10px;width:100%;">
                    <img src="${r.profile_image}" style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                    <div style="flex:1;min-width:0;">
                        <b style="font-size:13.5px;">${escHtml(r.name)}</b>
                        ${r.intro_message ? `<div style="font-size:12px;color:var(--m-faint);margin-top:1px;">"${escHtml(r.intro_message)}"</div>` : ''}
                    </div>
                </div>
                <div style="display:flex;gap:7px;width:100%;">
                    <button onclick="handleReq(${r.id},'accept')"
                        style="flex:1;padding:7px;border-radius:var(--m-r-md);background:linear-gradient(135deg,#059669,#10B981);color:white;border:none;font-size:12.5px;font-weight:700;cursor:pointer;">✓ Accept</button>
                    <button onclick="handleReq(${r.id},'reject')"
                        style="flex:1;padding:7px;border-radius:var(--m-r-md);background:linear-gradient(135deg,#DC2626,#EF4444);color:white;border:none;font-size:12.5px;font-weight:700;cursor:pointer;">✕ Reject</button>
                </div>
            </div>`).join("");
    } catch(e) {
        console.error("loadRequests failed", e);
    }
}

/* ================================================================
   HANDLE REQUEST  (accept / reject)
================================================================ */
async function handleReq(id, action) {
    await fetch(BASE + "messages/" + action + "_request.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "conversation_id=" + id
    });
    document.getElementById("req-item-" + id)?.remove();
    loadRequests();
    if (action === "accept") { await loadChats(); showNotif("✅ Request accepted!"); }
}

/* ================================================================
   LOAD CHATS
   Renders: accepted direct chats (normal), blocked direct (greyed
   with Unblock button), group chats — all merged + sorted.
================================================================ */
async function loadChats() {
    if (!conversationsBox) return;

    try {
        const [dRes, gRes] = await Promise.all([
            fetch(MSG_BASE + "conversations.php"),
            fetch(MSG_BASE + "fetch_groups.php")
        ]);

        const directs = await dRes.json().catch(() => []);
        const groups  = await gRes.json().catch(() => []);

        /* Separate blocked from normal */
        const accepted = Array.isArray(directs) ? directs.filter(c => c.status !== 'blocked') : [];
        const blocked  = Array.isArray(directs) ? directs.filter(c => c.status === 'blocked')  : [];
        const grps     = Array.isArray(groups)  ? groups  : [];

        /* Merge accepted + groups, sort by last_at */
        const active = [...accepted, ...grps].sort((a, b) => {
            if (!a.last_at && !b.last_at) return 0;
            if (!a.last_at) return 1;
            if (!b.last_at) return -1;
            return new Date(b.last_at) - new Date(a.last_at);
        });

        conversationsBox.innerHTML = "";

        /* ── Active chats ── */
        if (!active.length && !blocked.length) {
            conversationsBox.innerHTML = `<p style="font-size:13px;color:var(--m-faint);font-style:italic;padding:20px 12px;text-align:center;">No conversations yet<br><span style="font-size:11px;">Search for someone to start chatting</span></p>`;
        }

        active.forEach(c => {
            const isGroup  = c.type === 'group';
            const avatar   = isGroup ? (c.avatar || groupSvgAvatar(c.title)) : (c.profile_image || DEFAULT_AVT);
            const isActive = isGroup ? (activeGroupId === c.id) : (activeConvId === c.id);

            const div = document.createElement("div");
            div.className = "item";
            if (isActive) div.style.cssText = "background:var(--m-lavender);border-left:3px solid var(--m-indigo);padding-left:9px;";

            div.onclick = () => isGroup
                ? openGroupChat(c.id, c.title, c.avatar, c.description)
                : openDirectChat(c.id, c.title, c.profile_image);

            const groupBadge = isGroup
                ? `<span style="font-size:9px;font-weight:800;background:var(--m-lavender);color:var(--m-indigo);border-radius:99px;padding:1px 7px;border:1px solid var(--m-lav-mid);margin-left:4px;">GROUP</span>`
                : '';

            div.innerHTML = `
                <img src="${avatar}" onerror="this.src='${DEFAULT_AVT}'"
                    style="width:38px;height:38px;border-radius:${isGroup?'10px':'50%'};object-fit:cover;flex-shrink:0;">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:13.5px;display:flex;align-items:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escHtml(c.title)}${groupBadge}</div>
                    ${c.last_message ? `<div style="font-size:11.5px;color:var(--m-faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px;margin-top:1px;">${escHtml(c.last_message)}</div>` : ''}
                </div>`;
            conversationsBox.appendChild(div);
        });

        /* ── Blocked conversations section ── */
        if (blocked.length) {
            const sep = document.createElement("div");
            sep.style.cssText = "padding:10px 12px 4px;font-size:10.5px;font-weight:800;color:var(--m-faint);text-transform:uppercase;letter-spacing:0.8px;display:flex;align-items:center;gap:6px;";
            sep.innerHTML = `<span style="flex:1;height:1px;background:var(--m-border);"></span><span>Blocked</span><span style="flex:1;height:1px;background:var(--m-border);"></span>`;
            conversationsBox.appendChild(sep);

            blocked.forEach(c => {
                const div = document.createElement("div");
                div.className = "item";
                div.style.cssText = "opacity:0.6;";

                div.innerHTML = `
                    <img src="${c.profile_image || DEFAULT_AVT}" onerror="this.src='${DEFAULT_AVT}'"
                        style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;filter:grayscale(60%);">
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:13px;">${escHtml(c.title)}</div>
                        <div style="font-size:11px;color:var(--m-faint);">🔒 Blocked</div>
                    </div>
                    <button onclick="unblockConv(${c.id}, this)"
                        style="flex-shrink:0;padding:5px 12px;border-radius:var(--m-r-full);background:var(--m-surface-2);border:1.5px solid var(--m-border);color:var(--m-text-muted);font-size:11.5px;font-weight:700;cursor:pointer;font-family:inherit;white-space:nowrap;transition:all 0.15s;">
                        Unblock
                    </button>`;
                conversationsBox.appendChild(div);
            });
        }
    } catch(e) {
        console.error("loadChats failed", e);
    }
}

/* ================================================================
   OPEN DIRECT CHAT
================================================================ */
function openDirectChat(convId, name, avatar) {
    stopPoll();
    activeConvId  = convId;
    activeGroupId = null;
    activeType    = 'direct';
    searchResults.innerHTML = "";
    if (searchInput) searchInput.value = "";
    setChatHeader(name || '', avatar || DEFAULT_AVT, false, convId);
    const msgBox = document.getElementById("messages");
    if (msgBox) msgBox.dataset.count = "0";
    loadMsgs();
    startPoll(loadMsgs, 4000);
}

/* ================================================================
   OPEN GROUP CHAT
================================================================ */
function openGroupChat(groupId, name, avatar, description) {
    stopPoll();
    activeGroupId  = groupId;
    activeConvId   = null;
    activeType     = 'group';
    /* Cache group data so settings modal doesn't need a round-trip */
    activeGroupData = { id: groupId, title: name, avatar: avatar || null, description: description || '' };
    searchResults.innerHTML = "";
    if (searchInput) searchInput.value = "";
    setChatHeader(name || '', avatar || groupSvgAvatar(name), true, groupId);
    const msgBox = document.getElementById("messages");
    if (msgBox) msgBox.dataset.count = "0";
    loadGroupMsgs();
    startPoll(loadGroupMsgs, 4000);
}

/* ── Chat header ── */
function setChatHeader(name, avatar, isGroup, id) {
    const header = document.getElementById("chatHeader");
    if (!header) return;
    header.style.display = "flex";
    /* Use SVG placeholder for groups with no avatar — avoids broken image */
    const avatarSrc = isGroup ? (avatar || groupSvgAvatar(name)) : (avatar || DEFAULT_AVT);
    header.innerHTML = `
        <img src="${avatarSrc}" onerror="this.src='${DEFAULT_AVT}'"
            style="width:36px;height:36px;border-radius:${isGroup?'10px':'50%'};object-fit:cover;flex-shrink:0;border:2px solid var(--m-lav-mid);">
        <div style="flex:1;min-width:0;overflow:hidden;">
            <div style="font-weight:800;font-size:14px;color:var(--m-navy);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escHtml(name)}</div>
            <div style="font-size:11.5px;color:var(--m-faint);">${isGroup ? '👥 Group Chat' : '💬 Direct Message'}</div>
        </div>
        <div style="display:flex;gap:6px;align-items:center;flex-shrink:0;margin-left:8px;">
            ${isGroup ? `
                <button onclick="showGroupMembers(${id})" class="chat-hdr-btn chat-hdr-btn-indigo">👥 Members</button>
                <button onclick="showAddMember(${id})"   class="chat-hdr-btn chat-hdr-btn-indigo">➕ Add</button>
                <button onclick="showGroupSettings(${id})" class="chat-hdr-btn chat-hdr-btn-indigo">⚙ Settings</button>
            ` : `
                <button onclick="blockConv(${id})"       class="chat-hdr-btn chat-hdr-btn-danger">🚫 Block</button>
            `}
        </div>`;
}

/* ================================================================
   LOAD MESSAGES
================================================================ */
async function loadMsgs() {
    if (!activeConvId) return;
    try {
        const res  = await fetch(MSG_BASE + "fetch_messages.php?conversation_id=" + activeConvId);
        const msgs = await res.json();
        renderMessages(msgs);
    } catch(e) { console.error("loadMsgs error", e); }
}

async function loadGroupMsgs() {
    if (!activeGroupId) return;
    try {
        const res  = await fetch(MSG_BASE + "fetch_group_messages.php?group_id=" + activeGroupId);
        const msgs = await res.json();
        renderMessages(msgs);
    } catch(e) { console.error("loadGroupMsgs error", e); }
}

/* ================================================================
   RENDER MESSAGES
================================================================ */
function renderMessages(msgs) {
    const box = document.getElementById("messages");
    if (!box) return;

    if (!Array.isArray(msgs) || msgs.length === 0) {
        box.innerHTML = `<div class="msg-empty-state"><div class="msg-empty-icon">💬</div><div class="msg-empty-title">No messages yet</div><div class="msg-empty-sub">Say something!</div></div>`;
        box.dataset.count = "0";
        return;
    }

    const prev = parseInt(box.dataset.count || "0", 10);
    if (msgs.length === prev) return;
    box.dataset.count = String(msgs.length);

    const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
    box.innerHTML = "";

    msgs.forEach(m => {
        const isMe = Number(m.sender_id) === Number(CURRENT_USER_ID);
        const row  = document.createElement("div");
        row.className = "chat-msg " + (isMe ? "me" : "them");

        const avt = `<img src="${m.profile_image || DEFAULT_AVT}" class="chat-avatar" onerror="this.src='${DEFAULT_AVT}'">`;
        let body  = "";

        if (m.message) body += `<div class="chat-text">${escHtml(m.message)}</div>`;

        if (m.media_url) {
            if (m.media_type === "image") {
                body += `<img src="${m.media_url}" class="chat-media-img" onclick="openLightbox('${m.media_url}')" alt="image">`;
            } else if (m.media_type === "video") {
                body += `<video src="${m.media_url}" class="chat-media-video" controls preload="metadata"></video>`;
            } else if (m.media_type === "audio") {
                body += `<audio src="${m.media_url}" class="chat-media-audio" controls></audio>`;
            }
        }

        row.innerHTML = `
            ${!isMe ? avt : ""}
            <div class="chat-bubble">
                ${(!isMe && activeType === "group") ? `<div class="chat-name">${escHtml(m.name)}</div>` : ""}
                ${body}
                <div class="chat-time">${formatTime(m.created_at)}</div>
            </div>
            ${isMe ? avt : ""}`;

        box.appendChild(row);
    });

    if (atBottom) box.scrollTop = box.scrollHeight;
}

/* ================================================================
   SEND MESSAGES
================================================================ */
async function sendMsg() {
    if (activeType === "group") { sendGroupMsg(); return; }
    if (!activeConvId) return;

    const msgInput  = document.getElementById("msg");
    const fileInput = document.getElementById("mediaInput");
    const text = msgInput?.value.trim() ?? "";
    const file = fileInput?.files?.length ? fileInput.files[0] : null;
    if (!text && !file) return;

    const fd = new FormData();
    fd.append("conversation_id", activeConvId);
    if (text) fd.append("message", text);
    if (file) fd.append("media", file);

    if (msgInput) msgInput.value = "";
    clearMediaPreview();

    try {
        const res  = await fetch(MSG_BASE + "send_message.php", { method: "POST", body: fd });
        const data = await res.json();
        if (data.status === "sent" || data.status === "ok") loadMsgs();
        else showNotif("⚠️ " + (data.error || "Send failed"), "danger");
    } catch(e) {
        showNotif("⚠️ Network error", "danger");
    }
}

async function sendGroupMsg() {
    if (!activeGroupId) return;

    const msgInput  = document.getElementById("msg");
    const fileInput = document.getElementById("mediaInput");
    const text = msgInput?.value.trim() ?? "";
    const file = fileInput?.files?.length ? fileInput.files[0] : null;
    if (!text && !file) return;

    const fd = new FormData();
    fd.append("group_id", activeGroupId);
    if (text) fd.append("message", text);
    if (file) fd.append("media", file);

    if (msgInput) msgInput.value = "";
    clearMediaPreview();

    try {
        const res  = await fetch(MSG_BASE + "send_group_message.php", { method: "POST", body: fd });
        const data = await res.json();
        if (data.status === "sent") loadGroupMsgs();
        else showNotif("⚠️ " + (data.error || "Send failed"), "danger");
    } catch(e) {
        showNotif("⚠️ Network error", "danger");
    }
}

/* Enter to send */
document.getElementById("msg")?.addEventListener("keydown", e => {
    if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); sendMsg(); }
});

/* ================================================================
   BLOCK  +  UNBLOCK
================================================================ */
async function blockConv(convId) {
    if (!confirm("Block this conversation? They won't be able to message you.")) return;

    const fd = new FormData();
    fd.append("conversation_id", convId);
    await fetch(MSG_BASE + "block.php", { method: "POST", body: fd });

    showNotif("🚫 User blocked.");
    clearChat();
    loadChats();
}

async function unblockConv(convId, btn) {
    btn.disabled = true;
    btn.textContent = "…";

    const fd = new FormData();
    fd.append("conversation_id", convId);

    try {
        const res  = await fetch(MSG_BASE + "unblock.php", { method: "POST", body: fd });
        const data = await res.json();

        if (data.status === "unblocked") {
            showNotif("✅ User unblocked! You can chat again.");
            loadChats();
        } else {
            showNotif("⚠️ " + (data.error || "Unblock failed"), "danger");
            btn.disabled = false;
            btn.textContent = "Unblock";
        }
    } catch(e) {
        showNotif("⚠️ Network error", "danger");
        btn.disabled = false;
        btn.textContent = "Unblock";
    }
}

/* ================================================================
   MEDIA ATTACHMENT
================================================================ */
function triggerMediaPicker() {
    document.getElementById("mediaInput")?.click();
}

document.getElementById("mediaInput")?.addEventListener("change", function() {
    const file = this.files[0];
    if (!file) return;
    const preview = document.getElementById("mediaPreview");
    if (!preview) return;

    const url  = URL.createObjectURL(file);
    const type = file.type.split("/")[0];
    const rmBtn = `<button onclick="clearMediaPreview()" style="background:none;border:none;color:#EF4444;font-size:18px;cursor:pointer;padding:0 4px;align-self:flex-start;line-height:1;flex-shrink:0;">✕</button>`;

    if (type === "image")      preview.innerHTML = `<img src="${url}" style="max-height:80px;border-radius:8px;object-fit:cover;">${rmBtn}`;
    else if (type === "video") preview.innerHTML = `<video src="${url}" style="max-height:80px;border-radius:8px;" controls></video>${rmBtn}`;
    else if (type === "audio") preview.innerHTML = `<audio src="${url}" controls style="height:36px;flex:1;"></audio>${rmBtn}`;
    else                       preview.innerHTML = `<span style="font-size:12px;color:var(--m-faint);flex:1;">${escHtml(file.name)}</span>${rmBtn}`;

    preview.style.cssText = "display:flex;align-items:center;gap:8px;padding:6px 14px;background:var(--m-surface);border-top:1px solid var(--m-border);";
});

function clearMediaPreview() {
    const fi = document.getElementById("mediaInput");
    if (fi) fi.value = "";
    const p = document.getElementById("mediaPreview");
    if (p) { p.innerHTML = ""; p.style.display = "none"; }
}

/* ================================================================
   AUDIO RECORDING
================================================================ */
async function toggleRecording() {
    const btn = document.getElementById("recordBtn");
    if (isRecording) {
        mediaRecorder?.stop();
        isRecording = false;
        if (btn) { btn.textContent = "🎙️"; btn.style.color = ""; btn.title = "Record voice message"; }
        return;
    }
    try {
        const stream  = await navigator.mediaDevices.getUserMedia({ audio: true });
        audioChunks   = [];
        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = e => audioChunks.push(e.data);
        mediaRecorder.onstop = () => {
            const blob = new Blob(audioChunks, { type: "audio/webm" });
            const file = new File([blob], "voice_" + Date.now() + ".webm", { type: "audio/webm" });
            const dt   = new DataTransfer();
            dt.items.add(file);
            const fi = document.getElementById("mediaInput");
            if (fi) { fi.files = dt.files; fi.dispatchEvent(new Event("change")); }
            stream.getTracks().forEach(t => t.stop());
        };
        mediaRecorder.start();
        isRecording = true;
        if (btn) { btn.textContent = "⏹️"; btn.style.color = "#EF4444"; btn.title = "Stop recording"; }
    } catch(_) {
        showNotif("⚠️ Microphone access denied", "danger");
    }
}

/* ================================================================
   GROUP MANAGEMENT
   All modals use z-index:600 to sit above the messages panel (z:180)
================================================================ */

/* ── Create Group ── */
function showCreateGroup() {
    openGroupModal(`
        <div class="gm-header">
            <h3>✦ Create Group</h3>
            <button onclick="closeGroupModal()" class="gm-close-btn">✕</button>
        </div>
        <div class="gm-body">
            <label class="gm-label">Group Name *</label>
            <input id="gName" class="gm-input" placeholder="e.g. Study Squad 📚" autocomplete="off">
            <label class="gm-label" style="margin-top:14px;">Description</label>
            <input id="gDesc" class="gm-input" placeholder="What's this group about?" autocomplete="off">
            <button onclick="submitCreateGroup()" class="gm-btn-primary" style="margin-top:20px;width:100%;">Create Group ✦</button>
        </div>`);
    document.getElementById("gName")?.focus();
}

async function submitCreateGroup() {
    const name = document.getElementById("gName")?.value.trim();
    const desc = document.getElementById("gDesc")?.value.trim() ?? "";
    if (!name) { showNotif("⚠️ Group name is required", "danger"); return; }

    const btn = document.querySelector(".gm-btn-primary");
    if (btn) { btn.disabled = true; btn.textContent = "Creating…"; }

    const fd = new FormData();
    fd.append("name", name);
    fd.append("description", desc);

    try {
        const res  = await fetch(MSG_BASE + "group_create.php", { method: "POST", body: fd });
        const data = await res.json();

        if (data.group_id) {
            closeGroupModal();
            showNotif("✅ Group created!");
            await loadChats();
            openGroupChat(data.group_id, data.name, data.avatar || groupSvgAvatar(data.name));
        } else {
            showNotif("⚠️ " + (data.error || "Failed to create group"), "danger");
            if (btn) { btn.disabled = false; btn.textContent = "Create Group ✦"; }
        }
    } catch(e) {
        showNotif("⚠️ Network error", "danger");
        if (btn) { btn.disabled = false; btn.textContent = "Create Group ✦"; }
    }
}

/* ── Add Member ── */
function showAddMember(groupId) {
    openGroupModal(`
        <div class="gm-header">
            <h3>➕ Add Member</h3>
            <button onclick="closeGroupModal()" class="gm-close-btn">✕</button>
        </div>
        <div class="gm-body">
            <label class="gm-label">Search for a user</label>
            <input id="addMemberQ" class="gm-input" placeholder="Type a name…" autocomplete="off"
                oninput="searchForAdd(${groupId}, this.value)">
            <div id="addMemberResults" style="margin-top:12px;display:flex;flex-direction:column;gap:8px;"></div>
        </div>`);
    document.getElementById("addMemberQ")?.focus();
}

let addMemberTimer = null;
async function searchForAdd(groupId, q) {
    clearTimeout(addMemberTimer);
    const box = document.getElementById("addMemberResults");
    if (!box) return;
    if (q.length < 2) { box.innerHTML = ""; return; }

    addMemberTimer = setTimeout(async () => {
        try {
            const res   = await fetch(MSG_BASE + "search_users.php?q=" + encodeURIComponent(q));
            const users = await res.json();
            box.innerHTML = users.length
                ? users.map(u => `
                    <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;background:var(--m-surface-2);border:1px solid var(--m-border);">
                        <img src="${u.profile_image}" onerror="this.src='${DEFAULT_AVT}'"
                            style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                        <span style="flex:1;font-size:13.5px;font-weight:600;">${escHtml(u.name)}</span>
                        <button onclick="addMember(${groupId},${u.id},this)"
                            style="padding:6px 14px;border-radius:99px;background:linear-gradient(135deg,var(--m-indigo),var(--m-violet));color:white;border:none;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;">Add</button>
                    </div>`).join("")
                : `<p style="font-size:13px;color:var(--m-faint);">No users found</p>`;
        } catch(e) {}
    }, 280);
}

async function addMember(groupId, userId, btn) {
    btn.disabled = true; btn.textContent = "…";
    const fd = new FormData();
    fd.append("group_id", groupId);
    fd.append("user_id", userId);
    try {
        const res  = await fetch(MSG_BASE + "group_add_member.php", { method: "POST", body: fd });
        const data = await res.json();
        if (data.status === "added") {
            btn.textContent = "✓";
            btn.style.cssText = "padding:6px 14px;border-radius:99px;background:#059669;color:white;border:none;font-size:12px;font-weight:700;cursor:default;font-family:inherit;";
            showNotif("✅ Member added!");
        } else {
            showNotif("⚠️ " + (data.error || "Failed"), "danger");
            btn.disabled = false; btn.textContent = "Add";
        }
    } catch(e) {
        showNotif("⚠️ Network error", "danger");
        btn.disabled = false; btn.textContent = "Add";
    }
}

/* ── Group Members list ── */
async function showGroupMembers(groupId) {
    openGroupModal(`
        <div class="gm-header">
            <h3>👥 Group Members</h3>
            <button onclick="closeGroupModal()" class="gm-close-btn">✕</button>
        </div>
        <div class="gm-body" id="memberListBody">
            <p style="color:var(--m-faint);font-size:13px;text-align:center;padding:16px;">Loading…</p>
        </div>`);

    try {
        const res     = await fetch(MSG_BASE + "group_members.php?group_id=" + groupId);
        const members = await res.json();
        const box     = document.getElementById("memberListBody");
        if (!box) return;

        if (!members.length) { box.innerHTML = `<p style="font-size:13px;color:var(--m-faint);text-align:center;">No members found</p>`; return; }

        box.innerHTML = members.map((m, i) => `
            <div style="display:flex;align-items:center;gap:11px;padding:10px 0;${i < members.length-1 ? 'border-bottom:1px solid var(--m-border-soft);' : ''}">
                <img src="${m.profile_image}" onerror="this.src='${DEFAULT_AVT}'"
                    style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:13.5px;color:var(--m-navy);">${escHtml(m.name)}</div>
                    ${m.degree ? `<div style="font-size:11.5px;color:var(--m-faint);">${escHtml(m.degree)}${m.batch_year ? ' · ' + m.batch_year : ''}</div>` : ''}
                </div>
                ${m.role === 'admin'
                    ? `<span style="font-size:11px;font-weight:800;background:#FFF7ED;color:#92400E;border:1px solid #FDE68A;border-radius:99px;padding:3px 10px;white-space:nowrap;">👑 Admin</span>`
                    : `<span style="font-size:11.5px;color:var(--m-faint);">Member</span>`}
            </div>`).join("");
    } catch(e) {
        const box = document.getElementById("memberListBody");
        if (box) box.innerHTML = `<p style="font-size:13px;color:#EF4444;">Failed to load members</p>`;
    }
}

/* ── Modal helpers ── */
function openGroupModal(innerHtml) {
    let modal = document.getElementById("groupModal");
    if (!modal) return;

    /* Critical: z-index must be above messagesPanel (z:180) */
    modal.style.cssText = "display:flex;position:fixed;inset:0;z-index:600;align-items:center;justify-content:center;";

    modal.innerHTML = `
        <div class="gm-overlay" onclick="closeGroupModal()"></div>
        <div class="gm-card">${innerHtml}</div>`;
}

function closeGroupModal() {
    const modal = document.getElementById("groupModal");
    if (modal) { modal.style.display = "none"; modal.innerHTML = ""; }
}

/* ── Close modal with Escape key ── */
document.addEventListener("keydown", e => {
    if (e.key === "Escape") closeGroupModal();
});

/* ================================================================
   LIGHTBOX
================================================================ */
function openLightbox(url) {
    let lb = document.getElementById("msgLightbox");
    if (!lb) {
        lb = document.createElement("div");
        lb.id = "msgLightbox";
        lb.style.cssText = "position:fixed;inset:0;background:rgba(0,0,0,0.92);z-index:700;display:flex;align-items:center;justify-content:center;cursor:zoom-out;";
        lb.onclick = () => lb.style.display = "none";
        lb.innerHTML = `<img style="max-width:90vw;max-height:90vh;border-radius:10px;object-fit:contain;box-shadow:0 20px 60px rgba(0,0,0,0.5);">`;
        document.body.appendChild(lb);
    }
    lb.querySelector("img").src = url;
    lb.style.display = "flex";
}

/* ================================================================
   POLLING
================================================================ */
function startPoll(fn, interval) { stopPoll(); pollTimer = setInterval(fn, interval); }
function stopPoll()               { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

/* ================================================================
   CLEAR CHAT
================================================================ */
function clearChat() {
    stopPoll();
    activeConvId = activeGroupId = activeType = null;
    const box = document.getElementById("messages");
    if (box) {
        box.dataset.count = "0";
        box.innerHTML = `<div class="msg-empty-state"><div class="msg-empty-icon">💬</div><div class="msg-empty-title">Your messages</div><div class="msg-empty-sub">Search for someone or select a chat</div></div>`;
    }
    const header = document.getElementById("chatHeader");
    if (header) header.style.display = "none";
    clearMediaPreview();
}

/* ================================================================
   UTILITIES
================================================================ */
function escHtml(s) {
    if (s === null || s === undefined) return "";
    return String(s)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function formatTime(dt) {
    if (!dt) return "";
    const d = new Date(dt);
    if (isNaN(d)) return "";
    const today = new Date().toDateString() === d.toDateString();
    return today
        ? d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })
        : d.toLocaleDateString([], { day: "2-digit", month: "short" }) + " " +
          d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
}

function showNotif(msg, type) {
    let el = document.getElementById("msgNotif");
    if (!el) {
        el = document.createElement("div");
        el.id = "msgNotif";
        el.style.cssText = "position:fixed;bottom:90px;left:50%;transform:translateX(-50%);padding:10px 22px;border-radius:999px;font-size:13.5px;font-weight:600;color:white;z-index:800;transition:opacity 0.35s;pointer-events:none;white-space:nowrap;box-shadow:0 4px 18px rgba(0,0,0,0.22);";
        document.body.appendChild(el);
    }
    el.textContent = msg;
    el.style.background = type === "danger" ? "#DC2626" : "#059669";
    el.style.opacity = "1";
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.opacity = "0"; }, 3200);
}


/* ================================================================
   GROUP SETTINGS
   Admin can: change name, description, upload/remove group avatar
================================================================ */
async function showGroupSettings(groupId) {
    /* Open modal immediately with cached data, refresh from server */
    const cached = (activeGroupData && activeGroupData.id === groupId) ? activeGroupData : null;
    _renderSettingsModal(groupId, cached);

    /* Fetch fresh data from server in background */
    try {
        const res  = await fetch(MSG_BASE + "get_group.php?group_id=" + groupId);
        const data = await res.json();
        if (data.id) {
            /* Only re-render if modal is still open */
            if (document.getElementById("gsName")) {
                _renderSettingsModal(groupId, {
                    id: data.id, title: data.name, name: data.name,
                    avatar: data.avatar, description: data.description,
                    is_admin: data.is_admin
                });
            }
        }
    } catch(e) { /* use cached data */ }
}

function _renderSettingsModal(groupId, g) {
    const avatarSrc   = (g && g.avatar) ? g.avatar : null;
    const displayAvt  = avatarSrc || groupSvgAvatar((g && (g.title || g.name)) || 'G');
    const currentName = (g && (g.title || g.name)) ? (g.title || g.name) : '';
    const currentDesc = (g && g.description)       ? g.description       : '';
    const isAdmin     = !g || g.is_admin !== false; /* assume admin until server says otherwise */

    openGroupModal(`
        <div class="gm-header">
            <h3>⚙ Group Settings</h3>
            <button onclick="closeGroupModal()" class="gm-close-btn">✕</button>
        </div>
        <div class="gm-body">

            <!-- Avatar preview + controls -->
            <div style="display:flex;flex-direction:column;align-items:center;gap:12px;margin-bottom:22px;">
                <div style="position:relative;">
                    <img id="gsAvatarPreview"
                        src="${displayAvt}"
                        style="width:76px;height:76px;border-radius:16px;object-fit:cover;border:2.5px solid var(--m-lav-mid);display:block;">
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">
                    <label style="padding:6px 14px;border-radius:var(--m-r-full);background:var(--m-lavender);border:1.5px solid var(--m-lav-mid);color:var(--m-indigo);font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;white-space:nowrap;">
                        📷 Change Photo
                        <input type="file" id="gsAvatarInput" accept="image/*" style="display:none;" onchange="gsPreviewAvatar(this)">
                    </label>
                    <button onclick="gsRemoveAvatar()" id="gsRemoveBtn"
                        style="padding:6px 14px;border-radius:var(--m-r-full);background:#FEF2F2;border:1.5px solid #FECACA;color:#DC2626;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;white-space:nowrap;${avatarSrc ? '' : 'display:none;'}">
                        🗑 Remove Photo
                    </button>
                </div>
            </div>

            <label class="gm-label">Group Name *</label>
            <input id="gsName" class="gm-input" value="${escHtml(currentName)}"
                placeholder="e.g. Study Squad 📚" autocomplete="off">

            <label class="gm-label" style="margin-top:14px;">Description</label>
            <textarea id="gsDesc" class="gm-input" rows="3"
                placeholder="What is this group about?">${escHtml(currentDesc)}</textarea>

            ${isAdmin ? `
            <button onclick="submitGroupSettings(${groupId})" class="gm-btn-primary"
                style="margin-top:20px;width:100%;">Save Changes ✦</button>
            ` : `
            <p style="margin-top:16px;font-size:13px;color:var(--m-faint);text-align:center;">
                Only admins can edit group settings.
            </p>`}
        </div>`);

    /* Focus name input */
    setTimeout(() => document.getElementById("gsName")?.focus(), 50);
}

/* Preview newly selected avatar inside group settings modal */
function gsPreviewAvatar(input) {
    const file = input.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    const img = document.getElementById("gsAvatarPreview");
    if (img) img.src = url;
    const rmBtn = document.getElementById("gsRemoveBtn");
    if (rmBtn) rmBtn.style.display = "";
    window._gsRemoveAvatar = false; /* clear any pending remove */
}

/* Mark avatar for removal (cleared on new upload) */
function gsRemoveAvatar() {
    window._gsRemoveAvatar = true;
    const nameVal = document.getElementById("gsName")?.value || "G";
    const img = document.getElementById("gsAvatarPreview");
    if (img) img.src = groupSvgAvatar(nameVal);
    const rmBtn = document.getElementById("gsRemoveBtn");
    if (rmBtn) rmBtn.style.display = "none";
    const input = document.getElementById("gsAvatarInput");
    if (input) input.value = "";
}

async function submitGroupSettings(groupId) {
    const name = document.getElementById("gsName")?.value.trim();
    const desc = document.getElementById("gsDesc")?.value.trim() ?? "";
    if (!name) { showNotif("⚠️ Group name is required", "danger"); return; }

    const btn = document.querySelector(".gm-btn-primary");
    if (btn) { btn.disabled = true; btn.textContent = "Saving…"; }

    const fd = new FormData();
    fd.append("group_id",    groupId);
    fd.append("name",        name);
    fd.append("description", desc);

    if (window._gsRemoveAvatar) {
        fd.append("remove_avatar", "1");
    } else {
        const fileInput = document.getElementById("gsAvatarInput");
        if (fileInput && fileInput.files.length > 0) {
            fd.append("avatar", fileInput.files[0]);
        }
    }

    try {
        const res  = await fetch(MSG_BASE + "group_settings.php", { method: "POST", body: fd });
        const data = await res.json();

        if (data.status === "updated") {
            closeGroupModal();
            showNotif("✅ Group settings saved!");
            window._gsRemoveAvatar = false;

            /* Update chat header live */
            const newAvatar = data.avatar || groupSvgAvatar(data.name);
            setChatHeader(data.name, newAvatar, true, groupId);

            /* Reload chat list so sidebar reflects new name/avatar */
            loadChats();
        } else {
            showNotif("⚠️ " + (data.error || "Save failed"), "danger");
            if (btn) { btn.disabled = false; btn.textContent = "Save Changes ✦"; }
        }
    } catch(e) {
        showNotif("⚠️ Network error", "danger");
        if (btn) { btn.disabled = false; btn.textContent = "Save Changes ✦"; }
    }
}

/* ================================================================
   INITIAL LOAD
================================================================ */
loadRequests();
loadChats();