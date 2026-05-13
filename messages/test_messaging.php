<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Messaging Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background: #f4f4f4;
        }

        h2 { margin-top: 30px; }

        .box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            max-width: 400px;
        }

        input, button {
            padding: 8px;
            margin: 4px 0;
            width: 100%;
        }

        .item {
            padding: 6px;
            background: #eee;
            margin-bottom: 6px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<h1>🧪 Messaging Module Test</h1>
<p><b>Logged in as user ID:</b> <?= $user_id ?></p>

<!-- SEARCH USERS -->
<div class="box">
    <h2>1️⃣ Search Users</h2>
    <input id="search" placeholder="Type user name">
    <div id="searchResults"></div>
</div>

<!-- REQUESTS -->
<div class="box">
    <h2>2️⃣ Incoming Requests</h2>
    <div id="requests"></div>
</div>

<!-- CONVERSATIONS -->
<div class="box">
    <h2>3️⃣ Conversations</h2>
    <div id="conversations"></div>
</div>

<!-- CHAT -->
<div class="box">
    <h2>4️⃣ Chat</h2>
    <input type="hidden" id="cid">
    <div id="messages" style="height:150px;overflow:auto;background:#fafafa;margin-bottom:6px;"></div>
    <input id="msg" placeholder="Type message">
    <button onclick="sendMsg()">Send</button>
</div>

<script>
/* ================= SAFE DOM GETTERS ================= */
const searchInput = document.getElementById("search");
const searchResults = document.getElementById("searchResults");
const conversationsBox = document.getElementById("conversations");

/* ================= SEARCH USERS ================= */
if (searchInput) {
    searchInput.addEventListener("keyup", async e => {
        const q = e.target.value.trim();
        if (q.length < 2) {
            searchResults.innerHTML = "";
            return;
        }

        const res = await fetch("search_users.php?q=" + encodeURIComponent(q));
        const users = await res.json();

        if (!users.length) {
            searchResults.innerHTML = "<p>No users found</p>";
            return;
        }

        searchResults.innerHTML = users.map(u => `
            <div class="item">
                <img src="${u.profile_image || '/campus/assets/images/default_image.png'}" 
                     style="width:40px;height:40px;border-radius:50%;object-fit:cover;">
                <b>${u.name}</b><br>
                <small>${u.clubs || 'No common clubs'}</small><br>

                <input placeholder="Say hi..." id="msg-${u.id}">
                <button onclick="sendReq(${u.id})">Send</button>
            </div>
        `).join("");
    });
}

/* ================= SEND REQUEST ================= */
async function sendReq(uid) {
    const msgBox = document.getElementById("msg-" + uid);
    const message = msgBox ? msgBox.value : "";

    await fetch("send_request.php", {
        method: "POST",
        headers: {"Content-Type":"application/x-www-form-urlencoded"},
        body: "user_id=" + uid + "&message=" + encodeURIComponent(message)
    });

    alert("Request sent");
}

/* ================= LOAD REQUESTS ================= */
async function loadRequests() {
    const res = await fetch("fetch_requests.php");
    const data = await res.json();

    const box = document.getElementById("requests");
    if (!box) return;

    box.innerHTML = data.length
        ? data.map(r => `
            <div class="item">
                <b>${r.name}</b>
                <button onclick="handleReq(${r.id},'accept')">Accept</button>
                <button onclick="handleReq(${r.id},'reject')">Reject</button>
            </div>
        `).join("")
        : "No requests";
}

/* ================= HANDLE REQUEST ================= */
async function handleReq(id, action) {
    await fetch(action + "_request.php", {
        method: "POST",
        headers: {"Content-Type":"application/x-www-form-urlencoded"},
        body: "conversation_id=" + id
    });

    loadRequests();
    loadChats(); // 🔥 critical
}

/* ================= LOAD CHATS ================= */
async function loadChats() {
    if (!conversationsBox) return;

    const res = await fetch("conversations.php");
    const chats = await res.json();

    conversationsBox.innerHTML = "";

    if (!chats.length) {
        conversationsBox.innerHTML = "<p>No conversations</p>";
        return;
    }

    chats.forEach(c => {
        conversationsBox.innerHTML += `
            <div class="item" onclick="openChat(${c.id})">
                <img src="${c.profile_image || '/campus/assets/images/default_image.png'}" 
                     style="width:40px;height:40px;border-radius:50%;vertical-align:middle">
                <b>${c.title}</b>
            </div>
        `;
    });
}

/* ================= OPEN CHAT ================= */
function openChat(cid) {
    const cidInput = document.getElementById("cid");
    if (!cidInput) return;

    cidInput.value = cid;
    loadMsgs();
}

/* ================= LOAD MESSAGES ================= */
async function loadMsgs() {
    const cid = document.getElementById("cid").value;
    if (!cid) return;

    const res = await fetch("fetch_messages.php?conversation_id=" + cid);
    const msgs = await res.json();

    const box = document.getElementById("messages");
    box.innerHTML = "";

    if (!Array.isArray(msgs) || msgs.length === 0) {
        box.innerHTML = "<p>No messages yet</p>";
        return;
    }

    msgs.forEach(m => {
        const isMe = Number(m.sender_id) === Number(CURRENT_USER_ID);

        box.innerHTML += `
            <div class="chat-msg ${isMe ? 'me' : 'them'}">
                <img 
                    src="${
                        m.profile_image
                            ? '/campus/' + m.profile_image.replace(/^\/+/, '')
                            : '/campus/assets/images/default_image.png'
                    }"
                    class="chat-avatar"
                >

                <div class="chat-bubble">
                    <div class="chat-name">${m.name ?? 'User'}</div>
                    <div class="chat-text">${m.message}</div>
                </div>
            </div>
        `;
    });

    box.scrollTop = box.scrollHeight;
}
s


/* ================= SEND MESSAGE ================= */
async function sendMsg() {
    const cid = document.getElementById("cid")?.value;
    const msgInput = document.getElementById("msg");

    if (!cid || !msgInput || !msgInput.value.trim()) return;

    const formData = new FormData();
    formData.append("conversation_id", cid);
    formData.append("message", msgInput.value.trim());

    const res = await fetch("send_message.php", {
        method: "POST",
        body: formData
    });

    let data;
    try {
        data = await res.json();
    } catch (e) {
        alert("Server error while sending message");
        return;
    }

    if (data.status === "sent" || data.status === "ok") {

        msgInput.value = "";
        loadMsgs();       // 🔥 THIS is what actually shows message
    } else {
        alert(data.error || "Message failed");
    }
}


/* ================= INITIAL LOAD ================= */
loadRequests();
loadChats();

const CURRENT_USER_ID = <?= $_SESSION['user_id'] ?>;
</script>

</body>
</html>
