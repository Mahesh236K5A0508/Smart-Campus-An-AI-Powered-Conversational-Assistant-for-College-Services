<?php
// ================= DB CONNECTION =================
if (!isset($conn)) {
    include_once __DIR__ . "/../includes/db.php";
}

// ================= SITE SETTINGS =================
$settings = [
    'site_logo'    => '',
    'site_title'   => 'College Website',
    'site_tagline' => ''
];

$result = $conn->query("SELECT site_logo, site_title, site_tagline FROM site_settings LIMIT 1");
if ($result && $result->num_rows > 0) {
    $settings = $result->fetch_assoc();
}

// ================= LOGO PATH FIX =================
$logoToUse = null;

if (!empty($settings['site_logo'])) {
    $logoFile   = $settings['site_logo'];
    $uploadsDir = $_SERVER['DOCUMENT_ROOT'] . parse_url(BASE_URL, PHP_URL_PATH) . 'uploads/' . $logoFile;
    if (file_exists($uploadsDir)) {
        $logoToUse = BASE_URL . 'uploads/' . $logoFile;
    }
}

// Fallback: if DB logo not found, try assets/images/logo.png
if (!$logoToUse) {
    $assetLogoPath = $_SERVER['DOCUMENT_ROOT'] . parse_url(BASE_URL, PHP_URL_PATH) . 'assets/images/logo.png';
    if (file_exists($assetLogoPath)) {
        $logoToUse = BASE_URL . 'assets/images/logo.png';
    }
}

// Final fallback: placeholder
if (!$logoToUse) {
    $logoToUse = "https://via.placeholder.com/45x45/1a3b5d/ffffff?text=IIT";
}

// ================= SITE TITLE & TAGLINE =================
$siteTitle   = !empty($settings['site_title'])   ? $settings['site_title']   : 'College Website';
$siteTagline = !empty($settings['site_tagline']) ? $settings['site_tagline'] : 'Institute of Technology';

// ================= MENU FUNCTION =================
if (!function_exists('buildMenu')) {
    function buildMenu($parent = NULL) {
        global $conn;

        $sql = is_null($parent)
            ? "SELECT * FROM menus WHERE parent_id IS NULL AND deleted_at IS NULL ORDER BY menu_order"
            : "SELECT * FROM menus WHERE parent_id=" . (int)$parent . " AND deleted_at IS NULL ORDER BY menu_order";

        $res = $conn->query($sql);

        if ($res && $res->num_rows > 0) {
            echo "<ul class='nav-list'>";
            while ($m = $res->fetch_assoc()) {
                $hasChildren = $conn->query("SELECT 1 FROM menus WHERE parent_id={$m['id']} AND deleted_at IS NULL")->num_rows > 0;
                echo "<li class='nav-item'>";

                if ($m['link'] == 'home') {
                    echo "<a class='nav-link' href='" . BASE_URL . "home.php'>" . htmlspecialchars($m['title']) . "</a>";
                } elseif ($m['link'] == 'apply') {
                    echo "<a class='nav-link' href='" . BASE_URL . "apply.php'>" . htmlspecialchars($m['title']) . "</a>";
                } elseif ($m['link'] == 'join-us') {
                    echo "<a class='nav-link' href='" . BASE_URL . "join.php'>" . htmlspecialchars($m['title']) . "</a>";
                } elseif ($hasChildren) {
                    echo "<a class='nav-link' href='#'>" . htmlspecialchars($m['title']) . " <i class='fas fa-chevron-down dropdown-arrow'></i></a>";
                } else {
                    echo "<a class='nav-link' href='" . BASE_URL . "page.php?slug=" . htmlspecialchars($m['link']) . "'>" . htmlspecialchars($m['title']) . "</a>";
                }

                if ($hasChildren) {
                    echo "<div class='dropdown'>";
                    buildChildMenus($m['id']);
                    echo "</div>";
                }

                echo "</li>";
            }
            echo "</ul>";
        }
    }
}

// ================= CHILD MENU =================
if (!function_exists('buildChildMenus')) {
    function buildChildMenus($parentId) {
        global $conn;
        $parentId = (int)$parentId;
        $res = $conn->query("SELECT * FROM menus WHERE parent_id=$parentId AND deleted_at IS NULL ORDER BY menu_order");

        if ($res && $res->num_rows > 0) {
            while ($m = $res->fetch_assoc()) {
                $hasChildren = $conn->query("SELECT 1 FROM menus WHERE parent_id={$m['id']} AND deleted_at IS NULL")->num_rows > 0;

                if ($m['link'] == 'home') {
                    echo "<a href='" . BASE_URL . "home.php' class='dropdown-item'>" . htmlspecialchars($m['title']) . "</a>";
                } elseif ($m['link'] == 'apply') {
                    echo "<a href='" . BASE_URL . "apply.php' class='dropdown-item'>" . htmlspecialchars($m['title']) . "</a>";
                } elseif ($m['link'] == 'join-us') {
                    echo "<a href='" . BASE_URL . "home.php#distincts' class='dropdown-item'>" . htmlspecialchars($m['title']) . "</a>";
                } elseif ($hasChildren) {
                    echo "<div class='submenu-item'>";
                    echo "<a class='dropdown-item' href='#'>" . htmlspecialchars($m['title']) . " <i class='fas fa-chevron-right submenu-arrow'></i></a>";
                    echo "<div class='submenu'>";
                    buildChildMenus($m['id']);
                    echo "</div>";
                    echo "</div>";
                } else {
                    echo "<a href='" . BASE_URL . "page.php?slug=" . htmlspecialchars($m['link']) . "' class='dropdown-item'>" . htmlspecialchars($m['title']) . "</a>";
                }
            }
        }
    }
}

// ================= CURRENT PAGE =================
$currentSlug = isset($_GET['slug']) ? $_GET['slug'] : 'home';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteTitle) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php if (!isset($hideNavbar)) { ?>
<header class="site-header" id="header">
    <div class="header-container">

        <!-- LOGO — dynamically loaded from site_settings DB -->
        <a href="<?= BASE_URL ?>" class="logo-container">
            <div class="logo-image">
                <img
                    src="<?= htmlspecialchars($logoToUse) ?>"
                    alt="<?= htmlspecialchars($siteTitle) ?>"
                    style="height: 55px; width: auto; object-fit: contain; display: block;"
                    onerror="this.src='https://via.placeholder.com/45x45/1a3b5d/ffffff?text=IIT';"
                >
            </div>
            <div class="logo-text">
                <span class="ideal"><?= htmlspecialchars($siteTitle) ?></span>
                <span class="institute"><?= htmlspecialchars($siteTagline) ?></span>
            </div>
        </a>

        <!-- NAVIGATION -->
        <nav class="main-nav" id="mainNav">
            <?php buildMenu(); ?>
        </nav>

        <!-- APPLY BUTTON -->
        <a href="<?= BASE_URL ?>apply.php" class="nav-apply-btn pulse">
            Apply Now
        </a>

        <!-- MOBILE MENU -->
        <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
            <span class="toggle-icon"></span>
        </button>

    </div>
</header>

<?php } ?>
<script>
(function(){
    var toggle = document.getElementById('menuToggle');
    var nav    = document.getElementById('mainNav');
    if (!toggle || !nav) return;

    function openNav() {
        nav.classList.add('mobile-open');
        toggle.classList.add('nav-is-open');
    }
    function closeNav() {
        nav.classList.remove('mobile-open');
        toggle.classList.remove('nav-is-open');
        // Also reset all open dropdowns
        nav.querySelectorAll('.mob-open').forEach(function(x){
            x.classList.remove('mob-open');
        });
    }

    toggle.addEventListener('click', function(e){
        e.stopPropagation();
        nav.classList.contains('mobile-open') ? closeNav() : openNav();
    });

    nav.querySelectorAll('.nav-item > .nav-link').forEach(function(a){
        a.addEventListener('click', function(e){
            if (!nav.classList.contains('mobile-open')) return;
            var li = a.parentElement;
            if (!li.querySelector('.dropdown')) return;
            e.preventDefault(); e.stopPropagation();
            var was = li.classList.contains('mob-open');
            nav.querySelectorAll('.nav-item').forEach(function(x){ x.classList.remove('mob-open'); });
            if (!was) li.classList.add('mob-open');
        });
    });

    nav.querySelectorAll('.submenu-item > .dropdown-item').forEach(function(a){
        a.addEventListener('click', function(e){
            if (!nav.classList.contains('mobile-open')) return;
            var item = a.parentElement;
            if (!item.querySelector('.submenu')) return;
            e.preventDefault(); e.stopPropagation();
            item.classList.toggle('mob-open');
        });
    });

    document.addEventListener('click', function(e){
        if (!nav.classList.contains('mobile-open')) return;
        if (!nav.contains(e.target) && !toggle.contains(e.target)) {
            closeNav();
        }
    });

    window.addEventListener('scroll', function(){ closeNav(); }, { passive: true });
    window.addEventListener('pageshow', function(){ closeNav(); });
})();
</script>