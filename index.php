<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampuSphere — Login</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-page">

    <!-- ═══════════════════════════════════
         LEFT PANEL — Cinematic visual side
    ═══════════════════════════════════ -->
    <div class="auth-left" id="authLeft">

        <!-- Orbiting decoration rings -->
        <div class="auth-orb auth-orb-1"></div>
        <div class="auth-orb auth-orb-2"></div>
        <div class="auth-orb auth-orb-3"></div>

        <!-- Floating particles (JS-rendered) -->
        <div id="particles"></div>

        <!-- Content -->
        <div class="auth-left-content">

            <!-- Brand -->
            <div class="auth-brand">
                <div class="auth-brand-icon">🎓</div>
                <span class="auth-brand-name">CampuSphere</span>
            </div>

            <!-- Hero text -->
            <div class="auth-hero">
                <div class="auth-hero-tag">Want some thrill?</div>

                <h1 class="auth-hero-title">
                    Your campus<br>
                    <em>comes alive</em><br>
                    here.
                </h1>

                <p class="auth-hero-desc">
                    Connect with classmates, discover clubs, share moments
                    and build your campus story — all in one place built
                    exclusively for students.
                </p>

                <div class="auth-stats">
                    <div class="auth-stat">
                        <div class="auth-stat-num">500+</div>
                        <div class="auth-stat-label">Students</div>
                    </div>
                    <div class="auth-stat">
                        <div class="auth-stat-num">40+</div>
                        <div class="auth-stat-label">Active Clubs</div>
                    </div>
                    <div class="auth-stat">
                        <div class="auth-stat-num">∞</div>
                        <div class="auth-stat-label">Connections</div>
                    </div>
                </div>

                <div class="auth-features">
                    <span class="auth-feature-chip"><span class="chip-dot"></span>Club Discovery</span>
                    <span class="auth-feature-chip"><span class="chip-dot"></span>Private Messaging</span>
                    <span class="auth-feature-chip"><span class="chip-dot"></span>Campus Events</span>
                    <span class="auth-feature-chip"><span class="chip-dot"></span>Club Feed</span>
                    <span class="auth-feature-chip"><span class="chip-dot"></span>Anonymous Posts</span>
                </div>
            </div>

            <!-- Footer -->
            <div class="auth-left-footer">
                <p><strong>@kristujayanti.com</strong> email required to join</p>
            </div>

        </div>
    </div>

    <!-- ═══════════════════════════════════
         RIGHT PANEL — Login form
    ═══════════════════════════════════ -->
    <div class="auth-right">
        <div class="auth-card">

            <div class="auth-card-eyebrow">Welcome back</div>
            <h2>Sign in to<br>CampuSphere</h2>
            <p class="subtitle">Enter your college credentials to continue</p>

            <!-- Login Form — backend unchanged -->
            <form method="POST" action="auth/login.php" class="auth-form">

                <div class="form-group">
                    <label class="form-label" for="email">College Email</label>
                    <div class="input-wrap">
                        <span class="input-icon">📧</span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="yourname@kristujayanti.com"
                            required
                            autocomplete="email">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔒</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password">
                    </div>
                </div>

                <button type="submit" class="auth-submit">
                    Sign In ✦
                </button>

            </form>

            <div class="auth-switch">
                New to CampuSphere?
                <a href="auth/register.php">Create your account →</a>
            </div>

        </div>
    </div>

</div>

<script>
/* ── Floating particles ── */
(function () {
    const container = document.getElementById('particles');
    if (!container) return;

    const colors = [
        'rgba(99,102,241,VAL)',
        'rgba(167,139,250,VAL)',
        'rgba(96,165,250,VAL)',
        'rgba(255,255,255,VAL)',
        'rgba(196,181,253,VAL)',
    ];

    for (let i = 0; i < 26; i++) {
        const p = document.createElement('div');
        p.className = 'auth-particle';

        const size  = Math.random() * 5 + 2;
        const left  = Math.random() * 100;
        const delay = Math.random() * 14;
        const dur   = Math.random() * 12 + 10;
        const travel = Math.random() * 200 + 80;
        const opacity = (Math.random() * 0.3 + 0.15).toFixed(2);
        const color = colors[Math.floor(Math.random() * colors.length)].replace('VAL', opacity);

        p.style.cssText = `
            width:${size}px; height:${size}px;
            left:${left}%;
            bottom:${Math.random() * 20}%;
            background:${color};
            animation-duration:${dur}s;
            animation-delay:${delay}s;
            --travel:${travel}px;
            --max-opacity:${opacity};
        `;
        container.appendChild(p);
    }
})();
</script>

</body>
</html>