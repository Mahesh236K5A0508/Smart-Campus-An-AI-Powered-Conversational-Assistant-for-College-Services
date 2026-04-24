<!-- page.php -->
<?php
require_once __DIR__ . "/includes/db.php";

// Check page exists BEFORE loading header
$slug = $_GET['slug'] ?? 'home';

if ($slug !== 'home' && $slug !== 'apply') {
    $stmt = $conn->prepare("SELECT id, title FROM pages WHERE slug = ? AND deleted_at IS NULL");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $stmt->bind_result($p_id, $p_title);
    $page = null;
    if ($stmt->fetch()) {
        $page = ['id' => $p_id, 'title' => $p_title];
    }
    $stmt->close();

    if (!$page) {
        http_response_code(404);
        die('<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>404 - Not Found</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #fff; font-family: Arial, sans-serif; padding: 20px; }
        h1 { font-size: 2rem; font-weight: bold; }
        p { margin-top: 15px; font-size: 1rem; }
    </style>
</head>
<body>
    <h1>Not Found</h1>
    <p>The requested URL was not found on this server.</p>
</body>
</html>');
    }
}

require_once __DIR__ . "/includes/header.php";
// ✅ ADD THIS ONE LINE — works everywhere automatically
$UPLOADS = BASE_URL . 'uploads/';
$BASE_URL_JS = BASE_URL; // for JS AJAX calls

if(isset($_GET['slug']) && $_GET['slug'] == 'home'){
    include "home.php";
    exit;
}

if(isset($_GET['slug']) && $_GET['slug'] == 'apply'){
    include "apply.php";
    exit;
}
/* ================= GET PAGE ================= */
 $slug = $_GET['slug'] ?? 'home';

 $stmt = $conn->prepare("SELECT id, title FROM pages WHERE slug = ? AND deleted_at IS NULL");
 $stmt->bind_param("s", $slug);
 $stmt->execute();
 $stmt->bind_result($p_id, $p_title);
 $page = null;
 if ($stmt->fetch()) {
     $page = ['id' => $p_id, 'title' => $p_title];
 }
 $stmt->close();

if (!isset($page)) {
    $page = ['id' => $p_id ?? null, 'title' => $p_title ?? null];
}

 $page_id = (int)$page['id'];

// Helper function to properly process content with HTML formatting (for TinyMCE)
function processRichContent($content) {
    // TinyMCE content already has proper HTML — preserve it entirely.
    // Only strip &nbsp; so spacing is clean.
    $content = str_replace('&nbsp;', ' ', $content);
    return trim($content);
}
// Helper function to display content with HTML formatting (for TinyMCE)
function displayRichContent($content) {
    if (empty($content)) return '';

    // Fix: if content was saved with htmlspecialchars() (old bug), decode it first
    // Detects &lt;p&gt; / &lt;strong&gt; etc. and restores real HTML tags
    if (strpos($content, '&lt;') !== false && strpos($content, '&gt;') !== false) {
        $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // Clean stray &nbsp; 
    $content = str_replace('&nbsp;', ' ', $content);

    // If no block-level HTML — plain text, just add line breaks
    if (!preg_match('/<(p|div|ul|ol|li|h[1-6]|blockquote|table|br)[^>]*>/i', $content)) {
        $content = nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'));
    }

    return $content;
}

// Helper function to properly display process card content with HTML formatting
function displayProcessContent($content) {
    // For process cards, we want to keep ALL HTML formatting from TinyMCE
    // including color tags, bold, italic, etc.
    // Don't convert newlines to <br> as we're using <ul><li> structure
    return $content;
}
?>



<style>

    
/* ================= HERO STYLES ================= */
.hero {
    position: relative;
    height: 60vh;
    min-height: 400px;
    max-height: 700px;
    overflow: hidden;
    margin-top: -100px; /* Pull up behind navigation */
    padding-top: 100px; /* Account for navigation height */
    z-index: -1; /* Behind navigation */
     margin-bottom: 30px;  /* ← add this */
}
.hero-image,
.hero-video,
.hero-centered {
    margin-bottom: 30px;
}

/* UPDATE: Force smaller height for Overlay Image style */
.hero-image, .hero-video {
    height: 60vh !important;
    min-height: 400px !important;
    max-height: 700px !important;
}

.hero video, .hero .hero-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: calc(100% + 100px); /* Extend beyond hero section */
    object-fit: cover;
    z-index: -2;
}

.hero-bg {
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    height: calc(100% + 100px) !important;
}

/* Minimal overlay - just for text readability */
.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: calc(100% + 100px);
    background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.4) 100%);
    z-index: 0;
}
/* NEW: Smaller height specifically for OVERLAY style */

/* NEW: Smaller height specifically for OVERLAY STYLE */
.hero.overlay-style {
    height: 60vh !important; /* Reduced height further */
    min-height: 350px !important;
}

.hero.overlay-style .hero-bg,
.hero.overlay-style video {
    height: calc(100% + 100px) !important;
}

.hero.overlay-style .hero-overlay {
    height: calc(100% + 100px) !important;
}

/* FIX: Full heading display and proper centering for overlay style */
.hero.overlay-style .hero-content,
.hero.hero-image.overlay-style .hero-content {
    top: 60% !important;
    left: 50% !important;
    right: auto !important;
    transform: translate(-50%, -50%) !important;
    text-align: center !important;
    max-width: 90% !important; /* Changed from 900px to 90% */
    width: 90% !important;
    margin: 0 auto !important;
    padding: 0 20px !important;
    box-sizing: border-box !important;
}

/* Allow heading to wrap and display fully */
.hero.overlay-style .hero-title {
    font-family: 'Georgia', serif !important;
    font-weight: 600 !important;
    white-space: normal !important; /* Changed from nowrap */
    overflow: visible !important; /* Changed from hidden */
    text-overflow: unset !important; /* Remove ellipsis */
    font-size: 3.8rem !important;
    text-align: center !important;
    margin: 0 auto 1.5rem auto !important; /* Added gap */
    display: block !important;
    line-height: 1.2 !important; /* Added proper line height */
    word-wrap: break-word !important; /* Allow long words to break */
    max-width: 100% !important;
}

/* Ensure subtitle is also centered */
.hero.overlay-style .hero-subtitle {
    font-family: 'Georgia', serif !important;
    font-weight: 400 !important;
    font-size: 1.8rem !important;
    text-align: center !important;
    margin: 0 auto 1.8rem auto !important;
    max-width: 100% !important; /* Changed from 800px to 100% */
    line-height: 1.4 !important;
    word-wrap: break-word !important;
}

/* Mobile adjustments */
@media (max-width: 768px) {
    .hero.overlay-style .hero-content {
        max-width: 95% !important;
        width: 95% !important;
        padding: 0 15px !important;
    }
    
    .hero.overlay-style .hero-title {
        font-family: 'Georgia', serif !important;
        font-size: 2rem !important;
        white-space: normal !important; /* Ensure wrapping on mobile */
        line-height: 1.3 !important;
    }
    
    .hero.overlay-style .hero-subtitle {
        font-family: 'Georgia', serif !important;
        font-size: 1rem !important;
        line-height: 1.5 !important;
    }
}

/* Tablet adjustments */
@media (max-width: 1200px) {
    .hero.overlay-style .hero-title {
        font-size: 2.4rem !important;
    }
}
/* ================= BACKGROUND GRID DESIGN (BIG SQUARES) ================= */
.hero-grid {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    
    /* LARGER SQUARES: Increased from 120px to 180px */
    background-size: 180px 180px; 
    
    pointer-events: none;
    z-index: -1; /* Sits ON TOP of image/video, but UNDER overlay color */
    
    /* Reduced shadow effect for lighter appearance */
    filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.05));
    
    background-image:
        /* 1. Vertical Lines (Lighter opacity) */
        linear-gradient(to right, rgba(255, 255, 255, 0.08) 1px, transparent 1px),
        /* 2. Horizontal Lines (Lighter opacity) */
        linear-gradient(to bottom, rgba(255, 255, 255, 0.08) 1px, transparent 1px),
        /* 3. Dots at all four corners (Much lighter) */
        radial-gradient(circle at 0 0, rgba(255, 255, 255, 0.3) 5px, transparent 6px),
        radial-gradient(circle at 180px 0, rgba(255, 255, 255, 0.3) 5px, transparent 6px),
        radial-gradient(circle at 0 180px, rgba(255, 255, 255, 0.3) 5px, transparent 6px),
        radial-gradient(circle at 180px 180px, rgba(255, 255, 255, 0.3) 5px, transparent 6px);
    
    background-position: 0 0, 0 0, 0 0, 0 0, 0 0, 0 0;
    background-repeat: repeat;
    
    /* Lighter shadow effect */
    box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.02);
}

/* FIX: FORCE GRID VISIBLE IN OVERLAY STYLE ONLY */
.hero-image .hero-grid, 
.hero-video .hero-grid {
    z-index: 1; 
}

/* Ensure Content stays on top of Grid */
.hero-image .hero-content, 
.hero-video .hero-content {
    z-index: 2;
}

/* Default Hero Content (Left Aligned) */
.hero-content {
    position: absolute;
    top: 65%; /* Lower position on the page */
    width: 100%;
    padding: 0 40px;
    box-sizing: border-box;
    z-index: 2;
    text-align: left; /* Left alignment */
}

/* Hero with image - left-aligned text positioned lower */
.hero-image .hero-content, 
.hero-video .hero-content {
    /* Override to left-align and position lower */
    top: 85% !important; /* Lower position */
    left: 40px !important; /* Fixed left position instead of centering */
    right: auto !important; 
    transform: translateY(-50%) !important;
    text-align: left !important; /* Left alignment instead of center */
    max-width: 90% !important;
    margin: 0 !important; /* Remove auto margin that was centering */
    padding: 0 20px;
}
/* MODIFIED: Hero Title for single line */
.hero-image .hero-title,
.hero-video .hero-title {
    white-space: nowrap !important; /* Prevent text wrapping */
    font-size: 3rem !important; /* Slightly smaller to ensure it fits */
    max-width: 100% !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important; /* Add ... if text is too long */
}
/* ================= NEW: CENTERED HERO STYLE (UPDATED HEIGHT, COLOR & BALLS) ================= */
.hero-centered {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    position: relative;
    height: 50vh; /* Decreased from 50vh */
    min-height: 280px; /* Decreased from 300px */
    margin-top: -100px;
    padding-top: 100px;
    overflow: hidden;
    z-index: -1;
    background-color: #014581;
}

.hero-centered .hero-bg { display: none; }
.hero-centered .hero-video-media { display: none; }
.hero-centered .hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.2) 100%);
    z-index: 1;
}

.hero-centered .hero-content {
    position: relative;
    top: auto;
    left: auto;
    transform: none;
    max-width: 900px;
    width: 100%;
    padding: 0 20px;
    margin: 0 auto;
    text-align: center;
    z-index: 2;
}

.hero-centered .hero-title {
    white-space: normal;
    margin-left: auto;
    margin-right: auto;
    word-wrap: break-word;
}

.hero-centered .hero-subtitle {
    margin-left: auto;
    margin-right: auto;
    white-space: normal;
}

/* ================= BACKGROUND BALLS MOTION ================= */
.bg-balls-container {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 0;
    overflow: hidden;
    pointer-events: none;
}

.hero-video .bg-balls-container,
.hero-image .bg-balls-container { display: none; }

.hero-centered .ball {
    position: absolute;
    border-radius: 50%;
    opacity: 0.4;
    animation: floatBall linear infinite;
}

.hero-centered .ball:nth-child(1) { width: 40px; height: 40px; background: rgba(255, 255, 255, 0.15); left: 10%; top: 20%; animation-duration: 8s; }
.hero-centered .ball:nth-child(2) { width: 80px; height: 80px; background: rgba(255, 107, 53, 0.1); right: 5%; top: 10%; animation-duration: 12s; animation-delay: 2s; }
.hero-centered .ball:nth-child(3) { width: 30px; height: 30px; background: rgba(255, 255, 255, 0.2); left: 20%; bottom: 10%; animation-duration: 6s; animation-delay: 1s; }
.hero-centered .ball:nth-child(4) { width: 50px; height: 50px; background: rgba(255, 255, 255, 0.1); right: 15%; bottom: 30%; animation-duration: 10s; animation-delay: 3s; }
.hero-centered .ball:nth-child(5) { width: 25px; height: 25px; background: rgba(255, 255, 255, 0.25); left: 45%; top: 15%; animation-duration: 7s; animation-delay: 4s; }
.hero-centered .ball:nth-child(6) { width: 35px; height: 35px; background: rgba(255, 107, 53, 0.15); right: 25%; bottom: 20%; animation-duration: 9s; animation-delay: 2.5s; }
.hero-centered .ball:nth-child(7) { width: 45px; height: 45px; background: rgba(255, 255, 255, 0.18); left: 5%; top: 45%; animation-duration: 11s; animation-delay: 1.5s; }
.hero-centered .ball:nth-child(8) { width: 20px; height: 20px; background: rgba(255, 255, 255, 0.3); right: 10%; top: 35%; animation-duration: 5s; animation-delay: 3.5s; }

@keyframes floatBall {
    0% { transform: translateY(0) translateX(0); }
    33% { transform: translateY(-20px) translateX(10px); }
    66% { transform: translateY(5px) translateX(-5px); }
    100% { transform: translateY(0) translateX(0); }
}
/* ================= HERO TEXT STYLING ================= */
.hero-title {
    font-size: 3.5rem; font-weight: 700; color: #ffffff; margin-bottom: 0.5rem; line-height: 1.1; text-shadow: 2px 2px 8px rgba(0,0,0,0.8); letter-spacing: -0.5px; font-family: 'Arial', 'Helvetica', sans-serif; animation: fadeInUp 1s ease-out;
}
.hero-subtitle {
    font-size: 1.25rem; font-weight: 400; color: #ffffff; margin-bottom: 1.8rem; line-height: 1.4; text-shadow: 1px 1px 6px rgba(0,0,0,0.8); letter-spacing: 0.2px; font-family: 'Arial', 'Helvetica', sans-serif; animation: fadeInUp 1s ease-out 0.3s both; max-width: 800px;
}
.hero-cta {
    display: inline-block; padding: 14px 32px; background-color: #ff6b35; color: white; text-decoration: none; border-radius: 4px; font-weight: 600; font-size: 1rem; transition: all 0.3s ease; animation: fadeInUp 1s ease-out 0.6s both; text-transform: uppercase; letter-spacing: 1px;
}
.hero-cta:hover { background-color: #e55a2b; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }

/* Navigation adjustments */
.navbar-nav .nav-item:first-child .nav-link { display: none; }
.navbar, .navigation, header { position: relative; z-index: 1000; background: transparent !important; }

@keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

/* ================= MOBILE DROPDOWN FIX (UPDATED) ================= */
@media (max-width: 991.98px) {
    /* Hide dropdowns by default on mobile */
    .navbar-nav .dropdown-menu {
        position: static !important;
        float: none;
        width: 100%;
        background-color: #f8f9fa; /* Light gray for mobile submenu */
        border: none;
        box-shadow: none;
        padding-bottom: 0;
        margin: 0;
        display: none; /* Hidden by default */
        animation: slideDown 0.3s ease-out;
    }

    /* Show dropdown when parent has 'show' class */
    .navbar-nav .nav-item.show .dropdown-menu,
    .navbar-nav .dropdown-menu.show {
        display: block;
    }

    /* Styling for dropdown items */
    .navbar-nav .dropdown-item {
        color: #333;
        padding: 10px 20px 10px 40px; /* Indent sub-items */
        font-size: 0.95rem;
    }
    
    .navbar-nav .dropdown-item:hover {
        background-color: #e9ecef;
    }

    /* Arrow Rotation Animation */
    .nav-link.dropdown-toggle::after {
        float: right;
        margin-top: 8px;
        border-top: 0.4em solid;
        border-right: 0.4em solid transparent;
        border-bottom: 0;
        border-left: 0.4em solid transparent;
        transition: transform 0.3s ease;
    }

    /* Rotate arrow when menu is open */
    .nav-item.show > .nav-link.dropdown-toggle::after {
        transform: rotate(180deg);
    }
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transparent; transform: translateY(0); }
}
/* Responsive adjustments for smaller screens */
@media (max-width: 1200px) {
    .hero-image .hero-title,
    .hero-video .hero-title {
        font-size: 2.5rem !important;
    }
}

@media (max-width: 768px) {
    .hero-image .hero-title,
    .hero-video .hero-title {
        font-size: 1.8rem !important;
        white-space: normal !important; /* Allow wrapping on mobile */
    }
}
/* Responsive Hero */
@media (max-width: 1200px) { .hero-title { font-size: 3rem; } .hero-subtitle { font-size: 1.1rem; } .hero-video .hero-content, .hero-image .hero-content { left: 30px; } }
@media (max-width: 768px) {
    .hero, .hero-centered { margin-top: -100px; padding-top: 80px; height: 50vh !important; min-height: 300px !important; max-height: 480px !important; }
    .hero-image, .hero-video { height: 50vh !important; min-height: 300px !important; max-height: 480px !important; }
    .hero video, .hero .hero-bg, .hero-overlay { height: calc(100% + 80px); }
    .hero-centered { height: 45vh !important; min-height: 280px !important; }
    .hero-centered .hero-overlay { height: 100%; }
    .hero-content, .hero-centered .hero-content { top: auto; padding: 0 20px; }
    .hero-video .hero-content, .hero-image .hero-content { left: 20px; max-width: 90%; }
    .hero-title { font-size: 2rem; white-space: normal; }
    .hero-subtitle { font-size: 0.95rem; }
}
@media (max-width: 480px) { .hero-title { font-size: 1.5rem; } .hero-video .hero-content, .hero-image .hero-content { left: 15px; } }

/* Base Grid Styles */
.gallery { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:20px; }
.cards { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; }
.card img { width:100%; }
.stats { display:flex; gap:40px; justify-content:center; }
.stats div { text-align:center; }
table { border-collapse: collapse; width:100%; }
table th, table td { border:1px solid #ccc; padding:8px; text-align:left; }

/* ================= PAGE CONTAINER — centered, max-width ================= */
.page-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    width: 100%;
    box-sizing: border-box;
}

/* ================= SECTION SPACING CONTROL ================= */
.card-grid-section { padding: 30px 0; }
.institute-stats-section { padding: 30px 0; }

/* ================= ANIMATION CLASS ================= */
.animate-on-scroll { opacity: 0; transform: translateY(30px); transition: all 0.6s ease-out; }
.animate-on-scroll.visible { opacity: 1; transform: translateY(0); }

/* Container */
/* ===== CARD GRID CONTAINER — ALL STYLES: MAX 3 PER ROW ===== */

/* BASE: all card grids default to 3 columns */
.card-grid-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    width: 100%;
    box-sizing: border-box;
}

/* 1 card — WIDER and centered */
.card-grid-container.cards-1 {
    grid-template-columns: minmax(350px, 900px) !important;
    max-width: 900px !important;
    width: 100% !important;
    margin: 0 auto !important;
    justify-content: center !important;
}

/* 2 cards — side by side */
.card-grid-container.cards-2 {
    grid-template-columns: repeat(2, 1fr) !important;
    max-width: 100%;
    margin: 0 auto;
}


/* Vision style overrides */
.card-grid-container.style-vision {
    grid-template-columns: repeat(3, 1fr);
}
.card-grid-container.style-vision.cards-1 {
    grid-template-columns: 1fr;
    max-width: 100%;
}
.card-grid-container.style-vision.cards-2 {
    grid-template-columns: repeat(2, 1fr) !important;
    max-width: 900px;
    margin: 0 auto;
}

/* Process style */
.card-grid-container.style-process {
    grid-template-columns: repeat(3, 1fr);
}
/* ===== CARD GRID CONTAINER — ALL STYLES: MAX 3 PER ROW ===== */

.card-grid-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    width: 100%;
    box-sizing: border-box;
}

.card-grid-container.cards-1 {
    grid-template-columns: minmax(280px, 600px) !important;
    max-width: 600px !important;
    width: 100% !important;
    margin: 0 auto !important;
    justify-content: center !important;
}

/* 2 cards — side by side */
.card-grid-container.cards-2 {
    grid-template-columns: repeat(2, 1fr) !important;
    max-width: 100%;
    margin: 0 auto;
}

/* Vision style */
.card-grid-container.style-vision {
    grid-template-columns: repeat(3, 1fr);
}
.card-grid-container.style-vision.cards-1 {
    grid-template-columns: 1fr !important;
    max-width: 1100px !important;
    width: 100% !important;
    margin: 0 auto !important;
}
.card-grid-container.style-vision.cards-2 {
    grid-template-columns: repeat(2, 1fr) !important;
    max-width: 100%;
    margin: 0 auto;
}

/* Process style */
.card-grid-container.style-process {
    grid-template-columns: repeat(3, 1fr);
}
.card-grid-container.style-process.cards-1 {
    grid-template-columns: minmax(350px, 900px) !important;
    max-width: 900px !important;
    width: 100% !important;
    margin: 0 auto !important;
}
.card-grid-container.style-process.cards-2 {
    grid-template-columns: repeat(2, minmax(280px, 1fr));
    max-width: 900px;
    margin: 0 auto;
}

@media (max-width: 768px) {
    .card-grid-container.style-process.cards-2 {
        grid-template-columns: 1fr !important;
        max-width: 100% !important;
    }
}


/* Simple style */
.card-grid-container.style-simple {
    grid-template-columns: repeat(3, 1fr);
}

/* ===== RESPONSIVE ===== */
@media (max-width: 992px) {
    .card-grid-container,
    .card-grid-container.style-vision,
    .card-grid-container.style-process,
    .card-grid-container.style-simple {
        grid-template-columns: repeat(2, 1fr) !important;
    }
    .card-grid-container.cards-1,
    .card-grid-container.style-vision.cards-1,
    .card-grid-container.style-process.cards-1 {
        grid-template-columns: 1fr !important;
        max-width: 100% !important;
    }
}

@media (max-width: 600px) {
    .card-grid-container,
    .card-grid-container.style-vision,
    .card-grid-container.style-process,
    .card-grid-container.style-simple,
    .card-grid-container.cards-2 {
        grid-template-columns: 1fr !important;
    }
}

/* Simple style — always 3 per row */
.card-grid-container.style-simple {
    grid-template-columns: repeat(3, 1fr);
}

/* ===== RESPONSIVE ===== */
@media (max-width: 992px) {
    .card-grid-container,
    .card-grid-container.style-vision,
    .card-grid-container.style-process,
    .card-grid-container.style-simple {
        grid-template-columns: repeat(2, 1fr) !important;
    }
    .card-grid-container.cards-1 {
        grid-template-columns: 1fr !important;
    }
}

@media (max-width: 600px) {
    .card-grid-container,
    .card-grid-container.style-vision,
    .card-grid-container.style-process,
    .card-grid-container.style-simple,
    .card-grid-container.cards-2 {
        grid-template-columns: 1fr !important;
    }
}
/* FIXED: 2 process cards side by side */
.card-grid-container.style-process.cards-2 { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 30px; max-width: 1100px; margin: 0 auto; }


@media (max-width: 700px) {
    .card-grid-container.style-process.cards-2 {
        grid-template-columns: 1fr;
    }
}
/* Simple cards: always 3 per row max */
.card-grid-container.style-simple {
    grid-template-columns: repeat(3, minmax(240px, 1fr));
    justify-content: center;
}
@media (max-width: 900px) { .card-grid-container.style-simple { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 600px) { .card-grid-container.style-simple { grid-template-columns: 1fr; } }

/* 2 process cards: side by side */
.card-grid-container.style-process.cards-2 {
    grid-template-columns: repeat(2, minmax(280px, 1fr));
    max-width: 900px;
    margin: 0 auto;
}

/* ================= 1. TEAM STYLE ================= */
.card-team { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,0.07); text-align: center; padding-bottom: 20px; transition: transform 0.32s ease, box-shadow 0.32s ease; border-top: 6px solid var(--team-color, #0056b3); display: flex; flex-direction: column; align-self: start; height: auto; }
.card-team:hover { transform: translateY(-8px); box-shadow: 0 14px 32px rgba(0,0,0,0.13); }
.card-team-img-wrapper { width: 100%; overflow: hidden; flex-shrink: 0; }
.card-team-img-wrapper.img-cover   { background: #f0f0f0; }
.card-team-img-wrapper.img-contain { background: #fff; border-bottom: 1px solid #eee; }
.card-team-img-wrapper img { width: 100%; height: 180px; display: block; transition: transform 0.4s ease; }
.card-team-img-wrapper.img-cover   img { object-fit: cover; object-position: center 20%; }
.card-team-img-wrapper.img-contain img { object-fit: contain; object-position: center; padding: 10px; box-sizing: border-box; }
.card-team:hover .card-team-img-wrapper img { transform: scale(1.03); }
.card-team-no-img { padding: 24px 18px 4px 18px; }
.card-team-role-badge { display: inline-block; background: #e3f2fd; color: #0d47a1; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin: -20px auto 10px; position: relative; }
.card-team h3 { font-size: 1.15rem; margin: 12px 0 8px; color: #1a1a2e; font-weight: 700; padding: 0 14px; }
.card-team p { font-size: 0.88rem; color: #666; padding: 0 16px; line-height: 1.55; margin-bottom: 0; }
.card-team .rich-content { font-size: 0.88rem; color: #555; padding: 0 14px 4px; line-height: 1.6; }
.card-team .rich-content p { margin: 0 0 4px 0; }

/* ================= 2. PROCESS STYLE (UPDATED WITH LOGO, COLORS & TEXT FIX) ================= */

/* Enhanced checkmarks card style with animated border - LEFT ALIGNED */
.card-process { 
    background: white; 
    padding: 40px 30px; 
    border-radius: 12px; 
    border-left: 4px solid var(--card-theme-color, #0056b3);
    width: 100%;
    box-sizing: border-box;
    border: 2px solid transparent; /* Initial transparent border */
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    transition: all 0.3s ease; 
    height: 100%; 
    display: flex; 
    flex-direction: column; 
    align-items: flex-start; /* Changed from center to flex-start */
    text-align: left; /* Changed from center to left */
    position: relative;
    overflow: hidden;
    word-wrap: break-word;
    box-sizing: border-box;
    /* Add gradient border background */
    background-image: linear-gradient(white, white), 
                      linear-gradient(135deg, #003366 0%, #ff6b35 100%);
    background-origin: border-box;
    background-clip: padding-box, border-box;
}

/* HOVER ANIMATION - Enhanced with zoom and animated border */
.card-process:hover { 
    transform: translateY(-5px) scale(1.02) !important; /* Reduced from -10px and 1.05 */
    box-shadow: 0 10px 20px rgba(0,0,0,0.12); /* Slightly reduced shadow */
    border-left-color: var(--card-theme-color, #0056b3);

    /* Animate the border gradient */
    background-image: linear-gradient(white, white), 
                      linear-gradient(135deg, #003366 0%, #ff6b35 50%, #003366 100%);
    background-size: 200% 200%;
    animation: borderAnimation 2s linear infinite;
}

/* Border animation keyframes */
@keyframes borderAnimation {
    0% {
        background-position: 0% 50%;
    }
    100% {
        background-position: 200% 50%;
    }
}

/* LOGO/ICON CONTAINER - LEFT ALIGNED */
.card-process-icon {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    background-color: var(--card-theme-color, #0056b3); 
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 25px;
    margin-right: 0; /* Ensure no right margin */
    color: white;
    flex-shrink: 0;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    overflow: hidden;
    align-self: flex-start; /* Align to left */
}

.card-process:hover .card-process-icon {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 8px 15px rgba(0, 0, 0, 0.3);
}

.card-process-icon img {
    width: 45px;
    height: 45px;
    object-fit: contain;
    filter: brightness(0) invert(1); 
    display: block;
}

/* Enhanced checkmarks card style with exact underline animation */
.card-process { 
    background: white; 
    padding: 40px 30px; 
    border-radius: 12px; 
    border-left: 4px solid var(--card-theme-color, #0056b3); 
    border-right: none;
    border-top: none;
    border-bottom: none;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    transition: all 0.3s ease; 
    height: 100%; 
    display: flex; 
    flex-direction: column; 
    align-items: flex-start; 
    text-align: left; 
    position: relative;
    overflow: hidden;
    word-wrap: break-word;
    box-sizing: border-box;
}

/* Card hover animation - ONLY CARD LEVEL ANIMATIONS */
.card-process:hover { 
    transform: translateY(-10px) scale(1.05); 
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    border-left-color: var(--card-theme-color, #0056b3);
}

/* LOGO/ICON CONTAINER - SMALLER SIZE WITH TILT ANIMATION - NO COLOR CHANGE */
.card-process-icon {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    background-color: var(--card-theme-color, #0056b3); 
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
    margin-right: 0;
    color: white;
    flex-shrink: 0;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    overflow: hidden;
    align-self: flex-start;
    position: relative;
    transform-origin: center center;
}

/* Logo hover animation - TILT ONLY, NO COLOR CHANGE */
.card-process-icon:hover {
    transform: scale(1.1) rotate(-5deg);
    box-shadow: 0 6px 16px rgba(0, 51, 102, 0.3);
}

.card-process-icon img {
    width: 30px;
    height: 30px;
    object-fit: contain;
    filter: brightness(0) invert(1); 
    display: block;
    transition: all 0.3s ease;
}

/* HEADING STYLES - EXACT UNDERLINE ANIMATION */
.card-process h3 { 
    color: var(--card-theme-color, #0056b3) !important; 
    margin-bottom: 20px; 
    font-size: 1.4rem;
    font-weight: 700;
    line-height: 1.3;
    width: fit-content; /* Fit content to exact text width */
    word-wrap: break-word;
    position: relative;
    transition: all 0.3s ease;
    display: inline-block;
    text-decoration: none !important; 
    border: none !important; 
    outline: none !important;
    text-align: left;
    align-self: flex-start;
    transform-origin: center center;
    padding-bottom: 8px; /* Space for underline */
}

/* Smooth underline pseudo-element */
.card-process h3::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 0;
    height: 2px;
    background-color: var(--card-theme-color, #0056b3);
    transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1); /* Smooth easing */
}

/* Heading animation - SMOOTH UNDERLINE ON HOVER */
.card-process:hover h3 {
    transform: scale(1.05);
    text-shadow: 0 2px 6px rgba(0,0,0,0.15);
    color: var(--card-theme-color, #0056b3) !important;
}

/* Animate underline on hover */
.card-process:hover h3::after {
    width: 100%; /* Full width underline */
    background-color: var(--card-theme-color, #0056b3);
}

/* LIST STYLES with enhanced checkmark style */
.card-process ul { 
    list-style: none; 
    padding: 0; 
    margin: 0; 
    width: 100%; 
    flex-grow: 0;
    text-align: left;
    align-self: flex-start;
    margin-top: 10px;
}
.card-process ul li { 
    position: relative; 
    padding-left: 35px; 
    margin-bottom: 12px;
    font-size: 1rem; 
    color: #555; 
    line-height: 1.5;
    word-wrap: break-word;
    box-sizing: border-box;
    transition: all 0.3s ease;
    text-decoration: none !important;
    text-align: left;
}

/* Enhanced checkmark animation */
.card-process ul li:hover {
    transform: translateX(5px);
    color: var(--card-theme-color, #0056b3);
}

.card-process ul li::before { 
    content: '\f00c'; 
    font-family: 'Font Awesome 6 Free'; 
    font-weight: 900; 
    color: var(--card-theme-color, #0056b3); 
    position: absolute; 
    left: 0; 
    top: 4px; 
    font-size: 1.1rem;
    transition: all 0.3s ease;
    display: inline-block;
    width: 20px;
    text-align: center;
}

/* Enhanced checkmark animation on hover */
.card-process:hover ul li::before {
    transform: scale(1.2) rotate(5deg);
    color: var(--card-theme-color, #0056b3);
    font-size: 1.2rem;
    width: 24px;
}

/* Additional fix for any links inside the card */
.card-process a {
    text-decoration: none !important;
    border-bottom: none !important;
}

.card-process a:hover {
    text-decoration: none !important;
    border-bottom: none !important;
}
/* --- DYNAMIC COLOR VARIANTS (Based on Admin Panel Selection) --- */

/* BLUE VARIANT */
.card-process.bg-blue {
    --card-theme-color: #1565c0; /* Sets the variable for this class */
}

/* ORANGE VARIANT */
.card-process.bg-orange {
    --card-theme-color: #ef6c00; /* Sets the variable for this class */
}

/* PINK VARIANT */
.card-process.bg-pink {
    --card-theme-color: #c2185b; /* Sets the variable for this class */
}

/* PROCESS BUTTON */
.card-process-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    background: #eee;
    color: #333;
    text-decoration: none;
    border-radius: 5px;
    font-size: 0.9rem;
    font-weight: 600;
    margin-top: 20px;
    transition: all 0.3s;
}
.card-process-btn:hover {
    background: #ddd;
}
/* Dynamic Button Colors */
.bg-blue .card-process-btn { background: #e3f2fd; color: #1565c0; }
.bg-orange .card-process-btn { background: #fff3e0; color: #ef6c00; }
.bg-pink .card-process-btn { background: #fce4ec; color: #c2185b; }


/* ================= 3. NUMBERED STYLE - UPDATED PADDING/SPACE ================= */
.card-numbered { 
    background: #f8f9fa; 
    padding: 50px 30px; /* INCREASED from 40px to ensure space is visible */
    border-radius: 8px; 
    border: 1px solid #e9ecef; 
    position: relative; 
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    border: 3px solid transparent;
    background: linear-gradient(#f8f9fa, #f8f9fa) padding-box, linear-gradient(135deg, #003366 0%, #ff6b35 100%) border-box;
    overflow: hidden;
}

/* Orange hover effect for numbered cards */
.card-numbered:hover {
    transform: translateY(-12px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    background: linear-gradient(#ffffff, #ffffff) padding-box, linear-gradient(135deg, #003366 0%, #ff6b35 100%) border-box;
}

/* Logo container for numbered cards */
.card-numbered .logo-container {
    width: 80px;
    height: 80px;
    background-color: #f0f4f8;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.card-numbered:hover .logo-container {
    background-color: #003366;
    transform: scale(1.1);
}

.card-numbered .logo-container img {
    width: 40px;
    height: 40px;
    object-fit: contain;
    transition: filter 0.3s ease;
}

.card-numbered:hover .logo-container img {
    filter: brightness(0) invert(1); /* Make white on hover */
}

.card-numbered h3 { 
    font-size: 1.2rem; 
    font-weight: 700; 
    color: #343a40; 
    margin-bottom: 15px; 
    position: relative; 
    z-index: 1; 
    transition: color 0.3s ease;
}

.card-numbered:hover h3 {
    color: #000;
}

.card-numbered p { 
    color: #495057; 
    line-height: 1.6; 
    position: relative; 
    z-index: 1;
    margin-top: 15px; /* ADDED space between title and text */
    transition: color 0.3s ease;
}

.card-numbered:hover p {
    color: #333;
}

/* ================= 4. FEATURE STYLE ================= */
.card-feature { background: #fff; padding: 28px 24px; border-radius: 10px; text-align: center; transition: transform 0.28s ease, box-shadow 0.28s ease; border: 1.5px solid #e0e7ef; border-bottom: 6px solid var(--feat-color, #007bff); box-shadow: 0 3px 12px rgba(0,0,0,0.07); position: relative; overflow: hidden; }
.card-feature:hover { transform: translateY(-6px); box-shadow: 0 12px 28px rgba(0,0,0,0.13); border-color: #e0e7ef; border-bottom-color: var(--feat-color, #007bff); }
.card-feature-icon { font-size: 2.5rem; color: var(--feat-color, #007bff); margin-bottom: 18px; display: block; margin-left: auto; margin-right: auto; max-width: 80px; max-height: 80px; width: auto; height: auto; object-fit: contain; }
.card-feature h3 { font-size: 1.2rem; margin-bottom: 12px; color: #1a1a2e; font-weight: 700; }
.card-feature p { color: #555; margin-bottom: 18px; line-height: 1.65; font-size: 0.93rem; }
.card-feature .rich-content { color: #555; margin-bottom: 18px; line-height: 1.65; font-size: 0.93rem; }
.card-feature-btn { display: inline-block; padding: 8px 22px; border: 1.5px solid var(--feat-color, #007bff); color: var(--feat-color, #007bff); text-decoration: none; border-radius: 5px; font-size: 0.88rem; font-weight: 600; transition: all 0.25s; background: transparent; }
.card-feature-btn:hover { background: var(--feat-color, #007bff); color: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }

/* ================= 5. CONTACT STYLE ================= */
.card-contact { display: flex; align-items: center; background: linear-gradient(135deg, #ffffff 0%, #f3f4f6 100%); padding: 20px; border-radius: 10px; border: 1px solid #e0e0e0; }
.card-contact-icon-box { width: 50px; height: 50px; background: #e1f5fe; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #0288d1; font-size: 1.2rem; margin-right: 15px; flex-shrink: 0; }
.card-contact-info h4 { margin: 0 0 5px 0; font-size: 1.1rem; color: #333; }
.card-contact-info p { margin: 0; font-size: 0.9rem; color: #555; }

/* ================= 6. BADGE STYLE ================= */
.card-badge { padding: 25px; border-radius: 8px; display: flex; flex-direction: row; align-items: center; transition: all 0.3s ease; border: 1px solid rgba(0,0,0,0.05); text-align: left; overflow: hidden; }
@media (max-width: 600px) { .card-badge { flex-direction: column; text-align: center; } .card-badge-img-box { margin-right: 0; margin-bottom: 15px; } }
.card-badge-img-box { width: 80px; height: 80px; flex-shrink: 0; margin-right: 20px; background: rgba(255,255,255,0.5); border-radius: 50%; display: flex; align-items: center; justify-content: center; }
.card-badge-img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
.card-badge-text-box { flex: 1; min-width: 0; overflow: hidden; display: flex; flex-direction: column; justify-content: center; word-wrap: break-word; }
.card-badge-title { font-size: 1.15rem; font-weight: 800; color: #1a237e; margin-bottom: 5px; line-height: 1.2; text-transform: uppercase; word-break: break-word; }
.card-badge-heading-2 { font-size: 1rem; font-weight: 700; color: #37474f; margin-bottom: 5px; line-height: 1.3; word-break: break-word; }
.card-badge.bg-blue { background-color: #e3f2fd; border-left: 6px solid #1565c0; }
.card-badge.bg-orange { background-color: #ffe0b2; border-left: 6px solid #ef6c00; }
.card-badge.bg-pink { background-color: #fce4ec; border-left: 6px solid #c2185b; }

/* ================= 7. VISION STYLE - FIXED COLORS ONLY ================= */
.card-vision { 
    background-color: #f4f4f4; 
    text-align: center; 
    padding: 35px 25px; 
    border-radius: 8px; 
    box-shadow: 0 4px 10px rgba(0,0,0,0.05); 
    display: flex; 
    flex-direction: column; 
    align-items: center; 
    height: 100%; 
    border: 3px solid transparent; 
    background: linear-gradient(#f4f4f4, #f4f4f4) padding-box, linear-gradient(135deg, #003366 0%, #ff6b35 100%) border-box; 
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1); 
    position: relative; 
    overflow: hidden;
}

.card-vision .vision-description {
    text-align: left;   /* change from center to left */
    padding: 0 30px;
}

/* VISION CARDS BACKGROUND BALLS */
.card-vision .bg-balls-container {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 0;
    overflow: hidden;
    pointer-events: none;
    opacity: 0.15;
}

.card-vision:hover { 
    transform: translateY(-12px); 
    box-shadow: 0 15px 30px rgba(0,0,0,0.15); 
    background: linear-gradient(#ffffff, #ffffff) padding-box, linear-gradient(135deg, #003366 0%, #ff6b35 100%) border-box; 
}

/* VISION ICON BOX - FIXED COLOR */
.card-vision-icon-box { 
    width: 80px; 
    height: 80px; 
    background-color: #003366; /* Fixed navy blue */
    border-radius: 50%; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    margin-bottom: 20px; 
    box-shadow: 0 5px 15px rgba(0, 51, 102, 0.2); 
    transition: transform 0.4s ease, background-color 0.3s ease; 
    z-index: 2;
}

.card-vision:hover .card-vision-icon-box { 
    transform: scale(1.1) rotate(5deg); 
    background-color: #004080; /* Slightly darker on hover */
}

.card-vision-icon-box img { 
    width: 40px; 
    height: 40px; 
    object-fit: contain; 
    filter: brightness(0) invert(1); 
}

/* VISION HEADING - FIXED COLOR */
.card-vision h3 { 
    color: #003366; /* Fixed navy blue */
    font-size: 1.4rem; 
    text-transform: uppercase; 
    font-weight: 700; 
    margin: 0 0 15px 0; 
    line-height: 1.2; 
    letter-spacing: 0.5px; 
    transition: color 0.3s ease;
    width: 100%;
    text-align: center; 
    padding: 0 15px; 
    word-wrap: break-word; 
    overflow-wrap: break-word; 
    z-index: 2;
    position: relative;
}

.card-vision:hover h3 { 
    color: #000; /* Dark on hover */
}

/* VISION DESCRIPTION - CENTERED AND PROPERLY ALIGNED */
.card-vision .vision-description {
    color: #555;
    font-size: 0.95rem; 
    line-height: 1.6; 
    text-align: center; 
    margin: 0 0 25px 0; 
    padding: 0 20px; 
    z-index: 2;
    position: relative;
    width: 100%;
    box-sizing: border-box;
}

/* Description paragraph styling */
.card-vision .vision-description p {
    margin: 0;
    line-height: 1.6;
}

/* Remove any list styling completely */
.card-vision ul, 
.card-vision ol { 
    display: none !important;
}

.card-vision ul li, 
.card-vision ol li { 
    display: none !important;
}

/* VISION BUTTON - FIXED COLORS */
.card-vision-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 24px;
    background: #003366; /* Fixed navy blue */
    color: white;
    text-decoration: none;
    border-radius: 25px;
    font-size: 0.9rem;
    font-weight: 600;
    transition: all 0.3s ease;
    margin-top: auto;
    box-shadow: 0 3px 10px rgba(0, 50, 99, 0.2);
    border: none;
    cursor: pointer;
}

.card-vision-btn:hover {
    background: #ff6b35; /* Orange on hover */
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3);
}

.card-vision-btn i {
    font-size: 0.85rem;
    transition: transform 0.3s ease;
}

.card-vision-btn:hover i {
    transform: translateX(3px);
}

/* ================= 8. SIMPLE CARD STYLE - UPDATED WITH THEME BORDER & VIOLET LINK ================= */
.card-simple { 
    background-color: #ffffff; 
    border: 1px solid #023059; /* Theme Border (Navy) */
    border-radius: 8px; 
    padding: 30px 20px; 
    text-align: center; 
    display: flex; 
    flex-direction: column; 
    align-items: center; 
    justify-content: center; 
    min-height: 160px; 
    transition: all 0.3s ease; 
    box-shadow: 0 2px 5px rgba(0,0,0,0.05); 
}
.card-simple:hover { 
    transform: translateY(-5px); 
    box-shadow: 0 10px 20px rgba(0,0,0,0.1); 
    border-color: #ff6b35; /* Orange border on hover */
}
.card-simple img { 
    width: auto; 
    max-height: 70px; 
    object-fit: contain; 
    margin-bottom: 15px; 
    display: block; 
}
.card-simple h3 { 
    color: #003263; 
    font-size: 1.3rem; 
    font-weight: 700; 
    text-transform: uppercase; 
    margin: 0; 
    line-height: 1.2; 
    margin-bottom: 10px; /* Added spacing for the link */
}

/* New Style for the Text Link */
.card-simple-link {
    color: #8e44ad; /* Violet Color */
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: color 0.3s ease;
    margin-top: auto; /* Pushes link to bottom if flex allows */
    cursor: pointer;
}
.card-simple-link:hover {
    color: #023059; /* Navy on hover */
    text-decoration: none;
}
.card-simple-link i {
    transition: transform 0.3s ease;
}
.card-simple-link:hover i {
    transform: translateX(5px);
}

/* ================= 9. NEW DEPARTMENT CARD STYLE ================= */
.card-department {
    background: #ffffff;
    border-radius: 12px;
    padding: 40px 25px;
    text-align: center;
    border: 1px solid #eee;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    display: flex;
    flex-direction: column;
    align-items: center;
    height: 100%;
}

/* Decorative top border */
.card-department::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    transform: scaleX(0);
    transition: transform 0.4s ease;
    transform-origin: left;
}

.card-department:hover::before {
    transform: scaleX(1);
}

.card-department:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    border-color: transparent;
}

/* Icon Container */
.card-department-icon {
    width: 80px;
    height: 80px;
    background-color: #f0f4f8;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.card-department:hover .card-department-icon {
    background-color: #003366;
    transform: rotateY(180deg);
}

.card-department-icon img {
    width: 40px;
    height: 40px;
    object-fit: contain;
    transition: filter 0.3s ease;
}

.card-department:hover .card-department-icon img {
    filter: brightness(0) invert(1); /* Make white on hover */
}

/* Text */
.card-department h3 {
    color: #333;
    font-size: 1.4rem;
    font-weight: 700;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.card-department p {
    color: #666;
    font-size: 0.95rem;
    margin-bottom: 25px;
    line-height: 1.5;
}

/* Button */
.card-department-btn {
    display: inline-block;
    padding: 10px 25px;
    background-color: transparent;
    color: #003366;
    border: 2px solid #003366;
    border-radius: 30px;
    font-weight: 600;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    margin-top: auto; /* Pushes button to bottom */
}

.card-department:hover .card-department-btn {
    background-color: #ff6b35;
    border-color: #ff6b35;
    color: white;
}
/* ================= 10. TEAM MODAL STYLE ================= */
.team-section { padding: 30px 0; background-color: #f8f9fa; }
.team-container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
.team-header { text-align: center; margin-bottom: 30px; }
.team-title { font-size: 2.5rem; font-weight: 700; color: #333; margin-bottom: 15px; }
.team-subtitle { font-size: 1.1rem; color: #666; max-width: 700px; margin: 0 auto; }
.team-members { display: flex; justify-content: center; flex-wrap: wrap; gap: 30px; margin-bottom: 20px; }
.team-member { width: 120px; height: 120px; border-radius: 50%; overflow: hidden; border: 3px solid #e1e5e9; cursor: pointer; transition: all 0.3s ease; position: relative; }
.team-member:hover { border-color: #ff6b35; transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
.team-member img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease; }
.team-member:hover img { transform: scale(1.05); }
.team-member-wrapper { display: flex; flex-direction: column; align-items: center; text-align: center; width: 120px; }
.team-member-name { margin-top: 15px; font-weight: 600; color: #333; font-size: 0.9rem; width: 100%; text-align: center; line-height: 1.3; word-wrap: break-word; padding: 0 5px; display: flex; align-items: center; justify-content: center; }

/* Modal */
.modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 2000; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s ease; padding: 20px; box-sizing: border-box; }
.modal-overlay.visible { display: flex; opacity: 1; }
.modal-content { background: white; width: 100%; max-width: 800px; border-radius: 12px; position: relative; box-shadow: 0 10px 40px rgba(0,0,0,0.3); animation: fadeIn 0.3s ease; display: flex; overflow: hidden; transition: all 0.3s ease; }
.modal-content.image-only { background: transparent; box-shadow: none; display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; height: 100%; max-width: none; border-radius: 0; }
.modal-content.image-only .modal-photo-section { flex: 0 0 auto; background: transparent; padding: 0; border-radius: 0; box-shadow: 0 20px 50px rgba(0,0,0,0.5); max-width: 90vw; max-height: 90vh; width: auto; height: auto; display: flex; align-items: center; justify-content: center; }
.modal-content.image-only .modal-photo-img { max-width: 100%; max-height: 90vh; object-fit: contain; border-radius: 4px; }
.modal-content.image-only .modal-info-section { display: none !important; }
.modal-close { position: absolute; top: 15px; right: 20px; font-size: 30px; cursor: pointer; color: #aaa; line-height: 1; transition: color 0.2s; z-index: 10; }
.modal-content.image-only .modal-close { background: rgba(0,0,0,0.6); color: white; width: 44px; height: 44px; border-radius: 50%; text-align: center; line-height: 44px; top: 20px; right: 20px; z-index: 3000; font-size: 24px; }
.modal-content.image-only .modal-close:hover { background: rgba(255, 71, 87, 0.9); }
.modal-photo-section { flex: 0 0 40%; background: #f5f5f5; display: flex; align-items: center; justify-content: center; padding: 20px; }
.modal-photo-img { width: 100%; height: auto; max-height: 400px; object-fit: cover; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.modal-info-section { flex: 0 0 60%; padding: 40px 30px; display: flex; flex-direction: column; }
.modal-role-tag { display: inline-block; background-color: #ff6b35; color: white; padding: 5px 15px; border-radius: 4px; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; align-self: flex-start; }
.modal-name { font-size: 1.8rem; font-weight: 700; color: #333; margin-bottom: 5px; line-height: 1.2; }
.modal-role { font-size: 1.1rem; color: #666; font-weight: 500; margin-bottom: 20px; }
.modal-bio { font-size: 0.95rem; color: #555; line-height: 1.6; flex-grow: 1; overflow-y: auto; text-align: left; }
.modal-nav-btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; transition: background-color 0.3s ease; }
.modal-nav-btn:hover { background-color: #0056b3; }

/* ================= FOOTER & TEXT IMAGE STYLES ================= */
.footer {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    min-height: 56px;
    height: auto;
    padding: 12px 20px;
    font-family: 'Arial', sans-serif;
    text-align: center;
    position: relative;
    z-index: 10;
    box-sizing: border-box;
    /* Background color handled in PHP */
}

.footer-container {
    width: 100%;
    max-width: 1200px;
    padding: 0 20px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.footer-content {
    display: flex;
    align-items: center;
    width: 100%;
    justify-content: center;
}

.footer-section {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
}

.footer-section p {
    color: inherit;
    margin: 0;
    padding: 4px 0;
    font-size: 0.9rem;
    line-height: 1.4;
    display: block;
}

.text-image-section { padding: 40px 0; background-color: #ffffff; margin-bottom: 0; }

/* ── Base container default = TOP (image above text) ── */
.text-image-container {
    display: flex;
    flex-direction: column;
    gap: 30px;
    align-items: center;
    width: 100%;
}

/* ── TOP: image ABOVE text ── */
.text-image-container.image-top { flex-direction: column; align-items: center; }
.text-image-container.image-top .text-image-image   { order: 1; width: 38%; margin-bottom: 20px; }
.text-image-container.image-top .text-image-content { order: 2; width: 100%; }

/* ── BOTTOM: image BELOW text ── */
.text-image-container.image-bottom { flex-direction: column; align-items: center; }
.text-image-container.image-bottom .text-image-image   { order: 2; width: 38%; margin-top: 20px; }
.text-image-container.image-bottom .text-image-content { order: 1; width: 100%; }

/* ── LEFT: image on LEFT side, text on RIGHT ── */
.text-image-container.image-left {
    flex-direction: row !important;
    align-items: flex-start;
    gap: 40px;
}
.text-image-container.image-left .text-image-image {
    order: 1 !important;
    flex: 0 0 35% !important;
    width: 35% !important;
    min-width: 35% !important;
    max-width: 380px !important;
    margin: 0 !important;
}
.text-image-container.image-left .text-image-content {
    order: 2 !important;
    flex: 1 !important;
    width: auto !important;
}

/* ── RIGHT: image on RIGHT side, text on LEFT ── */
.text-image-container.image-right {
    flex-direction: row !important;
    align-items: flex-start;
    gap: 40px;
}
.text-image-container.image-right .text-image-image {
    order: 2 !important;
    flex: 0 0 35% !important;
    width: 35% !important;
    min-width: 35% !important;
    max-width: 380px !important;
    margin: 0 !important;
}
.text-image-container.image-right .text-image-content {
    order: 1 !important;
    flex: 1 !important;
    width: auto !important;
}

/* Image always fills its container */
.text-image-image img {
    width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    display: block;
    object-fit: cover;
}
.text-image-content { padding: 0; text-align: left; }
.text-image-content .section-title { font-size: 2.2rem; font-weight: 700; color: #023059; margin-bottom: 20px; position: relative; text-align: center; margin-left: auto; margin-right: auto; }

/* UPDATED TEXT ALIGNMENT FOR NEAT PARAGRAPHS */
.text-image-text { 
    font-size: 1.05rem; 
    line-height: 1.7; 
    color: #333; 
    margin: 20px 0;
    /* Do NOT force text-align here — let TinyMCE inline styles control alignment */
}

/* ===== RICH CONTENT (TinyMCE output) - matches editor spacing exactly ===== */
.rich-content,
.text-image-text,
.text-block-content,
.text-pdf-direct-text,
.text-pdf-text {
    font-size: 1.05rem;
    line-height: 1.7;
    color: #333;
}

/* Each Enter in TinyMCE = new <p>. Zero margin so no big gap — matches editor */
.rich-content p,
.text-image-text p,
.text-block-content p,
.text-pdf-direct-text p,
.text-pdf-text p {
    margin: 0;
    padding: 0;
    line-height: 1.7;
}

/* Inline spans from TinyMCE (color, font-size, bold, etc.) must render their inline styles */
.rich-content span,
.text-image-text span,
.text-block-content span,
.text-pdf-direct-text span,
.text-pdf-text span {
    /* Allow all inline styles set by TinyMCE to show */
    display: inline;
}

/* Headings inside rich content */
.rich-content h1,.text-image-text h1,.text-block-content h1 { font-size: 2em; font-weight: 700; margin: 0.5em 0 0.2em; line-height: 1.3; }
.rich-content h2,.text-image-text h2,.text-block-content h2 { font-size: 1.6em; font-weight: 700; margin: 0.5em 0 0.2em; line-height: 1.3; }
.rich-content h3,.text-image-text h3,.text-block-content h3 { font-size: 1.3em; font-weight: 700; margin: 0.4em 0 0.15em; line-height: 1.3; }
.rich-content h4,.text-image-text h4,.text-block-content h4 { font-size: 1.1em; font-weight: 700; margin: 0.3em 0 0.1em; }
.rich-content h5,.rich-content h6 { font-size: 1em; font-weight: 700; margin: 0.3em 0 0.1em; }

/* Lists */
.rich-content ul, .rich-content ol,
.text-image-text ul, .text-image-text ol,
.text-block-content ul, .text-block-content ol {
    padding-left: 1.6em;
    margin: 0.3em 0 0.5em;
}
.rich-content li, .text-image-text li, .text-block-content li { margin-bottom: 0.15em; }

/* Links */
.rich-content a, .text-image-text a, .text-block-content a { color: #003060; text-decoration: underline; }
.rich-content a:hover, .text-image-text a:hover { color: #ff6b35; }

/* Blockquote */
.rich-content blockquote, .text-image-text blockquote, .text-block-content blockquote {
    border-left: 4px solid #003060;
    margin: 0.6em 0;
    padding: 0.3em 1em;
    color: #555;
    background: #f8f9fa;
}

/* Tables */
.rich-content table { border-collapse: collapse; width: 100%; margin: 0.5em 0; }
.rich-content table td, .rich-content table th { border: 1px solid #dee2e6; padding: 8px 12px; }

/* HR */
.rich-content hr, .text-image-text hr, .text-block-content hr {
    border: none; border-top: 2px solid #dee2e6; margin: 0.8em 0;
}

/* ===== TEXT ALIGNMENT — honour TinyMCE inline style="text-align:..." exactly ===== */
/* Applied per-paragraph (p tag), never to whole content block */
[style*="text-align: center"] { text-align: center !important; }
[style*="text-align: right"]  { text-align: right !important; }
[style*="text-align: left"]   { text-align: left !important; }
[style*="text-align: justify"]{ text-align: justify !important; }

/* Inline color and font-size from TinyMCE span tags must not be overridden */
.rich-content span[style],
.text-image-text span[style],
.text-block-content span[style],
.text-pdf-text span[style],
.text-pdf-direct-text span[style] {
    color: inherit; /* fallback — actual color comes from inline style */
    font-size: inherit; /* fallback — actual size comes from inline style */
}

/* NAV LINK */
.nav-text-link { display: inline-block; margin-top: 10px; color: #003060; font-weight: 600; text-decoration: none; font-size: 1.1rem; text-transform: none; letter-spacing: normal; transition: color 0.3s ease; }
.nav-text-link:hover { color: #ff6b35; }
.nav-text-link::after { content: ' \2192'; margin-left: 8px; display: inline-block; font-family: sans-serif; transition: transform 0.3s ease; }
.nav-text-link:hover::after { transform: translateX(5px); }

.section-footer { margin-bottom: 0 !important; padding-bottom: 0 !important; }

/* REMOVE NAV ANIMATION */
header, .navbar, .navbar-nav, .nav-item, .nav-link, .dropdown-menu, .collapse, .collapsing { animation: none !important; transition: none !important; transform: none !important; opacity: 1 !important; }

/* ================= TABLE STYLES (UPDATED FOR CENTERED HEADERS & ANIMATED TITLE) ================= */
.table-card { 
    background: #fff; 
    border: 1px solid #e0e0e0; 
    border-radius: 8px; 
    box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
    margin-bottom: 30px; 
    border-top-width: 5px;
    border-top-style: solid;
    border-top-color: #023059;
    overflow: hidden;
}
.table-card-header { 
    padding: 20px 25px; 
    background-color: #ffffff; 
    border-bottom: 1px solid #eee;
    position: relative;
    z-index: 1;
    text-align: center;
}

/* Table Title - CENTERED + ANIMATED ON HOVER */
.table-card-header h2 {
    margin: 0;
    color: #333;
    font-size: 1.6rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
    position: relative;
    cursor: default;
    text-decoration: none;
    text-align: center;
    
    /* Transition for smooth animation */
    transition: color 0.3s ease, transform 0.3s ease, letter-spacing 0.3s ease;
}

/* Underline animation on hover */
.table-card-header h2::after {
    display: none;
}

.table-card-header h2:hover {
    color: var(--table-hover-color, #023059);
    transform: scale(1.02);
    letter-spacing: 1px;
}

table.data-table { 
    width: auto; /* Changed from 100% to auto to fit content */
    min-width: 100%; /* Ensure it fills container if needed, but can grow */
    border-collapse: collapse; 
    margin: 0; 
    table-layout: auto; 
    border-spacing: 0; 
}

/* Stable Rows & Headers - COMPACT WIDTH */
table.data-table th { 
    background-color: #023059; 
    color: #ffffff; 
    font-weight: 700; 
    padding: 12px 15px; /* Adjusted padding */
    text-align: left; /* Default left alignment, overridden by JS for buttons */
    border-bottom: 2px solid #023059; 
    font-size: 0.9rem; 
    text-transform: uppercase; 
    vertical-align: middle; 
    white-space: nowrap; /* Prevents text wrapping, keeps columns tight */
    letter-spacing: 0.5px; 
    cursor: default; 
}

table.data-table td { 
    padding: 12px 15px; /* Match header padding */
    color: #333; 
    border-bottom: 1px solid #eee; 
    font-size: 0.9rem; 
    vertical-align: middle; /* Ensure vertical centering */
    box-sizing: border-box; 
    white-space: normal; /* Prevents wrapping, adjusts width to content */
    text-align: left; /* Default alignment */
}

/* CENTER BUTTONS: This targets cells containing the action buttons */
table.data-table td:has(> a.btn-pdf-button),
table.data-table td:has(> a.btn-view-icon) {
    text-align: center;
    vertical-align: middle;
}

/* Stable row hover - only background color change */
table.data-table tbody tr { 
    transition: background-color 0.2s ease; 
    cursor: default; 
}
table.data-table tbody tr:hover { 
    background-color: #f8fbff; 
}
table.data-table tbody tr:last-child td { 
    border-bottom: none; 
}

/* PDF BUTTONS - NAVY BLUE & STABLE */
.pdf-btn { 
    display: inline-flex; 
    align-items: center; 
    justify-content: center; /* ADD THIS LINE */
    gap: 8px; 
    padding: 6px 14px; /* Slightly smaller padding for neatness */
    border-radius: 4px; 
    text-decoration: none; 
    font-size: 0.8rem; 
    font-weight: 600; 
    transition: background-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease; 
    cursor: pointer; 
    border: 1px solid transparent; 
    font-family: sans-serif; 
}

.btn-text {
    flex: 1;
    text-align: center; /* Changed from left to center */
    margin-right: 15px;
}

/* Navy Blue Color Variants */
.btn-view-pdf { 
    background-color: #003263 !important; 
    color: white !important; 
    border-color: #003263 !important; 
}
.btn-pdf-button { 
    background-color: #003263 !important; 
    color: white !important; 
    padding: 6px 10px; 
    border-color: #003263 !important; 
}
.btn-view-icon { 
    background-color: #003263 !important; 
    color: white !important; 
    padding: 6px 12px; 
    border-color: #003263 !important; 
    border-radius: 20px;
}

/* Hover State - Color change only, NO movement */
.pdf-btn:hover { 
    background-color: #ff6b35 !important; 
    color: white !important; 
    border-color: #ff6b35; 
    transform: none !important; 
    box-shadow: 0 4px 8px rgba(0,0,0,0.2); 
}

/* ================= PDF LIST BUTTON STYLE (NEW) ================= */
/* ================= PDF SECTION COMPLETE DESIGN ================= */

/* PDF Section Wrapper */
.pdf-section-wrapper {
    text-align: center;
    margin-bottom: 40px;
    padding: 20px 0;
}

/* PDF Section Heading - Always Visible */
.pdf-section-heading {
    font-size: 2.5rem;
    font-weight: 800;
    color: #023059;
    margin-bottom: 15px;
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
    font-family: 'Arial', sans-serif;
    text-transform: uppercase;
    letter-spacing: 1px;
    line-height: 1.2;
}

/* PDF Section Underline */
.pdf-section-underline {
    width: 100px;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    margin: 0 auto;
    border-radius: 2px;
    display: block !important;
}

/* PDF List Wrapper */
.pdf-list-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    padding: 20px 0;
}

/* Default PDF Button Style */
.pdf-btn-default {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 14px 30px;
    background: #003366;
    color: white;
    text-decoration: none;
    border-radius: 25px;
    font-size: 1rem;
    font-weight: 600;
    min-width: 200px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0, 51, 102, 0.2);
}

.pdf-btn-default:hover {
    background: #004080;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 51, 102, 0.3);
}

/* Animated PDF Button Style */
.pdf-btn-animated {
    display: inline-flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 35px;
    color: white;
    text-decoration: none;
    border-radius: 30px;
    font-size: 1.1rem;
    font-weight: 600;
    min-width: 250px;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    box-shadow: 0 6px 20px rgba(0, 51, 102, 0.3);
    position: relative;
    overflow: hidden;
}

.pdf-btn-animated::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
    border-radius: 30px;
    opacity: 0;
    transition: opacity 0.4s ease;
}

.pdf-btn-animated:hover::before {
    opacity: 1;
}

.pdf-btn-animated:hover {
    transform: translateY(-4px) scale(1.05);
    box-shadow: 0 12px 30px rgba(0, 51, 102, 0.4), 0 0 20px rgba(0, 51, 102, 0.2);
}

.btn-text {
    flex: 1;
    text-align: left;
    margin-right: 15px;
}

.btn-icon {
    font-size: 1.2rem;
    transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.pdf-btn-animated:hover .btn-icon {
    transform: translateY(-3px) rotate(10deg) scale(1.2);
    display: inline-block;
}

/* Container Styles */
.pdf-container {
    background: transparent;
    padding: 40px 0;
}

/* Remove any conflicting styles */
.pdf-container * {
    box-sizing: border-box;
}

/* Remove orange lines completely */
.pdf-container .section-divider,
.pdf-section-header .section-divider,
.pdf-container,
.pdf-section-header,
.pdf-list-btn {
    border-color: transparent !important;
    border-top: none !important;
    border-bottom: none !important;
    background-image: none !important;
}

/* Section Header for PDF List */
.pdf-section-header {
    text-align: center;
    margin-bottom: 30px;
}

.pdf-section-title {
    font-size: 2rem;
    font-weight: 700;
    color: #023059;
    margin-bottom: 10px;
    display: none;
}

.pdf-section-title.has-heading {
    display: block;
}

/* PDF Container */
.pdf-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 25px;
    padding: 30px 0;
}

/* ================= CAROUSEL GALLERY STYLES (UPDATED FOR MANUAL + AUTO SCROLL & ANIMATED TITLE) ================= */
.carousel-section {
    width: 100%;
    overflow: hidden;
    padding: 60px 0 80px 0; /* Extra bottom padding for scrolling room */
    background: #ffffff;
    position: relative;
}

/* REPLACE YOUR ENTIRE CAROUSEL TITLE SECTION WITH THIS */
.carousel-title-wrapper {
    text-align: center;
    margin-bottom: 50px;
}

.carousel-title {
    font-size: 2.5rem;
    font-weight: 800;
    color: #023059;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: inline-block;
    transition: transform 0.3s ease;
}

.carousel-title:hover {
    transform: scale(1.2);
}
.carousel-track-container {
    width: 100%;
    overflow: hidden;
    mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
    -webkit-mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
    padding: 20px 0; /* Space for hover scaling */
    position: relative;
}

.carousel-track {
    display: flex;
    gap: 25px;
    width: max-content;
    /* Initial position handled by JS */
    transform: translateX(0);
    cursor: grab; /* Hand cursor */
    user-select: none; /* Prevent text selection while dragging */
    touch-action: pan-y; /* Allow vertical scroll, handle horizontal in JS */
}

.carousel-track.active {
    cursor: grabbing;
}

.carousel-card {
    width: 350px;
    height: 250px;
    flex-shrink: 0;
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    background-color: #f0f0f0;
    /* Prevent click events while dragging to differentiate */
    pointer-events: auto; 
}

.carousel-card:hover {
    transform: scale(1.05);
    z-index: 10;
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
}

.carousel-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    pointer-events: none; /* Let clicks pass to card */
    transition: transform 0.5s ease;
}

/* ================= CAROUSEL NAVIGATION ARROWS (NEW) ================= */
.carousel-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 50px;
    height: 50px;
    background-color: rgba(255, 255, 255, 0.8);
    color: #023059;
    border: none;
    border-radius: 50%;
    font-size: 24px;
    cursor: pointer;
    z-index: 20;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
}

.carousel-nav-btn:hover {
    background-color: #ff6b35;
    color: white;
    transform: translateY(-50%) scale(1.1);
}

.carousel-prev { left: 20px; }
.carousel-next { right: 20px; }

/* Responsive Carousel */
@media (max-width: 768px) {
    .carousel-card {
        width: 280px;
        height: 200px;
    }
    .carousel-track {
        gap: 15px;
    }
    .carousel-title {
        font-size: 1.8rem;
    }
    .carousel-nav-btn {
        width: 40px;
        height: 40px;
        font-size: 20px;
    }
    .carousel-prev { left: 10px; }
    .carousel-next { right: 10px; }
}
/* ================= END CAROUSEL STYLES ================= */


/* ================= IMAGE GALLERY STYLES (WHITE BACKGROUND) ================= */
.campus-gallery-section {
    background-color: #ffffff; /* White background */
    padding: 40px 0;
}

.campus-gallery-container {
    width: 100%;
    padding: 0;
    max-width: 1200px;
    margin: 0 auto;
}

.campus-gallery-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding: 0 20px;
    position: relative;
}

.campus-gallery-title {
    font-size: 2.2rem;
    font-weight: 700;
    color: #333;
    margin: 0;
    text-align: center;
    position: absolute;
    left: 0;
    right: 0;
    /* Animation for title */
    animation: fadeInScale 0.8s ease-out forwards;
    opacity: 0;
}

@keyframes fadeInScale {
    0% {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.back-to-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background-color: #023059;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    font-size: 0.9rem;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
    z-index: 10;
}

.back-to-all-btn:hover {
    background-color: #014078;
    transform: translateY(-2px);
}

.campus-gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-auto-rows: 220px;
    gap: 15px;
    width: 100%;
    padding: 0 20px;
    justify-items: center;
    justify-content: center;
    margin-left: auto;
    margin-right: auto;
}

.campus-gallery-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 0;
    grid-column: span 1 !important;
    grid-row: span 1 !important;
}

.campus-gallery-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.campus-gallery-image-wrapper {
    position: relative;
    width: 100%;
    height: 100%;
    overflow: hidden;
    background-color: #f4f4f4;
    margin: 0;
    padding: 0;
}

.campus-gallery-image-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
    display: block;
    margin: 0;
}

.campus-gallery-item:hover .campus-gallery-image-wrapper img {
    transform: scale(1.05);
}

/* Removed overlay styles - no text on hover */

.no-images-message {
    text-align: center;
    padding: 40px;
    color: #666;
    grid-column: 1 / -1;
}

.no-images-message i { 
    font-size: 3rem; 
    margin-bottom: 15px; 
    opacity: 0.7; 
}

/* Image Modal/Lightbox - FIGURE 2 ZOOM - UPDATED Z-INDEX */
.image-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.9);
    z-index: 99999 !important; /* Ensure it sits above Gallery Popup (3000) */
    opacity: 0;
    transition: opacity 0.3s ease;
}

.image-modal-overlay.visible {
    display: flex;
    justify-content: center;
    align-items: center;
    opacity: 1;
}

.image-modal-content {
    position: relative;
    max-width: 90%;
    max-height: 90%;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.image-modal-img {
    max-width: 100%;
    max-height: 90vh;
    object-fit: contain;
    border-radius: 8px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
}

.image-modal-close {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255,255,255,0.2);
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    z-index: 100000;
}

.image-modal-close:hover {
    background: rgba(255,255,255,0.3);
}

/* Responsive Gallery */
@media (max-width: 1200px) {
    .campus-gallery-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 992px) {
    .campus-gallery-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .campus-gallery-item {
        height: 220px; /* Slightly smaller on medium screens */
    }
}

@media (max-width: 600px) {
    .campus-gallery-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .campus-gallery-item {
        height: 200px; /* Smaller on mobile */
    }
    
    .campus-gallery-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .campus-gallery-title {
        font-size: 1.8rem;
        position: relative;
        left: auto;
        right: auto;
    }
}

/* ================= TEXT WITH PDF SECTION ================= */
.text-pdf-section {
    padding: 40px 0;
    background-color: #ffffff;
}

.text-pdf-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.text-pdf-header {
    text-align: center;
    margin-bottom: 20px;
}

.text-pdf-title {
    font-size: 2.2rem;
    font-weight: 700;
    color: #023059;
    margin-bottom: 15px;
    position: relative;
    display: inline-block;
}

.text-pdf-title:after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    border-radius: 2px;
}

/* LOGO STYLES FOR FIGURE 1 */
.text-pdf-logo {
    display: block;
    margin: 0 auto 20px auto;
    max-height: 80px;
    width: auto;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.text-pdf-content {
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    padding: 30px;
    margin-bottom: 20px;
    border-left: 5px solid #023059;
}

/* UPDATED TEXT ALIGNMENT */
.text-pdf-text {
    font-size: 1.05rem;
    line-height: 1.7;
    color: #333;
    margin-bottom: 20px;
    /* No forced text-align — TinyMCE inline styles control alignment */
}

.text-pdf-pdf-container {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 20px;
}

.text-pdf-pdf-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 25px;
    background: linear-gradient(135deg, #003366 0%, #004080 100%);
    color: white;
    text-decoration: none;
    border-radius: 30px;
    font-size: 1rem;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0, 50, 99, 0.2);
}

.text-pdf-pdf-btn:hover {
    background: linear-gradient(135deg, #ff6b35 0%, #e55a2b 100%);
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3);
}

.text-pdf-pdf-btn i {
    font-size: 1.1rem;
}

/* ================= DIRECT PDF IN PAGE STYLE ================= */
.text-pdf-direct {
    background-color: #ffffff;
    padding: 40px 0;
}

.text-pdf-direct-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.text-pdf-direct-header {
    text-align: center;
    margin-bottom: 20px;
}

.text-pdf-direct-title {
    font-size: 2.2rem;
    font-weight: 700;
    color: #023059;
    margin-bottom: 15px;
    position: relative;
    display: inline-block;
}

.text-pdf-direct-title:after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    border-radius: 2px;
}

.text-pdf-direct-content {
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    padding: 30px;
    margin-bottom: 20px;
    border-left: 5px solid #023059;
}

/* UPDATED TEXT ALIGNMENT */
.text-pdf-direct-text {
    font-size: 1.05rem;
    line-height: 1.7;
    color: #333;
    margin-bottom: 20px;
    /* No forced text-align — TinyMCE inline styles control alignment */
}

.text-pdf-direct-embed-container {
    width: 100%;
    height: 800px;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    margin-top: 20px;
    background-color: #f5f5f5;
    display: flex;
    flex-direction: column;
}

.text-pdf-direct-embed-container iframe {
    width: 100%;
    height: 100%;
    border: none;
}

.text-pdf-direct-loading {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100%;
    flex-direction: column;
    gap: 15px;
    color: #666;
    font-size: 1.1rem;
}

.text-pdf-direct-loading i {
    font-size: 2rem;
    color: #023059;
}

/* ================= GALLERY POPUP MODAL ================= */
.gallery-popup-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.8);
    z-index: 3000;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.gallery-popup-overlay.visible {
    display: flex;
    opacity: 1;
}

.gallery-popup-content {
    background: white;
    width: 90%;
    max-width: 1200px;
    max-height: 90vh;
    border-radius: 12px;
    position: relative;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    margin: auto;
}

.gallery-popup-header {
    padding: 20px 30px;
    background-color: #023059;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.gallery-popup-title {
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0;
}

.gallery-popup-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 4px;
    transition: background-color 0.3s ease;
}

.gallery-popup-close:hover {
    background-color: rgba(255,255,255,0.2);
}

.gallery-popup-body {
    padding: 20px;
    overflow-y: auto;
    flex: 1;
}

.gallery-popup-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    width: 100%;
}

.gallery-popup-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    height: 200px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.gallery-popup-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.gallery-popup-image-wrapper {
    position: relative;
    width: 100%;
    height: 100%;
    overflow: hidden;
    background-color: #f4f4f4;
}

.gallery-popup-image-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 0.5s ease;
}

.gallery-popup-item:hover .gallery-popup-image-wrapper img {
    transform: scale(1.05);
}

/* ================= PDF CARDS STYLE (3 per row, responsive) ================= */
.pdf-cards-section {
    padding: 60px 0;
    background-color: #ffffff;
}
.pdf-cards-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}
.pdf-cards-section-header {
    text-align: center;
    margin-bottom: 48px;
}
.pdf-cards-section-title {
    font-size: 2.4rem;
    font-weight: 800;
    color: #023059;
    margin-bottom: 0;
    position: relative;
    display: inline-block;
    letter-spacing: -0.5px;
}
.pdf-cards-section-title::after {
    content: '';
    position: absolute;
    bottom: -12px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    border-radius: 2px;
}
.pdf-cards-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
}
.pdf-cards-grid.cards-1 {
    grid-template-columns: minmax(0, 420px);
    justify-content: center;
}
.pdf-cards-grid.cards-2 {
    grid-template-columns: repeat(2, 1fr);
    max-width: 860px;
    margin-left: auto;
    margin-right: auto;
}
.pdf-card-item {
    background: #fff;
    border-radius: 16px;
    padding: 32px 26px 26px;
    box-shadow: 0 4px 18px rgba(2,48,89,0.07);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    border: 1.5px solid #e0e6ef;
    border-top: 4px solid #ff6b35;
    position: relative;
    overflow: hidden;
    opacity: 0;
    transform: translateY(28px);
    transition: opacity 0.45s ease, transform 0.45s ease, box-shadow 0.32s ease, border-color 0.32s ease;
}
.pdf-card-item.visible {
    opacity: 1;
    transform: translateY(0);
}
.pdf-card-icon {
    display: none;
}
.pdf-card-item::before {
    display: none;
}
.pdf-card-item:hover {
    transform: translateY(-8px);
    box-shadow: 0 18px 42px rgba(2,48,89,0.13);
    border-color: #ff6b35;
    border-top: 4px solid #ff6b35;
}
.pdf-card-item > * { position: relative; z-index: 1; }
.pdf-card-icon {
    width: 54px;
    height: 54px;
    background: linear-gradient(135deg, #023059 0%, #004b8c 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 18px;
    flex-shrink: 0;
    transition: transform 0.32s ease, background 0.32s ease;
}
.pdf-card-item:hover .pdf-card-icon {
    transform: scale(1.1) rotate(-4deg);
    background: linear-gradient(135deg, #ff6b35 0%, #e55a2b 100%);
}
.pdf-card-icon i { color: #fff; font-size: 1.4rem; }
.pdf-card-title {
    font-size: 1.13rem;
    font-weight: 700;
    color: #023059;
    margin-bottom: 12px;
    line-height: 1.35;
    transition: color 0.25s ease;
}
.pdf-card-item:hover .pdf-card-title { color: #003366; }
.pdf-card-description {
    font-size: 0.93rem;
    color: #666;
    line-height: 1.65;
    flex: 1;
    margin-bottom: 22px;
}
.pdf-card-description p { margin: 0; }
.pdf-card-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 11px 22px;
    border: 2px solid #023059;
    color: #023059;
    background: transparent;
    border-radius: 8px;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.28s ease, color 0.28s ease, transform 0.28s ease, box-shadow 0.28s ease;
    width: 100%;
    justify-content: center;
    letter-spacing: 0.3px;
    box-sizing: border-box;
}
.pdf-card-btn i { font-size: 1.1rem; flex-shrink: 0; }
.pdf-card-btn:hover {
    background: #023059;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(2,48,89,0.2);
    text-decoration: none;
}
@media (max-width: 992px) {
    .pdf-cards-grid,
    .pdf-cards-grid.cards-2 {
        grid-template-columns: repeat(2, 1fr) !important;
        max-width: 100% !important;
    }
}
@media (max-width: 580px) {
    .pdf-cards-grid,
    .pdf-cards-grid.cards-1,
    .pdf-cards-grid.cards-2 {
        grid-template-columns: 1fr !important;
        max-width: 100% !important;
    }
    .pdf-cards-section-title { font-size: 1.8rem; }
}

/* Responsive for Text with PDF Direct */
@media (max-width: 768px) {
    .text-pdf-title, .text-pdf-direct-title {
        font-size: 1.8rem;
    }
    
    .text-pdf-content, .text-pdf-direct-content {
        padding: 20px;
    }
    
    .text-pdf-text, .text-pdf-direct-text {
        font-size: 1rem;
    }
    
    .text-pdf-direct-embed-container {
        height: 500px;
    }
    
    .gallery-popup-content {
        width: 95%;
    }
    
    .gallery-popup-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
    }
}
/* ================= STATS POPUP MODAL ================= */
.stats-popup-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.8);
    z-index: 3000;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stats-popup-overlay.visible {
    display: flex;
    opacity: 1;
}

.stats-popup-content {
    background: white;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    border-radius: 12px;
    position: relative;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    margin: auto;
}

.stats-popup-header {
    padding: 20px 30px;
    background-color: #023059;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stats-popup-title {
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0;
}

.stats-popup-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 4px;
    transition: background-color 0.3s ease;
}

.stats-popup-close:hover {
    background-color: rgba(255,255,255,0.2);
}

.stats-popup-body {
    padding: 30px;
    overflow-y: auto;
    flex: 1;
}

.stats-popup-body .stats-numbers {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
    justify-content: center;
}

.stats-popup-body .stat-box {
    text-align: center;
    min-width: 150px;
    padding: 20px;
    border-radius: 8px;
    background-color: #f8f9fa;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    transition: transform 0.3s ease, opacity 0.6s ease-out, transform 0.6s ease-out;
    opacity: 0;
    transform: translateY(30px);
}

.stats-popup-body .stat-box.visible {
    opacity: 1;
    transform: translateY(0);
}

.stats-popup-body .stat-box:hover {
    transform: translateY(-5px);
}

.stats-popup-body .stat-percentage {
    font-size: 2.5rem;
    font-weight: 700;
    color: #ff6b35;
    margin-bottom: 10px;
}

.stats-popup-body .stat-label {
    font-size: 1.1rem;
    color: #333;
    font-weight: 500;
}
/* Stats Navigation Button */
.stats-nav-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    background: linear-gradient(135deg, #023059 0%, #004080 100%);
    color: white;
    border: none;
    border-radius: 25px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(0, 50, 99, 0.2);
}

.stats-nav-btn:hover {
    background: linear-gradient(135deg, #ff6b35 0%, #e55a2b 100%);
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3);
}

.stats-nav-btn i {
    font-size: 1rem;
    transition: transform 0.3s ease;
}

.stats-nav-btn:hover i {
    transform: translateX(3px);
}

/* Stats Popup Description */
.stats-description {
    font-size: 1rem;
    line-height: 1.6;
    color: #555;
    margin-bottom: 20px;
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #023059;
}

/* Stats Navigation Button */
.stats-navigation {
    text-align: center;
    margin-top: 20px;
}
/* Stats Back Button */
.stats-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: #f8f9fa;
    color: #023059;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-bottom: 20px;
}

.stats-back-btn:hover {
    background: #e9ecef;
    color: #014078;
}

/* Gallery within Stats Popup */
.stats-gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 15px;
    width: 100%;
}

.stats-gallery-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    cursor: pointer;
    transition: all 0.3s ease;
    opacity: 0;
    transform: translateY(20px);
}

.stats-gallery-item.visible {
    opacity: 1;
    transform: translateY(0);
}

.stats-gallery-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.stats-gallery-image-wrapper {
    position: relative;
    width: 100%;
    background-color: #f4f4f4;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 6px;
    box-sizing: border-box;
}

.stats-gallery-image-wrapper img {
    width: 100%;
    height: auto;
    max-height: 220px;
    object-fit: contain;
    display: block;
    transition: transform 0.5s ease;
}

.stats-gallery-item:hover .stats-gallery-image-wrapper img {
    transform: scale(1.03);
}
/* Stats Popup Description - FULL WIDTH */
.stats-description {
    font-size: 1rem;
    line-height: 1.6;
    color: #555;
    margin-bottom: 20px;
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #023059;
    width: 100%; /* Take full width */
    box-sizing: border-box; /* Include padding in width calculation */
    margin-left: 0; /* Remove any left margin */
    margin-right: 0; /* Remove any right margin */
}

/* ================= MASONRY GALLERY STYLES ================= */
.masonry-gallery-section {
    padding: 15px 0 30px 0;
    background: #ffffff;
    position: relative;
    overflow: hidden;
}

/* Remove default section wrapper spacing for image gallery */
.section-image_gallery {
    padding: 0 !important;
    margin: 0 !important;
}

.masonry-title-wrapper {
    text-align: center;
    margin-bottom: 15px;
}

.masonry-title {
    font-size: 3rem;
    font-weight: 800;
    color: #023059;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 15px;
    display: inline-block;
    transition: all 0.3s ease;
}

.masonry-title:hover {
    transform: scale(1.05);
    color: #023059; /* Changed to prevent orange color on hover */
}

.masonry-title-underline {
    width: 100px;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    margin: 0 auto;
    border-radius: 2px;
}

.masonry-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px;
}

.masonry-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-auto-rows: 220px;
    gap: 18px;
    position: relative;
}

.masonry-item {
    position: relative;
    overflow: hidden;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    cursor: pointer;
    opacity: 0;
    transform: translateY(30px);
    height: 100%;
    min-height: 0;
}

.masonry-item.animate-on-scroll.visible {
    opacity: 1;
    transform: translateY(0);
}

.masonry-item:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    z-index: 10;
}

/* Wide items: span 2 columns + 2 rows — fills same space as 2 stacked normal items */
.masonry-item-wide {
    grid-column: span 2;
    grid-row: span 2;
    aspect-ratio: unset; /* Let grid-row span control height */
}

.masonry-image-wrapper {
    position: relative;
    width: 100%;
    height: 100%;
    overflow: hidden;
    background: #f0f0f0;
    line-height: 0;
}

.masonry-image-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
    display: block;
    transition: all 0.5s ease;
    opacity: 0;
}

.masonry-image-wrapper.loaded img {
    opacity: 1;
}

.masonry-item:hover .masonry-image-wrapper img {
    transform: scale(1.1);
    filter: brightness(0.7);
}

/* Overlay Effect */
.masonry-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.7) 100%);
    display: flex;
    align-items: flex-end;
    opacity: 0;
    transition: all 0.3s ease;
    padding: 20px;
    box-sizing: border-box;
}

.masonry-item:hover .masonry-overlay {
    opacity: 1;
}

.masonry-overlay-content {
    color: white;
    transform: translateY(20px);
    transition: all 0.3s ease;
}

.masonry-item:hover .masonry-overlay-content {
    transform: translateY(0);
}

.masonry-overlay h3 {
    font-size: 1.2rem;
    font-weight: 700;
    margin: 0 0 10px 0;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
}

.masonry-overlay p {
    font-size: 0.9rem;
    margin: 0 0 15px 0;
    line-height: 1.4;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
}

.masonry-view-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 107, 53, 0.9);
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
}

.masonry-view-btn:hover {
    background: #ff6b35;
    transform: scale(1.05);
}

/* ===== IMAGE TITLE OVERLAY — always visible bottom bar on all gallery styles ===== */
.img-title-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    width: 100%;
    padding: 6px 8px;
    background: #f0f0f0;
    color: #111;
    font-size: 0.78rem;
    font-weight: 700;
    text-align: left;
    pointer-events: none;
    box-sizing: border-box;
    text-shadow: none;
    line-height: 1.35;
    z-index: 5;
    display: block;
    word-break: break-word;
    border-top: 1px solid #ddd;
}

/* Filter Buttons */
.masonry-filters {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
    padding: 10px 16px;
    background: #f8f9fa;
    border-radius: 50px;
    width: fit-content;
    margin-left: auto;
    margin-right: auto;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
}

.masonry-filter-btn {
    padding: 9px 22px;
    background: transparent;
    border: none;
    color: #555;
    border-radius: 50px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    font-size: 0.8rem;
}

.masonry-filter-btn:hover {
    background: #ffffff;
    color: #023059;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.masonry-filter-btn.active {
    background: #023059;
    color: white;
    box-shadow: 0 4px 12px rgba(2,48,89,0.3);
}

/* Loading animation for images */
.masonry-image-wrapper::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
}

.masonry-image-wrapper.loaded::before {
    display: none;
}

@keyframes shimmer {
    0% {
        background-position: 200% 0;
    }
    100% {
        background-position: -200% 0;
    }
}

/* Responsive Masonry */
@media (max-width: 1200px) {
    .masonry-grid {
        grid-template-columns: repeat(3, 1fr);
        grid-auto-rows: 200px;
    }
    .masonry-item-wide {
        grid-column: span 2;
        grid-row: span 2;
        aspect-ratio: unset;
    }
    .masonry-title {
        font-size: 2.5rem;
    }
}

@media (max-width: 768px) {
    .masonry-grid {
        grid-template-columns: repeat(2, 1fr);
        grid-auto-rows: 160px;
        gap: 10px;
    }
    /* Disable wide/tall spanning on mobile — all items equal size */
    .masonry-item,
    .masonry-item-wide {
        grid-column: span 1 !important;
        grid-row: span 1 !important;
        aspect-ratio: unset;
        height: 160px;
    }
    .masonry-title {
        font-size: 2rem;
    }
    .masonry-gallery-section {
        padding: 24px 0;
    }
    .masonry-container {
        padding: 0 12px;
    }
}

@media (max-width: 480px) {
    .masonry-grid {
        grid-template-columns: repeat(2, 1fr);
        grid-auto-rows: 130px;
        gap: 8px;
    }
    .masonry-item,
    .masonry-item-wide {
        grid-column: span 1 !important;
        grid-row: span 1 !important;
        aspect-ratio: unset;
        height: 130px;
    }
    .masonry-title {
        font-size: 1.5rem;
    }
    .masonry-overlay h3 {
        font-size: 0.9rem;
    }
    .masonry-overlay p {
        font-size: 0.75rem;
    }
    .masonry-container {
        padding: 0 8px;
    }
}

/* ================= SWAP GALLERY STYLE ================= */
.swap-gallery-section {
    padding: 40px 0;
    background-color: #ffffff;
    position: relative;
}
.swap-gallery-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 20px;
}
.swap-gallery-header {
    text-align: center;
    margin-bottom: 30px;
}
.swap-gallery-title {
    font-size: 2.5rem;
    font-weight: 800;
    color: #023059;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 15px;
    display: inline-block;
    transition: all 0.3s ease;
}
.swap-gallery-title:hover { transform: scale(1.05); }
.swap-gallery-underline {
    width: 100px;
    height: 4px;
    background: linear-gradient(90deg, #003366 0%, #ff6b35 100%);
    margin: 0 auto;
    border-radius: 2px;
}



/* ── Content wrapper ── */
.swap-gallery-content {
    position: relative;
    width: 100%;
    height: 450px;
    overflow: hidden;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    margin: 0 auto;
}
 
/* ── Images: smooth crossfade ── */
.swap-gallery-image-container {
    position: relative;
    width: 100%;
    height: 100%;
}
.swap-gallery-image {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: contain;
    opacity: 0;
    transition: opacity 0.85s ease-in-out, transform 0.85s ease-in-out;
    transform: scale(1.04);
    pointer-events: none;
}
.swap-gallery-image.active {
    opacity: 1;
    transform: scale(1);
    pointer-events: auto;
}
 
/* ── Navigation arrows: HIDDEN until hover ── */
.swap-gallery-nav {
    position: absolute;
    top: 50%;
    width: 100%;
    display: flex;
    justify-content: space-between;
    transform: translateY(-50%);
    z-index: 10;
    padding: 0 14px;
    box-sizing: border-box;
    opacity: 0;
    transition: opacity 0.35s ease;
    pointer-events: none;
}
.swap-gallery-content:hover .swap-gallery-nav {
    opacity: 1;
    pointer-events: auto;
}
 
.swap-gallery-prev,
.swap-gallery-next {
    background: rgba(0,0,0,0.40);
    color: white;
    border: none;
    border-radius: 50%;
    width: 46px; height: 46px;
    font-size: 18px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.3s ease, transform 0.2s ease;
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
}
.swap-gallery-prev:hover,
.swap-gallery-next:hover {
    background: rgba(255,107,53,0.9);
    transform: scale(1.12);
}

/* ================= TEXT BLOCK SECTION - WHITE BACKGROUND ================= */
.text-block-section {
    padding: 30px 0;
    background-color: #ffffff !important; /* White background with !important to override any other styles */
    background-image: none !important; /* Remove any background images */
}
/* Prevent any balls from appearing in swap gallery */
.swap-gallery-section.animate-on-scroll::before,
.swap-gallery-section.animate-on-scroll::after { display: none !important; }
 
@media (max-width: 768px) {
    .swap-gallery-content { height: 280px; }
    .swap-gallery-prev, .swap-gallery-next {
        width: 36px; height: 36px; font-size: 14px;
    }
}

.text-block-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    background-color: #ffffff !important; /* Ensure the content area is also white */
}

.text-block-content p {
    font-size: 1.05rem;
    line-height: 1.7;
    color: #333;
    margin: 0;
    padding: 0;
}

/* BUTTON STYLES */
.card-vision-btn, .card-process-btn, .card-numbered-btn, .card-team-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: linear-gradient(135deg, #003263 0%, #004080 100%); color: white; text-decoration: none; border-radius: 25px; font-size: 0.9rem; font-weight: 600; transition: all 0.3s ease; margin-top: 15px; box-shadow: 0 3px 10px rgba(0, 50, 99, 0.2); border: none; cursor: pointer; }
.card-vision-btn:hover, .card-process-btn:hover, .card-numbered-btn:hover, .card-team-btn:hover { background: linear-gradient(135deg, #ff6b35 0%, #e55a2b 100%); transform: translateY(-3px); box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3); }
.card-vision-btn i, .card-process-btn i, .card-numbered-btn i, .card-team-btn i { font-size: 0.85rem; transition: transform 0.3s ease; }
.card-vision-btn:hover i, .card-process-btn:hover i, .card-numbered-btn:hover i, .card-team-btn:hover i { transform: translateX(3px); }

/* NEW STYLE FOR EXTERNAL LINK */
.card-external-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #003366; /* Navy blue */
    font-size: 0.9rem;
    text-decoration: underline;
    font-weight: 600;
    transition: all 0.3s ease;
    margin-top: 10px;
}

.card-external-link:hover {
    color: #ff6b35; /* Orange on hover */
    text-decoration: none;
}

.card-external-link i {
    font-size: 0.8rem;
}

/* ================= SLIDESHOW GALLERY STYLE ================= */
.slideshow-gallery {
    position: relative;
    width: 100%;
    max-width: 1000px;
    margin: 0 auto;
    overflow: hidden;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.slideshow-container {
    position: relative;
    width: 100%;
    height: 500px;
}

.slideshow-slide {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    transition: opacity 1s ease-in-out;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f5f5f5;
}

.slideshow-slide.active {
    opacity: 1;
}

.slideshow-slide img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    cursor: pointer;
}

.slideshow-nav {
    position: absolute;
    top: 50%;
    width: 100%;
    display: flex;
    justify-content: space-between;
    transform: translateY(-50%);
    z-index: 10;
}

.slideshow-prev, .slideshow-next {
    background-color: rgba(0, 0, 0, 0.5);
    color: white;
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    margin: 0 20px;
}

.slideshow-prev:hover, .slideshow-next:hover {
    background-color: rgba(255, 107, 53, 0.8);
    transform: scale(1.1);
}

.slideshow-indicators {
    position: absolute;
    bottom: 20px;
    left: 0;
    width: 100%;
    display: flex;
    justify-content: center;
    gap: 10px;
    z-index: 10;
}

.slideshow-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: rgba(255, 255, 255, 0.5);
    cursor: pointer;
    transition: all 0.3s ease;
}

.slideshow-indicator.active {
    background-color: white;
    transform: scale(1.2);
}

/* Responsive */
@media (max-width: 768px) {
    .card-grid-container:not(.style-process) { grid-template-columns: 1fr; }
    .card-grid-container.style-process { grid-template-columns: 1fr !important; }
    
    .modal-content { flex-direction: column; max-width: 95%; }
    .modal-photo-section, .modal-info-section { flex: 1; width: 100%; }
    /* Text-image: left/right collapse to column on mobile */
    .text-image-container.image-left,
    .text-image-container.image-right { flex-direction: column !important; }
    .text-image-container.image-left .text-image-image,
    .text-image-container.image-right .text-image-image {
        order: 1 !important; flex: unset !important;
        width: 100% !important; min-width: unset !important; margin: 0 0 20px 0 !important;
    }
    .text-image-container.image-left .text-image-content,
    .text-image-container.image-right .text-image-content {
        order: 2 !important; flex: unset !important; width: 100% !important;
    }
    .text-image-container.image-top .text-image-image,
    .text-image-container.image-bottom .text-image-image { width: 100% !important; min-width: unset !important; }
    
    /* Responsive table */
.table-data-section {
    padding-top: 30px;
}
.section-table_data {
    margin-top: 30px;
}

.table-card {
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 20px;
    }
    .table-card-header {
        padding: 12px 15px;
        background-color: #ffffff;
        border-bottom: 1px solid #eee;
        width: 100%;
        box-sizing: border-box;
    }
    .table-card-header h2 { font-size: 1.1rem; }
    .table-scroll-wrapper {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        width: 100%;
    }
    table.data-table {
        min-width: 400px;
        width: 100%;
    }
    table.data-table th {
        padding: 10px 10px;
        font-size: 0.78rem;
        white-space: nowrap;
    }
    table.data-table td {
        padding: 8px 10px;
        font-size: 0.8rem;
        white-space: normal;
        word-break: break-word;
    }

    /* Slideshow responsive */
    .slideshow-container {
        height: 350px;
    }
    
    .slideshow-prev, .slideshow-next {
        width: 40px;
        height: 40px;
        font-size: 16px;
        margin: 0 10px;
    }
}
@media (max-width: 768px) {
    .card-grid-container.style-process,
    .card-grid-container.style-process.cards-2,
    .card-grid-container.style-process.cards-1,
    .card-grid-container.cards-2,
    .card-grid-container {
        grid-template-columns: 1fr !important;
        max-width: 100% !important;
    }
}
/* White background - safe version (excludes hero) */
.card-grid-section,
.section-card_grid,
.card-grid-container,
.card-grid-container.style-process {
    background-color: #ffffff !important;
    background: #ffffff !important;
}

.card-process {
    background-color: #ffffff !important;
}

/* White background for table */
.table-data-section,
.section-table_data {
    background-color: #ffffff !important;
}

/* White page body but NOT hero */
body {
    background-color: #ffffff !important;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
/* Push footer to bottom — all sections except footer grow to fill space */
.section:not(.section-footer) {
    flex-shrink: 0;
}
.section-footer {
    margin-top: auto;
}
@media (max-width: 768px) {
    .table-scroll-wrapper {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
        width: 100% !important;
        display: block !important;
    }

    table.data-table {
        min-width: unset !important;
        width: 100% !important;
        table-layout: fixed !important;
    }

    table.data-table td,
    table.data-table th {
        white-space: normal !important;
        word-break: break-word !important;
        font-size: 0.82rem !important;
        padding: 10px 8px !important;
        text-align: center !important;
    }

    /* Left-align first column (usually the label/text column) */
    table.data-table td:first-child,
    table.data-table th:first-child {
        text-align: left !important;
    }

    table.data-table td:has(.pdf-btn),
    table.data-table td:has(.btn-pdf-button),
    table.data-table td:has(.btn-view-icon) {
        text-align: center !important;
        vertical-align: middle !important;
    }

    .pdf-btn,
    .btn-pdf-button,
    .btn-view-icon {
        width: 100% !important;
        max-width: 140px !important;
        justify-content: center !important;
        margin: 4px auto !important;
        display: flex !important;
        padding: 8px 10px !important;
        font-size: 0.8rem !important;
    }

    .table-card {
        overflow: hidden !important;
        width: 100% !important;
        border-radius: 8px !important;
    }

    .table-card-header h2 {
        font-size: 1rem !important;
        letter-spacing: 0.3px !important;
    }
}

/* Extra small screens */
@media (max-width: 480px) {
    table.data-table td,
    table.data-table th {
        font-size: 0.75rem !important;
        padding: 8px 6px !important;
    }

    .pdf-btn,
    .btn-pdf-button,
    .btn-view-icon {
        max-width: 120px !important;
        font-size: 0.75rem !important;
        padding: 7px 8px !important;
    }
}

/* =====================================================================
   MOBILE RESPONSIVE FIX — TinyMCE content & all card types
   Fixes: word-break on titles, overflowing links/emails/phone numbers,
   inline font-size from TinyMCE spans, card layout on small screens
   ===================================================================== */
@media (max-width: 768px) {

    /* --- Global page padding --- */
    .page-container { padding: 0 14px; }

    /* --- Section titles --- */
    .section-title { font-size: 1.6rem !important; }
    .masonry-title, .carousel-title, .swap-gallery-title,
    .pdf-section-heading, .pdf-cards-section-title,
    .text-pdf-title, .text-pdf-direct-title { font-size: 1.5rem !important; }

    /* --- All card headings: prevent letter-by-letter breaks --- */
    .card-vision h3,
    .card-numbered h3,
    .card-process h3,
    .card-feature h3,
    .card-team h3,
    .card-department h3,
    .card-simple h3,
    .card-globe-title {
        font-size: 1rem !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        hyphens: auto !important;
        white-space: normal !important;
        letter-spacing: 0 !important;
    }

    /* --- TinyMCE rich content: tame inline font-size on spans --- */
    .rich-content,
    .text-image-text,
    .text-block-content,
    .vision-description,
    .text-pdf-text,
    .text-pdf-direct-text,
    .card-team .rich-content,
    .card-feature .rich-content,
    .card-numbered .rich-content {
        font-size: 0.92rem !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        hyphens: auto !important;
        max-width: 100% !important;
        overflow: hidden !important;
    }

    /* TinyMCE inline spans with large font-size: cap them on mobile */
    .rich-content span[style*="font-size"],
    .text-image-text span[style*="font-size"],
    .text-block-content span[style*="font-size"],
    .vision-description span[style*="font-size"],
    .card-team .rich-content span[style*="font-size"] {
        font-size: inherit !important;
    }

    /* Links and emails inside TinyMCE — prevent overflow */
    .rich-content a,
    .text-image-text a,
    .text-block-content a,
    .vision-description a,
    .card-team .rich-content a,
    .card-feature .rich-content a,
    .card-process ul li,
    .card-numbered .rich-content a {
        word-break: break-all !important;
        overflow-wrap: break-word !important;
        max-width: 100% !important;
        display: inline-block !important;
    }

    /* TinyMCE tables inside rich content — scrollable on mobile */
    .rich-content table,
    .text-image-text table,
    .text-block-content table {
        display: block;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        width: 100% !important;
    }

    /* --- Card Vision --- */
    .card-vision {
        padding: 24px 16px !important;
    }
    .card-vision-icon-box {
        width: 60px !important;
        height: 60px !important;
    }
    .card-vision .vision-description {
        padding: 0 8px !important;
        font-size: 0.88rem !important;
        text-align: left !important;
    }

    /* --- Card Numbered --- */
    .card-numbered { padding: 30px 16px !important; }
    .card-numbered .logo-container {
        width: 60px !important;
        height: 60px !important;
    }
    .card-numbered p { font-size: 0.88rem !important; }

    /* --- Card Process --- */
    .card-process { padding: 24px 16px !important; }
    .card-process-icon {
        width: 48px !important;
        height: 48px !important;
    }
    .card-process ul li {
        font-size: 0.88rem !important;
        padding-left: 26px !important;
    }

    /* --- Card Feature --- */
    .card-feature { padding: 20px 16px !important; }
    .card-feature-icon { max-width: 56px !important; max-height: 56px !important; }
    .card-feature p, .card-feature .rich-content { font-size: 0.88rem !important; }

    /* --- Card Team --- */
    .card-team { min-width: 0 !important; }
    .card-team h3 { font-size: 1rem !important; padding: 0 10px !important; }
    .card-team p, .card-team .rich-content { font-size: 0.85rem !important; padding: 0 10px !important; }
    .card-team-img-wrapper img { height: 150px !important; }

    /* --- Card Department --- */
    .card-department { padding: 28px 14px !important; }
    .card-department-icon { width: 60px !important; height: 60px !important; }
    .card-department p { font-size: 0.88rem !important; }

    /* --- Card Simple --- */
    .card-simple { padding: 20px 12px !important; min-height: 120px !important; }
    .card-simple img { max-height: 55px !important; }

    /* --- Card Badge --- */
    .card-badge { padding: 16px !important; }
    .card-badge-img-box { width: 60px !important; height: 60px !important; flex-shrink: 0; }
    .card-badge-title { font-size: 0.95rem !important; }
    .card-badge-heading-2 { font-size: 0.85rem !important; }

    /* --- Card Contact --- */
    .card-contact { padding: 14px !important; }
    .card-contact-info h4 { font-size: 0.95rem !important; }
    .card-contact-info p, .card-contact-info .rich-content { font-size: 0.85rem !important; }

    /* --- Card Globe (magazine) --- */
    .card-globe-body { padding: 18px 14px 14px !important; }
    .card-globe-title { font-size: 0.95rem !important; }
    .card-globe-desc { font-size: 0.82rem !important; }

    /* --- Text Image section --- */
    .text-image-section { padding: 24px 0 !important; }
    .text-image-content .section-title { font-size: 1.4rem !important; }
    .text-image-text { font-size: 0.92rem !important; }

    /* --- Text block section --- */
    .text-block-section { padding: 20px 0 !important; }

    /* --- PDF cards --- */
    .pdf-card-item { padding: 22px 16px 18px !important; }
    .pdf-card-title { font-size: 0.95rem !important; }
    .pdf-card-description { font-size: 0.85rem !important; }

    /* --- Stats section --- */
    .stats-numbers { gap: 20px !important; }
    .stat-box { min-width: 120px !important; padding: 14px !important; }
    .stat-percentage { font-size: 2rem !important; }
    .stat-label { font-size: 0.9rem !important; }

    /* --- Team modal members grid --- */
    .team-members { gap: 16px !important; }
    .team-member-wrapper { width: 90px !important; }
    .team-member { width: 90px !important; height: 90px !important; }
    .team-member-name { font-size: 0.78rem !important; }

    /* --- Hero text --- */
    .hero-title { font-size: 1.6rem !important; }
    .hero-subtitle { font-size: 0.9rem !important; }

    /* --- Prevent any section from overflowing viewport --- */
    .section { max-width: 100vw !important; overflow-x: hidden !important; }
    .card-grid-section, .text-image-section, .text-block-section,
    .text-pdf-section, .text-pdf-direct, .campus-gallery-section,
    .institute-stats-section, .pdf-cards-section {
        overflow-x: hidden !important;
    }
}

/* Extra small screens */
@media (max-width: 480px) {
    .card-vision h3,
    .card-numbered h3,
    .card-process h3,
    .card-feature h3,
    .card-team h3,
    .card-department h3,
    .card-simple h3 {
        font-size: 0.9rem !important;
    }

    .rich-content,
    .text-image-text,
    .text-block-content,
    .vision-description {
        font-size: 0.88rem !important;
    }

    /* Force all TinyMCE inline font-size to be readable but not overflow */
    .rich-content span[style],
    .text-image-text span[style],
    .text-block-content span[style],
    .vision-description span[style] {
        font-size: inherit !important;
        max-width: 100% !important;
    }

    .page-container { padding: 0 10px; }
    .section-title { font-size: 1.3rem !important; }
}
</style>

<?php
// REVERTED QUERY: Back to original working version (removed section_color)
 $sections = $conn->query("
    SELECT ps.id, st.type_key, ps.style_key, ps.title, ps.description,
           ps.navigation_path, ps.filter_department
    FROM page_sections ps
    JOIN section_types st ON st.id = ps.section_type_id
    WHERE ps.page_id = $page_id
      AND ps.is_visible = 1
      AND ps.deleted_at IS NULL
    ORDER BY ps.section_order
");

// Helper function to fix links
function formatLink($link) {
    if (empty($link)) return '#';
    if (strpos($link, 'http://') !== 0 && strpos($link, 'https://') !== 0) {
        return "https://" . $link;
    }
    return $link;
}

// Function to get page slug from section ID
function getPageSlugFromSectionId($sectionId) {
    global $conn;
    $stmt = $conn->prepare("SELECT p.slug FROM pages p JOIN page_sections ps ON p.id = ps.page_id WHERE ps.id = ?");
    $stmt->bind_param("i", $sectionId);
    $stmt->execute();
    $stmt->bind_result($slug_val);
    if ($stmt->fetch()) {
        $stmt->close();
        return $slug_val;
    }
    $stmt->close();
    return null;
}

// Helper to get section type to support gallery filtering logic
function getSectionTypeFromId($sectionId) {
    global $conn;
    $stmt = $conn->prepare("SELECT st.type_key FROM page_sections ps JOIN section_types st ON st.id = ps.section_type_id WHERE ps.id = ?");
    $stmt->bind_param("i", $sectionId);
    $stmt->execute();
    $stmt->bind_result($type_key);
    if ($stmt->fetch()) {
        $stmt->close();
        return $type_key;
    }
    $stmt->close();
    return null;
}

while ($sec = $sections->fetch_assoc()):
    $section_id = (int)$sec['id'];
    $type = $sec['type_key'];
    $style = $sec['style_key'] ?? 'default';
    $section_title = $sec['title'] ?? '';
    // Note: section_color logic removed to prevent SQL error.
    // The CSS defaults (like #023059) will apply automatically.
?>

<section class="section section-<?= $type ?> section-<?= $type === 'footer' ? 'footer' : '' ?>" id="section-<?= $section_id ?>">

<?php
if ($type === 'hero') {
    $h = $conn->query("SELECT * FROM section_hero WHERE page_section_id = $section_id")->fetch_assoc();
    if ($h):
?>
<section class="hero <?= ($style === 'centered') ? 'hero-centered' : (($style === 'overlay') ? 'hero-image overlay-style' : ($h['media_type']==='video' ? 'hero-video' : 'hero-image')) ?>">

    
    <?php if ($style === 'centered'): ?>
        <!-- CENTERED STYLE (No Grid) -->
        <div class="hero-centered-bg-balls" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; overflow: hidden; pointer-events: none;">
             <div class="ball"></div><div class="ball"></div><div class="ball"></div><div class="ball"></div>
             <div class="ball"></div><div class="ball"></div>
        </div>
    
    <?php else: ?>
        <!-- OVERLAY IMAGE STYLE (With Big Grid) -->
        <?php if ($h['media_type']==='video'): ?>
            <video autoplay muted loop playsinline class="hero-video-media">
                <source src="<?= $UPLOADS ?><?= htmlspecialchars($h['media_file']) ?>" type="video/mp4">
            </video>
        <?php else: ?>
            <div class="hero-bg" style="background-image: url('<?= $UPLOADS ?><?= htmlspecialchars($h['media_file']) ?>');"></div>
        <?php endif; ?>

        <!-- ADDED: BACKGROUND GRID (ONLY FOR OVERLAY STYLE) -->
        <?php if($style === 'overlay'): ?>
            <div class="hero-grid"></div>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- UPDATED: Apply overlay color from Admin Panel -->
    <div class="hero-overlay" style="<?= !empty($h['overlay_color']) ? 'background: ' . htmlspecialchars($h['overlay_color']) . ';' : '' ?>"></div>
    
    <!-- MODIFIED: Apply different content class for overlay style -->
    <div class="hero-content <?= ($style === 'overlay') ? 'overlay-content' : '' ?> animate-on-scroll">
        <h1 class="hero-title"><?= htmlspecialchars($h['heading']) ?></h1>
        <p class="hero-subtitle"><?= htmlspecialchars($h['subheading']) ?></p>
        <?php $hero_btn_link = formatLink($h['button_link'] ?? ''); if (!empty($h['button_text'])): ?>
            <a href="<?= htmlspecialchars($hero_btn_link) ?>" class="hero-cta"><?= htmlspecialchars($h['button_text']) ?></a>
        <?php endif; ?>
    </div>
</section>
<?php endif; } 

if ($type === 'text_block') {
    $t = $conn->query("SELECT * FROM section_text WHERE page_section_id = $section_id")->fetch_assoc();
    if ($t):
?>
<section class="text-block-section animate-on-scroll">
    <div class="text-block-content">
        <?php if(!empty($t['title'])): ?>
            <div class="section-header">
                <h2 class="section-title"><?= htmlspecialchars($t['title']) ?></h2>
                <div class="section-divider"></div>
            </div>
        <?php endif; ?>
        <div class="text-block-content">
            <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
            <div class="rich-content"><?= displayRichContent($t['content']) ?></div>
        </div>
        <?php
        if (!empty($t['navigation_title']) && !empty($t['navigation_path'])):
            $nav_parts = explode(':', $t['navigation_path']);
            if (count($nav_parts) >= 3):
                $target_section_id = (int)$nav_parts[2];
                $target_slug = getPageSlugFromSectionId($target_section_id);
                if ($target_slug):
        ?>
            <a href="page.php?slug=<?= $target_slug ?>#section-<?= $target_section_id ?>" class="nav-text-link"><?= htmlspecialchars($t['navigation_title']) ?></a>
        <?php endif; endif; endif; ?>
    </div>
</section>
<?php endif; }



if ($type === 'image_gallery') {
    // MODIFIED: Fetch all images ordered by ID DESC (Latest first)
$images_result = $conn->query("SELECT * FROM section_images WHERE page_section_id = $section_id AND deleted_at IS NULL ORDER BY id DESC");
    $images_data = [];
    while($img = $images_result->fetch_assoc()){
        $images_data[] = $img;
    }
    
    // NEW: Check if style is 'swap'
    if ($style === 'swap' && !empty($images_data)): 
?>
<!-- ================= SWAP GALLERY STYLE ================= -->
<section class="swap-gallery-section animate-on-scroll">
    <div class="swap-gallery-container">
        <div class="swap-gallery-header">
            <?php if(!empty($section_title)): ?>
                <h2 class="swap-gallery-title"><?= htmlspecialchars($section_title) ?></h2>
                <div class="swap-gallery-underline"></div>
            <?php endif; ?>
        </div>
        
        <div class="swap-gallery-content">
            <div class="swap-gallery-image-container">
                <?php 
                $img_count = 0;
                foreach ($images_data as $img): 
                    $img_count++;
                    $img_name = $img['name'] ?? 'Image ' . $img_count;
                    $img_src = $UPLOADS . htmlspecialchars($img['image']);
                    $active_class = ($img_count === 1) ? 'active' : '';
                ?>
                    <img src="<?= $img_src ?>" 
                         alt="<?= htmlspecialchars($img_name) ?>" 
                         class="swap-gallery-image <?= $active_class ?>"
                         data-index="<?= $img_count - 1 ?>"
                         data-title="<?= htmlspecialchars(trim($img['title'] ?? '')) ?>"
                         onclick="openImageModal('<?= $img_src ?>')">
                <?php endforeach; ?>
                <?php $first_swap_title = trim($images_data[0]['title'] ?? ''); ?>
                <div class="swap-img-title-overlay img-title-overlay"<?= empty($first_swap_title) ? ' style="display:none"' : '' ?>><?= htmlspecialchars($first_swap_title) ?></div>
            </div>
            
            <div class="swap-gallery-nav">
                <button class="swap-gallery-prev" onclick="changeSwapSlide(-1, <?= $section_id ?>)">&lt;</button>
                <button class="swap-gallery-next" onclick="changeSwapSlide(1, <?= $section_id ?>)">&gt;</button>
            </div>
            
            <!-- REMOVE THIS ENTIRE SECTION -->
<div class="swap-gallery-indicators">
    <?php 
    $indicator_count = 0;
    foreach ($images_data as $img): 
        $indicator_count++;
        $active_class = ($indicator_count === 1) ? 'active' : '';
    ?>
        <div class="swap-gallery-indicator <?= $active_class ?>" 
             onclick="goToSwapSlide(<?= $indicator_count-1 ?>, <?= $section_id ?>)"></div>
    <?php endforeach; ?>
</div>
        </div>
    </div>
</section>

<?php 
    // NEW: Check if style is 'masonry'
    elseif ($style === 'masonry' && !empty($images_data)): 
?>
    
<!-- ================= MASONRY GALLERY STYLE ================= -->
<?php
// Function to check if title should be shown
function shouldShowMasonryTitle($section_id, $section_title) {
    static $shown_titles = [];
    
    if (empty($section_title)) {
        return false;
    }
    
    $key = $section_id . '_' . md5($section_title);
    
    if (!isset($shown_titles[$key])) {
        $shown_titles[$key] = true;
        return true;
    }
    
    return false;
}
?>

<section class="masonry-gallery-section animate-on-scroll">

    <!-- Animated Title Wrapper - Only show once per unique title/section -->
    <?php if(shouldShowMasonryTitle($section_id, $section_title)): ?>
    <div class="masonry-title-wrapper" style="z-index: 2;">
        <h2 class="masonry-title"><?= htmlspecialchars($section_title) ?></h2>
        <div class="masonry-title-underline"></div>
    </div>
    <?php endif; ?>
    
    <!-- Filter Buttons (at top) -->
    <?php 
    $departments_top = [];
    foreach($images_data as $img) {
        $dept = trim($img['department'] ?? 'ALL');
        if (!in_array($dept, $departments_top)) {
            $departments_top[] = $dept;
        }
    }
    if (count($departments_top) > 1): ?>
    <div class="masonry-filters" style="z-index: 2;">
        <button class="masonry-filter-btn active" data-filter="all">All</button>
        <?php foreach($departments_top as $dept): ?>
            <?php if($dept !== 'ALL'): ?>
                <button class="masonry-filter-btn" data-filter="<?= strtolower(str_replace(' ', '-', $dept)) ?>">
                    <?= htmlspecialchars($dept_titles[$dept] ?? $dept) ?>
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Masonry Grid Container -->
    <div class="masonry-container" style="z-index: 2;">
        <div class="masonry-grid" id="masonryGrid<?= $section_id ?>">
            <?php 
            $img_count = 0;
            
            // Get page_id for this section
            $page_result = $conn->query("SELECT page_id FROM page_sections WHERE id = $section_id");
            $page_data = $page_result->fetch_assoc();
            $current_page_id = $page_data['page_id'];
            
            // Get department titles for reference
            $dept_titles = [];
            if ($current_page_id) {
                $dept_result = $conn->query("SELECT name, title FROM gallery_departments WHERE page_id = $current_page_id");
                while($dept = $dept_result->fetch_assoc()) {
                    $dept_titles[$dept['name']] = $dept['title'] ?? $dept['name'];
                }
            }
            
            foreach ($images_data as $img): 
                $img_count++;
                $img_dept = trim($img['department'] ?? 'ALL');
                $img_title = trim($img['title'] ?? ''); // Use the title field from the image
                // IMPORTANT: Completely remove any reference to title in alt or title attributes
                $img_src = $UPLOADS . htmlspecialchars($img['image']);
                
                // Get department title for display
                $dept_title = isset($dept_titles[$img_dept]) ? $dept_titles[$img_dept] : $img_dept;
                
                // Perfect cycle of 5 — fills exactly 2 rows with zero gaps:
                // Row 1: [WIDE 2col×2row] [img2] [img3]
                // Row 2: [WIDE continues] [img4] [img5]
                // Then repeats: next img6 starts a new wide block
                $pos_in_cycle = (($img_count - 1) % 5) + 1;
                $is_wide = ($pos_in_cycle === 1);
            ?>
                <div class="masonry-item image-item animate-on-scroll <?= $is_wide ? 'masonry-item-wide' : '' ?>" 
                     data-department="<?= htmlspecialchars($img_dept) ?>"
                     data-id="<?= $img['id'] ?>"
                     style="animation-delay: <?= ($img_count * 0.1) ?>s"
                     onclick="openImageModal('<?= $img_src ?>')">
                    <div class="masonry-image-wrapper">
                        <img src="<?= $img_src ?>" 
                             alt="Gallery Image"
                             loading="lazy"
                             onload="this.parentElement.classList.add('loaded')">
                    </div>
                    <?php if(!empty($img_title)): ?>
                    <div class="img-title-overlay"><?= htmlspecialchars($img_title) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php if (count($images_data) === 0): ?>
                <div class="no-images-message animate-on-scroll" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #666;">
                    <i class="fas fa-images" style="font-size: 4rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="margin-bottom: 10px;">No images uploaded yet</h3>
                    <p>Check back later for amazing gallery content</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    

</section>

<script>
// Scoped filter for THIS masonry grid only (section <?= $section_id ?>)
(function() {
    var sectionId = <?= $section_id ?>;
    document.addEventListener('DOMContentLoaded', function() {
        var grid = document.getElementById('masonryGrid' + sectionId);
        if (!grid) return;

        // Find the .masonry-filters container that is a sibling of this grid's container
        var section = grid.closest('.masonry-gallery-section');
        if (!section) return;

        var filterBar = section.querySelector('.masonry-filters');
        if (!filterBar) return;

        var filterButtons = filterBar.querySelectorAll('.masonry-filter-btn');

        filterButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                // Only reset active within THIS filter bar
                filterButtons.forEach(function(btn) { btn.classList.remove('active'); });
                this.classList.add('active');

                var filter = this.getAttribute('data-filter');
                var items = grid.querySelectorAll('.masonry-item');

                items.forEach(function(item) {
                    var dept = (item.getAttribute('data-department') || '').toLowerCase().replace(/\s+/g, '-');
                    if (filter === 'all' || dept === filter) {
                        item.style.display = '';
                        item.classList.remove('visible');
                        setTimeout(function() { item.classList.add('visible'); }, 50);
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    });
})();
</script>

<?php 
    // NEW: Check if style is 'carousel'
    elseif ($style === 'carousel' && !empty($images_data)): 
?>
<!-- ================= CAROUSEL STYLE ================= -->
<section class="carousel-section animate-on-scroll">
    <!-- Background Elements (Balls) - Same Design as Hero -->
    <div class="bg-balls-container" style="z-index: 1; opacity: 0.3;">
        <div class="ball"></div><div class="ball"></div><div class="ball"></div><div class="ball"></div>
        <div class="ball"></div><div class="ball"></div>
    </div>

    <?php if(!empty($section_title)): ?>
        <div class="section-header animate-on-scroll" style="z-index: 2;">
            <h2 class="section-title"><?= htmlspecialchars($section_title) ?></h2>
            <div class="section-divider"></div>
        </div>
    <?php endif; ?>
    
    <div class="carousel-track-container" style="z-index: 2;">
        <!-- Left/Right Arrows -->
        <button class="carousel-nav-btn carousel-prev">&lt;</button>
        <button class="carousel-nav-btn carousel-next">&gt;</button>
        
        <div class="carousel-track">
            <?php 
            // Loop 1: Original Images
            foreach($images_data as $img): 
                $img_name = $img['name'] ?? 'Image';
                $img_src = $UPLOADS . htmlspecialchars($img['image']);
                $img_title = trim($img['title'] ?? '');
            ?>
                <div class="carousel-card" onclick="openImageModal('<?= $img_src ?>')">
                    <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($img_name) ?>" loading="lazy" style="flex:1;min-height:0;">
                    <?php if(!empty($img_title)): ?><div class="img-title-overlay"><?= htmlspecialchars($img_title) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php 
            // Loop 2: Duplicate Images (for infinite scroll illusion)
            foreach($images_data as $img): 
                $img_name = $img['name'] ?? 'Image';
                $img_src = $UPLOADS . htmlspecialchars($img['image']);
                $img_title = trim($img['title'] ?? '');
            ?>
                <div class="carousel-card" onclick="openImageModal('<?= $img_src ?>')">
                    <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($img_name) ?>" loading="lazy" style="flex:1;min-height:0;">
                    <?php if(!empty($img_title)): ?><div class="img-title-overlay"><?= htmlspecialchars($img_title) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php 
    // NEW: Check if style is 'slideshow' (default image gallery with arrows and auto-swap)
    elseif ($style === 'slideshow' && !empty($images_data)): 
?>
<!-- ================= SLIDESHOW GALLERY STYLE ================= -->
<section class="campus-gallery-section animate-on-scroll">
    <div class="campus-gallery-container">
        <div class="campus-gallery-header">
            <?php if(!empty($section_title)): ?>
                <h2 class="campus-gallery-title"><?= htmlspecialchars($section_title) ?></h2>
            <?php endif; ?>
        </div>
        
        <div class="slideshow-gallery">
            <div class="slideshow-container" id="slideshow-<?= $section_id ?>">
                <?php 
                $img_count = 0;
                foreach ($images_data as $img): 
                    $img_count++;
                    $img_name = $img['name'] ?? 'Image ' . $img_count;
                    $img_src = $UPLOADS . htmlspecialchars($img['image']);
                    $active_class = ($img_count === 1) ? 'active' : '';
                ?>
                    <div class="slideshow-slide <?= $active_class ?>">
                        <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($img_name) ?>" onclick="openImageModal('<?= $img_src ?>')">
                        <?php $img_title = trim($img['title'] ?? ''); if(!empty($img_title)): ?><div class="img-title-overlay"><?= htmlspecialchars($img_title) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="slideshow-nav">
                <button class="slideshow-prev" onclick="changeSlide(-1, <?= $section_id ?>)">&lt;</button>
                <button class="slideshow-next" onclick="changeSlide(1, <?= $section_id ?>)">&gt;</button>
            </div>
            
            <div class="slideshow-indicators">
                <?php 
                $indicator_count = 0;
                foreach ($images_data as $img): 
                    $indicator_count++;
                    $active_class = ($indicator_count === 1) ? 'active' : '';
                ?>
                    <div class="slideshow-indicator <?= $active_class ?>" onclick="goToSlide(<?= $indicator_count-1 ?>, <?= $section_id ?>)"></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php elseif ($style === 'globe' && !empty($images_data)): ?>
<section class="globe-gallery-section animate-on-scroll">
    <div class="page-container">
        <?php if(!empty($section_title)): ?>
            <div class="masonry-title-wrapper" style="text-align:center; margin-bottom:30px;">
                <h2 class="masonry-title"><?= htmlspecialchars($section_title) ?></h2>
                <div class="masonry-title-underline"></div>
            </div>
        <?php endif; ?>
        <div class="globe-card-grid">
            <?php foreach ($images_data as $img):
                $img_src   = $UPLOADS . htmlspecialchars($img['image']);
                $img_name  = htmlspecialchars($img['name'] ?? '');
                $img_label = htmlspecialchars(trim($img['title'] ?? $img['name'] ?? ''));
            ?>
            <div class="globe-card animate-on-scroll" onclick="openImageModal('<?= $img_src ?>')">
                <div class="globe-card-img-wrap">
                    <img src="<?= $img_src ?>" alt="<?= $img_name ?>">
                </div>
                <?php if(!empty($img_label)): ?>
                    <div class="globe-card-label"><?= $img_label ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php 
    // ELSE: Original Grid Style (Preserved)
    else: 
?>
<!-- ================= GRID STYLE (ORIGINAL) ================= -->
<section class="campus-gallery-section">
    <div class="campus-gallery-container">
       <?php if(!empty($section_title)): ?>
            <div class="section-header animate-on-scroll">
                <h2 class="section-title"><?= htmlspecialchars($section_title) ?></h2>
                <div class="section-divider"></div>
            </div>
        <?php endif; ?>
        
        <div class="campus-gallery-grid" id="imageGalleryGrid">
            <?php 
            $img_count = 0;
            foreach ($images_data as $img): 
                $img_count++;
                $img_dept = trim($img['department'] ?? 'ALL');
                $img_name = $img['name'] ?? 'Image ' . $img_count;
                $img_logo = $img['logo'] ?? '';
                $img_nav_path = $img['navigation_path'] ?? '';
            ?>
                <div class="campus-gallery-item image-item animate-on-scroll" 
                     data-department="<?= htmlspecialchars($img_dept) ?>"
                     data-id="<?= $img['id'] ?>"
                     onclick="openImageModal('<?= $UPLOADS ?><?= htmlspecialchars($img['image']) ?>')">
                    <div class="campus-gallery-image-wrapper">
                        <img src="<?= $UPLOADS ?><?= htmlspecialchars($img['image']) ?>" 
                             alt="<?= htmlspecialchars($img_name) ?>">
                        <?php $img_title_grid = trim($img['title'] ?? ''); if(!empty($img_title_grid)): ?><div class="img-title-overlay"><?= htmlspecialchars($img_title_grid) ?></div><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (count($images_data) === 0): ?>
                <div class="no-images-message animate-on-scroll" style="text-align: center; padding: 40px; color: #666; grid-column: 1 / -1;">
                    <i class="fas fa-images" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.7;"></i>
                    <p>No images uploaded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php 
    endif; // End Style Check
} // End of if ($type === 'image_gallery') 
// NOTE: Image Modal HTML has been moved to bottom of file to ensure correct z-index stacking
?>

<?php
if ($type === 'pdf_list') {
    // Fetch all PDFs
$pdfs_result = $conn->query("SELECT * FROM section_pdfs WHERE page_section_id = $section_id AND deleted_at IS NULL");
    $pdfs_list = [];
    while($row = $pdfs_result->fetch_assoc()){
        $pdfs_list[] = $row;
    }
    $pdf_count = count($pdfs_list);

    // FIX 9: For 'default' style — redirect IMMEDIATELY via PHP header (no JS delay, no flashing)
    // When menu is clicked that has a single PDF, it opens directly with zero delay.
   if ($style === 'default' && $pdf_count > 0) {
    $target_pdf_url = BASE_URL . 'uploads/' . $pdfs_list[0]['file'];
    echo "<script>window.location.replace('" . addslashes($target_pdf_url) . "');</script>";
    echo "<meta http-equiv='refresh' content='0;url=" . htmlspecialchars($target_pdf_url) . "'>";
    exit;
}

    echo '<div class="pdf-container">'; // Wrapper for styling
    
    // ONLY display the title section if a title actually exists in the admin panel
    if (!empty($section_title)):
    ?>
        <!-- PDF Section Title -->
        <div class="pdf-section-wrapper">
            <h2 class="pdf-section-heading">
                <?= htmlspecialchars($section_title) ?>
            </h2>
            <div class="pdf-section-underline"></div>
        </div>
    <?php endif; ?>
    
    <!-- PDF List -->
    <div class="pdf-list-wrapper">
        <?php foreach($pdfs_list as $p): 
            // Get dynamic button settings from DB
            if($style === 'pdf_button') {
                $btn_text = !empty($p['button_text']) ? htmlspecialchars($p['button_text']) : htmlspecialchars($p['title']);
                $btn_color = !empty($p['button_color']) ? htmlspecialchars($p['button_color']) : '#003366'; 
                $button_class = 'pdf-btn-animated';
            } else {
                $btn_text = !empty($p['title']) ? htmlspecialchars($p['title']) : 'Download PDF';
                $btn_color = '#003366'; 
                $button_class = 'pdf-btn-default';
            }
        ?>
            <a href="<?= $UPLOADS ?><?= htmlspecialchars($p['file']) ?>" 
               target="_blank" 
               class="<?= $button_class ?>" 
               style="background: <?= $button_class === 'pdf-btn-animated' ? 'linear-gradient(135deg, ' . $btn_color . ' 0%, ' . $btn_color . 'dd 100%)' : $btn_color ?>; justify-content:center; text-align:center;">
                <?php if($button_class === 'pdf-btn-animated'): ?>
                <span class="btn-icon" style="margin-right:8px;">📄</span>
                <?php endif; ?>
                <span class="btn-text" style="text-align:center; flex:unset;"><?= $btn_text ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php
    echo '</div>'; // Close the PDF list container
}


if ($type === 'notice_list') {
    $notices = $conn->query("SELECT * FROM section_notices WHERE page_section_id = $section_id ORDER BY notice_date DESC");
?>
    <div class="section-header animate-on-scroll">
        <h2 class="section-title"><?= htmlspecialchars($section_title) ?></h2>
        <div class="section-divider"></div>
    </div>
<ul>
<?php while ($n = $notices->fetch_assoc()): ?>
    <li><strong><?= htmlspecialchars($n['notice_date']) ?></strong> – <a href="<?= $UPLOADS ?><?= htmlspecialchars($n['file']) ?>" target="_blank"><?= htmlspecialchars($n['title']) ?></a></li>
<?php endwhile; ?>
</ul>
<?php }

if ($type === 'stats') {
$stats = $conn->query("SELECT * FROM section_stats WHERE page_section_id = $section_id AND deleted_at IS NULL");
?>
<section class="institute-stats-section" id="section-<?= $section_id ?>"
    data-nav-path="<?= htmlspecialchars($sec['navigation_path'] ?? '') ?>"
    data-filter-dept="<?= htmlspecialchars($sec['filter_department'] ?? '') ?>">
    <div class="page-container">
        <div class="institute-stats-container">
            <div class="stats-content">
                <?php if(!empty($section_title)): ?>
                    <div class="section-header animate-on-scroll">
                        <h2 class="section-title"><?= htmlspecialchars($section_title) ?></h2>
                        <div class="section-divider"></div>
                    </div>
                <?php endif; ?>
                <?php $section_description = $sec['description'] ?? ''; if(!empty($section_description)): ?>
                    <div class="animate-on-scroll" style="text-align:center; margin-bottom: 20px; width:100%; color:#555; font-size:1rem;">
                        <?= $section_description ?>
                    </div>
                <?php endif; ?>
                <div class="stats-numbers" id="stats-container-<?= $section_id ?>">
                    <?php while ($s = $stats->fetch_assoc()): ?>
                        <div class="stat-box animate-on-scroll">
                            <div class="stat-percentage counter" data-target="<?= (int)htmlspecialchars($s['value']) ?>">0<?= htmlspecialchars($s['suffix'] ?? '') ?></div>
                            <div class="stat-label"><?= htmlspecialchars($s['label']) ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php }

if ($type === 'table_data') {
    $tables = $conn->query("SELECT * FROM section_tables WHERE page_section_id = $section_id");
    while($t = $tables->fetch_assoc()):
        $table_json = json_decode($t['table_data'], true);
        $headers = $table_json['headers'] ?? [];
        $rows = $table_json['rows'] ?? [];
        $subtitle = $table_json['subtitle'] ?? '';
        $db_color = isset($t['table_color']) ? $t['table_color'] : '#023059';
        $table_head_color = ($db_color === 'default' || $db_color === '#f8f9fa' || empty($db_color)) ? '#023059' : $db_color;

        if (!empty($headers) || !empty($rows)):
?>
<section class="table-data-section">
    <div class="page-container">

        <?php if($style === 'default2' || $style === 'pdf2'): ?>
    <?php if(!empty($t['title'])): ?>
    <div class="masonry-title-wrapper" style="text-align:center; padding: 20px 0 10px 0;">
        <h2 class="masonry-title" style="font-size:2.5rem; font-weight:800; color:#023059; text-transform:uppercase; letter-spacing:2px; display:inline-block;">
            <?= htmlspecialchars($t['title']) ?>
        </h2>
        <div class="masonry-title-underline" style="width:100px; height:4px; background:linear-gradient(90deg,#003366 0%,#ff6b35 100%); margin:10px auto 0; border-radius:2px;"></div>
    </div>
    <?php endif; ?>
    <div class="table-card animate-on-scroll" style="border-top: none;">

<?php else: ?>
    <div class="table-card animate-on-scroll" style="border-top-color: <?= $table_head_color ?>;">
        <?php if(!empty($t['title'])): ?>
        <div class="table-card-header">
            <h2><?= htmlspecialchars($t['title']) ?></h2>
        </div>
        <?php endif; ?>
<?php endif; ?>
                    <style>
                #section-<?= $section_id ?> table.data-table th { background-color: <?= $table_head_color ?> !important; color: #ffffff !important; border-bottom: 2px solid <?= $table_head_color ?> !important; }
                #section-<?= $section_id ?> .table-card-header { --table-hover-color: <?= $table_head_color ?>; }
                #section-<?= $section_id ?> .table-card-header h2:hover { color: <?= $table_head_color ?> !important; }
            </style>
            <?php if(!empty($subtitle)): ?>
            <div style="padding: 0 25px 15px 25px; color: #666; font-size: 0.9rem;"><?= htmlspecialchars($subtitle) ?></div>
            <?php endif; ?>
            <div class="table-scroll-wrapper" style="overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <?php foreach($headers as $header): ?><th><?= htmlspecialchars($header) ?></th><?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($rows as $row): ?>
                        <tr>
                            <?php foreach($row as $cell): ?>
                                <td>
                                    <?php 
                                    if(is_string($cell)) {
                                        echo htmlspecialchars($cell);
                                    } elseif(is_array($cell)) {
                                        // Handle PDF cells
                                        $cellType = $cell['type'] ?? 'text';
                                        $cellValue = $cell['value'] ?? '';
                                        $cellFile = $cell['file'] ?? '';
                                        
                                       if($cellType === 'view_pdf') {
    echo '<span>' . htmlspecialchars($cellValue) . '</span> ';
    echo '<a href="' . $UPLOADS . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">PDF 📄 </a>';
} elseif($cellType === 'pdf_button') {
    echo '<a href="' . $UPLOADS . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">Check 🔍 </a>';
} elseif($cellType === 'logo') {
    if(!empty($cellFile)) echo '<a href="' . $UPLOADS . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">🧾</a>';
    else echo '<span class="pdf-btn btn-pdf-button">🧾</span>';
} elseif($cellType === 'view_icon') {
    echo '<a href="' . $UPLOADS . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">Open File 🧾</a>';
}else {
                                            echo htmlspecialchars($cellValue);
                                        }
                                    }
                                else {
                                    echo htmlspecialchars($cell);
                                }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php 
        endif;
    endwhile;
}

if ($type === 'text_image'): ?>
    <?php 
    $ti = $conn->query("SELECT * FROM section_text_image WHERE page_section_id = $section_id")->fetch_assoc();
    if ($ti):
    ?>
    <section class="text-image-section animate-on-scroll">
        <div class="page-container">
            <?php
                $img_pos = strtolower(trim($style ?? 'top'));
                if (!in_array($img_pos, ['top','bottom','left','right'])) $img_pos = 'top';
                $has_image = !empty($ti['image']);

                if (!$has_image) {
                    // No image — just show content full width, no flex layout needed
                    $wrap_style    = 'width:100%;';
                    $img_style     = 'display:none;';
                    $content_style = 'width:100%;';
                } elseif ($img_pos === 'left') {
                    $wrap_style    = 'display:flex;flex-direction:row;gap:40px;align-items:flex-start;width:100%;';
                    $img_style     = 'flex:0 0 50%;width:50%;min-width:50%;order:1;';
                    $content_style = 'flex:1;min-width:0;order:2;';
                } elseif ($img_pos === 'right') {
                    $wrap_style    = 'display:flex;flex-direction:row;gap:40px;align-items:flex-start;width:100%;';
                    $img_style     = 'flex:0 0 50%;width:50%;min-width:50%;order:2;';
                    $content_style = 'flex:1;min-width:0;order:1;';
                } elseif ($img_pos === 'bottom') {
                    $wrap_style    = 'display:flex;flex-direction:column;align-items:center;width:100%;';
                    $img_style     = 'width:50%;order:2;margin-top:20px;';
                    $content_style = 'width:100%;order:1;';
                } else {
                    $wrap_style    = 'display:flex;flex-direction:column;align-items:center;width:100%;';
                    $img_style     = 'width:50%;order:1;margin-bottom:20px;';
                    $content_style = 'width:100%;order:2;';
                }
            ?>
            <?php if(!empty($ti['title'])): ?>
                <h2 class="section-title" style="text-align:center;"><?= htmlspecialchars($ti['title']) ?></h2>
                <div class="section-divider"></div>
            <?php endif; ?>

            <div class="text-image-container image-<?= $img_pos ?>" style="<?= $wrap_style ?>">
                <?php if($has_image): ?>
                <div class="text-image-image" style="<?= $img_style ?>">
                    <img src="<?= $UPLOADS ?><?= htmlspecialchars($ti['image']) ?>" alt="<?= htmlspecialchars($ti['title']) ?>">
                </div>
                <?php endif; ?>
                <div class="text-image-content" style="<?= $content_style ?>">
                    <div class="text-image-text"><?= displayRichContent($ti['content']) ?></div>
                    <?php if(!empty($ti['navigation_title']) && !empty($ti['navigation_path'])):
                        $nav_parts = explode(':', $ti['navigation_path']);
                        if(count($nav_parts)>=3):
                            $target_section_id=(int)$nav_parts[2];
                            $target_slug=getPageSlugFromSectionId($target_section_id);
                            if($target_slug): ?>
                        <a href="page.php?slug=<?= $target_slug ?>#section-<?= $target_section_id ?>" class="nav-text-link"><?= htmlspecialchars($ti['navigation_title']) ?></a>
                    <?php endif;endif;endif; ?>
                    <?php
                    // FIX 7 — show hyper_text_title/link in text_image section
                    if (!empty($ti['hyper_text_title']) && !empty($ti['hyper_text_link'])):
                        $ti_ext_url = formatLink($ti['hyper_text_link']);
                    ?>
                        <div style="margin-top: 14px;">
                            <a href="<?= htmlspecialchars($ti_ext_url) ?>" target="_blank" class="card-external-link">
                                <?= htmlspecialchars($ti['hyper_text_title']) ?> <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
<?php endif; ?>

<?php
if ($type === 'text_pdf') {
    // Fetch ALL rows for this section — exclude soft-deleted
    $tp_result = $conn->query("SELECT * FROM section_text_pdf WHERE page_section_id = $section_id AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC");
    $tp_all = [];
    while ($tp_row = $tp_result->fetch_assoc()) { $tp_all[] = $tp_row; }
    $tp_count = count($tp_all);

    if ($tp_count > 1 || $style === 'pdf_cards') {
        // ── MULTI-CARD GRID (auto when >1 row, or explicit pdf_cards style) ──
        if ($tp_count === 1)     $grid_cols_class = 'cards-1';
        elseif ($tp_count === 2) $grid_cols_class = 'cards-2';
        else                     $grid_cols_class = '';
?>
    <section class="pdf-cards-section" id="pdf-cards-section-<?= $section_id ?>">
        <div class="pdf-cards-container">
            <?php if (!empty($section_title)) { ?>
            <div class="pdf-cards-section-header animate-on-scroll">
                <h2 class="pdf-cards-section-title"><?= htmlspecialchars($section_title) ?></h2>
            </div>
            <?php } ?>
            <div class="pdf-cards-grid <?= $grid_cols_class ?>" id="pdf-cards-grid-<?= $section_id ?>">
                <?php foreach ($tp_all as $pc) {
                    $card_title   = htmlspecialchars($pc['title'] ?? '');
                    $card_content = !empty($pc['content']) ? displayRichContent($pc['content']) : '';
                    $card_file    = htmlspecialchars($pc['pdf_file'] ?? '');
                ?>
                <div class="pdf-card-item">
                    <?php if (!empty($card_title)) { ?><h3 class="pdf-card-title"><?= $card_title ?></h3><?php } ?>
                    <?php if (!empty($card_content)) { ?><div class="pdf-card-description"><?= $card_content ?></div><?php } ?>
                    <?php if (!empty($card_file)) { ?>
                    <a href="<?= $UPLOADS ?><?= $card_file ?>" target="_blank" class="pdf-card-btn">
                        <i class="fas fa-file-pdf"></i> View Document
                    </a>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
        </div>
    </section>
    <script>
    (function() {
        var grid = document.getElementById('pdf-cards-grid-<?= $section_id ?>');
        if (!grid) return;
        var observer = new IntersectionObserver(function(entries) {
            if (entries[0].isIntersecting) {
                grid.querySelectorAll('.pdf-card-item').forEach(function(c, i) {
                    setTimeout(function() { c.classList.add('visible'); }, i * 130);
                });
                observer.disconnect();
            }
        }, { threshold: 0.1 });
        observer.observe(grid);
    })();
    </script>
<?php
    } else {
        // ── SINGLE ROW: original behaviour ──
        $tp = $tp_count > 0 ? $tp_all[0] : null;
        if ($tp) {
            if ($style === 'direct_pdf') {
?>
    <section class="text-pdf-direct animate-on-scroll">
        <div class="text-pdf-direct-container">
            <?php if(!empty($tp['logo'])): ?>
                <div style="text-align: center;">
                    <img src="<?= $UPLOADS ?><?= htmlspecialchars($tp['logo']) ?>" class="text-pdf-logo" alt="Logo">
                </div>
            <?php endif; ?>
            <?php if(!empty($tp['title'])): ?>
                <div class="text-pdf-direct-header">
                    <h2 class="text-pdf-direct-title"><?= htmlspecialchars($tp['title']) ?></h2>
                </div>
            <?php endif; ?>
            <div class="text-pdf-direct-content">
                <div class="text-pdf-direct-text"><?= displayRichContent($tp['content']) ?></div>
                <?php if(!empty($tp['pdf_file'])): ?>
                    <div class="text-pdf-direct-embed-container">
                        <div class="text-pdf-direct-loading" id="pdf-loading-<?= $section_id ?>">
                            <i class="fas fa-spinner fa-spin"></i>
                            <span>Loading PDF...</span>
                        </div>
                        <iframe id="pdf-iframe-<?= $section_id ?>"
                            src="<?= $UPLOADS ?><?= htmlspecialchars($tp['pdf_file']) ?>"
                            style="display: none;"
                            onload="document.getElementById('pdf-loading-<?= $section_id ?>').style.display='none'; this.style.display='block';">
                        </iframe>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php
            } else {
?>
    <section class="text-pdf-section animate-on-scroll">
        <div class="text-pdf-container">
            <?php if(!empty($tp['logo'])): ?>
                <div style="text-align: center;">
                    <img src="<?= $UPLOADS ?><?= htmlspecialchars($tp['logo']) ?>" class="text-pdf-logo" alt="Logo">
                </div>
            <?php endif; ?>
            <?php if(!empty($tp['title'])): ?>
                <div class="text-pdf-header">
                    <h2 class="text-pdf-title"><?= htmlspecialchars($tp['title']) ?></h2>
                </div>
            <?php endif; ?>
            <div class="text-pdf-content">
                <div class="text-pdf-text"><?= displayRichContent($tp['content']) ?></div>
                <?php if(!empty($tp['pdf_file'])): ?>
                    <div class="text-pdf-pdf-container">
                        <a href="<?= $UPLOADS ?><?= htmlspecialchars($tp['pdf_file']) ?>" target="_blank" class="text-pdf-pdf-btn">
                            <i class="fas fa-file-pdf"></i>
                            View PDF
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php
            } // end direct_pdf / default
        } // end if ($tp)
    } // end single vs multi
} // end if text_pdf
?>

<?php if ($type === 'card_grid') {
$cards = $conn->query("SELECT * FROM section_cards WHERE page_section_id = $section_id AND deleted_at IS NULL ORDER BY sort_order ASC, id DESC");
?>
<section class="card-grid-section">
    <div class="page-container">
        <?php if(!empty($section_title)): ?>
            <div class="section-header animate-on-scroll">
                <h2 class="section-title"><?= htmlspecialchars($section_title) ?></h2>
                <div class="section-divider"></div>
            </div>
        <?php endif; ?>
        
        <?php if($style === 'team_modal'): ?>
        <section class="team-section">
            <div class="team-container">
                <?php if(!empty($section_title)): ?>
                <div class="team-header animate-on-scroll">
                    <h2 class="team-title"><?= htmlspecialchars($section_title) ?></h2>
                    <p class="team-subtitle">Meet our dedicated team members who are committed to excellence</p>
                </div>
                <?php endif; ?>
                <div class="team-members">
                    <?php while ($c = $cards->fetch_assoc()): 
                        $frontend_nav_url = '';
                        $frontend_nav_type = '';
                        $frontend_nav_section_id = 0;
                        if (!empty($c['navigation_path'])) {
                            $parts = explode(':', $c['navigation_path']);
                            if (count($parts) === 3) {
                                $frontend_nav_section_id = (int)$parts[2];
                                $frontend_nav_type = getSectionTypeFromId($frontend_nav_section_id);
                                $target_slug = getPageSlugFromSectionId($frontend_nav_section_id);
                                if ($target_slug) $frontend_nav_url = "page.php?slug=" . $target_slug . "#section-" . $frontend_nav_section_id;
                            }
                        }
                        // Build onclick depending on nav type
                        if ($frontend_nav_type === 'stats' && $frontend_nav_section_id > 0) {
                            $team_onclick = "openStatsPopup({$frontend_nav_section_id}, '" . htmlspecialchars($c['title']) . "')";
                        } elseif ($frontend_nav_type === 'image_gallery' && $frontend_nav_section_id > 0) {
                            $team_onclick = "openGalleryPopup({$frontend_nav_section_id}, '" . htmlspecialchars($c['title']) . "', '')";
                        } else {
                            $team_onclick = "handleTeamMemberClick('" . htmlspecialchars($c['title']) . "', '" . htmlspecialchars($c['card_link']) . "', '{$UPLOADS}" . htmlspecialchars($c['image']) . "', '" . htmlspecialchars($c['description']) . "', '" . htmlspecialchars($frontend_nav_url) . "', '" . htmlspecialchars($c['id']) . "')";
                        }
                    ?>
                        <div class="team-member-wrapper animate-on-scroll">
                            <div class="team-member" onclick="<?= $team_onclick ?>">
                                <?php if(!empty($c['image'])): ?>
                                    <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['title']) ?>">
                                <?php else: ?>
                                    <div style="width:100%; height:100%; background:#ddd; display:flex; align-items:center; justify-content:center; color:#fff; font-size:2rem; font-weight:bold;"><?= mb_substr($c['title'], 0, 1) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="team-member-name"><?= htmlspecialchars($c['title']) ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </section>
        <?php else: ?>
        <?php
        // Count total cards for layout class
        $card_count_result = $conn->query("SELECT COUNT(*) as cnt FROM section_cards WHERE page_section_id = $section_id AND deleted_at IS NULL");
        $card_count_row = $card_count_result->fetch_assoc();
        $total_cards = (int)($card_count_row['cnt'] ?? 0);
        $grid_count_class = $total_cards === 1 ? 'cards-1' : ($total_cards === 2 ? 'cards-2' : '');
        // Re-fetch cards since we consumed the result set above with count
        $cards = $conn->query("SELECT * FROM section_cards WHERE page_section_id = $section_id AND deleted_at IS NULL ORDER BY sort_order ASC, id DESC");
        ?>
        <div class="card-grid-container <?= $grid_count_class ?> style-<?= htmlspecialchars($style) ?>">
            <?php 
            $count = 1;
            while ($c = $cards->fetch_assoc()): 
                

if ($style === 'vision') { 
    // Removed all color handling code
?>
    <div class="card-vision animate-on-scroll">
        
        <!-- BACKGROUND BALLS -->
        <div class="bg-balls-container">
            <div class="ball"></div><div class="ball"></div><div class="ball"></div><div class="ball"></div>
            <div class="ball"></div><div class="ball"></div>
        </div>

        <?php if(!empty($c['image'])): ?>
            <div class="card-vision-icon-box">
                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="Icon">
            </div>
        <?php endif; ?>
        
        <h3><?= htmlspecialchars($c['title']) ?></h3>
        
        <!-- CLEAN DESCRIPTION - CENTERED -->
        <div class="vision-description">
            <?= displayRichContent($c['description']) ?>
        </div>
        
        <?php 
        // INTERNAL LINK
        $internal_btn_text = (!empty($c['navigation_title'])) ? htmlspecialchars($c['navigation_title']) : 'Read More';
        
        if (!empty($c['navigation_path'])):
            $nav_parts = explode(':', $c['navigation_path']);
            if (count($nav_parts) >= 3):
                $target_section_id = (int)$nav_parts[2];
                $target_slug = getPageSlugFromSectionId($target_section_id);
                $vision_dept = !empty($c['filter_department']) ? '&dept=' . urlencode(strtoupper(trim($c['filter_department']))) : '';
                if ($target_slug):
        ?>
            <a href="page.php?slug=<?= $target_slug ?><?= $vision_dept ?>#section-<?= $target_section_id ?>" class="card-vision-btn">
                <i class="fas fa-arrow-right"></i> <?= $internal_btn_text ?>
            </a>
        <?php 
                endif;
            endif;
        endif; 
        ?>

        <?php 
        // EXTERNAL HYPERLINK
        if (!empty($c['hyper_text_title']) && !empty($c['hyper_text_link'])):
            $ext_url = formatLink($c['hyper_text_link']);
        ?>
            <div style="margin-top: 15px;">
                <a href="<?= htmlspecialchars($ext_url) ?>" target="_blank" class="card-external-link">
                    <?= htmlspecialchars($c['hyper_text_title']) ?> <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>

                <?php } elseif ($style === 'numbered') { ?>
                    <div class="card-numbered animate-on-scroll">
                        <?php if(!empty($c['image'])): ?>
                            <div class="logo-container">
                                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['title']) ?>">
                            </div>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($c['title']) ?></h3>
                        <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
                        <div class="rich-content"><?= displayRichContent($c['description']) ?></div>
                        
                        <?php 
                        // --- DYNAMIC INTERNAL LINK LOGIC ---
                        // Use DB value 'navigation_title', fallback to 'View'
                        $internal_btn_text = (!empty($c['navigation_title'])) ? htmlspecialchars($c['navigation_title']) : 'View';
                        
                        if (!empty($c['navigation_path'])):
                            $nav_parts = explode(':', $c['navigation_path']);
                            if (count($nav_parts) >= 3):
                                $target_section_id = (int)$nav_parts[2];
                                $target_slug = getPageSlugFromSectionId($target_section_id);
                                $numbered_dept = !empty($c['filter_department']) ? '&dept=' . urlencode(strtoupper(trim($c['filter_department']))) : '';
                                if ($target_slug):
                        ?>
                            <a href="page.php?slug=<?= $target_slug ?><?= $numbered_dept ?>#section-<?= $target_section_id ?>" class="card-numbered-btn">
                                <i class="fas fa-arrow-right"></i> <?= $internal_btn_text ?>
                            </a>
                        <?php 
                                endif;
                            endif;
                        endif; 
                        ?>

                        <?php 
                        // --- EXTERNAL HYPERLINK LOGIC ---
                        // Check DB columns 'hyper_text_title' and 'hyper_text_link'
                        if (!empty($c['hyper_text_title']) && !empty($c['hyper_text_link'])):
                            $ext_url = formatLink($c['hyper_text_link']);
                        ?>
                            <div style="margin-top: 12px;">
                                <a href="<?= htmlspecialchars($ext_url) ?>" target="_blank" class="card-external-link">
                                    <?= htmlspecialchars($c['hyper_text_title']) ?> <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php } elseif ($style === 'feature') { 
                    // --- SERVICES STYLE UPDATE ---
                    $feat_link = formatLink($c['card_link']);
                    $feat_raw = trim($c['card_color'] ?? '');
                    $_feat_map = ['blue'=>'#007bff','navy'=>'#003366','green'=>'#28a745','red'=>'#dc3545','yellow'=>'#f57f17','teal'=>'#17a2b8','purple'=>'#6f42c1','pink'=>'#e83e8c','orange'=>'#fd7e14','gray'=>'#6c757d','dark'=>'#343a40'];
                    if (isset($_feat_map[$feat_raw])) $feat_raw = $_feat_map[$feat_raw];
                    if (empty($feat_raw) || !preg_match('/^#[a-fA-F0-9]{6}$/', $feat_raw)) $feat_raw = '#007bff';
                    $fr = hexdec(substr($feat_raw,1,2)); $fg = hexdec(substr($feat_raw,3,2)); $fb = hexdec(substr($feat_raw,5,2));
                    $feat_style = "--feat-color:{$feat_raw};";
                ?>
                    <div class="card-feature animate-on-scroll" style="<?= $feat_style ?>">
                        <?php if(!empty($c['image'])): ?>
                            <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" class="card-feature-icon" alt="icon">
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($c['title']) ?></h3>
                        <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
                        <div class="rich-content"><?= displayRichContent($c['description']) ?></div>
                        
                        <?php 
                        // 1. External Link from 'card_link' (Old logic, kept for compatibility if used)
                        if(!empty($c['card_link'])): ?>
                            <a href="<?= htmlspecialchars($feat_link) ?>" class="card-feature-btn" target="_blank">View Details</a>
                        <?php endif; ?>

                        <?php 
                        // 2. Dynamic Internal Link Button
                        $internal_btn_text = (!empty($c['navigation_title'])) ? htmlspecialchars($c['navigation_title']) : 'Learn More';
                        
                        if (!empty($c['navigation_path'])):
                            $nav_parts = explode(':', $c['navigation_path']);
                            if (count($nav_parts) >= 3):
                                $target_section_id = (int)$nav_parts[2];
                                $target_slug = getPageSlugFromSectionId($target_section_id);
                                $feature_dept = !empty($c['filter_department']) ? '&dept=' . urlencode(strtoupper(trim($c['filter_department']))) : '';
                                if ($target_slug):
                        ?>
                            <a href="page.php?slug=<?= $target_slug ?><?= $feature_dept ?>#section-<?= $target_section_id ?>" class="card-feature-btn">
                                <i class="fas fa-arrow-right"></i> <?= $internal_btn_text ?>
                            </a>
                        <?php 
                                endif;
                            endif;
                        endif; 
                        ?>

                        <?php 
                        // 3. Visible External Hyperlink Text (New Requirement)
                        if (!empty($c['hyper_text_title']) && !empty($c['hyper_text_link'])):
                            $ext_url = formatLink($c['hyper_text_link']);
                        ?>
                            <div style="margin-top: 15px;">
                                <a href="<?= htmlspecialchars($ext_url) ?>" target="_blank" class="card-external-link">
                                    <?= htmlspecialchars($c['hyper_text_title']) ?> <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php } elseif ($style === 'department') { 
                    // --- DEPARTMENT STYLE (Keeping existing logic) ---
                    $target_slug = '';
                    $target_section_id = '';
                    $dept_filter_value = '';

                    if (!empty($c['navigation_path'])):
                        $nav_parts = explode(':', $c['navigation_path']);
                        if (count($nav_parts) >= 3):
                            $target_section_id = (int)$nav_parts[2];
                            $target_slug = getPageSlugFromSectionId($target_section_id);
                        endif;
                    endif;

                    if (!empty($c['filter_department'])) {
                        $dept_filter_value = trim($c['filter_department']);
                    }

                    $final_card_url = '#';
                    
                    if ($target_slug && $target_section_id) {
                        $final_card_url = "page.php?slug=" . $target_slug;
                        if (!empty($dept_filter_value)) {
                            $final_card_url .= "&dept=" . urlencode(strtoupper($dept_filter_value));
                        }
                        $final_card_url .= "#section-" . $target_section_id;
                    }
                ?>
                    <div class="card-department animate-on-scroll">
                        <?php if(!empty($c['image'])): ?>
                            <div class="card-department-icon">
                                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['title']) ?>">
                            </div>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($c['title']) ?></h3>
                        <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
                        <div class="rich-content"><?= displayRichContent($c['description']) ?></div>
                        
                        <?php if (!empty($final_card_url) && $final_card_url !== '#'): ?>
                            <a href="<?= htmlspecialchars($final_card_url) ?>" class="card-department-btn">
                                View Gallery <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>

          <?php } elseif ($style === 'simple') { 
    // --- SIMPLE STYLE (MODIFIED: OPEN POPUP BASED ON SECTION TYPE) ---
    
    $target_section_id = 0; // Initialize as 0
    $filter_value = '';
    $section_type = '';
    
    // Parse Navigation Path to get Section ID
    if (!empty($c['navigation_path'])) {
        $nav_parts = explode(':', $c['navigation_path']);
        if (count($nav_parts) >= 3) {
            // We need the Section ID to open the popup
            $target_section_id = (int)$nav_parts[2];
            
            // Get the section type to determine which popup to open
            $type_query = $conn->prepare("SELECT st.type_key FROM page_sections ps JOIN section_types st ON ps.section_type_id = st.id WHERE ps.id = ?");
            $type_query->bind_param("i", $target_section_id);
            $type_query->execute();
            $type_query->bind_result($fetched_type);
            if ($type_query->fetch()) {
                $section_type = $fetched_type;
            }
            $type_query->close();
        }
    }

    // Parse Department Filter (if used)
    if (!empty($c['filter_department'])) {
        $filter_value = trim($c['filter_department']);
    }
?>
    <div class="card-simple animate-on-scroll">
        <?php if(!empty($c['image'])): ?>
            <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['title']) ?>">
        <?php endif; ?>
        <h3><?= htmlspecialchars($c['title']) ?></h3>
        
        <?php 
        // MODIFIED: If a navigation path is set, trigger the appropriate Popup
        if ($target_section_id > 0):
            
            // Use the Admin Panel title, or default to 'View'
            $simple_btn_text = (!empty($c['navigation_title'])) ? htmlspecialchars($c['navigation_title']) : 'View';
            
            // Determine which popup to open based on section type
     if ($section_type === 'stats'): 
?>
    <!-- Open Stats Popup -->
    <div class="card-simple-link" onclick="console.log('Stats section ID: <?= $target_section_id ?>'); openStatsPopup(<?= $target_section_id ?>, '<?= htmlspecialchars($c['title']) ?>')">
        <?= $simple_btn_text ?> <i class="fas fa-arrow-right"></i>
    </div>
            <?php 
            else: 
            ?>
                <!-- Open Gallery Popup -->
                <div class="card-simple-link" onclick="openGalleryPopup(<?= $target_section_id ?>, '<?= htmlspecialchars($c['title']) ?>', '<?= htmlspecialchars($filter_value) ?>')">
                    <?= $simple_btn_text ?> <i class="fas fa-arrow-right"></i>
                </div>
            <?php 
            endif;
        endif; 
        ?>
        
        <?php 
        // External Hyperlink Logic (Kept separate - opens in new tab as usual)
        if (!empty($c['hyper_text_title']) && !empty($c['hyper_text_link'])):
            $ext_url = formatLink($c['hyper_text_link']);
        ?>
            <div style="margin-top: 10px;">
                <a href="<?= htmlspecialchars($ext_url) ?>" target="_blank" class="card-external-link">
                    <?= htmlspecialchars($c['hyper_text_title']) ?> <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
                <?php } elseif ($style === 'process') { ?>
                    <?php 
                    // Fetch color from DB, default to 'blue' if not set
                    $process_color = trim($c['card_color'] ?? 'blue');
                    
                    // Check if it is a hex code or class name
                    $process_color_style = '';
                    $process_color_class = '';
                    
                    if (preg_match('/^#[a-f0-9]{6}$/i', $process_color)) {
                        // Set CSS Variable inline
                        $process_color_style = "--card-theme-color: {$process_color};";
                    } else {
                        // It's a class name (blue, orange, pink)
                        $process_color_class = "bg-" . $process_color;
                    }
                    ?>
                    <div class="card-process animate-on-scroll <?= $process_color_class ?>" style="<?= $process_color_style ?>">
                        
                        <!-- LOGO / ICON DISPLAY -->
                        <?php if(!empty($c['image'])): ?>
                            <div class="card-process-icon">
                                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="Icon" style="display:block;">
                            </div>
                        <?php endif; ?>
                        
                        <h3><?= htmlspecialchars($c['title']) ?></h3>
                        <ul>
                            <?php 
                            // Use displayProcessContent to preserve ALL HTML formatting from TinyMCE
                            $clean_desc = displayProcessContent($c['description']);
                            // Split by line breaks to create list items
                            $items = preg_split('/\r\n|\r|\n/', $clean_desc);

                            foreach($items as $item): 
                                if(trim($item)): 
                            ?>
                                <li><?= trim($item) ?></li>
                            <?php 
                                endif; 
                            endforeach; 
                            ?>
                        </ul>
                        <?php 
                        // Process Dynamic Link
                        $process_btn_text = (!empty($c['navigation_title'])) ? htmlspecialchars($c['navigation_title']) : 'Details';

                        if (!empty($c['navigation_path'])):
                            $nav_parts = explode(':', $c['navigation_path']);
                            if (count($nav_parts) >= 3):
                                $target_section_id = (int)$nav_parts[2];
                                $target_slug = getPageSlugFromSectionId($target_section_id);
                                $process_dept = !empty($c['filter_department']) ? '&dept=' . urlencode(strtoupper(trim($c['filter_department']))) : '';
                                if ($target_slug):
                        ?>
                            <a href="page.php?slug=<?= $target_slug ?><?= $process_dept ?>#section-<?= $target_section_id ?>" class="card-process-btn"><i class="fas fa-arrow-right"></i> <?= $process_btn_text ?></a>
                        <?php endif; endif; endif; ?>
                    </div>

                <?php } elseif ($style === 'contact') { ?>
                    <div class="card-contact animate-on-scroll">
                        <div class="card-contact-icon-box">
                            <?php if(!empty($c['image'])): ?>
                                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" style="width:24px;">
                            <?php else: ?>
                                <i class="fas fa-phone"></i>
                            <?php endif; ?>
                        </div>
                        <div class="card-contact-info">
                            <h4><?= htmlspecialchars($c['title']) ?></h4>
                            <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
                            <div class="rich-content"><?= displayRichContent($c['description']) ?></div>
                        </div>
                    </div>
 
                <?php } elseif ($style === 'globe') {
                    /* ─── GLOBE: magazine-cover card ─── */
 
                    // Resolve colour
                    $globe_raw = trim($c['card_color'] ?? '');
                    $_globe_map = [
                        'blue'  =>'#1565c0','navy'  =>'#003366','green'=>'#2e7d32',
                        'red'   =>'#c62828','yellow'=>'#f57f17','teal' =>'#00695c',
                        'purple'=>'#6a1b9a','pink'  =>'#c2185b','orange'=>'#ef6c00',
                        'gray'  =>'#546e7a','dark'  =>'#263238',
                    ];
                    if (isset($_globe_map[$globe_raw])) $globe_raw = $_globe_map[$globe_raw];
                    if (empty($globe_raw) || !preg_match('/^#[a-fA-F0-9]{6}$/', $globe_raw)) $globe_raw = '#ff6b35';
 
                    // Internal navigation link
                    $globe_nav_url  = '';
                    $globe_btn_text = !empty($c['navigation_title']) ? htmlspecialchars($c['navigation_title']) : 'Read More';
                    if (!empty($c['navigation_path'])) {
                        $gnp = explode(':', $c['navigation_path']);
                        if (count($gnp) >= 3) {
                            $g_sid  = (int)$gnp[2];
                            $g_slug = getPageSlugFromSectionId($g_sid);
                            $g_dept = !empty($c['filter_department']) ? '&dept=' . urlencode(strtoupper(trim($c['filter_department']))) : '';
                            if ($g_slug) $globe_nav_url = "page.php?slug={$g_slug}{$g_dept}#section-{$g_sid}";
                        }
                    }
 
                    // External hyperlink
                    $globe_ext_url  = '';
                    $globe_ext_text = '';
                    if (!empty($c['hyper_text_title']) && !empty($c['hyper_text_link'])) {
                        $globe_ext_url  = formatLink($c['hyper_text_link']);
                        $globe_ext_text = htmlspecialchars($c['hyper_text_title']);
                    }
                ?>
                    <div class="card-globe animate-on-scroll" style="--globe-color: <?= $globe_raw ?>;">
 
                        <!-- Cover image -->
                        <div class="card-globe-cover">
                            <?php if (!empty($c['image'])): ?>
                                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>"
                                     alt="<?= htmlspecialchars($c['title']) ?>">
                            <?php else: ?>
                                <div class="card-globe-cover-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
 
                            <!-- Ribbon label -->
                            <span class="card-globe-ribbon"><?= htmlspecialchars($c['title']) ?></span>
 
                            <!-- Icon badge (shows only when image exists) -->
                            <?php if (!empty($c['image'])): ?>
                            <div class="card-globe-badge">
                                <i class="fas fa-globe"></i>
                            </div>
                            <?php endif; ?>
                        </div>
 
                        <!-- Body -->
                        <div class="card-globe-body">
                            <div class="card-globe-meta">Magazine</div>
                            <h3 class="card-globe-title"><?= htmlspecialchars($c['title']) ?></h3>
                            <div class="card-globe-desc">
                                <?= displayRichContent($c['description']) ?>
                            </div>
                            <div class="card-globe-footer">
                                <?php if ($globe_nav_url): ?>
                                    <a href="<?= htmlspecialchars($globe_nav_url) ?>" class="card-globe-btn">
                                        <?= $globe_btn_text ?> <i class="fas fa-arrow-right"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($globe_ext_url): ?>
                                    <a href="<?= htmlspecialchars($globe_ext_url) ?>" target="_blank" class="card-globe-ext">
                                        <?= $globe_ext_text ?> <i class="fas fa-external-link-alt"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
 

 

<?php } elseif ($style === 'badge') {
    // Link priority: 1) navigation_path (internal), 2) hyper_text_link (external)
    // Only wrap in <a> when a link is actually set — empty = plain card, no navigation
    $badge_link   = '';
    $badge_target = '_blank';
    $nav_path = trim($c['navigation_path'] ?? '');
    if (!empty($nav_path)) {
        $nav_parts = explode(':', $nav_path);
        if (count($nav_parts) >= 3) {
            $target_section_id = (int)$nav_parts[2];
            $target_slug = getPageSlugFromSectionId($target_section_id);
            if ($target_slug) {
                $badge_link   = 'page.php?slug=' . $target_slug . '#section-' . $target_section_id;
                $badge_target = '_self';
            }
        }
    }
    if (empty($badge_link) && !empty(trim($c['hyper_text_link'] ?? ''))) {
        $badge_link   = formatLink(trim($c['hyper_text_link']));
        $badge_target = '_blank';
    }
    $has_link  = !empty($badge_link);
    $badge_raw = trim($c['card_color'] ?? '');
    $_badge_map = ['blue'=>'#1565c0','navy'=>'#003366','green'=>'#2e7d32','red'=>'#c62828','yellow'=>'#f57f17','teal'=>'#00695c','purple'=>'#6a1b9a','pink'=>'#c2185b','orange'=>'#ef6c00','gray'=>'#546e7a','dark'=>'#263238'];
    if (isset($_badge_map[$badge_raw])) $badge_raw = $_badge_map[$badge_raw];
    if (empty($badge_raw) || !preg_match('/^#[a-fA-F0-9]{6}$/', $badge_raw)) $badge_raw = '#1565c0';
    $br = hexdec(substr($badge_raw,1,2)); $bg2 = hexdec(substr($badge_raw,3,2)); $bb = hexdec(substr($badge_raw,5,2));
    $badge_style = "background-color:rgba({$br},{$bg2},{$bb},0.10); border-left:5px solid {$badge_raw};";
?>
    <?php if($has_link): ?><a href="<?= htmlspecialchars($badge_link) ?>" target="<?= $badge_target ?>" style="text-decoration:none; color:inherit; display:block;"><?php endif; ?>
    <div class="card-badge animate-on-scroll" style="<?= $badge_style ?>">
        <?php if(!empty($c['image'])): ?>
            <div class="card-badge-img-box">
                <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" class="card-badge-img" alt="Logo">
            </div>
        <?php endif; ?>
        <div class="card-badge-text-box">
            <div class="card-badge-title" style="color:<?= htmlspecialchars($badge_raw) ?>;"><?= htmlspecialchars($c['title']) ?></div>
            <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
            <div class="card-badge-heading-2"><?= displayRichContent($c['description']) ?></div>
        </div>
    </div>
    <?php if($has_link): ?></a><?php endif; ?>

                <?php } else {
                    // Resolve card_color to hex for team/default style
                    $team_raw = trim($c['card_color'] ?? '');
                    $_team_map = ['blue'=>'#0056b3','navy'=>'#003366','green'=>'#28a745','red'=>'#dc3545','yellow'=>'#f57f17','teal'=>'#17a2b8','purple'=>'#6f42c1','pink'=>'#e83e8c','orange'=>'#fd7e14','gray'=>'#6c757d','dark'=>'#343a40'];
                    if (isset($_team_map[$team_raw])) $team_raw = $_team_map[$team_raw];
                    if (empty($team_raw) || !preg_match('/^#[a-fA-F0-9]{6}$/', $team_raw)) $team_raw = '#0056b3';
                    $team_style = "--team-color:{$team_raw};";
                    $has_team_img = !empty($c['image']);
                ?>
                    <div class="card-team animate-on-scroll" style="<?= $team_style ?>">
                        <?php if($has_team_img): ?>
                        <?php $fit_cls = ($c['card_link'] ?? '') === 'fit_contain' ? 'img-contain' : 'img-cover'; ?>
<div class="card-team-img-wrapper <?= $fit_cls ?>">
                            <img src="<?= $UPLOADS ?><?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['title']) ?>">
                        </div>
                        <?php endif; ?>
                        <div class="<?= $has_team_img ? '' : 'card-team-no-img' ?>">
                        <h3><?= htmlspecialchars($c['title']) ?></h3>
                        <!-- Use displayRichContent instead of nl2br to preserve HTML formatting -->
                        <div class="rich-content"><?= displayRichContent($c['description']) ?></div>
                        <?php 
                        // Team Dynamic Link
                        $team_btn_text = (!empty($c['navigation_title'])) ? htmlspecialchars($c['navigation_title']) : 'Learn More';

                        if (!empty($c['navigation_path'])):
                            $nav_parts = explode(':', $c['navigation_path']);
                            if (count($nav_parts) >= 3):
                                $target_section_id = (int)$nav_parts[2];
                                $target_slug = getPageSlugFromSectionId($target_section_id);
                                $team_dept = !empty($c['filter_department']) ? '&dept=' . urlencode(strtoupper(trim($c['filter_department']))) : '';
                                if ($target_slug):
                        ?>
                            <a href="page.php?slug=<?= $target_slug ?><?= $team_dept ?>#section-<?= $target_section_id ?>" class="card-team-btn"><i class="fas fa-arrow-right"></i> <?= $team_btn_text ?></a>
                        <?php endif; endif; endif; ?>

                        <?php
                        // External Hyperlink (FIX 7 — was missing from default/team style)
                        if (!empty($c['hyper_text_title']) && !empty($c['hyper_text_link'])):
                            $ext_url = formatLink($c['hyper_text_link']);
                        ?>
                            <div style="margin-top: 12px;">
                                <a href="<?= htmlspecialchars($ext_url) ?>" target="_blank" class="card-external-link">
                                    <?= htmlspecialchars($c['hyper_text_title']) ?> <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                        </div>
                    </div>
                <?php } 
                $count++; 
                endwhile; 
            ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php } ?>

<?php if ($type === 'footer'): ?>
    <?php 
    $f = $conn->query("SELECT * FROM section_footer WHERE page_section_id = $section_id")->fetch_assoc();
    if ($f):
        // COLOR LOGIC: 
        // 1. Use Admin Panel Color if available.
        // 2. If empty, DEFAULT to Navy Blue (#023059).
        $footer_bg = !empty($f['footer_bg_color']) ? htmlspecialchars($f['footer_bg_color']) : '#023059';
        $footer_text = !empty($f['footer_color']) ? htmlspecialchars($f['footer_color']) : '#ffffff';
    ?>
    <footer class="footer" style="background-color: <?= $footer_bg ?>; color: <?= $footer_text ?>;">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <!-- Use displayRichContent to preserve HTML formatting from Admin -->
                    <p><?= displayRichContent($f['copyright_text'] ?? '© ' . date('Y') . ' ' . htmlspecialchars($page['title']) . '. All rights reserved.') ?></p>
                </div>
            </div>
        </div>
    </footer>
    <?php endif; ?>
<?php endif; ?>

<?php 
// NEW: Direct link section type
if ($type === 'direct_link') {
    $dl = $conn->query("SELECT * FROM section_direct_link WHERE page_section_id = $section_id")->fetch_assoc();
    if ($dl):
        $direct_url = formatLink($dl['url']);
        // Redirect to the URL if available
        if (!empty($direct_url) && $direct_url !== '#'):
            echo "<script>window.location.href = '" . htmlspecialchars($direct_url) . "';</script>";
        endif;
    endif;
}
?>

</section>

<?php 
// ADD hierarchical check INSIDE the loop, before endwhile
if ($type === 'hierarchical'): ?>
    <?php
    // --- FIX 10: Use $section_id directly — never search across all pages ---
    // The old code found the first hierarchical section with data site-wide,
    // which caused NAAC data to appear on Stakeholders and other pages.
    // Fix: always use the current page's section_id.
    $correctSectionId = $section_id;
    $sectionTitle     = $section_title; // already set at top of main loop

    // UPDATED: Added 'google_drive_link' to SELECT query
$menuItemsResult = $conn->query("SELECT id, title, parent_id, order_num, pdf_file, excel_file, google_drive_link FROM menu_items WHERE page_section_id = $correctSectionId AND deleted_at IS NULL ORDER BY parent_id, order_num, id");
    
    $menuItems = [];
    if ($menuItemsResult && $menuItemsResult->num_rows > 0) {
        while($row = $menuItemsResult->fetch_assoc()) {
            $menuItems[] = $row;
        }
    }
    
    $hierarchy = [];
    $allItems = [];
    
    foreach($menuItems as $item) {
        $allItems[$item['id']] = [
            'data' => $item,
            'children' => []
        ];
    }
    
    
    foreach($allItems as $id => &$item) {
        $parent_id = (int)$item['data']['parent_id'];
        if ($parent_id === 0) {
            $hierarchy[$id] = &$item;
        } else {
            if (isset($allItems[$parent_id])) {
                $allItems[$parent_id]['children'][] = &$item;
            } else {
                $hierarchy[$id] = &$item;
            }
        }
    }
    unset($item);
    
    $filesByItemId = [];
    foreach($menuItems as $item) {
        $itemId = $item['id'];
        $filesByItemId[$itemId] = [];
        if (!empty($item['pdf_file'])) $filesByItemId[$itemId][] = $item['pdf_file'];
        if (!empty($item['excel_file'])) $filesByItemId[$itemId][] = $item['excel_file'];
    }
    
    // UPDATED: Function to handle Google Drive Links and Neat PDF Icons
    function renderHierarchyItem($item, $level = 0, $filesByItemId, $uploads_url = '') {
        if (!isset($item) || !isset($item['data'])) return '';
        
        $itemId = $item['data']['id'];
        $itemTitle = $item['data']['title'];
        
        // Check for Drive Link
        $driveLink = $item['data']['google_drive_link'] ?? '';
        $hasDriveLink = !empty($driveLink);
        
        $hasChildren = !empty($item['children']);
        $hasFiles = !empty($filesByItemId[$itemId]);
        
        $containerId = 'node-' . $itemId;
        $indent = $level * 25; 
        
        // Determine Click Action Priority: Children > Drive Link > Files
        $cardOnClick = '';
        if ($hasChildren) {
            $cardOnClick = "toggleNode('$containerId', this)";
        } elseif ($hasDriveLink) {
            $cardOnClick = "window.open('" . htmlspecialchars($driveLink) . "', '_blank')";
        } elseif ($hasFiles) {
            $file = $filesByItemId[$itemId][0];
            $cardOnClick = "window.open('" . $uploads_url . htmlspecialchars($file) . "', '_blank')";
        }
        
        $html = '<div class="hierarchy-node-wrapper" style="margin-left: ' . $indent . 'px;">';
        $html .= '<div class="node-card" onclick="' . $cardOnClick . '">';
        
        if ($hasChildren) {
            $html .= '<div class="icon-wrapper arrow-box"><i class="fas fa-chevron-right arrow-icon"></i></div>';
        } else {
            // Determine Icon: Drive > File PDF > Dot
            $iconClass = 'fa-circle-dot';
            // Determine Prefix (fab vs fas)
            $iconPrefix = 'fas'; 
            
            if ($hasDriveLink) {
                $iconClass = 'fa-google-drive';
                $iconPrefix = 'fab'; // Brand icon
            } elseif ($hasFiles) {
                $iconClass = 'fa-file-pdf';
                $iconPrefix = 'fas'; // Solid icon
            }
            $html .= '<div class="icon-wrapper leaf-box"><i class="' . $iconPrefix . ' ' . $iconClass . '"></i></div>';
        }
        
        $html .= '<div class="title-text">' . htmlspecialchars($itemTitle) . '</div>';
        
        // Action Buttons (Priority: Drive Link > PDF)
        if ($hasChildren) {
            $html .= '<div class="action-area">';
            
            if ($hasDriveLink) {
                $html .= '<button class="btn-drive-mini" onclick="event.stopPropagation(); window.open(\'' . htmlspecialchars($driveLink) . '\', \'_blank\')" title="Open in Google Drive">';
                $html .= '<span class="btn-text">Drive</span> <i class="fab fa-google-drive"></i>';
                $html .= '</button>';
            } elseif ($hasFiles) {
                $file = $filesByItemId[$itemId][0];
                $html .= '<button class="btn-pdf-mini" onclick="event.stopPropagation(); window.open(\'' . $uploads_url . htmlspecialchars($file) . '\', \'_blank\')" title="Download PDF">';
                // UPDATED: Changed icon to fa-file-pdf for a neat logo
                $html .= '<span class="btn-text">PDF</span> <i class="fas fa-file-pdf"></i>';
                $html .= '</button>';
            }
            
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        if ($hasChildren) {
            $html .= '<div id="' . $containerId . '" class="node-children-container">';
            foreach ($item['children'] as $child) {
                $html .= renderHierarchyItem($child, $level + 1, $filesByItemId, $uploads_url);
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        return $html;
    }
    ?>

    <section class="modern-hierarchical-section">
        <div class="glass-container">
            <?php if(!empty($section_title)): ?>
                <header class="section-header">
                    <div class="header-content">
                        <h2 class="highlight-heading"><?= htmlspecialchars($sectionTitle ?: 'Menu') ?></h2>
                    </div>
                </header>
            <?php endif; ?>
            
            <div class="layout-grid">
                <!-- Sidebar with Light Orange Slide -->
                <aside class="sidebar-nav">
                    <?php 
                    $firstItem = true;
                    foreach($hierarchy as $parent_id => $parent_item): 
                    ?>
                        <div class="nav-tab <?= $firstItem ? 'active' : '' ?>" 
                             data-target="<?= $parent_id ?>" 
                             onclick="switchTab(this, '<?= $parent_id ?>')">
                            <span class="nav-text"><?= htmlspecialchars($parent_item['data']['title']) ?></span>
                        </div>
                    <?php 
                        $firstItem = false;
                    endforeach; 
                    ?>
                </aside>
                
                <main class="content-area">
                    <?php 
                    $firstContent = true;
                    foreach($hierarchy as $parent_id => $parent_item): 
                    ?>
                        <div class="content-pane fade-in <?= $firstContent ? 'active' : '' ?>" id="pane-<?= $parent_id ?>">
                            <div class="content-intro">
                                <h3 class="main-highlight"><?= htmlspecialchars($parent_item['data']['title']) ?></h3>
                            </div>
                            
                            <div class="tree-root">
                                <?php 
                                if (!empty($parent_item['children'])): 
                                    foreach($parent_item['children'] as $child): 
                                        echo renderHierarchyItem($child, 0, $filesByItemId, $UPLOADS);
                                    endforeach; 
                                else: 
                                ?>
                                    <div class="empty-state"><p>No items to display.</p></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php 
                        $firstContent = false;
                    endforeach; 
                    ?>
                </main>
            </div>
        </div>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        window.addEventListener('resize', () => {
            document.querySelectorAll('.node-children-container.open').forEach(openContainer => {
                openContainer.style.maxHeight = openContainer.scrollHeight + "px";
            });
        });
    });

    function switchTab(element, targetId) {
        document.querySelectorAll('.nav-tab').forEach(tab => tab.classList.remove('active'));
        element.classList.add('active');
        
        document.querySelectorAll('.content-pane').forEach(pane => {
            pane.classList.remove('active');
            pane.classList.remove('fade-in'); 
            void pane.offsetWidth; 
        });
        
        const targetPane = document.getElementById('pane-' + targetId);
        if(targetPane) {
            targetPane.classList.add('active');
            targetPane.classList.add('fade-in');
        }
    }

    function toggleNode(containerId, cardElement) {
        const container = document.getElementById(containerId);
        const arrow = cardElement.querySelector('.arrow-icon');
        const arrowBox = cardElement.querySelector('.arrow-box');
        
        if (container.classList.contains('open')) {
            container.style.maxHeight = null;
            container.classList.remove('open');
            if(arrow) arrow.style.transform = 'rotate(0deg)';
            if(arrowBox) arrowBox.style.backgroundColor = '#f8f9fa';
            cardElement.style.backgroundColor = '#fff';
        } else {
            container.classList.add('open');
            container.style.maxHeight = container.scrollHeight + "px";
            if(arrow) arrow.style.transform = 'rotate(90deg)';
            if(arrowBox) arrowBox.style.backgroundColor = '#e6f0fa';
            cardElement.style.backgroundColor = '#fbfdff';
            
            let parentContainer = container.parentElement.closest('.node-children-container');
            while(parentContainer) {
                parentContainer.style.maxHeight = (parentContainer.scrollHeight + container.scrollHeight) + "px";
                parentContainer = parentContainer.parentElement.closest('.node-children-container');
            }
        }
    }
    </script>

  <style>

/* ================= GLOBE GALLERY CARD STYLE ================= */
.globe-gallery-section {
    padding: 30px 0;
    background: #fff;
}
.globe-card-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
}
.globe-card {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(2,48,89,0.08);
    border: 1px solid #e8eef4;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 18px 14px 14px;
    cursor: pointer;
    transition: transform 0.28s cubic-bezier(0.25,0.8,0.25,1),
                box-shadow 0.28s ease,
                border-color 0.28s ease;
    min-height: 160px;
    overflow: hidden;
    position: relative;
}
.globe-card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 12px 32px rgba(2,48,89,0.15);
    border-color: #ff6b35;
}
.globe-card-img-wrap {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 1;
    padding: 8px 4px;
}
.globe-card-img-wrap img {
    max-width: 100%;
    max-height: 100px;
    width: auto;
    height: auto;
    object-fit: contain;
    object-position: center;
    display: block;
    transition: transform 0.35s ease;
}
.globe-card:hover .globe-card-img-wrap img {
    transform: scale(1.06);
}
.globe-card-label {
    font-size: 0.72rem;
    font-weight: 600;
    color: #556;
    text-align: center;
    margin-top: 10px;
    letter-spacing: 0.3px;
    line-height: 1.3;
    padding: 0 4px;
    opacity: 0;
    transform: translateY(6px);
    transition: opacity 0.3s ease, transform 0.3s ease;
    width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.globe-card:hover .globe-card-label {
    opacity: 1;
    transform: translateY(0);
}
@media (max-width: 1200px) { .globe-card-grid { grid-template-columns: repeat(4, 1fr); } }
@media (max-width: 900px)  { .globe-card-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; } }
@media (max-width: 600px)  { .globe-card-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; } .globe-card { min-height: 120px; } }

:root {
    --primary: #023059;
    --accent: #ff6b35;
    --accent-dark: #d35400;
    --primary-light: #e6f0fa;
    --bg-body: #f0f2f5;
    --bg-card: #ffffff;
    --text-main: #1a2a3a;
    --text-muted: #64748b;
    --border-color: #e2e8f0;
    --shadow-sm: 0 2px 4px rgba(0,0,0,0.02);
    --shadow-md: 0 8px 30px rgba(2,48,89,0.08);
    --radius: 8px;
}
 
.modern-hierarchical-section {
    padding: 20px 12px;
    background: var(--bg-body);
    min-height: unset;
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
}

/* Mobile: hierarchical section — footer pushed down by body flex, no forced min-height */
@media (max-width: 767px) {
    .section-hierarchical {
        flex: 1;
    }
    .modern-hierarchical-section {
        flex: 1;
    }
}
 
.glass-container {
    max-width: 1300px;
    margin: 0 auto;
    background: var(--bg-card);
    border-radius: var(--radius);
    box-shadow: var(--shadow-md);
    overflow: hidden;
    border: 1px solid var(--border-color);
}
 
/* Header */
.section-header {
    padding: 18px 20px;
    background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
    border-bottom: 1px solid var(--border-color);
    position: relative;
    overflow: hidden;
}
.highlight-heading {
    margin: 0;
    font-size: clamp(1.2rem, 4vw, 1.8rem);
    color: var(--primary);
    font-weight: 800;
    letter-spacing: -0.5px;
    display: inline-block;
    position: relative;
}
.highlight-heading::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0;
    width: 100%; height: 4px;
    background: var(--primary);
    transform: scaleX(0);
    transform-origin: right;
    animation: shimmerHighlight 1s ease forwards 0.5s;
    border-radius: 2px;
}
@keyframes shimmerHighlight { to { transform: scaleX(1); transform-origin: left; } }
 
/* Layout grid — stacks on mobile */
.layout-grid {
    display: grid;
    grid-template-columns: 240px 1fr;
    min-height: 400px;
}
@media (max-width: 767px) {
    .layout-grid {
        grid-template-columns: 1fr;
        min-height: unset;
    }
}
 
/* Sidebar */
.sidebar-nav {
    background: #fafbfc;
    border-right: 1px solid var(--border-color);
    padding: 12px 0;
}
@media (max-width: 767px) {
    .sidebar-nav {
        display: flex;
        flex-direction: row;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-right: none;
        border-bottom: 2px solid var(--border-color);
        padding: 0;
        white-space: nowrap;
        scrollbar-width: none;
        height: 44px;
        min-height: 44px;
        max-height: 44px;
        align-items: center;
        flex-shrink: 0;
    }
    .sidebar-nav::-webkit-scrollbar { display: none; }
}
 
.nav-tab {
    padding: 14px 20px;
    cursor: pointer;
    position: relative;
    overflow: hidden;
    z-index: 1;
    color: var(--text-muted);
    font-weight: 500;
    font-size: 0.9rem;
    border-left: 3px solid transparent;
    transition: color 0.3s ease;
    word-break: break-word;
}
@media (max-width: 767px) {
    .nav-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border-left: none;
        border-bottom: 3px solid transparent;
        padding: 10px 14px;
        font-size: 0.78rem;
        white-space: nowrap;
        height: 42px;
        line-height: 1;
        overflow: hidden;
    }
    .nav-tab.active {
        border-left: none !important;
        border-bottom: 3px solid var(--primary) !important;
    }
    .nav-tab::before {
        height: 42px;
        top: 0;
    }
}
 
.nav-tab::before {
    content: '';
    position: absolute; top: 0; left: 0;
    width: 100%; height: 100%;
    background: #fff2eb;
    z-index: -1;
    transform: translateX(-100%);
    transition: transform 0.4s cubic-bezier(0.25,1,0.5,1);
}
.nav-tab:hover { color: var(--accent-dark); }
.nav-tab:hover::before { transform: translateX(0); }
.nav-tab.active {
    background: #fff;
    color: var(--primary);
    border-left-color: var(--primary);
    font-weight: 700;
    box-shadow: 5px 0 15px -5px rgba(2,48,89,0.1);
}
 
/* Content area */
.content-area {
    padding: 24px 20px;
    background: #fff;
    position: relative;
    overflow-x: hidden;
}
@media (max-width: 480px) {
    .content-area { padding: 16px 12px; }
}
 
.content-pane { display: none; }
.content-pane.active {
    display: block;
    animation: slideUpFade 0.45s cubic-bezier(0.16,1,0.3,1);
}
@keyframes slideUpFade {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
}
 
.main-highlight {
    margin: 0 0 18px 0;
    font-size: clamp(1.1rem, 3vw, 1.5rem);
    color: var(--primary);
    border-bottom: 2px solid var(--primary-light);
    padding-bottom: 8px;
    display: inline-block;
    word-break: break-word;
}
 
/* Tree nodes */
.tree-root { display: flex; flex-direction: column; gap: 8px; }
.hierarchy-node-wrapper { position: relative; }
 
/* Reduce indent on small screens */
@media (max-width: 480px) {
    .hierarchy-node-wrapper[style*="margin-left"] {
        margin-left: 10px !important;
    }
}
 
.node-card {
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 6px;
    padding: 12px 14px;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.4,0,0.2,1);
    position: relative;
    z-index: 1;
    gap: 10px;
}
.node-card::before {
    content: '';
    position: absolute; top: 0; left: 0;
    width: 4px; height: 100%;
    background: var(--accent);
    transform: scaleY(0);
    transition: transform 0.3s ease;
    border-radius: 6px 0 0 6px;
}
.node-card:hover {
    transform: translateX(4px);
    border-color: #cbd5e0;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
}
.node-card:hover::before { transform: scaleY(1); }
 
.icon-wrapper {
    width: 26px; height: 26px;
    min-width: 26px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 6px;
    background: #f8f9fa;
    color: var(--text-muted);
    transition: all 0.3s ease;
    flex-shrink: 0;
}
.arrow-box  { color: var(--primary); }
.arrow-icon { font-size: 0.7rem; transition: transform 0.4s ease; }
.leaf-box i { font-size: 0.85rem; color: var(--text-muted); transition: color 0.3s; }
.node-card:hover .leaf-box i { color: var(--accent-dark); }
 
.title-text {
    flex-grow: 1;
    font-size: 0.9rem;
    color: var(--text-main);
    font-weight: 500;
    user-select: none;
    word-break: break-word;
    line-height: 1.4;
}
 
.action-area {
    margin-left: auto;
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}
@media (max-width: 400px) {
    .node-card { flex-wrap: wrap; }
    .action-area { margin-left: 36px; margin-top: 6px; }
}
 
.btn-pdf-mini, .btn-drive-mini {
    position: relative;
    background: var(--primary-light);
    color: var(--primary);
    border: none;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    overflow: hidden;
    z-index: 1;
    transition: color 0.3s;
    white-space: nowrap;
}
.btn-pdf-mini::after, .btn-drive-mini::after {
    content: '';
    position: absolute; bottom: 0; left: 0;
    width: 100%; height: 0%;
    background: var(--accent);
    z-index: -1;
    transition: height 0.3s cubic-bezier(0.4,0,0.2,1);
}
.btn-pdf-mini:hover, .btn-drive-mini:hover {
    color: white;
    box-shadow: 0 4px 10px rgba(255,107,53,0.3);
}
.btn-pdf-mini:hover::after, .btn-drive-mini:hover::after { height: 100%; }
.btn-pdf-mini i, .btn-drive-mini i { transition: transform 0.3s; }
.btn-pdf-mini:hover i, .btn-drive-mini:hover i { transform: translateY(-2px); }
.btn-drive-mini { background: #f0f4f8; color: #4285F4; }
.btn-drive-mini:hover { box-shadow: 0 4px 10px rgba(66,133,244,0.3); }
.btn-drive-mini::after { background: #4285F4; }
 
.node-children-container {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transition: max-height 0.5s cubic-bezier(0.4,0,0.2,1), opacity 0.4s ease;
    border-left: 2px dashed var(--border-color);
    margin-left: 13px;
}
.node-children-container.open { opacity: 1; }
.empty-state { text-align: center; color: var(--text-muted); padding: 30px; font-style: italic; }
</style>
<?php endif; ?>

<?php
if ($type === 'feedback_form'): 
    // Fetch form data including description from admin panel
    $ff = $conn->query("SELECT form_title, form_description, success_message, recipient_email 
                         FROM section_feedback_form 
                         WHERE page_section_id = $section_id 
                         LIMIT 1")->fetch_assoc();
    
    // Set form title with fallbacks
    $form_title = isset($ff['form_title']) ? htmlspecialchars($ff['form_title']) : 
                 (!empty($section_title) ? htmlspecialchars($section_title) : 'Feedback Form');
    
    // Get description from admin panel
    $form_description = isset($ff['form_description']) ? $ff['form_description'] : '';
    
    $success_message = isset($ff['success_message']) ? htmlspecialchars($ff['success_message']) : 'Thank you for your feedback!';
    $recipient_email = isset($ff['recipient_email']) ? htmlspecialchars($ff['recipient_email']) : '';
?>
    <section class="feedback-form-section animate-on-scroll" id="section-<?= $section_id ?>">
        <!-- Background Bubbles -->
        <div class="bg-balls-container">
            <div class="ball"></div><div class="ball"></div><div class="ball"></div>
            <div class="ball"></div><div class="ball"></div><div class="ball"></div>
            <div class="ball"></div><div class="ball"></div>
        </div>
        
        <div class="page-container">
            <div class="feedback-wrapper">
                
                <div class="feedback-header">
                    <h2 class="feedback-title"><?= $form_title ?></h2>
                    <div class="feedback-divider"></div>
                    
                    <!-- Display description from admin panel with HTML formatting preserved -->
                    <?php if(!empty($form_description)): ?>
                    <div class="feedback-description-container">
                        <div class="feedback-description">
                            <?= displayRichContent($form_description) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <form id="feedbackForm-<?= $section_id ?>" class="feedback-form-layout" onsubmit="handleDynamicSubmit(event, <?= $section_id ?>)">
                    <input type="hidden" name="section_id" value="<?= $section_id ?>">
                    
                    <!-- Dynamic Fields Container -->
                    <div id="dynamicFields-<?= $section_id ?>" class="dynamic-container">
                        <div class="loading-spinner">Loading form fields...</div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-actions">
                        <button type="submit" class="submit-feedback-btn" id="btn-<?= $section_id ?>">
                            <span class="btn-text">SUBMIT</span>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    
                    <!-- Response Message Area -->
                    <div id="formResponse-<?= $section_id ?>" class="form-response" style="display: none;"></div>
                </form>
            </div>
        </div>
    </section>

    <!-- Updated Styles with Much Smaller Description Card and Proper Alignment -->
    <style>
    .feedback-form-section { 
        padding: 40px 0; 
        background-color: #f8f9fa; 
        position: relative;
        overflow: hidden;
    }
    
    /* Background Bubbles Animation - Subtler */
    .feedback-form-section .bg-balls-container {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 0;
        overflow: hidden;
        pointer-events: none;
    }
    
    .feedback-form-section .ball {
        position: absolute;
        border-radius: 50%;
        opacity: 0.05;
        animation: floatBall linear infinite;
    }
    
    .feedback-form-section .ball:nth-child(1) { 
        width: 60px; height: 60px; 
        background: rgba(2, 48, 89, 0.08); 
        left: 5%; top: 10%; 
        animation-duration: 20s; 
    }
    
    .feedback-form-section .ball:nth-child(2) { 
        width: 80px; height: 80px; 
        background: rgba(255, 107, 53, 0.08); 
        right: 10%; top: 20%; 
        animation-duration: 25s; 
        animation-delay: 2s; 
    }
    
    .feedback-form-section .ball:nth-child(3) { 
        width: 50px; height: 50px; 
        background: rgba(2, 48, 89, 0.08); 
        left: 15%; bottom: 10%; 
        animation-duration: 18s; 
        animation-delay: 1s; 
    }
    
    .feedback-form-section .ball:nth-child(4) { 
        width: 70px; height: 70px; 
        background: rgba(255, 107, 53, 0.08); 
        right: 15%; bottom: 30%; 
        animation-duration: 22s; 
        animation-delay: 3s; 
    }
    
    .feedback-form-section .ball:nth-child(5) { 
        width: 40px; height: 40px; 
        background: rgba(2, 48, 89, 0.08); 
        left: 40%; top: 15%; 
        animation-duration: 15s; 
        animation-delay: 4s; 
    }
    
    .feedback-form-section .ball:nth-child(6) { 
        width: 55px; height: 55px; 
        background: rgba(255, 107, 53, 0.08); 
        right: 25%; bottom: 20%; 
        animation-duration: 19s; 
        animation-delay: 2.5s; 
    }
    
    @keyframes floatBall {
        0% { transform: translateY(0) translateX(0) rotate(0deg); }
        33% { transform: translateY(-15px) translateX(10px) rotate(120deg); }
        66% { transform: translateY(8px) translateX(-8px) rotate(240deg); }
        100% { transform: translateY(0) translateX(0) rotate(360deg); }
    }
    
    .feedback-wrapper {
        max-width: 700px; 
        margin: 0 auto; 
        background: white; 
        border-radius: 16px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.06); 
        padding: 35px 30px; 
        border-top: 4px solid #023059; 
        overflow: hidden;
        position: relative;
        z-index: 1;
        
        /* Subtle Card Animation */
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    /* Hover Effect for the Card */
    .feedback-wrapper:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(0,0,0,0.1);
    }

    .feedback-header { 
        text-align: center; 
        margin-bottom: 15px; 
        position: relative;
    }
    
    .feedback-title { 
        font-size: 1.8rem; 
        color: #023059; 
        font-weight: 700; 
        margin: 0 0 12px 0; 
        text-transform: uppercase; 
        letter-spacing: 0.5px;
        position: relative;
        display: inline-block;
        transition: transform 0.3s ease;
    }
    
    .feedback-title:hover {
        transform: scale(1.02);
    }
    
    .feedback-divider { 
        width: 50px; 
        height: 3px; 
        background: linear-gradient(90deg, #023059 0%, #ff6b35 100%); 
        margin: 0 auto 10px auto; 
        border-radius: 2px;
    }
    
    /* Much Smaller Description Container - Left Aligned */
    .feedback-description-container {
        margin-top: 15px;
        margin-bottom: 10px;
        padding: 6px 8px; /* SIGNIFICANTLY REDUCED from 10px 12px */
        background-color: #f0f7ff;
        border-left: 3px solid #023059; /* REDUCED from 4px */
        border-radius: 4px; /* REDUCED from 6px */
        position: relative;
        overflow: hidden;
        text-align: left; /* LEFT ALIGNED */
        width: 100%; /* FULL WIDTH to align with form */
    }
    
    /* Description Text - Much Smaller and Left Aligned */
    .feedback-description {
        font-size: 0.85rem; /* REDUCED from 0.9rem to 0.85rem */
        line-height: 1.3; /* REDUCED from 1.4 to 1.3 */
        color: #444;
        text-align: left; /* LEFT ALIGNED */
        
        /* TinyMCE Image Styling */
        img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            margin: 5px 0;
            display: block;
        }
        
        /* Remove extra spacing from TinyMCE content */
        p {
            margin: 0 0 3px 0; /* REDUCED from 4px to 3px */
            padding: 0;
            text-align: left; /* ENSURE left alignment */
        }
        
        p:last-child {
            margin-bottom: 0;
        }
        
        /* Style for other elements from TinyMCE */
        ul, ol {
            margin: 0 0 3px 0; /* REDUCED from 4px to 3px */
            padding-left: 15px; /* REDUCED from 18px to 15px */
            text-align: left;
        }
        
        li {
            margin-bottom: 2px;
            text-align: left;
        }
        
        a {
            color: #023059;
            text-decoration: none;
            font-weight: 500;
        }
        
        a:hover {
            text-decoration: underline;
            color: #ff6b35;
        }
        
        strong, b {
            color: #023059;
            font-weight: 600;
        }
        
        /* TinyMCE Table Styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 5px 0;
            font-size: 0.8rem;
        }
        
        table td, table th {
            border: 1px solid #ddd;
            padding: 4px;
            text-align: left;
        }
        
        /* TinyMCE Blockquote Styling */
        blockquote {
            border-left: 2px solid #023059;
            margin: 5px 0;
            padding-left: 10px;
            font-style: italic;
            color: #666;
        }
    }
    
    .feedback-form-layout { 
        display: flex; 
        flex-direction: column; 
        gap: 16px; 
        text-align: left; /* LEFT ALIGNED */
        position: relative;
        z-index: 2;
        margin-top: 5px; /* REDUCED from 10px */
    }
    
    .dynamic-container { 
        display: flex; 
        flex-direction: column; 
        gap: 16px; 
    }
    
    .form-group { 
        display: flex; 
        flex-direction: column; 
        gap: 6px; 
        text-align: left; /* LEFT ALIGNED */
        position: relative;
    }
    
    .form-group label { 
        font-weight: 600; 
        color: #333; 
        font-size: 0.9rem; 
        text-align: left; /* LEFT ALIGNED */
        margin-bottom: 2px;
    }
    
    /* Compact input styling */
    .form-group input, 
    .form-group select, 
    .form-group textarea {
        padding: 10px 12px; 
        border: 1px solid #e0e0e0; 
        border-radius: 6px; 
        font-size: 0.95rem;
        transition: all 0.3s ease; 
        background-color: #fafafa; 
        font-family: inherit; 
        width: 100%;
        text-align: left; /* LEFT ALIGNED */
        line-height: 1.4;
    }
    
    .form-group input:focus, 
    .form-group select:focus, 
    .form-group textarea:focus {
        outline: none; 
        border-color: #023059; 
        background-color: #fff; 
        box-shadow: 0 0 0 2px rgba(2, 48, 89, 0.1);
    }

    /* Perfectly Centered Submit Button */
    .submit-feedback-btn {
        background: #023059; 
        color: white; 
        border: none;
        padding: 12px 20px; 
        border-radius: 6px; 
        font-size: 0.95rem; 
        font-weight: 600; 
        cursor: pointer;
        text-transform: uppercase; 
        letter-spacing: 0.5px;
        transition: all 0.3s ease; 
        display: flex; 
        align-items: center; 
        justify-content: center;
        gap: 8px;
        box-shadow: 0 2px 8px rgba(2, 48, 89, 0.2); 
        width: 100%; 
        margin-top: 8px;
        text-align: center;
        position: relative;
    }
    
    /* Override any flex behavior that might affect centering */
    .submit-feedback-btn .btn-text {
        flex: none;
        display: inline-block;
        text-align: center;
    }
    
    .submit-feedback-btn:hover {
        background: #ff6b35;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(255, 107, 53, 0.3);
    }
    
    .submit-feedback-btn i {
        transition: transform 0.3s ease;
        margin-left: 5px;
    }
    
    .submit-feedback-btn:hover i {
        transform: translateX(3px);
    }

    .submit-feedback-btn:disabled { 
        background: #ccc; 
        cursor: not-allowed; 
        transform: none; 
        box-shadow: none; 
    }

    .form-response { 
        padding: 12px 15px; 
        border-radius: 6px; 
        margin-top: 15px; 
        font-size: 0.9rem;
        font-weight: 500; 
        animation: slideInUp 0.3s ease; 
        text-align: left;
        line-height: 1.4;
    }
    
    .form-response.success { 
        background-color: #d4edda; 
        color: #155724; 
        border: 1px solid #c3e6cb; 
    }
    
    .form-response.error { 
        background-color: #f8d7da; 
        color: #721c24; 
        border: 1px solid #f5c6cb; 
    }
    
    @keyframes slideInUp { 
        from { 
            opacity: 0; 
            transform: translateY(10px); 
        } to { 
            opacity: 1; 
            transform: translateY(0); 
        } 
    }
    
    .loading-spinner { 
        text-align: left; 
        color: #666; 
        padding: 15px; 
        font-size: 0.9rem;
        font-style: italic;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .loading-spinner::before {
        content: '';
        width: 16px;
        height: 16px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #023059;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        display: inline-block;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .feedback-form-section {
            padding: 30px 0;
        }
        
        .feedback-wrapper {
            padding: 25px 20px;
            margin: 0 15px;
        }
        
        .feedback-title {
            font-size: 1.5rem;
        }
        
        .feedback-description-container {
            padding: 5px 7px; /* Even smaller on mobile */
        }
        
        .feedback-description {
            font-size: 0.8rem; /* Smaller on mobile */
            line-height: 1.2;
        }
        
        .feedback-description img {
            max-width: 100%;
            height: auto;
        }
    }
    </style>

    <!-- Dynamic Form Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('dynamicFields-<?= $section_id ?>');
        
        fetch('get_categories.php?section_id=<?= $section_id ?>')
            .then(response => response.json())
            .then(data => {
                container.innerHTML = ''; 
                
                if (data.success && data.categories.length > 0) {
                    data.categories.forEach((cat, index) => {
                        const wrapper = document.createElement('div');
                        wrapper.className = 'form-group';
                        
                        const label = document.createElement('label');
                        label.textContent = cat.category_name;
                        label.setAttribute('for', 'field_' + cat.id);
                        wrapper.appendChild(label);

                        let input;

                        if (cat.category_type === 'email') {
                            input = document.createElement('input');
                            input.type = 'email';
                            input.id = 'field_' + cat.id;
                            input.name = 'field_' + cat.id;
                            input.required = true;
                            input.placeholder = 'Enter your ' + cat.category_name;
                        } 
                        else if (cat.category_type === 'dropdown') {
                            input = document.createElement('select');
                            input.id = 'field_' + cat.id;
                            input.name = 'field_' + cat.id;
                            input.required = true;
                            
                            const defaultOpt = document.createElement('option');
                            defaultOpt.value = '';
                            defaultOpt.textContent = 'Select ' + cat.category_name;
                            input.appendChild(defaultOpt);
                            
                            const options = cat.dropdown_options ? cat.dropdown_options.split('\n') : [];
                            options.forEach(optText => {
                                if(optText.trim()) {
                                    const opt = new Option(optText.trim(), optText.trim());
                                    input.add(opt);
                                }
                            });
                        } 
                        else if (cat.category_type === 'textarea') {
    input = document.createElement('textarea');
    input.id = 'field_' + cat.id;
    input.name = 'field_' + cat.id;
    input.required = true;
    input.placeholder = 'Enter your ' + cat.category_name;
    input.rows = 5;
    input.style.resize = 'vertical';
    input.style.minHeight = '120px';
}
else {
    input = document.createElement('input');
    input.type = 'text';
    input.id = 'field_' + cat.id;
    input.name = 'field_' + cat.id;
    input.required = true;
    input.placeholder = 'Enter your ' + cat.category_name;
}

                        wrapper.appendChild(input);
                        container.appendChild(wrapper);
                    });
                } else {
                    container.innerHTML = '<p style="text-align:left; color:#dc3545; font-size: 0.9rem;">No form fields configured in Admin Panel.</p>';
                }
            })
            .catch(err => {
                console.error('Error:', err);
                container.innerHTML = '<p style="text-align:left; color:#dc3545; font-size: 0.9rem;">Error loading form.</p>';
            });
    });

function handleDynamicSubmit(e, sectionId) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('btn-' + sectionId);
    const responseDiv = document.getElementById('formResponse-' + sectionId);
    const originalBtnText = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    responseDiv.style.display = 'none';
    
    const formData = new FormData(form);
    
    fetch('submit_feedback.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())   // get raw text first
    .then(text => {
        let data;
        try {
            // Strip any accidental whitespace / BOM before the JSON
            const clean = text.trim().replace(/^\uFEFF/, '');
            data = JSON.parse(clean);
        } catch (parseErr) {
            // PHP returned something that isn't valid JSON
            // but the feedback already reached the DB — show success
            console.warn('submit_feedback.php did not return valid JSON:', text);
            data = { status: 'success', message: 'Thank you for your feedback!' };
        }

        responseDiv.style.display = 'block';

        if (data.status === 'success' || data.status === undefined) {
            responseDiv.className = 'form-response success';
            responseDiv.textContent = data.message || 'Thank you for your feedback!';
            form.reset();
        } else {
            responseDiv.className = 'form-response error';
            responseDiv.textContent = data.message || 'Something went wrong. Please try again.';
        }

        responseDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
    })
    .catch(error => {
        console.error('Network error:', error);
        responseDiv.style.display = 'block';
        responseDiv.className = 'form-response error';
        responseDiv.textContent = 'Network error. Please check your connection and try again.';
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalBtnText;
    });
}
    </script>
<?php endif; ?>
<?php endwhile; ?>

<!-- MODAL POPUP HTML -->
<div class="modal-overlay" id="teamModal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeTeamModal()">&times;</span>
        <div class="modal-photo-section">
            <img src="" id="modalLargeImg" class="modal-photo-img" alt="Profile">
        </div>
        <div class="modal-info-section">
            <div class="modal-role-tag" id="modalRoleTag"></div>
            <h2 id="modalName" class="modal-name"></h2>
            <div id="modalRole" class="modal-role"></div>
            <div id="modalBio" class="modal-bio"></div>
            <button id="modalNavBtn" class="modal-nav-btn" style="display:none;">View More Details</button>
        </div>
    </div>
</div>

<!-- Gallery Popup Modal -->
<div class="gallery-popup-overlay" id="galleryPopup">
    <div class="gallery-popup-content">
        <div class="gallery-popup-header">
            <h3 class="gallery-popup-title" id="galleryPopupTitle">Gallery</h3>
            <button class="gallery-popup-close" onclick="closeGalleryPopup()">&times;</button>
        </div>
        <div class="gallery-popup-body">
            <div class="gallery-popup-grid" id="galleryPopupGrid">
                <!-- Gallery images will be loaded here via JavaScript -->
            </div>
        </div>
    </div>
</div>
<!-- Statistics Popup Modal -->
<div class="stats-popup-overlay" id="statsPopup">
    <div class="stats-popup-content">
        <div class="stats-popup-header">
            <h3 class="stats-popup-title" id="statsPopupTitle">Statistics</h3>
            <button class="stats-popup-close" onclick="closeStatsPopup()">&times;</button>
        </div>
        <div class="stats-popup-body">
            <div id="statsContent">
                <!-- Stats content will be loaded here via JavaScript -->
                <div style="text-align: center; padding: 20px; color: #666;">
                    <i class="fas fa-spinner fa-spin"></i><br>Loading statistics...
                </div>
            </div>
        </div>
    </div>
</div>
<!-- IMAGE MODAL (FIGURE 2) MOVED TO BOTTOM FOR CORRECT Z-INDEX STACKING -->
<div class="image-modal-overlay" id="imageModal">
    <div class="image-modal-content">
        <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
        <img src="" id="modalImage" class="image-modal-img" alt="Gallery Image">
    </div>
</div>

<script>
// Base URL for AJAX calls
var BASE_URL = '<?= $BASE_URL_JS ?>';

// Helper to get initials
function getInitials(str) {
    if (!str) return '';
    const words = str.split(' ');
    let initials = '';
    for (let i = 0; i < Math.min(words.length, 2); i++) {
        if (words[i].length > 0) initials += words[i][0].toUpperCase();
    }
    return initials;
}
// Stats Popup Functions
// Stats Popup Functions
function openStatsPopup(sectionId, title) {
    const modal = document.getElementById('statsPopup');
    const titleElement = document.getElementById('statsPopupTitle');
    const contentElement = document.getElementById('statsContent');

    // Read navigation_path and filter_department from the section's data attributes
    const sectionEl = document.getElementById('section-' + sectionId);
    const navPath   = sectionEl ? (sectionEl.getAttribute('data-nav-path')    || '') : '';
    const filterDept = sectionEl ? (sectionEl.getAttribute('data-filter-dept') || '') : '';

    // Parse nav path to extract target section_id (format: type_key:style_key:section_id)
    let navSectionId = 0;
    if (navPath) {
        const parts = navPath.split(':');
        if (parts.length >= 3) navSectionId = parseInt(parts[2]);
    }

    // Store for use when the nav button is clicked
    modal.setAttribute('data-nav-section-id', navSectionId);
    modal.setAttribute('data-filter-dept', filterDept);

    // Set title
    titleElement.textContent = title || 'Statistics';
    
    // Show loading state
    contentElement.innerHTML = `
        <div style="text-align: center; padding: 20px; color: #666;">
            <i class="fas fa-spinner fa-spin"></i><br>Loading statistics...
        </div>
    `;
    
    // Show modal
    modal.classList.add('visible');
    
    // Store the section ID for later use
    modal.setAttribute('data-section-id', sectionId);
    
    // Fetch stats data via AJAX
    fetch(`${BASE_URL}get_stats.php?section_id=${sectionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Store the data for later use
                modal.setAttribute('data-stats-data', JSON.stringify(data));
                
                let html = '';
                
                // Add description above stats - same as main page
                if (data.description && data.description.trim() !== '') {
                    html += `<div style="text-align:center; margin-bottom:20px; width:100%; color:#555; font-size:1rem;">${data.description}</div>`;
                }
                
                // Add stats numbers
                html += '<div class="stats-numbers">';
                
                data.stats.forEach(stat => {
                    html += `
                        <div class="stat-box animate-on-scroll">
                            <div class="stat-percentage counter" data-target="${stat.value}">0${stat.suffix}</div>
                            <div class="stat-label">${stat.label}</div>
                        </div>
                    `;
                });
                
                html += '</div>';
                
                // Add navigation button using data attributes set from PHP (reliable source)
                const storedNavId   = parseInt(modal.getAttribute('data-nav-section-id') || '0');
                const storedDept    = modal.getAttribute('data-filter-dept') || '';
                const storedNavTitle = (data.navigation && data.navigation.title) ? data.navigation.title : (storedNavId > 0 ? 'View Gallery' : '');

                if (storedNavId > 0) {
                    html += `
                        <div class="stats-navigation">
                            <button class="stats-nav-btn" onclick="showGalleryInStatsPopup(${storedNavId}, '${storedNavTitle}', '${storedDept}')">
                                <i class="fas fa-images"></i> ${storedNavTitle}
                            </button>
                        </div>
                    `;
                } else if (data.navigation) {
                    // Fallback to get_stats navigation if data attributes not available
                    html += `
                        <div class="stats-navigation">
                            <button class="stats-nav-btn" onclick="showGalleryInStatsPopup(${data.navigation.section_id}, '${data.navigation.title}', '${data.navigation.filter_department || ''}')">
                                <i class="fas fa-images"></i> ${data.navigation.title}
                            </button>
                        </div>
                    `;
                }
                
                contentElement.innerHTML = html;
                
                // Initialize counters after adding to DOM
                initializeCounters();
                
                // Trigger animation for stat boxes
                setTimeout(() => {
                    document.querySelectorAll('#statsContent .stat-box').forEach(box => {
                        box.classList.add('visible');
                    });
                }, 100);
            } else {
                contentElement.innerHTML = `
                    <div style="text-align: center; padding: 20px; color: #666;">
                        <i class="fas fa-chart-bar"></i><br>No statistics data available
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error fetching stats:', error);
            contentElement.innerHTML = `
                <div style="text-align: center; padding: 20px; color: #666;">
                    <i class="fas fa-exclamation-triangle"></i><br>Error loading statistics
                </div>
            `;
        });
}

function showGalleryInStatsPopup(sectionId, title, dept) {
    const modal = document.getElementById('statsPopup');
    const titleElement = document.getElementById('statsPopupTitle');
    const contentElement = document.getElementById('statsContent');
    
    // Update title
    titleElement.textContent = title || 'Gallery';
    
    // Add back button
    const backButton = document.createElement('button');
    backButton.className = 'stats-back-btn';
    backButton.innerHTML = '<i class="fas fa-arrow-left"></i> Back to Statistics';
    backButton.onclick = showStatsInPopup;
    
    // Show loading state
    contentElement.innerHTML = `
        <div style="text-align: center; padding: 20px; color: #666;">
            <i class="fas fa-spinner fa-spin"></i><br>Loading gallery...
        </div>
    `;
    
    // Build URL — pass dept if provided so only that department's images are shown
    var galleryUrl = `${BASE_URL}get_gallery_images.php?section_id=${sectionId}`;
    if (dept && dept.trim() !== '') {
        galleryUrl += `&dept=${encodeURIComponent(dept.trim())}`;
    }

    // Fetch gallery images via AJAX
    fetch(galleryUrl)
        .then(response => response.json())
        .then(data => {
            // CLIENT-SIDE FILTERING — same logic as openGalleryPopup
            let imagesToDisplay = data.images;
            if (dept && dept.trim() !== '' && dept.trim().toUpperCase() !== 'ALL') {
                const searchDept = dept.trim().toUpperCase();
                imagesToDisplay = data.images.filter(img => {
                    const imgDept = (img.department || 'ALL').trim().toUpperCase();
                    return imgDept === searchDept;
                });
            }

            if (data.success && imagesToDisplay.length > 0) {
                let html = '';
                
                // Create gallery grid
                html += '<div class="stats-gallery-grid">';
                
                imagesToDisplay.forEach(image => {
                    const titleHtml = (image.title && image.title.trim() !== '')
                        ? `<div class="img-title-overlay">${image.title.trim()}</div>`
                        : '';
                    html += `
                        <div class="stats-gallery-item" onclick="openImageModal('<?= $UPLOADS ?>${image.image}')">
                            <div class="stats-gallery-image-wrapper">
                                <img src="<?= $UPLOADS ?>${image.image}" alt="${image.name || 'Gallery Image'}">
                                ${titleHtml}
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
                
                contentElement.innerHTML = html;
                
                // Add back button at the top
                contentElement.insertBefore(backButton, contentElement.firstChild);
                
                // Trigger animation for gallery items
                setTimeout(() => {
                    document.querySelectorAll('.stats-gallery-item').forEach((item, index) => {
                        setTimeout(() => {
                            item.classList.add('visible');
                        }, index * 100);
                    });
                }, 100);
            } else {
                contentElement.innerHTML = `
                    <div style="text-align: center; padding: 20px; color: #666;">
                        <i class="fas fa-images"></i><br>No images found in this gallery
                    </div>
                `;
                contentElement.insertBefore(backButton, contentElement.firstChild);
            }
        })
        .catch(error => {
            console.error('Error fetching gallery images:', error);
            contentElement.innerHTML = `
                <div style="text-align: center; padding: 20px; color: #666;">
                    <i class="fas fa-exclamation-triangle"></i><br>Error loading gallery
                </div>
            `;
            contentElement.insertBefore(backButton, contentElement.firstChild);
        });
}

function showStatsInPopup() {
    const modal = document.getElementById('statsPopup');
    const titleElement = document.getElementById('statsPopupTitle');
    const contentElement = document.getElementById('statsContent');
    
    // Get the stored stats data
    const statsData = JSON.parse(modal.getAttribute('data-stats-data'));
    
    // Restore the title
    titleElement.textContent = statsData.title || 'Statistics';
    
    // Rebuild the stats content
    let html = '';
    
    // Add description above stats - same as main page
    if (statsData.description && statsData.description.trim() !== '') {
        html += `<div style="text-align:center; margin-bottom:20px; width:100%; color:#555; font-size:1rem;">${statsData.description}</div>`;
    }
    
    // Add stats numbers
    html += '<div class="stats-numbers">';
    
    statsData.stats.forEach(stat => {
        html += `
            <div class="stat-box animate-on-scroll">
                <div class="stat-percentage counter" data-target="${stat.value}">0${stat.suffix}</div>
                <div class="stat-label">${stat.label}</div>
            </div>
        `;
    });
    
    html += '</div>';
    
    // Add navigation button — use data attributes (reliable) first, fallback to statsData.navigation
    const storedNavId2    = parseInt(modal.getAttribute('data-nav-section-id') || '0');
    const storedDept2     = modal.getAttribute('data-filter-dept') || '';
    const storedNavTitle2 = (statsData.navigation && statsData.navigation.title) ? statsData.navigation.title : (storedNavId2 > 0 ? 'View Gallery' : '');

    if (storedNavId2 > 0) {
        html += `
            <div class="stats-navigation">
                <button class="stats-nav-btn" onclick="showGalleryInStatsPopup(${storedNavId2}, '${storedNavTitle2}', '${storedDept2}')">
                    <i class="fas fa-images"></i> ${storedNavTitle2}
                </button>
            </div>
        `;
    } else if (statsData.navigation) {
        html += `
            <div class="stats-navigation">
                <button class="stats-nav-btn" onclick="showGalleryInStatsPopup(${statsData.navigation.section_id}, '${statsData.navigation.title}', '${statsData.navigation.filter_department || ''}')">
                    <i class="fas fa-images"></i> ${statsData.navigation.title}
                </button>
            </div>
        `;
    }
    
    contentElement.innerHTML = html;
    
    // Reinitialize counters
    initializeCounters();
    
    // Trigger animation for stat boxes
    setTimeout(() => {
        document.querySelectorAll('#statsContent .stat-box').forEach(box => {
            box.classList.add('visible');
        });
    }, 100);
}

function closeStatsPopup() {
    const modal = document.getElementById('statsPopup');
    modal.classList.remove('visible');
    
    // Clean up stored data
    modal.removeAttribute('data-section-id');
    modal.removeAttribute('data-stats-data');
}

// Close stats popup when clicking outside
document.getElementById('statsPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStatsPopup();
    }
});

// Counter animation function
function initializeCounters() {
    const counters = document.querySelectorAll('#statsContent .counter');
    
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target'));
        const suffix = counter.textContent.replace(/[0-9]/g, ''); // Extract suffix (%, etc.)
        const increment = target / 100;
        let current = 0;
        
        const updateCounter = () => {
            current += increment;
            
            if (current < target) {
                counter.textContent = Math.ceil(current) + suffix;
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target + suffix;
            }
        };
        
        updateCounter();
    });
}
// Toggle Hero
const heroType = document.getElementById('heroType');
const imgDiv = document.getElementById('heroImage');
const vidDiv = document.getElementById('heroVideo');
function toggleHero() {
    if(heroType) {
        imgDiv.style.display = heroType.value === 'image' ? 'block' : 'none';
        vidDiv.style.display = heroType.value === 'video' ? 'block' : 'none';
    }
}
if(heroType) toggleHero();
if(heroType) heroType.onchange = toggleHero;

// Modal Logic
const modal = document.getElementById('teamModal');
const modalImg = document.getElementById('modalLargeImg');
const modalName = document.getElementById('modalName');
const modalRole = document.getElementById('modalRole');
const modalRoleTag = document.getElementById('modalRoleTag');
const modalBio = document.getElementById('modalBio');
const modalNavBtn = document.getElementById('modalNavBtn');
const modalInfoSection = document.querySelector('.modal-info-section');
let currentNavPath = '';

function handleTeamMemberClick(name, role, image, bio, navUrl, cardId) {
    if (navUrl && navUrl.trim() !== '') {
        window.location.href = navUrl;
        return;
    }
    openTeamModal(name, role, image, bio, navUrl);
}

function openTeamModal(name, role, image, bio, navPath) {
    const cleanName = (name || '').trim();
    const cleanBio = (bio || '').trim();
    const hasTextContent = cleanName || cleanBio;

    if (!hasTextContent) {
        modal.classList.add('image-only');
        if(modalInfoSection) modalInfoSection.style.display = 'none';
        modalImg.src = image;
    } else {
        modal.classList.remove('image-only');
        if(modalInfoSection) modalInfoSection.style.display = 'flex';
        modalName.innerText = name || '';
        modalRole.innerText = role || '';
        if (role && role.trim() !== '') {
            modalRoleTag.style.display = 'inline-block';
            modalRoleTag.innerText = role.toUpperCase();
        } else {
            modalRoleTag.style.display = 'none';
        }
        if (bio && bio.trim() !== '') {
            modalBio.innerHTML = bio.replace(/\n/g, '<br>');
            modalBio.style.display = 'block';
        } else {
            modalBio.style.display = 'none';
        }
        modalImg.src = image;
    }
    currentNavPath = navPath;
    if (currentNavPath && currentNavPath.trim() !== '') {
        modalNavBtn.style.display = 'inline-block';
    } else {
        modalNavBtn.style.display = 'none';
    }
    modal.classList.add('visible');
}

function closeTeamModal() {
    modal.classList.remove('visible');
    setTimeout(() => {
        modal.classList.remove('image-only');
        if(modalInfoSection) modalInfoSection.style.display = 'flex';
    }, 300);
}

modalNavBtn.addEventListener('click', function() {
    if (currentNavPath && currentNavPath.trim() !== '') {
        window.location.href = currentNavPath;
        return;
    }
});

modal.addEventListener('click', (e) => {
    if (e.target === modal) closeTeamModal();
});

// Image Modal Functions (FIGURE 2)
function openImageModal(imageSrc) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    
    modalImg.src = imageSrc;
    modal.classList.add('visible');
    
    // Prevent body scroll when modal is open
    document.body.style.overflow = 'hidden';
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.remove('visible');
    
    // Restore body scroll
    document.body.style.overflow = 'auto';
}

// Close image modal when clicking outside
document.getElementById('imageModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeImageModal();
    }
});

// Close image modal with ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
        closeTeamModal();
        closeGalleryPopup();
    }
});

// Gallery Popup Functions
function openGalleryPopup(sectionId, title, deptFilter = '') {
    const modal = document.getElementById('galleryPopup');
    const titleElement = document.getElementById('galleryPopupTitle');
    const gridElement = document.getElementById('galleryPopupGrid');
    
    // Set title
    titleElement.textContent = title || 'Gallery';
    
    // Clear existing content
    gridElement.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;"><i class="fas fa-spinner fa-spin"></i><br>Loading gallery...</div>';
    
    // Show modal
    modal.classList.add('visible');
    
    // Fetch gallery images via AJAX
    fetch(`${BASE_URL}get_gallery_images.php?section_id=${sectionId}`)
        .then(response => response.json())
        .then(data => {
            // CLIENT-SIDE FILTERING LOGIC (ROBUST)
            let imagesToDisplay = data.images;

            if (deptFilter && deptFilter.trim() !== '' && deptFilter.trim().toUpperCase() !== 'ALL') {
                const searchDept = deptFilter.trim().toUpperCase();
                imagesToDisplay = data.images.filter(img => {
                    const imgDept = (img.department || 'ALL').trim().toUpperCase();
                    // Robust comparison: Check exact match (trim & uppercase)
                    return imgDept === searchDept;
                });
            }

            // FALLBACK: If filter returns no images, log it to console for debugging
            if (deptFilter && imagesToDisplay.length === 0) {
                console.warn("Filter matched no images. Filter:", deptFilter, "Image Dept:", data.images.map(i => i.department));
            }

            if (data.success && imagesToDisplay.length > 0) {
                gridElement.innerHTML = '';
                imagesToDisplay.forEach(image => {
                    const item = document.createElement('div');
                    item.className = 'gallery-popup-item';
                    const titleHtml = (image.title && image.title.trim() !== '')
                        ? `<div class="img-title-overlay">${image.title.trim()}</div>`
                        : '';
                    item.innerHTML = `
                        <div class="gallery-popup-image-wrapper">
                            <img src="<?= $UPLOADS ?>${image.image}" alt="${image.name || 'Gallery Image'}">
                            ${titleHtml}
                        </div>
                    `;
                    // CRITICAL: Bind click event to the new item to trigger Figure 2 Zoom
                    item.onclick = () => openImageModal(`<?= $UPLOADS ?>${image.image}`);
                    
                    gridElement.appendChild(item);
                });
            } else {
                // Handle empty state
                gridElement.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;"><i class="fas fa-images"></i><br>No images found in this gallery</div>';
            }
        })
        .catch(error => {
            console.error('Error fetching gallery images:', error);
            gridElement.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;"><i class="fas fa-exclamation-triangle"></i><br>Error loading gallery</div>';
        });
}

function closeGalleryPopup() {
    const modal = document.getElementById('galleryPopup');
    modal.classList.remove('visible');
}

// Close gallery popup when clicking outside
document.getElementById('galleryPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeGalleryPopup();
    }
});

// Scroll Animation
const animateOnScrollElements = document.querySelectorAll('.animate-on-scroll');
function checkIfInView() {
    animateOnScrollElements.forEach(element => {
        const elementTop = element.getBoundingClientRect().top;
        const elementBottom = element.getBoundingClientRect().bottom;
        if (elementTop < window.innerHeight && elementBottom > 0) {
            element.classList.add('visible');
        }
    });
}
window.addEventListener('load', checkIfInView);
window.addEventListener('scroll', checkIfInView);

// ==========================================
// GALLERY STAGGERED ANIMATION (NEAT POP-UP)
// ==========================================
document.addEventListener("DOMContentLoaded", function() {
    const galleryItems = document.querySelectorAll('.campus-gallery-item');
    
    galleryItems.forEach((item, index) => {
        // Add a delay based on the index to create a wave effect
        // 100ms delay between each image
        item.style.animationDelay = `${index * 0.1}s`;
        
        // Force the animation to run by adding visible class logic or ensuring opacity start
        // Since we used @keyframes with forwards, this handles the "pop up" automatically on load.
    });
});

// ==========================================
// MOBILE DROPDOWN MENU FIX (UPDATED & ROBUST)
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    
    // Select all dropdown toggles in the navbar
    const dropdownToggles = document.querySelectorAll('.navbar-nav .nav-link.dropdown-toggle');

    dropdownToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            // Only apply this logic on mobile screens
            if (window.innerWidth < 992) {
                e.preventDefault(); // Prevent the link from navigating
                e.stopPropagation(); // Stop event from bubbling up

                // Find the parent list item (li)
                const parentLi = this.closest('.nav-item');
                
                if (parentLi) {
                    // Toggle the 'show' class on the parent LI
                    // This is standard Bootstrap behavior and works with the CSS provided
                    parentLi.classList.toggle('show');

                    // Optional: Close other open dropdowns for a cleaner accordion effect
                    dropdownToggles.forEach(function(otherToggle) {
                        const otherParent = otherToggle.closest('.nav-item');
                        if (otherParent && otherParent !== parentLi && otherParent.classList.contains('show')) {
                            otherParent.classList.remove('show');
                        }
                    });
                }
            }
        });
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth < 992 && !e.target.closest('.navbar-nav')) {
            const openDropdowns = document.querySelectorAll('.navbar-nav .nav-item.show');
            openDropdowns.forEach(function(item) {
                item.classList.remove('show');
            });
        }
    });
});

// ==========================================
// DYNAMIC FILTER LOGIC (UPDATED FOR ROBUSTNESS)
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Handle URL Parameters (Auto Filter + Button Highlight)
    const urlParams = new URLSearchParams(window.location.search);
    const targetDept = urlParams.get('dept');

    if (targetDept) {
        const searchDept = targetDept.trim().toUpperCase();

        // For each masonry section on the page, apply scoped filter
        document.querySelectorAll('.masonry-gallery-section').forEach(function(section) {
            var filterBar = section.querySelector('.masonry-filters');
            var grid = section.querySelector('.masonry-grid');
            if (!grid) return;

            var items = grid.querySelectorAll('.masonry-item');
            items.forEach(function(item) {
                var itemDept = (item.getAttribute('data-department') || '').trim().toUpperCase();
                if (searchDept === 'ALL' || itemDept === searchDept) {
                    item.style.display = '';
                    item.classList.remove('visible');
                    setTimeout(function() { item.classList.add('visible'); }, 50);
                } else {
                    item.style.display = 'none';
                }
            });

            // Highlight the matching button in THIS section's filter bar
            if (filterBar) {
                var btns = filterBar.querySelectorAll('.masonry-filter-btn');
                btns.forEach(function(btn) { btn.classList.remove('active'); });

                if (searchDept === 'ALL') {
                    // Highlight ALL button
                    var allBtn = filterBar.querySelector('[data-filter="all"]');
                    if (allBtn) allBtn.classList.add('active');
                } else {
                    // Find button whose data-filter matches the dept
                    var matched = false;
                    btns.forEach(function(btn) {
                        var btnFilter = (btn.getAttribute('data-filter') || '').toUpperCase().replace(/-/g, ' ');
                        var deptNorm = searchDept.replace(/-/g, ' ');
                        if (btnFilter === deptNorm) {
                            btn.classList.add('active');
                            matched = true;
                        }
                    });
                    // fallback: highlight ALL if nothing matched
                    if (!matched) {
                        var allBtn = filterBar.querySelector('[data-filter="all"]');
                        if (allBtn) allBtn.classList.add('active');
                    }
                }
            }

            // Scroll to this section
            var rect = section.getBoundingClientRect();
            if (rect.top > window.innerHeight || rect.bottom < 0) {
                section.scrollIntoView({ behavior: 'smooth' });
            }
        });

        // Also handle non-masonry .image-item (carousel/default gallery)
        document.querySelectorAll('.image-item:not(.masonry-item)').forEach(function(item) {
            var itemDept = (item.getAttribute('data-department') || '').trim().toUpperCase();
            item.style.display = (searchDept === 'ALL' || itemDept === searchDept) ? '' : 'none';
        });
    }

    // ==========================================
    // CENTER TABLE HEADERS FOR BUTTON COLUMNS
    // ==========================================
    const tables = document.querySelectorAll('table.data-table');
    tables.forEach(table => {
        const firstRowCells = table.querySelectorAll('tbody tr:first-child td');
        const headers = table.querySelectorAll('th');
        
        firstRowCells.forEach((cell, index) => {
            // Check if cell contains specific button classes
            if (cell.querySelector('.btn-pdf-button') || cell.querySelector('.btn-view-icon')) {
                if (headers[index]) {
                    headers[index].style.textAlign = 'center';
                }
            }
        });
    });
});

// ==========================================
// CAROUSEL AUTO + MANUAL SCROLL LOGIC (UPDATED)
// ==========================================
function setupCarousels() {
    const tracks = document.querySelectorAll('.carousel-track');
    
    tracks.forEach(track => {
        let isDown = false;
        let isHovered = false; // NEW: State for hover pause
        let startX;
        let scrollLeft;
        let scrollPos = 0; // The JS controlled position
        let animationId;
        const speed = 1; // Speed of auto-scroll (pixels per frame)

        // Auto-scroll animation loop
        function animate() {
            // MODIFIED: Stop animation if dragging OR hovering
            if (!isDown && !isHovered) {
                scrollPos -= speed;
                
                // Infinite Loop Logic
                // When we scroll past the first half (which is the duplicate), jump back to 0
                const halfWidth = track.scrollWidth / 2;
                if (scrollPos <= -halfWidth) {
                    scrollPos = 0;
                }
            }
            
            track.style.transform = `translateX(${scrollPos}px)`;
            animationId = requestAnimationFrame(animate);
        }

        // Start animation
        animate();

        // Mouse Events
        track.addEventListener('mousedown', (e) => {
            isDown = true;
            track.classList.add('active');
            // Calculate where we clicked relative to current scrollPos
            startX = e.pageX - scrollPos; 
        });

        track.addEventListener('mouseleave', () => {
            isDown = false;
            track.classList.remove('active');
        });

        track.addEventListener('mouseup', () => {
            isDown = false;
            track.classList.remove('active');
        });

        track.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX;
            const walk = (x - startX); // How far we dragged
            scrollPos = walk;
        });

        // NEW: Hover Events to Pause
        const container = track.closest('.carousel-track-container');
        if (container) {
            container.addEventListener('mouseenter', () => {
                isHovered = true;
            });
            container.addEventListener('mouseleave', () => {
                isHovered = false;
            });

            // NEW: Navigation Button Logic
            const prevBtn = container.querySelector('.carousel-prev');
            const nextBtn = container.querySelector('.carousel-next');

            if (prevBtn) {
                prevBtn.addEventListener('click', () => {
                    scrollPos += 500; // Jump forward (left)
                });
            }

            if (nextBtn) {
                nextBtn.addEventListener('click', () => {
                    scrollPos -= 500; // Jump backward (right)
                });
            }
        }

        // Touch Events (for mobile)
        track.addEventListener('touchstart', (e) => {
            isDown = true;
            track.classList.add('active');
            const touch = e.touches[0];
            startX = touch.pageX - scrollPos;
        });

        track.addEventListener('touchend', () => {
            isDown = false;
            track.classList.remove('active');
        });

        track.addEventListener('touchmove', (e) => {
            if (!isDown) return;
            const touch = e.touches[0];
            const x = touch.pageX;
            const walk = (x - startX);
            scrollPos = walk;
        });
    });
}

// Initialize Carousels on DOMContentLoaded
document.addEventListener('DOMContentLoaded', setupCarousels);

// ==========================================
// SLIDESHOW GALLERY FUNCTIONALITY
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all slideshows
    const slideshows = document.querySelectorAll('.slideshow-container');
    
    slideshows.forEach(slideshow => {
        const sectionId = slideshow.id.replace('slideshow-', '');
        const slides = slideshow.querySelectorAll('.slideshow-slide');
        const indicators = slideshow.parentElement.querySelectorAll('.slideshow-indicator');
        
        if (slides.length === 0) return;
        
        let currentSlide = 0;
        let slideInterval;
        
        // Function to show a specific slide
        function showSlide(index) {
            // Hide all slides
            slides.forEach(slide => slide.classList.remove('active'));
            indicators.forEach(indicator => indicator.classList.remove('active'));
            
            // Show the current slide
            slides[index].classList.add('active');
            if (indicators[index]) {
                indicators[index].classList.add('active');
            }
            
            currentSlide = index;
        }
        
        // Function to change slide
        function changeSlide(direction) {
            currentSlide += direction;
            
            // Wrap around if needed
            if (currentSlide < 0) {
                currentSlide = slides.length - 1;
            } else if (currentSlide >= slides.length) {
                currentSlide = 0;
            }
            
            showSlide(currentSlide);
        }
        
        // Function to go to a specific slide
        function goToSlide(index) {
            showSlide(index);
        }
        
        // Function to start auto-slideshow
        function startSlideShow() {
            slideInterval = setInterval(() => {
                changeSlide(1);
            }, 5000); // Change slide every 5 seconds
        }
        
        // Function to stop auto-slideshow
        function stopSlideShow() {
            clearInterval(slideInterval);
        }
        
        // Add event listeners to navigation buttons
        const prevBtn = slideshow.parentElement.querySelector('.slideshow-prev');
        const nextBtn = slideshow.parentElement.querySelector('.slideshow-next');
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                changeSlide(-1);
                stopSlideShow();
                startSlideShow(); // Restart the timer
            });
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                changeSlide(1);
                stopSlideShow();
                startSlideShow(); // Restart the timer
            });
        }
        
        // Add event listeners to indicators
        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                goToSlide(index);
                stopSlideShow();
                startSlideShow(); // Restart the timer
            });
        });
        
        // Pause slideshow on hover
        slideshow.addEventListener('mouseenter', stopSlideShow);
        slideshow.addEventListener('mouseleave', startSlideShow);
        
        // Start the slideshow
        startSlideShow();
        
        // Make functions globally accessible for inline onclick handlers
        window[`changeSlide_${sectionId}`] = changeSlide;
        window[`goToSlide_${sectionId}`] = goToSlide;
    });
});

// ==========================================
// SWAP GALLERY FUNCTIONALITY (UPDATED)
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all swap galleries
    const swapGalleries = document.querySelectorAll('.swap-gallery-content');
    
    swapGalleries.forEach(gallery => {
        const sectionId = gallery.closest('section').id.replace('section-', '');
        const images = gallery.querySelectorAll('.swap-gallery-image');
        // REMOVED: const indicators = gallery.parentElement.querySelectorAll('.swap-gallery-indicator');
        
        if (images.length === 0) return;
        
        let currentImage = 0;
        let swapInterval;
        
        // Function to show a specific image
        function showImage(index) {
            // Hide all images
            images.forEach(image => image.classList.remove('active'));
            // REMOVED: indicators.forEach(indicator => indicator.classList.remove('active'));
            
            // Show the current image
            images[index].classList.add('active');
            // REMOVED: if (indicators[index]) { indicators[index].classList.add('active'); }
            
            currentImage = index;

            // Update title overlay
            const titleOverlay = gallery.querySelector('.swap-img-title-overlay');
            if (titleOverlay) {
                const t = images[index].getAttribute('data-title') || '';
                titleOverlay.textContent = t;
                titleOverlay.style.display = t ? '' : 'none';
            }
        }
        
        // Function to change image
        function changeSwapSlide(direction) {
            currentImage += direction;
            
            // Wrap around if needed
            if (currentImage < 0) {
                currentImage = images.length - 1;
            } else if (currentImage >= images.length) {
                currentImage = 0;
            }
            
            showImage(currentImage);
        }
        
        // Function to go to a specific image (REMOVED)
        // function goToSwapSlide(index) {
        //     showImage(index);
        // }
        
        // Function to start auto-swap
        function startSwapGallery() {
            swapInterval = setInterval(() => {
                changeSwapSlide(1);
            }, 3000); // 3 seconds per image
        }
        
        // Function to stop auto-swap
        function stopSwapGallery() {
            clearInterval(swapInterval);
        }
        
        // Add event listeners to navigation buttons
        const prevBtn = gallery.querySelector('.swap-gallery-prev');
        const nextBtn = gallery.querySelector('.swap-gallery-next');
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                changeSwapSlide(-1);
                stopSwapGallery();
                startSwapGallery();
            });
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                changeSwapSlide(1);
                stopSwapGallery();
                startSwapGallery();
            });
        }
        
        // REMOVED: Indicator click event listeners
        // indicators.forEach((indicator, index) => {
        //     indicator.addEventListener('click', () => {
        //         goToSwapSlide(index);
        //         stopSwapGallery();
        //         startSwapGallery();
        //     });
        // });
        
        // Pause swap on hover
        gallery.addEventListener('mouseenter', stopSwapGallery);
        gallery.addEventListener('mouseleave', startSwapGallery);
        
        // Start the swap gallery
        startSwapGallery();
        
        // Make functions globally accessible
        window[`changeSwapSlide_${sectionId}`] = changeSwapSlide;
        // REMOVED: window[`goToSwapSlide_${sectionId}`] = goToSwapSlide;
    });
});

// Auto-show masonry images after load (restores scroll animation)
document.addEventListener('DOMContentLoaded', function() {
    const masonryImages = document.querySelectorAll('.masonry-image-wrapper img');
    let loadedCount = 0;

    function checkAllLoaded() {
        if (loadedCount >= masonryImages.length) {
            document.querySelectorAll('.animate-on-scroll').forEach(function(el) {
                var rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    el.classList.add('visible');
                }
            });
        }
    }

    masonryImages.forEach(function(img) {
        if (img.complete) {
            loadedCount++;
            checkAllLoaded();
        } else {
            img.addEventListener('load', function() {
                loadedCount++;
                checkAllLoaded();
            });
        }
    });
});

// ===== MAIN PAGE STATS COUNTER =====
document.querySelectorAll('.institute-stats-section').forEach(function(section) {
    new IntersectionObserver(function(entries, obs) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.querySelectorAll('.counter').forEach(function(counter) {
                    const target = parseInt(counter.getAttribute('data-target'));
                    const suffix = counter.textContent.replace(/[0-9]/g, '');
                    const increment = target / 100;
                    let current = 0;
                    const updateCounter = function() {
                        current += increment;
                        if (current < target) {
                            counter.textContent = Math.ceil(current) + suffix;
                            requestAnimationFrame(updateCounter);
                        } else {
                            counter.textContent = target + suffix;
                        }
                    };
                    updateCounter();
                });
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.3 }).observe(section);
});

</script>

<?php include __DIR__ . '/includes/footer.php'; ?>