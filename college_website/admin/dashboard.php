<?php include "header.php"; ?>

<?php
$menuCount     = $conn->query("SELECT COUNT(*) as c FROM menus WHERE is_deleted = 0")->fetch_assoc()['c'];
$pageCount     = $conn->query("SELECT COUNT(*) as c FROM pages")->fetch_assoc()['c'];
$feedbackCount = $conn->query("SELECT COUNT(*) as c FROM feedback_submissions")->fetch_assoc()['c'];
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

    * { box-sizing: border-box; }

    .db-page {
        font-family: 'Plus Jakarta Sans', sans-serif;
        padding: 32px 28px;
        background: #f0f4f8;
        min-height: 90vh;
    }

    /* ── Hero Banner ── */
    .db-hero {
        background: #023059;
        border-radius: 16px;
        padding: 36px 40px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        margin-bottom: 28px;
        position: relative;
        overflow: hidden;
    }

    .db-hero::before {
        content: '';
        position: absolute;
        width: 320px;
        height: 320px;
        background: rgba(255,255,255,0.04);
        border-radius: 50%;
        top: -80px;
        right: -60px;
        pointer-events: none;
    }

    .db-hero::after {
        content: '';
        position: absolute;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.03);
        border-radius: 50%;
        bottom: -60px;
        right: 180px;
        pointer-events: none;
    }

    .db-hero-left {
        position: relative;
        z-index: 1;
    }

    .db-hero-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.15);
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 600;
        color: #90caf9;
        letter-spacing: 0.4px;
        margin-bottom: 14px;
    }

    .db-hero-tag-dot {
        width: 6px;
        height: 6px;
        background: #4caf50;
        border-radius: 50%;
        animation: blink 2s ease infinite;
    }

    @keyframes blink {
        0%,100% { opacity:1; }
        50% { opacity:0.3; }
    }

    .db-hero h1 {
        font-size: 1.9rem;
        font-weight: 700;
        color: #ffffff;
        margin: 0 0 8px 0;
        line-height: 1.25;
    }

    .db-hero p {
        font-size: 14px;
        color: rgba(255,255,255,0.6);
        margin: 0 0 24px 0;
        line-height: 1.6;
        max-width: 420px;
    }

    .db-hero-btns {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .db-hero-btns a {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        font-family: 'Plus Jakarta Sans', sans-serif;
        text-decoration: none;
        transition: transform 0.15s, opacity 0.15s;
    }

    .db-hero-btns a:hover { transform: translateY(-2px); opacity: 0.9; }

    .db-hero-btns a svg {
        width: 14px; height: 14px;
        fill: none; stroke-width: 2.2;
        stroke-linecap: round; stroke-linejoin: round;
        flex-shrink: 0;
    }

    .btn-white { background: #ffffff; color: #023059; }
    .btn-white svg { stroke: #023059; }

    .btn-outline-white {
        background: rgba(255,255,255,0.1);
        color: #ffffff;
        border: 1px solid rgba(255,255,255,0.2);
    }
    .btn-outline-white svg { stroke: #ffffff; }

    /* Hero logo */
    .db-hero-logo {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
    }

    .db-hero-logo img,
    .db-hero-logo .logo-ph {
        width: 110px;
        height: 110px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid rgba(255,255,255,0.2);
        background: rgba(255,255,255,0.08);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .db-hero-logo .logo-ph svg {
        width: 44px; height: 44px;
        stroke: rgba(255,255,255,0.4);
        fill: none; stroke-width: 1.5;
        stroke-linecap: round; stroke-linejoin: round;
    }

    /* ── Stat Cards ── */
    .db-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        margin-bottom: 28px;
    }

    .db-stat {
        background: #ffffff;
        border-radius: 14px;
        padding: 22px 20px 18px 20px;
        border: 1px solid #e4eaf0;
        display: flex;
        flex-direction: column;
        gap: 0;
        transition: transform 0.18s, box-shadow 0.18s;
        position: relative;
        overflow: hidden;
        cursor: default;
    }

    .db-stat:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 28px rgba(2,48,89,0.11);
    }



    /* top row: icon + badge */
    .db-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }

    .db-stat-icon {
        width: 44px; height: 44px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .db-stat-icon svg {
        width: 20px; height: 20px;
        fill: none; stroke-width: 2;
        stroke-linecap: round; stroke-linejoin: round;
    }

    .icon-blue  { background: #e6f1fb; }
    .icon-blue  svg { stroke: #185fa5; }
    .icon-green { background: #eaf3de; }
    .icon-green svg { stroke: #3b6d11; }
    .icon-amber { background: #faeeda; }
    .icon-amber svg { stroke: #854f0b; }
    .icon-teal  { background: #e1f5ee; }
    .icon-teal  svg { stroke: #0f6e56; }

    /* badge pill */
    .db-stat-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 20px;
        letter-spacing: 0.3px;
    }

    .db-stat:nth-child(1) .db-stat-badge { background: #e6f1fb; color: #0c447c; }
    .db-stat:nth-child(2) .db-stat-badge { background: #eaf3de; color: #27500a; }
    .db-stat:nth-child(3) .db-stat-badge { background: #faeeda; color: #633806; }
    .db-stat:nth-child(4) .db-stat-badge { background: #e1f5ee; color: #085041; }

    .live-badge::before {
        content: '';
        display: inline-block;
        width: 6px; height: 6px;
        background: #27ae60;
        border-radius: 50%;
        margin-right: 4px;
        animation: blink 2s ease infinite;
        vertical-align: middle;
    }

    /* number */
    .db-stat-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: #0d1e2d;
        line-height: 1;
        margin-bottom: 6px;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.5px;
    }

    .db-stat-label {
        font-size: 14px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 3px;
    }

    .db-stat-note {
        font-size: 12px;
        color: #8a9bb0;
    }

    /* ── Bottom Grid ── */
    .db-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    @media (max-width: 680px) {
        .db-grid { grid-template-columns: 1fr; }
        .db-hero { flex-direction: column; }
        .db-hero h1 { font-size: 1.4rem; }
    }

    .db-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e4eaf0;
        overflow: hidden;
    }

    .db-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #f0f4f8;
    }

    .db-card-head h3 {
        font-size: 14px;
        font-weight: 700;
        color: #0d1e2d;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .db-card-head h3 svg {
        width: 16px; height: 16px;
        fill: none; stroke: #023059;
        stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
    }

    /* Quick Nav List */
    .db-nav-list { padding: 8px 0; }

    .db-nav-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 20px;
        text-decoration: none;
        transition: background 0.15s;
        border-bottom: 1px solid #f7f9fc;
    }

    .db-nav-item:last-child { border-bottom: none; }
    .db-nav-item:hover { background: #f7f9fc; }

    .db-nav-icon {
        width: 36px; height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .db-nav-icon svg {
        width: 16px; height: 16px;
        fill: none; stroke-width: 2;
        stroke-linecap: round; stroke-linejoin: round;
    }

    .db-nav-text { flex: 1; }

    .db-nav-text strong {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #0d1e2d;
    }

    .db-nav-text span {
        font-size: 11px;
        color: #8a9bb0;
    }

    .db-nav-arrow {
        width: 20px; height: 20px;
        fill: none; stroke: #c0ccd8;
        stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
    }

    /* Info rows */
    .db-info-list { padding: 4px 0; }

    .db-info-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 20px;
        border-bottom: 1px solid #f7f9fc;
    }

    .db-info-row:last-child { border-bottom: none; }

    .db-info-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        margin-top: 5px;
        flex-shrink: 0;
    }

    .dot-blue  { background: #185fa5; }
    .dot-green { background: #3b6d11; }
    .dot-amber { background: #854f0b; }

    .db-info-text strong {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #0d1e2d;
    }

    .db-info-text span {
        font-size: 12px;
        color: #8a9bb0;
    }

    /* Animations */
    .db-hero { animation: fadeUp 0.5s ease both; }
    .db-stat:nth-child(1) { animation: fadeUp 0.5s ease 0.05s both; }
    .db-stat:nth-child(2) { animation: fadeUp 0.5s ease 0.10s both; }
    .db-stat:nth-child(3) { animation: fadeUp 0.5s ease 0.15s both; }
    .db-stat:nth-child(4) { animation: fadeUp 0.5s ease 0.20s both; }
    .db-card              { animation: fadeUp 0.5s ease 0.25s both; }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(16px); }
        to   { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="db-page">

    <!-- Hero -->
    <div class="db-hero">
        <div class="db-hero-left">
            <div class="db-hero-tag">
                <span class="db-hero-tag-dot"></span>
                Admin Panel Active
            </div>
            <h1>Welcome back,<br>Admin!</h1>
            <p>Manage your college website content from this central hub. Everything is just one click away.</p>
            <div class="db-hero-btns">
                <a href="site_settings.php" class="btn-white">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Site Settings
                </a>
                <a href="page_builder.php" class="btn-outline-white">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                    Page Builder
                </a>
            </div>
        </div>
        <div class="db-hero-logo">
            <?php if (!empty($logo)): ?>
                <img src="../uploads/<?= htmlspecialchars($logo) ?>" alt="College Logo">
            <?php else: ?>
                <div class="logo-ph">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="db-stats">

        <div class="db-stat" data-target="<?= $menuCount ?>">
            <div class="db-stat-top">
                <div class="db-stat-icon icon-blue">
                    <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h7"/></svg>
                </div>
                <span class="db-stat-badge">Active</span>
            </div>
            <div class="db-stat-value counter">0</div>
            <div class="db-stat-label">Menu Items</div>
            <div class="db-stat-note">Navigation links</div>
        </div>

        <div class="db-stat" data-target="<?= $pageCount ?>">
            <div class="db-stat-top">
                <div class="db-stat-icon icon-green">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </div>
                <span class="db-stat-badge">Published</span>
            </div>
            <div class="db-stat-value counter">0</div>
            <div class="db-stat-label">Pages</div>
            <div class="db-stat-note">Website content</div>
        </div>

        <div class="db-stat" data-target="<?= $feedbackCount ?>">
            <div class="db-stat-top">
                <div class="db-stat-icon icon-amber">
                    <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <span class="db-stat-badge">Received</span>
            </div>
            <div class="db-stat-value counter">0</div>
            <div class="db-stat-label">Feedback</div>
            <div class="db-stat-note">Form submissions</div>
        </div>

        <div class="db-stat" data-target="0">
            <div class="db-stat-top">
                <div class="db-stat-icon icon-teal">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <span class="db-stat-badge live-badge">Live</span>
            </div>
            <div class="db-stat-value" style="font-size:1.6rem; letter-spacing:0;"><?= date('d M') ?></div>
            <div class="db-stat-label">Last Updated</div>
            <div class="db-stat-note"><?= date('l, Y') ?></div>
        </div>

    </div>

    <!-- Bottom Grid -->
    <div class="db-grid">

        <!-- Quick Navigation -->
        <div class="db-card">
            <div class="db-card-head">
                <h3>
                    <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    Quick Navigation
                </h3>
            </div>
            <div class="db-nav-list">
                <a href="menu.php" class="db-nav-item">
                    <div class="db-nav-icon icon-blue">
                        <svg viewBox="0 0 24 24" style="stroke:#185fa5;"><path d="M4 6h16M4 12h16M4 18h7"/></svg>
                    </div>
                    <div class="db-nav-text">
                        <strong>Menu Manager</strong>
                        <span>Add, edit & reorder nav links</span>
                    </div>
                    <svg class="db-nav-arrow" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="page_builder.php" class="db-nav-item">
                    <div class="db-nav-icon icon-green">
                        <svg viewBox="0 0 24 24" style="stroke:#3b6d11;"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                    </div>
                    <div class="db-nav-text">
                        <strong>Page Builder</strong>
                        <span>Create & manage pages</span>
                    </div>
                    <svg class="db-nav-arrow" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="site_settings.php" class="db-nav-item">
                    <div class="db-nav-icon icon-amber">
                        <svg viewBox="0 0 24 24" style="stroke:#854f0b;"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    </div>
                    <div class="db-nav-text">
                        <strong>Site Settings</strong>
                        <span>Logo, title & tagline</span>
                    </div>
                    <svg class="db-nav-arrow" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="trash.php" class="db-nav-item">
                    <div class="db-nav-icon icon-teal">
                        <svg viewBox="0 0 24 24" style="stroke:#0f6e56;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                    </div>
                    <div class="db-nav-text">
                        <strong>Recycle Bin</strong>
                        <span>Restore or delete items</span>
                    </div>
                    <svg class="db-nav-arrow" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

        <!-- Getting Started Tips -->
        <div class="db-card">
            <div class="db-card-head">
                <h3>
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Getting Started
                </h3>
            </div>
            <div class="db-info-list">
                <div class="db-info-row">
                    <div class="db-info-dot dot-blue"></div>
                    <div class="db-info-text">
                        <strong>Upload your college logo</strong>
                        <span>Go to Site Settings and upload a square logo image for best results.</span>
                    </div>
                </div>
                <div class="db-info-row">
                    <div class="db-info-dot dot-green"></div>
                    <div class="db-info-text">
                        <strong>Set your site title & tagline</strong>
                        <span>These appear in browser tabs and the website header across all pages.</span>
                    </div>
                </div>
                <div class="db-info-row">
                    <div class="db-info-dot dot-amber"></div>
                    <div class="db-info-text">
                        <strong>Build your navigation menu</strong>
                        <span>Use Menu Manager to add links and organise your site's top navigation.</span>
                    </div>
                </div>
                <div class="db-info-row">
                    <div class="db-info-dot dot-blue"></div>
                    <div class="db-info-text">
                        <strong>Create your first page</strong>
                        <span>Open Page Builder to add content blocks, text, and images to any page.</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="assets/js/animations.js"></script>

<script>
    function animateCounter(el, target, duration) {
        let start = 0;
        const step = Math.ceil(target / (duration / 16));
        const timer = setInterval(function() {
            start += step;
            if (start >= target) {
                el.textContent = target;
                clearInterval(timer);
            } else {
                el.textContent = start;
            }
        }, 16);
    }

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting && !entry.target.classList.contains('animated')) {
                entry.target.classList.add('animated');
                const counter = entry.target.querySelector('.counter');
                const target  = parseInt(entry.target.dataset.target);
                if (counter && target > 0) {
                    animateCounter(counter, target, 1400);
                }
            }
        });
    }, { threshold: 0.3 });

    document.querySelectorAll('.db-stat').forEach(function(card) {
        observer.observe(card);
    });
</script>

<?php include "footer.php"; ?>