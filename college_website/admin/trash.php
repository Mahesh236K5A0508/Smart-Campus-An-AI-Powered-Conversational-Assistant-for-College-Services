<!-- trash.php -->

<?php
include '../includes/db.php';

// ===================================================================
// SECTION CONTENT RESTORE / PERMANENT DELETE HANDLERS
// ===================================================================
$contentTypes = [
    'card'     => 'section_cards',
    'image'    => 'section_images',
    'menuitem' => 'menu_items',
    'pdf'      => 'section_pdfs',
    'stat'     => 'section_stats',
    'textpdf'  => 'section_text_pdf',
];

foreach ($contentTypes as $key => $table) {
    if (isset($_GET["restore_$key"])) {
        $id = (int)$_GET["restore_$key"];
        $conn->query("UPDATE `$table` SET deleted_at = NULL WHERE id = $id");
        header("Location: trash.php?tab=content");
        exit;
    }
    if (isset($_GET["perm_delete_$key"])) {
        $id = (int)$_GET["perm_delete_$key"];
        $conn->query("DELETE FROM `$table` WHERE id = $id AND deleted_at IS NOT NULL");
        header("Location: trash.php?tab=content");
        exit;
    }
}

// ===================================================================
// BULK ACTIONS — PAGES
// ===================================================================
if (isset($_POST['bulk_action_pages']) && !empty($_POST['selected_pages'])) {
    $action = $_POST['bulk_action_pages'];
    $ids = array_map('intval', $_POST['selected_pages']);
    $idList = implode(',', $ids);
    if ($action === 'restore') {
        $conn->query("UPDATE pages SET deleted_at = NULL WHERE id IN ($idList)");
    } elseif ($action === 'delete_forever') {
        $conn->query("DELETE FROM pages WHERE id IN ($idList) AND deleted_at IS NOT NULL");
    }
    header("Location: trash.php?tab=pages");
    exit;
}

// ===================================================================
// BULK ACTIONS — MENUS
// ===================================================================
if (isset($_POST['bulk_action_menus']) && !empty($_POST['selected_menus'])) {
    $action = $_POST['bulk_action_menus'];
    $ids = array_map('intval', $_POST['selected_menus']);
    $idList = implode(',', $ids);
    if ($action === 'restore') {
        $conn->query("UPDATE menus SET deleted_at = NULL WHERE id IN ($idList)");
    } elseif ($action === 'delete_forever') {
        $conn->query("DELETE FROM menus WHERE id IN ($idList) AND deleted_at IS NOT NULL");
    }
    header("Location: trash.php?tab=menus");
    exit;
}

// ===================================================================
// BULK ACTIONS — SECTIONS
// ===================================================================
if (isset($_POST['bulk_action_sections']) && !empty($_POST['selected_sections'])) {
    $action = $_POST['bulk_action_sections'];
    $ids = array_map('intval', $_POST['selected_sections']);
    $idList = implode(',', $ids);
    if ($action === 'restore') {
        $conn->query("UPDATE page_sections SET deleted_at = NULL WHERE id IN ($idList)");
    } elseif ($action === 'delete_forever') {
        $conn->query("DELETE FROM page_sections WHERE id IN ($idList) AND deleted_at IS NOT NULL");
    }
    header("Location: trash.php?tab=sections");
    exit;
}

// ===================================================================
// BULK ACTIONS — CONTENT
// ===================================================================
if (isset($_POST['bulk_action_content']) && !empty($_POST['selected_content'])) {
    $action = $_POST['bulk_action_content'];
    $grouped = [];
    foreach ($_POST['selected_content'] as $item) {
        [$type, $id] = explode(':', $item, 2);
        $id = (int)$id;
        if ($id > 0 && isset($contentTypes[$type])) {
            $grouped[$type][] = $id;
        }
    }
    foreach ($grouped as $type => $ids) {
        $table  = $contentTypes[$type];
        $idList = implode(',', $ids);
        if ($action === 'restore') {
            $conn->query("UPDATE `$table` SET deleted_at = NULL WHERE id IN ($idList)");
        } elseif ($action === 'delete_forever') {
            $conn->query("DELETE FROM `$table` WHERE id IN ($idList) AND deleted_at IS NOT NULL");
        }
    }
    header("Location: trash.php?tab=content");
    exit;
}

// ===================================================================
// EXISTING SINGLE-ITEM HANDLERS (pages / menus / sections)
// ===================================================================
if (isset($_GET['perm_delete_page'])) {
    $id = (int)$_GET['perm_delete_page'];
    $conn->query("DELETE FROM pages WHERE id = $id AND deleted_at IS NOT NULL");
    header("Location: trash.php?tab=pages");
    exit;
}
if (isset($_GET['restore_page'])) {
    $id = (int)$_GET['restore_page'];
    $conn->query("UPDATE pages SET deleted_at = NULL WHERE id = $id");
    header("Location: trash.php?tab=pages");
    exit;
}
if (isset($_GET['perm_delete_menu'])) {
    $id = (int)$_GET['perm_delete_menu'];
    $conn->query("DELETE FROM menus WHERE id = $id AND deleted_at IS NOT NULL");
    header("Location: trash.php?tab=menus");
    exit;
}
if (isset($_GET['restore_menu'])) {
    $id = (int)$_GET['restore_menu'];
    $conn->query("UPDATE menus SET deleted_at = NULL WHERE id = $id");
    header("Location: trash.php?tab=menus");
    exit;
}
if (isset($_GET['perm_delete_section'])) {
    $id = (int)$_GET['perm_delete_section'];
    $conn->query("DELETE FROM page_sections WHERE id = $id AND deleted_at IS NOT NULL");
    header("Location: trash.php?tab=sections");
    exit;
}
if (isset($_GET['restore_section'])) {
    $id = (int)$_GET['restore_section'];
    $conn->query("UPDATE page_sections SET deleted_at = NULL WHERE id = $id");
    header("Location: trash.php?tab=sections");
    exit;
}

// ===================================================================
// ADD deleted_at COLUMNS AUTOMATICALLY (safe, runs only if missing)
// ===================================================================
$alterChecks = [
    'section_cards'    => 'deleted_at',
    'section_images'   => 'deleted_at',
    'menu_items'       => 'deleted_at',
    'section_pdfs'     => 'deleted_at',
    'section_stats'    => 'deleted_at',
    'section_text_pdf' => 'deleted_at',
];
foreach ($alterChecks as $tbl => $col) {
    $check = $conn->query("SHOW COLUMNS FROM `$tbl` LIKE '$col'");
    if ($check && $check->num_rows == 0) {
        $conn->query("ALTER TABLE `$tbl` ADD COLUMN deleted_at DATETIME DEFAULT NULL");
    }
}

include 'header.php';

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'pages';

// ===================================================================
// FETCH TRASHED ITEMS
// ===================================================================
$trashedPages    = $conn->query("SELECT * FROM pages WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
$trashedMenus    = $conn->query("SELECT * FROM menus WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
$trashedSections = $conn->query("
    SELECT ps.*, st.name as type_name, p.title as page_title
    FROM page_sections ps
    JOIN section_types st ON st.id = ps.section_type_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE ps.deleted_at IS NOT NULL
    ORDER BY ps.deleted_at DESC
");

// Use LEFT JOIN on pages so items still show even if parent section/page is also trashed
$trashedCards = $conn->query("
    SELECT sc.*, ps.title as section_title, p.title as page_title, ps.id as section_id
    FROM section_cards sc
    LEFT JOIN page_sections ps ON ps.id = sc.page_section_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE sc.deleted_at IS NOT NULL
    ORDER BY sc.deleted_at DESC
");
$trashedImages = $conn->query("
    SELECT si.*, ps.title as section_title, p.title as page_title, ps.id as section_id
    FROM section_images si
    LEFT JOIN page_sections ps ON ps.id = si.page_section_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE si.deleted_at IS NOT NULL
    ORDER BY si.deleted_at DESC
");
$trashedMenuItems = $conn->query("
    SELECT mi.*, ps.title as section_title, p.title as page_title, ps.id as section_id
    FROM menu_items mi
    LEFT JOIN page_sections ps ON ps.id = mi.page_section_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE mi.deleted_at IS NOT NULL
    ORDER BY mi.deleted_at DESC
");
$trashedPdfs = $conn->query("
    SELECT sp.*, ps.title as section_title, p.title as page_title, ps.id as section_id
    FROM section_pdfs sp
    LEFT JOIN page_sections ps ON ps.id = sp.page_section_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE sp.deleted_at IS NOT NULL
    ORDER BY sp.deleted_at DESC
");
$trashedStats = $conn->query("
    SELECT ss.*, ps.title as section_title, p.title as page_title, ps.id as section_id
    FROM section_stats ss
    LEFT JOIN page_sections ps ON ps.id = ss.page_section_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE ss.deleted_at IS NOT NULL
    ORDER BY ss.deleted_at DESC
");
$trashedTextPdfs = $conn->query("
    SELECT stp.*, ps.title as section_title, p.title as page_title, ps.id as section_id
    FROM section_text_pdf stp
    LEFT JOIN page_sections ps ON ps.id = stp.page_section_id
    LEFT JOIN pages p ON p.id = ps.page_id
    WHERE stp.deleted_at IS NOT NULL
    ORDER BY stp.deleted_at DESC
");

$contentTotal = ($trashedCards      ? $trashedCards->num_rows      : 0)
              + ($trashedImages      ? $trashedImages->num_rows      : 0)
              + ($trashedMenuItems   ? $trashedMenuItems->num_rows   : 0)
              + ($trashedPdfs        ? $trashedPdfs->num_rows        : 0)
              + ($trashedStats       ? $trashedStats->num_rows       : 0)
              + ($trashedTextPdfs    ? $trashedTextPdfs->num_rows    : 0);

// ===================================================================
// SHARED STYLES
// ===================================================================
?>
<style>
.trash-table { border-collapse: collapse; width: 100%; font-size: 13.5px; }
.trash-table th { background: #f2f2f2; padding: 9px 10px; text-align: left; border: 1px solid #dee2e6; }
.trash-table td { padding: 8px 10px; border: 1px solid #dee2e6; vertical-align: middle; }
.trash-table tbody tr:hover { background: #f8f9fa; }
.trash-table input[type=checkbox] { width: 16px; height: 16px; cursor: pointer; }

.bulk-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    background: #f8f9fa;
    border: 1.5px solid #dee2e6;
    border-radius: 6px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.bulk-bar label { font-size: 13px; color: #555; font-weight: 500; }
.bulk-bar select {
    padding: 5px 10px;
    border: 1.5px solid #ced4da;
    border-radius: 4px;
    font-size: 13px;
    cursor: pointer;
}
.bulk-btn {
    padding: 6px 16px;
    border: none;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: opacity .15s;
}
.bulk-btn:hover { opacity: .85; }
.bulk-btn-apply  { background: #007bff; color: white; }
.bulk-btn-all    { background: #6c757d; color: white; font-size: 12px; padding: 5px 10px; }
.bulk-count      { font-size: 12px; color: #888; margin-left: auto; }

.action-restore { color: #28a745; font-weight: 500; text-decoration: none; margin-right: 8px; }
.action-restore:hover { text-decoration: underline; }
.action-delete  { color: #dc3545; font-weight: 500; text-decoration: none; }
.action-delete:hover  { text-decoration: underline; }
</style>

<h2>🗑️ Trash</h2>
<p style="color:#666;">Items here were soft-deleted. Restore them or permanently delete them.</p>

<!-- TABS -->
<div style="display:flex; gap:5px; margin-bottom:20px; border-bottom:2px solid #dee2e6; flex-wrap:wrap;">
    <?php
    $tabs = [
        'pages'    => ['label' => 'Pages',           'count' => $trashedPages->num_rows],
        'menus'    => ['label' => 'Menus',            'count' => $trashedMenus->num_rows],
        'sections' => ['label' => 'Sections',         'count' => $trashedSections->num_rows],
        'content'  => ['label' => 'Section Content',  'count' => $contentTotal],
    ];
    foreach ($tabs as $tab => $info):
        $active = $activeTab === $tab;
    ?>
        <a href="?tab=<?= $tab ?>" style="
            padding:10px 20px; text-decoration:none; font-weight:bold;
            background:<?= $active ? '#007bff' : '#f8f9fa' ?>;
            color:<?= $active ? 'white' : '#333' ?>;
            border-radius:4px 4px 0 0;">
            <?= $info['label'] ?>
            <?php if ($info['count'] > 0 && $tab === 'content'): ?>
                <span style="background:#dc3545;color:white;border-radius:50%;padding:1px 6px;font-size:0.75rem;margin-left:4px;"><?= $info['count'] ?></span>
            <?php else: ?>
                (<?= $info['count'] ?>)
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<?php
// ===================================================================
// HELPER: render the bulk toolbar
// ===================================================================
function bulkBar($formName, $actionField, $checkboxGroup, $total) {
?>
<div class="bulk-bar">
    <label>
        <input type="checkbox" id="chk_all_<?= $formName ?>"
               onclick="toggleAll('<?= $checkboxGroup ?>', this.checked)">
        &nbsp;Select All
    </label>
    <select name="<?= $actionField ?>">
        <option value="">— Bulk Action —</option>
        <option value="restore">♻️ Restore Selected</option>
        <option value="delete_forever">🗑️ Delete Selected Forever</option>
    </select>
    <button type="submit" class="bulk-btn bulk-btn-apply"
            onclick="return confirmBulk(this.form.<?= $actionField ?>)">
        Apply
    </button>
    <span class="bulk-count"><span id="cnt_<?= $formName ?>">0</span> / <?= $total ?> selected</span>
</div>
<?php
}
?>

<!-- ================================================================
     PAGES TAB
     ================================================================ -->
<?php if ($activeTab === 'pages'): ?>
<form method="post">
<?php bulkBar('pages', 'bulk_action_pages', 'selected_pages', $trashedPages->num_rows); ?>
<table class="trash-table">
    <thead>
        <tr>
            <th style="width:36px;"></th>
            <th>ID</th><th>Title</th><th>Slug</th><th>Deleted At</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($trashedPages->num_rows === 0): ?>
        <tr><td colspan="6" style="text-align:center;color:#999;padding:20px;">No trashed pages.</td></tr>
    <?php endif; ?>
    <?php while ($p = $trashedPages->fetch_assoc()): ?>
    <tr>
        <td><input type="checkbox" name="selected_pages[]" value="<?= $p['id'] ?>"
                   class="cb_pages" onchange="updateCount('pages')"></td>
        <td><?= $p['id'] ?></td>
        <td><?= htmlspecialchars($p['title']) ?></td>
        <td><?= htmlspecialchars($p['slug']) ?></td>
        <td><?= $p['deleted_at'] ?></td>
        <td style="white-space:nowrap;">
            <a href="?restore_page=<?= $p['id'] ?>" class="action-restore"
               onclick="return confirm('Restore this page?')">♻️ Restore</a>
            <a href="?perm_delete_page=<?= $p['id'] ?>" class="action-delete"
               onclick="return confirm('PERMANENTLY delete this page?')">🗑️ Delete Forever</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</form>

<!-- ================================================================
     MENUS TAB
     ================================================================ -->
<?php elseif ($activeTab === 'menus'): ?>
<form method="post">
<?php bulkBar('menus', 'bulk_action_menus', 'selected_menus', $trashedMenus->num_rows); ?>
<table class="trash-table">
    <thead>
        <tr>
            <th style="width:36px;"></th>
            <th>ID</th><th>Title</th><th>Link</th><th>Deleted At</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($trashedMenus->num_rows === 0): ?>
        <tr><td colspan="6" style="text-align:center;color:#999;padding:20px;">No trashed menus.</td></tr>
    <?php endif; ?>
    <?php while ($m = $trashedMenus->fetch_assoc()): ?>
    <tr>
        <td><input type="checkbox" name="selected_menus[]" value="<?= $m['id'] ?>"
                   class="cb_menus" onchange="updateCount('menus')"></td>
        <td><?= $m['id'] ?></td>
        <td><?= htmlspecialchars($m['title']) ?></td>
        <td><?= htmlspecialchars($m['link']) ?></td>
        <td><?= $m['deleted_at'] ?></td>
        <td style="white-space:nowrap;">
            <a href="?restore_menu=<?= $m['id'] ?>" class="action-restore"
               onclick="return confirm('Restore this menu?')">♻️ Restore</a>
            <a href="?perm_delete_menu=<?= $m['id'] ?>" class="action-delete"
               onclick="return confirm('PERMANENTLY delete this menu?')">🗑️ Delete Forever</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</form>

<!-- ================================================================
     SECTIONS TAB
     ================================================================ -->
<?php elseif ($activeTab === 'sections'): ?>
<form method="post">
<?php bulkBar('sections', 'bulk_action_sections', 'selected_sections', $trashedSections->num_rows); ?>
<table class="trash-table">
    <thead>
        <tr>
            <th style="width:36px;"></th>
            <th>ID</th><th>Page</th><th>Section Name</th><th>Type</th><th>Deleted At</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($trashedSections->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center;color:#999;padding:20px;">No trashed sections.</td></tr>
    <?php endif; ?>
    <?php while ($s = $trashedSections->fetch_assoc()): ?>
    <tr>
        <td><input type="checkbox" name="selected_sections[]" value="<?= $s['id'] ?>"
                   class="cb_sections" onchange="updateCount('sections')"></td>
        <td><?= $s['id'] ?></td>
        <td><?= htmlspecialchars($s['page_title'] ?? 'Unknown') ?></td>
        <td><?= htmlspecialchars($s['name'] ?? '—') ?></td>
        <td><?= htmlspecialchars($s['type_name']) ?></td>
        <td><?= $s['deleted_at'] ?></td>
        <td style="white-space:nowrap;">
            <a href="?restore_section=<?= $s['id'] ?>" class="action-restore"
               onclick="return confirm('Restore this section?')">♻️ Restore</a>
            <a href="?perm_delete_section=<?= $s['id'] ?>" class="action-delete"
               onclick="return confirm('PERMANENTLY delete this section?')">🗑️ Delete Forever</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</form>

<!-- ================================================================
     SECTION CONTENT TAB
     ================================================================ -->
<?php elseif ($activeTab === 'content'): ?>

<?php if ($contentTotal === 0): ?>
    <div style="text-align:center;color:#999;padding:40px;font-size:1.1rem;">
        ✅ No trashed section content found.
    </div>
<?php else: ?>

<!-- Sub-type filter pills -->
<div style="margin-bottom:20px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
    <strong style="color:#555;">Jump to:</strong>
    <?php
    $subSections = [
        'cards'     => ['label' => '🃏 Cards',          'count' => ($trashedCards     ? $trashedCards->num_rows     : 0)],
        'images'    => ['label' => '🖼️ Images',          'count' => ($trashedImages    ? $trashedImages->num_rows    : 0)],
        'menuitems' => ['label' => '📋 Menu Items',      'count' => ($trashedMenuItems ? $trashedMenuItems->num_rows : 0)],
        'pdfs'      => ['label' => '📄 PDFs',            'count' => ($trashedPdfs      ? $trashedPdfs->num_rows      : 0)],
        'stats'     => ['label' => '📊 Statistics',      'count' => ($trashedStats     ? $trashedStats->num_rows     : 0)],
        'textpdfs'  => ['label' => '📑 Text with PDF',   'count' => ($trashedTextPdfs  ? $trashedTextPdfs->num_rows  : 0)],
    ];
    foreach ($subSections as $anchor => $info):
        if ($info['count'] === 0) continue;
    ?>
        <a href="#trash-<?= $anchor ?>"
           style="background:#e9ecef;padding:6px 14px;border-radius:20px;text-decoration:none;
                  color:#333;font-size:0.9rem;border:1px solid #dee2e6;">
            <?= $info['label'] ?>
            <span style="background:#007bff;color:white;border-radius:50%;
                         padding:1px 6px;font-size:0.75rem;margin-left:4px;">
                <?= $info['count'] ?>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<!-- Single form wraps ALL content sub-tables -->
<form method="post" id="contentBulkForm">

<!-- Shared bulk bar -->
<div class="bulk-bar" style="border-color:#007bff;">
    <label>
        <input type="checkbox" id="chk_all_content"
               onclick="toggleAll('selected_content', this.checked)">
        &nbsp;Select All Visible
    </label>
    <select name="bulk_action_content">
        <option value="">— Bulk Action —</option>
        <option value="restore">♻️ Restore Selected</option>
        <option value="delete_forever">🗑️ Delete Selected Forever</option>
    </select>
    <button type="submit" class="bulk-btn bulk-btn-apply"
            onclick="return confirmBulk(this.form.bulk_action_content)">
        Apply
    </button>
    <span class="bulk-count">
        <span id="cnt_content">0</span> / <?= $contentTotal ?> selected
    </span>
</div>

<!-- ---- CARDS ---- -->
<?php if ($trashedCards && $trashedCards->num_rows > 0): ?>
<div id="trash-cards" style="margin-bottom:35px;">
    <h3 style="border-left:4px solid #007bff;padding-left:10px;margin-bottom:10px;">
        🃏 Cards
        <span style="font-size:13px;font-weight:400;color:#888;margin-left:6px;">
            <a href="#" onclick="toggleSection('card');return false;"
               style="color:#007bff;text-decoration:none;font-size:12px;">select all cards</a>
        </span>
    </h3>
    <table class="trash-table">
        <thead>
            <tr>
                <th style="width:36px;"></th>
                <th>ID</th><th>Page</th><th>Section</th>
                <th>Title</th><th>Description</th><th>Deleted At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $trashedCards->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="selected_content[]"
                       value="card:<?= $row['id'] ?>"
                       class="cb_content cb_content_card"
                       onchange="updateCount('content')"></td>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['page_title'] ?? '—') ?></td>
            <td>
                <a href="edit_section.php?section_id=<?= $row['section_id'] ?>"
                   style="color:#007bff;text-decoration:none;">
                    <?= htmlspecialchars($row['section_title'] ?? '—') ?>
                </a>
            </td>
            <td><?= htmlspecialchars($row['title'] ?? '—') ?></td>
            <td style="max-width:180px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">
                <?= htmlspecialchars(strip_tags(mb_strimwidth($row['description'] ?? '', 0, 80, '…'))) ?>
            </td>
            <td><?= $row['deleted_at'] ?></td>
            <td style="white-space:nowrap;">
                <a href="?tab=content&restore_card=<?= $row['id'] ?>" class="action-restore"
                   onclick="return confirm('Restore this card?')">♻️ Restore</a>
                <a href="?tab=content&perm_delete_card=<?= $row['id'] ?>" class="action-delete"
                   onclick="return confirm('Permanently delete this card?')">🗑️ Delete Forever</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ---- IMAGES ---- -->
<?php if ($trashedImages && $trashedImages->num_rows > 0): ?>
<div id="trash-images" style="margin-bottom:35px;">
    <h3 style="border-left:4px solid #28a745;padding-left:10px;margin-bottom:10px;">
        🖼️ Images
        <span style="font-size:13px;font-weight:400;color:#888;margin-left:6px;">
            <a href="#" onclick="toggleSection('image');return false;"
               style="color:#28a745;text-decoration:none;font-size:12px;">select all images</a>
        </span>
    </h3>
    <table class="trash-table">
        <thead>
            <tr>
                <th style="width:36px;"></th>
                <th>ID</th><th>Page</th><th>Section</th>
                <th>Thumbnail</th><th>Title</th><th>Department</th><th>Deleted At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $trashedImages->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="selected_content[]"
                       value="image:<?= $row['id'] ?>"
                       class="cb_content cb_content_image"
                       onchange="updateCount('content')"></td>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['page_title'] ?? '—') ?></td>
            <td>
                <a href="edit_section.php?section_id=<?= $row['section_id'] ?>"
                   style="color:#007bff;text-decoration:none;">
                    <?= htmlspecialchars($row['section_title'] ?? '—') ?>
                </a>
            </td>
            <td>
                <?php if (!empty($row['image'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($row['image']) ?>"
                         style="width:60px;height:50px;object-fit:cover;border-radius:4px;"
                         onerror="this.style.display='none'">
                <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['title'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['department'] ?? 'ALL') ?></td>
            <td><?= $row['deleted_at'] ?></td>
            <td style="white-space:nowrap;">
                <a href="?tab=content&restore_image=<?= $row['id'] ?>" class="action-restore"
                   onclick="return confirm('Restore this image?')">♻️ Restore</a>
                <a href="?tab=content&perm_delete_image=<?= $row['id'] ?>" class="action-delete"
                   onclick="return confirm('Permanently delete this image?')">🗑️ Delete Forever</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ---- MENU ITEMS ---- -->
<?php if ($trashedMenuItems && $trashedMenuItems->num_rows > 0): ?>
<div id="trash-menuitems" style="margin-bottom:35px;">
    <h3 style="border-left:4px solid #fd7e14;padding-left:10px;margin-bottom:10px;">
        📋 Menu Items
        <span style="font-size:13px;font-weight:400;color:#888;margin-left:6px;">
            <a href="#" onclick="toggleSection('menuitem');return false;"
               style="color:#fd7e14;text-decoration:none;font-size:12px;">select all menu items</a>
        </span>
    </h3>
    <table class="trash-table">
        <thead>
            <tr>
                <th style="width:36px;"></th>
                <th>ID</th><th>Page</th><th>Section</th>
                <th>Title</th><th>Parent ID</th><th>Has Files</th><th>Deleted At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $trashedMenuItems->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="selected_content[]"
                       value="menuitem:<?= $row['id'] ?>"
                       class="cb_content cb_content_menuitem"
                       onchange="updateCount('content')"></td>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['page_title'] ?? '—') ?></td>
            <td>
                <a href="edit_section.php?section_id=<?= $row['section_id'] ?>"
                   style="color:#007bff;text-decoration:none;">
                    <?= htmlspecialchars($row['section_title'] ?? '—') ?>
                </a>
            </td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= $row['parent_id'] == 0 ? '<em style="color:#999;">Root</em>' : $row['parent_id'] ?></td>
            <td>
                <?php
                $files = [];
                if (!empty($row['pdf_file']))          $files[] = '📄 PDF';
                if (!empty($row['excel_file']))        $files[] = '📊 Excel';
                if (!empty($row['google_drive_link'])) $files[] = '🔗 Drive';
                echo $files ? implode(', ', $files) : '<em style="color:#999;">None</em>';
                ?>
            </td>
            <td><?= $row['deleted_at'] ?></td>
            <td style="white-space:nowrap;">
                <a href="?tab=content&restore_menuitem=<?= $row['id'] ?>" class="action-restore"
                   onclick="return confirm('Restore this menu item?')">♻️ Restore</a>
                <a href="?tab=content&perm_delete_menuitem=<?= $row['id'] ?>" class="action-delete"
                   onclick="return confirm('Permanently delete this menu item?')">🗑️ Delete Forever</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ---- PDFs ---- -->
<?php if ($trashedPdfs && $trashedPdfs->num_rows > 0): ?>
<div id="trash-pdfs" style="margin-bottom:35px;">
    <h3 style="border-left:4px solid #dc3545;padding-left:10px;margin-bottom:10px;">
        📄 PDFs
        <span style="font-size:13px;font-weight:400;color:#888;margin-left:6px;">
            <a href="#" onclick="toggleSection('pdf');return false;"
               style="color:#dc3545;text-decoration:none;font-size:12px;">select all PDFs</a>
        </span>
    </h3>
    <table class="trash-table">
        <thead>
            <tr>
                <th style="width:36px;"></th>
                <th>ID</th><th>Page</th><th>Section</th>
                <th>Title</th><th>File</th><th>Deleted At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $trashedPdfs->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="selected_content[]"
                       value="pdf:<?= $row['id'] ?>"
                       class="cb_content cb_content_pdf"
                       onchange="updateCount('content')"></td>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['page_title'] ?? '—') ?></td>
            <td>
                <a href="edit_section.php?section_id=<?= $row['section_id'] ?>"
                   style="color:#007bff;text-decoration:none;">
                    <?= htmlspecialchars($row['section_title'] ?? '—') ?>
                </a>
            </td>
            <td><?= htmlspecialchars($row['title'] ?? '—') ?></td>
            <td>
                <?php if (!empty($row['file'])): ?>
                    <a href="../uploads/<?= htmlspecialchars($row['file']) ?>" target="_blank"
                       style="color:#007bff;">
                        <?= htmlspecialchars(basename($row['file'])) ?>
                    </a>
                <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= $row['deleted_at'] ?></td>
            <td style="white-space:nowrap;">
                <a href="?tab=content&restore_pdf=<?= $row['id'] ?>" class="action-restore"
                   onclick="return confirm('Restore this PDF?')">♻️ Restore</a>
                <a href="?tab=content&perm_delete_pdf=<?= $row['id'] ?>" class="action-delete"
                   onclick="return confirm('Permanently delete this PDF?')">🗑️ Delete Forever</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ---- STATISTICS ---- -->
<?php if ($trashedStats && $trashedStats->num_rows > 0): ?>
<div id="trash-stats" style="margin-bottom:35px;">
    <h3 style="border-left:4px solid #6f42c1;padding-left:10px;margin-bottom:10px;">
        📊 Statistics
        <span style="font-size:13px;font-weight:400;color:#888;margin-left:6px;">
            <a href="#" onclick="toggleSection('stat');return false;"
               style="color:#6f42c1;text-decoration:none;font-size:12px;">select all stats</a>
        </span>
    </h3>
    <table class="trash-table">
        <thead>
            <tr>
                <th style="width:36px;"></th>
                <th>ID</th><th>Page</th><th>Section</th>
                <th>Label</th><th>Value</th><th>Suffix</th><th>Deleted At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $trashedStats->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="selected_content[]"
                       value="stat:<?= $row['id'] ?>"
                       class="cb_content cb_content_stat"
                       onchange="updateCount('content')"></td>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['page_title'] ?? '—') ?></td>
            <td>
                <a href="edit_section.php?section_id=<?= $row['section_id'] ?>"
                   style="color:#007bff;text-decoration:none;">
                    <?= htmlspecialchars($row['section_title'] ?? '—') ?>
                </a>
            </td>
            <td><?= htmlspecialchars($row['label']) ?></td>
            <td><?= htmlspecialchars($row['value']) ?></td>
            <td><?= htmlspecialchars($row['suffix'] ?? '—') ?></td>
            <td><?= $row['deleted_at'] ?></td>
            <td style="white-space:nowrap;">
                <a href="?tab=content&restore_stat=<?= $row['id'] ?>" class="action-restore"
                   onclick="return confirm('Restore this statistic?')">♻️ Restore</a>
                <a href="?tab=content&perm_delete_stat=<?= $row['id'] ?>" class="action-delete"
                   onclick="return confirm('Permanently delete this statistic?')">🗑️ Delete Forever</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ---- TEXT WITH PDF CARDS ---- -->
<?php if ($trashedTextPdfs && $trashedTextPdfs->num_rows > 0): ?>
<div id="trash-textpdfs" style="margin-bottom:35px;">
    <h3 style="border-left:4px solid #17a2b8;padding-left:10px;margin-bottom:10px;">
        📑 Text with PDF Cards
        <span style="font-size:13px;font-weight:400;color:#888;margin-left:6px;">
            <a href="#" onclick="toggleSection('textpdf');return false;"
               style="color:#17a2b8;text-decoration:none;font-size:12px;">select all</a>
        </span>
    </h3>
    <table class="trash-table">
        <thead>
            <tr>
                <th style="width:36px;"></th>
                <th>ID</th><th>Page</th><th>Section</th>
                <th>Title</th><th>PDF File</th><th>Deleted At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $trashedTextPdfs->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="selected_content[]"
                       value="textpdf:<?= $row['id'] ?>"
                       class="cb_content cb_content_textpdf"
                       onchange="updateCount('content')"></td>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['page_title'] ?? '—') ?></td>
            <td>
                <a href="edit_section.php?section_id=<?= $row['section_id'] ?>"
                   style="color:#007bff;text-decoration:none;">
                    <?= htmlspecialchars($row['section_title'] ?? '—') ?>
                </a>
            </td>
            <td><?= htmlspecialchars($row['title'] ?? '—') ?></td>
            <td>
                <?php if (!empty($row['pdf_file'])): ?>
                    <a href="../uploads/<?= htmlspecialchars($row['pdf_file']) ?>" target="_blank"
                       style="color:#007bff;">
                        <?= htmlspecialchars(basename($row['pdf_file'])) ?>
                    </a>
                <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= $row['deleted_at'] ?></td>
            <td style="white-space:nowrap;">
                <a href="?tab=content&restore_textpdf=<?= $row['id'] ?>" class="action-restore"
                   onclick="return confirm('Restore this card?')">♻️ Restore</a>
                <a href="?tab=content&perm_delete_textpdf=<?= $row['id'] ?>" class="action-delete"
                   onclick="return confirm('Permanently delete this card?')">🗑️ Delete Forever</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

</form><!-- end contentBulkForm -->
<?php endif; // end $contentTotal > 0 ?>
<?php endif; // end content tab ?>

<script>
function toggleAll(name, checked) {
    document.querySelectorAll('input[name="' + name + '[]"]').forEach(function(cb) { cb.checked = checked; });
    if (name === 'selected_content') updateCount('content');
    else updateCount(name.replace('selected_', ''));
}

function toggleSection(typePrefix) {
    var cbs = document.querySelectorAll('.cb_content_' + typePrefix);
    var allChecked = Array.from(cbs).every(function(cb) { return cb.checked; });
    cbs.forEach(function(cb) { cb.checked = !allChecked; });
    updateCount('content');
}

function updateCount(tab) {
    if (tab === 'content') {
        var count = document.querySelectorAll('.cb_content:checked').length;
        var el = document.getElementById('cnt_content');
        if (el) el.textContent = count;
    } else {
        var count = document.querySelectorAll('.cb_' + tab + ':checked').length;
        var el = document.getElementById('cnt_' + tab);
        if (el) el.textContent = count;
    }
}

function confirmBulk(selectEl) {
    var action = selectEl.value;
    if (!action) { alert('Please choose a bulk action first.'); return false; }
    var tab   = selectEl.name.replace('bulk_action_', '');
    var cbName = tab === 'content' ? '.cb_content:checked' : '.cb_' + tab + ':checked';
    var count  = document.querySelectorAll(cbName).length;
    if (count === 0) { alert('No items selected.'); return false; }
    if (action === 'delete_forever') {
        return confirm('⚠️ Permanently delete ' + count + ' item(s)? This CANNOT be undone.');
    }
    return confirm('Restore ' + count + ' item(s)?');
}
</script>

<?php include 'footer.php'; ?>