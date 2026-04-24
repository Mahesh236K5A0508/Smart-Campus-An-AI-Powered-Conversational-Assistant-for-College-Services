<?php
// ── Load DB first so $conn and BASE_URL exist before header.php runs ──
include_once __DIR__ . "/../includes/db.php";
include __DIR__ . "/header.php";

// ── Ensure required columns exist ──
$conn->query("ALTER TABLE menus ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL");
$conn->query("ALTER TABLE pages  ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL");
$conn->query("ALTER TABLE menus  ADD COLUMN IF NOT EXISTS parent_deleted TINYINT(1) DEFAULT 0");

/* ================= RECURSIVE HELPERS (top-level to avoid redeclaration) ================= */
if (!function_exists('markDescendantsDeleted')) {
    function markDescendantsDeleted($conn, $parentId) {
        $pid = (int)$parentId;
        $res = $conn->query("SELECT id FROM menus WHERE parent_id=$pid AND deleted_at IS NULL");
        if (!$res) return;
        while ($row = $res->fetch_assoc()) {
            $conn->query("UPDATE menus SET parent_deleted=1 WHERE id=" . (int)$row['id']);
            markDescendantsDeleted($conn, $row['id']);
        }
    }
}

if (!function_exists('markDescendantsRestored')) {
    function markDescendantsRestored($conn, $parentId) {
        $pid = (int)$parentId;
        $res = $conn->query("SELECT id FROM menus WHERE parent_id=$pid AND deleted_at IS NULL");
        if (!$res) return;
        while ($row = $res->fetch_assoc()) {
            $conn->query("UPDATE menus SET parent_deleted=0 WHERE id=" . (int)$row['id']);
            markDescendantsRestored($conn, $row['id']);
        }
    }
}

/* ================= INLINE check_parent AJAX (replaces missing check_parent.php) ================= */
if (isset($_GET['check_parent'])) {
    $pid = (int)($_GET['parent_id'] ?? 0);
    $res = $conn->query("SELECT deleted_at FROM menus WHERE id=$pid LIMIT 1");
    $row = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    header('Content-Type: application/json');
    echo json_encode(['parent_deleted' => (!$row || $row['deleted_at'] !== null)]);
    exit;
}

/* ================= SOFT DELETE ================= */
if (isset($_GET['delete'])) {
    $id  = (int)$_GET['delete'];
    $now = $conn->real_escape_string(date('Y-m-d H:i:s'));
    $conn->query("UPDATE menus SET deleted_at='$now' WHERE id=$id");
    $conn->query("UPDATE pages  SET deleted_at='$now' WHERE menu_id=$id AND deleted_at IS NULL");
    markDescendantsDeleted($conn, $id);
    header("Location: menu.php");
    exit;
}

/* ================= RESTORE ================= */
if (isset($_GET['restore_menu'])) {
    $id = (int)$_GET['restore_menu'];
    $conn->query("UPDATE menus SET deleted_at=NULL WHERE id=$id");
    $conn->query("UPDATE pages  SET deleted_at=NULL WHERE menu_id=$id");
    markDescendantsRestored($conn, $id);
    header("Location: menu.php");
    exit;
}

/* ================= PERMANENT DELETE ================= */
if (isset($_GET['perm_delete_menu'])) {
    $id = (int)$_GET['perm_delete_menu'];
    $conn->query("UPDATE menus SET parent_deleted=1 WHERE parent_id=$id AND deleted_at IS NULL");
    $conn->query("DELETE FROM pages WHERE menu_id=$id");
    $conn->query("DELETE FROM menus WHERE id=$id");
    header("Location: menu.php");
    exit;
}

/* ================= AJAX UPDATE (TITLE / ORDER / PARENT) ================= */
if (isset($_POST['update_field'])) {
    header('Content-Type: application/json');
    $id    = (int)($_POST['id']    ?? 0);
    $field = trim($_POST['field']  ?? '');
    $value = trim($_POST['value']  ?? '');

    if ($field === "title" && $value !== '') {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $value));
        $s = $conn->prepare("UPDATE menus SET title=?, link=? WHERE id=?");
        if ($s) { $s->bind_param("ssi", $value, $slug, $id); $s->execute(); $s->close(); }
        $s = $conn->prepare("UPDATE pages SET title=?, slug=? WHERE menu_id=?");
        if ($s) { $s->bind_param("ssi", $value, $slug, $id); $s->execute(); $s->close(); }
    }

    if ($field === "menu_order") {
        $v = (int)$value;
        $s = $conn->prepare("UPDATE menus SET menu_order=? WHERE id=?");
        if ($s) { $s->bind_param("ii", $v, $id); $s->execute(); $s->close(); }
    }

    if ($field === "parent_id") {
        // Fix: NULL parent_id must use raw SQL — bind_param("ii") fails with NULL on cPanel
        if ($value === "" || $value === "0") {
            $conn->query("UPDATE menus SET parent_id=NULL, parent_deleted=0 WHERE id=$id");
        } else {
            $pid = (int)$value;
            $s   = $conn->prepare("UPDATE menus SET parent_id=?, parent_deleted=0 WHERE id=?");
            if ($s) { $s->bind_param("ii", $pid, $id); $s->execute(); $s->close(); }
        }
    }

    echo json_encode(['status' => 'success']);
    exit;
}

/* ================= INSERT ================= */
if (isset($_POST['add_menu'])) {
    $title  = trim($_POST['title']       ?? '');
    $order  = (int)($_POST['menu_order'] ?? 1);
    $rawPid = trim($_POST['parent_id']   ?? '');
    $slug   = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
    $menuId = 0;

    if ($title !== '') {
        if ($rawPid === "" || $rawPid === "0") {
            $s = $conn->prepare("INSERT INTO menus (title, link, parent_id, menu_order) VALUES (?, ?, NULL, ?)");
            if ($s) { $s->bind_param("ssi", $title, $slug, $order); $s->execute(); $menuId = $s->insert_id; $s->close(); }
        } else {
            $pid = (int)$rawPid;
            $s   = $conn->prepare("INSERT INTO menus (title, link, parent_id, menu_order) VALUES (?, ?, ?, ?)");
            if ($s) { $s->bind_param("ssii", $title, $slug, $pid, $order); $s->execute(); $menuId = $s->insert_id; $s->close(); }
        }
        if ($menuId > 0) {
            $status = 1; $logo = null;
            $s = $conn->prepare("INSERT INTO pages (menu_id, title, slug, status, page_logo) VALUES (?, ?, ?, ?, ?)");
            if ($s) { $s->bind_param("issis", $menuId, $title, $slug, $status, $logo); $s->execute(); $s->close(); }
        }
    }
    header("Location: menu.php");
    exit;
}

/* ================= FETCH ACTIVE MENUS ================= */
if (!function_exists('fetchMenus')) {
    function fetchMenus($parent = NULL) {
        global $conn;
        if (is_null($parent)) {
            $sql = "SELECT * FROM menus WHERE parent_id IS NULL AND deleted_at IS NULL AND parent_deleted=0 ORDER BY menu_order";
        } else {
            $p   = (int)$parent;
            $sql = "SELECT * FROM menus WHERE parent_id=$p AND deleted_at IS NULL AND parent_deleted=0 ORDER BY menu_order";
        }
        $res  = $conn->query($sql);
        $data = [];
        if ($res) while ($row = $res->fetch_assoc()) { $row['children'] = fetchMenus($row['id']); $data[] = $row; }
        return $data;
    }
}

/* ================= FETCH ORPHANED MENUS ================= */
if (!function_exists('fetchOrphanedMenus')) {
    function fetchOrphanedMenus() {
        global $conn;
        $sql = "SELECT m.* FROM menus m
                WHERE m.parent_deleted=1
                AND m.deleted_at IS NULL
                AND NOT EXISTS (
                    SELECT 1 FROM menus p
                    WHERE p.id = m.parent_id
                    AND p.deleted_at IS NULL
                    AND p.parent_deleted=1
                )
                ORDER BY m.menu_order";
        $res  = $conn->query($sql);
        $data = [];
        if ($res) while ($row = $res->fetch_assoc()) { $row['children'] = fetchOrphanedChildren($row['id']); $data[] = $row; }
        return $data;
    }
}

if (!function_exists('fetchOrphanedChildren')) {
    function fetchOrphanedChildren($parentId) {
        global $conn;
        $p   = (int)$parentId;
        $res = $conn->query("SELECT * FROM menus WHERE parent_id=$p AND deleted_at IS NULL ORDER BY menu_order");
        $data = [];
        if ($res) while ($row = $res->fetch_assoc()) { $row['children'] = fetchOrphanedChildren($row['id']); $data[] = $row; }
        return $data;
    }
}

/* ================= FLATTEN FOR SEARCHABLE DROPDOWNS ================= */
if (!function_exists('flatMenus')) {
    function flatMenus($menus, &$flat = [], $level = 0) {
        foreach ($menus as $m) {
            $flat[] = ['id' => $m['id'], 'title' => $m['title'], 'level' => $level];
            if (!empty($m['children'])) flatMenus($m['children'], $flat, $level + 1);
        }
        return $flat;
    }
}

if (!function_exists('renderOrphanedFlat')) {
    function renderOrphanedFlat($menus, $level = 0) {
        foreach ($menus as $m) {
            $ind = str_repeat('— ', $level);
            echo "<div class='addss-item' data-val='{$m['id']}'>{$ind}" . htmlspecialchars($m['title']) . " <span style='color:#e74c3c;font-size:.7rem;'>(orphaned)</span></div>";
            if (!empty($m['children'])) renderOrphanedFlat($m['children'], $level + 1);
        }
    }
}

$allMenus      = fetchMenus();
$orphanedMenus = fetchOrphanedMenus();
$flatMenus     = flatMenus($allMenus);

/* ================= RENDER TABLE ROWS ================= */
if (!function_exists('renderRows')) {
    function renderRows($menus, $flatMenus, $level = 0) {
        foreach ($menus as $m) {
            $indent = str_repeat('<span style="color:#bbb;">— </span>', $level);

            $parentLabel = 'Main';
            foreach ($flatMenus as $fm) {
                if ($fm['id'] == $m['parent_id']) { $parentLabel = htmlspecialchars($fm['title']); break; }
            }

            echo "<tr data-title='" . htmlspecialchars(strtolower($m['title']), ENT_QUOTES) . "'>";
            echo "<td style='color:#888;font-size:.85rem'>{$m['id']}</td>";

            echo "<td>
                <div style='display:flex;align-items:center;gap:5px;'>
                    <span>{$indent}</span>
                    <span contenteditable class='editable' data-id='{$m['id']}' data-field='title'
                          style='min-width:80px;display:inline-block;'>" . htmlspecialchars($m['title']) . "</span>
                    <button class='tickBtn' data-id='{$m['id']}' data-field='title'>✔</button>
                </div>
            </td>";

            echo "<td>
                <div style='display:flex;align-items:center;gap:5px;'>
                    <div class='ss-wrap' id='ss_{$m['id']}'>
                        <div class='ss-display' onclick='toggleSS(\"ss_{$m['id']}\")'>
                            <span class='ss-label'>{$parentLabel}</span>
                            <span class='ss-caret'>▾</span>
                        </div>
                        <div class='ss-drop'>
                            <input type='text' class='ss-search' placeholder='🔍 Search...'
                                   oninput='filterSS(\"ss_{$m['id']}\",this.value)'>
                            <div class='ss-list'>
                                <div class='ss-item' data-val=''>Main</div>";
                                foreach ($flatMenus as $fm) {
                                    if ($fm['id'] == $m['id']) continue;
                                    $ind = str_repeat('— ', $fm['level']);
                                    $sel = ($fm['id'] == $m['parent_id']) ? ' ss-selected' : '';
                                    echo "<div class='ss-item{$sel}' data-val='{$fm['id']}'>{$ind}" . htmlspecialchars($fm['title']) . "</div>";
                                }
            echo "          </div>
                        </div>
                        <input type='hidden' class='ss-val' value='" . ($m['parent_id'] ?? '') . "'>
                    </div>
                    <button class='tickBtn' data-id='{$m['id']}' data-field='parent_id' data-source='ss_{$m['id']}'>✔</button>
                </div>
            </td>";

            echo "<td>
                <span contenteditable class='editable' data-id='{$m['id']}' data-field='menu_order'
                      style='min-width:30px;display:inline-block;text-align:center;'>
                    {$m['menu_order']}
                </span>
                <button class='tickBtn' data-id='{$m['id']}' data-field='menu_order'>✔</button>
            </td>";

            echo "<td style='text-align:center;'>
                <a href='?delete={$m['id']}'
                   style='color:#e74c3c;text-decoration:none;font-size:1.1rem;'
                   onclick=\"return confirm('Move this menu to recycle bin?');\">🗑</a>
            </td>";
            echo "</tr>";

            if (!empty($m['children'])) renderRows($m['children'], $flatMenus, $level + 1);
        }
    }
}

/* ================= RENDER ORPHANED ROWS ================= */
if (!function_exists('renderOrphanedRows')) {
    function renderOrphanedRows($orphanedMenus, $flatMenus) {
        foreach ($orphanedMenus as $m) {
            echo "<tr class='orphaned-row' data-title='" . htmlspecialchars(strtolower($m['title']), ENT_QUOTES) . "'>";
            echo "<td style='color:#888;font-size:.85rem'>{$m['id']}</td>";

            echo "<td>
                <div style='display:flex;align-items:center;gap:5px;'>
                    <span contenteditable class='editable' data-id='{$m['id']}' data-field='title'
                          style='min-width:80px;display:inline-block;'>" . htmlspecialchars($m['title']) . "</span>
                    <button class='tickBtn' data-id='{$m['id']}' data-field='title'>✔</button>
                    <span class='orphaned-indicator'>Main menu deleted</span>
                </div>
            </td>";

            echo "<td>
                <div style='display:flex;align-items:center;gap:5px;'>
                    <div class='ss-wrap' id='ss_{$m['id']}'>
                        <div class='ss-display' onclick='toggleSS(\"ss_{$m['id']}\")'>
                            <span class='ss-label'>Main menu deleted</span>
                            <span class='ss-caret'>▾</span>
                        </div>
                        <div class='ss-drop'>
                            <input type='text' class='ss-search' placeholder='🔍 Search...'
                                   oninput='filterSS(\"ss_{$m['id']}\",this.value)'>
                            <div class='ss-list'>
                                <div class='ss-item' data-val=''>Main</div>";
                                foreach ($flatMenus as $fm) {
                                    if ($fm['id'] == $m['id']) continue;
                                    $ind = str_repeat('— ', $fm['level']);
                                    echo "<div class='ss-item' data-val='{$fm['id']}'>{$ind}" . htmlspecialchars($fm['title']) . "</div>";
                                }
            echo "          </div>
                        </div>
                        <input type='hidden' class='ss-val' value='" . ($m['parent_id'] ?? '') . "'>
                    </div>
                    <button class='tickBtn' data-id='{$m['id']}' data-field='parent_id' data-source='ss_{$m['id']}'>✔</button>
                </div>
            </td>";

            echo "<td>
                <span contenteditable class='editable' data-id='{$m['id']}' data-field='menu_order'
                      style='min-width:30px;display:inline-block;text-align:center;'>
                    {$m['menu_order']}
                </span>
                <button class='tickBtn' data-id='{$m['id']}' data-field='menu_order'>✔</button>
            </td>";

            echo "<td style='text-align:center;'>
                <a href='?delete={$m['id']}'
                   style='color:#e74c3c;text-decoration:none;font-size:1.1rem;'
                   onclick=\"return confirm('Move this menu to recycle bin?');\">🗑</a>
            </td>";
            echo "</tr>";

            if (!empty($m['children'])) renderOrphanedRows($m['children'], $flatMenus);
        }
    }
}

/* ================= TRASH COUNT ================= */
$trashRes   = $conn->query("SELECT COUNT(*) as c FROM menus WHERE deleted_at IS NOT NULL");
$trashCount = ($trashRes) ? (int)$trashRes->fetch_assoc()['c'] : 0;
?>

<style>
/* ── general ── */
body { font-family: 'Segoe UI', sans-serif; }
h2   { margin-bottom: 4px; }

/* ── add form ── */
.add-form { background:#f9fafb; border:1px solid #e2e8f0; border-radius:8px; padding:18px 20px; max-width:540px; margin-bottom:20px; }
.add-form h3 { margin:0 0 14px; font-size:1rem; color:#333; }
.form-row { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:12px; align-items:flex-end; }
.form-group { display:flex; flex-direction:column; gap:3px; flex:1; min-width:130px; }
.form-group label { font-size:.75rem; font-weight:700; color:#555; text-transform:uppercase; letter-spacing:.4px; }
.form-group input, .form-group select { padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:.88rem; outline:none; }
.form-group input:focus, .form-group select:focus { border-color:#4f8ef7; }
.btn-add { background:#1e293b; color:#fff; border:none; padding:9px 20px; border-radius:6px; font-size:.88rem; font-weight:600; cursor:pointer; }
.btn-add:hover { background:#334155; }

/* ── toolbar ── */
.toolbar { display:flex; align-items:center; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
.search-title { position:relative; }
.search-title input { padding:7px 10px 7px 30px; border:1px solid #d1d5db; border-radius:6px; font-size:.85rem; outline:none; width:220px; }
.search-title input:focus { border-color:#4f8ef7; }
.search-title svg { position:absolute; left:8px; top:50%; transform:translateY(-50%); color:#aaa; pointer-events:none; }
#matchCount { font-size:.78rem; color:#888; }
.btn-bin { display:inline-flex; align-items:center; gap:5px; background:#fff5f5; color:#c0392b; border:1px solid #fca5a5; padding:7px 14px; border-radius:6px; font-size:.85rem; font-weight:600; cursor:pointer; text-decoration:none; margin-left:auto; }
.btn-bin:hover { background:#fee2e2; }
.badge { background:#fca5a5; color:#7f1d1d; padding:1px 7px; border-radius:20px; font-size:.72rem; margin-left:2px; }

/* ── table ── */
.menu-table { width:100%; border-collapse:collapse; font-size:.88rem; }
.menu-table th { background:#f8fafc; padding:9px 12px; text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.5px; color:#64748b; border-bottom:2px solid #e2e8f0; }
.menu-table td { padding:8px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.menu-table tr:last-child td { border-bottom:none; }
.menu-table tr:hover td { background:#f8fbff; }

.orphaned-row { }
.orphaned-row:hover td { background-color: #f8fbff; }
.orphaned-indicator {
    background-color: #f8f9fa;
    color: #6c757d;
    border: 1px solid #dee2e6;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 0.7rem;
    font-weight: bold;
}

.editable { border-bottom:1px dashed transparent; border-radius:3px; padding:2px 4px; transition:background .15s; }
.editable:focus { background:#eef4ff; outline:none; border-bottom-color:#4f8ef7; }
.editable:hover { border-bottom-color:#ccc; }

.tickBtn { background:#f0f4ff; border:1px solid #c7d7ff; color:#3b5bdb; border-radius:4px; padding:2px 7px; font-size:.78rem; cursor:pointer; }
.tickBtn:hover { background:#dce4ff; }

/* ── searchable select (table rows) ── */
.ss-wrap { position:relative; display:inline-block; min-width:150px; }
.ss-display { display:flex; justify-content:space-between; align-items:center; gap:6px; padding:5px 9px; border:1px solid #d1d5db; border-radius:6px; background:#fff; cursor:pointer; font-size:.83rem; user-select:none; white-space:nowrap; }
.ss-display:hover { border-color:#4f8ef7; }
.ss-caret { font-size:.6rem; color:#999; flex-shrink:0; }
.ss-drop { display:none; position:absolute; top:calc(100% + 3px); left:0; min-width:200px; background:#fff; border:1px solid #4f8ef7; border-radius:7px; box-shadow:0 6px 20px rgba(0,0,0,.13); z-index:9999; overflow:hidden; }
.ss-drop.open { display:block; }
.ss-search { width:100%; padding:7px 10px; border:none; border-bottom:1px solid #e2e8f0; font-size:.82rem; outline:none; box-sizing:border-box; }
.ss-list { max-height:180px; overflow-y:auto; }
.ss-item { padding:7px 12px; cursor:pointer; font-size:.83rem; border-bottom:1px solid #f8f8f8; transition:background .1s; white-space:nowrap; }
.ss-item:hover { background:#eef4ff; }
.ss-item.ss-selected { background:#dce4ff; font-weight:600; }
.ss-item.ss-hidden { display:none; }

/* ── searchable select (add form) ── */
.addss-wrap { position:relative; }
.addss-display { display:flex; justify-content:space-between; align-items:center; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; background:#fff; cursor:pointer; font-size:.88rem; user-select:none; }
.addss-display:hover { border-color:#4f8ef7; }
.addss-drop { display:none; position:absolute; top:calc(100% + 2px); left:0; right:0; min-width:200px; background:#fff; border:1px solid #4f8ef7; border-radius:7px; box-shadow:0 6px 20px rgba(0,0,0,.12); z-index:9999; overflow:hidden; }
.addss-drop.open { display:block; }
.addss-search { width:100%; padding:7px 10px; border:none; border-bottom:1px solid #e2e8f0; font-size:.85rem; outline:none; box-sizing:border-box; }
.addss-list { max-height:180px; overflow-y:auto; }
.addss-item { padding:7px 12px; cursor:pointer; font-size:.85rem; border-bottom:1px solid #f8f8f8; transition:background .1s; white-space:nowrap; }
.addss-item:hover { background:#eef4ff; }
.addss-item.addss-sel { background:#dce4ff; font-weight:600; }
.addss-item.addss-hidden { display:none; }

/* ── recycle bin modal ── */
.modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:10000; align-items:center; justify-content:center; }
.modal-bg.open { display:flex; }
.modal-box { background:#fff; border-radius:12px; width:90%; max-width:740px; max-height:82vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,.2); animation:popIn .18s ease; }
@keyframes popIn { from { transform:translateY(16px); opacity:0; } to { transform:translateY(0); opacity:1; } }
.modal-head { padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; }
.modal-head h3 { margin:0; font-size:1rem; }
.modal-close { background:none; border:none; font-size:1.3rem; cursor:pointer; color:#aaa; }
.modal-close:hover { color:#333; }
.modal-body { padding:18px 20px; overflow-y:auto; flex:1; }

.bin-table { width:100%; border-collapse:collapse; font-size:.85rem; }
.bin-table th { background:#f8fafc; padding:8px 10px; text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.4px; color:#64748b; border-bottom:1px solid #e2e8f0; }
.bin-table td { padding:8px 10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.bin-table tr:last-child td { border-bottom:none; }
.empty-bin { text-align:center; color:#bbb; padding:28px; font-style:italic; }
.btn-restore { background:#f0fff4; color:#16a34a; border:1px solid #86efac; padding:4px 10px; border-radius:4px; font-size:.78rem; font-weight:600; text-decoration:none; margin-right:5px; display:inline-block; }
.btn-restore:hover { background:#dcfce7; }
.btn-pdel { background:#fff5f5; color:#dc2626; border:1px solid #fca5a5; padding:4px 10px; border-radius:4px; font-size:.78rem; font-weight:600; text-decoration:none; display:inline-block; }
.btn-pdel:hover { background:#fee2e2; }
.deleted-badge { background:#fee2e2; color:#dc2626; font-size:.68rem; padding:1px 7px; border-radius:20px; font-weight:700; margin-left:5px; }

mark { background:#fde68a; border-radius:2px; padding:0 2px; font-weight:700; }
</style>

<h2>Menu Manager</h2>

<!-- ── ADD FORM ── -->
<div class="add-form">
    <h3>➕ Add New Menu</h3>
    <form method="POST">
        <input type="hidden" name="add_menu" value="1">
        <div class="form-row">
            <div class="form-group" style="flex:2;">
                <label>Title</label>
                <input type="text" name="title" required placeholder="e.g. About Us">
            </div>
            <div class="form-group" style="max-width:90px;">
                <label>Order</label>
                <input type="number" name="menu_order" value="1" min="1">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group" style="flex:2;">
                <label>Parent</label>
                <div class="addss-wrap" id="addss_wrap">
                    <div class="addss-display" onclick="toggleAddSS()">
                        <span id="addss_label">Main (Root)</span>
                        <span style="font-size:.6rem;color:#999;">▾</span>
                    </div>
                    <div class="addss-drop" id="addss_drop">
                        <input type="text" class="addss-search" id="addss_search"
                               placeholder="🔍 Search parent..."
                               oninput="filterAddSS(this.value)">
                        <div class="addss-list" id="addss_list">
                            <div class="addss-item addss-sel" data-val="">Main (Root)</div>
                            <?php foreach ($flatMenus as $fm):
                                $ind = str_repeat('— ', $fm['level']); ?>
                                <div class="addss-item" data-val="<?= $fm['id'] ?>">
                                    <?= $ind . htmlspecialchars($fm['title']) ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if (!empty($orphanedMenus)): ?>
                                <div class="addss-item" data-val="" style="background:#f8f9fa;color:#999;font-size:.75rem;cursor:default;pointer-events:none;">
                                    — Orphaned Menus —
                                </div>
                                <?php renderOrphanedFlat($orphanedMenus); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <input type="hidden" name="parent_id" id="addss_hidden" value="">
                </div>
            </div>
            <div class="form-group" style="justify-content:flex-end;padding-top:18px;">
                <button type="submit" class="btn-add">Add Menu</button>
            </div>
        </div>
    </form>
</div>

<!-- ── TOOLBAR ── -->
<div class="toolbar">
    <div class="search-title">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" id="titleSearch" placeholder="Search menu titles…" oninput="filterTitle(this.value)">
    </div>
    <span id="matchCount"></span>
    <a href="#" class="btn-bin" onclick="openBin();return false;">
        🗑️ Recycle Bin <span class="badge"><?= $trashCount ?></span>
    </a>
</div>

<!-- ── MENU TABLE ── -->
<table class="menu-table" border="0">
    <thead>
        <tr>
            <th style="width:50px;">ID</th>
            <th>Title</th>
            <th style="min-width:190px;">Parent</th>
            <th style="width:85px;">Order</th>
            <th style="width:55px;text-align:center;">Del</th>
        </tr>
    </thead>
    <tbody id="menuBody">
        <?php renderRows($allMenus, $flatMenus); ?>
        <?php renderOrphanedRows($orphanedMenus, $flatMenus); ?>
    </tbody>
</table>

<!-- ── RECYCLE BIN MODAL ── -->
<div class="modal-bg" id="binModal">
    <div class="modal-box">
        <div class="modal-head">
            <h3>🗑️ Recycle Bin — Deleted Menus</h3>
            <button class="modal-close" onclick="closeBin()">✕</button>
        </div>
        <div class="modal-body">
            <?php
            $trashed = $conn->query("SELECT * FROM menus WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
            ?>
            <table class="bin-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Title</th><th>Link</th><th>Deleted At</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$trashed || $trashed->num_rows === 0): ?>
                    <tr><td colspan="5" class="empty-bin">Recycle bin is empty 🎉</td></tr>
                <?php else: while ($t = $trashed->fetch_assoc()): ?>
                    <tr>
                        <td style="color:#aaa;"><?= $t['id'] ?></td>
                        <td>
                            <?= htmlspecialchars($t['title']) ?>
                            <span class="deleted-badge">deleted</span>
                        </td>
                        <td style="color:#aaa;font-size:.8rem;"><?= htmlspecialchars($t['link']) ?></td>
                        <td style="color:#aaa;font-size:.8rem;white-space:nowrap;"><?= $t['deleted_at'] ?></td>
                        <td>
                            <a href="?restore_menu=<?= $t['id'] ?>" class="btn-restore"
                               onclick="return confirm('Restore this menu?')">♻️ Restore</a>
                            <a href="?perm_delete_menu=<?= $t['id'] ?>" class="btn-pdel"
                               onclick="return confirm('Permanently delete? Cannot be undone.')">🗑 Forever</a>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
/* ── SEARCHABLE SELECT — TABLE ROWS ── */
function toggleSS(wid) {
    const wrap = document.getElementById(wid);
    const drop = wrap.querySelector('.ss-drop');
    const isOpen = drop.classList.contains('open');
    document.querySelectorAll('.ss-drop.open').forEach(d => {
        d.classList.remove('open');
        d.closest('.ss-wrap').querySelector('.ss-caret').textContent = '▾';
    });
    if (!isOpen) {
        drop.classList.add('open');
        wrap.querySelector('.ss-caret').textContent = '▴';
        const si = drop.querySelector('.ss-search');
        si.value = '';
        filterSS(wid, '');
        setTimeout(() => si.focus(), 20);
    }
}

function filterSS(wid, q) {
    q = q.toLowerCase().trim();
    document.getElementById(wid).querySelectorAll('.ss-item').forEach(item => {
        const t = item.textContent.replace(/[—\s]+/g,' ').trim().toLowerCase();
        item.classList.toggle('ss-hidden', q !== '' && !t.includes(q));
    });
}

document.addEventListener('click', function(e) {
    const item = e.target.closest('.ss-item');
    if (item) {
        const wrap = item.closest('.ss-wrap');
        if (!wrap) return;
        const val   = item.dataset.val;
        const label = item.textContent.replace(/^[—\s]+/,'').trim() || 'Main';
        wrap.querySelector('.ss-label').textContent = label;
        wrap.querySelector('.ss-val').value = val;
        wrap.querySelectorAll('.ss-item').forEach(i => i.classList.remove('ss-selected'));
        item.classList.add('ss-selected');
        wrap.querySelector('.ss-drop').classList.remove('open');
        wrap.querySelector('.ss-caret').textContent = '▾';
        return;
    }
    if (!e.target.closest('.ss-wrap')) {
        document.querySelectorAll('.ss-drop.open').forEach(d => {
            d.classList.remove('open');
            d.closest('.ss-wrap').querySelector('.ss-caret').textContent = '▾';
        });
    }
});

/* ── SEARCHABLE SELECT — ADD FORM ── */
function toggleAddSS() {
    const drop = document.getElementById('addss_drop');
    if (drop.classList.contains('open')) {
        drop.classList.remove('open');
    } else {
        drop.classList.add('open');
        const si = document.getElementById('addss_search');
        si.value = ''; filterAddSS('');
        setTimeout(() => si.focus(), 20);
    }
}

function filterAddSS(q) {
    q = q.toLowerCase().trim();
    document.querySelectorAll('#addss_list .addss-item').forEach(item => {
        const t = item.textContent.replace(/[—\s]+/,' ').trim().toLowerCase();
        item.classList.toggle('addss-hidden', q !== '' && !t.includes(q));
    });
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('#addss_wrap')) {
        document.getElementById('addss_drop').classList.remove('open');
    }
    const item = e.target.closest('#addss_list .addss-item');
    if (item && item.style.pointerEvents !== 'none') {
        const val   = item.dataset.val;
        const label = item.textContent.replace(/^[—\s]+/,'').trim() || 'Main (Root)';
        document.getElementById('addss_label').textContent  = label;
        document.getElementById('addss_hidden').value       = val;
        document.querySelectorAll('#addss_list .addss-item').forEach(i => i.classList.remove('addss-sel'));
        item.classList.add('addss-sel');
        document.getElementById('addss_drop').classList.remove('open');
    }
});

/* ── TITLE COLUMN SEARCH ── */
const rowCache = new Map();
document.querySelectorAll('#menuBody tr').forEach(row => {
    const titleEl = row.querySelector('.editable[data-field="title"]');
    if (!titleEl) return;
    rowCache.set(row, {
        plain:    titleEl.textContent.replace(/\s+/g,' ').trim().toLowerCase(),
        origText: titleEl.textContent.replace(/\s+/g,' ').trim()
    });
});

function filterTitle(q) {
    q = q.trim().toLowerCase();
    let total = 0, shown = 0;
    rowCache.forEach((cache, row) => {
        total++;
        const titleEl = row.querySelector('.editable[data-field="title"]');
        if (!q || cache.plain.includes(q)) {
            row.style.display = '';
            shown++;
            if (titleEl) {
                if (q) {
                    const esc = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    titleEl.innerHTML = cache.origText.replace(new RegExp(`(${esc})`, 'gi'), '<mark>$1</mark>');
                } else {
                    titleEl.textContent = cache.origText;
                }
            }
        } else {
            row.style.display = 'none';
            if (titleEl) titleEl.textContent = cache.origText;
        }
    });
    document.getElementById('matchCount').textContent = q ? `${shown} of ${total} shown` : '';
}

/* ── TICK BUTTONS — SAVE CHANGES ── */
document.querySelectorAll('.tickBtn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id     = this.dataset.id;
        const field  = this.dataset.field;
        const source = this.dataset.source;
        const b      = this;
        let value;

        if (field === 'parent_id' && source) {
            value = document.getElementById(source).querySelector('.ss-val').value;
        } else {
            value = this.previousElementSibling.innerText.replace(/[—–\-\u2014]+/g,'').trim();
        }

        b.textContent = '…';
        b.disabled = true;

        fetch('menu.php', {
            method : 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body   : `update_field=1&id=${id}&field=${field}&value=${encodeURIComponent(value)}`
        })
        .then(r => {
            const ct = r.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                return r.text().then(txt => { throw new Error('Server error: ' + txt.substring(0, 150)); });
            }
            return r.json();
        })
        .then(data => {
            b.disabled    = false;
            b.textContent = '✔';
            b.style.background  = '#dcfce7';
            b.style.borderColor = '#86efac';
            b.style.color       = '#16a34a';

            if (field === 'parent_id') {
                if (value === '' || value === '0') {
                    b.closest('tr').classList.remove('orphaned-row');
                    const ind = b.closest('tr').querySelector('.orphaned-indicator');
                    if (ind) ind.remove();
                } else {
                    // Use inline endpoint instead of missing check_parent.php
                    fetch(`menu.php?check_parent=1&parent_id=${value}`)
                    .then(r => r.json())
                    .then(d => {
                        const tr = b.closest('tr');
                        if (d.parent_deleted) {
                            tr.classList.add('orphaned-row');
                            if (!tr.querySelector('.orphaned-indicator')) {
                                const s = document.createElement('span');
                                s.className = 'orphaned-indicator';
                                s.textContent = 'Parent Deleted';
                                tr.querySelector('.editable[data-field="title"]').after(s);
                            }
                        } else {
                            tr.classList.remove('orphaned-row');
                            const ind = tr.querySelector('.orphaned-indicator');
                            if (ind) ind.remove();
                        }
                    }).catch(() => {});
                }
            }

            setTimeout(() => {
                b.style.background  = '';
                b.style.borderColor = '';
                b.style.color       = '';
            }, 1400);
        })
        .catch(err => {
            console.error('Save error:', err.message);
            b.disabled    = false;
            b.textContent = '✖';
            b.style.background = '#fee2e2';
            setTimeout(() => { b.textContent = '✔'; b.style.background = ''; }, 1400);
        });
    });
});

/* ── RECYCLE BIN MODAL ── */
function openBin()  { document.getElementById('binModal').classList.add('open'); }
function closeBin() { document.getElementById('binModal').classList.remove('open'); }

document.getElementById('binModal').addEventListener('click', function(e) {
    if (e.target === this) closeBin();
});
</script>

<?php include __DIR__ . '/footer.php'; ?>