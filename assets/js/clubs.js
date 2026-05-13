/* =========================
   CLUB MODULE JS
   ========================= */

document.getElementById("createClubForm").addEventListener("submit", async function(e) {
    e.preventDefault();
    const res = await fetch("clubs/create.php", {method:"POST", body:new FormData(this)});
    document.getElementById("createClubMsg").innerText = await res.text();
});

async function searchClubs() {
    const q = document.getElementById("clubSearch").value.trim();
    const box = document.getElementById("clubSearchResults");
    if(!q){box.innerHTML="<p class='muted'>Enter a club name</p>"; return;}
    const res = await fetch("clubs/search.php?q="+encodeURIComponent(q));
    const data = await res.json();
    if(!data.length){box.innerHTML="<p class='muted'>No clubs found</p>"; return;}
    box.innerHTML = data.map(club => {
        let actionHtml = '';
        if (club.member_status === 'approved') {
            actionHtml = `<span style="font-size:12px; font-weight:700; color:var(--success); background:var(--success-light); padding:4px 10px; border-radius:99px;">Joined</span>`;
        } else if (club.member_status === 'pending') {
            actionHtml = `<span style="font-size:12px; font-weight:700; color:var(--warn); background:var(--warn-light); padding:4px 10px; border-radius:99px;">Pending</span>`;
        } else {
            actionHtml = `<button onclick="joinClub(${club.id})">Join</button>`;
        }
        
        return `
        <div class="club-card" id="club-${club.id}">
            <h4>${club.name}</h4>
            <p>${club.description ?? ''}</p>
            ${actionHtml}
        </div>
        `;
    }).join("");
}

async function joinClub(clubId) {
    const res = await fetch("clubs/join.php", {
        method:"POST", headers:{"Content-Type":"application/x-www-form-urlencoded"}, body:"club_id="+clubId
    });
    const msg = await res.text();
    alert(msg);
    if(msg.toLowerCase().includes("sent")) document.getElementById("club-"+clubId).remove();
}

async function handleRequest(memberId, action){
    const res = await fetch("clubs/approve.php", {
        method:"POST", headers:{"Content-Type":"application/x-www-form-urlencoded"}, body:`member_id=${memberId}&action=${action}`
    });
    const msg = await res.text();
    alert(msg);
    if(msg.toLowerCase().includes("approved") || msg.toLowerCase().includes("rejected"))
        document.getElementById("req-"+memberId).remove();
}

function toggleSection(id){
    const el=document.getElementById(id);
    el.style.display=(el.style.display==='none')?'block':'none';
}

