<?php
// admin/index.php
// Visiting /admin/ or /admin/index.php redirects to dashboard
// header.php handles the auth — if not logged in, goes to login first

// ── Auth check (no header.php — avoids its sidebar/wrapper layout) ──
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['admin'])) { header("Location: login.php"); exit; }

// ============================================================
// admin_homepage.php  –  COMBINED Full Homepage Admin Panel
// ============================================================

$DB_HOST = 'localhost';
$DB_USER = 'admin';
$DB_PASS = 'Ideal@2026';
$DB_NAME = 'college_website';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:2rem;color:red;">DB Error: ' . $conn->connect_error . '</div>');
}
$conn->set_charset('utf8mb4');

function jd($str) {
    if (!$str) return [];
    $d = json_decode($str, true);
    return is_array($d) ? $d : [];
}

// ── DETECT PROJECT ROOT ────────────────────────────────────────
function detectProjectRoot(): string {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$docRoot) $docRoot = realpath(dirname(__DIR__));
    $dir = realpath(__DIR__);
    for ($i = 0; $i < 5; $i++) {
        if (file_exists($dir.'/home.php') || file_exists($dir.'/index.php') || $dir === $docRoot) return $dir;
        $parent = realpath($dir.'/..');
        if (!$parent || $parent === $dir) break;
        $dir = $parent;
    }
    return $docRoot ?: realpath(__DIR__.'/..');
}

$projectRoot = detectProjectRoot();
$docRoot     = realpath($_SERVER['DOCUMENT_ROOT'] ?? $projectRoot);
$webBasePath = '/';
if ($docRoot && str_starts_with($projectRoot, $docRoot)) {
    $webBasePath = '/'.ltrim(str_replace($docRoot, '', $projectRoot), '/\\');
    $webBasePath = str_replace('\\', '/', $webBasePath);
    $webBasePath = rtrim($webBasePath, '/').'/';
}

$siteRoot = (strtolower(basename($projectRoot)) === 'admin') ? dirname($projectRoot) : $projectRoot;
$siteWebBase = (substr(rtrim($webBasePath,'/'), -6) === '/admin')
    ? substr(rtrim($webBasePath,'/'), 0, -6)
    : rtrim($webBasePath,'/');

// ── Build actual site home URL ─────────────────────────────────
$siteHomeUrl = $siteWebBase . '/home.php';
if (!file_exists($siteRoot . '/home.php') && file_exists($siteRoot . '/index.php')) {
    $siteHomeUrl = $siteWebBase . '/index.php';
}

// ════════════════════════════════════════════════════════════
// IMAGE UPLOAD AJAX  — ?action=upload_image
// ════════════════════════════════════════════════════════════
if (isset($_GET['action']) && $_GET['action'] === 'upload_image') {
    header('Content-Type: application/json; charset=utf-8');
    ob_clean();

    $imgDir = $siteRoot . '/uploads/';
    if (!is_dir($imgDir)) {
        @mkdir($imgDir, 0755, true);
    }

    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $codes = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize in php.ini.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form MAX_FILE_SIZE.',
            UPLOAD_ERR_PARTIAL    => 'File only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file selected.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server missing temp folder.',
            UPLOAD_ERR_CANT_WRITE => 'Server cannot write to disk.',
            UPLOAD_ERR_EXTENSION  => 'PHP extension blocked upload.',
        ];
        $code = $_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE;
        echo json_encode(['ok' => false, 'error' => $codes[$code] ?? "Upload error code: $code"]);
        exit;
    }

    $origName = basename($_FILES['image']['name']);
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed  = ['jpg','jpeg','png','gif','webp','svg','pdf'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid type. Allowed: JPG, PNG, GIF, WebP, SVG.']);
        exit;
    }

    $safeName = 'img_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext;
    $destPath = $imgDir . $safeName;

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
        echo json_encode([
            'ok'    => false,
            'error' => 'Move failed. Make sure ' . htmlspecialchars($imgDir) . ' is writable (chmod 755).'
        ]);
        exit;
    }

    $webPath = $siteWebBase . '/uploads/' . $safeName;
    echo json_encode(['ok' => true, 'path' => $webPath, 'name' => $safeName]);
    exit;
}

// ════════════════════════════════════════════════════════════
// VIDEO UPLOAD AJAX  — ?action=upload_video
// (used by Stats section media field)
// ════════════════════════════════════════════════════════════
if (isset($_GET['action']) && $_GET['action'] === 'upload_video') {
    header('Content-Type: application/json; charset=utf-8');
    ob_clean();

    $videoDir = $siteRoot . '/uploads/videos/';
    if (!is_dir($videoDir)) {
        @mkdir($videoDir, 0755, true);
    }

    if (empty($_FILES['video']['name']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        $codes = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize in php.ini.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form MAX_FILE_SIZE.',
            UPLOAD_ERR_PARTIAL    => 'File only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file selected.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server missing temp folder.',
            UPLOAD_ERR_CANT_WRITE => 'Server cannot write to disk.',
            UPLOAD_ERR_EXTENSION  => 'PHP extension blocked upload.',
        ];
        $code = $_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE;
        echo json_encode(['ok' => false, 'error' => $codes[$code] ?? "Upload error code: $code"]);
        exit;
    }

    $origName = basename($_FILES['video']['name']);
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed  = ['mp4','webm','ogg','mov'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid type. Allowed: MP4, WebM, OGG, MOV.']);
        exit;
    }

    $safeName = 'vid_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext;
    $destPath = $videoDir . $safeName;

    if (!move_uploaded_file($_FILES['video']['tmp_name'], $destPath)) {
        echo json_encode([
            'ok'    => false,
            'error' => 'Move failed. Make sure ' . htmlspecialchars($videoDir) . ' is writable (chmod 755).'
        ]);
        exit;
    }

    $webPath = $siteWebBase . '/uploads/videos/' . $safeName;
    echo json_encode(['ok' => true, 'path' => $webPath, 'name' => $safeName]);
    exit;
}

// ── VIDEO UPLOAD (Hero) ───────────────────────────────────────────────
$upload_msg   = '';
$upload_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_hero_video'])) {
    $videoDir = $siteRoot . '/uploads/videos/';
    if (!is_dir($videoDir)) @mkdir($videoDir, 0755, true);

    if (!empty($_FILES['hero_video']['name']) && $_FILES['hero_video']['error'] === UPLOAD_ERR_OK) {
        $origName = basename($_FILES['hero_video']['name']);
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed  = ['mp4','webm','ogg','mov'];

        if (!in_array($ext, $allowed)) {
            $upload_error = "Invalid file type. Allowed: mp4, webm, ogg, mov.";
        } else {
            $newName  = 'hero_'.date('Ymd_His').'_'.preg_replace('/[^a-zA-Z0-9._-]/','', $origName);
            $destPath = $videoDir.$newName;
            if (move_uploaded_file($_FILES['hero_video']['tmp_name'], $destPath)) {
                $videoWebPath = $siteWebBase.'/uploads/videos/'.$newName;
                $heroRow      = $conn->query("SELECT extra_data FROM homepage_content WHERE section_name='hero'")->fetch_assoc();
                $heroExtra    = jd($heroRow['extra_data'] ?? '');
                $heroExtra['video_src'] = $videoWebPath;
                $extraJson = json_encode($heroExtra, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
                $stmt = $conn->prepare("INSERT INTO homepage_content (section_name,extra_data) VALUES ('hero',?) ON DUPLICATE KEY UPDATE extra_data=VALUES(extra_data)");
                $stmt->bind_param('s',$extraJson);
                $stmt->execute();
                $stmt->close();
                $upload_msg = "✅ Video uploaded! Path: <code>".htmlspecialchars($videoWebPath)."</code>";
            } else {
                $upload_error = "Upload failed. Check that <code>".htmlspecialchars($videoDir)."</code> is writable.";
            }
        }
    } else {
        $errCodes = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds PHP upload_max_filesize in php.ini. Increase it in cPanel → PHP Settings.',
            UPLOAD_ERR_NO_FILE  => 'No file selected.',
        ];
        $code = $_FILES['hero_video']['error'] ?? UPLOAD_ERR_NO_FILE;
        $upload_error = $errCodes[$code] ?? "Upload error code: $code";
    }
}

// ── FETCH SECTIONS ─────────────────────────────────────────────
function fetchSections($conn) {
    $s = [];
    $r = $conn->query("SELECT * FROM homepage_content ORDER BY id");
    if ($r) while ($row = $r->fetch_assoc()) $s[$row['section_name']] = $row;
    return $s;
}
$sections     = fetchSections($conn);
$heroExtra    = jd($sections['hero']['extra_data'] ?? '');
$currentVideo = $heroExtra['video_src'] ?? ($webBasePath.'uploads/videos/videoportal.mp4');

// ── SAVE HANDLER ───────────────────────────────────────────────
$save_msg = ''; $save_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_section'])) {
    $sn    = $_POST['section_name']  ?? '';
    $title = $_POST['title']         ?? '';
    $desc  = $_POST['description']   ?? '';
    $extra = null;

    switch ($sn) {
        case 'hero':
            $existingExtra = jd($sections['hero']['extra_data'] ?? '');
            if (!empty($_POST['hero_video_path']))   $existingExtra['video_src']    = trim($_POST['hero_video_path']);
            if (!empty($_POST['hero_video_poster'])) $existingExtra['video_poster'] = trim($_POST['hero_video_poster']);
            $extra = json_encode($existingExtra, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'about':
            $features = [];
            foreach ($_POST['feat_icon'] ?? [] as $i => $icon) {
                $features[] = ['icon'=>trim($icon),'label'=>trim($_POST['feat_label'][$i]??''),'link'=>trim($_POST['feat_link'][$i]??'#')];
            }
            $extra = json_encode([
                'features'      => $features,
                'read_more_link'=> trim($_POST['read_more_link']??'#'),
                'read_more_text'=> trim($_POST['read_more_text']??'Read More'),
                'phone1'        => trim($_POST['phone1']??''),
                'phone2'        => trim($_POST['phone2']??''),
                'helpline_label'=> trim($_POST['helpline_label']??'(24/7) Helpline'),
                'image'         => trim($_POST['about_image']??''),
            ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'why_choose':
            $extra = json_encode([
                'naac_grade'    => trim($_POST['naac_grade']??''),
                'view_more_link'=> trim($_POST['view_more_link']??'#'),
                'view_more_text'=> trim($_POST['view_more_text']??'View More'),
                'media_type'    => trim($_POST['media_type']??'image'),
                'media_src'     => trim($_POST['media_src']??''),
                'media_alt'     => trim($_POST['media_alt']??''),
            ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'distinct_boxes':
            $boxes = [];
            foreach ($_POST['box_title'] ?? [] as $i => $bt) {
                $boxes[] = [
                    'icon'       => trim($_POST['box_icon'][$i]??'fas fa-star'),
                    'title'      => trim($bt),
                    'description'=> trim($_POST['box_desc'][$i]??''),
                    'link'       => trim($_POST['box_link'][$i]??'#'),
                    'click_icon' => trim($_POST['box_click_icon'][$i]??'fas fa-arrow-right'),
                ];
            }
            $extra = json_encode(['boxes'=>$boxes], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'contact_form':
            $branches = [];
            foreach ($_POST['branch_value'] ?? [] as $i => $val) {
                $branches[] = ['value'=>trim($val),'label'=>trim($_POST['branch_label'][$i]??'')];
            }
            $extra = json_encode([
                'action'         => trim($_POST['cf_action']??'send_feedback.php'),
                'submit_text'    => trim($_POST['cf_submit_text']??'Submit'),
                'branch_options' => $branches,
            ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'stats':
            $extra = json_encode([
                'succeed_students'=> (int)($_POST['succeed_students']??94),
                'placements'      => (int)($_POST['placements']??83),
                'media_type'      => trim($_POST['stats_media_type']??'video'),
                'media_src'       => trim($_POST['stats_media_src']??''),
                'media_poster'    => trim($_POST['stats_media_poster']??''),
            ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'accreditation':
            $cards = [];
            foreach ($_POST['acc_title'] ?? [] as $i => $t) {
                if (trim($t)) $cards[] = [
                    'title'      => trim($t),
                    'subtitle'   => trim($_POST['acc_subtitle'][$i]??''),
                    'description'=> trim($_POST['acc_desc'][$i]??''),
                    'image'      => trim($_POST['acc_image'][$i]??''),
                    'link'       => trim($_POST['acc_link'][$i]??'#'),
                    'card_class' => trim($_POST['acc_class'][$i]??'blue-card'),
                ];
            }
            $extra = json_encode($cards, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'team':
            $members = [];
            foreach ($_POST['member_name'] ?? [] as $i => $n) {
                if (trim($n)) $members[] = [
                    'name'       => trim($n),
                    'position'   => trim($_POST['member_position'][$i]??''),
                    'description'=> trim($_POST['member_desc'][$i]??''),
                    'image'      => trim($_POST['member_image'][$i]??''),
                ];
            }
            $extra = json_encode($members, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'announcements':
            $items = [];
            foreach ($_POST['announcement'] ?? [] as $a) if (trim($a)) $items[] = ['text'=>trim($a)];
            $extra = json_encode($items, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'successes':
            $slides = [];
            foreach ($_POST['slide_image'] ?? [] as $i => $img) {
                if (trim($img)) $slides[] = ['image'=>trim($img),'alt'=>trim($_POST['slide_alt'][$i]??'')];
            }
            $extra = json_encode($slides, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'gallery':
            $imgs = [];
            foreach ($_POST['gallery_image'] ?? [] as $i => $img) {
                if (trim($img)) $imgs[] = [
                    'image'      => trim($img),
                    'title'      => trim($_POST['gallery_title'][$i]??''),
                    'description'=> trim($_POST['gallery_desc'][$i]??''),
                    'category'   => trim($_POST['gallery_cat'][$i]??''),
                ];
            }
            $extra = json_encode($imgs, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'branches':
            $bs = [];
            foreach ($_POST['branch_name'] ?? [] as $i => $n) {
                if (trim($n)) $bs[] = [
                    'name'       => trim($n),
                    'category'   => trim($_POST['branch_category'][$i]??''),
                    'description'=> trim($_POST['branch_desc'][$i]??''),
                    'image'      => trim($_POST['branch_image'][$i]??''),
                    'link'       => trim($_POST['branch_link'][$i]??'#'),
                ];
            }
            $extra = json_encode($bs, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'testimonials':
            $ts = [];
            foreach ($_POST['test_name'] ?? [] as $i => $n) {
                if (trim($n)) $ts[] = [
                    'name'   => trim($n),
                    'role'   => trim($_POST['test_role'][$i]??''),
                    'content'=> trim($_POST['test_content'][$i]??''),
                    'stars'  => (int)($_POST['test_stars'][$i]??5),
                    'avatar' => trim($_POST['test_avatar'][$i]??''),
                ];
            }
            $extra = json_encode($ts, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'recruiters':
            $rs = [];
            foreach ($_POST['rec_name'] ?? [] as $i => $n) {
                if (trim($n)) $rs[] = ['name'=>trim($n),'logo'=>trim($_POST['rec_logo'][$i]??'')];
            }
            $extra = json_encode($rs, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
        case 'footer':
            $qls = [];
            foreach ($_POST['ql_label'] ?? [] as $i => $lbl) {
                if (trim($lbl)) $qls[] = ['label'=>trim($lbl),'url'=>trim($_POST['ql_url'][$i]??'#')];
            }
            $extra = json_encode([
                'logo_letter'      => trim($_POST['foot_logo_letter']      ?? 'I'),
                'logo_text'        => trim($_POST['foot_logo_text']        ?? 'Ideal Institute'),
                'about_text'       => trim($_POST['foot_about_text']       ?? ''),
                'social_facebook'  => trim($_POST['foot_social_facebook']  ?? ''),
                'social_youtube'   => trim($_POST['foot_social_youtube']   ?? ''),
                'social_instagram' => trim($_POST['foot_social_instagram'] ?? ''),
                'social_linkedin'  => trim($_POST['foot_social_linkedin']  ?? ''),
                'quicklinks_title' => trim($_POST['foot_ql_title']         ?? 'Quick Links'),
                'quicklinks'       => $qls,
                'contact_title'    => trim($_POST['foot_contact_title']    ?? 'Contact Us'),
                'address'          => trim($_POST['foot_address']          ?? ''),
                'phone'            => trim($_POST['foot_phone']            ?? ''),
                'email'            => trim($_POST['foot_email']            ?? ''),
                'map_embed'        => trim($_POST['foot_map_embed']        ?? ''),
                'copyright'        => trim($_POST['foot_copyright']        ?? ''),
            ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            break;
    }

    $stmt = $conn->prepare("INSERT INTO homepage_content (section_name,title,description,extra_data) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),extra_data=VALUES(extra_data)");
    $stmt->bind_param('ssss', $sn, $title, $desc, $extra);
    if ($stmt->execute()) {
        $stmt->close();
        header("Location: ".$_SERVER['PHP_SELF']."?tab=".urlencode($sn)."&saved=1");
        exit;
    } else {
        $save_error = "DB Error: ".$conn->error;
        $stmt->close();
    }
}

// ── DB pages for URL picker ────────────────────────────────────
$db_pages = [];
$projectWebPath = rtrim($webBasePath,'/');
if (substr($projectWebPath,-6)==='/admin') $projectWebPath = substr($projectWebPath,0,-6);
$slugBase   = $projectWebPath.'/page.php?slug=';
$slugResult = $conn->query("SELECT title, slug FROM pages ORDER BY title ASC");
if ($slugResult) {
    while ($row = $slugResult->fetch_assoc()) {
        if (empty($row['slug'])) continue;
        $label      = htmlspecialchars($row['title'] ?? ucwords(str_replace('-',' ',$row['slug'])));
        $url        = $slugBase.$row['slug'];
        $db_pages[] = ['url'=>$url,'title'=>$label.' → '.$url];
    }
}
foreach (['home.php','index.php','apply.php','contact.php'] as $file) {
    $fullPath = $projectRoot.DIRECTORY_SEPARATOR.$file;
    if (file_exists($fullPath)) {
        $label      = ucwords(str_replace(['-','_','.php'],[' ',' ',''],$file));
        $url        = rtrim($webBasePath,'/').'/'.$file;
        $db_pages[] = ['url'=>$url,'title'=>$label.' → '.$url];
    }
}

// ── Active tab ────────────────────────────────────────────────
$active_tab = $_GET['tab'] ?? 'hero';
$sec        = $sections;
$about_d    = jd($sec['about']['extra_data']         ?? '');
$why_d      = jd($sec['why_choose']['extra_data']     ?? '');
$dist_d     = jd($sec['distinct_boxes']['extra_data'] ?? '');
$cf_d       = jd($sec['contact_form']['extra_data']   ?? '');
$stats_d    = jd($sec['stats']['extra_data']          ?? '');

$features   = $about_d['features'] ?? [
    ['icon'=>'fas fa-graduation-cap',     'label'=>'BEST EDUCATION',   'link'=>'#'],
    ['icon'=>'fas fa-chalkboard-teacher', 'label'=>'BEST FACULTY',     'link'=>'#'],
    ['icon'=>'fas fa-briefcase',          'label'=>'BEST PLACEMENTS',  'link'=>'#'],
    ['icon'=>'fas fa-tree',               'label'=>'BEST ENVIRONMENT', 'link'=>'#'],
];
$dist_boxes = $dist_d['boxes'] ?? [
    ['icon'=>'fas fa-credit-card','title'=>'Online Fee Payment','description'=>'Manage your fee payments.','link'=>'#','click_icon'=>'fas fa-arrow-right'],
    ['icon'=>'fas fa-chart-line', 'title'=>'Results',           'description'=>'Track academic performance.','link'=>'#','click_icon'=>'fas fa-arrow-right'],
    ['icon'=>'fas fa-book-open',  'title'=>'E-Brochure',        'description'=>'About college activities.', 'link'=>'#','click_icon'=>'fas fa-download'],
];
$branchOpts = $cf_d['branch_options'] ?? [
    ['value'=>'CSE','label'=>'Computer Science and Engineering'],
    ['value'=>'ECE','label'=>'Electronics & Communication Engineering'],
    ['value'=>'ME', 'label'=>'Mechanical Engineering'],
];

$nav_items = [
    'hero'           => ['fas fa-film',          'Hero / Banner'],
    'accreditation'  => ['fas fa-certificate',   'Accreditation'],
    'team'           => ['fas fa-users',          'Leadership Team'],
    'about'          => ['fas fa-building',       'About Us'],
    'why_choose'     => ['fas fa-star',           'Why Choose Us'],
    'distinct_boxes' => ['fas fa-th-large',       'Distincts Boxes'],
    'contact_form'   => ['fas fa-envelope',       'Contact Form'],
    'successes'      => ['fas fa-trophy',         'Our Successes'],
    'announcements'  => ['fas fa-bullhorn',       'Announcements'],
    'stats'          => ['fas fa-chart-bar',      'Stats / Excellence'],
    'gallery'        => ['fas fa-images',         'Campus Gallery'],
    'branches'       => ['fas fa-graduation-cap', 'Our Branches'],
    'testimonials'   => ['fas fa-comment-dots',   'Testimonials'],
    'recruiters'     => ['fas fa-briefcase',      'Recruiters'],
    'footer'         => ['fas fa-shoe-prints',    'Footer'],
];

function urlField($name, $value='', $placeholder='page.php', $label='Button URL') {
    global $db_pages;
    static $counter = 0;
    $uid = 'uf'.(++$counter);

    $isPdf = strtolower(pathinfo($value, PATHINFO_EXTENSION)) === 'pdf';
    $inDB  = false;
    if (!$isPdf) {
        foreach ($db_pages as $pg) { if ($pg['url'] === $value) { $inDB = true; break; } }
    }
    $isMan = !$inDB && !$isPdf;

    echo '<div class="fg url-combo">';
    echo '<label>'.htmlspecialchars($label).'<span class="ht">Page, URL, or PDF</span></label>';
    echo '<div class="url-tabs">';
    echo '<span class="url-tab '.($inDB?'on':'').'" onclick="ufTab(this,\'sel_'.$uid.'\',\'man_'.$uid.'\',\'pdf_'.$uid.'\')">📄 Choose Page</span>';
    echo '<span class="url-tab '.($isMan?'on':'').'" onclick="ufTab(this,\'man_'.$uid.'\',\'sel_'.$uid.'\',\'pdf_'.$uid.'\')">✏️ Type URL</span>';
    echo '<span class="url-tab '.($isPdf?'on':'').'" onclick="ufTab(this,\'pdf_'.$uid.'\',\'sel_'.$uid.'\',\'man_'.$uid.'\')">📎 Upload PDF</span>';
    echo '</div>';

    echo '<div id="sel_'.$uid.'" style="'.($inDB?'':'display:none').'">';
    if (!empty($db_pages)) {
        echo '<select class="pg-sel" onchange="ufSelSync(this,\'hid_'.$uid.'\',\'man_inp_'.$uid.'\')">';
        echo '<option value="">— Pick a page —</option>';
        foreach ($db_pages as $pg) {
            $sel = ($inDB && $pg['url']===$value) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($pg['url']).'" '.$sel.'>'.htmlspecialchars($pg['title']).'</option>';
        }
        echo '</select>';
    }
    echo '</div>';

    echo '<div id="man_'.$uid.'" style="'.($isMan?'':'display:none').'">';
    echo '<input type="text" id="man_inp_'.$uid.'" class="url-inp" value="'.htmlspecialchars($isPdf||$inDB?'':$value).'" placeholder="'.htmlspecialchars($placeholder).'" oninput="document.getElementById(\'hid_'.$uid.'\').value=this.value">';
    echo '</div>';

    echo '<div id="pdf_'.$uid.'" style="'.($isPdf?'':'display:none').'">';
    if ($isPdf && !empty($value)) {
        echo '<div style="font-size:.72rem;color:#059669;padding:.3rem .6rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:4px;margin-bottom:.35rem;">📎 Current: <strong>'.htmlspecialchars(basename($value)).'</strong></div>';
    }
    echo '<div class="pdf-upload-zone" id="pdfzone_'.$uid.'"
               ondragover="event.preventDefault();this.classList.add(\'drag\')"
               ondragleave="this.classList.remove(\'drag\')"
               ondrop="pdfOnDrop(event,\''.$uid.'\')">';
    echo '<input type="file" id="pdffile_'.$uid.'" accept="application/pdf" class="pdf-file-input" onchange="pdfUpload(this,\''.$uid.'\')">';
    echo '<div class="pdf-zone-content" onclick="document.getElementById(\'pdffile_'.$uid.'\').click()">';
    echo '<i class="fas fa-file-pdf" style="font-size:1.4rem;color:#dc2626;flex-shrink:0"></i>';
    echo '<div><span>Click or drag &amp; drop PDF</span><small>PDF files only &nbsp;·&nbsp; No size limit</small></div>';
    echo '</div>';
    echo '<div class="img-progress-wrap" id="pdfprog_'.$uid.'" style="display:none">';
    echo '<div class="img-progress-bar"><div class="img-progress-fill" id="pdffill_'.$uid.'"></div></div>';
    echo '<span class="img-progress-label" id="pdflbl_'.$uid.'">Uploading…</span>';
    echo '</div></div></div>';

    echo '<input type="hidden" name="'.htmlspecialchars($name).'" id="hid_'.$uid.'" value="'.htmlspecialchars($value).'">';
    echo '</div>';
}

function imgField($name, $value='', $label='Image') {
    static $c = 0;
    $uid = 'img'.($c++);
    $hasVal = !empty(trim($value));
    ?>
    <div class="fg img-wrap" id="wrap_<?=$uid?>">
        <label><?=htmlspecialchars($label)?><span class="ht">Upload or enter path</span></label>
        <div class="img-preview" id="prev_<?=$uid?>" style="<?=$hasVal?'':'display:none'?>">
            <img id="thumb_<?=$uid?>" src="<?=htmlspecialchars($value)?>"
                 onerror="this.style.opacity=0" alt="preview">
            <div class="img-preview-meta">
                <span id="prevpath_<?=$uid?>" class="img-preview-path"><?=htmlspecialchars($value)?></span>
                <button type="button" class="img-clear-btn"
                        onclick="imgClear('<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
                    <i class="fas fa-times"></i> Remove
                </button>
            </div>
        </div>
        <div class="img-tabs">
            <button type="button" class="img-tab active" id="tab_up_<?=$uid?>"
                    onclick="imgSwitchTab('<?=$uid?>','upload')">
                <i class="fas fa-upload"></i> Upload
            </button>
            <button type="button" class="img-tab" id="tab_path_<?=$uid?>"
                    onclick="imgSwitchTab('<?=$uid?>','path')">
                <i class="fas fa-keyboard"></i> Type Path
            </button>
        </div>
        <div class="img-upload-zone" id="zone_<?=$uid?>"
             ondragover="event.preventDefault();this.classList.add('drag')"
             ondragleave="this.classList.remove('drag')"
             ondrop="imgOnDrop(event,'<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <input type="file" id="file_<?=$uid?>" accept="image/*" class="img-file-input"
                   onchange="imgUpload(this,'<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <div class="img-zone-content" onclick="document.getElementById('file_<?=$uid?>').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <span>Click or drag &amp; drop to upload</span>
                <small>JPG · PNG · GIF · WebP · SVG &nbsp;·&nbsp; No size limit</small>
            </div>
            <div class="img-progress-wrap" id="prog_<?=$uid?>" style="display:none">
                <div class="img-progress-bar">
                    <div class="img-progress-fill" id="progfill_<?=$uid?>"></div>
                </div>
                <span class="img-progress-label" id="proglbl_<?=$uid?>">Uploading…</span>
            </div>
        </div>
        <div class="img-manual" id="manual_<?=$uid?>" style="display:none">
            <input type="text" id="manualinp_<?=$uid?>"
                   placeholder="/uploads/photo.jpg  or  ../assets/images/photo.jpg"
                   value="<?=htmlspecialchars($value)?>"
                   oninput="imgManualSync('<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <p class="img-path-hint">
                Relative: <code>../assets/images/file.jpg</code> &nbsp;|&nbsp;
                Absolute: <code>/college_website/uploads/file.jpg</code>
            </p>
        </div>
        <input type="hidden"
               name="<?=htmlspecialchars($name)?>"
               id="hid_<?=$uid?>"
               value="<?=htmlspecialchars($value)?>">
    </div>
    <?php
}

// ── NEW: Stats media field — supports both image upload and video upload ──
function statsMediaField($name, $value='') {
    static $sc = 0;
    $uid = 'smf'.($sc++);
    $hasVal = !empty(trim($value));
    $ext = strtolower(pathinfo($value, PATHINFO_EXTENSION));
    $isVideo = in_array($ext, ['mp4','webm','ogg','mov']);
    ?>
    <div class="fg img-wrap" id="smfwrap_<?=$uid?>">
        <label>Video / Image<span class="ht">Upload video (MP4/WebM) or image, or enter path</span></label>

        <?php if ($hasVal): ?>
        <div class="img-preview" id="smfprev_<?=$uid?>" style="display:flex">
            <?php if ($isVideo): ?>
            <video src="<?=htmlspecialchars($value)?>" muted style="width:54px;height:54px;object-fit:cover;border-radius:6px;border:1px solid #d1fae5;flex-shrink:0"></video>
            <?php else: ?>
            <img id="smfthumb_<?=$uid?>" src="<?=htmlspecialchars($value)?>" onerror="this.style.opacity=0" alt="preview" style="width:54px;height:54px;object-fit:cover;border-radius:6px;border:1px solid #d1fae5;flex-shrink:0">
            <?php endif; ?>
            <div class="img-preview-meta">
                <span id="smfprevpath_<?=$uid?>" class="img-preview-path"><?=htmlspecialchars($value)?></span>
                <button type="button" class="img-clear-btn" onclick="smfClear('<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
                    <i class="fas fa-times"></i> Remove
                </button>
            </div>
        </div>
        <?php else: ?>
        <div class="img-preview" id="smfprev_<?=$uid?>" style="display:none">
            <img id="smfthumb_<?=$uid?>" src="" onerror="this.style.opacity=0" alt="preview" style="width:54px;height:54px;object-fit:cover;border-radius:6px;border:1px solid #d1fae5;flex-shrink:0">
            <div class="img-preview-meta">
                <span id="smfprevpath_<?=$uid?>" class="img-preview-path"></span>
                <button type="button" class="img-clear-btn" onclick="smfClear('<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
                    <i class="fas fa-times"></i> Remove
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab switcher -->
        <div class="img-tabs">
            <button type="button" class="img-tab active" id="smftab_vid_<?=$uid?>"
                    onclick="smfSwitchTab('<?=$uid?>','video')">
                <i class="fas fa-video"></i> Upload Video
            </button>
            <button type="button" class="img-tab" id="smftab_img_<?=$uid?>"
                    onclick="smfSwitchTab('<?=$uid?>','image')">
                <i class="fas fa-image"></i> Upload Image
            </button>
            <button type="button" class="img-tab" id="smftab_path_<?=$uid?>"
                    onclick="smfSwitchTab('<?=$uid?>','path')">
                <i class="fas fa-keyboard"></i> Type Path
            </button>
        </div>

        <!-- Video upload zone -->
        <div class="img-upload-zone" id="smfvzone_<?=$uid?>"
             ondragover="event.preventDefault();this.classList.add('drag')"
             ondragleave="this.classList.remove('drag')"
             ondrop="smfVideoDrop(event,'<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <input type="file" id="smfvfile_<?=$uid?>" accept="video/mp4,video/webm,video/ogg,video/quicktime"
                   class="img-file-input"
                   onchange="smfVideoUpload(this,'<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <div class="img-zone-content" onclick="document.getElementById('smfvfile_<?=$uid?>').click()">
                <i class="fas fa-video" style="color:#9ca3af"></i>
                <div>
                    <span>Click or drag &amp; drop video</span>
                    <small>MP4 · WebM · OGG · MOV &nbsp;·&nbsp; No size limit</small>
                </div>
            </div>
            <div class="img-progress-wrap" id="smfvprog_<?=$uid?>" style="display:none">
                <div class="img-progress-bar">
                    <div class="img-progress-fill" id="smfvprogfill_<?=$uid?>"></div>
                </div>
                <span class="img-progress-label" id="smfvproglbl_<?=$uid?>">Uploading…</span>
            </div>
        </div>

        <!-- Image upload zone (hidden by default) -->
        <div class="img-upload-zone" id="smfizone_<?=$uid?>" style="display:none"
             ondragover="event.preventDefault();this.classList.add('drag')"
             ondragleave="this.classList.remove('drag')"
             ondrop="smfImageDrop(event,'<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <input type="file" id="smfifile_<?=$uid?>" accept="image/*" class="img-file-input"
                   onchange="smfImageUpload(this,'<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <div class="img-zone-content" onclick="document.getElementById('smfifile_<?=$uid?>').click()">
                <i class="fas fa-cloud-upload-alt" style="color:#9ca3af"></i>
                <div>
                    <span>Click or drag &amp; drop image</span>
                    <small>JPG · PNG · GIF · WebP · SVG &nbsp;·&nbsp; No size limit</small>
                </div>
            </div>
            <div class="img-progress-wrap" id="smfiprog_<?=$uid?>" style="display:none">
                <div class="img-progress-bar">
                    <div class="img-progress-fill" id="smfiprogfill_<?=$uid?>"></div>
                </div>
                <span class="img-progress-label" id="smfiproglbl_<?=$uid?>">Uploading…</span>
            </div>
        </div>

        <!-- Manual path (hidden by default) -->
        <div class="img-manual" id="smfmanual_<?=$uid?>" style="display:none">
            <input type="text" id="smfmanualinp_<?=$uid?>"
                   placeholder="/uploads/videos/myvideo.mp4  or  /uploads/photo.jpg"
                   value="<?=htmlspecialchars($value)?>"
                   oninput="smfManualSync('<?=$uid?>','<?=htmlspecialchars($name,ENT_QUOTES)?>')">
            <p class="img-path-hint">Enter any valid path to a video or image file.</p>
        </div>

        <input type="hidden" name="<?=htmlspecialchars($name)?>" id="smfhid_<?=$uid?>" value="<?=htmlspecialchars($value)?>">
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Panel – Homepage</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
function initTiny(selector, h) {
    h = h || 220;
    tinymce.init({
        selector: selector, height: h, menubar: true,

        plugins: ['advlist','autolink','lists','link','charmap','searchreplace',
                  'visualblocks','code','fullscreen','insertdatetime','table','wordcount'],
       toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | ' +
         'alignleft aligncenter alignright alignjustify | bullist numlist | indent outdent | link | code fullscreen',
         content_style: 'body{font-family:Inter,sans-serif;font-size:14px;color:#374151}',
        convert_urls: false, relative_urls: false,
setup: function(editor){
    editor.on('change keyup', function(){ editor.save(); });
    editor.on('FullscreenStateChanged', function(e){
        document.querySelector('.sidebar').style.display = e.state ? 'none' : '';
        document.querySelector('.main').style.display = e.state ? 'block' : '';
        document.body.style.cssText = e.state ? 'display:block!important' : '';
    });
}
});
}
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('textarea.admin-rte').forEach(function(ta){
        if (!ta.id) ta.id = 'rte_' + Math.random().toString(36).slice(2,9);
        initTiny('#' + ta.id, parseInt(ta.dataset.h || '220'));
    });
});
</script>
<style>
:root {
    --p:#2d3748; --a:#374151; --bg:#f7f8fa; --sw:250px;
    --w:#fff; --br:#d1d5db; --tx:#374151; --mu:#6b7280;
    --r:8px; --sh:0 1px 4px rgba(0,0,0,.08);
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--tx);min-height:100vh;display:flex}
.sidebar{width:var(--sw);background:#fff;border-right:1px solid var(--br);min-height:100vh;
         display:flex;flex-direction:column;position:fixed;left:0;top:0;bottom:0;overflow-y:auto;z-index:100}
.sb-brand{padding:1rem 1.1rem;border-bottom:1px solid var(--br);display:flex;align-items:center;gap:.7rem}
.sb-logo{width:34px;height:34px;background:#374151;border-radius:7px;display:flex;align-items:center;
         justify-content:center;font-size:.9rem;font-weight:700;color:#fff;flex-shrink:0}
.sb-title{color:#1f2937;font-size:.86rem;font-weight:700;line-height:1.2}
.sb-title small{display:block;font-size:.64rem;color:#9ca3af;font-weight:400}
.sb-nav{padding:.6rem;flex:1}
.nav-lbl{font-size:.59rem;text-transform:uppercase;letter-spacing:.12em;color:#9ca3af;
         padding:.7rem .5rem .2rem;font-weight:600}
.nav-item{display:flex;align-items:center;gap:.6rem;padding:.55rem .85rem;border-radius:6px;
          color:#6b7280;text-decoration:none;font-size:.78rem;font-weight:500;
          cursor:pointer;transition:all .15s;margin-bottom:1px}
.nav-item i{width:15px;text-align:center;font-size:.82rem;color:#9ca3af}
.nav-item:hover{background:#f3f4f6;color:#374151}
.nav-item:hover i,.nav-item.active i{color:#374151}
.nav-item.active{background:#f3f4f6;color:#111827;font-weight:600}
.nav-back{border-top:1px solid #e5e7eb;margin-top:.5rem;padding-top:.5rem}
.main{position:fixed;left:var(--sw);right:0;top:0;bottom:0;display:flex;flex-direction:column;overflow-y:auto;background:var(--bg)}
.topbar{background:#fff;border-bottom:1px solid var(--br);padding:.75rem 1.6rem;
        display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;flex-shrink:0}
.topbar h2{font-size:1rem;font-weight:600;color:#111827;display:flex;align-items:center;gap:.45rem}
.topbar h2 i{color:#6b7280;font-size:.9rem}
.tb-meta{font-size:.74rem;color:var(--mu);display:flex;align-items:center;gap:.4rem}
.badge{padding:.15rem .55rem;border-radius:20px;font-size:.67rem;font-weight:600;
       background:#f3f4f6;color:#374151;border:1px solid var(--br)}
.badge.ok{background:#d1fae5;color:#065f46;border-color:#a7f3d0}
.badge.warn{background:#fef3c7;color:#92400e;border-color:#fde68a}
.content{padding:1.4rem;flex:1}
.alert{padding:.75rem 1.1rem;border-radius:var(--r);font-size:.84rem;margin-bottom:1.2rem;
       display:flex;align-items:center;gap:.6rem}
.alert-s{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.alert-e{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.panel{background:#fff;border-radius:var(--r);border:1px solid var(--br);
       box-shadow:var(--sh);overflow:hidden;display:none;margin-bottom:1.2rem}
.panel.show{display:block}
.ph{background:#f9fafb;border-bottom:1px solid var(--br);padding:.85rem 1.4rem;
    display:flex;align-items:center;gap:.75rem}
.ph i{font-size:1rem;color:#6b7280}
.ph h3{font-size:.9rem;font-weight:600;color:#111827}
.pb{padding:1.4rem}
.fr{display:grid;grid-template-columns:1fr 1fr;gap:1.1rem;margin-bottom:1.1rem}
.fr.full{grid-template-columns:1fr}
.fr.tri{grid-template-columns:1fr 1fr 1fr}
.fg{display:flex;flex-direction:column;gap:.3rem}
.fg label{font-size:.7rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.04em}
.fg label .ht{font-weight:400;color:#9ca3af;text-transform:none;letter-spacing:0;font-size:.67rem;display:block;margin-top:.04rem}
.fg input[type=text],.fg input[type=number],.fg select,.fg textarea{
    width:100%;padding:.6rem .85rem;border:1px solid var(--br);border-radius:6px;
    font-size:.84rem;font-family:inherit;color:var(--tx);transition:border-color .15s;background:#fff}
.fg input:focus,.fg select:focus,.fg textarea:focus{outline:none;border-color:#9ca3af;box-shadow:0 0 0 2px rgba(0,0,0,.05)}
.fg textarea{min-height:110px;resize:vertical;line-height:1.6}
.img-wrap{display:flex;flex-direction:column;gap:.4rem}
.img-preview{display:flex;align-items:center;gap:.75rem;padding:.6rem .85rem;
             background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px}
.img-preview img{width:54px;height:54px;object-fit:cover;border-radius:6px;
                 border:1px solid #d1fae5;background:#e5e7eb;flex-shrink:0}
.img-preview-meta{display:flex;flex-direction:column;gap:.25rem;flex:1;min-width:0}
.img-preview-path{font-size:.7rem;color:#065f46;font-family:monospace;
                  white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.img-clear-btn{display:inline-flex;align-items:center;gap:.3rem;padding:.18rem .5rem;
               background:#fef2f2;color:#dc2626;border:1px solid #fecaca;
               border-radius:4px;font-size:.68rem;font-weight:600;cursor:pointer;width:fit-content;transition:all .15s}
.img-clear-btn:hover{background:#dc2626;color:#fff;border-color:#dc2626}
.img-tabs{display:flex;gap:.35rem;flex-wrap:wrap}
.img-tab{display:inline-flex;align-items:center;gap:.3rem;padding:.3rem .7rem;
         border-radius:20px;font-size:.69rem;font-weight:600;cursor:pointer;
         border:1px solid var(--br);background:#f9fafb;color:#6b7280;transition:all .15s;font-family:inherit}
.img-tab.active,.img-tab:hover{background:#374151;color:#fff;border-color:#374151}
.img-upload-zone{border:2px dashed #d1d5db;border-radius:8px;background:#fafafa;
                 transition:border-color .2s,background .2s;position:relative;overflow:hidden;min-height:70px}
.img-upload-zone.drag,.img-upload-zone:hover{border-color:#9ca3af;background:#f3f4f6}
.img-upload-zone.uploading{border-color:#059669;background:#f0fdf4;pointer-events:none}
.img-upload-zone.done{border-color:#059669;border-style:solid;background:#f0fdf4}
.img-file-input{position:absolute;inset:0;opacity:0;width:100%;height:100%;cursor:pointer;z-index:2}
.img-zone-content{display:flex;align-items:center;gap:.7rem;padding:.65rem 1rem;cursor:pointer;z-index:1;position:relative}
.img-zone-content i{font-size:1.4rem;color:#9ca3af;flex-shrink:0}
.img-zone-content span{font-size:.82rem;font-weight:600;color:#374151}
.img-zone-content small{font-size:.68rem;color:#9ca3af;display:block;margin-top:.08rem}
.img-zone-content > div{display:flex;flex-direction:column}
.img-success-row{display:flex;align-items:center;gap:.5rem;padding:.65rem 1rem;font-size:.78rem;color:#065f46;font-weight:600}
.img-success-row i{color:#059669}
.img-progress-wrap{padding:.65rem 1rem;display:flex;align-items:center;gap:.75rem}
.img-progress-bar{flex:1;height:5px;background:#d1d5db;border-radius:3px;overflow:hidden}
.img-progress-fill{height:100%;background:linear-gradient(90deg,#059669,#10b981);width:0%;transition:width .25s;border-radius:3px}
.img-progress-label{font-size:.72rem;color:#374151;font-weight:500;white-space:nowrap}
.img-manual input{width:100%;padding:.6rem .85rem;border:1px solid var(--br);border-radius:6px;font-size:.84rem;font-family:inherit;color:var(--tx)}
.img-manual input:focus{outline:none;border-color:#9ca3af;box-shadow:0 0 0 2px rgba(0,0,0,.05)}
.img-path-hint{font-size:.69rem;color:#6b7280;margin-top:.25rem}
.img-path-hint code{background:#e5e7eb;padding:.05rem .25rem;border-radius:3px;font-family:monospace;font-size:.85em}
.video-upload-zone{border:2px dashed #d1d5db;border-radius:10px;padding:2rem;text-align:center;
                   background:#f9fafb;transition:all .2s;cursor:pointer;position:relative}
.video-upload-zone:hover{border-color:#6b7280;background:#f3f4f6}
.video-upload-zone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.current-video-box{background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;
                   padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
.cvb-label{font-size:.7rem;font-weight:700;text-transform:uppercase;color:#0369a1;margin-bottom:.2rem}
.cvb-path{font-size:.82rem;color:#0c4a6e;font-family:monospace;word-break:break-all}
.progress-bar{height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden;margin-top:.75rem;display:none}
.progress-fill{height:100%;background:linear-gradient(90deg,#374151,#6b7280);width:0%;transition:width .3s;border-radius:3px}
.upload-btn{display:inline-flex;align-items:center;gap:.55rem;padding:.7rem 1.8rem;
            background:#059669;color:#fff;border:none;border-radius:6px;font-size:.86rem;
            font-weight:600;font-family:inherit;cursor:pointer;transition:all .15s;margin-top:1rem}
.upload-btn:hover{background:#047857}
.upload-btn:disabled{background:#9ca3af;cursor:not-allowed}
.url-tabs{display:flex;gap:.3rem;margin-bottom:.45rem}
.url-tab{padding:.25rem .65rem;border-radius:20px;font-size:.68rem;font-weight:600;cursor:pointer;
         border:1px solid var(--br);background:#f9fafb;color:#6b7280;transition:all .15s}
.url-tab.on{background:#374151;color:#fff;border-color:#374151}
.url-select,.url-manual{display:none}
.url-select.vis,.url-manual.vis{display:block}
.pg-sel{width:100%;padding:.6rem .85rem;border:1px solid #d1d5db;border-radius:6px;
        font-size:.84rem;font-family:inherit;background:#f9fafb;color:var(--tx)}
.ri{background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:1.1rem;margin-bottom:.75rem;position:relative}
.ri-hd{display:flex;align-items:center;justify-content:space-between;
       margin-bottom:.85rem;padding-bottom:.6rem;border-bottom:1px solid #e5e7eb}
.ri-num{font-size:.68rem;font-weight:700;color:#6b7280;text-transform:uppercase}
.rm-btn{background:#fef2f2;color:#dc2626;border:1px solid #fecaca;cursor:pointer;width:26px;height:26px;
        border-radius:5px;font-size:.78rem;display:flex;align-items:center;justify-content:center;transition:all .15s}
.rm-btn:hover{background:#dc2626;color:#fff}
.add-btn{display:flex;align-items:center;gap:.4rem;padding:.5rem .9rem;background:#f9fafb;
         color:#374151;border:1px dashed #d1d5db;border-radius:6px;font-size:.78rem;
         font-weight:600;cursor:pointer;transition:all .15s;width:100%;justify-content:center;margin-top:.35rem}
.add-btn:hover{background:#f3f4f6;border-color:#9ca3af}
hr.dv{border:none;border-top:1px solid #e5e7eb;margin:1.1rem 0}
.rg{display:flex;gap:1rem}
.ro{display:flex;align-items:center;gap:.35rem;font-size:.84rem;cursor:pointer}
.ro input{accent-color:#374151;width:14px;height:14px}
.save-btn{display:inline-flex;align-items:center;gap:.55rem;padding:.7rem 1.8rem;
          background:#374151;color:#fff;border:none;border-radius:6px;
          font-size:.86rem;font-weight:600;font-family:inherit;cursor:pointer;transition:all .15s;margin-top:1rem}
.save-btn:hover{background:#1f2937}
.ph-box{background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;padding:.55rem .85rem;
        margin-top:.3rem;font-size:.71rem;color:#6b7280;line-height:1.6}
.ph-box code{background:#e5e7eb;padding:.06rem .25rem;border-radius:3px;font-family:monospace}
.pdf-upload-zone{border:2px dashed #fca5a5;border-radius:8px;background:#fff5f5;
                 transition:border-color .2s,background .2s;position:relative;overflow:hidden;min-height:60px}
.pdf-upload-zone.drag,.pdf-upload-zone:hover{border-color:#dc2626;background:#fef2f2}
.pdf-upload-zone.done{border-color:#dc2626;border-style:solid;background:#fff5f5}
.pdf-file-input{position:absolute;inset:0;opacity:0;width:100%;height:100%;cursor:pointer;z-index:2}
.pdf-zone-content{display:flex;align-items:center;gap:.7rem;padding:.6rem 1rem;cursor:pointer;position:relative;z-index:1}
.pdf-zone-content span{font-size:.82rem;font-weight:600;color:#374151}
.pdf-zone-content small{font-size:.68rem;color:#9ca3af;display:block;margin-top:.05rem}
.pdf-zone-content>div{display:flex;flex-direction:column}
.url-pdf{display:none !important}.url-pdf.vis{display:block !important}
@media(max-width:900px){.sidebar{width:200px}.main{left:200px}}
@media(max-width:650px){.sidebar{display:none}.main{left:0}.fr,.fr.tri{grid-template-columns:1fr}}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="sb-brand">
        <div class="sb-logo">I</div>
        <div class="sb-title">Ideal Institute<small>Admin Panel</small></div>
    </div>
    <nav class="sb-nav">
        <div class="nav-lbl">Homepage Sections</div>
        <?php foreach ($nav_items as $key => [$icon, $label]):
            $cls = $active_tab === $key ? 'active' : ''; ?>
        <a href="?tab=<?=$key?>" class="nav-item <?=$cls?>">
            <i class="<?=$icon?>"></i> <?=$label?>
        </a>
        <?php endforeach; ?>
        <div class="nav-back">
            <a href="<?= htmlspecialchars($siteHomeUrl) ?>" target="_blank" class="nav-item">
                <i class="fas fa-globe"></i> View Site Home
            </a>
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </nav>
</aside>

<main class="main">
<div class="topbar">
    <h2>
        <i class="<?=$nav_items[$active_tab][0]??'fas fa-cog'?>"></i>
        <?=$nav_items[$active_tab][1]??'Dashboard'?>
    </h2>
    <div class="tb-meta">
        <?php if (!empty($db_pages)): ?>
            <span class="badge ok"><i class="fas fa-check-circle"></i> <?=count($db_pages)?> pages detected</span>
        <?php else: ?>
            <span class="badge warn">No pages found — manual URL mode</span>
        <?php endif; ?>
    </div>
</div>

<div class="content">

<?php if ($upload_msg):  ?><div class="alert alert-s"><i class="fas fa-check-circle"></i><?=$upload_msg?></div><?php endif; ?>
<?php if ($upload_error):?><div class="alert alert-e"><i class="fas fa-exclamation-circle"></i><?=$upload_error?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-s"><i class="fas fa-check-circle"></i>Section saved successfully!</div><?php endif; ?>
<?php if ($save_error):  ?><div class="alert alert-e"><i class="fas fa-exclamation-circle"></i><?=htmlspecialchars($save_error)?></div><?php endif; ?>

<!-- ═══ HERO ════════════════════════════════════════════════════ -->
<div class="panel <?=$active_tab==='hero'?'show':''?>">
    <div class="ph"><i class="fas fa-film"></i><h3>Hero / Banner</h3></div>
    <div class="pb">
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:1.4rem;margin-bottom:1.5rem;">
            <p style="font-weight:700;color:#1e40af;font-size:.9rem;margin-bottom:1rem;">
                <i class="fas fa-video"></i> Hero Background Video
            </p>
            <?php if ($currentVideo): ?>
            <div class="current-video-box">
                <div><video src="<?=htmlspecialchars($currentVideo)?>" muted loop autoplay
                     style="height:80px;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.15)"></video></div>
                <div>
                    <div class="cvb-label">Currently active video</div>
                    <div class="cvb-path"><?=htmlspecialchars($currentVideo)?></div>
                </div>
            </div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data" id="videoUploadForm">
                <input type="hidden" name="upload_hero_video" value="1">
                <div class="video-upload-zone" id="dropZone">
                    <input type="file" name="hero_video" id="heroVideoInput"
                           accept="video/mp4,video/webm,video/ogg,video/quicktime"
                           onchange="onVideoSelected(this)">
                    <div style="font-size:2.5rem;color:#9ca3af;margin-bottom:.75rem"><i class="fas fa-cloud-upload-alt"></i></div>
                    <div style="font-weight:600;color:#374151;font-size:.95rem;margin-bottom:.25rem">Click or drag &amp; drop video</div>
                    <div style="font-size:.78rem;color:#9ca3af">MP4, WebM, OGG, MOV · No size limit</div>
                    <div id="vuzFname" style="margin-top:.75rem;font-size:.8rem;color:#374151;font-weight:600;background:#e5e7eb;padding:.3rem .75rem;border-radius:20px;display:none"></div>
                </div>
                <div class="progress-bar" id="progressBar"><div class="progress-fill" id="progressFill"></div></div>
                <button type="submit" class="upload-btn" id="uploadBtn" disabled>
                    <i class="fas fa-upload"></i> Upload &amp; Set as Hero Video
                </button>
            </form>
            <div style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid #bfdbfe;">
                <form method="POST">
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section_name" value="hero">
                    <div class="fr">
                        <div class="fg">
                            <label>Video File Path <span class="ht">Web path from site root</span></label>
                            <input type="text" name="hero_video_path"
                                   value="<?=htmlspecialchars($currentVideo)?>"
                                   placeholder="/uploads/videos/myvideo.mp4">
                        </div>
                        <div class="fg">
                            <label>Poster Image (optional)</label>
                            <input type="text" name="hero_video_poster"
                                   value="<?=htmlspecialchars($heroExtra['video_poster']??'')?>"
                                   placeholder="/assets/images/poster.jpg">
                        </div>
                    </div>
                    <div class="fr">
                        <div class="fg">
                            <label>Institute Name / Hero Title</label>
                            <input type="text" name="title" value="<?=htmlspecialchars($sec['hero']['title']??'Ideal Institute of Technology')?>">
                        </div>
                        <div class="fg">
                            <label>Hero Subtitle / Tagline</label>
                            <input type="text" name="description" value="<?=htmlspecialchars($sec['hero']['description']??'')?>">
                        </div>
                    </div>
                    <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Hero Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ═══ ACCREDITATION ═══════════════════════════════════════════ -->
<?php $acc_items = jd($sec['accreditation']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='accreditation'?'show':''?>">
    <div class="ph"><i class="fas fa-certificate"></i><h3>Accreditation Cards</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="accreditation">
        <div class="fr full"><div class="fg"><label>Section Title</label>
            <input type="text" name="title" value="<?=htmlspecialchars($sec['accreditation']['title']??'')?>">
        </div></div>
        <div id="acc-list">
        <?php foreach($acc_items as $i=>$item): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Card #<?=$i+1?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <div class="fg"><label>Title</label><input type="text" name="acc_title[]" value="<?=htmlspecialchars($item['title']??'')?>"></div>
                <div class="fg"><label>Subtitle</label><input type="text" name="acc_subtitle[]" value="<?=htmlspecialchars($item['subtitle']??'')?>"></div>
            </div>
            <div class="fr">
                <div class="fg"><label>Description</label><input type="text" name="acc_desc[]" value="<?=htmlspecialchars($item['description']??'')?>"></div>
                <?php urlField('acc_link[]', $item['link']??'#','accreditation.php','Link URL'); ?>
            </div>
            <div class="fr">
                <?php imgField('acc_image[]', $item['image']??'', 'Badge / Image'); ?>
                <div class="fg"><label>Card Style</label>
                    <select name="acc_class[]"><?php foreach(['blue-card','yellow-card','red-card','green-card'] as $c): ?>
                    <option value="<?=$c?>" <?=($item['card_class']??'')===$c?'selected':''?>><?=$c?></option>
                    <?php endforeach; ?></select>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addAcc()"><i class="fas fa-plus"></i> Add Accreditation Card</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Accreditation</button>
    </form></div>
</div>

<!-- ═══ TEAM ════════════════════════════════════════════════════ -->
<?php $members = jd($sec['team']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='team'?'show':''?>">
    <div class="ph"><i class="fas fa-users"></i><h3>Leadership Team</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="team">
        <div class="fr full"><div class="fg"><label>Section Title</label>
            <input type="text" name="title" value="<?=htmlspecialchars($sec['team']['title']??'')?>">
        </div></div>
        <div id="team-list">
        <?php foreach($members as $i=>$m): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Member #<?=$i+1?> — <?=htmlspecialchars($m['name']??'')?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <div class="fg"><label>Full Name</label><input type="text" name="member_name[]" value="<?=htmlspecialchars($m['name']??'')?>"></div>
                <div class="fg"><label>Position / Role</label><input type="text" name="member_position[]" value="<?=htmlspecialchars($m['position']??'')?>"></div>
            </div>
            <div class="fr full"><div class="fg"><label>Short Description</label>
                <textarea name="member_desc[]" class="admin-rte" data-h="150" style="min-height:70px"><?=htmlspecialchars($m['description']??'')?></textarea>
            </div></div>
            <div class="fr full"><?php imgField('member_image[]', $m['image']??'', 'Photo'); ?></div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addTeam()"><i class="fas fa-plus"></i> Add Team Member</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Team</button>
    </form></div>
</div>

<!-- ═══ ABOUT US ════════════════════════════════════════════════ -->
<div class="panel <?=$active_tab==='about'?'show':''?>">
    <div class="ph"><i class="fas fa-building"></i><h3>About Us</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="about">
        <div class="fr full"><div class="fg"><label>Section Title</label>
            <input type="text" name="title" value="<?=htmlspecialchars($sec['about']['title']??'IDEAL INSTITUTE OF TECHNOLOGY')?>">
        </div></div>
        <div class="fr full"><div class="fg"><label>Description</label>
            <textarea name="description" class="admin-rte" data-h="180" style="min-height:130px"><?=htmlspecialchars($sec['about']['description']??'')?></textarea>
        </div></div>
        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:1rem"><i class="fas fa-image" style="color:#6b7280;margin-right:.4rem"></i>Right Side Image</p>
        <div class="fr full"><?php imgField('about_image', $about_d['image']??'', 'Right Side Photo'); ?></div>
        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:1rem"><i class="fas fa-th-large" style="color:#6b7280;margin-right:.4rem"></i>Feature Boxes</p>
        <div id="feat-list">
        <?php foreach($features as $i=>$f): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Feature Box <?=$i+1?></span>
                <?php if($i>0):?><button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button><?php endif;?>
            </div>
            <div class="fr">
                <div class="fg"><label>Icon Class</label>
                    <input type="text" name="feat_icon[]" value="<?=htmlspecialchars($f['icon']??'fas fa-star')?>">
                </div>
                <div class="fg"><label>Label Text</label>
                    <input type="text" name="feat_label[]" value="<?=htmlspecialchars($f['label']??'')?>">
                </div>
            </div>
            <input type="hidden" name="feat_link[]" value="<?=htmlspecialchars($f['link']??'#')?>">
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addFeat()"><i class="fas fa-plus"></i> Add Feature Box</button>
        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:1rem">Read More &amp; Contact</p>
        <div class="fr">
            <div class="fg"><label>Read More Button Text</label>
                <input type="text" name="read_more_text" value="<?=htmlspecialchars($about_d['read_more_text']??'Read More')?>">
            </div>
            <?php urlField('read_more_link', $about_d['read_more_link']??'#', 'vision.php', 'Read More URL'); ?>
        </div>
        <div class="fr tri">
            <div class="fg"><label>Phone 1</label><input type="text" name="phone1" value="<?=htmlspecialchars($about_d['phone1']??'')?>"></div>
            <div class="fg"><label>Phone 2</label><input type="text" name="phone2" value="<?=htmlspecialchars($about_d['phone2']??'')?>"></div>
            <div class="fg"><label>Helpline Label</label><input type="text" name="helpline_label" value="<?=htmlspecialchars($about_d['helpline_label']??'(24/7) Helpline')?>"></div>
        </div>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save About Us</button>
    </form></div>
</div>

<!-- ═══ WHY CHOOSE US ══════════════════════════════════════════ -->
<div class="panel <?=$active_tab==='why_choose'?'show':''?>">
    <div class="ph"><i class="fas fa-star"></i><h3>Why Choose Us</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="why_choose">
        <div class="fr full"><div class="fg"><label>Section Title</label>
            <input type="text" name="title" value="<?=htmlspecialchars($sec['why_choose']['title']??'Why Choose Us!')?>">
        </div></div>
        <div class="fr full"><div class="fg"><label>Description</label>
            <textarea name="description" class="admin-rte" data-h="150"><?=htmlspecialchars($sec['why_choose']['description']??'')?></textarea>
        </div></div>
        <div class="fr">
            <div class="fg"><label>NAAC Grade Text</label>
                <input type="text" name="naac_grade" value="<?=htmlspecialchars($why_d['naac_grade']??'Achieved NAAC A+')?>">
            </div>
            <div class="fg"><label>View More Button Text</label>
                <input type="text" name="view_more_text" value="<?=htmlspecialchars($why_d['view_more_text']??'View More')?>">
            </div>
        </div>
        <div class="fr">
            <?php urlField('view_more_link', $why_d['view_more_link']??'#', 'naac.php', 'View More URL'); ?>
            <div class="fg"></div>
        </div>
        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:1rem">Right Side Media</p>
        <div class="fr full"><div class="fg"><label>Media Type</label>
            <div class="rg">
                <label class="ro"><input type="radio" name="media_type" value="image" <?=($why_d['media_type']??'image')==='image'?'checked':''?>> 🖼️ Image</label>
                <label class="ro"><input type="radio" name="media_type" value="video" <?=($why_d['media_type']??'')==='video'?'checked':''?>> 🎬 Video</label>
            </div>
        </div></div>
        <div class="fr">
            <?php imgField('media_src', $why_d['media_src']??'', 'Image / Video'); ?>
            <div class="fg"><label>Alt Text</label>
                <input type="text" name="media_alt" value="<?=htmlspecialchars($why_d['media_alt']??'')?>">
            </div>
        </div>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Why Choose Us</button>
    </form></div>
</div>

<!-- ═══ DISTINCT BOXES ═════════════════════════════════════════ -->
<div class="panel <?=$active_tab==='distinct_boxes'?'show':''?>">
    <div class="ph"><i class="fas fa-th-large"></i><h3>Distincts Service Boxes</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="distinct_boxes">
        <input type="hidden" name="description" value="">
        <div class="fr" style="margin-bottom:1rem;">
            <div class="fg"><label>Section Title</label><input type="text" name="title" value="<?=htmlspecialchars($sec['distinct_boxes']['title']??'DISTINCTS')?>"></div>
        </div>
        <div id="box-list">
        <?php foreach($dist_boxes as $i=>$box): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Service Box <?=$i+1?></span>
                <?php if($i>=3):?><button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button><?php endif;?>
            </div>
            <div class="fr">
                <div class="fg"><label>Icon Class</label><input type="text" name="box_icon[]" value="<?=htmlspecialchars($box['icon']??'fas fa-star')?>"></div>
                <div class="fg"><label>Title</label><input type="text" name="box_title[]" value="<?=htmlspecialchars($box['title']??'')?>"></div>
            </div>
            <div class="fr">
                <div class="fg"><label>Description</label><input type="text" name="box_desc[]" value="<?=htmlspecialchars($box['description']??'')?>"></div>
                <?php urlField('box_link[]', $box['link']??'#', 'page.php', '🔗 Click Here URL'); ?>
            </div>
            <div class="fr">
                <div class="fg"><label>Hover Icon</label><input type="text" name="box_click_icon[]" value="<?=htmlspecialchars($box['click_icon']??'fas fa-arrow-right')?>"></div>
                <div class="fg"></div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addBox()"><i class="fas fa-plus"></i> Add Service Box</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Service Boxes</button>
    </form></div>
</div>

<!-- ═══ CONTACT FORM ════════════════════════════════════════════ -->
<div class="panel <?=$active_tab==='contact_form'?'show':''?>">
    <div class="ph"><i class="fas fa-envelope"></i><h3>Contact Form</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="contact_form">
        <div class="fr">
            <div class="fg"><label>Form Heading</label>
                <input type="text" name="title" value="<?=htmlspecialchars($sec['contact_form']['title']??"Let's get in touch")?>">
            </div>
            <div class="fg"><label>Sub-Heading</label>
                <input type="text" name="description" value="<?=htmlspecialchars($sec['contact_form']['description']??'Have questions? Send us a message.')?>">
            </div>
        </div>
        <div class="fr">
            <?php urlField('cf_action', $cf_d['action']??'send_feedback.php', 'send_feedback.php', 'Form Handler File'); ?>
            <div class="fg"><label>Submit Button Text</label>
                <input type="text" name="cf_submit_text" value="<?=htmlspecialchars($cf_d['submit_text']??'Submit')?>">
            </div>
        </div>
        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:1rem">Branch Dropdown Options</p>
        <div id="branch-list">
        <?php foreach($branchOpts as $i=>$opt): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Branch <?=$i+1?></span>
                <?php if($i>0):?><button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button><?php endif;?>
            </div>
            <div class="fr">
                <div class="fg"><label>Short Value</label><input type="text" name="branch_value[]" value="<?=htmlspecialchars($opt['value']??'')?>"></div>
                <div class="fg"><label>Display Label</label><input type="text" name="branch_label[]" value="<?=htmlspecialchars($opt['label']??'')?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addBranchOpt()"><i class="fas fa-plus"></i> Add Branch</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Contact Form</button>
    </form></div>
</div>

<!-- ═══ SUCCESSES ═══════════════════════════════════════════════ -->
<?php $slides = jd($sec['successes']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='successes'?'show':''?>">
    <div class="ph"><i class="fas fa-trophy"></i><h3>Our Successes</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="successes">
        <div class="fr">
            <div class="fg"><label>Section Title</label><input type="text" name="title" value="<?=htmlspecialchars($sec['successes']['title']??'')?>"></div>
            <div class="fg"><label>Section Subtitle</label><input type="text" name="description" value="<?=htmlspecialchars($sec['successes']['description']??'')?>"></div>
        </div>
        <div id="slide-list">
        <?php foreach($slides as $i=>$sl): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Slide #<?=$i+1?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <?php imgField('slide_image[]', $sl['image']??'', 'Slide Image'); ?>
                <div class="fg"><label>Alt Text</label><input type="text" name="slide_alt[]" value="<?=htmlspecialchars($sl['alt']??'')?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addSlide()"><i class="fas fa-plus"></i> Add Slide</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Successes</button>
    </form></div>
</div>

<!-- ═══ ANNOUNCEMENTS ═══════════════════════════════════════════ -->
<?php $anns = jd($sec['announcements']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='announcements'?'show':''?>">
    <div class="ph"><i class="fas fa-bullhorn"></i><h3>Announcements</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="announcements">
        <input type="hidden" name="title" value="Latest Announcements">
        <input type="hidden" name="description" value="">
        <div id="ann-list">
        <?php foreach($anns as $a): ?>
        <div class="ri" style="padding:.85rem">
            <div style="display:flex;gap:.65rem;align-items:center">
                <input type="text" name="announcement[]" value="<?=htmlspecialchars($a['text']??'')?>"
                       style="flex:1;padding:.6rem .85rem;border:1px solid var(--br);border-radius:6px;font-size:.84rem;font-family:inherit">
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addAnn()"><i class="fas fa-plus"></i> Add Announcement</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Announcements</button>
    </form></div>
</div>

<!-- ═══ STATS ═══════════════════════════════════════════════════ -->
<div class="panel <?=$active_tab==='stats'?'show':''?>">
    <div class="ph"><i class="fas fa-chart-bar"></i><h3>Stats / Excellence</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="stats">
        <div class="fr full"><div class="fg"><label>Section Title</label>
            <input type="text" name="title" value="<?=htmlspecialchars($sec['stats']['title']??'')?>">
        </div></div>
        <div class="fr">
            <div class="fg"><label>Succeed Students %</label>
                <input type="number" name="succeed_students" min="0" max="100" value="<?=(int)($stats_d['succeed_students']??94)?>">
            </div>
            <div class="fg"><label>Placements %</label>
                <input type="number" name="placements" min="0" max="100" value="<?=(int)($stats_d['placements']??83)?>">
            </div>
        </div>
        <hr class="dv">
        <div class="fr full"><div class="fg"><label>Media Type</label>
            <div class="rg">
                <label class="ro"><input type="radio" name="stats_media_type" value="video" <?=($stats_d['media_type']??'video')==='video'?'checked':''?>> 🎬 Video</label>
                <label class="ro"><input type="radio" name="stats_media_type" value="image" <?=($stats_d['media_type']??'')==='image'?'checked':''?>> 🖼️ Image</label>
            </div>
        </div></div>
        <!-- ✅ FIXED: replaced imgField with statsMediaField that supports video upload -->
        <div class="fr">
            <?php statsMediaField('stats_media_src', $stats_d['media_src']??''); ?>
            <div class="fg"><label>Video Poster (optional)<span class="ht">Thumbnail shown before video loads</span></label>
                <input type="text" name="stats_media_poster" value="<?=htmlspecialchars($stats_d['media_poster']??'')?>" placeholder="/uploads/poster.jpg">
            </div>
        </div>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Stats</button>
    </form></div>
</div>

<!-- ═══ GALLERY ═════════════════════════════════════════════════ -->
<?php $imgs = jd($sec['gallery']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='gallery'?'show':''?>">
    <div class="ph"><i class="fas fa-images"></i><h3>Campus Gallery</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="gallery">
        <div class="fr">
            <div class="fg"><label>Section Title</label><input type="text" name="title" value="<?=htmlspecialchars($sec['gallery']['title']??'')?>"></div>
            <div class="fg"><label>Section Subtitle</label><input type="text" name="description" value="<?=htmlspecialchars($sec['gallery']['description']??'')?>"></div>
        </div>
        <div id="gal-list">
        <?php foreach($imgs as $i=>$img): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Image #<?=$i+1?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <?php imgField('gallery_image[]', $img['image']??'', 'Gallery Image'); ?>
                <div class="fg"><label>Category</label><input type="text" name="gallery_cat[]" value="<?=htmlspecialchars($img['category']??'')?>"></div>
            </div>
            <div class="fr">
                <div class="fg"><label>Title</label><input type="text" name="gallery_title[]" value="<?=htmlspecialchars($img['title']??'')?>"></div>
                <div class="fg"><label>Description</label><input type="text" name="gallery_desc[]" value="<?=htmlspecialchars($img['description']??'')?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addGal()"><i class="fas fa-plus"></i> Add Gallery Image</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Gallery</button>
    </form></div>
</div>

<!-- ═══ BRANCHES ════════════════════════════════════════════════ -->
<?php $brnches = jd($sec['branches']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='branches'?'show':''?>">
    <div class="ph"><i class="fas fa-graduation-cap"></i><h3>Our Branches</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="branches">
        <div class="fr">
            <div class="fg"><label>Section Title</label><input type="text" name="title" value="<?=htmlspecialchars($sec['branches']['title']??'')?>"></div>
            <div class="fg"><label>Description</label><input type="text" name="description" value="<?=htmlspecialchars($sec['branches']['description']??'')?>"></div>
        </div>
        <div id="brnch-list">
        <?php foreach($brnches as $i=>$b): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Branch #<?=$i+1?> — <?=htmlspecialchars($b['name']??'')?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <div class="fg"><label>Short Name</label><input type="text" name="branch_name[]" value="<?=htmlspecialchars($b['name']??'')?>"></div>
                <div class="fg"><label>Category Label</label><input type="text" name="branch_category[]" value="<?=htmlspecialchars($b['category']??'')?>"></div>
            </div>
            <div class="fr full"><div class="fg"><label>Description</label>
                <textarea name="branch_desc[]" class="admin-rte" data-h="150" style="min-height:70px"><?=htmlspecialchars($b['description']??'')?></textarea>
            </div></div>
            <div class="fr">
                <?php imgField('branch_image[]', $b['image']??'', 'Background Image'); ?>
                <?php urlField('branch_link[]', $b['link']??'#', 'branch-detail.php', 'Detail Page URL'); ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addBrnch()"><i class="fas fa-plus"></i> Add Branch</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Branches</button>
    </form></div>
</div>

<!-- ═══ TESTIMONIALS ════════════════════════════════════════════ -->
<?php $tests = jd($sec['testimonials']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='testimonials'?'show':''?>">
    <div class="ph"><i class="fas fa-comment-dots"></i><h3>Student Testimonials</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="testimonials">
        <div class="fr">
            <div class="fg"><label>Section Title</label><input type="text" name="title" value="<?=htmlspecialchars($sec['testimonials']['title']??'')?>"></div>
            <div class="fg"><label>Subtitle</label><input type="text" name="description" value="<?=htmlspecialchars($sec['testimonials']['description']??'')?>"></div>
        </div>
        <div id="test-list">
        <?php foreach($tests as $i=>$t): ?>
        <div class="ri">
            <div class="ri-hd"><span class="ri-num">Testimonial #<?=$i+1?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <div class="fg"><label>Student Name</label><input type="text" name="test_name[]" value="<?=htmlspecialchars($t['name']??'')?>"></div>
                <div class="fg"><label>Role / Department</label><input type="text" name="test_role[]" value="<?=htmlspecialchars($t['role']??'')?>"></div>
            </div>
            <div class="fr full"><div class="fg"><label>Testimonial Content</label>
                <textarea name="test_content[]" class="admin-rte" data-h="150" style="min-height:80px"><?=htmlspecialchars($t['content']??'')?></textarea>
            </div></div>
            <div class="fr">
                <div class="fg"><label>Star Rating (1–5)</label>
                    <input type="number" name="test_stars[]" min="1" max="5" value="<?=(int)($t['stars']??5)?>">
                </div>
                <?php imgField('test_avatar[]', $t['avatar']??'', 'Avatar Photo'); ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addTest()"><i class="fas fa-plus"></i> Add Testimonial</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Testimonials</button>
    </form></div>
</div>

<!-- ═══ RECRUITERS ══════════════════════════════════════════════ -->
<?php $recs = jd($sec['recruiters']['extra_data']??''); ?>
<div class="panel <?=$active_tab==='recruiters'?'show':''?>">
    <div class="ph"><i class="fas fa-briefcase"></i><h3>Recruiter Logos</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="recruiters">
        <div class="fr">
            <div class="fg"><label>Section Title</label><input type="text" name="title" value="<?=htmlspecialchars($sec['recruiters']['title']??'')?>"></div>
            <div class="fg"><label>Subtitle</label><input type="text" name="description" value="<?=htmlspecialchars($sec['recruiters']['description']??'')?>"></div>
        </div>
        <div id="rec-list">
        <?php foreach($recs as $i=>$r): ?>
        <div class="ri" style="padding:1rem">
            <div class="ri-hd"><span class="ri-num">Recruiter #<?=$i+1?></span>
                <button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button>
            </div>
            <div class="fr">
                <div class="fg"><label>Company Name</label><input type="text" name="rec_name[]" value="<?=htmlspecialchars($r['name']??'')?>"></div>
                <?php imgField('rec_logo[]', $r['logo']??'', 'Logo Image'); ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addRec()"><i class="fas fa-plus"></i> Add Recruiter</button>
        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Recruiters</button>
    </form></div>
</div>

<!-- ═══ FOOTER ════════════════════════════════════════════════ -->
<?php
$foot_s2 = $sections['footer'] ?? [];
$foot_d2 = jd($foot_s2['extra_data'] ?? '');
$foot_qls = $foot_d2['quicklinks'] ?? [
    ['label'=>'Home',   'url'=>'?slug=home'],
    ['label'=>'Join Us','url'=>'home.php#distincts'],
    ['label'=>'Apply',  'url'=>'apply.php'],
];
?>
<div class="panel <?=$active_tab==='footer'?'show':''?>">
    <div class="ph"><i class="fas fa-shoe-prints"></i><h3>Footer</h3></div>
    <div class="pb"><form method="POST">
        <input type="hidden" name="save_section" value="1">
        <input type="hidden" name="section_name" value="footer">

        <p style="font-weight:600;font-size:.86rem;margin-bottom:.85rem">🏷️ Branding</p>
        <div class="fr">
            <div class="fg"><label>Logo Letter <span class="ht">Single letter shown in box</span></label>
                <input type="text" name="foot_logo_letter" maxlength="2"
                       value="<?=htmlspecialchars($foot_d2['logo_letter']??'I')?>">
            </div>
            <div class="fg"><label>Logo Name</label>
                <input type="text" name="foot_logo_text"
                       value="<?=htmlspecialchars($foot_d2['logo_text']??'Ideal Institute')?>">
            </div>
        </div>
        <div class="fr full">
            <div class="fg"><label>About / Tagline Text</label>
                <textarea name="foot_about_text" class="admin-rte" data-h="120"
                          style="min-height:80px;"><?=htmlspecialchars($foot_d2['about_text']??'Ideal Institute of Technology is committed to providing quality education and fostering innovation in engineering and technology, creating leaders of tomorrow.')?></textarea>
            </div>
        </div>

        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:.85rem">🔗 Social Links <span style="font-weight:400;color:#9ca3af;">(leave blank to hide)</span></p>
        <div class="fr">
            <div class="fg"><label>Facebook URL</label><input type="text" name="foot_social_facebook" value="<?=htmlspecialchars($foot_d2['social_facebook']??'')?>"></div>
            <div class="fg"><label>YouTube URL</label><input type="text" name="foot_social_youtube" value="<?=htmlspecialchars($foot_d2['social_youtube']??'')?>"></div>
        </div>
        <div class="fr">
            <div class="fg"><label>Instagram URL</label><input type="text" name="foot_social_instagram" value="<?=htmlspecialchars($foot_d2['social_instagram']??'')?>"></div>
            <div class="fg"><label>LinkedIn URL</label><input type="text" name="foot_social_linkedin" value="<?=htmlspecialchars($foot_d2['social_linkedin']??'')?>"></div>
        </div>

        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:.85rem">📋 Quick Links</p>
        <div class="fr">
            <div class="fg"><label>Section Heading</label>
                <input type="text" name="foot_ql_title" value="<?=htmlspecialchars($foot_d2['quicklinks_title']??'Quick Links')?>">
            </div>
            <div class="fg"></div>
        </div>
        <div id="ql-list">
            <?php foreach ($foot_qls as $i => $ql): ?>
            <div class="ri" style="padding:.75rem">
                <div class="ri-hd"><span class="ri-num">Link <?=$i+1?></span>
                    <?php if($i>0):?><button type="button" class="rm-btn" onclick="this.closest('.ri').remove()"><i class="fas fa-trash"></i></button><?php endif;?>
                </div>
                <div class="fr">
                    <div class="fg"><label>Label</label>
                        <input type="text" name="ql_label[]" value="<?=htmlspecialchars($ql['label']??'')?>">
                    </div>
                    <?php urlField('ql_url[]', $ql['url']??'#', 'page.php or #anchor', 'URL'); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="add-btn" onclick="addQl()"><i class="fas fa-plus"></i> Add Quick Link</button>

        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:.85rem">📞 Contact Info</p>
        <div class="fr">
            <div class="fg"><label>Section Heading</label>
                <input type="text" name="foot_contact_title" value="<?=htmlspecialchars($foot_d2['contact_title']??'Contact Us')?>">
            </div>
            <div class="fg"><label>Phone</label>
                <input type="text" name="foot_phone" value="<?=htmlspecialchars($foot_d2['phone']??'+91 9121214421')?>">
            </div>
        </div>
        <div class="fr">
            <div class="fg"><label>Email</label>
                <input type="text" name="foot_email" value="<?=htmlspecialchars($foot_d2['email']??'info@idealtech.ac.in')?>">
            </div>
            <div class="fg"><label>Address <span class="ht">HTML allowed, e.g. use &lt;br&gt; for line break</span></label>
                <input type="text" name="foot_address"
                       value="<?=htmlspecialchars($foot_d2['address']??'Ideal Institute of Technology,<br>Kakinada, Andhra Pradesh')?>">
            </div>
        </div>

        <hr class="dv">
        <p style="font-weight:600;font-size:.86rem;margin-bottom:.85rem">🗺️ Map &amp; Copyright</p>
        <div class="fr full">
            <div class="fg"><label>Google Maps Embed URL <span class="ht">The src= value from Google Maps embed code</span></label>
                <input type="text" name="foot_map_embed"
                       value="<?=htmlspecialchars($foot_d2['map_embed']??'https://maps.google.com/maps?width=100%25&height=600&hl=en&q=Ideal%20Institute%20of%20Technology,%20Kakinada,%20Andhra%20Pradesh&t=&z=14&ie=UTF8&iwloc=B&output=embed')?>">
            </div>
        </div>
        <div class="fr full">
            <div class="fg"><label>Copyright Text <span class="ht">HTML allowed · use &amp;copy; for ©</span></label>
                <input type="text" name="foot_copyright"
                       value="<?=htmlspecialchars($foot_d2['copyright']??('&copy; '.date('Y').' Ideal Institute of Technology. All Rights Reserved.'))?>">
            </div>
        </div>

        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Footer</button>
    </form></div>
</div>

</div><!-- /content -->
</main>

<script>
const IMG_UPLOAD_URL   = '<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES) ?>?action=upload_image';
const VIDEO_UPLOAD_URL = '<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES) ?>?action=upload_video';

// ══════════════════════════════════════════════════════════
// STATS MEDIA FIELD — video + image upload JS
// ══════════════════════════════════════════════════════════
function smfSwitchTab(uid, tab) {
    ['vid','img','path'].forEach(function(t) {
        const btn  = document.getElementById('smftab_'+t+'_'+uid);
        const zone = document.getElementById(t==='path' ? 'smfmanual_'+uid : 'smf'+(t==='vid'?'v':'i')+'zone_'+uid);
        if (btn)  btn.classList.remove('active');
        if (zone) zone.style.display = 'none';
    });
    if (tab === 'video') {
        const b = document.getElementById('smftab_vid_'+uid);
        const z = document.getElementById('smfvzone_'+uid);
        if (b) b.classList.add('active');
        if (z) z.style.display = '';
    } else if (tab === 'image') {
        const b = document.getElementById('smftab_img_'+uid);
        const z = document.getElementById('smfizone_'+uid);
        if (b) b.classList.add('active');
        if (z) z.style.display = '';
    } else {
        const b = document.getElementById('smftab_path_'+uid);
        const z = document.getElementById('smfmanual_'+uid);
        if (b) b.classList.add('active');
        if (z) z.style.display = '';
        const hid = document.getElementById('smfhid_'+uid);
        const inp = document.getElementById('smfmanualinp_'+uid);
        if (hid && inp && !inp.value) inp.value = hid.value;
    }
}

function smfManualSync(uid, fieldName) {
    const inp  = document.getElementById('smfmanualinp_'+uid);
    const hid  = document.getElementById('smfhid_'+uid);
    if (!inp || !hid) return;
    hid.value = inp.value.trim();
    const prev = document.getElementById('smfprev_'+uid);
    const path = document.getElementById('smfprevpath_'+uid);
    if (inp.value.trim()) {
        if (path) path.textContent = inp.value.trim();
        if (prev) prev.style.display = 'flex';
    } else {
        if (prev) prev.style.display = 'none';
    }
}

function smfClear(uid, fieldName) {
    const hid  = document.getElementById('smfhid_'+uid);
    const inp  = document.getElementById('smfmanualinp_'+uid);
    const prev = document.getElementById('smfprev_'+uid);
    if (hid)  hid.value  = '';
    if (inp)  inp.value  = '';
    if (prev) prev.style.display = 'none';
    // Reset both upload zones
    ['v','i'].forEach(function(t) {
        const zone = document.getElementById('smf'+t+'zone_'+uid);
        if (!zone) return;
        zone.classList.remove('done','uploading','drag');
        const prog = zone.querySelector('.img-progress-wrap');
        const cont = zone.querySelector('.img-zone-content');
        if (prog) prog.style.display = 'none';
        if (cont) cont.style.display = '';
    });
}

function smfVideoDrop(event, uid, fieldName) {
    event.preventDefault();
    const zone = document.getElementById('smfvzone_'+uid);
    if (zone) zone.classList.remove('drag');
    const files = event.dataTransfer.files;
    if (!files || !files[0]) return;
    const fi = document.getElementById('smfvfile_'+uid);
    if (fi) { const dt=new DataTransfer(); dt.items.add(files[0]); fi.files=dt.files; smfVideoUpload(fi,uid,fieldName); }
}

function smfImageDrop(event, uid, fieldName) {
    event.preventDefault();
    const zone = document.getElementById('smfizone_'+uid);
    if (zone) zone.classList.remove('drag');
    const files = event.dataTransfer.files;
    if (!files || !files[0]) return;
    const fi = document.getElementById('smfifile_'+uid);
    if (fi) { const dt=new DataTransfer(); dt.items.add(files[0]); fi.files=dt.files; smfImageUpload(fi,uid,fieldName); }
}

function smfVideoUpload(fileInput, uid, fieldName) {
    const file = fileInput.files[0];
    if (!file) return;
    const allowed = ['video/mp4','video/webm','video/ogg','video/quicktime'];
    if (!allowed.includes(file.type) && !file.name.match(/\.(mp4|webm|ogg|mov)$/i)) {
        alert('Please select a video file: MP4, WebM, OGG, or MOV.');
        return;
    }
    const zone     = document.getElementById('smfvzone_'+uid);
    const prog     = document.getElementById('smfvprog_'+uid);
    const progFill = document.getElementById('smfvprogfill_'+uid);
    const progLbl  = document.getElementById('smfvproglbl_'+uid);
    const hid      = document.getElementById('smfhid_'+uid);
    const prev     = document.getElementById('smfprev_'+uid);
    const prevPath = document.getElementById('smfprevpath_'+uid);
    const cont     = zone ? zone.querySelector('.img-zone-content') : null;

    if (zone)    zone.classList.add('uploading');
    if (cont)    cont.style.display = 'none';
    if (prog)    prog.style.display = 'flex';
    if (progFill) progFill.style.width = '5%';
    if (progLbl)  progLbl.textContent = 'Uploading video…';

    const fd = new FormData();
    fd.append('video', file);

    const xhr = new XMLHttpRequest();
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable && progFill && progLbl) {
            const pct = Math.min(95, Math.round(e.loaded / e.total * 100));
            progFill.style.width = pct + '%';
            progLbl.textContent  = 'Uploading… ' + pct + '%';
        }
    });
    xhr.addEventListener('load', function() {
        if (progFill) progFill.style.width = '100%';
        let res;
        try { res = JSON.parse(xhr.responseText.trim()); } catch(e) { res = {ok:false,error:'Parse error'}; }
        if (res.ok) {
            if (hid) hid.value = res.path;
            if (prevPath) prevPath.textContent = res.path;
            if (prev) prev.style.display = 'flex';
            if (zone) { zone.classList.remove('uploading'); zone.classList.add('done'); }
            if (prog) prog.style.display = 'none';
            if (zone && cont) {
                cont.innerHTML = '<i class="fas fa-check-circle" style="color:#059669;font-size:1.4rem;flex-shrink:0"></i>'
                    + '<div><span>Uploaded: <strong>' + res.name + '</strong></span>'
                    + '<small style="color:#059669">Video ready · path saved</small></div>';
                cont.style.display = '';
            }
        } else {
            if (zone) zone.classList.remove('uploading');
            if (prog) prog.style.display = 'none';
            if (cont) cont.style.display = '';
            alert('Video upload error: ' + (res.error || 'Unknown error'));
        }
    });
    xhr.addEventListener('error', function() {
        if (zone) zone.classList.remove('uploading');
        if (prog) prog.style.display = 'none';
        if (cont) cont.style.display = '';
        alert('Network error during video upload.');
    });
    xhr.timeout = 600000;
    xhr.open('POST', VIDEO_UPLOAD_URL);
    xhr.send(fd);
}

function smfImageUpload(fileInput, uid, fieldName) {
    const file = fileInput.files[0];
    if (!file) return;
    const allowed = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
    if (!allowed.includes(file.type)) {
        alert('Please select an image: JPG, PNG, GIF, WebP, or SVG.');
        return;
    }
    const zone     = document.getElementById('smfizone_'+uid);
    const prog     = document.getElementById('smfiprog_'+uid);
    const progFill = document.getElementById('smfiprogfill_'+uid);
    const progLbl  = document.getElementById('smfiproglbl_'+uid);
    const hid      = document.getElementById('smfhid_'+uid);
    const prev     = document.getElementById('smfprev_'+uid);
    const prevPath = document.getElementById('smfprevpath_'+uid);
    const cont     = zone ? zone.querySelector('.img-zone-content') : null;

    if (zone)    zone.classList.add('uploading');
    if (cont)    cont.style.display = 'none';
    if (prog)    prog.style.display = 'flex';
    if (progFill) progFill.style.width = '5%';
    if (progLbl)  progLbl.textContent = 'Uploading image…';

    const fd = new FormData();
    fd.append('image', file);

    const xhr = new XMLHttpRequest();
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable && progFill && progLbl) {
            const pct = Math.min(95, Math.round(e.loaded / e.total * 100));
            progFill.style.width = pct + '%';
            progLbl.textContent  = 'Uploading… ' + pct + '%';
        }
    });
    xhr.addEventListener('load', function() {
        if (progFill) progFill.style.width = '100%';
        let res;
        try { res = JSON.parse(xhr.responseText.trim()); } catch(e) { res = {ok:false,error:'Parse error'}; }
        if (res.ok) {
            if (hid) hid.value = res.path;
            if (prevPath) prevPath.textContent = res.path;
            if (prev) prev.style.display = 'flex';
            if (zone) { zone.classList.remove('uploading'); zone.classList.add('done'); }
            if (prog) prog.style.display = 'none';
            if (zone && cont) {
                cont.innerHTML = '<i class="fas fa-check-circle" style="color:#059669;font-size:1.4rem;flex-shrink:0"></i>'
                    + '<div><span>Uploaded: <strong>' + res.name + '</strong></span>'
                    + '<small style="color:#059669">Image ready · path saved</small></div>';
                cont.style.display = '';
            }
        } else {
            if (zone) zone.classList.remove('uploading');
            if (prog) prog.style.display = 'none';
            if (cont) cont.style.display = '';
            alert('Image upload error: ' + (res.error || 'Unknown error'));
        }
    });
    xhr.addEventListener('error', function() {
        if (zone) zone.classList.remove('uploading');
        if (prog) prog.style.display = 'none';
        if (cont) cont.style.display = '';
        alert('Network error during image upload.');
    });
    xhr.timeout = 300000;
    xhr.open('POST', IMG_UPLOAD_URL);
    xhr.send(fd);
}

// ══════════════════════════════════════════════════════════
// EXISTING IMAGE FIELD JS (unchanged)
// ══════════════════════════════════════════════════════════
function imgSwitchTab(uid, tab) {
    const tabUp   = document.getElementById('tab_up_'   + uid);
    const tabPath = document.getElementById('tab_path_' + uid);
    const zone    = document.getElementById('zone_'     + uid);
    const manual  = document.getElementById('manual_'   + uid);
    if (tab === 'upload') {
        tabUp.classList.add('active'); tabPath.classList.remove('active');
        zone.style.display = ''; manual.style.display = 'none';
    } else {
        tabPath.classList.add('active'); tabUp.classList.remove('active');
        zone.style.display = 'none'; manual.style.display = '';
        const hid = document.getElementById('hid_' + uid);
        const inp = document.getElementById('manualinp_' + uid);
        if (hid && inp && !inp.value) inp.value = hid.value;
    }
}

function imgManualSync(uid, fieldName) {
    const inp = document.getElementById('manualinp_' + uid);
    const hid = document.getElementById('hid_'       + uid);
    if (!inp || !hid) return;
    hid.value = inp.value.trim();
    const prev = document.getElementById('prev_' + uid);
    const thumb = document.getElementById('thumb_' + uid);
    const prevpath = document.getElementById('prevpath_' + uid);
    if (inp.value.trim()) {
        if (thumb) thumb.src = inp.value.trim();
        if (prevpath) prevpath.textContent = inp.value.trim();
        if (prev) prev.style.display = 'flex';
    } else {
        if (prev) prev.style.display = 'none';
    }
}

function imgOnDrop(event, uid, fieldName) {
    event.preventDefault();
    const zone = document.getElementById('zone_' + uid);
    if (zone) zone.classList.remove('drag');
    const files = event.dataTransfer.files;
    if (!files || !files[0]) return;
    const fileInput = document.getElementById('file_' + uid);
    if (fileInput) {
        const dt = new DataTransfer();
        dt.items.add(files[0]);
        fileInput.files = dt.files;
        imgUpload(fileInput, uid, fieldName);
    }
}

function imgUpload(fileInput, uid, fieldName) {
    const file = fileInput.files[0];
    if (!file) return;
    const allowedTypes = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
    if (!allowedTypes.includes(file.type)) {
        alert('Invalid file type. Please upload JPG, PNG, GIF, WebP, or SVG.');
        return;
    }
    const zone        = document.getElementById('zone_'     + uid);
    const prog        = document.getElementById('prog_'     + uid);
    const progFill    = document.getElementById('progfill_' + uid);
    const progLbl     = document.getElementById('proglbl_'  + uid);
    const hid         = document.getElementById('hid_'      + uid);
    const prev        = document.getElementById('prev_'     + uid);
    const thumb       = document.getElementById('thumb_'    + uid);
    const prevPath    = document.getElementById('prevpath_' + uid);
    const zoneContent = zone ? zone.querySelector('.img-zone-content') : null;

    if (zone)        zone.classList.add('uploading');
    if (zoneContent) zoneContent.style.display = 'none';
    if (prog)        prog.style.display = 'flex';
    if (progFill)    progFill.style.width = '5%';
    if (progLbl)     progLbl.textContent = 'Uploading…';

    const formData = new FormData();
    formData.append('image', file);

    const xhr = new XMLHttpRequest();
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable && progFill && progLbl) {
            const pct = Math.min(95, Math.round(e.loaded / e.total * 100));
            progFill.style.width = pct + '%';
            progLbl.textContent  = 'Uploading… ' + pct + '%';
        }
    });
    xhr.addEventListener('load', function() {
        if (progFill) progFill.style.width = '100%';
        let res;
        try { res = JSON.parse(xhr.responseText.trim().replace(/^\uFEFF/, '')); }
        catch(e) { imgUploadError(uid, zone, zoneContent, prog, 'Server returned invalid response:\n' + xhr.responseText.substring(0, 300)); return; }
        if (res.ok) {
            if (hid) hid.value = res.path;
            if (thumb) { thumb.src = res.path; thumb.style.opacity = '1'; }
            if (prevPath) prevPath.textContent = res.path;
            if (prev) prev.style.display = 'flex';
            if (zone) { zone.classList.remove('uploading'); zone.classList.add('done'); }
            if (prog) prog.style.display = 'none';
            if (zone) {
                const ec = zone.querySelector('.img-zone-content');
                const ef = zone.querySelector('.img-file-input');
                if (ec) ec.remove();
                if (ef) ef.remove();
                const s = document.createElement('div');
                s.className = 'img-success-row';
                s.innerHTML = '<i class="fas fa-check-circle"></i> Uploaded: <strong style="margin-left:.25rem">'
                    + res.name + '</strong>'
                    + ' <button type="button" class="img-clear-btn" style="margin-left:auto" onclick="imgClear(\''
                    + uid + '\',\'' + fieldName + '\')"><i class="fas fa-times"></i> Change</button>';
                zone.appendChild(s);
            }
        } else {
            imgUploadError(uid, zone, zoneContent, prog, res.error || 'Upload failed.');
        }
    });
    xhr.addEventListener('error',   function() { imgUploadError(uid, zone, zoneContent, prog, 'Network error.'); });
    xhr.addEventListener('timeout', function() { imgUploadError(uid, zone, zoneContent, prog, 'Upload timed out.'); });
    xhr.timeout = 300000;
    xhr.open('POST', IMG_UPLOAD_URL);
    xhr.send(formData);
}

function imgUploadError(uid, zone, zoneContent, prog, message) {
    if (zone) zone.classList.remove('uploading');
    if (prog) prog.style.display = 'none';
    if (zoneContent) zoneContent.style.display = '';
    alert('Upload error: ' + message);
}

function imgClear(uid, fieldName) {
    const hid    = document.getElementById('hid_'       + uid);
    const inp    = document.getElementById('manualinp_' + uid);
    const prev   = document.getElementById('prev_'      + uid);
    const zone   = document.getElementById('zone_'      + uid);
    const tabUp  = document.getElementById('tab_up_'    + uid);
    const tabPath= document.getElementById('tab_path_'  + uid);
    const manual = document.getElementById('manual_'    + uid);
    if (hid) hid.value = '';
    if (inp) inp.value = '';
    if (prev) prev.style.display = 'none';
    if (zone) {
        zone.classList.remove('done','uploading','drag');
        zone.innerHTML =
            '<input type="file" id="file_'+uid+'" accept="image/*" class="img-file-input"'
            +' onchange="imgUpload(this,\''+uid+'\',\''+fieldName+'\')">'
            +'<div class="img-zone-content" onclick="document.getElementById(\'file_'+uid+'\').click()">'
            +'<i class="fas fa-cloud-upload-alt"></i>'
            +'<div><span>Click or drag &amp; drop to upload</span>'
            +'<small>JPG · PNG · GIF · WebP · SVG · No size limit</small></div>'
            +'</div>'
            +'<div class="img-progress-wrap" id="prog_'+uid+'" style="display:none">'
            +'<div class="img-progress-bar"><div class="img-progress-fill" id="progfill_'+uid+'"></div></div>'
            +'<span class="img-progress-label" id="proglbl_'+uid+'">Uploading…</span>'
            +'</div>';
        zone.ondragover  = function(e){ e.preventDefault(); zone.classList.add('drag'); };
        zone.ondragleave = function(){ zone.classList.remove('drag'); };
        zone.ondrop      = function(e){ imgOnDrop(e,uid,fieldName); };
    }
    if (tabUp)   tabUp.classList.add('active');
    if (tabPath) tabPath.classList.remove('active');
    if (zone)    zone.style.display = '';
    if (manual)  manual.style.display = 'none';
}

// Video upload (Hero)
const heroInput    = document.getElementById('heroVideoInput');
const uploadBtn    = document.getElementById('uploadBtn');
const dropZone     = document.getElementById('dropZone');
const progressBar  = document.getElementById('progressBar');
const progressFill = document.getElementById('progressFill');

function onVideoSelected(input) {
    if (input.files && input.files[0]) {
        const f = input.files[0];
        const fname = document.getElementById('vuzFname');
        if (fname) { fname.textContent = '📹 '+f.name+'  ('+(f.size/1024/1024).toFixed(1)+' MB)'; fname.style.display='inline-block'; }
        if (uploadBtn) uploadBtn.disabled = false;
    }
}

if (dropZone) {
    ['dragenter','dragover'].forEach(e => dropZone.addEventListener(e, ev => { ev.preventDefault(); dropZone.classList.add('drag'); }));
    ['dragleave','drop'].forEach(e => dropZone.addEventListener(e, ev => { ev.preventDefault(); dropZone.classList.remove('drag'); }));
    dropZone.addEventListener('drop', ev => {
        if (ev.dataTransfer.files[0]) {
            const dt = new DataTransfer(); dt.items.add(ev.dataTransfer.files[0]); heroInput.files = dt.files; onVideoSelected(heroInput);
        }
    });
}

const videoForm = document.getElementById('videoUploadForm');
if (videoForm) {
    videoForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (!heroInput.files || !heroInput.files[0]) return;
        const formData = new FormData(this);
        const xhr = new XMLHttpRequest();
        if (progressBar) progressBar.style.display = 'block';
        if (uploadBtn) { uploadBtn.disabled=true; uploadBtn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Uploading…'; }
        xhr.upload.addEventListener('progress', ev => {
            if (ev.lengthComputable && progressFill) progressFill.style.width = Math.round(ev.loaded/ev.total*100)+'%';
        });
        xhr.addEventListener('load',  () => window.location.reload());
        xhr.addEventListener('error', () => {
            if (uploadBtn) { uploadBtn.disabled=false; uploadBtn.innerHTML='<i class="fas fa-upload"></i> Upload & Set as Hero Video'; }
            alert('Video upload failed. Check server error logs.');
        });
        xhr.timeout = 600000;
        xhr.open('POST', window.location.href);
        xhr.send(formData);
    });
}

function urlTab(btn, targetId) {
    const wrap = btn.closest('.url-combo');
    wrap.querySelectorAll('.url-tab').forEach(t => t.classList.remove('on'));
    btn.classList.add('on');
    const isSel = targetId.startsWith('sel_');
    const selDiv = wrap.querySelector('[id^="sel_"]');
    const manDiv = wrap.querySelector('[id^="man_"]');
    if (selDiv) selDiv.classList.toggle('vis', isSel);
    if (manDiv) manDiv.classList.toggle('vis', !isSel);
}
function syncFromSel(sel) {
    const wrap = sel.closest('.url-combo');
    const inp  = wrap ? wrap.querySelector('.url-manual input[type=text]') : null;
    if (inp) inp.value = sel.value;
}
function ufTab(btn, showId, hide1, hide2) {
    btn.closest('.url-combo').querySelectorAll('.url-tab').forEach(t => t.classList.remove('on'));
    btn.classList.add('on');
    [showId, hide1, hide2].forEach((id, i) => {
        const el = document.getElementById(id);
        if (el) el.style.display = i === 0 ? '' : 'none';
    });
}
function ufSelSync(sel, hidId, manInpId) {
    const hid = document.getElementById(hidId); if (hid) hid.value = sel.value;
    const inp = document.getElementById(manInpId); if (inp) inp.value = sel.value;
}
function pdfOnDrop(event, uid) {
    event.preventDefault();
    const zone = document.getElementById('pdfzone_'+uid); if (zone) zone.classList.remove('drag');
    const files = event.dataTransfer.files;
    if (!files || !files[0]) return;
    const fi = document.getElementById('pdffile_'+uid);
    if (fi) { const dt=new DataTransfer(); dt.items.add(files[0]); fi.files=dt.files; pdfUpload(fi,uid); }
}
function pdfUpload(fileInput, uid) {
    const file = fileInput.files[0]; if (!file) return;
    if (!file.name.toLowerCase().endsWith('.pdf') && file.type !== 'application/pdf') { alert('Please select a PDF file.'); return; }
    const zone=document.getElementById('pdfzone_'+uid), prog=document.getElementById('pdfprog_'+uid),
          fill=document.getElementById('pdffill_'+uid), lbl=document.getElementById('pdflbl_'+uid),
          hid=document.getElementById('hid_'+uid), cont=zone?zone.querySelector('.pdf-zone-content'):null;
    if (zone) zone.classList.add('uploading');
    if (cont) cont.style.display='none';
    if (prog) prog.style.display='flex';
    if (fill) fill.style.width='5%';
    if (lbl)  lbl.textContent='Uploading…';
    const fd=new FormData(); fd.append('image',file);
    const xhr=new XMLHttpRequest();
    xhr.upload.addEventListener('progress',function(e){
        if(e.lengthComputable&&fill) fill.style.width=Math.min(95,Math.round(e.loaded/e.total*100))+'%';
    });
    xhr.addEventListener('load',function(){
        if(fill) fill.style.width='100%';
        let res; try{res=JSON.parse(xhr.responseText.trim());}catch(e){res={ok:false,error:'Parse error'};}
        if(res.ok){
            if(hid) hid.value=res.path;
            if(prog) prog.style.display='none';
            if(zone){ zone.classList.remove('uploading'); zone.classList.add('done');
                zone.innerHTML='<div style="padding:.55rem 1rem;display:flex;align-items:center;gap:.6rem;font-size:.8rem;color:#065f46;font-weight:600">'
                    +'<i class="fas fa-check-circle" style="color:#059669"></i>&nbsp;'+res.name
                    +' <button type="button" onclick="pdfClear(\''+uid+'\')" style="margin-left:auto;background:#fef2f2;color:#dc2626;border:1px solid #fecaca;border-radius:4px;padding:.15rem .5rem;font-size:.7rem;cursor:pointer">✕ Remove</button></div>'; }
        } else {
            if(zone){zone.classList.remove('uploading');if(cont)cont.style.display='';}
            if(prog)prog.style.display='none';
            alert('PDF upload error: '+(res.error||'Unknown'));
        }
    });
    xhr.addEventListener('error',function(){ if(zone){zone.classList.remove('uploading');if(cont)cont.style.display='';} if(prog)prog.style.display='none'; alert('Upload failed.'); });
    xhr.timeout=120000; xhr.open('POST',IMG_UPLOAD_URL); xhr.send(fd);
}
function pdfClear(uid){
    const hid=document.getElementById('hid_'+uid), zone=document.getElementById('pdfzone_'+uid);
    if(hid) hid.value='';
    if(zone){ zone.classList.remove('done','uploading');
        zone.innerHTML='<input type="file" id="pdffile_'+uid+'" accept="application/pdf" class="pdf-file-input" onchange="pdfUpload(this,\''+uid+'\')">'
            +'<div class="pdf-zone-content" onclick="document.getElementById(\'pdffile_'+uid+'\').click()">'
            +'<i class="fas fa-file-pdf" style="font-size:1.4rem;color:#dc2626;flex-shrink:0"></i>'
            +'<div><span>Click or drag &amp; drop PDF</span><small>PDF files only</small></div></div>'
            +'<div class="img-progress-wrap" id="pdfprog_'+uid+'" style="display:none">'
            +'<div class="img-progress-bar"><div class="img-progress-fill" id="pdffill_'+uid+'"></div></div>'
            +'<span class="img-progress-label" id="pdflbl_'+uid+'">Uploading…</span></div>'; }
}
const DB_PAGES = <?= json_encode(array_map(fn($p)=>['url'=>$p['url'],'title'=>$p['title']],$db_pages),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?>;
const RB = '<button type="button" class="rm-btn" onclick="this.closest(\'.ri\').remove()"><i class="fas fa-trash"></i></button>';

function mk(html) { const d=document.createElement('div'); d.innerHTML=html.trim(); return d.firstElementChild; }

function newImgFieldHtml(name, label) {
    const uid = 'img_dyn_' + Math.random().toString(36).slice(2,10);
    return `<div class="fg img-wrap" id="wrap_${uid}">
        <label>${label} <span class="ht">Upload or enter path</span></label>
        <div class="img-preview" id="prev_${uid}" style="display:none">
            <img id="thumb_${uid}" src="" onerror="this.style.opacity=0" alt="preview">
            <div class="img-preview-meta">
                <span id="prevpath_${uid}" class="img-preview-path"></span>
                <button type="button" class="img-clear-btn" onclick="imgClear('${uid}','${name}')"><i class="fas fa-times"></i> Remove</button>
            </div>
        </div>
        <div class="img-tabs">
            <button type="button" class="img-tab active" id="tab_up_${uid}" onclick="imgSwitchTab('${uid}','upload')"><i class="fas fa-upload"></i> Upload</button>
            <button type="button" class="img-tab" id="tab_path_${uid}" onclick="imgSwitchTab('${uid}','path')"><i class="fas fa-keyboard"></i> Type Path</button>
        </div>
        <div class="img-upload-zone" id="zone_${uid}"
             ondragover="event.preventDefault();this.classList.add('drag')"
             ondragleave="this.classList.remove('drag')"
             ondrop="imgOnDrop(event,'${uid}','${name}')">
            <input type="file" id="file_${uid}" accept="image/*" class="img-file-input" onchange="imgUpload(this,'${uid}','${name}')">
            <div class="img-zone-content" onclick="document.getElementById('file_${uid}').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <div><span>Click or drag &amp; drop to upload</span><small>JPG · PNG · GIF · WebP · SVG · No size limit</small></div>
            </div>
            <div class="img-progress-wrap" id="prog_${uid}" style="display:none">
                <div class="img-progress-bar"><div class="img-progress-fill" id="progfill_${uid}"></div></div>
                <span class="img-progress-label" id="proglbl_${uid}">Uploading…</span>
            </div>
        </div>
        <div class="img-manual" id="manual_${uid}" style="display:none">
            <input type="text" id="manualinp_${uid}" placeholder="/uploads/photo.jpg" oninput="imgManualSync('${uid}','${name}')">
        </div>
        <input type="hidden" name="${name}" id="hid_${uid}" value="">
    </div>`;
}

function urlComboHtml(name, lbl) {
    const uid = 'uf_'+Math.random().toString(36).slice(2,8);
    if (!DB_PAGES.length) return `<div class="fg url-combo"><label>${lbl}</label><input type="text" name="${name}" value="#"></div>`;
    let opts = '<option value="">— Pick a page —</option>';
    DB_PAGES.forEach(p => { opts += `<option value="${p.url}">${p.title}</option>`; });
    return `<div class="fg url-combo"><label>${lbl}</label>
        <div class="url-tabs">
            <span class="url-tab" onclick="urlTab(this,'sel_${uid}')">📄 Choose Page</span>
            <span class="url-tab on" onclick="urlTab(this,'man_${uid}')">✏️ Type URL</span>
        </div>
        <div class="url-select" id="sel_${uid}"><select class="pg-sel" onchange="syncFromSel(this)">${opts}</select></div>
        <div class="url-manual vis" id="man_${uid}"><input type="text" name="${name}" value="#"></div>
    </div>`;
}

function addAcc(){document.getElementById('acc-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Card</span>${RB}</div><div class="fr"><div class="fg"><label>Title</label><input type="text" name="acc_title[]"></div><div class="fg"><label>Subtitle</label><input type="text" name="acc_subtitle[]"></div></div><div class="fr"><div class="fg"><label>Description</label><input type="text" name="acc_desc[]"></div>${urlComboHtml('acc_link[]','Link URL')}</div><div class="fr">${newImgFieldHtml('acc_image[]','Badge / Image')}<div class="fg"><label>Card Style</label><select name="acc_class[]"><option value="blue-card">blue-card</option><option value="yellow-card">yellow-card</option><option value="red-card">red-card</option></select></div></div></div>`));}
function addTeam(){document.getElementById('team-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Member</span>${RB}</div><div class="fr"><div class="fg"><label>Full Name</label><input type="text" name="member_name[]"></div><div class="fg"><label>Position</label><input type="text" name="member_position[]"></div></div><div class="fr full"><div class="fg"><label>Description</label><textarea name="member_desc[]" style="min-height:70px"></textarea></div></div>${newImgFieldHtml('member_image[]','Photo')}</div>`));}
function addFeat(){document.getElementById('feat-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Feature Box</span>${RB}</div><div class="fr"><div class="fg"><label>Icon Class</label><input type="text" name="feat_icon[]" value="fas fa-star"></div><div class="fg"><label>Label Text</label><input type="text" name="feat_label[]"></div></div><input type="hidden" name="feat_link[]" value="#"></div>`));}
function addBox(){document.getElementById('box-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Service Box</span>${RB}</div><div class="fr"><div class="fg"><label>Icon</label><input type="text" name="box_icon[]" value="fas fa-star"></div><div class="fg"><label>Title</label><input type="text" name="box_title[]"></div></div><div class="fr"><div class="fg"><label>Description</label><input type="text" name="box_desc[]"></div>${urlComboHtml('box_link[]','Click Here URL')}</div><div class="fr"><div class="fg"><label>Hover Icon</label><input type="text" name="box_click_icon[]" value="fas fa-arrow-right"></div><div class="fg"></div></div></div>`));}
function addBranchOpt(){document.getElementById('branch-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Branch</span>${RB}</div><div class="fr"><div class="fg"><label>Short Value</label><input type="text" name="branch_value[]"></div><div class="fg"><label>Display Label</label><input type="text" name="branch_label[]"></div></div></div>`));}
function addSlide(){document.getElementById('slide-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Slide</span>${RB}</div><div class="fr">${newImgFieldHtml('slide_image[]','Slide Image')}<div class="fg"><label>Alt Text</label><input type="text" name="slide_alt[]"></div></div></div>`));}
function addAnn(){document.getElementById('ann-list').appendChild(mk(`<div class="ri" style="padding:.85rem"><div style="display:flex;gap:.65rem;align-items:center"><input type="text" name="announcement[]" placeholder="Announcement text…" style="flex:1;padding:.6rem .85rem;border:1px solid var(--br);border-radius:6px;font-size:.84rem;font-family:inherit">${RB}</div></div>`));}
function addGal(){document.getElementById('gal-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Image</span>${RB}</div><div class="fr">${newImgFieldHtml('gallery_image[]','Gallery Image')}<div class="fg"><label>Category</label><input type="text" name="gallery_cat[]"></div></div><div class="fr"><div class="fg"><label>Title</label><input type="text" name="gallery_title[]"></div><div class="fg"><label>Description</label><input type="text" name="gallery_desc[]"></div></div></div>`));}
function addBrnch(){document.getElementById('brnch-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Branch</span>${RB}</div><div class="fr"><div class="fg"><label>Short Name</label><input type="text" name="branch_name[]"></div><div class="fg"><label>Category</label><input type="text" name="branch_category[]"></div></div><div class="fr full"><div class="fg"><label>Description</label><textarea name="branch_desc[]" style="min-height:70px"></textarea></div></div><div class="fr">${newImgFieldHtml('branch_image[]','Background Image')}${urlComboHtml('branch_link[]','Detail Page URL')}</div></div>`));}
function addTest(){document.getElementById('test-list').appendChild(mk(`<div class="ri"><div class="ri-hd"><span class="ri-num">New Testimonial</span>${RB}</div><div class="fr"><div class="fg"><label>Student Name</label><input type="text" name="test_name[]"></div><div class="fg"><label>Role / Dept</label><input type="text" name="test_role[]"></div></div><div class="fr full"><div class="fg"><label>Content</label><textarea name="test_content[]" style="min-height:80px"></textarea></div></div><div class="fr"><div class="fg"><label>Stars (1-5)</label><input type="number" name="test_stars[]" min="1" max="5" value="5"></div>${newImgFieldHtml('test_avatar[]','Avatar Photo')}</div></div>`));}
function addRec(){document.getElementById('rec-list').appendChild(mk(`<div class="ri" style="padding:1rem"><div class="ri-hd"><span class="ri-num">New Recruiter</span>${RB}</div><div class="fr"><div class="fg"><label>Company Name</label><input type="text" name="rec_name[]"></div>${newImgFieldHtml('rec_logo[]','Logo Image')}</div></div>`));}
function addQl(){document.getElementById('ql-list').appendChild(mk(`<div class="ri" style="padding:.75rem"><div class="ri-hd"><span class="ri-num">New Link</span>${RB}</div><div class="fr"><div class="fg"><label>Label</label><input type="text" name="ql_label[]"></div>${urlComboHtml('ql_url[]','URL')}</div></div>`));}

if (new URLSearchParams(window.location.search).get('saved')==='1') {
    const y = sessionStorage.getItem('adminScrollY');
    if (y) { window.scrollTo({top:parseInt(y),behavior:'instant'}); sessionStorage.removeItem('adminScrollY'); }
}
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        if (this.id==='videoUploadForm') return;
        tinymce.triggerSave();
        sessionStorage.setItem('adminScrollY', window.scrollY);
    });
});
</script>
</body>
</html>