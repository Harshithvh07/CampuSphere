/* ================================================================
   CampuSphere — trends.js
   Campus Trends sidebar: fetches get_trends.php and renders
   three tabs — Clubs, Posts, Events.
================================================================ */

(function () {
    'use strict';

    const BASE_URL = '/campus/';
    let trendsData = null;    /* cache so tab switches don't refetch */
    let activeTab  = 'clubs'; /* default tab */

    /* ── Init on DOM ready ── */
    document.addEventListener('DOMContentLoaded', () => {
        loadTrends();
    });

    /* ================================================================
       FETCH
    ================================================================ */
    async function loadTrends(force = false) {
        if (trendsData && !force) { renderAll(trendsData); return; }

        showSkeleton();

        try {
            const res  = await fetch(BASE_URL + 'trends/get_trends.php', {
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            trendsData = await res.json();
            renderAll(trendsData);
        } catch (e) {
            showError();
            console.error('[Trends] fetch failed:', e);
        }
    }

    /* ================================================================
       RENDER ALL TABS
    ================================================================ */
    function renderAll(data) {
        renderClubs(data.clubs   || []);
        renderPosts(data.posts   || []);
        renderEvents(data.events || []);
        activateTab(activeTab);
    }

    /* ── Tab click handler ── */
    document.addEventListener('click', e => {
        const btn = e.target.closest('.tr-tab');
        if (!btn) return;
        activeTab = btn.dataset.tab;
        activateTab(activeTab);
    });

    function activateTab(tab) {
        document.querySelectorAll('.tr-tab').forEach(b => {
            b.classList.toggle('active', b.dataset.tab === tab);
        });
        document.querySelectorAll('.tr-section').forEach(s => {
            s.classList.toggle('active', s.dataset.section === tab);
        });
    }

    /* ── Refresh button ── */
    document.addEventListener('click', e => {
        if (e.target.closest('.tr-refresh-btn')) {
            trendsData = null;
            loadTrends(true);
        }
    });

    /* ================================================================
       RENDER CLUBS
    ================================================================ */
    function renderClubs(clubs) {
        const el = document.getElementById('trClubs');
        if (!el) return;

        if (!clubs.length) {
            el.innerHTML = `<div class="tr-empty"><span class="tr-empty-icon">🏛️</span>No club activity yet</div>`;
            return;
        }

        /* Use posts_this_week for heat bar */
        const maxActivity = Math.max(1, ...clubs.map(c => parseInt(c.posts_this_week) || 0));

        el.innerHTML = clubs.map((c, i) => {
            const rank     = i + 1;
            const rankIcon = rank === 1 ? '🥇' : rank === 2 ? '🥈' : rank === 3 ? '🥉' : String(rank);
            const letter   = (c.name || '?').charAt(0).toUpperCase();
            const members  = parseInt(c.total_members)   || 0;
            const postsW   = parseInt(c.posts_this_week) || 0;
            const isMember = parseInt(c.is_member)       === 1;
            const heatPct  = Math.round((postsW / maxActivity) * 100);
            const metaText = postsW > 0
                ? `${postsW} post${postsW > 1 ? 's' : ''} this week · ${members} members`
                : `${members} members`;

            const badgeHtml = isMember
                ? `<span class="tr-join-btn joined">✓ Joined</span>`
                : `<button class="tr-join-btn" onclick="joinClubFromTrend(${c.id}, this); event.preventDefault();" type="button">Join</button>`;

            return `
            <a href="clubs/club.php?id=${c.id}" class="tr-club-item" data-rank="${rank}">
                <span class="tr-club-rank">${rankIcon}</span>
                <span class="tr-club-avatar">${esc(letter)}</span>
                <span class="tr-club-info">
                    <span class="tr-club-name">${esc(c.name)}</span>
                    <span class="tr-club-meta">${esc(metaText)}</span>
                    <div class="tr-heat-bar">
                        <div class="tr-heat-fill" style="width:${heatPct}%"></div>
                    </div>
                </span>
                ${badgeHtml}
            </a>`;
        }).join('<div class="tr-divider"></div>');
    }

    /* ================================================================
       RENDER POSTS
    ================================================================ */
    function renderPosts(posts) {
        const el = document.getElementById('trPosts');
        if (!el) return;

        if (!posts.length) {
            el.innerHTML = `<div class="tr-empty"><span class="tr-empty-icon">📝</span>No trending posts in your clubs this week</div>`;
            return;
        }

        const maxScore = Math.max(1, ...posts.map(p => parseInt(p.score) || 0));

        el.innerHTML = posts.map(p => {
            const isAnon   = parseInt(p.is_anonymous) === 1;
            const author   = isAnon ? 'Anonymous 🎭' : esc(p.author_name);
            const avatar   = isAnon
                ? `<span class="tr-post-avatar-anon">🎭</span>`
                : `<img class="tr-post-avatar" src="${esc(p.author_avatar)}" alt="" onerror="this.src='${BASE_URL}assets/images/default_image.png'">`;

            const likes    = parseInt(p.like_count)    || 0;
            const comments = parseInt(p.comment_count) || 0;
            const score    = parseInt(p.score)         || 0;
            const isHot    = score >= Math.max(1, maxScore * 0.6);

            return `
            <a href="clubs/club.php?id=${p.club_id}" class="tr-post-item">
                <div class="tr-post-top">
                    ${avatar}
                    <span class="tr-post-author">${author}</span>
                    <span class="tr-post-club-tag">${esc(p.club_name)}</span>
                </div>
                <div class="tr-post-preview">${esc(p.preview)}</div>
                <div class="tr-post-stats">
                    <span class="tr-post-stat">❤️ ${likes}</span>
                    <span class="tr-post-stat">💬 ${comments}</span>
                    ${isHot ? `<span class="tr-fire-tag">🔥 Hot</span>` : ''}
                </div>
            </a>`;
        }).join('<div class="tr-divider"></div>');
    }

    /* ================================================================
       RENDER EVENTS
    ================================================================ */
    function renderEvents(events) {
        const el = document.getElementById('trEvents');
        if (!el) return;

        if (!events.length) {
            el.innerHTML = `<div class="tr-empty"><span class="tr-empty-icon">📅</span>No upcoming events right now</div>`;
            return;
        }

        el.innerHTML = events.map(ev => {
            const d     = new Date(ev.event_date + 'T00:00:00');
            const day   = d.getDate();
            const month = d.toLocaleString('default', { month: 'short' }).toUpperCase();
            const regs  = parseInt(ev.reg_count) || 0;

            return `
            <a href="events/view_event.php?id=${ev.id}" class="tr-event-item">
                <div class="tr-event-date-block">
                    <span class="tr-event-day">${day}</span>
                    <span class="tr-event-month">${month}</span>
                </div>
                <div class="tr-event-info">
                    <span class="tr-event-title">${esc(ev.title)}</span>
                    <span class="tr-event-meta">${esc(ev.club_name)} · ${esc(ev.venue)}</span>
                </div>
                <span class="tr-event-regs">👥 ${regs}</span>
            </a>`;
        }).join('<div class="tr-divider"></div>');
    }

    /* ================================================================
       LOADING / ERROR STATES
    ================================================================ */
    function showSkeleton() {
        ['trClubs','trPosts','trEvents'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.innerHTML = `
                <div class="tr-skeleton">
                    <div class="tr-skeleton-row med"></div>
                    <div class="tr-skeleton-row short"></div>
                    <div class="tr-skeleton-row med"></div>
                    <div class="tr-skeleton-row short"></div>
                </div>`;
        });
        activateTab(activeTab);
    }

    function showError() {
        ['trClubs','trPosts','trEvents'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.innerHTML = `<div class="tr-empty">
                <span class="tr-empty-icon">⚠️</span>Couldn't load trends
            </div>`;
        });
    }

    /* ================================================================
       UTILITIES
    ================================================================ */
    function esc(s) {
        if (!s) return '';
        return String(s)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    /* Expose global for join button onclick */
    window.joinClubFromTrend = async function(clubId, btn) {
        /* Prevent the parent <a> from navigating */
        event.preventDefault();
        event.stopPropagation();

        btn.disabled = true;
        btn.textContent = '…';

        try {
            const fd = new FormData();
            fd.append('club_id', clubId);
            const res  = await fetch(BASE_URL + 'clubs/join_club.php', {
                method: 'POST', credentials: 'same-origin', body: fd
            });
            const text = await res.text();
            if (text.includes('success') || text.includes('sent') || text.includes('requested')) {
                btn.textContent = '✓ Joined';
                btn.classList.add('joined');
                btn.style.background = '';
                btn.style.color      = '';
                btn.style.border     = '';
                btn.style.boxShadow  = '';
            } else {
                btn.disabled = false;
                btn.textContent = 'Join';
            }
        } catch(e) {
            btn.disabled = false;
            btn.textContent = 'Join';
        }
    };

})();