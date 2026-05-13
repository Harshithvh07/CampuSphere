<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampuSphere — Create Account</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="register-body">

<div class="auth-page">

    <!-- ═══════════════════════════════════
         LEFT PANEL — Cinematic visual side
    ═══════════════════════════════════ -->
    <div class="auth-left" id="authLeft">

        <!-- Orbiting rings -->
        <div class="auth-orb auth-orb-1"></div>
        <div class="auth-orb auth-orb-2"></div>
        <div class="auth-orb auth-orb-3"></div>

        <!-- Particles -->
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
                <div class="auth-hero-tag">Join the community</div>

                <h1 class="auth-hero-title">
                    Start your<br>
                    <em>campus</em><br>
                    journey.
                </h1>

                <p class="auth-hero-desc">
                    Join hundreds of students already connecting, creating,
                    and making the most of campus life — one club, one post,
                    one friendship at a time.
                </p>

                <!-- Steps list -->
                <div class="auth-steps">
                    <div class="auth-step">
                        <div class="auth-step-num">01</div>
                        <div class="auth-step-text">
                            <strong>Create your account</strong>
                            <span>Verify with your college email</span>
                        </div>
                    </div>
                    <div class="auth-step">
                        <div class="auth-step-num">02</div>
                        <div class="auth-step-text">
                            <strong>Discover & join clubs</strong>
                            <span>Find your people and communities</span>
                        </div>
                    </div>
                    <div class="auth-step">
                        <div class="auth-step-num">03</div>
                        <div class="auth-step-text">
                            <strong>Connect & create</strong>
                            <span>Post, message, and build your story</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="auth-left-footer">
                <p>Exclusive to <strong>@kristujayanti.com</strong> accounts only</p>
            </div>

        </div>
    </div>

    <!-- ═══════════════════════════════════
         RIGHT PANEL — Register form
    ═══════════════════════════════════ -->
    <div class="auth-right">
        <div class="auth-card">

            <div class="auth-card-eyebrow">Get started</div>
            <h2>Create your<br>account</h2>
            <p class="subtitle">Join CampuSphere with your college email</p>

            <!-- Domain notice -->
            <div class="domain-badge">
                <div class="domain-badge-icon">🔐</div>
                <p>Only <strong>@kristujayanti.com</strong> email addresses are accepted. This ensures CampuSphere stays exclusive to KJC students.</p>
            </div>

            <!-- Register Form — backend unchanged -->
            <form method="POST" action="register_submit.php" class="auth-form" id="registerForm">

                <!-- Full Name -->
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Your full name"
                            required
                            autocomplete="name"
                            pattern="[A-Za-z ]+"
                            title="Only alphabets and spaces are allowed">
                    </div>
                </div>

                <!-- Email -->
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
                            autocomplete="email"
                            pattern="^[A-Za-z0-9]+@kristujayanti\.com$"
                            title="Only letters and numbers allowed before @kristujayanti.com">
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔒</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a strong password"
                            required
                            autocomplete="new-password"
                            oninput="checkStrength(this.value)">
                    </div>

                    <!-- Password strength indicator -->
                    <div class="password-strength" id="strengthBars">
                        <div class="strength-bar" id="bar1"></div>
                        <div class="strength-bar" id="bar2"></div>
                        <div class="strength-bar" id="bar3"></div>
                        <div class="strength-bar" id="bar4"></div>
                    </div>
                </div>

                <div class="form-row">

                    <!-- Degree -->
                    <div class="form-group">
                        <label class="form-label" for="degree">Degree</label>
                        <div class="input-wrap">
                            <span class="input-icon">🎓</span>
                            <input
                                type="text"
                                id="degree"
                                name="degree"
                                placeholder="e.g. BSc Physics"
                                required
                                pattern="[A-Za-z ]+"
                                title="Only alphabets and spaces are allowed">
                        </div>
                    </div>

                    <!-- Batch Year -->
                    <div class="form-group">
                        <label class="form-label" for="batch_year">Batch Year</label>
                        <div class="input-wrap">
                            <span class="input-icon">📅</span>
                            <input
                                type="number"
                                id="batch_year"
                                name="batch_year"
                                placeholder="e.g. 2023"
                                min="2001"
                                max="9998"
                                required
                                title="Year must be greater than 2000 and less than 9999">
                        </div>
                    </div>

                </div>

                <button type="submit" class="auth-submit">
                    Create Account ✦
                </button>

            </form>

            <div class="auth-switch">
                Already have an account?
                <a href="../index.php">Sign in →</a>
            </div>

        </div>
    </div>

</div>

<style>
/* ── Steps (register-only styles) ── */
.auth-steps {
  display: flex;
  flex-direction: column;
  gap: 18px;
  animation: fadeUp 0.6s ease 0.45s both;
}

.auth-step {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.auth-step-num {
  font-family: 'Cormorant Garamond', serif;
  font-size: 13px;
  font-weight: 700;
  color: rgba(79,70,229,0.7);
  background: rgba(79,70,229,0.12);
  border: 1px solid rgba(79,70,229,0.2);
  border-radius: var(--r-sm);
  padding: 4px 9px;
  flex-shrink: 0;
  letter-spacing: 0.5px;
}

.auth-step-text {
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.auth-step-text strong {
  font-size: 13.5px;
  font-weight: 700;
  color: white;
}

.auth-step-text span {
  font-size: 12px;
  color: rgba(255,255,255,0.4);
}
</style>

<script>

/* ── Password strength ── */
function checkStrength(val) {
    const bars = [
        document.getElementById('bar1'),
        document.getElementById('bar2'),
        document.getElementById('bar3'),
        document.getElementById('bar4'),
    ];

    bars.forEach(b => b.className = 'strength-bar');

    if (!val) return;

    let score = 0;

    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const cls = score <= 1 ? 'weak' : score <= 2 ? 'medium' : 'strong';

    for (let i = 0; i < score; i++) {
        bars[i].classList.add(cls);
    }
}

/* ── Form Validation ── */
document.getElementById("registerForm").addEventListener("submit", function(e) {

    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const degree = document.getElementById("degree").value.trim();
    const batchYear = parseInt(document.getElementById("batch_year").value);

    const nameRegex = /^[A-Za-z ]+$/;
    const emailRegex = /^[A-Za-z0-9]+@kristujayanti\.com$/;

    // Name validation
    if (!nameRegex.test(name)) {
        alert("Name should contain only alphabets and spaces.");
        e.preventDefault();
        return;
    }

    // Email validation
    if (!emailRegex.test(email)) {
        alert("Email must end with @kristujayanti.com and contain only letters before it.");
        e.preventDefault();
        return;
    }

    // Degree validation
    if (!nameRegex.test(degree)) {
        alert("Degree should contain only alphabets and spaces.");
        e.preventDefault();
        return;
    }

    // Batch year validation
    if (batchYear <= 2000 || batchYear >= 9999) {
        alert("Batch year must be greater than 2000 and less than 9999.");
        e.preventDefault();
        return;
    }

});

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

        const size = Math.random() * 5 + 2;
        const left = Math.random() * 100;
        const delay = Math.random() * 14;
        const dur = Math.random() * 12 + 10;
        const travel = Math.random() * 200 + 80;
        const opacity = (Math.random() * 0.3 + 0.15).toFixed(2);

        const color = colors[
            Math.floor(Math.random() * colors.length)
        ].replace('VAL', opacity);

        p.style.cssText = `
            width:${size}px;
            height:${size}px;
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