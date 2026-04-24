<?php
// ============================================================
// home.php – DYNAMIC VERSION
// All content is pulled from the homepage_content MySQL table.
// ============================================================
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/header.php";

// ── Fetch all homepage sections ──────────────────────────────
$result  = mysqli_query($conn, "SELECT * FROM homepage_content");
$content = [];
while ($row = mysqli_fetch_assoc($result)) {
    $content[$row['section_name']] = $row;
}

// ── Helper: decode extra_data JSON safely ─────────────────────
function jd($str) {
    if (!$str) return [];
    $d = json_decode($str, true);
    return is_array($d) ? $d : [];
}

// ── Section shortcuts ─────────────────────────────────────────
$hero        = $content['hero']         ?? [];
$team_s      = $content['team']         ?? [];
$team_members= jd($team_s['extra_data'] ?? '');
$about       = $content['about']        ?? [];
$why         = $content['why_choose']   ?? [];
$acc_s       = $content['accreditation']?? [];
$acc_cards   = jd($acc_s['extra_data']  ?? '');
$ann_s       = $content['announcements']?? [];
$announcements = jd($ann_s['extra_data']?? '');
$stats_s     = $content['stats']        ?? [];
$stats_d     = jd($stats_s['extra_data']?? '');
$suc_s       = $content['successes']    ?? [];
$slides      = jd($suc_s['extra_data']  ?? '');
$gal_s       = $content['gallery']      ?? [];
$gallery     = jd($gal_s['extra_data']  ?? '');
$bra_s       = $content['branches']     ?? [];
$branches    = jd($bra_s['extra_data']  ?? '');
$tes_s       = $content['testimonials'] ?? [];
$testimonials= jd($tes_s['extra_data']  ?? '');
$rec_s       = $content['recruiters']   ?? [];
$recruiters  = jd($rec_s['extra_data']  ?? '');
// Double the recruiters for infinite scroll loop
$recruiters_loop = array_merge($recruiters, $recruiters);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ideal Institute of Technology</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- [Your existing <style> block goes here unchanged] -->
    <style>
        
        /* Chat Button Styles */
.chat-button-animated {
    position: fixed;
    bottom: 20px;
    right: 20px;
    cursor: pointer;
    z-index: 9999;
    background: linear-gradient(135deg, #4f7fff 0%, #6b73ff 100%);
    color: white;
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    animation: float 2.5s ease-in-out infinite, chatPulse 1.5s infinite;
    transition: transform 0.3s ease;
}

/* hover effect */
.chat-button-animated:hover {
    transform: scale(1.2) rotate(10deg);
}

/* tooltip */
.chat-button-animated .chat-tooltip {
    position: absolute;
    bottom: 90px;
    background: #333;
    color: #fff;
    padding: 6px 12px;
    border-radius: 5px;
    font-size: 12px;
    display: none;
    white-space: nowrap;
}

/* show tooltip */
.chat-button-animated:hover .chat-tooltip {
    display: block;
}

/* animations */
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

@keyframes chatPulse {
    0% { box-shadow: 0 0 0 0 rgba(79,127,255,0.7); }
    70% { box-shadow: 0 0 20px 10px rgba(79,127,255,0); }
    100% { box-shadow: 0 0 0 0 rgba(79,127,255,0); }
}

        :root {
            --primary-color: #1a3b5d;
            --accent-color: #ff7b25;
            --text-light: #ffffff;
            --text-dark: #333333;
            --bg-light: #f8f9fa;
            --nav-text: #1a3b5d;
            --secondary-color: #2c5282;
            --light-accent: #f8f0e5;
        }

        body {
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-dark);
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }

        /* Header Styles */
        header {
            background-color: rgba(255, 255, 255, 0.2);
            color: var(--nav-text);
            padding: 0.6rem 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: all 0.4s ease;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        header.scrolled {
            background-color: rgba(255, 255, 255, 0.9);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-container {
            display: flex;
            flex-direction: row;
            align-items: center;
            margin-right: 0.5rem;
        }

        .logo-image {
            margin-right: 10px;
            flex-shrink: 0;
        }

        .logo-image img {
            height: 45px;
            width: 45px;
            border-radius: 50%;
            transition: transform 0.3s ease;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
        }

        .logo-image img:hover {
            transform: scale(1.1);
        }

        .logo-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            white-space: nowrap;
        }

        .logo-text .ideal {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            line-height: 1.1;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            margin-bottom: 2px;
        }

        .logo-text .institute {
            font-size: 1.3rem;
            color: var(--accent-color);
            line-height: 1.1;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        /* Navigation Styles */
        nav {
            display: flex;
            align-items: center;
            margin-left: auto;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            margin-right: 0.5rem;
        }

        .nav-menu li {
            margin-left: 0.5rem;
            position: relative;
        }

        .nav-menu a {
            color: var(--nav-text);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.8rem;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            position: relative;
            padding-bottom: 5px;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
        }

        .nav-menu a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 3px;
            bottom: 0;
            left: 0;
            background-color: var(--accent-color);
            transition: width 0.3s ease;
        }

        .nav-menu a:hover::after {
            width: 100%;
        }

        .nav-menu a:hover {
            color: var(--accent-color);
        }

        .nav-menu .dropdown-arrow {
            margin-left: 5px;
            font-size: 0.7rem;
            transition: transform 0.3s ease;
        }

        .nav-menu li:hover .dropdown-arrow {
            transform: rotate(180deg);
        }

        /* Modern Apply Now Button */
        .nav-apply-btn {
            position: relative;
            display: inline-block;
            padding: 0.5rem 1.5rem;
            margin-left: 0.8rem;
            background: linear-gradient(45deg, #ff7b25, #ff9558);
            color: white;
            font-weight: 700;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 50px;
            overflow: hidden;
            z-index: 1;
            box-shadow: 0 5px 15px rgba(255, 123, 37, 0.4);
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }

        .nav-apply-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.7s ease;
            z-index: -1;
        }

        .nav-apply-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
            z-index: -1;
        }

        .nav-apply-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 123, 37, 0.6);
        }

        .nav-apply-btn:hover::before {
            left: 100%;
        }

        .nav-apply-btn:hover::after {
            width: 300px;
            height: 300px;
        }

        .nav-apply-btn:active {
            transform: translateY(-1px);
        }

        /* Pulse animation for button */
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 123, 37, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(255, 123, 37, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255, 123, 37, 0);
            }
        }

        .nav-apply-btn.pulse {
            animation: pulse 2s infinite;
        }

        /* Dropdown Menu Styles */
        .dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            background-color: rgba(255, 255, 255, 0.95);
            min-width: 200px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            border-radius: 4px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(20px);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 100;
        }

        .nav-menu li:hover .dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(10px);
        }

        .dropdown a {
            padding: 8px 16px;
            display: block;
            font-size: 0.9rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            color: var(--nav-text);
        }

        .dropdown a:last-child {
            border-bottom: none;
        }

        .dropdown a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 123, 37, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .dropdown a:hover::before {
            left: 100%;
        }

        .dropdown a:hover {
            background-color: rgba(255, 255, 255, 0.5);
            color: var(--accent-color);
            padding-left: 20px;
        }

        #academics-dropdown {
            max-height: none;
            overflow: visible;
        }

        /* Submenu Styles */
        .submenu-item {
            position: relative;
        }

        .submenu {
            position: absolute;
            top: 0;
            left: 100%;
            background-color: rgba(255, 255, 255, 0.95);
            min-width: 280px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            border-radius: 4px;
            opacity: 0;
            visibility: hidden;
            transform: translateX(20px);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 101;
        }

        .submenu-item:hover .submenu {
            opacity: 1;
            visibility: visible;
            transform: translateX(0);
        }

        .submenu-arrow {
            margin-left: 5px;
            font-size: 0.7rem;
            transition: transform 0.3s ease;
        }

        .submenu-item:hover .submenu-arrow {
            transform: rotate(-90deg);
        }

        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: var(--nav-text);
            font-size: 1.6rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .menu-toggle:hover {
            transform: rotate(90deg);
            color: var(--accent-color);
        }
.hero {
    position: relative;
    height: 100vh;
    width: 100%;
    overflow: hidden;
    margin: 0;
    padding: 0;
}

.hero-video {
    position: absolute;
    top: 50%;
    left: 50%;
    min-width: 100%;
    min-height: 100%;
    width: auto;
    height: auto;
    transform: translateX(-50%) translateY(-50%);
    object-fit: cover;
    z-index: -1;
}

.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height:100%;
    background: rgba(0, 0, 0, 0.4); /* Optional: Add overlay for text readability */
    display: flex;
    align-items: center;
    z-index: 1;
}


.hero-content {
    position: absolute;
    top: 75%;
    left: 80px;
    transform: translateY(-50%);
    color: white;
    text-align: left;
    max-width: 90%;
}

.hero-content h1 {
    font-size: clamp(28px, 4vw, 48px);
    margin-bottom: 10px;
    white-space: nowrap;     /* keeps heading in one line */
    overflow: hidden;
    text-overflow: ellipsis; /* prevents breaking */
}

.hero-content p {
    font-size: clamp(16px, 2vw, 22px);
}

/* Tablet */
@media (max-width: 992px) {
    .hero-content{
        left: 40px;
        top: 70%;
    }
}

/* Mobile */
@media (max-width: 600px) {
    .hero-content{
        left: 20px;
        top: 65%;
    }
}


/* Section Headers */
        .section-header {
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .section-subtitle {
            color: var(--accent-color);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3em;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        }

        .section-subtitle::before,
        .section-subtitle::after {
            content: '';
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--accent-color), transparent);
        }

        .section-title {
            font-size: 2.8rem;
            color: var(--primary-color);
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .section-divider {
            width: 80px;
            height: 4px;
            background: var(--accent-color);
            margin-left: auto;
            margin-right: auto;
            margin-bottom: 1.5rem;
            border-radius: 2px;
        }

        /* Accreditation Section */
        .accreditation-section {
            padding: 1.5rem 0;
            background-color: white;
        }

        .accreditation-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            gap: 1.5rem;
        }

        .accreditation-card {
            flex: 1;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
            color: inherit;
        }

        .accreditation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            cursor: pointer;
        }

        .accreditation-icon {
            width: 80px;
            height: 80px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .accreditation-icon img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .accreditation-content {
            flex: 1;
            text-align: left;
        }

        .blue-card {
            background-color: rgba(26, 59, 93, 0.08);
            border-left: 4px solid var(--primary-color);
        }

        .yellow-card {
            background-color: rgba(255, 123, 37, 0.08);
            border-left: 4px solid var(--accent-color);
        }

        .red-card {
            background-color: rgba(220, 53, 69, 0.08);
            border-left: 4px solid #dc3545;
        }

        .accreditation-title {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 0.3rem;
            color: var(--primary-color);
        }

        .accreditation-subtitle {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.2rem;
            font-style: italic;
        }

        .accreditation-description {
            font-size: 0.85rem;
            color: #888;
            line-height: 1.4;
        }

        /* Team Section */
        .modern-team-section {
            padding: 3rem 0;
            background: white;
        }

        .modern-team-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .modern-team-card {
            position: relative;
            cursor: pointer;
        }

        .modern-team-image-wrapper {
            height: 350px;
            width: 100%;
            overflow: hidden;
            border-radius: 8px 8px 0 0;
        }

        .modern-team-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: grayscale(0%);
            transition: all 0.5s ease;
        }

        .modern-team-card:hover .modern-team-image-wrapper img {
            transform: scale(1.1);
            filter: grayscale(100%);
        }

        .modern-team-info-box {
            background: white;
            border: 1px solid #e5e5e5;
            border-top: none;
            padding: 1.5rem;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            top: -20px;
            margin: 0 1rem;
            transition: all 0.3s ease;
        }

        .modern-team-card:hover .modern-team-info-box {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .modern-team-info-box h3 {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.3rem;
            font-family: 'Playfair Display', serif;
        }

        .modern-team-info-box .position {
            font-size: 0.75rem;
            font-weight: bold;
            color: var(--accent-color);
            text-transform: uppercase;
            margin-bottom: 0.8rem;
            letter-spacing: 0.05em;
        }

        .modern-team-info-box p {
            font-size: 0.9rem;
            color: #666;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* About Us Section */
        .about-us-section {
            padding: 3rem 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            position: relative;
        }

        .about-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            gap: 3rem;
            align-items: center;
        }

        .about-content {
            flex: 1;
        }

        .about-image {
            flex: 1;
            position: relative;
        }

        .about-image img {
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            transition: transform 0.5s ease;
        }

        .about-image:hover img {
            transform: scale(1.02);
        }

        .about-image::before {
            content: '';
            position: absolute;
            top: -20px;
            right: -20px;
            width: 100px;
            height: 100px;
            background: var(--accent-color);
            border-radius: 50%;
            z-index: -1;
            opacity: 0.8;
        }

        .about-text {
            margin-bottom: 2rem;
            line-height: 1.8;
            color: #555;
            font-size: 1.05rem;
        }

        .about-features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin: 2rem 0;
        }

        .about-feature-box {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            padding: 1.5rem 1rem;
            border-radius: 10px;
            text-align: center;
            color: white;
            box-shadow: 0 5px 15px rgba(26, 59, 93, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .about-feature-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(26, 59, 93, 0.3);
        }

        .about-feature-box i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .about-feature-box h4 {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }

        .about-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .read-more-btn {
            background: linear-gradient(135deg, #ff7b25, #ff9500);
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 123, 37, 0.3);
        }

        .read-more-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 123, 37, 0.4);
        }

        .helpline-info {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .helpline-numbers {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .helpline-number {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.1rem;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.5);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            border: 1px solid rgba(26, 59, 93, 0.1);
        }

        .helpline-number:hover {
            color: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            background: white;
            border-color: var(--accent-color);
        }

        .helpline-number i {
            color: var(--accent-color);
            font-size: 1.2rem;
            transition: color 0.3s ease;
        }

        .helpline-number:hover i {
            color: var(--primary-color);
        }

        .helpline-label {
            color: #666;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Why Choose Us Section */
        .why-choose-section {
            padding: 3rem 0;
            background: white;
        }

        .why-choose-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            gap: 3rem;
            align-items: center;
        }

        .why-choose-content {
            flex: 1;
        }

        .why-choose-image {
            flex: 1;
        }

        .why-choose-image img {
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .naac-badge {
            text-align: center;
            margin-bottom: 3rem;
        }

        .naac-badge h2 {
            font-size: 2.5rem;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
            font-family: 'Playfair Display', serif;
        }

        .naac-badge p {
            font-size: 1.2rem;
            color: var(--primary-color);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-top: 2rem;
        }

        .feature-item {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        .feature-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .feature-content h3 {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .feature-content p {
            color: #666;
            font-size: 0.95rem;
        }
        
        .view-more-btn {
            display: inline-block;
            padding: 0.8rem 2rem;
            background: linear-gradient(45deg, #ff7b25, #ff9500);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: background 0.3s ease, transform 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 123, 37, 0.3);
        }

        .view-more-btn:hover {
            background: linear-gradient(45deg, #ff9500, #ffb347);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(255, 123, 37, 0.4);
        }

        /* Successes Section (Slider) */
        .successes-section {
            padding: 3rem 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #ffffff 100%);
        }

        .successes-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .successes-slider-container {
            max-width: 900px;
            margin: 3rem auto;
            position: relative;
        }

        .successes-slider-box {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
            border: 3px solid #2c3e50;
            overflow: hidden;
        }

        .successes-slider {
            position: relative;
            width: 100%;
            height: 400px;
            overflow: hidden;
            border-radius: 20px;
        }

        .success-slide {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }

        .success-slide.active {
            opacity: 1;
        }

        .success-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 20px;
        }

        .slider-dots {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 1.5rem;
        }

        .slider-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #bdc3c7;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .slider-dot.active {
            background: linear-gradient(135deg, #ff7b25, #ff9500);
            width: 35px;
            border-radius: 6px;
        }

        /* Distincts Section */
        .distincts-section {
            padding: 3rem 0;
            background: white;
            position: relative;
            overflow: hidden;
        }

        .distincts-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 3rem;
            align-items: stretch;
        }

        .distincts-grid-left {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(2, 1fr);
            gap: 1.5rem;
            height: 100%;
        }

        .distinct-box {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            background: #f8f9fa;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(26, 59, 93, 0.1);
            text-decoration: none;
            color: inherit;
        }

        .distinct-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .distinct-icon-large {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
            transition: transform 0.3s;
        }

        .distinct-title-lg {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-family: 'Playfair Display', serif;
        }

        .distinct-desc-sm {
            font-size: 0.9rem;
            color: #666;
            transition: opacity 0.3s;
        }

        .distinct-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(26, 59, 93, 0.95);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 10;
        }

        .distinct-box:hover .distinct-overlay {
            opacity: 1;
        }
        
        .distinct-box:hover .distinct-desc-sm {
            opacity: 0.2;
        }

        .click-here-text {
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            font-family: 'Playfair Display', serif;
            transform: translateY(20px);
            transition: transform 0.4s ease;
        }

        .click-here-icon {
            color: var(--accent-color);
            font-size: 2rem;
            transform: scale(0);
            transition: transform 0.4s ease 0.1s;
        }

        .distinct-box:hover .click-here-text {
            transform: translateY(0);
        }

        .distinct-box:hover .click-here-icon {
            transform: scale(1);
        }

        .announcements-list-box {
            width: 100%;
            text-align: left;
            margin-top: 1rem;
            font-size: 0.85rem;
        }
        
        .announcement-mini {
            padding: 0.5rem;
            background: white;
            margin-bottom: 0.5rem;
            border-radius: 5px;
            border-left: 3px solid var(--accent-color);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .contact-form-wrapper {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 20px 50px rgba(26, 59, 93, 0.2);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 100%;
        }

        .contact-form-wrapper::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .contact-form-wrapper h3 {
            color: white;
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .contact-form-wrapper p {
            color: rgba(255,255,255,0.8);
            text-align: center;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .contact-form-wrapper .form-group {
            margin-bottom: 1.2rem;
        }

        .contact-form-wrapper .form-group input,
        .contact-form-wrapper .form-group select,
        .contact-form-wrapper .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: 'Poppins', sans-serif;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .contact-form-wrapper .form-group input::placeholder,
        .contact-form-wrapper .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .contact-form-wrapper .form-group select option {
            background: var(--primary-color);
            color: white;
        }

        .contact-form-wrapper .form-group input:focus,
        .contact-form-wrapper .form-group select:focus,
        .contact-form-wrapper .form-group textarea:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.25);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .contact-form-wrapper .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .contact-form-wrapper .submit-btn {
            display: block;
            width: 100%;
            padding: 1rem;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 123, 37, 0.3);
            margin-top: 1rem;
        }

        .contact-form-wrapper .submit-btn:hover {
            background: #ff9558;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(255, 123, 37, 0.4);
        }

        /* Branches Section */
        .branches-section {
            padding: 3rem 0;
            background: #f0f2f5;
        }

        .branches-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            position: relative;
            z-index: 1;
        }

        .branches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .branch-card {
            position: relative;
            height: 400px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.4s ease, box-shadow 0.4s ease;
        }

        .branch-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .branch-bg-image {
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            transition: transform 0.6s ease;
        }

        .branch-card:hover .branch-bg-image {
            transform: scale(1.1);
        }

        .branch-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.9) 100%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 2rem;
            box-sizing: border-box;
        }

        .branch-content {
            transform: translateY(100px);
            transition: transform 0.5s cubic-bezier(0.19, 1, 0.22, 1);
            text-align: left;
            z-index: 2;
        }

        .branch-card:hover .branch-content {
            transform: translateY(0);
        }

        .branch-category {
            color: var(--accent-color);
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 0.5rem;
            display: block;
            opacity: 0.9;
        }

        .branch-name {
            color: white;
            font-size: 2rem;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            margin-bottom: 0;
            line-height: 1.2;
        }

        .branch-description {
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: all 0.5s ease 0.1s;
            color: rgba(255,255,255,0.8);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .branch-card:hover .branch-description {
            max-height: 150px;
            opacity: 1;
            margin-bottom: 1.5rem;
        }

        .branch-btn-wrapper {
            max-height: 0;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.4s ease 0.2s;
        }

        .branch-card:hover .branch-btn-wrapper {
            max-height: 50px;
            opacity: 1;
            transform: translateY(0);
        }

        .branch-view-btn {
            display: inline-block;
            padding: 0.8rem 2rem;
            background-color: var(--accent-color);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: background 0.3s ease;
        }

        .branch-view-btn:hover {
            background-color: #fff;
            color: var(--accent-color);
        }

        /* Institute Stats Section */
        .institute-stats-section {
            padding: 3rem 0;
            background: white;
        }

        .institute-stats-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            gap: 3rem;
            align-items: center;
        }

        .stats-content {
            flex: 1;
        }

        .stats-video {
            flex: 1;
            position: relative;
        }

        .stats-video video {
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .stats-numbers {
            display: flex;
            gap: 2rem;
            margin-top: 2rem;
        }

        .stat-box {
            flex: 1;
            text-align: center;
            padding: 1.5rem;
            background: linear-gradient(135deg, rgba(26, 59, 93, 0.05), rgba(44, 82, 130, 0.05));
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-percentage {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
            font-family: 'Playfair Display', serif;
        }
        
        .counter {
            display: inline-block;
        }

        .stat-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Recruiters Section */
        .recruiters-section {
            padding: 3rem 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .recruiters-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .recruiters-slider {
            position: relative;
            overflow: hidden;
            padding: 2rem 0;
        }

        .recruiters-track {
            display: flex;
            animation: scroll 30s linear infinite;
        }

        @keyframes scroll {
            0% {
                transform: translateX(0);
            }
            100% {
                transform: translateX(-50%);
            }
        }

        .recruiter-logo {
            flex: 0 0 auto;
            width: 300px;
            height: 140px;
            margin: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .recruiter-logo:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .recruiter-logo img {
            max-width: 85%;
            max-height: 85%;
            object-fit: contain;
        }

        /* Testimonials Section */
        .testimonials-section {
            padding: 4rem 0;
            background: linear-gradient(135deg, #fdfbf7 0%, #ffffff 100%);
            position: relative;
            overflow: hidden;
            color: var(--primary-color);
        }
        
        .testimonials-section::before {
            content: '';
            position: absolute;
            top: -10%;
            left: -5%;
            width: 300px;
            height: 300px;
            background: rgba(255, 123, 37, 0.05);
            border-radius: 50%;
            z-index: 0;
        }
        
        .testimonials-section::after {
            content: '';
            position: absolute;
            bottom: 10%;
            right: -5%;
            width: 400px;
            height: 400px;
            border: 40px solid rgba(26, 59, 93, 0.02);
            border-radius: 50%;
            z-index: 0;
        }

        .testimonials-section .section-title {
            color: var(--primary-color);
            position: relative;
            z-index: 2;
        }
        
        .testimonials-section .section-subtitle {
            color: var(--accent-color);
        }

        .testimonials-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 1rem;
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 450px;
        }

        .testimonial-slider-wrapper {
            width: 100%;
            position: relative;
            text-align: center;
        }

        .testimonial-slide {
            display: none;
            flex-direction: column;
            align-items: center;
            animation: fadeEffect 0.8s ease;
        }

        .testimonial-slide.active {
            display: flex;
        }

        @keyframes fadeEffect {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }

        .slide-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 20px;
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            z-index: 5;
        }

        .slide-quote-icon {
            font-size: 2.5rem;
            color: rgba(255, 123, 37, 0.2);
            margin-bottom: 10px;
            font-family: 'Playfair Display', serif;
        }

        .slide-content {
            font-size: 1.25rem;
            line-height: 1.8;
            color: #555;
            font-style: italic;
            margin-bottom: 20px;
            max-width: 700px;
            position: relative;
            z-index: 5;
        }

        .slide-author {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .slide-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.2rem;
        }

        .slide-role {
            font-size: 0.9rem;
            color: var(--accent-color);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .slide-stars {
            color: #FFD700;
            font-size: 1.2rem;
        }

        .slider-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            color: var(--primary-color);
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            z-index: 10;
        }

        .slider-nav-btn:hover {
            background: var(--accent-color);
            color: white;
            transform: translateY(-50%) scale(1.1);
        }

        .prev-btn {
            left: -60px;
        }

        .next-btn {
            right: -60px;
        }

        .slider-dots {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(26, 59, 93, 0.3);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .dot.active {
            background: var(--accent-color);
            transform: scale(1.3);
        }

        /* Campus Gallery Section */
        .campus-gallery-section {
            padding: 3rem 0;
            background: white;
        }

        .campus-gallery-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .campus-gallery-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-auto-rows: 250px;
            gap: 1rem;
        }

        .campus-gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 15px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.5s ease;
            cursor: pointer;
        }

        .campus-gallery-item:nth-child(1) {
            grid-column: span 2;
            grid-row: span 2;
        }

        .campus-gallery-item:nth-child(2) {
            grid-column: span 2;
        }

        .campus-gallery-item:nth-child(5) {
            grid-row: span 2;
        }

        .campus-gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.7s ease;
        }

        .campus-gallery-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            z-index: 10;
        }

        .campus-gallery-item:hover img {
            transform: scale(1.1);
        }

        .campus-gallery-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.7) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 1.5rem;
        }

        .campus-gallery-item:hover .campus-gallery-overlay {
            opacity: 1;
        }

        .campus-gallery-title {
            color: white;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-family: 'Playfair Display', serif;
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        .campus-gallery-item:hover .campus-gallery-title {
            transform: translateY(0);
        }

        .campus-gallery-description {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
            transform: translateY(20px);
            transition: transform 0.3s ease 0.1s;
        }

        .campus-gallery-item:hover .campus-gallery-description {
            transform: translateY(0);
        }

        .campus-gallery-icon {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 1.2rem;
            opacity: 0;
            transform: scale(0.5);
            transition: all 0.3s ease;
        }

        .campus-gallery-item:hover .campus-gallery-icon {
            opacity: 1;
            transform: scale(1);
        }

        /* Modern Footer */
        .modern-footer {
            background-color: var(--primary-color);
            color: white;
            padding: 5rem 0 0;
            border-top: 4px solid var(--accent-color);
        }

        .modern-footer-grid {
            display: grid;
            grid-template-columns: 4fr 2fr 3fr 3fr;
            gap: 2.5rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem 3rem;
        }

        .modern-footer-logo {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
        }

        .modern-footer-logo-box {
            height: 40px;
            width: 40px;
            background: white;
            color: var(--primary-color);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.3rem;
        }

        .modern-footer-logo-text {
            font-size: 1.3rem;
            font-weight: bold;
            font-family: 'Playfair Display', serif;
        }

        .modern-footer h4 {
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            color: var(--accent-color);
            font-weight: bold;
            font-family: 'Playfair Display', serif;
        }

        .modern-footer p, .modern-footer a {
            color: #aaa;
            font-size: 0.9rem;
            line-height: 1.8;
            text-decoration: none;
        }

        .modern-footer a:hover {
            color: white;
        }

        .modern-footer-links {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }

        .modern-footer-links a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .modern-footer-links a:hover {
            padding-left: 0.5rem;
        }

        .modern-footer-contact {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .modern-footer-contact-item {
            display: flex;
            gap: 0.8rem;
            align-items: flex-start;
        }

        .modern-footer-contact-item i {
            color: var(--accent-color);
            margin-top: 0.2rem;
        }

        .modern-footer-map {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 0.5rem;
            height: 200px;
        }

        .modern-footer-map iframe {
            width: 100%;
            height: 100%;
            border-radius: 4px;
        }

        .modern-footer-bottom {
            background: rgba(0, 0, 0, 0.3);
            padding: 1.5rem 0;
            text-align: center;
            font-size: 0.85rem;
            color: #888;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: var(--accent-color);
            transform: translateY(-3px);
        }

        /* --- SCROLL ANIMATIONS --- */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(40px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
            will-change: opacity, transform;
        }

        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Staggered Delays */
        .modern-team-grid .animate-on-scroll:nth-child(1) { transition-delay: 0.1s; }
        .modern-team-grid .animate-on-scroll:nth-child(2) { transition-delay: 0.2s; }
        .modern-team-grid .animate-on-scroll:nth-child(3) { transition-delay: 0.3s; }
        .modern-team-grid .animate-on-scroll:nth-child(4) { transition-delay: 0.4s; }

        .distincts-grid-left .animate-on-scroll:nth-child(1) { transition-delay: 0.1s; }
        .distincts-grid-left .animate-on-scroll:nth-child(2) { transition-delay: 0.2s; }
        .distincts-grid-left .animate-on-scroll:nth-child(3) { transition-delay: 0.3s; }
        .distincts-grid-left .animate-on-scroll:nth-child(4) { transition-delay: 0.4s; }

        .branches-grid .animate-on-scroll:nth-child(1) { transition-delay: 0.1s; }
        .branches-grid .animate-on-scroll:nth-child(2) { transition-delay: 0.2s; }
        .branches-grid .animate-on-scroll:nth-child(3) { transition-delay: 0.3s; }
        .branches-grid .animate-on-scroll:nth-child(4) { transition-delay: 0.4s; }
        .branches-grid .animate-on-scroll:nth-child(5) { transition-delay: 0.5s; }
        .branches-grid .animate-on-scroll:nth-child(6) { transition-delay: 0.6s; }
        .branches-grid .animate-on-scroll:nth-child(7) { transition-delay: 0.7s; }

        .accreditation-container .animate-on-scroll:nth-child(1) { transition-delay: 0.1s; }
        .accreditation-container .animate-on-scroll:nth-child(2) { transition-delay: 0.2s; }
        .accreditation-container .animate-on-scroll:nth-child(3) { transition-delay: 0.3s; }

        .campus-gallery-grid .animate-on-scroll:nth-child(1) { transition-delay: 0.1s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(2) { transition-delay: 0.2s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(3) { transition-delay: 0.3s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(4) { transition-delay: 0.4s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(5) { transition-delay: 0.5s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(6) { transition-delay: 0.6s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(7) { transition-delay: 0.7s; }
        .campus-gallery-grid .animate-on-scroll:nth-child(8) { transition-delay: 0.8s; }

        .stats-numbers .animate-on-scroll:nth-child(1) { transition-delay: 0.1s; }
        .stats-numbers .animate-on-scroll:nth-child(2) { transition-delay: 0.2s; }

/* Lightbox Styles */
        .lightbox {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .lightbox.active {
            display: flex;
            opacity: 1;
        }

        .lightbox-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
            animation: zoomIn 0.3s ease;
        }

        @keyframes zoomIn {
            from {
                transform: scale(0.5);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity:1;
            }
        }

        .lightbox-content img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 5px;
        }

        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 20px;
            color: white;
            font-size: 30px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .lightbox-close:hover {
            transform: rotate(90deg);
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .about-container,
            .contact-container,
            .institute-stats-container,
            .why-choose-container {
                flex-direction: column;
                gap: 2rem;
            }
            
            .distincts-wrapper {
                grid-template-columns: 1fr;
            }

            .campus-gallery-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .campus-gallery-item:nth-child(1) {
                grid-column: span 2;
                grid-row: span 1;
            }
            
            .campus-gallery-item:nth-child(2) {
                grid-column: span 1;
            }
            
            .campus-gallery-item:nth-child(5) {
                grid-row: span 1;
            }
        }
        
        @media (max-width: 768px) {
            header {
                background-color: rgba(255, 255, 255, 0.9);
            }

            .menu-toggle {
                display: block;
            }

            .nav-menu {
                position: fixed;
                top: 70px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 70px);
                background-color: #ffffff;
                flex-direction: column;
                align-items: center;
                justify-content: flex-start;
                padding-top: 2rem;
                transition: left 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                overflow-y: auto;
            }

            .nav-menu.active {
                left: 0;
            }

            .nav-menu li {
                margin: 1rem 0;
                width: 100%;
                text-align: center;
                opacity: 0;
                transform: translateY(20px);
                animation: fadeInUp 0.5s ease forwards;
            }
            
            .distincts-grid-left {
                grid-template-columns: 1fr;
            }

            .modern-team-grid {
                grid-template-columns: 1fr;
            }
            
            .campus-gallery-grid {
                grid-template-columns: 1fr;
            }
            
            .campus-gallery-item:nth-child(1),
            .campus-gallery-item:nth-child(2),
            .campus-gallery-item:nth-child(5) {
                grid-column: span 1;
                grid-row: span 1;
            }
            
            .modern-footer-grid {
                grid-template-columns: 1fr;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-subtitle {
                font-size: 1.2rem;
                max-width: 90%;
            }

            .about-features-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .about-footer {
                flex-direction: column;
                align-items: flex-start;
            }

            .helpline-info {
                align-items: flex-start;
                margin-top: 1rem;
            }

            .helpline-numbers {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .successes-slider {
                height: 300px;
            }

            .successes-slider-box {
                padding: 1rem;
            }
        }
    /* ===== PASTE YOUR ENTIRE ORIGINAL <style> BLOCK HERE ===== */
    /* (Keeping it identical – no design changes at all)          */
    </style>
</head>
<body>

    <!-- ── HERO ──────────────────────────────────────────────── -->
    <section class="hero">
        <video autoplay muted loop class="hero-video" id="heroVideo">
            <source src="/college_website/uploads/videos/videoportal.mp4" type="video/mp4">
            Your browser does not support video tag.
        </video>
        <div class="hero-overlay">
            <div class="hero-content">
                <h1 class="hero-title">
                    <span class="welcome-text">Welcome</span> to
                    <?= htmlspecialchars($hero['title'] ?? 'Ideal Institute of Technology') ?>
                </h1>
                <p class="hero-subtitle">
                    <?= htmlspecialchars($hero['description'] ?? 'Empowering students with knowledge, skills, and values to excel in a global society.') ?>
                </p>
            </div>
        </div>
    </section>

    <!-- ── ACCREDITATION ─────────────────────────────────────── -->
    <section class="accreditation-section">
        <div class="accreditation-container">
            <?php foreach ($acc_cards as $card): ?>
            <a href="<?= htmlspecialchars($card['link'] ?? '#') ?>"
               class="accreditation-card <?= htmlspecialchars($card['card_class'] ?? 'blue-card') ?> animate-on-scroll">
                <div class="accreditation-icon">
                    <img src="<?= htmlspecialchars($card['image'] ?? '') ?>"
                         alt="<?= htmlspecialchars($card['title'] ?? '') ?>">
                </div>
                <div class="accreditation-content">
                    <h3 class="accreditation-title"><?= htmlspecialchars($card['title'] ?? '') ?></h3>
                    <?php if (!empty($card['subtitle'])): ?>
                    <h3 class="accreditation-title"><?= htmlspecialchars($card['subtitle']) ?></h3>
                    <?php endif; ?>
                    <p class="accreditation-description"><?= htmlspecialchars($card['description'] ?? '') ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── TEAM ──────────────────────────────────────────────── -->
    <section class="modern-team-section">
        <div class="section-header animate-on-scroll">
            <div class="section-subtitle">Leadership</div>
            <h2 class="section-title">
                <?= htmlspecialchars($team_s['title'] ?? 'Meet Our Team') ?>
            </h2>
            <div class="section-divider"></div>
        </div>

        <div class="modern-team-grid">
            <?php foreach ($team_members as $member): ?>
            <div class="modern-team-card animate-on-scroll">
                <div class="modern-team-image-wrapper">
                    <img src="<?= htmlspecialchars($member['image'] ?? '') ?>"
                         alt="<?= htmlspecialchars($member['name'] ?? '') ?>">
                </div>
                <div class="modern-team-info-box">
                    <h3><?= htmlspecialchars($member['name'] ?? '') ?></h3>
                    <div class="position"><?= htmlspecialchars($member['position'] ?? '') ?></div>
                    <p><?= htmlspecialchars($member['description'] ?? '') ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── ABOUT US ───────────────────────────────────────────── -->
    <section class="about-us-section" id="about">
        <div class="about-container">
            <div class="about-content">
                <div class="section-header animate-on-scroll">
                    <div class="section-subtitle">About Us</div>
                    <h2 class="section-title">
                        <?= htmlspecialchars($about['title'] ?? 'IDEAL INSTITUTE OF TECHNOLOGY') ?>
                    </h2>
                    <div class="section-divider"></div>
                </div>
                <!-- description allows safe HTML (br tags) from DB -->
                <div class="about-text animate-on-scroll">
                    <?= $about['description'] ?? '' ?>
                </div>
                <div class="about-features-grid">
                    <div class="about-feature-box"><i class="fas fa-graduation-cap"></i><h4>BEST EDUCATION</h4></div>
                    <div class="about-feature-box"><i class="fas fa-chalkboard-teacher"></i><h4>BEST FACULTY</h4></div>
                    <div class="about-feature-box"><i class="fas fa-briefcase"></i><h4>BEST PLACEMENTS</h4></div>
                    <div class="about-feature-box"><i class="fas fa-tree"></i><h4>BEST ENVIRONMENT</h4></div>
                </div>
                <div class="about-footer animate-on-scroll">
                    <a href="vision.html" class="read-more-btn">Read More</a>
                    <div class="helpline-info">
                        <div class="helpline-numbers">
                            <a href="tel:08842363345" class="helpline-number">
                                <i class="fas fa-phone-alt"></i><span>0884-2363345</span>
                            </a>
                            <a href="tel:9121214421" class="helpline-number">
                                <i class="fas fa-mobile-alt"></i><span>9121214421</span>
                            </a>
                        </div>
                        <div class="helpline-label">(24/7) Helpline</div>
                    </div>
                </div>
            </div>
            <div class="about-image animate-on-scroll">
                <img src="../assets/images/Home images/ideal_logo.jpg" alt="Ideal Institute of Technology">
            </div>
        </div>
    </section>

    <!-- ── WHY CHOOSE US ──────────────────────────────────────── -->
    <section class="why-choose-section">
        <div class="why-choose-container">
            <div class="why-choose-content">
                <div class="section-header animate-on-scroll">
                    <div class="section-subtitle">Excellence</div>
                    <h2 class="section-title">
                        <?= htmlspecialchars($why['title'] ?? 'Why Choose Us!') ?>
                    </h2>
                    <div class="section-divider"></div>
                </div>
                <div class="naac-badge"><h2>Achieved NAAC A+</h2></div>
                <div class="naac-description">
                    <p><?= htmlspecialchars($why['description'] ?? '') ?></p>
                </div>
                <div style="text-align:center;">
                    <a href="naac.html" class="view-more-btn">View More</a>
                </div>
            </div>
            <div class="why-choose-image">
                <img src="../assets/images/Home images/NAAC A+ (1).png" alt="NAAC A+ Accreditation">
            </div>
        </div>
    </section>

    <!-- ── SUCCESSES SLIDER ───────────────────────────────────── -->
    <section class="successes-section">
        <div class="successes-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Achievements</div>
                <h2 class="section-title">
                    <?= htmlspecialchars($suc_s['title'] ?? 'Our Successes') ?>
                </h2>
                <div class="section-divider"></div>
            </div>
            <div class="successes-slider-container">
                <div class="successes-slider-box">
                    <div class="successes-slider">
                        <?php foreach ($slides as $i => $sl): ?>
                        <div class="success-slide <?= $i === 0 ? 'active' : '' ?>">
                            <img src="<?= htmlspecialchars($sl['image'] ?? '') ?>"
                                 alt="<?= htmlspecialchars($sl['alt'] ?? '') ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="slider-dots">
                        <?php foreach ($slides as $i => $sl): ?>
                        <span class="slider-dot <?= $i === 0 ? 'active' : '' ?>"
                              onclick="changeSlide(<?= $i ?>)"></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── DISTINCTS (contact form + announcements) ───────────── -->
    <section class="distincts-section" id="distincts">
        <div class="section-header animate-on-scroll">
            <div class="section-subtitle">Services</div>
            <h2 class="section-title">DISTINCTS</h2>
            <div class="section-divider"></div>
        </div>
        <div class="distincts-wrapper">
            <div class="distincts-grid-left">
                <!-- Static service boxes (design unchanged) -->
                <a href="https://onlinesbi.sbi.bank.in/sbicollect/icollecthome.htm" class="distinct-box animate-on-scroll">
                    <div class="distinct-icon-large"><i class="fas fa-credit-card"></i></div>
                    <h3 class="distinct-title-lg">Online Fee Payment</h3>
                    <p class="distinct-desc-sm">Manage your fee payments about college.</p>
                    <div class="distinct-overlay">
                        <div class="click-here-text">Click Here</div>
                        <i class="fas fa-arrow-right click-here-icon"></i>
                    </div>
                </a>
                <a href="https://sis.idealtech.edu.in/" class="distinct-box animate-on-scroll">
                    <div class="distinct-icon-large"><i class="fas fa-chart-line"></i></div>
                    <h3 class="distinct-title-lg">Results</h3>
                    <p class="distinct-desc-sm">Track academic performance</p>
                    <div class="distinct-overlay">
                        <div class="click-here-text">Click Here</div>
                        <i class="fas fa-arrow-right click-here-icon"></i>
                    </div>
                </a>
                <a href="e-brochure.html" class="distinct-box animate-on-scroll">
                    <div class="distinct-icon-large"><i class="fas fa-book-open"></i></div>
                    <h3 class="distinct-title-lg">E-Brochure</h3>
                    <p class="distinct-desc-sm">About college and its activities.</p>
                    <div class="distinct-overlay">
                        <div class="click-here-text">Click Here</div>
                        <i class="fas fa-download click-here-icon"></i>
                    </div>
                </a>

                <!-- ── DYNAMIC ANNOUNCEMENTS ── -->
                <a href="#announcements.html" class="distinct-box animate-on-scroll"
                   style="justify-content:flex-start;padding-top:2rem;">
                    <div class="distinct-icon-large" style="margin-bottom:.5rem;">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h3 class="distinct-title-lg" style="font-size:1.2rem;margin-bottom:1rem;">Announcements</h3>
                    <div class="announcements-list-box">
                        <?php foreach ($announcements as $ann): ?>
                        <div class="announcement-mini">
                            <?= htmlspecialchars($ann['text'] ?? '') ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </a>
            </div>

            <!-- Contact Form (static – sends to send_feedback.php) -->
            <div class="contact-form-wrapper animate-on-scroll">
                <h3>Let's get in touch</h3>
                <p>Have questions? Send us a message.</p>
                <form action="send_feedback.php" method="POST">
                    <div class="form-group"><input type="text" name="name" placeholder="YOUR NAME." required></div>
                    <div class="form-group"><input type="email" name="email" placeholder="YOUR EMAIL." required></div>
                    <div class="form-group"><input type="tel" name="mobile" placeholder="YOUR MOBILE No." required></div>
                    <div class="form-group">
                        <select name="branch" required>
                            <option value="" disabled selected>Select a branch.</option>
                            <option value="CSE">Computer Science and Engineering</option>
                            <option value="AIML">AI &amp; ML</option>
                            <option value="CS">Computer Science</option>
                            <option value="ECE">Electronics &amp; Communication Engineering</option>
                            <option value="ME">Mechanical Engineering</option>
                            <option value="EEE">Electrical &amp; Electronics Engineering</option>
                        </select>
                    </div>
                    <div class="form-group"><textarea name="message" placeholder="Leave a message here" required></textarea></div>
                    <button type="submit" class="submit-btn">Submit</button>
                </form>
            </div>
        </div>
    </section>

    <!-- ── CAMPUS GALLERY ─────────────────────────────────────── -->
    <section class="campus-gallery-section">
        <div class="campus-gallery-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Campus Life</div>
                <h2 class="section-title">
                    <?= htmlspecialchars($gal_s['title'] ?? 'Campus Gallery') ?>
                </h2>
                <div class="section-divider"></div>
            </div>
            <div class="campus-gallery-grid">
                <?php foreach ($gallery as $img): ?>
                <div class="campus-gallery-item animate-on-scroll"
                     data-category="<?= htmlspecialchars($img['category'] ?? '') ?>">
                    <img src="<?= htmlspecialchars($img['image'] ?? '') ?>"
                         alt="<?= htmlspecialchars($img['title'] ?? '') ?>">
                    <div class="campus-gallery-overlay">
                        <h3 class="campus-gallery-title"><?= htmlspecialchars($img['title'] ?? '') ?></h3>
                        <p class="campus-gallery-description"><?= htmlspecialchars($img['description'] ?? '') ?></p>
                    </div>
                    <div class="campus-gallery-icon"><i class="fas fa-search-plus"></i></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── BRANCHES ───────────────────────────────────────────── -->
    <section class="branches-section">
        <div class="branches-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Academic Programs</div>
                <h2 class="section-title">
                    <?= htmlspecialchars($bra_s['title'] ?? 'OUR BRANCHES') ?>
                </h2>
                <div class="section-divider"></div>
            </div>
            <div class="branches-grid">
                <?php foreach ($branches as $branch): ?>
                <div class="branch-card animate-on-scroll">
                    <div class="branch-bg-image"
                         style="background-image:url('<?= htmlspecialchars($branch['image'] ?? '') ?>')"></div>
                    <div class="branch-overlay">
                        <div class="branch-content">
                            <span class="branch-category"><?= htmlspecialchars($branch['category'] ?? '') ?></span>
                            <h3 class="branch-name"><?= htmlspecialchars($branch['name'] ?? '') ?></h3>
                            <p class="branch-description"><?= htmlspecialchars($branch['description'] ?? '') ?></p>
                            <div class="branch-btn-wrapper">
                                <a href="<?= htmlspecialchars($branch['link'] ?? '#') ?>"
                                   class="branch-view-btn">View More</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── STATS ──────────────────────────────────────────────── -->
    <section class="institute-stats-section">
        <div class="institute-stats-container">
            <div class="stats-content">
                <div class="section-header animate-on-scroll">
                    <div class="section-subtitle">Excellence</div>
                    <h2 class="section-title">
                        <?= htmlspecialchars($stats_s['title'] ?? 'IDEAL INSTITUTE OF TECHNOLOGY') ?>
                    </h2>
                    <div class="section-divider"></div>
                </div>
                <div class="stats-numbers">
                    <div class="stat-box animate-on-scroll">
                        <div class="stat-percentage counter"
                             data-target="<?= (int)($stats_d['succeed_students'] ?? 94) ?>">0%</div>
                        <div class="stat-label">Succeed Students</div>
                    </div>
                    <div class="stat-box animate-on-scroll">
                        <div class="stat-percentage counter"
                             data-target="<?= (int)($stats_d['placements'] ?? 83) ?>">0%</div>
                        <div class="stat-label">Placements</div>
                    </div>
                </div>
            </div>
            <div class="stats-video">
                <video autoplay muted loop>
                    <source src="../assets/video/videoportal.mp4" type="video/mp4">
                </video>
            </div>
        </div>
    </section>

    <!-- ── RECRUITERS ─────────────────────────────────────────── -->
    <section class="recruiters-section">
        <div class="recruiters-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Partnerships</div>
                <h2 class="section-title">
                    <?= htmlspecialchars($rec_s['title'] ?? 'Our Recruiters') ?>
                </h2>
                <div class="section-divider"></div>
            </div>
            <div class="recruiters-slider">
                <div class="recruiters-track">
                    <?php foreach ($recruiters_loop as $rec): ?>
                    <div class="recruiter-logo">
                        <img src="<?= htmlspecialchars($rec['logo'] ?? '') ?>"
                             alt="<?= htmlspecialchars($rec['name'] ?? '') ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ── TESTIMONIALS ───────────────────────────────────────── -->
    <section class="testimonials-section">
        <div class="section-header animate-on-scroll">
            <div class="section-subtitle">Testimonials</div>
            <h2 class="section-title">
                <?= htmlspecialchars($tes_s['title'] ?? 'What Our Students Say!') ?>
            </h2>
            <div class="section-divider"></div>
        </div>
        <div class="testimonials-container">
            <button class="slider-nav-btn prev-btn" onclick="plusTestimonials(-1)">
                <i class="fas fa-chevron-left"></i>
            </button>
            <div class="testimonial-slider-wrapper">
                <?php foreach ($testimonials as $i => $t): ?>
                <div class="testimonial-slide <?= $i === 0 ? 'active' : '' ?>">
                    <img src="<?= htmlspecialchars($t['avatar'] ?? '') ?>"
                         alt="<?= htmlspecialchars($t['name'] ?? '') ?>" class="slide-avatar">
                    <div class="slide-quote-icon"><i class="fas fa-quote-left"></i></div>
                    <p class="slide-content">"<?= htmlspecialchars($t['content'] ?? '') ?>"</p>
                    <div class="slide-author">
                        <h3 class="slide-name"><?= htmlspecialchars($t['name'] ?? '') ?></h3>
                        <span class="slide-role"><?= htmlspecialchars($t['role'] ?? '') ?></span>
                        <div class="slide-stars">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                            <i class="fas fa-star<?= $s > ($t['stars'] ?? 5) ? '-half-alt' : '' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="slider-dots">
                    <?php foreach ($testimonials as $i => $t): ?>
                    <span class="dot <?= $i === 0 ? 'active' : '' ?>"
                          onclick="currentTestimonial(<?= $i + 1 ?>)"></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="slider-nav-btn next-btn" onclick="plusTestimonials(1)">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </section>

    <!-- ── FOOTER (static – unchanged) ───────────────────────── -->
    <footer class="modern-footer">
        <div class="modern-footer-grid">
            <div>
                <div class="modern-footer-logo">
                    <div class="modern-footer-logo-box">I</div>
                    <div class="modern-footer-logo-text">Ideal Institute</div>
                </div>
                <p style="margin-bottom:1.5rem;">Ideal Institute of Technology is committed to providing quality education and fostering innovation in engineering and technology, creating leaders of tomorrow.</p>
                <div class="social-links">
                    <a href="https://www.facebook.com/IdealInstituteOfTechnologyKakinada"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://www.youtube.com/@idealinstituteoftechnology3053"><i class="fab fa-youtube"></i></a>
                    <a href="https://www.instagram.com/ideal_engineering_campus_kkd/"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.linkedin.com/school/ideal-institute-of-technology-vidyut-nagar-kakinada-533003-cc-6k-/?originalSubdomain=in"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div>
                <h4>Quick Links</h4>
                <div class="modern-footer-links">
                    <a href="?slug=home"><i class="fas fa-angle-right"></i> Home</a>
                    <a href="home.php#distincts"><i class="fas fa-angle-right"></i> Join Us</a>
                    <a href="apply.php"><i class="fas fa-angle-right"></i> Apply</a>
                </div>
            </div>
            <div>
                <h4>Contact Us</h4>
                <div class="modern-footer-contact">
                    <div class="modern-footer-contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Ideal Institute of Technology,<br>Kakinada, Andhra Pradesh</span>
                    </div>
                    <div class="modern-footer-contact-item">
                        <i class="fas fa-phone-alt"></i><span>+91 9121214421</span>
                    </div>
                    <div class="modern-footer-contact-item">
                        <i class="fas fa-envelope"></i><span>info@idealtech.ac.in</span>
                    </div>
                </div>
            </div>
            <div>
                <div class="modern-footer-map">
                    <iframe src="https://maps.google.com/maps?width=100%25&height=600&hl=en&q=Ideal%20Institute%20of%20Technology,%20Kakinada,%20Andhra%20Pradesh&t=&z=14&ie=UTF8&iwloc=B&output=embed"
                            allowfullscreen loading="lazy"></iframe>
                </div>
            </div>
        </div>
        <div class="modern-footer-bottom">
            <p>&copy; <?= date('Y') ?> Ideal Institute of Technology. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Lightbox -->
    <div class="lightbox" id="lightbox">
        <div class="lightbox-content">
            <span class="lightbox-close" id="lightboxClose">&times;</span>
            <img src="/placeholder.svg" alt="Gallery Image" id="lightboxImage">
        </div>
    </div>

    <!-- [Your existing <script> block goes here UNCHANGED] -->
    <script>
        // Chat Modal Functionality
        (function() {
            const chatModalContainer = document.getElementById('chatModalContainer');
            const chatBtnToggle = document.getElementById('chatBtnToggle');
            
            // Toggle chatbot modal
            if (chatBtnToggle) {
                chatBtnToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (chatModalContainer) {
                        chatModalContainer.style.display = 
                            chatModalContainer.style.display === 'none' || chatModalContainer.style.display === '' 
                            ? 'block' 
                            : 'none';
                    }
                });
            }
            
            // Close chatbot when clicking outside
            document.addEventListener('click', function(e) {
                if (chatModalContainer && 
                    chatModalContainer.style.display === 'block' && 
                    !chatModalContainer.contains(e.target) && 
                    !chatBtnToggle.contains(e.target)) {
                    chatModalContainer.style.display = 'none';
                }
            });
            
            // Prevent clicks inside chatbot from closing it
            if (chatModalContainer) {
                chatModalContainer.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
        })();
// --- CELEBRATION POPUP MODAL LOGIC ---
document.addEventListener("DOMContentLoaded", function() {
    const celebrationModal = document.getElementById('celebrationModal');
    const closeCelebration = document.getElementById('closeCelebration');
    
    // Check if user is navigating to distincts section
    const isNavigatingToDistincts = window.location.hash === '#distincts';
    
    // IMPROVED: More reliable way to check if this is a page refresh
    const navigationEntries = performance.getEntriesByType("navigation");
    const isPageRefresh = navigationEntries.length > 0 && 
                          (navigationEntries[0].type === 'reload' || 
                           (navigationEntries[0].type === 'navigate' && 
                            sessionStorage.getItem('pageLoaded') === 'true'));
    
    // Check if user is coming from external site or direct entry
    const isExternalEntry = document.referrer === '' || !document.referrer.includes(window.location.hostname);
    
    // Check if current page is Home.html
    // REMOVED STRICT FILENAME CHECK TO FIX POPUP NOT SHOWING
    const isHomePage = true; 
    
    // Check if user clicked Home button specifically
    const clickedHomeButton = sessionStorage.getItem('clickedHomeButton') === 'true';
    
    // Check if we should skip popup (for distincts, back button, or internal navigation)
    const shouldSkipPopup = sessionStorage.getItem('skipPopup') === 'true';
    
    // Check if this is a back navigation
    const isBackNavigation = sessionStorage.getItem('isBackNavigation') === 'true';
    
    // DEBUG: Log values to help diagnose issue
    console.log('Popup Debug:', {
        isHomePage,
        isNavigatingToDistincts,
        isPageRefresh,
        isExternalEntry,
        clickedHomeButton,
        shouldSkipPopup,
        isBackNavigation
    });
    
    // CORRECTED LOGIC: Show popup if:
    // 1. User is not navigating to distincts
    // 2. Skip flag is not set
    // 3. This is not a back navigation
    // 4. Either page refresh, external entry, or Home button clicked
    // REMOVED `isHomePage` check to force show if file name differs
    if (!isNavigatingToDistincts && !shouldSkipPopup && !isBackNavigation && (isPageRefresh || isExternalEntry || clickedHomeButton)) {
        // Show popup immediately without delay
        if (celebrationModal) {
            celebrationModal.classList.add('show-popup');
            document.body.classList.add('modal-active');
        }
    }
    
    // Mark that page has loaded (for detecting refresh)
    sessionStorage.setItem('pageLoaded', 'true');
    
    // Clear flags after checking
    sessionStorage.removeItem('clickedHomeButton');
    sessionStorage.removeItem('isBackNavigation');
    sessionStorage.removeItem('skipPopup'); // Always clear this flag
    
    // Close modal when clicking close button
    if (closeCelebration) {
        closeCelebration.addEventListener('click', function() {
            if (celebrationModal) {
                celebrationModal.classList.remove('show-popup');
                document.body.classList.remove('modal-active');
            }
        });
    }
    
    // Close modal when clicking outside
    if (celebrationModal) {
        celebrationModal.addEventListener('click', function(e) {
            if (e.target === celebrationModal) {
                if (celebrationModal) {
                    celebrationModal.classList.remove('show-popup');
                    document.body.classList.remove('modal-active');
                }
            }
        });
    }
    
    // Set flag when HOME button is clicked
    document.querySelectorAll('a[href="Home.html"]').forEach(link => {
        link.addEventListener('click', function(e) {
            // Don't set flag for distincts links
            if (!this.href.includes('#distincts')) {
                sessionStorage.setItem('clickedHomeButton', 'true');
                // Clear any skip flag when Home is clicked
                sessionStorage.removeItem('skipPopup');
                // Clear back navigation flag
                sessionStorage.removeItem('isBackNavigation');
            }
        });
    });
    
    // Set skip flag for distincts links
    document.querySelectorAll('a[href*="#distincts"]').forEach(link => {
        link.addEventListener('click', function(e) {
            sessionStorage.setItem('skipPopup', 'true');
        });
    });
    
    // IMPROVED: Handle browser back button more reliably
    window.addEventListener('pageshow', function(event) {
        // If page is being shown from back/forward cache
        if (event.persisted) {
            // Set skip flag to prevent popup
            sessionStorage.setItem('skipPopup', 'true');
            // Also set back navigation flag
            sessionStorage.setItem('isBackNavigation', 'true');
        }
    });
    
    // Set flags when using back button
    window.addEventListener('popstate', function(event) {
        sessionStorage.setItem('skipPopup', 'true');
        sessionStorage.setItem('isBackNavigation', 'true');
    });
    
    // REMOVED: The beforeunload logic as it was interfering with page refresh detection
    // Set skip flag when navigating away from page
    // window.addEventListener('beforeunload', function(event) {
    //     // This will help detect when user is leaving the page
    //     sessionStorage.setItem('isLeavingPage', 'true');
    // });
    
    // REMOVED: The isLeavingPage check as it was interfering with page refresh
    // Check on page load if user was leaving page (indicating back navigation)
    // if (sessionStorage.getItem('isLeavingPage') === 'true') {
    //     sessionStorage.setItem('isBackNavigation', 'true');
    //     sessionStorage.setItem('skipPopup', 'true');
    //     sessionStorage.removeItem('isLeavingPage');
    // }
    
    // Set skip flag for any internal navigation
    document.querySelectorAll('a').forEach(link => {
        // Only for internal links that aren't home page
        if (link.href.includes(window.location.hostname) && 
            !link.href.includes('Home.html') && 
            !link.href.includes('#')) {
            link.addEventListener('click', function(e) {
                sessionStorage.setItem('skipPopup', 'true');
            });
        }
    });
});
const menuToggle = document.getElementById('menuToggle');
        const navMenu = document.getElementById('navMenu');
        const header = document.getElementById('header');

        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                navMenu.classList.toggle('active');
                const icon = menuToggle.querySelector('i');
                if (icon.classList.contains('fa-bars')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        }

        if (window.innerWidth > 768) {
            document.querySelectorAll('.nav-menu > li').forEach(li => {
                const link = li.querySelector('a');
                const dropdown = li.querySelector('.dropdown');
                
                if (link && dropdown) {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                    });
                    
                    li.addEventListener('mouseenter', () => {
                        dropdown.style.opacity = '1';
                        dropdown.style.visibility = 'visible';
                        dropdown.style.transform = 'translateY(10px)';
                    });
                    
                    li.addEventListener('mouseleave', () => {
                        dropdown.style.opacity = '0';
                        dropdown.style.visibility = 'hidden';
                        dropdown.style.transform = 'translateY(20px)';
                    });
                }
            });
            
            document.querySelectorAll('.submenu-item').forEach(item => {
                const submenu = item.querySelector('.submenu');
                
                if (submenu) {
                    item.addEventListener('mouseenter', () => {
                        submenu.style.opacity = '1';
                        submenu.style.visibility = 'visible';
                        submenu.style.transform = 'translateX(0)';
                    });
                    
                    item.addEventListener('mouseleave', () => {
                        submenu.style.opacity = '0';
                        submenu.style.visibility = 'hidden';
                        submenu.style.transform = 'translateX(20px)';
                    });
                }
            });
        }

        document.querySelectorAll('.nav-menu > li').forEach(li => {
            const link = li.querySelector('a');
            const dropdown = li.querySelector('.dropdown');
            
            if (link && dropdown && window.innerWidth <= 768) {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    document.querySelectorAll('.nav-menu > li').forEach(otherLi => {
                        if (otherLi !== li) {
                            const otherDropdown = otherLi.querySelector('.dropdown');
                            if (otherDropdown) {
                                otherDropdown.style.display = 'none';
                            }
                        }
                    });
                    if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                        dropdown.style.display = 'block';
                    } else {
                        dropdown.style.display = 'none';
                    }
                });
            }
        });

        document.querySelectorAll('.submenu-item').forEach(item => {
            const link = item.querySelector('a');
            const submenu = item.querySelector('.submenu');
            
            if (link && submenu && window.innerWidth <= 768) {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    document.querySelectorAll('.submenu').forEach(otherSubmenu => {
                        if (otherSubmenu !== submenu) {
                            otherSubmenu.style.display = 'none';
                        }
                    });
                    if (submenu.style.display === 'none' || submenu.style.display === '') {
                        submenu.style.display = 'block';
                    } else {
                        submenu.style.display = 'none';
                    }
                });
            }
        });

        document.addEventListener('click', (e) => {
            if (!navMenu.contains(e.target) && !menuToggle.contains(e.target)) {
                navMenu.classList.remove('active');
                const icon = menuToggle.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });

        document.querySelectorAll('.nav-menu > li > a').forEach(link => {
            link.addEventListener('click', (e) => {
                if (!link.parentElement.querySelector('.dropdown')) {
                    if (window.innerWidth > 768) {
                        window.location.href = link.href;
                    } else {
                        navMenu.classList.remove('active');
                        const icon = menuToggle.querySelector('i');
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                        setTimeout(() => {
                            window.location.href = link.href;
                        }, 300);
                    }
                }
            });
        });

        document.querySelectorAll('.dropdown a').forEach(link => {
            link.addEventListener('click', (e) => {
                if (window.innerWidth > 768) {
                    window.location.href = link.href;
                } else {
                    navMenu.classList.remove('active');
                    const icon = menuToggle.querySelector('i');
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                    setTimeout(() => {
                        window.location.href = link.href;
                    }, 300);
                }
            });
        });

        document.querySelectorAll('.submenu a').forEach(link => {
            link.addEventListener('click', (e) => {
                if (window.innerWidth > 768) {
                    window.location.href = link.href;
                } else {
                    navMenu.classList.remove('active');
                    const icon = menuToggle.querySelector('i');
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                    setTimeout(() => {
                        window.location.href = link.href;
                    }, 300);
                }
            });
        });

        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Lightbox for Gallery
        const lightbox = document.getElementById('lightbox');
        const lightboxImage = document.getElementById('lightboxImage');
        const lightboxClose = document.getElementById('lightboxClose');
        const galleryItems = document.querySelectorAll('.campus-gallery-item');

        galleryItems.forEach(item => {
            item.addEventListener('click', () => {
                const imgSrc = item.querySelector('img').src;
                lightboxImage.src = imgSrc;
                lightbox.classList.add('active');
            });
        });

        if (lightboxClose) {
            lightboxClose.addEventListener('click', () => {
                lightbox.classList.remove('active');
            });
        }

        if (lightbox) {
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    lightbox.classList.remove('active');
                }
            });
        }

        const counters = document.querySelectorAll('.counter');
        const speed = 200;

        const animateCounters = () => {
            counters.forEach(counter => {
                const updateCount = () => {
                    const target = +counter.getAttribute('data-target');
                    const count = +counter.innerText.replace('%', '');
                    const inc = target / speed;

                    if (count < target) {
                        counter.innerText = Math.ceil(count + inc) + '%';
                        setTimeout(updateCount, 20);
                    } else {
                        counter.innerText = target + '%';
                    }
                };
                updateCount();
            });
        };

        let counted = false;
        const statsSection = document.querySelector('.institute-stats-section');
        
        const observer = new IntersectionObserver((entries) => {
            if(entries[0].isIntersecting && !counted) {
                animateCounters();
                counted = true;
            }
        }, { threshold: 0.5 });

        if(statsSection) {
            observer.observe(statsSection);
        }

        let currentTestimonialIndex = 1;
        showTestimonials(currentTestimonialIndex);

        function plusTestimonials(n) {
            showTestimonials(currentTestimonialIndex += n);
        }

        function currentTestimonial(n) {
            showTestimonials(currentTestimonialIndex = n);
        }

        function showTestimonials(n) {
            let i;
            let slides = document.getElementsByClassName("testimonial-slide");
            let dots = document.getElementsByClassName("dot");
            
            if (n > slides.length) {currentTestimonialIndex = 1}    
            if (n < 1) {currentTestimonialIndex = slides.length}
            
            for (i = 0; i < slides.length; i++) {
                slides[i].classList.remove("active");  
            }
            for (i = 0; i < dots.length; i++) {
                dots[i].classList.remove("active");  
            }
            
            slides[currentTestimonialIndex-1].classList.add("active");  
            dots[currentTestimonialIndex-1].classList.add("active");  
        }

        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    window.scrollTo({
                        top: target.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Slider for Successes Section
        const successSlides = document.querySelectorAll('.success-slide');
        const sliderDots = document.querySelectorAll('.slider-dot');
        let currentSuccessSlideIndex = 0;

        function showSuccessSlide(index) {
            successSlides.forEach((slide, i) => {
                slide.classList.toggle('active', i === index);
            });
            sliderDots.forEach((dot, i) => {
                dot.classList.toggle('active', i === index);
            });
        }

        function changeSlide(index) {
            // Remove active class from current slide and dot
            successSlides[currentSuccessSlideIndex].classList.remove('active');
            sliderDots[currentSuccessSlideIndex].classList.remove('active');
            
            // Update current slide index
            currentSuccessSlideIndex = index;
            
            // Add active class to new slide and dot
            successSlides[currentSuccessSlideIndex].classList.add('active');
            sliderDots[currentSuccessSlideIndex].classList.add('active');
        }

        function nextSlide() {
            const nextIndex = (currentSuccessSlideIndex + 1) % successSlides.length;
            changeSlide(nextIndex);
        }

        // Auto-advance slides every 4 seconds
        setInterval(nextSlide, 4000);

        // Initialize first slide
        showSuccessSlide(currentSuccessSlideIndex);

        // --- Auto Move (What Our Students Say) ---
        setInterval(function() {
            plusTestimonials(1);
        }, 3000); 
        
        // --- SPECIAL LOGIC FOR "JOIN US" LINK ---
        document.querySelectorAll('a[href="Home.html#distincts"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                if (window.location.pathname.includes('Home.html') || window.location.pathname.endsWith('/') || window.location.pathname.endsWith('/index.html')) {
                    e.preventDefault();
                    const target = document.querySelector('#distincts');
                    if (target) {
                        window.scrollTo({
                            top: target.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                }
            });
        });

        // --- SCROLL ANIMATION LOGIC ---
        const scrollOptions = {
            threshold: 0.1,
            rootMargin: "0px 0px -50px 0px"
        };

        const scrollObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    scrollObserver.unobserve(entry.target); // Only animate once
                }
            });
        }, scrollOptions);

        document.querySelectorAll('.animate-on-scroll').forEach(el => {
            scrollObserver.observe(el);
        });

    /* ===== PASTE YOUR ENTIRE ORIGINAL <script> BLOCK HERE ===== */
    /* (No JavaScript changes needed – all logic stays the same)  */

    // The only dynamic part for JS: total testimonial count
    const totalTestimonials = <?= count($testimonials) ?>;
    </script>
</body>
</html>
<?php include __DIR__ . '/includes/footer.php'; ?>