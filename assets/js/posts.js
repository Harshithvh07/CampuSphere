/* Post module js*/


document.getElementById("createPostForm").addEventListener("submit", async e => {
    e.preventDefault();
    const msg = document.getElementById("postMsg");

    const res = await fetch("posts/create_ajax.php", {
        method: "POST",
        body: new FormData(e.target)
    });

    if (await res.text() === "ok") {
        msg.innerText = "✅ Post created";
        e.target.reset();
        location.reload();
    } else {
        msg.innerText = "❌ Failed to post";
    }
});

async function likePost(postId) {
    const res = await fetch("posts/like_ajax.php", {
        method: "POST",
        headers: {"Content-Type":"application/x-www-form-urlencoded"},
        body: "post_id=" + postId
    });
    document.getElementById("like-count-"+postId).innerText = await res.text();
}

async function deletePost(postId) {
    if (!confirm("Delete this post?")) return;
    const res = await fetch("posts/delete_ajax.php", {
        method: "POST",
        headers: {"Content-Type":"application/x-www-form-urlencoded"},
        body: "post_id=" + postId
    });
    if (await res.text() === "ok") {
        document.getElementById("post-"+postId).remove();
    }
}

async function submitComment(e, postId, parentId = null) {
    e.preventDefault();
    const form = e.target;
    const data = new FormData(form);
    data.append("post_id", postId);
    if (parentId) data.append("parent_id", parentId);

    await fetch("posts/comment_ajax.php", {method:"POST", body:data});
    form.reset();
    if (parentId) {
        const replyForm = document.getElementById(`reply-form-${parentId}`);
        if (replyForm) replyForm.style.display = 'none';
    }
    loadComments(postId);
}

function toggleReplyForm(commentId) {
    const form = document.getElementById(`reply-form-${commentId}`);
    if (form) {
        form.style.display = form.style.display === 'none' ? 'flex' : 'none';
        if (form.style.display === 'flex') form.querySelector('input').focus();
    }
}

function renderCommentTree(comments, parentId = null, level = 0) {
    const children = comments.filter(c => c.parent_id == parentId);
    let html = '';
    
    children.forEach(c => {
        const marginLeft = level > 0 ? `${Math.min(level * 36, 144)}px` : '0';
        const avatarInitial = (c.name || '?').charAt(0).toUpperCase();
        const mentionHtml = c.parent_name ? `<span class="reply-mention">@${c.parent_name}</span> ` : '';
        
        html += `
            <div class="comment-item" style="margin-left: ${marginLeft}; margin-bottom: ${level > 0 ? '6px' : '10px'};">
                <div class="comment-avatar">${avatarInitial}</div>
                <div class="comment-bubble">
                    <strong>${c.name}</strong>
                    <p>${mentionHtml}${c.comment}</p>
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <small>${new Date(c.created_at).toLocaleString([], {month:'short', day:'numeric', hour:'2-digit', minute:'2-digit'})}</small>
                        <button onclick="toggleReplyForm(${c.id})" class="reply-btn"><i class="fa-solid fa-reply" style="font-size:10px;"></i> Reply</button>
                    </div>
                </div>
            </div>
            <form id="reply-form-${c.id}" class="comment-form" style="display:none; margin-left: ${marginLeft}; margin-top: 4px; margin-bottom: 12px;" onsubmit="submitComment(event, ${c.post_id || 'null'}, ${c.id})">
                <div class="comment-input-wrap">
                    <input name="comment" placeholder="Reply to ${c.name}..." required style="padding: 7px 40px 7px 12px; font-size: 12.5px;">
                    <button type="submit" class="comment-send-btn" style="width:26px; height:26px; font-size:10px;"><i class="fa-solid fa-paper-plane"></i></button>
                </div>
            </form>
        `;
        
        // Recursively render children
        html += renderCommentTree(comments, c.id, level + 1);
    });
    return html;
}

async function loadComments(postId) {
    const res = await fetch("posts/fetch_comments.php?post_id=" + postId);
    const comments = await res.json();
    const box = document.getElementById("comments-"+postId);
    box.innerHTML = "";

    if (comments.length === 0) {
        box.innerHTML = `<div class="no-comments">No comments yet. Be the first!</div>`;
        return;
    }
    
    // Add post_id to comments for the reply form to use
    comments.forEach(c => c.post_id = postId);
    box.innerHTML = renderCommentTree(comments, null, 0);
}

document.querySelectorAll("[id^='comments-']").forEach(div => {
    loadComments(div.id.split("-")[1]);
});
/* ==========================
   SHARE POST
========================== */
let currentShareUrl = "";

function sharePost(postId) {
    currentShareUrl = `${window.location.origin}/campus/post.php?id=${postId}`;
    document.getElementById('shareUrl').value = currentShareUrl;
    document.getElementById('shareModal').style.display = 'flex';
    
    // Fetch conversations for the modal
    const listBox = document.getElementById('shareConversationsList');
    listBox.innerHTML = '<div style="text-align:center; padding:10px; font-size:13px; color:var(--text-faint);">Loading chats...</div>';
    
    fetch('/campus/messages/conversations.php')
        .then(res => res.json())
        .then(data => {
            if (!Array.isArray(data) || data.length === 0) {
                listBox.innerHTML = '<div style="text-align:center; padding:10px; font-size:13px; color:var(--text-faint);">No conversations found.</div>';
                return;
            }
            
            const activeChats = data.filter(c => c.status !== 'blocked');
            listBox.innerHTML = activeChats.map(c => `
                <div style="display:flex; align-items:center; gap:10px; padding:8px 10px; border-radius:10px; background:var(--surface-2); border:1px solid var(--border);">
                    <img src="${c.profile_image || '/campus/assets/images/default_image.png'}" style="width:32px; height:32px; border-radius:50%; object-fit:cover;">
                    <span style="flex:1; font-size:13.5px; font-weight:600;">${c.title}</span>
                    <button onclick="sendPostToChat(${c.id}, this)" style="padding:6px 14px; border-radius:99px; background:linear-gradient(135deg,var(--indigo),var(--violet)); color:white; border:none; font-size:12px; font-weight:700; cursor:pointer;">Send</button>
                </div>
            `).join('');
        })
        .catch(err => {
            listBox.innerHTML = '<div style="text-align:center; padding:10px; font-size:13px; color:var(--danger);">Error loading chats</div>';
        });
}

function closeShareModal() {
    document.getElementById('shareModal').style.display = 'none';
}

function copyShareUrl() {
    navigator.clipboard.writeText(currentShareUrl).then(() => {
        alert("🔗 Post link copied!");
    });
}

async function sendPostToChat(convId, btn) {
    btn.disabled = true;
    btn.textContent = "Sending...";
    
    const fd = new FormData();
    fd.append("conversation_id", convId);
    fd.append("message", "Check out this post: " + currentShareUrl);
    
    try {
        const res = await fetch("/campus/messages/send_message.php", { method: "POST", body: fd });
        const data = await res.json();
        
        if (data.status === "sent" || data.status === "ok") {
            btn.textContent = "Sent!";
            btn.style.background = "#059669";
        } else {
            alert("⚠️ Failed to send");
            btn.disabled = false;
            btn.textContent = "Send";
        }
    } catch(e) {
        alert("⚠️ Network error");
        btn.disabled = false;
        btn.textContent = "Send";
    }
}

/* ==========================
   REPORT POST
========================== */
let currentReportPostId = null;

function reportPost(postId) {
    currentReportPostId = postId;
    document.getElementById('reportReason').value = "";
    document.getElementById('reportModal').style.display = 'flex';
    document.getElementById('reportReason').focus();
}

function closeReportModal() {
    document.getElementById('reportModal').style.display = 'none';
    currentReportPostId = null;
}

async function submitReport() {
    const reason = document.getElementById('reportReason').value.trim();
    if (!reason) {
        alert("Please provide a reason for reporting.");
        return;
    }
    
    const btn = document.getElementById('reportSubmitBtn');
    btn.disabled = true;
    btn.textContent = "Submitting...";

    try {
        const res = await fetch("posts/report_ajax.php", {
            method: "POST",
            headers: {"Content-Type":"application/x-www-form-urlencoded"},
            body: "post_id=" + currentReportPostId + "&reason=" + encodeURIComponent(reason)
        });
        
        alert(await res.text());
        closeReportModal();
    } catch(e) {
        alert("Network error.");
    } finally {
        btn.disabled = false;
        btn.textContent = "Submit Report";
    }
}


document.querySelector(".create-post h4")
  ?.addEventListener("click", () => {
    document.querySelector(".create-post")
      .classList.toggle("active");
});

