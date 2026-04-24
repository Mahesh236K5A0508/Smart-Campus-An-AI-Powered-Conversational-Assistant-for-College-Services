<?php
// ============================================================
//  page_builder.php  —  Admin Page Builder
//  FIX: Removed BASE_URL (undefined on cPanel), custom session
//       path, and duplicate DB include.
//       header.php now handles session + auth + DB connection.
// ============================================================

include 'header.php';   // ← handles session, auth, DB ($conn)

// ============================================================
//  AUTO-SETUP: Ensure 'name' column exists in page_sections
// ============================================================
$checkColumn = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'name'");
if ($checkColumn->num_rows == 0) {
    $conn->query("ALTER TABLE page_sections ADD COLUMN name VARCHAR(255) DEFAULT '' AFTER section_order");
}

// ============================================================
//  AUTO-SETUP: Ensure all required section_types exist
// ============================================================
$requiredTypes = [
    'footer'             => 'Footer',
    'text_pdf'           => 'Text with PDF',
    'direct_link'        => 'Direct Link',
    'hierarchical'       => 'Hierarchical',
    'feedback_form'      => 'Feedback Form',
    'direct_navigation'  => 'Direct Navigation',
];
foreach ($requiredTypes as $key => $label) {
    $exists = $conn->query("SELECT id FROM section_types WHERE type_key = '$key'")->num_rows > 0;
    if (!$exists) {
        $nextId = $conn->query("SELECT COALESCE(MAX(id),0) + 1 AS nid FROM section_types")->fetch_assoc()['nid'];
        $conn->query("INSERT INTO section_types (id, name, type_key) VALUES ($nextId, '$label', '$key')");
    }
}

// ============================================================
//  ACTION: Delete page
// ============================================================
if (isset($_GET['delete_page'])) {
    $del_id = (int)$_GET['delete_page'];

    $pageCheck = $conn->query("SELECT id FROM pages WHERE id = $del_id");
    if (!$pageCheck || $pageCheck->num_rows == 0) {
        header("Location: page_builder.php?error=page_not_found");
        exit;
    }

    $colCheck     = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'deleted_at'");
    $hasDeletedAt = ($colCheck && $colCheck->num_rows > 0);

    $query = "SELECT COUNT(*) as count FROM page_sections WHERE page_id = $del_id";
    if ($hasDeletedAt) $query .= " AND deleted_at IS NULL";

    $sectionsQuery = $conn->query($query);
    $sectionCount  = $sectionsQuery ? (int)$sectionsQuery->fetch_assoc()['count'] : 0;

    if ($sectionCount > 0) {
        header("Location: page_builder.php?error=has_sections&page_id=$del_id");
    } else {
        $deleteResult = $conn->query("UPDATE pages SET deleted_at = NOW() WHERE id = $del_id");
        header("Location: page_builder.php?" . ($deleteResult ? "success=page_deleted" : "error=delete_failed"));
    }
    exit;
}

// ============================================================
//  ACTION: Create new page
// ============================================================
$createError = '';
if (isset($_POST['create_page'])) {
    $title = trim($_POST['page_title'] ?? '');
    if ($title !== '') {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        $stmt = $conn->prepare("INSERT INTO pages (title, slug, status, menu_id) VALUES (?, ?, 0, 0)");
        $stmt->bind_param("ss", $title, $slug);
        if ($stmt->execute()) {
            header("Location: page_builder.php?page_id=" . $stmt->insert_id);
            exit;
        } else {
            $createError = "Error creating page. The title may already exist.";
        }
    }
}

// ============================================================
//  ACTION: Add section to page
// ============================================================
if (isset($_POST['add_section'])) {
    $page_id = (int)$_POST['page_id'];
    $type_id = (int)$_POST['section_type_id'];
    $order   = (int)$_POST['section_order'];
    if ($page_id > 0 && $type_id > 0) {
        $stmt = $conn->prepare("INSERT INTO page_sections (page_id, section_type_id, section_order, is_visible) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("iii", $page_id, $type_id, $order);
        $stmt->execute();
        header("Location: edit_section.php?section_id=" . $stmt->insert_id);
        exit;
    }
}

// ============================================================
//  DATA: Selected page
// ============================================================
$selectedPageId = isset($_GET['page_id']) ? (int)$_GET['page_id'] : 0;

function getPagePath($conn, $page_id) {
    $res = $conn->query("SELECT menu_id FROM pages WHERE id = $page_id")->fetch_assoc();
    if (!$res) return '';
    $menu_id = (int)$res['menu_id'];
    $path = [];
    while ($menu_id) {
        $menu = $conn->query("SELECT title, parent_id FROM menus WHERE id = $menu_id")->fetch_assoc();
        if (!$menu) break;
        array_unshift($path, $menu['title']);
        $menu_id = (int)$menu['parent_id'];
    }
    return implode(' → ', $path);
}
?>

<!-- ============================================================
     PAGE BUILDER STYLES
     ============================================================ -->
<style>
    .pb-wrap { max-width:1100px; margin:0 auto; padding:28px 24px; }
    .pb-page-title { font-size:1.45rem; font-weight:700; color:#1a2e4a; margin-bottom:24px; display:flex; align-items:center; gap:10px; }
    .pb-page-title i { color:#e07b39; }
    .pb-card { background:#fff; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.07); margin-bottom:24px; overflow:hidden; }
    .pb-card-header { background:#f7f8fa; border-bottom:1px solid #e8ecef; padding:14px 20px; font-size:0.95rem; font-weight:600; color:#1a2e4a; display:flex; align-items:center; gap:8px; }
    .pb-card-header i { color:#e07b39; }
    .pb-card-body { padding:20px; }
    .pb-alert { padding:12px 16px; border-radius:6px; font-size:0.88rem; font-weight:500; margin-bottom:18px; display:flex; align-items:center; gap:8px; }
    .pb-alert-error   { background:#fef2f2; color:#b91c1c; border-left:4px solid #ef4444; }
    .pb-alert-success { background:#f0fdf4; color:#166534; border-left:4px solid #22c55e; }
    .pb-selector { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:16px; }
    .pb-list-label { font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#6b7280; margin-bottom:8px; }
    .pb-search-wrap { position:relative; margin-bottom:8px; }
    .pb-search-wrap i { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:0.8rem; pointer-events:none; }
    .pb-search-wrap input { width:100%; padding:8px 10px 8px 32px; border:1px solid #d1d5db; border-radius:6px; font-size:0.84rem; outline:none; }
    .pb-search-wrap input:focus { border-color:#e07b39; }
    .pb-page-list { height:210px; overflow-y:auto; border:1px solid #d1d5db; border-radius:6px; background:#fff; }
    .pb-page-item { display:flex; align-items:center; justify-content:space-between; padding:9px 14px; border-bottom:1px solid #f3f4f6; cursor:pointer; font-size:0.86rem; color:#374151; transition:background 0.15s; }
    .pb-page-item:last-child { border-bottom:none; }
    .pb-page-item:hover { background:#f9fafb; }
    .pb-page-item.active { background:#fff7ed; color:#e07b39; font-weight:600; border-left:3px solid #e07b39; }
    .pb-delete-btn { font-size:1.1rem; text-decoration:none; flex-shrink:0; padding:2px 6px; opacity:0.6; color:#ef4444; }
    .pb-delete-btn:hover { opacity:1; }
    .pb-no-data { text-align:center; color:#9ca3af; font-style:italic; font-size:0.84rem; padding:20px; }
    .pb-load-row { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:16px; padding-top:16px; border-top:1px solid #e8ecef; }
    .pb-create-row { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
    .pb-create-row label { font-size:0.86rem; font-weight:600; color:#374151; white-space:nowrap; }
    .pb-create-row input[type="text"] { padding:9px 14px; border:1px solid #d1d5db; border-radius:6px; font-size:0.86rem; outline:none; width:260px; }
    .pb-create-row input[type="text"]:focus { border-color:#e07b39; }
    .pb-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 18px; border:none; border-radius:6px; font-size:0.86rem; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; }
    .pb-btn-primary { background:#1a2e4a; color:#fff; }
    .pb-btn-primary:hover { background:#243d61; }
    .pb-btn-success { background:#16a34a; color:#fff; }
    .pb-btn-success:hover { background:#15803d; }
    .pb-btn-warning { background:#e07b39; color:#fff; }
    .pb-btn-warning:hover { background:#c96a2a; }
    .pb-page-info { display:flex; align-items:center; gap:14px; padding:14px 20px; background:#fff7ed; border:1px solid #fde8cb; border-radius:8px; margin-bottom:24px; }
    .pb-page-info .pi-icon { width:40px; height:40px; background:#e07b39; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1rem; flex-shrink:0; }
    .pb-page-info .pi-title { font-size:1rem; font-weight:700; color:#1a2e4a; }
    .pb-page-info .pi-path { font-size:0.8rem; color:#6b7280; margin-top:3px; }
    .pb-form-row { display:flex; gap:14px; align-items:flex-end; flex-wrap:wrap; }
    .pb-form-group { display:flex; flex-direction:column; gap:5px; }
    .pb-form-group label { font-size:0.82rem; font-weight:600; color:#374151; }
    .pb-form-group select, .pb-form-group input[type="number"] { padding:9px 12px; border:1px solid #d1d5db; border-radius:6px; font-size:0.86rem; outline:none; }
    .pb-table-wrap { overflow-x:auto; }
    .pb-table { width:100%; border-collapse:collapse; font-size:0.86rem; }
    .pb-table th { background:#1a2e4a; color:#fff; padding:11px 14px; text-align:left; font-weight:600; white-space:nowrap; }
    .pb-table td { padding:10px 14px; border-bottom:1px solid #f3f4f6; vertical-align:middle; color:#374151; }
    .pb-table tr:last-child td { border-bottom:none; }
    .pb-table tr:hover td { background:#fafafa; }
    .pb-inline-edit { display:flex; align-items:center; gap:6px; }
    .pb-inline-edit input[type="number"] { width:70px; padding:5px 8px; border:1px solid #d1d5db; border-radius:5px; font-size:0.84rem; outline:none; }
    .pb-inline-edit input[type="text"] { width:100%; min-width:200px; padding:5px 8px; border:1px solid #d1d5db; border-radius:5px; font-size:0.84rem; outline:none; }
    .pb-save-btn { background:none; border:2px solid #16a34a; color:#16a34a; cursor:pointer; font-size:1rem; font-weight:700; padding:4px 8px; border-radius:4px; transition:all 0.15s; flex-shrink:0; min-width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; }
.pb-save-btn:hover { background:#f0fdf4; border-color:#15803d; color:#15803d; }
    .pb-type-badge { display:inline-block; background:#eff6ff; color:#1d4ed8; font-size:0.75rem; font-weight:600; padding:3px 9px; border-radius:20px; border:1px solid #bfdbfe; }
    .pb-action-links { display:flex; gap:12px; align-items:center; }
    .pb-action-edit   { color:#2563eb; text-decoration:none; font-size:0.83rem; font-weight:500; }
    .pb-action-delete { color:#dc2626; text-decoration:none; font-size:0.83rem; font-weight:500; }
    .pb-action-edit:hover, .pb-action-delete:hover { text-decoration:underline; }
    .pb-no-sections { text-align:center; color:#9ca3af; font-style:italic; padding:28px; }
    .pb-toast { position:fixed; bottom:28px; right:28px; z-index:9999; padding:12px 20px; border-radius:8px; font-size:0.87rem; font-weight:600; display:flex; align-items:center; gap:8px; box-shadow:0 4px 16px rgba(0,0,0,0.15); animation:pb-slide-in 0.3s ease; }
    .pb-toast-success { background:#166534; color:#fff; }
    .pb-toast-error   { background:#b91c1c; color:#fff; }
    @keyframes pb-slide-in { from { transform:translateY(20px); opacity:0; } to { transform:translateY(0); opacity:1; } }
    @media (max-width:700px) { .pb-selector { grid-template-columns:1fr; } .pb-create-row input[type="text"] { width:100%; } .pb-form-row { flex-direction:column; } }
</style>

<div class="pb-wrap">

    <div class="pb-page-title">
        <i class="fas fa-hammer"></i> Page Builder
    </div>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'has_sections'): ?>
    <div class="pb-alert pb-alert-error">
        <i class="fas fa-exclamation-circle"></i>
        Cannot delete — page still has sections. Delete all sections first.
        <?php if (isset($_GET['page_id'])): ?>
        <a href="page_builder.php?page_id=<?= $_GET['page_id'] ?>" class="pb-btn pb-btn-primary" style="margin-left:10px;padding:5px 10px;font-size:0.8rem;">View Page</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'page_not_found'): ?>
    <div class="pb-alert pb-alert-error"><i class="fas fa-exclamation-circle"></i> Page not found.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'delete_failed'): ?>
    <div class="pb-alert pb-alert-error"><i class="fas fa-exclamation-circle"></i> Failed to delete. Please try again.</div>
    <?php endif; ?>
    <?php if (isset($_GET['success']) && $_GET['success'] === 'page_deleted'): ?>
    <div class="pb-alert pb-alert-success"><i class="fas fa-check-circle"></i> Page deleted successfully.</div>
    <?php endif; ?>
    <?php if ($createError): ?>
    <div class="pb-alert pb-alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($createError) ?></div>
    <?php endif; ?>

    <!-- SELECT PAGE CARD -->
    <div class="pb-card">
        <div class="pb-card-header"><i class="fas fa-file-alt"></i> Select Page</div>
        <div class="pb-card-body">
            <form method="get">
                <input type="hidden" name="page_id" id="selectedPageId" value="<?= $selectedPageId ?>">
                <div class="pb-selector">
                    <!-- Menu Pages -->
                    <div>
                        <div class="pb-list-label">📌 Menu Pages</div>
                        <div class="pb-search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" id="menuSearch" placeholder="Search menu pages...">
                        </div>
                        <div class="pb-page-list" id="menuPageList">
                            <?php
                            $menuPages = $conn->query("
                                SELECT DISTINCT p.id, p.title FROM pages p
                                WHERE p.deleted_at IS NULL
                                AND (p.menu_id > 0 OR EXISTS (
                                    SELECT 1 FROM menus m WHERE m.deleted_at IS NULL
                                    AND (m.link = p.slug OR m.link = p.title)
                                ))
                                ORDER BY p.title
                            ");
                            if ($menuPages && $menuPages->num_rows > 0):
                                while ($p = $menuPages->fetch_assoc()):
                                    $isActive = ($selectedPageId == $p['id']) ? 'active' : '';
                            ?>
                            <div class="pb-page-item menu-page <?= $isActive ?>"
                                 onclick="selectPage(<?= $p['id'] ?>)"
                                 data-title="<?= htmlspecialchars(strtolower($p['title'])) ?>">
                                <span><?= htmlspecialchars($p['title']) ?></span>
                                <a href="?delete_page=<?= $p['id'] ?>"
                                   onclick="event.stopPropagation(); return confirm('Delete this page?');"
                                   class="pb-delete-btn">&#128465;</a>
                            </div>
                            <?php endwhile; else: ?>
                            <div class="pb-no-data">No menu pages found</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- Builder Pages -->
                    <div>
                        <div class="pb-list-label">🔧 Builder Pages</div>
                        <div class="pb-search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" id="builderSearch" placeholder="Search builder pages...">
                        </div>
                        <div class="pb-page-list" id="builderPageList">
                            <?php
                            $builderPages = $conn->query("
                                SELECT DISTINCT p.id, p.title FROM pages p
                                WHERE p.deleted_at IS NULL AND p.menu_id = 0
                                AND NOT EXISTS (
                                    SELECT 1 FROM menus m WHERE m.deleted_at IS NULL
                                    AND (m.link = p.slug OR m.link = p.title)
                                )
                                ORDER BY p.title
                            ");
                            if ($builderPages && $builderPages->num_rows > 0):
                                while ($p = $builderPages->fetch_assoc()):
                                    $isActive = ($selectedPageId == $p['id']) ? 'active' : '';
                            ?>
                            <div class="pb-page-item builder-page <?= $isActive ?>"
                                 onclick="selectPage(<?= $p['id'] ?>)"
                                 data-title="<?= htmlspecialchars(strtolower($p['title'])) ?>">
                                <span><?= htmlspecialchars($p['title']) ?></span>
                                <a href="?delete_page=<?= $p['id'] ?>"
                                   onclick="event.stopPropagation(); return confirm('Delete this page?');"
                                   class="pb-delete-btn">&#128465;</a>
                            </div>
                            <?php endwhile; else: ?>
                            <div class="pb-no-data">No builder pages found</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="pb-load-row">
                    <button type="submit" class="pb-btn pb-btn-primary">
                        <i class="fas fa-folder-open"></i> Load Page
                    </button>
                </div>
            </form>

            <hr style="border:none;border-top:1px solid #e8ecef;margin:20px 0;">
            <form method="post" class="pb-create-row">
                <label>New Page:</label>
                <input type="text" name="page_title" placeholder="Enter page title..." required>
                <button type="submit" name="create_page" class="pb-btn pb-btn-success">
                    <i class="fas fa-plus"></i> Create Page
                </button>
            </form>
        </div>
    </div>

    <?php if ($selectedPageId):
        $pageInfo = $conn->query("SELECT title FROM pages WHERE id = $selectedPageId")->fetch_assoc();
        $pagePath = getPagePath($conn, $selectedPageId);
    ?>

    <!-- SELECTED PAGE BANNER -->
    <div class="pb-page-info">
        <div class="pi-icon"><i class="fas fa-file"></i></div>
        <div>
            <div class="pi-title"><?= htmlspecialchars($pageInfo['title'] ?? '') ?></div>
            <?php if ($pagePath): ?>
            <div class="pi-path"><i class="fas fa-sitemap"></i> <?= htmlspecialchars($pagePath) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ADD SECTION -->
    <div class="pb-card">
        <div class="pb-card-header"><i class="fas fa-plus-circle"></i> Add Section</div>
        <div class="pb-card-body">
            <form method="post">
                <input type="hidden" name="page_id" value="<?= $selectedPageId ?>">
                <div class="pb-form-row">
                    <div class="pb-form-group" style="flex:2;">
                        <label>Section Type</label>
                        <select name="section_type_id" required>
                            <?php
                            $types = $conn->query("SELECT id, name, type_key FROM section_types ORDER BY id");
                            while ($t = $types->fetch_assoc()):
                            ?>
                            <option value="<?= $t['id'] ?>">
                                <?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['type_key']) ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="pb-form-group" style="flex:0 0 110px;">
                        <label>Order</label>
                        <input type="number" name="section_order" value="1" min="1">
                    </div>
                    <div style="padding-top:22px;">
                        <button name="add_section" class="pb-btn pb-btn-warning">
                            <i class="fas fa-plus"></i> Add Section
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- EXISTING SECTIONS -->
    <div class="pb-card">
        <div class="pb-card-header"><i class="fas fa-list"></i> Existing Sections</div>
        <div class="pb-table-wrap">
            <table class="pb-table">
                <thead>
                    <tr>
                        <th style="width:90px;">Order</th>
                        <th>Section Name</th>
                        <th style="width:160px;">Type</th>
                        <th style="width:160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sections = $conn->query("
                    SELECT ps.id, ps.section_order, ps.name, st.name AS type_name
                    FROM page_sections ps
                    JOIN section_types st ON st.id = ps.section_type_id
                    WHERE ps.page_id = $selectedPageId AND ps.deleted_at IS NULL
                    ORDER BY ps.section_order
                ");
                if (!$sections || $sections->num_rows === 0): ?>
                <tr><td colspan="4" class="pb-no-sections">
                    <i class="fas fa-inbox" style="font-size:1.4rem;color:#d1d5db;display:block;margin-bottom:6px;"></i>
                    No sections added yet
                </td></tr>
                <?php else: while ($s = $sections->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="pb-inline-edit">
                            <input type="number" value="<?= $s['section_order'] ?>" id="order_<?= $s['id'] ?>">
<button class="pb-save-btn" onclick="updateOrder(<?= $s['id'] ?>)" title="Save">✓</button>                        </div>
                    </td>
                    <td>
                        <div class="pb-inline-edit">
                            <input type="text" value="<?= htmlspecialchars($s['name']) ?>" placeholder="Enter name..." id="name_<?= $s['id'] ?>">
<button class="pb-save-btn" onclick="updateName(<?= $s['id'] ?>)" title="Save">✓</button>                        </div>
                    </td>
                    <td><span class="pb-type-badge"><?= htmlspecialchars($s['type_name']) ?></span></td>
                    <td>
                        <div class="pb-action-links">
                            <a href="edit_section.php?section_id=<?= $s['id'] ?>" class="pb-action-edit"><i class="fas fa-pen"></i> Edit</a>
                            <a href="delete_section.php?id=<?= $s['id'] ?>&page_id=<?= $selectedPageId ?>"
                               onclick="sessionStorage.setItem('scrollY',window.scrollY); return confirm('Delete this section?')"
                               class="pb-action-delete"><i class="fas fa-trash-alt"></i> Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>

</div>

<script>
(function(){
    'use strict';

    function selectPage(id) {
        var h = document.getElementById('selectedPageId');
        if (h) h.value = id;
        document.querySelectorAll('.menu-page,.builder-page').forEach(function(item){
            item.classList.toggle('active', item.getAttribute('onclick').indexOf('('+id+')') !== -1);
        });
    }
    window.selectPage = selectPage;

    document.addEventListener('DOMContentLoaded', function(){
        var ms = document.getElementById('menuSearch');
        if (ms) ms.addEventListener('input', function(){
            var q = this.value.toLowerCase();
            document.querySelectorAll('.menu-page').forEach(function(i){
                i.style.display = (i.getAttribute('data-title')||'').indexOf(q) !== -1 ? 'flex' : 'none';
            });
        });

        var bs = document.getElementById('builderSearch');
        if (bs) bs.addEventListener('input', function(){
            var q = this.value.toLowerCase();
            document.querySelectorAll('.builder-page').forEach(function(i){
                i.style.display = (i.getAttribute('data-title')||'').indexOf(q) !== -1 ? 'flex' : 'none';
            });
        });

        var sy = sessionStorage.getItem('scrollY');
        if (sy) { window.scrollTo(0, parseInt(sy,10)); sessionStorage.removeItem('scrollY'); }
    });

    function showToast(msg, type) {
        var old = document.querySelector('.pb-toast');
        if (old) old.remove();
        var t = document.createElement('div');
        t.className = 'pb-toast pb-toast-' + (type||'success');
        t.innerHTML = '<i class="fas fa-'+(type==='error'?'exclamation-circle':'check-circle')+'"></i> ' + msg;
        document.body.appendChild(t);
        setTimeout(function(){ t.remove(); }, 3000);
    }

    function updateOrder(id) {
        var inp = document.getElementById('order_'+id);
        if (!inp) return;
        fetch('update_order.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'id='+id+'&order='+encodeURIComponent(inp.value) })
        .then(function(r){ return r.text(); }).then(function(r){ showToast(r,'success'); })
        .catch(function(){ showToast('Error updating order','error'); });
    }
    window.updateOrder = updateOrder;

    function updateName(id) {
        var inp = document.getElementById('name_'+id);
        if (!inp) return;
        if (!inp.value.trim()) { showToast('Name cannot be empty','error'); return; }
        fetch('update_name.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'id='+id+'&name='+encodeURIComponent(inp.value) })
        .then(function(r){ return r.text(); }).then(function(r){ showToast(r,'success'); })
        .catch(function(){ showToast('Error updating name','error'); });
    }
    window.updateName = updateName;

}());
</script>

<?php include 'footer.php'; ?>