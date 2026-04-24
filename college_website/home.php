<?php
// ============================================================
// home.php – FULLY DYNAMIC VERSION
// All content pulled from homepage_content MySQL table.
// ============================================================
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/header.php";

$result  = mysqli_query($conn, "SELECT * FROM homepage_content");
$content = [];
while ($row = mysqli_fetch_assoc($result)) {
    $content[$row['section_name']] = $row;
}

function jd($str) {
    if (!$str) return [];
    $d = json_decode($str, true);
    return is_array($d) ? $d : [];
}

function asset($path) {
    if (!$path) return '';
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
    $path = ltrim($path, '/');
    if (preg_match('#(uploads/.+|assets/.+)$#', $path, $m)) {
        $path = $m[1];
    }
    return BASE_URL . $path;
}

$hero          = $content['hero']           ?? [];
$hero_d        = jd($hero['extra_data']     ?? '');
$team_s        = $content['team']           ?? [];
$team_members  = jd($team_s['extra_data']   ?? '');
$about         = $content['about']          ?? [];
$about_d       = jd($about['extra_data']    ?? '');
$why           = $content['why_choose']     ?? [];
$why_d         = jd($why['extra_data']      ?? '');
$acc_s         = $content['accreditation']  ?? [];
$acc_cards     = jd($acc_s['extra_data']    ?? '');
$ann_s         = $content['announcements']  ?? [];
$announcements = jd($ann_s['extra_data']    ?? '');
$stats_s       = $content['stats']          ?? [];
$stats_d       = jd($stats_s['extra_data']  ?? '');
$suc_s         = $content['successes']      ?? [];
$slides        = jd($suc_s['extra_data']    ?? '');
$gal_s         = $content['gallery']        ?? [];
$gallery       = jd($gal_s['extra_data']    ?? '');
$bra_s         = $content['branches']       ?? [];
$branches      = jd($bra_s['extra_data']    ?? '');
$tes_s         = $content['testimonials']   ?? [];
$testimonials  = jd($tes_s['extra_data']    ?? '');
$rec_s         = $content['recruiters']     ?? [];
$recruiters    = jd($rec_s['extra_data']    ?? '');
$dist_s        = $content['distinct_boxes'] ?? [];
$dist_boxes    = $dist_s['extra_data'] ? jd($dist_s['extra_data'])['boxes'] ?? [] : [];
$cf_s          = $content['contact_form']   ?? [];
$cf_d          = jd($cf_s['extra_data']     ?? '');
$foot_s        = $content['footer']         ?? [];
$foot_d        = jd($foot_s['extra_data']   ?? '');

$heroVideoSrc = htmlspecialchars(asset($hero_d['video_src'] ?? 'uploads/videos/videoportal.mp4'));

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
    <style>
        /* ── Reset & Base ── */
        *, *::before, *::after { box-sizing: border-box; }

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
            font-size: 16px; line-height: 1.6; color: var(--text-dark);
            font-family: 'Poppins', sans-serif; overflow-x: hidden; margin: 0; padding: 0;
        }

        img, video { max-width: 100%; }

        /* ── Chat Button ── */
        .chat-button-animated {
            position: fixed; bottom: 20px; right: 20px; cursor: pointer;
            z-index: 9999; background: linear-gradient(135deg, #4f7fff 0%, #6b73ff 100%);
            color: white; width: 70px; height: 70px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            animation: float 2.5s ease-in-out infinite, chatPulse 1.5s infinite;
            transition: transform 0.3s ease;
        }
        .chat-button-animated:hover { transform: scale(1.2) rotate(10deg); }
        .chat-button-animated .chat-tooltip {
            position: absolute; bottom: 90px; background: #333; color: #fff;
            padding: 6px 12px; border-radius: 5px; font-size: 12px;
            display: none; white-space: nowrap;
        }
        .chat-button-animated:hover .chat-tooltip { display: block; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @keyframes chatPulse {
            0%   { box-shadow: 0 0 0 0 rgba(79,127,255,0.7); }
            70%  { box-shadow: 0 0 20px 10px rgba(79,127,255,0); }
            100% { box-shadow: 0 0 0 0 rgba(79,127,255,0); }
        }

        /* ── Header ── */
        header {
            background-color: rgba(255,255,255,0.2); color: var(--nav-text);
            padding: 0.6rem 0; position: fixed; top: 0; left: 0; right: 0;
            z-index: 1000; transition: all 0.4s ease;
            backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
        }
        header.scrolled { background-color: rgba(255,255,255,0.95); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .header-container {
            max-width: 1200px; margin: 0 auto; padding: 0 1rem;
            display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;
        }
        .logo-container { display: flex; flex-direction: row; align-items: center; flex-shrink: 0; }
        .logo-image { margin-right: 10px; flex-shrink: 0; }
        .logo-image img {
            height: 45px; width: 45px; border-radius: 50%; transition: transform 0.3s ease;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }
        .logo-image img:hover { transform: scale(1.1); }
        .logo-text { display: flex; flex-direction: column; align-items: flex-start; text-align: left; white-space: nowrap; }
        .logo-text .ideal { font-size: 2rem; font-weight: bold; color: var(--primary-color); line-height: 1.1; text-shadow: 0 2px 4px rgba(0,0,0,0.2); margin-bottom: 2px; }
        .logo-text .institute { font-size: 1.3rem; color: var(--accent-color); line-height: 1.1; text-shadow: 0 2px 4px rgba(0,0,0,0.2); }

        /* ── Navigation ── */
        nav { display: flex; align-items: center; margin-left: auto; }
        .nav-menu { display: flex; list-style: none; margin: 0; padding: 0; margin-right: 0.5rem; }
        .nav-menu li { margin-left: 0.5rem; position: relative; }
        .nav-menu a {
            color: var(--nav-text); text-decoration: none; font-weight: 600;
            font-size: 0.8rem; transition: color 0.3s ease; display: flex;
            align-items: center; position: relative; padding-bottom: 5px;
            text-shadow: 0 1px 2px rgba(255,255,255,0.8); white-space: nowrap;
        }
        .nav-menu a::after { content: ''; position: absolute; width: 0; height: 3px; bottom: 0; left: 0; background-color: var(--accent-color); transition: width 0.3s ease; }
        .nav-menu a:hover::after { width: 100%; }
        .nav-menu a:hover { color: var(--accent-color); }
        .nav-menu .dropdown-arrow { margin-left: 5px; font-size: 0.7rem; transition: transform 0.3s ease; }
        .nav-menu li:hover .dropdown-arrow { transform: rotate(180deg); }

        .nav-apply-btn {
            position: relative; display: inline-block; padding: 0.5rem 1.5rem;
            margin-left: 0.8rem; background: linear-gradient(45deg, #ff7b25, #ff9558);
            color: white; font-weight: 700; text-decoration: none; text-transform: uppercase;
            letter-spacing: 0.5px; border-radius: 50px; overflow: hidden; z-index: 1;
            box-shadow: 0 5px 15px rgba(255,123,37,0.4); transition: all 0.3s ease;
            font-size: 0.8rem; white-space: nowrap;
        }
        .nav-apply-btn::before {
            content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.7s ease; z-index: -1;
        }
        .nav-apply-btn::after {
            content: ''; position: absolute; top: 50%; left: 50%; width: 0; height: 0;
            border-radius: 50%; background: rgba(255,255,255,0.3);
            transform: translate(-50%,-50%); transition: width 0.6s, height 0.6s; z-index: -1;
        }
        .nav-apply-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(255,123,37,0.6); }
        .nav-apply-btn:hover::before { left: 100%; }
        .nav-apply-btn:hover::after { width: 300px; height: 300px; }
        @keyframes pulse {
            0%   { box-shadow: 0 0 0 0 rgba(255,123,37,0.7); }
            70%  { box-shadow: 0 0 0 10px rgba(255,123,37,0); }
            100% { box-shadow: 0 0 0 0 rgba(255,123,37,0); }
        }
        .nav-apply-btn.pulse { animation: pulse 2s infinite; }

        .dropdown {
            position: absolute; top: 100%; left: 0; background-color: rgba(255,255,255,0.97);
            min-width: 200px; box-shadow: 0 8px 16px rgba(0,0,0,0.1); border-radius: 4px;
            opacity: 0; visibility: hidden; transform: translateY(20px);
            transition: all 0.4s cubic-bezier(0.175,0.885,0.32,1.275); z-index: 100;
        }
        .nav-menu li:hover .dropdown { opacity: 1; visibility: visible; transform: translateY(10px); }
        .dropdown a { padding: 8px 16px; display: block; font-size: 0.9rem; border-bottom: 1px solid rgba(0,0,0,0.05); transition: all 0.3s ease; position: relative; overflow: hidden; color: var(--nav-text); white-space: normal; }
        .dropdown a:last-child { border-bottom: none; }
        .dropdown a::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,123,37,0.1), transparent); transition: left 0.5s ease; }
        .dropdown a:hover::before { left: 100%; }
        .dropdown a:hover { background-color: rgba(255,255,255,0.5); color: var(--accent-color); padding-left: 20px; }
        .dropdown a::after { display: none; }

        .submenu-item { position: relative; }
        .submenu { position: absolute; top: 0; left: 100%; background-color: rgba(255,255,255,0.97); min-width: 280px; box-shadow: 0 8px 16px rgba(0,0,0,0.1); border-radius: 4px; opacity: 0; visibility: hidden; transform: translateX(20px); transition: all 0.4s cubic-bezier(0.175,0.885,0.32,1.275); z-index: 101; }
        .submenu-item:hover .submenu { opacity: 1; visibility: visible; transform: translateX(0); }
        .submenu-arrow { margin-left: 5px; font-size: 0.7rem; transition: transform 0.3s ease; }
        .submenu-item:hover .submenu-arrow { transform: rotate(-90deg); }

        .menu-toggle {
            display: none; background: none; border: none; color: var(--nav-text);
            font-size: 1.6rem; cursor: pointer; transition: all 0.3s ease;
            padding: 4px; flex-shrink: 0; line-height: 1;
        }
        .menu-toggle:hover { color: var(--accent-color); }

        /* ── Hero ── */
        .hero {
            position: relative; height: 100svh; min-height: 480px;
            width: 100%; overflow: hidden; margin: 0; padding: 0;
        }
        .hero-video {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            object-fit: cover; object-position: center center; z-index: 0;
        }
        .hero-overlay {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.42); display: flex; align-items: flex-end; z-index: 1;
        }
        .hero-content { padding: 0 80px 80px; color: white; text-align: left; max-width: 90%; }
        .hero-content h1 {
            font-size: clamp(1.2rem, 2.8vw, 2.8rem); font-family: 'Playfair Display', serif;
            margin-bottom: 12px; line-height: 1.2; text-shadow: 0 2px 10px rgba(0,0,0,0.5); white-space: nowrap;
        }
        .hero-content p {
            font-size: clamp(0.85rem, 1.5vw, 1.1rem); opacity: 0.9;
            white-space: nowrap; text-shadow: 0 1px 5px rgba(0,0,0,0.4);
        }

        /* ── Section Headers ── */
        .section-header { margin-bottom: 1.5rem; text-align: center; }
        .section-subtitle {
            color: var(--accent-color); font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.3em; font-size: 0.85rem; margin-bottom: 0.5rem;
            display: flex; align-items: center; gap: 10px; justify-content: center;
        }
        .section-subtitle::before, .section-subtitle::after {
            content: ''; flex: 1; height: 2px;
            background: linear-gradient(90deg, transparent, var(--accent-color), transparent);
        }
        .section-title {
            font-size: clamp(1.4rem, 3.5vw, 2.8rem); color: var(--primary-color);
            font-family: 'Playfair Display', serif; margin-bottom: 1rem; font-weight: 700;
        }
        .section-divider { width: 80px; height: 4px; background: var(--accent-color); margin: 0 auto 1.5rem; border-radius: 2px; }

        /* ── Accreditation ── */
        .accreditation-section { padding: 1.5rem 0; background-color: white; }
        .accreditation-container {
            max-width: 1200px; margin: 0 auto; padding: 0 1rem;
            display: flex; justify-content: space-between; align-items: stretch; gap: 1.5rem;
        }
        .accreditation-card {
            flex: 1; padding: 1.25rem; border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08); transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex; flex-direction: row; align-items: center;
            gap: 1rem; text-decoration: none; color: inherit; min-width: 0;
        }
        .accreditation-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }
        .accreditation-icon { width: 75px; height: 75px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
        .accreditation-icon img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .accreditation-content { flex: 1; text-align: left; min-width: 0; }
        .blue-card   { background-color: rgba(26,59,93,0.08);   border-left: 4px solid var(--primary-color); }
        .yellow-card { background-color: rgba(255,123,37,0.08); border-left: 4px solid var(--accent-color);  }
        .red-card    { background-color: rgba(220,53,69,0.08);  border-left: 4px solid #dc3545;              }
        .accreditation-title       { font-size: 1rem; font-weight: bold; margin-bottom: 0.3rem; color: var(--primary-color); }
        .accreditation-subtitle    { font-size: 0.85rem; color: #666; margin-bottom: 0.2rem; font-style: italic; }
        .accreditation-description { font-size: 0.82rem; color: #888; line-height: 1.4; }

        /* ── Team ── */
        .modern-team-section { padding: 3rem 0; background: white; }
        .modern-team-grid {
            display: grid; grid-template-columns: repeat(4,1fr);
            gap: 2rem; max-width: 1200px; margin: 0 auto; padding: 0 1rem;
        }
        .modern-team-card { position: relative; cursor: pointer; }
        .modern-team-image-wrapper { height: 350px; width: 100%; overflow: hidden; border-radius: 8px 8px 0 0; background: #f4f4f4; }
        .modern-team-image-wrapper img { width: 100%; height: 100%; object-fit: cover; object-position: center top; transition: all 0.5s ease; }
        .modern-team-card:hover .modern-team-image-wrapper img { transform: scale(1.1); filter: grayscale(100%); }
        .modern-team-info-box {
            background: white; border: 1px solid #e5e5e5; border-top: none;
            padding: 1.5rem; border-radius: 0 0 8px 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative; top: -20px; margin: 0 1rem; transition: all 0.3s ease;
        }
        .modern-team-card:hover .modern-team-info-box { transform: translateY(-10px); box-shadow: 0 15px 40px rgba(0,0,0,0.15); }
        .modern-team-info-box h3 { font-size: 1.2rem; font-weight: bold; color: var(--primary-color); margin-bottom: 0.3rem; font-family: 'Playfair Display', serif; }
        .modern-team-info-box .position { font-size: 0.75rem; font-weight: bold; color: var(--accent-color); text-transform: uppercase; margin-bottom: 0.8rem; letter-spacing: 0.05em; }
        .modern-team-info-box p { font-size: 0.88rem; color: #666; line-height: 1.6; }

        /* ── About Us ── */
        .about-us-section { padding: 3rem 0; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); position: relative; }
        .about-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; display: flex; gap: 3rem; align-items: center; }
        .about-content { flex: 1; min-width: 0; }
        .about-image { flex: 1; position: relative; min-width: 0; }
        .about-image img { width: 100%; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); transition: transform 0.5s ease; }
        .about-image:hover img { transform: scale(1.02); }
        .about-image::before { content: ''; position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: var(--accent-color); border-radius: 50%; z-index: -1; opacity: 0.8; }
        .about-text { margin-bottom: 2rem; line-height: 1.8; color: #555; font-size: 1rem; }
        .about-features-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin: 2rem 0; }
        .about-feature-box {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            padding: 1.25rem 0.75rem; border-radius: 10px; text-align: center; color: white;
            box-shadow: 0 5px 15px rgba(26,59,93,0.2); transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none; display: flex; flex-direction: column; align-items: center; gap: 0.4rem;
        }
        .about-feature-box:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(26,59,93,0.3); }
        .about-feature-box i { font-size: 1.8rem; display: block; }
        .about-feature-box h4 { font-size: 0.8rem; font-weight: 600; margin: 0; color: white; }
        .about-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 2rem; flex-wrap: wrap; gap: 1rem; }
        .read-more-btn { background: linear-gradient(135deg, #ff7b25, #ff9500); color: white; padding: 0.75rem 1.75rem; border-radius: 25px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(255,123,37,0.3); white-space: nowrap; }
        .read-more-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255,123,37,0.4); }
        .helpline-info { display: flex; flex-direction: column; align-items: flex-end; }
        .helpline-numbers { display: flex; gap: 1rem; margin-bottom: 0.5rem; flex-wrap: wrap; justify-content: flex-end; }
        .helpline-number {
            display: flex; align-items: center; gap: 0.5rem; color: var(--primary-color);
            font-weight: 600; font-size: 0.95rem; text-decoration: none;
            transition: all 0.3s ease; background: rgba(255,255,255,0.6);
            padding: 0.5rem 1rem; border-radius: 50px; border: 1px solid rgba(26,59,93,0.1); white-space: nowrap;
        }
        .helpline-number:hover { color: var(--accent-color); transform: translateY(-2px); background: white; border-color: var(--accent-color); }
        .helpline-number i { color: var(--accent-color); font-size: 1rem; }
        .helpline-label { color: #666; font-size: 0.88rem; font-weight: 500; }

        /* ── Why Choose Us ── */
        .why-choose-section { padding: 3rem 0; background: white; }
        .why-choose-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; display: flex; gap: 3rem; align-items: center; }
        .why-choose-content { flex: 1; min-width: 0; }
        .why-choose-media { flex: 1; min-width: 0; }
        .why-choose-media img, .why-choose-media video { width: 100%; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); display: block; }
        .naac-badge { text-align: center; margin-bottom: 2rem; }
        .naac-badge h2 { font-size: clamp(1.5rem, 3vw, 2.5rem); color: var(--accent-color); margin-bottom: 0.5rem; font-family: 'Playfair Display', serif; }
        .naac-badge p { font-size: 1.1rem; color: var(--primary-color); }
        .view-more-btn { display: inline-block; padding: 0.8rem 2rem; background: linear-gradient(45deg, #ff7b25, #ff9500); color: white; text-decoration: none; border-radius: 30px; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(255,123,37,0.3); }
        .view-more-btn:hover { background: linear-gradient(45deg, #ff9500, #ffb347); transform: translateY(-3px); }

        /* ══════════════════════════════════════
           SUCCESSES SLIDER — SMOOTH SLIDE
        ══════════════════════════════════════ */
        .successes-section { padding: 3rem 0; background: linear-gradient(135deg, #f5f7fa 0%, #ffffff 100%); }
        .successes-container { max-width: 860px; margin: 0 auto; padding: 0 1rem; }

        .success-stage {
            position: relative; border-radius: 16px; overflow: hidden;
            box-shadow: 0 15px 50px rgba(0,0,0,0.14);
        }

        .success-slides {
            position: relative; height: 480px; overflow: hidden; background: #f8f9fa;
            display: flex;
        }

        .success-slides-inner {
            display: flex;
            width: 100%;
            transition: transform 0.6s cubic-bezier(0.77, 0, 0.175, 1);
            will-change: transform;
        }

        .success-slide {
            min-width: 100%; width: 100%; flex-shrink: 0;
        }

        .success-slide img {
            width: 100%; height: 480px; object-fit: contain;
            display: block; background: #f8f9fa;
        }

        /* Arrow buttons — only show on hover of stage */
        .suc-arr {
            position: absolute; top: 50%; transform: translateY(-50%);
            background: rgba(255,255,255,0.88); border: none; width: 44px; height: 44px;
            border-radius: 50%; cursor: pointer; display: flex; align-items: center;
            justify-content: center; color: var(--primary-color); font-size: 1rem;
            box-shadow: 0 2px 12px rgba(0,0,0,0.2); transition: all 0.2s; z-index: 5;
            opacity: 0;
        }
        .success-stage:hover .suc-arr { opacity: 1; }
        .suc-arr:hover { background: #fff; transform: translateY(-50%) scale(1.1); }
        .suc-arr.prev { left: 14px; }
        .suc-arr.next { right: 14px; }

        /* Dot nav — hidden completely */
        .suc-dots { display: none; }

        /* ══════════════════════════════════════
           DISTINCTS
        ══════════════════════════════════════ */
        .distincts-section { padding: 3rem 0; background: white; position: relative; overflow: hidden; }
        .distincts-wrapper { max-width: 1200px; margin: 0 auto; padding: 0 1rem; display: grid; grid-template-columns: 1.5fr 1fr; gap: 3rem; align-items: stretch; }
        .distincts-grid-left { display: grid; grid-template-columns: repeat(2,1fr); gap: 1.5rem; }
        .distinct-box { position: relative; border-radius: 15px; overflow: hidden; background: #f8f9fa; box-shadow: 0 10px 20px rgba(0,0,0,0.05); transition: all 0.3s ease; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 2rem 1.5rem; text-align: center; border: 1px solid rgba(26,59,93,0.1); text-decoration: none; color: inherit; }
        .distinct-box:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .distinct-icon-large { font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem; transition: transform 0.3s; }
        .distinct-title-lg { font-size: 1.3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem; font-family: 'Playfair Display', serif; }
        .distinct-desc-sm { font-size: 0.85rem; color: #666; transition: opacity 0.3s; }
        .distinct-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(26,59,93,0.95); display: flex; flex-direction: column; justify-content: center; align-items: center; opacity: 0; transition: opacity 0.4s ease; z-index: 10; }
        .distinct-box:hover .distinct-overlay { opacity: 1; }
        .click-here-text { color: white; font-size: 1.5rem; font-weight: bold; margin-bottom: 0.5rem; font-family: 'Playfair Display', serif; transform: translateY(20px); transition: transform 0.4s ease; }
        .click-here-icon { color: var(--accent-color); font-size: 2rem; transform: scale(0); transition: transform 0.4s ease 0.1s; }
        .distinct-box:hover .click-here-text { transform: translateY(0); }
        .distinct-box:hover .click-here-icon { transform: scale(1); }
        .announcements-list-box { width: 100%; text-align: left; margin-top: 1rem; font-size: 0.85rem; }
        .announcement-mini { padding: 0.5rem 0.75rem; background: white; margin-bottom: 0.5rem; border-radius: 5px; border-left: 3px solid var(--accent-color); box-shadow: 0 2px 5px rgba(0,0,0,0.05); }

        /* Contact Form */
        .contact-form-wrapper { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 20px; padding: 2.5rem; box-shadow: 0 20px 50px rgba(26,59,93,0.2); position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; height: 100%; box-sizing: border-box; }
        .contact-form-wrapper::before { content: ''; position: absolute; top: -50px; right: -50px; width: 150px; height: 150px; background: rgba(255,255,255,0.1); border-radius: 50%; }
        .contact-form-wrapper h3 { color: white; font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 0.5rem; text-align: center; }
        .contact-form-wrapper p  { color: rgba(255,255,255,0.8); text-align: center; margin-bottom: 1.5rem; font-size: 0.9rem; }
        .contact-form-wrapper .form-group { margin-bottom: 1rem; }
        .contact-form-wrapper .form-group input,
        .contact-form-wrapper .form-group select,
        .contact-form-wrapper .form-group textarea { width: 100%; padding: 0.85rem 1rem; border: none; border-radius: 10px; font-size: 0.9rem; font-family: 'Poppins', sans-serif; background: rgba(255,255,255,0.15); color: white; transition: all 0.3s ease; box-sizing: border-box; }
        .contact-form-wrapper .form-group input::placeholder,
        .contact-form-wrapper .form-group textarea::placeholder { color: rgba(255,255,255,0.6); }
        .contact-form-wrapper .form-group select option { background: var(--primary-color); color: white; }
        .contact-form-wrapper .form-group input:focus,
        .contact-form-wrapper .form-group select:focus,
        .contact-form-wrapper .form-group textarea:focus { outline: none; background: rgba(255,255,255,0.25); }
        .contact-form-wrapper .form-group textarea { min-height: 90px; resize: vertical; }
        .contact-form-wrapper .submit-btn { display: block; width: 100%; padding: 0.9rem; background: var(--accent-color); color: white; border: none; border-radius: 50px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(255,123,37,0.3); margin-top: 0.5rem; font-family: 'Poppins', sans-serif; }
        .contact-form-wrapper .submit-btn:hover { background: #ff9558; transform: translateY(-3px); }

        /* ══════════════════════════════════════
           CAMPUS GALLERY — FIXED GRID
        ══════════════════════════════════════ */
        .campus-gallery-section { padding: 3rem 0; background: white; }
        .campus-gallery-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }

        .campus-gallery-grid {
            display: grid;
            grid-template-columns: 1.55fr 1fr 1fr;
            grid-template-rows: 260px 240px;
            grid-template-areas:
                "a b c"
                "a d e";
            gap: 10px;
        }

        .campus-gallery-grid.has-6 {
            grid-template-columns: 1fr 1fr 1fr;
            grid-template-rows: 260px 240px 240px;
            grid-template-areas:
                "a a b"
                "c d e"
                "f f f";
        }

        .campus-gallery-item:nth-child(1) { grid-area: a; }
        .campus-gallery-item:nth-child(2) { grid-area: b; }
        .campus-gallery-item:nth-child(3) { grid-area: c; }
        .campus-gallery-item:nth-child(4) { grid-area: d; }
        .campus-gallery-item:nth-child(5) { grid-area: e; }

        .campus-gallery-item {
            position: relative; overflow: hidden; border-radius: 12px;
            cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.4s ease, box-shadow 0.4s ease;
            min-height: 0; min-width: 0;
        }
        .campus-gallery-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 30px rgba(0,0,0,0.17);
            z-index: 2;
        }
        .campus-gallery-item img {
            width: 100%; height: 100%; object-fit: cover;
            display: block; transition: transform 0.6s ease;
        }
        .campus-gallery-item:hover img { transform: scale(1.07); }

        .campus-gallery-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to bottom, transparent 35%, rgba(26,59,93,0.80) 100%);
            opacity: 0; transition: opacity 0.32s ease;
            display: flex; flex-direction: column;
            justify-content: flex-end; padding: 1rem 1.1rem;
        }
        .campus-gallery-item:hover .campus-gallery-overlay { opacity: 1; }

        .campus-gallery-title {
            color: #fff; font-size: 0.9rem; font-weight: 600;
            font-family: 'Playfair Display', serif; margin-bottom: 0.2rem;
            transform: translateY(8px); transition: transform 0.28s ease;
        }
        .campus-gallery-item:hover .campus-gallery-title { transform: translateY(0); }

        .campus-gallery-description {
            color: rgba(255,255,255,0.82); font-size: 0.74rem;
            transform: translateY(8px); transition: transform 0.28s ease 0.04s;
        }
        .campus-gallery-item:hover .campus-gallery-description { transform: translateY(0); }

        .campus-gallery-icon {
            position: absolute; top: 10px; right: 10px; width: 30px; height: 30px;
            border-radius: 50%; background: rgba(255,255,255,0.9);
            display: flex; align-items: center; justify-content: center;
            color: var(--primary-color); font-size: 0.7rem;
            opacity: 0; transform: scale(0.5); transition: all 0.22s ease;
        }
        .campus-gallery-item:hover .campus-gallery-icon { opacity: 1; transform: scale(1); }

        /* ── Branches ── */
        .branches-section { padding: 3rem 0; background: #f0f2f5; }
        .branches-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        .branches-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px,1fr)); gap: 2rem; margin-top: 3rem; }
        .branch-card { position: relative; height: 400px; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); cursor: pointer; transition: transform 0.4s ease, box-shadow 0.4s ease; }
        .branch-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .branch-bg-image { width: 100%; height: 100%; background-size: cover; background-position: center; transition: transform 0.6s ease; }
        .branch-card:hover .branch-bg-image { transform: scale(1.1); }
        .branch-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.9) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 2rem; box-sizing: border-box; }
        .branch-content { transform: translateY(100px); transition: transform 0.5s cubic-bezier(0.19,1,0.22,1); text-align: left; z-index: 2; }
        .branch-card:hover .branch-content { transform: translateY(0); }
        .branch-category { color: var(--accent-color); font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 0.5rem; display: block; }
        .branch-name { color: white; font-size: 1.8rem; font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 0; line-height: 1.2; }
        .branch-description { max-height: 0; overflow: hidden; opacity: 0; transition: all 0.5s ease 0.1s; color: rgba(255,255,255,0.8); font-size: 0.9rem; line-height: 1.6; margin-bottom: 0; }
        .branch-card:hover .branch-description { max-height: 150px; opacity: 1; margin-bottom: 1.5rem; }
        .branch-btn-wrapper { max-height: 0; opacity: 0; transform: translateY(20px); transition: all 0.4s ease 0.2s; }
        .branch-card:hover .branch-btn-wrapper { max-height: 50px; opacity: 1; transform: translateY(0); }
        .branch-view-btn { display: inline-block; padding: 0.7rem 1.5rem; background-color: var(--accent-color); color: white; text-decoration: none; border-radius: 30px; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; transition: background 0.3s ease; }
        .branch-view-btn:hover { background-color: #fff; color: var(--accent-color); }

        /* ── Stats ── */
        .institute-stats-section { padding: 3rem 0; background: white; }
        .institute-stats-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; display: flex; gap: 3rem; align-items: center; }
        .stats-content { flex: 1; min-width: 0; }
        .stats-media { flex: 1; min-width: 0; }
        .stats-media img, .stats-media video { width: 100%; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); display: block; }
        .stats-numbers { display: flex; gap: 2rem; margin-top: 2rem; }
        .stat-box { flex: 1; text-align: center; padding: 1.5rem; background: linear-gradient(135deg, rgba(26,59,93,0.05), rgba(44,82,130,0.05)); border-radius: 15px; transition: all 0.3s ease; }
        .stat-box:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .stat-percentage { font-size: 2.5rem; font-weight: bold; color: var(--accent-color); margin-bottom: 0.5rem; font-family: 'Playfair Display', serif; }
        .counter { display: inline-block; }
        .stat-label { color: var(--primary-color); font-weight: 600; font-size: 0.9rem; }

        /* ── Recruiters ── */
        .recruiters-section { padding: 3rem 0; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
        .recruiters-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        .recruiters-slider { position: relative; overflow: hidden; padding: 2rem 0; }
        .recruiters-track { display: flex; animation: scroll 30s linear infinite; }
        .recruiters-track:hover { animation-play-state: paused; }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        .recruiter-logo { flex: 0 0 auto; width: 220px; height: 110px; margin: 0 1rem; display: flex; align-items: center; justify-content: center; background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); transition: all 0.3s ease; }
        .recruiter-logo:hover { transform: scale(1.05); box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
        .recruiter-logo img { max-width: 80%; max-height: 80%; object-fit: contain; }

        /* ── Testimonials ── */
        .testimonials-section {
            padding: 5rem 0 4.5rem;
            background: #ffffff;
            position: relative; overflow: hidden;
        }
        .testimonials-section::before { display: none; }
        /* soft circle blob bottom-right */
        .testimonials-section::after {
            content: '';
            position: absolute; bottom: -100px; right: -80px;
            width: 420px; height: 420px;
            background: radial-gradient(circle, rgba(255,123,37,0.10) 0%, transparent 70%);
            border-radius: 50%; z-index: 0;
        }
        .testimonials-section .section-header { position: relative; z-index: 2; }
        .testimonials-section .section-title    { color: var(--primary-color); }
        .testimonials-section .section-subtitle { color: var(--accent-color); }
        .testimonials-section .section-divider  { background: var(--accent-color); }

        /* Viewport + track */
        .testimonials-container {
            max-width: 860px; margin: 0 auto; padding: 0 1.5rem;
            position: relative; z-index: 2;
        }
        .tes-viewport { width: 100%; }
        .tes-track { width: 100%; }

        /* Slides: hidden by default, fade in when active */
        .testimonial-slide {
            display: none;
            width: 100%;
            box-sizing: border-box;
        }
        .testimonial-slide.active {
            display: flex;
            animation: tesFadeIn 0.5s ease;
        }
        @keyframes tesFadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* The card */
        .tes-card {
            width: 100%; box-sizing: border-box;
            display: flex; flex-direction: column; align-items: center;
            text-align: center;
            background: #ffffff;
            border-radius: 24px;
            padding: 3rem 3.5rem 2.5rem;
            box-shadow: 0 8px 40px rgba(255,123,37,0.10), 0 2px 12px rgba(0,0,0,0.06);
            border-top: 5px solid var(--accent-color);
            position: relative;
        }

        /* hide quote icon entirely */
        .tes-card .slide-quote-icon { display: none; }

        .slide-content {
            font-size: clamp(0.97rem, 1.8vw, 1.1rem); line-height: 1.9;
            color: #5a5a6e; font-style: italic; margin: 1rem 0 2rem;
        }

        /* divider wavy line between quote & author */
        .tes-wave-divider {
            width: 60px; height: 4px; border-radius: 2px;
            background: linear-gradient(90deg, var(--accent-color), #ffb347);
            margin: 0 auto 2rem; flex-shrink: 0;
        }

        /* avatar ring */
        .slide-avatar {
            width: 88px; height: 88px; border-radius: 50%; object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 0 0 4px var(--accent-color), 0 6px 20px rgba(0,0,0,0.12);
            margin-bottom: 1rem;
            transition: transform 0.35s ease;
        }
        .tes-card:hover .slide-avatar { transform: scale(1.06); }

        .slide-stars { color: #ffb703; font-size: 0.95rem; letter-spacing: 3px; margin-bottom: 0.55rem; }

        .slide-name {
            font-size: 1.15rem; font-weight: 700; color: var(--primary-color);
            font-family: 'Playfair Display', serif; margin: 0 0 0.2rem;
        }
        .slide-role {
            font-size: 0.72rem; color: var(--accent-color); font-weight: 600;
            text-transform: uppercase; letter-spacing: 1.8px;
        }

        /* Controls row */
        .tes-controls {
            display: flex; align-items: center; justify-content: center;
            gap: 1.2rem; margin-top: 2.2rem;
        }
        .slider-nav-btn {
            width: 42px; height: 42px; border-radius: 50%; border: 2px solid var(--accent-color);
            background: #fff; color: var(--accent-color);
            cursor: pointer; font-size: 0.95rem;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.28s ease; flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(255,123,37,0.15);
        }
        .slider-nav-btn:hover {
            background: var(--accent-color); color: #fff;
            box-shadow: 0 6px 20px rgba(255,123,37,0.35);
            transform: scale(1.1);
        }

        /* Dots */
        .slider-dots { display: flex; gap: 8px; align-items: center; }
        .dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: #ddd; cursor: pointer;
            transition: all 0.32s ease; border: none; outline: none; padding: 0;
        }
        .dot.active { background: var(--accent-color); width: 26px; border-radius: 4px; }


        @media (max-width: 600px) {
            .tes-card { padding: 2.8rem 1.6rem 2rem; }
            .slide-content { font-size: 0.95rem; }
        }

        /* ── Footer ── */
        .modern-footer { background-color: var(--primary-color); color: white; padding: 4rem 0 0; border-top: 4px solid var(--accent-color); }
        .modern-footer-grid { display: grid; grid-template-columns: 4fr 2fr 3fr 3fr; gap: 2.5rem; max-width: 1200px; margin: 0 auto; padding: 0 1rem 3rem; }
        .modern-footer-logo { display: flex; align-items: center; gap: 0.8rem; margin-bottom: 1.5rem; }
        .modern-footer-logo-box { height: 40px; width: 40px; background: white; color: var(--primary-color); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.3rem; flex-shrink: 0; }
        .modern-footer-logo-text { font-size: 1.2rem; font-weight: bold; font-family: 'Playfair Display', serif; }
        .modern-footer h4 { font-size: 1rem; margin-bottom: 1.2rem; color: var(--accent-color); font-weight: bold; font-family: 'Playfair Display', serif; }
        .modern-footer p, .modern-footer a { color: #aaa; font-size: 0.88rem; line-height: 1.8; text-decoration: none; }
        .modern-footer a:hover { color: white; }
        .modern-footer-links { display: flex; flex-direction: column; gap: 0.7rem; }
        .modern-footer-links a { display: flex; align-items: center; gap: 0.5rem; transition: all 0.3s ease; }
        .modern-footer-links a:hover { padding-left: 0.5rem; color: white; }
        .modern-footer-contact { display: flex; flex-direction: column; gap: 1rem; }
        .modern-footer-contact-item { display: flex; gap: 0.8rem; align-items: flex-start; }
        .modern-footer-contact-item i { color: var(--accent-color); margin-top: 0.2rem; flex-shrink: 0; }
        .modern-footer-map { background: rgba(255,255,255,0.05); border-radius: 8px; padding: 0.5rem; height: 200px; }
        .modern-footer-map iframe { width: 100%; height: 100%; border-radius: 4px; border: 0; }
        .modern-footer-bottom { background: rgba(0,0,0,0.3); padding: 1.5rem 0; text-align: center; font-size: 0.85rem; color: #888; }
        .social-links { display: flex; gap: 1rem; margin-top: 1rem; }
        .social-links a { width: 38px; height: 38px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; transition: all 0.3s ease; }
        .social-links a:hover { background: var(--accent-color); transform: translateY(-3px); }

        /* ── Scroll Animations ── */
        .animate-on-scroll { opacity: 0; transform: translateY(40px); transition: opacity 0.8s ease-out, transform 0.8s ease-out; will-change: opacity, transform; }
        .animate-on-scroll.visible { opacity: 1; transform: translateY(0); }

        /* ── Lightbox ── */
        .lightbox { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.92); display: none; justify-content: center; align-items: center; z-index: 10000; padding: 1rem; }
        .lightbox.active { display: flex; }
        .lightbox-content { max-width: 90vw; max-height: 90vh; position: relative; }
        .lightbox-content img { max-width: 90vw; max-height: 85vh; object-fit: contain; border-radius: 5px; display: block; }
        .lightbox-close { position: absolute; top: -40px; right: 0; color: white; font-size: 2rem; cursor: pointer; transition: transform 0.3s ease; background: none; border: none; line-height: 1; padding: 0; }
        .lightbox-close:hover { transform: rotate(90deg); }

        /* ════════════════════
           RESPONSIVE
        ════════════════════ */
        @media (max-width: 1100px) {
            .modern-team-grid { grid-template-columns: repeat(2,1fr); }
            .modern-footer-grid { grid-template-columns: 1fr 1fr; gap: 2rem; }
        }

        @media (max-width: 900px) {
            .about-container,
            .institute-stats-container,
            .why-choose-container { flex-direction: column; gap: 2rem; }
            .about-image { order: -1; }
            .about-image::before { display: none; }
            .distincts-wrapper { grid-template-columns: 1fr; gap: 2rem; }

            .campus-gallery-grid {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: 220px 200px 200px;
                grid-template-areas:
                    "a a"
                    "b c"
                    "d e";
            }

            .success-slides { height: 380px; }
            .success-slide img { height: 380px; }
        }

        @media (max-width: 768px) {
            header { background-color: rgba(255,255,255,0.97) !important; backdrop-filter: none !important; -webkit-backdrop-filter: none !important; }
            .logo-text .ideal { font-size: 1.6rem; }
            .logo-text .institute { font-size: 1rem; }
            .logo-image img { height: 40px; width: 40px; }
            .menu-toggle { display: block; }
            nav > .nav-apply-btn { display: none; }
            .nav-menu {
                position: fixed; top: 64px; left: -100%; width: 100%;
                height: calc(100vh - 64px); background-color: #ffffff;
                flex-direction: column; align-items: stretch; justify-content: flex-start;
                padding: 1rem 1.5rem 3rem; overflow-y: auto;
                transition: left 0.4s cubic-bezier(0.175,0.885,0.32,1.275);
                box-shadow: 4px 0 20px rgba(0,0,0,0.15);
                border-top: 2px solid var(--accent-color);
                margin: 0; gap: 0;
            }
            .nav-menu.active { left: 0; }
            .nav-menu li { margin: 0; width: 100%; border-bottom: 1px solid #f0f0f0; }
            .nav-menu li:last-child { border-bottom: none; }
            .nav-menu > li > a { padding: 0.9rem 0; font-size: 1rem; color: var(--primary-color); display: flex; justify-content: space-between; align-items: center; }
            .nav-menu a::after { display: none; }
            .dropdown { position: static; opacity: 1 !important; visibility: visible !important; transform: none !important; box-shadow: none; border-radius: 6px; background: #f5f7fa; min-width: 100%; display: none; margin: 0.25rem 0 0.5rem; }
            .nav-menu li.mob-open .dropdown { display: block; }
            .dropdown a { padding: 0.65rem 1rem 0.65rem 1.25rem; font-size: 0.88rem; border-bottom: 1px solid #eaecf0; }
            .dropdown a::after { display: none; }
            .dropdown a:hover { padding-left: 1.5rem; }

            .hero-content { padding: 0 1.5rem 3.5rem; max-width: 100%; }
            .hero-content h1 { white-space: normal; }

            .modern-team-grid { grid-template-columns: repeat(2,1fr); gap: 1.25rem; }
            .modern-team-image-wrapper { height: auto; aspect-ratio: 3/4; }
            .modern-team-image-wrapper img { object-fit: contain; object-position: center top; }
            .modern-team-info-box { padding: 1rem; margin: 0; top: 0; }
            .modern-team-info-box h3 { font-size: 1rem; }

            .about-features-grid { grid-template-columns: repeat(2,1fr); }
            .about-footer { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .helpline-info { align-items: flex-start; }
            .helpline-numbers { flex-direction: column; gap: 0.6rem; justify-content: flex-start; }

            .distincts-grid-left { grid-template-columns: 1fr; gap: 1rem; }
            .contact-form-wrapper { padding: 2rem 1.5rem; }

            .campus-gallery-grid {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: 180px 160px 160px;
                grid-template-areas:
                    "a a"
                    "b c"
                    "d e";
            }

            .success-slides { height: 300px; }
            .success-slide img { height: 300px; }

            .stats-numbers { gap: 1rem; }
            .modern-footer-grid { grid-template-columns: 1fr; gap: 1.5rem; }
            .testimonials-container { padding: 0 50px; min-height: 380px; }
        }

        @media (max-width: 480px) {
            .logo-text .ideal { font-size: 1.35rem; }
            .logo-text .institute { font-size: 0.88rem; }
            .hero-content { padding: 0 1rem 2.5rem; }
            .hero-content h1 { font-size: 1.4rem; }
            .hero-content p  { font-size: 0.88rem; }
            .accreditation-container { flex-direction: column; gap: 1rem; }
            .accreditation-card { min-width: 0; }
            .accreditation-icon { width: 55px; height: 55px; }
            .accreditation-title { font-size: 0.92rem; }
            .modern-team-grid { grid-template-columns: 1fr; }
            .modern-team-image-wrapper { height: auto; aspect-ratio: 4/3; }
            .modern-team-image-wrapper img { object-fit: contain; object-position: center top; }
            .modern-team-info-box { margin: 0; top: 0; }
            .about-features-grid { grid-template-columns: repeat(2,1fr); gap: 0.75rem; }
            .about-feature-box { padding: 1rem 0.5rem; }
            .about-feature-box i { font-size: 1.5rem; }
            .about-feature-box h4 { font-size: 0.72rem; }
            .helpline-number { font-size: 0.85rem; padding: 0.4rem 0.75rem; }

            .campus-gallery-grid {
                grid-template-columns: 1fr;
                grid-template-rows: repeat(5, 200px);
                grid-template-areas: "a" "b" "c" "d" "e";
            }

            .branch-card { height: 320px; }
            .branch-name { font-size: 1.5rem; }
            .stats-numbers { flex-direction: column; gap: 0.75rem; }
            .stat-percentage { font-size: 2rem; }
            .recruiter-logo { width: 140px; height: 80px; margin: 0 0.5rem; }
            .recruiters-track { animation-duration: 10s !important; }
            .testimonials-container { padding: 0 40px; }
            .slide-content { font-size: 0.88rem; }
            .slide-name { font-size: 1.1rem; }
            .distinct-box { padding: 1.5rem 1rem; }
            .distinct-icon-large { font-size: 2.2rem; }
            .distinct-title-lg { font-size: 1.1rem; }
            .contact-form-wrapper { padding: 1.5rem 1.25rem; }
            .contact-form-wrapper h3 { font-size: 1.5rem; }
            .success-slides { height: 240px; }
            .success-slide img { height: 240px; }
            .naac-badge h2 { font-size: 1.5rem; }
            .modern-footer { padding-top: 2.5rem; }
        }

        @media (max-width: 360px) {
            .logo-text .ideal { font-size: 1.15rem; }
            .logo-text .institute { display: none; }
            .hero-content h1 { font-size: 1.2rem; }
            .testimonials-container { padding: 0 30px; }
            .slider-nav-btn { width: 36px; height: 36px; font-size: 0.9rem; }
            .about-features-grid { grid-template-columns: repeat(2,1fr); }
        }
        .hero-video {
    background: #000 !important;
}
.hero::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: #000;
    z-index: -1;
}
    </style>
</head>
<body>

    <!-- ══ HERO ══ -->
    <section class="hero">
       <video autoplay muted loop playsinline preload="auto" class="hero-video" id="heroVideo"
    style="background:#000;">
    <source src="<?= $heroVideoSrc ?>" type="video/mp4">
</video>
        <div class="hero-overlay">
            <div class="hero-content">
                <h1 class="hero-title">
                    <?= htmlspecialchars($hero['title'] ?? 'Welcome to Ideal Institute of Technology') ?>
                </h1>
                <p class="hero-subtitle">
                    <?= htmlspecialchars($hero['description'] ?? 'Empowering students with knowledge, skills, and values to excel in a global society.') ?>
                </p>
            </div>
        </div>
    </section>

    <!-- ══ ACCREDITATION ══ -->
    <section class="accreditation-section">
        <div class="accreditation-container">
            <?php foreach ($acc_cards as $card):
                $accLink = trim($card['link'] ?? '');
                $accTag  = ($accLink === '' || $accLink === '#') ? 'div' : 'a';
                $accHref = ($accTag === 'a') ? ' href="' . htmlspecialchars($accLink) . '"' : '';
            ?>
            <<?= $accTag ?><?= $accHref ?>
               class="accreditation-card <?= htmlspecialchars($card['card_class'] ?? 'blue-card') ?> animate-on-scroll">
                <div class="accreditation-icon">
                    <img src="<?= htmlspecialchars(asset($card['image'] ?? '')) ?>"
                         alt="<?= htmlspecialchars($card['title'] ?? '') ?>" loading="lazy">
                </div>
                <div class="accreditation-content">
                    <h3 class="accreditation-title"><?= htmlspecialchars($card['title'] ?? '') ?></h3>
                    <?php if (!empty($card['subtitle'])): ?>
                    <p class="accreditation-subtitle"><?= htmlspecialchars($card['subtitle']) ?></p>
                    <?php endif; ?>
                    <p class="accreditation-description"><?= htmlspecialchars($card['description'] ?? '') ?></p>
                </div>
            </<?= $accTag ?>>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ══ TEAM ══ -->
    <section class="modern-team-section">
        <div class="section-header animate-on-scroll">
            <div class="section-subtitle">Leadership</div>
            <h2 class="section-title"><?= htmlspecialchars($team_s['title'] ?? 'Meet Our Team') ?></h2>
            <div class="section-divider"></div>
        </div>
        <div class="modern-team-grid">
            <?php foreach ($team_members as $member): ?>
            <div class="modern-team-card animate-on-scroll">
                <div class="modern-team-image-wrapper">
                    <img src="<?= htmlspecialchars(asset($member['image'] ?? '')) ?>"
                         alt="<?= htmlspecialchars($member['name'] ?? '') ?>" loading="lazy">
                </div>
                <div class="modern-team-info-box">
                    <h3><?= htmlspecialchars($member['name'] ?? '') ?></h3>
                    <div class="position"><?= htmlspecialchars($member['position'] ?? '') ?></div>
                    <p><?= strip_tags($member['description'] ?? '', '<br><strong><em>') ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ══ ABOUT US ══ -->
    <section class="about-us-section" id="about">
        <div class="about-container">
            <div class="about-content">
                <div class="section-header animate-on-scroll">
                    <div class="section-subtitle">About Us</div>
                    <h2 class="section-title"><?= htmlspecialchars($about['title'] ?? 'IDEAL INSTITUTE OF TECHNOLOGY') ?></h2>
                    <div class="section-divider"></div>
                </div>
                <div class="about-text animate-on-scroll">
                    <?= $about['description'] ?? '' ?>
                </div>
                <div class="about-features-grid">
                    <?php
                    $features = $about_d['features'] ?? [
                        ['icon' => 'fas fa-graduation-cap',     'label' => 'BEST EDUCATION',   'link' => '#'],
                        ['icon' => 'fas fa-chalkboard-teacher', 'label' => 'BEST FACULTY',     'link' => '#'],
                        ['icon' => 'fas fa-briefcase',          'label' => 'BEST PLACEMENTS',  'link' => '#'],
                        ['icon' => 'fas fa-tree',               'label' => 'BEST ENVIRONMENT', 'link' => '#'],
                    ];
                    foreach ($features as $feat):
                        $fLink = trim($feat['link'] ?? '');
                        $fTag  = ($fLink === '' || $fLink === '#') ? 'div' : 'a';
                        $fHref = ($fTag === 'a') ? ' href="' . htmlspecialchars($fLink) . '"' : '';
                    ?>
                    <<?= $fTag ?><?= $fHref ?> class="about-feature-box">
                        <i class="<?= htmlspecialchars($feat['icon'] ?? 'fas fa-star') ?>"></i>
                        <h4><?= htmlspecialchars($feat['label'] ?? '') ?></h4>
                    </<?= $fTag ?>>
                    <?php endforeach; ?>
                </div>
                <div class="about-footer animate-on-scroll">
                    <?php
                    $readMoreLink = htmlspecialchars($about_d['read_more_link'] ?? 'vision.html');
                    $readMoreText = htmlspecialchars($about_d['read_more_text'] ?? 'Read More');
                    $phone1       = htmlspecialchars($about_d['phone1']         ?? '0884-2363345');
                    $phone2       = htmlspecialchars($about_d['phone2']         ?? '9121214421');
                    $helpLabel    = htmlspecialchars($about_d['helpline_label'] ?? '(24/7) Helpline');
                    $tel1 = preg_replace('/[^0-9+]/', '', $phone1);
                    $tel2 = preg_replace('/[^0-9+]/', '', $phone2);
                    ?>
                    <a href="<?= $readMoreLink ?>" class="read-more-btn"><?= $readMoreText ?></a>
                    <div class="helpline-info">
                        <div class="helpline-numbers">
                            <a href="tel:<?= $tel1 ?>" class="helpline-number">
                                <i class="fas fa-phone-alt"></i><span><?= $phone1 ?></span>
                            </a>
                            <a href="tel:<?= $tel2 ?>" class="helpline-number">
                                <i class="fas fa-mobile-alt"></i><span><?= $phone2 ?></span>
                            </a>
                        </div>
                        <div class="helpline-label"><?= $helpLabel ?></div>
                    </div>
                </div>
            </div>
            <div class="about-image animate-on-scroll">
                <img src="<?= htmlspecialchars(asset($about_d['image'] ?? '../assets/images/Home images/ideal_logo.jpg')) ?>"
                     alt="<?= htmlspecialchars($about['title'] ?? 'About') ?>" loading="lazy">
            </div>
        </div>
    </section>

    <!-- ══ WHY CHOOSE US ══ -->
    <section class="why-choose-section">
        <div class="why-choose-container">
            <div class="why-choose-content">
                <div class="section-header animate-on-scroll">
                    <div class="section-subtitle">Excellence</div>
                    <h2 class="section-title"><?= htmlspecialchars($why['title'] ?? 'Why Choose Us!') ?></h2>
                    <div class="section-divider"></div>
                </div>
                <?php $naacGrade = htmlspecialchars($why_d['naac_grade'] ?? 'Achieved NAAC A+'); ?>
                <div class="naac-badge"><h2><?= $naacGrade ?></h2></div>
                <div class="naac-description">
                    <p><?= strip_tags($why['description'] ?? '', '<br><strong><em><a><p>') ?></p>
                </div>
                <?php
                $whyLink    = htmlspecialchars($why_d['view_more_link'] ?? 'naac.html');
                $whyBtnText = htmlspecialchars($why_d['view_more_text'] ?? 'View More');
                ?>
                <div style="text-align:center;margin-top:1.5rem;">
                    <a href="<?= $whyLink ?>" class="view-more-btn"><?= $whyBtnText ?></a>
                </div>
            </div>
            <div class="why-choose-media animate-on-scroll">
                <?php
                $whyMediaType = $why_d['media_type'] ?? 'image';
                $whyMediaSrc = htmlspecialchars(asset($why_d['media_src'] ?? 'assets/images/Home images/NAAC A+ (1).png'));
                $whyMediaAlt  = htmlspecialchars($why_d['media_alt'] ?? 'NAAC A+ Accreditation');
                if ($whyMediaType === 'video'): ?>
                <video autoplay muted loop playsinline>
                    <source src="<?= $whyMediaSrc ?>" type="video/mp4">
                </video>
                <?php else: ?>
                <img src="<?= $whyMediaSrc ?>" alt="<?= $whyMediaAlt ?>" loading="lazy">
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ══════════════════════════════════════════
         SUCCESSES SLIDER — SMOOTH SLIDE
    ═══════════════════════════════════════════ -->
    <section class="successes-section">
        <div class="successes-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Achievements</div>
                <h2 class="section-title"><?= htmlspecialchars($suc_s['title'] ?? 'Our Successes') ?></h2>
                <div class="section-divider"></div>
            </div>

            <div class="success-stage">
                <!-- Slides — smooth horizontal slide -->
                <div class="success-slides" id="sucSlides">
                    <div class="success-slides-inner" id="sucInner">
                        <?php foreach ($slides as $sl): ?>
                        <div class="success-slide">
                            <img src="<?= htmlspecialchars(asset($sl['image'] ?? '')) ?>"
                                 alt="<?= htmlspecialchars($sl['alt'] ?? '') ?>" loading="lazy">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Arrow buttons (appear on hover) -->
                <button class="suc-arr prev" onclick="moveSuc(-1)" aria-label="Previous">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="suc-arr next" onclick="moveSuc(1)" aria-label="Next">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>

            <!-- Pill dot navigation -->
            <div class="suc-dots" id="sucDots">
                <?php foreach ($slides as $i => $sl): ?>
                <button class="suc-dot <?= $i === 0 ? 'active' : '' ?>"
                        onclick="goSuc(<?= $i ?>)" aria-label="Slide <?= $i + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ══ DISTINCTS ══ -->
    <section class="distincts-section" id="distincts">
        <div class="section-header animate-on-scroll">
            <div class="section-subtitle">Services</div>
            <h2 class="section-title"><?= htmlspecialchars($dist_s['title'] ?? 'DISTINCTS') ?></h2>
            <div class="section-divider"></div>
        </div>
        <div class="distincts-wrapper">
            <div class="distincts-grid-left">
                <?php foreach ($dist_boxes as $box):
                    $dLink = trim($box['link'] ?? '');
                    $dTag  = ($dLink === '' || $dLink === '#') ? 'div' : 'a';
                    $dHref = ($dTag === 'a') ? ' href="' . htmlspecialchars($dLink) . '"' : '';
                ?>
                <<?= $dTag ?><?= $dHref ?> class="distinct-box animate-on-scroll">
                    <div class="distinct-icon-large"><i class="<?= htmlspecialchars($box['icon'] ?? 'fas fa-star') ?>"></i></div>
                    <h3 class="distinct-title-lg"><?= htmlspecialchars($box['title'] ?? '') ?></h3>
                    <p class="distinct-desc-sm"><?= htmlspecialchars($box['description'] ?? '') ?></p>
                    <div class="distinct-overlay">
                        <div class="click-here-text">Click Here</div>
                        <i class="<?= htmlspecialchars($box['click_icon'] ?? 'fas fa-arrow-right') ?> click-here-icon"></i>
                    </div>
                </<?= $dTag ?>>
                <?php endforeach; ?>
                <!-- Announcements box — never navigates -->
                <div class="distinct-box animate-on-scroll"
                     style="justify-content:flex-start;padding-top:1.5rem;align-items:flex-start;cursor:default;">
                    <div class="distinct-icon-large" style="margin-bottom:.5rem;align-self:center;">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h3 class="distinct-title-lg" style="font-size:1.1rem;margin-bottom:0.75rem;align-self:center;">
                        <?= htmlspecialchars($ann_s['title'] ?? 'Announcements') ?>
                    </h3>
                    <div class="announcements-list-box">
                        <?php foreach ($announcements as $ann): ?>
                        <div class="announcement-mini"><?= htmlspecialchars($ann['text'] ?? '') ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php
            $cfAction     = htmlspecialchars($cf_d['action']      ?? 'send_feedback.php');
            $cfTitle      = htmlspecialchars($cf_s['title']       ?? "Let's get in touch");
            $cfDesc       = htmlspecialchars($cf_s['description'] ?? 'Have questions? Send us a message.');
            $cfSubmitText = htmlspecialchars($cf_d['submit_text'] ?? 'Submit');
            $branchOpts   = $cf_d['branch_options'] ?? [
                ['value'=>'CSE', 'label'=>'Computer Science and Engineering'],
                ['value'=>'AIML','label'=>'AI & ML'],
                ['value'=>'CS',  'label'=>'Computer Science'],
                ['value'=>'ECE', 'label'=>'Electronics & Communication Engineering'],
                ['value'=>'ME',  'label'=>'Mechanical Engineering'],
                ['value'=>'EEE', 'label'=>'Electrical & Electronics Engineering'],
            ];
            ?>
            <div class="contact-form-wrapper animate-on-scroll">
                <h3><?= $cfTitle ?></h3>
                <p><?= $cfDesc ?></p>
                <form action="<?= $cfAction ?>" method="POST">
                    <div class="form-group"><input type="text" name="name" placeholder="YOUR NAME." required></div>
                    <div class="form-group"><input type="email" name="email" placeholder="YOUR EMAIL." required></div>
                    <div class="form-group"><input type="tel" name="mobile" placeholder="YOUR MOBILE No." required></div>
                    <div class="form-group">
                        <select name="branch" required>
                            <option value="" disabled selected>Select a branch.</option>
                            <?php foreach ($branchOpts as $opt): ?>
                            <option value="<?= htmlspecialchars($opt['value'] ?? '') ?>"><?= htmlspecialchars($opt['label'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><textarea name="message" placeholder="Leave a message here" required></textarea></div>
                    <button type="submit" class="submit-btn"><?= $cfSubmitText ?></button>
                </form>
            </div>
        </div>
    </section>

    <!-- ══════════════════════════════════════════
         CAMPUS GALLERY — REDESIGNED
    ═══════════════════════════════════════════ -->
    <section class="campus-gallery-section">
        <div class="campus-gallery-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Campus Life</div>
                <h2 class="section-title"><?= htmlspecialchars($gal_s['title'] ?? 'Campus Gallery') ?></h2>
                <div class="section-divider"></div>
            </div>
            <div class="campus-gallery-grid">
                <?php foreach ($gallery as $img): ?>
                <div class="campus-gallery-item animate-on-scroll"
                     data-src="<?= htmlspecialchars(asset($img['image'] ?? '')) ?>">
                    <img src="<?= htmlspecialchars(asset($img['image'] ?? '')) ?>"
                         alt="<?= htmlspecialchars($img['title'] ?? '') ?>" loading="lazy">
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

    <!-- ══ BRANCHES ══ -->
    <section class="branches-section">
        <div class="branches-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Academic Programs</div>
                <h2 class="section-title"><?= htmlspecialchars($bra_s['title'] ?? 'OUR BRANCHES') ?></h2>
                <div class="section-divider"></div>
            </div>
            <div class="branches-grid">
                <?php foreach ($branches as $branch): ?>
                <div class="branch-card animate-on-scroll">
                    <div class="branch-bg-image"
                         style="background-image:url('<?= htmlspecialchars(asset($branch['image'] ?? '')) ?>')"></div>
                    <div class="branch-overlay">
                        <div class="branch-content">
                            <span class="branch-category"><?= htmlspecialchars($branch['category'] ?? '') ?></span>
                            <h3 class="branch-name"><?= htmlspecialchars($branch['name'] ?? '') ?></h3>
                            <p class="branch-description"><?= strip_tags($branch['description'] ?? '', '<br><strong><em>') ?></p>
                            <div class="branch-btn-wrapper">
                                <a href="<?= htmlspecialchars($branch['link'] ?? '#') ?>" class="branch-view-btn">View More</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ══ STATS ══ -->
    <section class="institute-stats-section">
        <div class="institute-stats-container">
            <div class="stats-content">
                <div class="section-header animate-on-scroll">
                    <div class="section-subtitle">Excellence</div>
                    <h2 class="section-title"><?= htmlspecialchars($stats_s['title'] ?? 'IDEAL INSTITUTE OF TECHNOLOGY') ?></h2>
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
            <div class="stats-media animate-on-scroll">
                <?php
                $stMediaType   = $stats_d['media_type']   ?? 'video';
                $stMediaSrc    = htmlspecialchars(asset($stats_d['media_src']    ?? 'assets/video/videoportal.mp4'));
$stMediaPoster = htmlspecialchars(asset($stats_d['media_poster'] ?? ''));
                if ($stMediaType === 'image'): ?>
                <img src="<?= $stMediaSrc ?>" alt="<?= htmlspecialchars($stats_s['title'] ?? '') ?>" loading="lazy">
                <?php else: ?>
                <video autoplay muted loop playsinline <?= $stMediaPoster ? 'poster="'.$stMediaPoster.'"' : '' ?>>
                    <source src="<?= $stMediaSrc ?>" type="video/mp4">
                </video>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ══ RECRUITERS ══ -->
    <section class="recruiters-section">
        <div class="recruiters-container">
            <div class="section-header animate-on-scroll">
                <div class="section-subtitle">Partnerships</div>
                <h2 class="section-title"><?= htmlspecialchars($rec_s['title'] ?? 'Our Recruiters') ?></h2>
                <div class="section-divider"></div>
            </div>
            <div class="recruiters-slider">
                <div class="recruiters-track">
                    <?php foreach ($recruiters_loop as $rec): ?>
                    <div class="recruiter-logo">
                        <img src="<?= htmlspecialchars(asset($rec['logo'] ?? '')) ?>"
                             alt="<?= htmlspecialchars($rec['name'] ?? '') ?>" loading="lazy">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ TESTIMONIALS ══ -->
    <section class="testimonials-section">
        <div class="section-header animate-on-scroll">
            <div class="section-subtitle">Testimonials</div>
            <h2 class="section-title"><?= htmlspecialchars($tes_s['title'] ?? 'What Our Students Say!') ?></h2>
            <div class="section-divider"></div>
        </div>
        <div class="testimonials-container">
            <div class="tes-viewport">
                <div class="tes-track" id="tesTrack">
                    <?php foreach ($testimonials as $i => $t): ?>
                    <div class="testimonial-slide" data-index="<?= $i ?>">
                        <div class="tes-card">
                            <p class="slide-content">"<?= strip_tags($t['content'] ?? '', '<br><strong><em>') ?>"</p>
                            <div class="tes-wave-divider"></div>
                            <img src="<?= htmlspecialchars(asset($t['avatar'] ?? '')) ?>"
                                 alt="<?= htmlspecialchars($t['name'] ?? '') ?>"
                                 class="slide-avatar" loading="lazy">
                            <div class="slide-stars">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="fas fa-star<?= $s > ($t['stars'] ?? 5) ? '-half-alt' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <h3 class="slide-name"><?= htmlspecialchars($t['name'] ?? '') ?></h3>
                            <span class="slide-role"><?= htmlspecialchars($t['role'] ?? '') ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="tes-controls">
                <button class="slider-nav-btn" id="tesPrev" aria-label="Previous">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="slider-dots" id="tesDots">
                    <?php foreach ($testimonials as $i => $t): ?>
                    <button class="dot <?= $i === 0 ? 'active' : '' ?>"
                            data-dot="<?= $i ?>" aria-label="Testimonial <?= $i+1 ?>"></button>
                    <?php endforeach; ?>
                </div>
                <button class="slider-nav-btn" id="tesNext" aria-label="Next">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    <!-- ══ FOOTER ══ -->
    <?php
    $foot_logo_text   = $foot_d['logo_text']       ?? 'Ideal Institute';
    $foot_logo_letter = $foot_d['logo_letter']     ?? 'I';
    $foot_about_text  = $foot_d['about_text']      ?? 'Ideal Institute of Technology is committed to providing quality education and fostering innovation in engineering and technology, creating leaders of tomorrow.';
    $foot_fb          = $foot_d['social_facebook']  ?? 'https://www.facebook.com/IdealInstituteOfTechnologyKakinada';
    $foot_yt          = $foot_d['social_youtube']   ?? 'https://www.youtube.com/@idealinstituteoftechnology3053';
    $foot_ig          = $foot_d['social_instagram'] ?? 'https://www.instagram.com/ideal_engineering_campus_kkd/';
    $foot_li          = $foot_d['social_linkedin']  ?? 'https://www.linkedin.com/school/ideal-institute-of-technology-vidyut-nagar-kakinada-533003-cc-6k-/?originalSubdomain=in';
    $foot_ql_title    = $foot_d['quicklinks_title'] ?? 'Quick Links';
    $foot_quicklinks  = $foot_d['quicklinks']       ?? [
        ['label'=>'Home',   'url'=>'?slug=home'],
        ['label'=>'Join Us','url'=>'home.php#distincts'],
        ['label'=>'Apply',  'url'=>'apply.php'],
    ];
    $foot_contact_title   = $foot_d['contact_title']   ?? 'Contact Us';
    $foot_address         = $foot_d['address']          ?? 'Ideal Institute of Technology,<br>Kakinada, Andhra Pradesh';
    $foot_phone           = $foot_d['phone']             ?? '+91 9121214421';
    $foot_email           = $foot_d['email']             ?? 'info@idealtech.ac.in';
    $foot_map_embed       = $foot_d['map_embed']         ?? 'https://maps.google.com/maps?width=100%25&height=600&hl=en&q=Ideal%20Institute%20of%20Technology,%20Kakinada,%20Andhra%20Pradesh&t=&z=14&ie=UTF8&iwloc=B&output=embed';
    $foot_copyright       = $foot_d['copyright']         ?? '&copy; ' . date('Y') . ' Ideal Institute of Technology. All Rights Reserved.';
    ?>
    <footer class="modern-footer">
        <div class="modern-footer-grid">
            <div>
                <div class="modern-footer-logo">
                    <div class="modern-footer-logo-box"><?= htmlspecialchars($foot_logo_letter) ?></div>
                    <div class="modern-footer-logo-text"><?= htmlspecialchars($foot_logo_text) ?></div>
                </div>
                <p style="margin-bottom:1.5rem;"><?= strip_tags($foot_about_text, '<br><strong><em><a>') ?></p>
                <div class="social-links">
                    <?php if ($foot_fb): ?><a href="<?= htmlspecialchars($foot_fb) ?>"><i class="fab fa-facebook-f"></i></a><?php endif; ?>
                    <?php if ($foot_yt): ?><a href="<?= htmlspecialchars($foot_yt) ?>"><i class="fab fa-youtube"></i></a><?php endif; ?>
                    <?php if ($foot_ig): ?><a href="<?= htmlspecialchars($foot_ig) ?>"><i class="fab fa-instagram"></i></a><?php endif; ?>
                    <?php if ($foot_li): ?><a href="<?= htmlspecialchars($foot_li) ?>"><i class="fab fa-linkedin-in"></i></a><?php endif; ?>
                </div>
            </div>
            <div>
                <h4><?= htmlspecialchars($foot_ql_title) ?></h4>
                <div class="modern-footer-links">
                    <?php foreach ($foot_quicklinks as $ql): ?>
                    <a href="<?= htmlspecialchars($ql['url'] ?? '#') ?>">
                        <i class="fas fa-angle-right"></i> <?= htmlspecialchars($ql['label'] ?? '') ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <h4><?= htmlspecialchars($foot_contact_title) ?></h4>
                <div class="modern-footer-contact">
                    <?php if ($foot_address): ?>
                    <div class="modern-footer-contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?= $foot_address ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($foot_phone): ?>
                    <div class="modern-footer-contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <span><?= htmlspecialchars($foot_phone) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($foot_email): ?>
                    <div class="modern-footer-contact-item">
                        <i class="fas fa-envelope"></i>
                        <span><?= htmlspecialchars($foot_email) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <div class="modern-footer-map">
                    <iframe src="<?= htmlspecialchars($foot_map_embed) ?>"
                            allowfullscreen loading="lazy"></iframe>
                </div>
            </div>
        </div>
        <div class="modern-footer-bottom">
            <p><?= $foot_copyright ?></p>
        </div>
    </footer>

    <!-- Lightbox -->
    <div class="lightbox" id="lightbox">
        <div class="lightbox-content">
            <button class="lightbox-close" id="lightboxClose" aria-label="Close">&times;</button>
            <img src="" alt="Gallery Image" id="lightboxImage">
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         SCRIPTS
    ═══════════════════════════════════════════ -->
    <script>
    // ── Chat Modal ──
    (function() {
        const chatModalContainer = document.getElementById('chatModalContainer');
        const chatBtnToggle      = document.getElementById('chatBtnToggle');
        if (chatBtnToggle) {
            chatBtnToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                if (chatModalContainer)
                    chatModalContainer.style.display = chatModalContainer.style.display === 'block' ? 'none' : 'block';
            });
        }
        document.addEventListener('click', function(e) {
            if (chatModalContainer && chatModalContainer.style.display === 'block' &&
                !chatModalContainer.contains(e.target) && chatBtnToggle && !chatBtnToggle.contains(e.target))
                chatModalContainer.style.display = 'none';
        });
        if (chatModalContainer) chatModalContainer.addEventListener('click', e => e.stopPropagation());
    })();

    // ── Celebration Popup ──
    document.addEventListener("DOMContentLoaded", function() {
        const celebrationModal = document.getElementById('celebrationModal');
        const closeCelebration = document.getElementById('closeCelebration');
        const isNavigatingToDistincts = window.location.hash === '#distincts';
        const navigationEntries = performance.getEntriesByType("navigation");
        const isPageRefresh = navigationEntries.length > 0 &&
                              (navigationEntries[0].type === 'reload' ||
                               (navigationEntries[0].type === 'navigate' && sessionStorage.getItem('pageLoaded') === 'true'));
        const isExternalEntry   = document.referrer === '' || !document.referrer.includes(window.location.hostname);
        const clickedHomeButton = sessionStorage.getItem('clickedHomeButton') === 'true';
        const shouldSkipPopup   = sessionStorage.getItem('skipPopup') === 'true';
        const isBackNavigation  = sessionStorage.getItem('isBackNavigation') === 'true';

        if (!isNavigatingToDistincts && !shouldSkipPopup && !isBackNavigation &&
            (isPageRefresh || isExternalEntry || clickedHomeButton)) {
            if (celebrationModal) { celebrationModal.classList.add('show-popup'); document.body.classList.add('modal-active'); }
        }
        sessionStorage.setItem('pageLoaded', 'true');
        sessionStorage.removeItem('clickedHomeButton');
        sessionStorage.removeItem('isBackNavigation');
        sessionStorage.removeItem('skipPopup');

        if (closeCelebration) closeCelebration.addEventListener('click', function() {
            if (celebrationModal) { celebrationModal.classList.remove('show-popup'); document.body.classList.remove('modal-active'); }
        });
        if (celebrationModal) celebrationModal.addEventListener('click', function(e) {
            if (e.target === celebrationModal) { celebrationModal.classList.remove('show-popup'); document.body.classList.remove('modal-active'); }
        });
        document.querySelectorAll('a[href="Home.html"]').forEach(link => {
            link.addEventListener('click', function() {
                if (!this.href.includes('#distincts')) { sessionStorage.setItem('clickedHomeButton','true'); sessionStorage.removeItem('skipPopup'); sessionStorage.removeItem('isBackNavigation'); }
            });
        });
        document.querySelectorAll('a[href*="#distincts"]').forEach(l => l.addEventListener('click', () => sessionStorage.setItem('skipPopup','true')));
        window.addEventListener('pageshow', e => { if (e.persisted) { sessionStorage.setItem('skipPopup','true'); sessionStorage.setItem('isBackNavigation','true'); } });
        window.addEventListener('popstate', () => { sessionStorage.setItem('skipPopup','true'); sessionStorage.setItem('isBackNavigation','true'); });
        document.querySelectorAll('a').forEach(l => {
            if (l.href.includes(window.location.hostname) && !l.href.includes('Home.html') && !l.href.includes('#'))
                l.addEventListener('click', () => sessionStorage.setItem('skipPopup','true'));
        });
    });

    // ── Nav / Header ──
    const menuToggle = document.getElementById('menuToggle');
    const navMenu    = document.getElementById('navMenu');
    const header     = document.getElementById('header');

    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            const icon = menuToggle.querySelector('i');
            if (icon) { icon.classList.toggle('fa-bars'); icon.classList.toggle('fa-times'); }
        });
        navMenu.querySelectorAll('li > a').forEach(a => {
            const dd = a.parentElement.querySelector('.dropdown');
            if (dd && window.innerWidth <= 768) {
                a.addEventListener('click', function(e) {
                    e.preventDefault();
                    a.parentElement.classList.toggle('mob-open');
                });
            }
        });
    }

    if (window.innerWidth > 768) {
        document.querySelectorAll('.nav-menu > li').forEach(li => {
            const dd = li.querySelector('.dropdown');
            if (dd) {
                li.querySelector('a').addEventListener('click', e => e.preventDefault());
                li.addEventListener('mouseenter', () => dd.style.cssText = 'opacity:1;visibility:visible;transform:translateY(10px)');
                li.addEventListener('mouseleave', () => dd.style.cssText = 'opacity:0;visibility:hidden;transform:translateY(20px)');
            }
        });
        document.querySelectorAll('.submenu-item').forEach(item => {
            const sub = item.querySelector('.submenu');
            if (sub) {
                item.addEventListener('mouseenter', () => sub.style.cssText = 'opacity:1;visibility:visible;transform:translateX(0)');
                item.addEventListener('mouseleave', () => sub.style.cssText = 'opacity:0;visibility:hidden;transform:translateX(20px)');
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (navMenu && menuToggle && !navMenu.contains(e.target) && !menuToggle.contains(e.target)) {
            navMenu.classList.remove('active');
            const icon = menuToggle.querySelector('i');
            if (icon) { icon.classList.remove('fa-times'); icon.classList.add('fa-bars'); }
        }
    });

    window.addEventListener('scroll', () => {
        if (header) header.classList.toggle('scrolled', window.scrollY > 50);
    }, { passive: true });

    // ── Lightbox ──
    const lightbox      = document.getElementById('lightbox');
    const lightboxImage = document.getElementById('lightboxImage');
    const lightboxClose = document.getElementById('lightboxClose');
    document.querySelectorAll('.campus-gallery-item').forEach(item => {
        item.addEventListener('click', () => {
            lightboxImage.src = item.dataset.src || item.querySelector('img').src;
            lightbox.classList.add('active');
        });
    });
    if (lightboxClose) lightboxClose.addEventListener('click', () => lightbox.classList.remove('active'));
    if (lightbox) lightbox.addEventListener('click', e => { if (e.target === lightbox) lightbox.classList.remove('active'); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && lightbox) lightbox.classList.remove('active'); });

    // ── Animated Counters ──
    let counted = false;
    const statsSection = document.querySelector('.institute-stats-section');
    if (statsSection) {
        new IntersectionObserver(entries => {
            if (entries[0].isIntersecting && !counted) {
                counted = true;
                document.querySelectorAll('.counter').forEach(counter => {
                    const target = +counter.getAttribute('data-target');
                    let cur = 0; const inc = target / 120;
                    (function tick() {
                        cur = Math.min(cur + inc, target);
                        counter.innerText = Math.ceil(cur) + '%';
                        if (cur < target) requestAnimationFrame(tick);
                    })();
                });
            }
        }, { threshold: 0.5 }).observe(statsSection);
    }

    // ── Testimonials Slider ──
    (function () {
        const slides  = Array.from(document.querySelectorAll('.testimonial-slide'));
        const dots    = Array.from(document.querySelectorAll('#tesDots .dot'));
        const prevBtn = document.getElementById('tesPrev');
        const nextBtn = document.getElementById('tesNext');
        const total   = slides.length;
        if (!total) return;

        let cur = 0, autoTimer = null;

        function slideTo(n) {
            slides[cur].classList.remove('active');
            dots[cur].classList.remove('active');
            cur = ((n % total) + total) % total;
            slides[cur].classList.add('active');
            dots[cur].classList.add('active');
        }

        // show first slide
        slides[0].classList.add('active');

        if (prevBtn) prevBtn.addEventListener('click', () => { slideTo(cur - 1); restartTimer(); });
        if (nextBtn) nextBtn.addEventListener('click', () => { slideTo(cur + 1); restartTimer(); });
        dots.forEach((d, i) => d.addEventListener('click', () => { slideTo(i); restartTimer(); }));

        function startTimer()   { autoTimer = setInterval(() => slideTo(cur + 1), 4000); }
        function stopTimer()    { clearInterval(autoTimer); }
        function restartTimer() { stopTimer(); startTimer(); }

        const section = document.querySelector('.testimonials-section');
        if (section) {
            section.addEventListener('mouseenter', stopTimer);
            section.addEventListener('mouseleave', startTimer);
        }

        startTimer();
    })();

    // ══════════════════════════════════════════
    // SUCCESSES SLIDER — SMOOTH SLIDE JS
    // ══════════════════════════════════════════
    let si = 0;
    const sucInner  = document.getElementById('sucInner');
    const sucDotEls = document.querySelectorAll('#sucDots .suc-dot');
    const sucTotal  = sucDotEls.length;

    function goSuc(n) {
        if (!sucTotal || !sucInner) return;
        sucDotEls[si].classList.remove('active');
        si = ((n % sucTotal) + sucTotal) % sucTotal;
        sucInner.style.transform = 'translateX(-' + (si * 100) + '%)';
        sucDotEls[si].classList.add('active');
    }

    function moveSuc(d) { goSuc(si + d); }

    let sucTimer = null;
    function startSucTimer() { sucTimer = setInterval(function() { moveSuc(1); }, 4000); }
    function stopSucTimer()  { clearInterval(sucTimer); }
    startSucTimer();

    const sucStage = document.querySelector('.success-stage');
    if (sucStage) {
        sucStage.addEventListener('mouseenter', stopSucTimer);
        sucStage.addEventListener('mouseleave', startSucTimer);
    }

    // ── Smooth Scroll ──
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) { e.preventDefault(); window.scrollTo({ top: target.offsetTop - 80, behavior: 'smooth' }); }
        });
    });

    // ── Scroll Animations ──
    (function(){
        const obs = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) { entry.target.classList.add('visible'); obs.unobserve(entry.target); }
            });
        }, { threshold: 0.1, rootMargin: "0px 0px -40px 0px" });
        document.querySelectorAll('.animate-on-scroll').forEach(el => obs.observe(el));
    })();
    </script>
    <script>
    var v = document.getElementById('heroVideo');
    v.load();
    var p = v.play();
    if (p !== undefined) {
        p.catch(function() { v.muted = true; v.play(); });
    }
</script>
</body>
</html>
<?php include __DIR__ . '/includes/footer.php'; ?>