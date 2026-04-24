<?php
session_start();
include '../includes/db.php';

$section_id = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;

// Handle restore
if (isset($_GET['restore']) && isset($_GET['table']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $table = $_GET['table'];

    $allowed_tables = [
        'section_cards', 'section_images', 'section_pdfs', 'section_notices',
        'menu_items', 'logo_library', 'pdf_library', 'section_stats',
        'section_text', 'section_hero', 'section_text_image', 'section_tables',
        'section_footer', 'section_text_pdf', 'section_direct_link',
        'section_feedback_form', 'grievance_categories', 'gallery_departments'
    ];

    if (in_array($table, $allowed_tables)) {
        $conn->query("UPDATE `$table` SET deleted_at = NULL WHERE id = $id");
    }

    header("Location: recycle_bin.php?section_id=$section_id");
    exit;
}

// Handle permanent delete
if (isset($_GET['permanent_delete']) && isset($_GET['table']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $table = $_GET['table'];

    $allowed_tables = [
        'section_cards', 'section_images', 'section_pdfs', 'section_notices',
        'menu_items', 'logo_library', 'pdf_library', 'section_stats',
        'section_text', 'section_hero', 'section_text_image', 'section_tables',
        'section_footer', 'section_text_pdf', 'section_direct_link',
        'section_feedback_form', 'grievance_categories', 'gallery_departments'
    ];

    if (in_array($table, $allowed_tables)) {
        // Delete physical file if applicable
        $file_tables = [
            'section_cards'     => 'image',
            'section_images'    => 'image',
            'section_pdfs'      => 'file',
            'section_notices'   => 'file',
            'menu_items'        => null,
            'logo_library'      => 'filename',
            'pdf_library'       => 'filename',
            'section_text_pdf'  => 'pdf_file',
        ];

        if (isset($file_tables[$table]) && $file_tables[$table]) {
            $col = $file_tables[$table];
            $row = $conn->query("SELECT `$col` FROM `$table` WHERE id = $id")->fetch_assoc();
            if ($row && !empty($row[$col]) && file_exists("../uploads/" . $row[$col])) {
                unlink("../uploads/" . $row[$col]);
            }
        }

        // For menu_items also delete pdf and excel files
        if ($table === 'menu_items') {
            $row = $conn->query("SELECT pdf_file, excel_file FROM menu_items WHERE id = $id")->fetch_assoc();
            if ($row) {
                if (!empty($row['pdf_file']) && file_exists("../uploads/" . $row['pdf_file'])) {
                    unlink("../uploads/" . $row['pdf_file']);
                }
                if (!empty($row['excel_file']) && file_exists("../uploads/" . $row['excel_file'])) {
                    unlink("../uploads/" . $row['excel_file']);
                }
            }
        }

        $conn->query("DELETE FROM `$table` WHERE id = $id");
    }

    header("Location: recycle_bin.php?section_id=$section_id");
    exit;
}

// Handle empty entire trash
if (isset($_GET['empty_trash'])) {
    $tables = [
        'section_cards', 'section_images', 'section_pdfs', 'section_notices',
        'menu_items', 'logo_library', 'pdf_library', 'section_stats',
        'section_text', 'section_hero', 'section_text_image', 'section_tables',
        'section_footer', 'section_text_pdf', 'section_direct_link',
        'section_feedback_form'
    ];
    foreach ($tables as $table) {
        $conn->query("DELETE FROM `$table` WHERE deleted_at IS NOT NULL");
    }
    header("Location: recycle_bin.php?section_id=$section_id");
    exit;
}

include 'header.php';

// Fetch all soft-deleted records
function fetchTrashed($conn, $table, $label_col, $extra_col = null, $where = '') {
    $extra = $extra_col ? ", `$extra_col`" : '';
    $w = $where ? " AND $where" : '';
    $result = $conn->query("SELECT id, `$label_col` $extra, deleted_at FROM `$table` WHERE deleted_at IS NOT NULL $w ORDER BY deleted_at DESC");
    return $result;
}

$trashed = [
    [
        'table'     => 'section_cards',
        'label'     => 'Cards',
        'col'       => 'title',
        'extra'     => 'image',
        'where'     => "page_section_id = $section_id",
    ],
    [
        'table'     => 'section_images',
        'label'     => 'Gallery Images',
        'col'       => 'image',
        'extra'     => 'department',
        'where'     => "page_section_id = $section_id",
    ],
    [
        'table'     => 'section_pdfs',
        'label'     => 'PDF List Items',
        'col'       => 'title',
        'extra'     => 'file',
        'where'     => "page_section_id = $section_id",
    ],
    [
        'table'     => 'section_notices',
        'label'     => 'Notices',
        'col'       => 'title',
        'extra'     => 'file',
        'where'     => "page_section_id = $section_id",
    ],
    [
        'table'     => 'menu_items',
        'label'     => 'Menu Items',
        'col'       => 'title',
        'extra'     => null,
        'where'     => "page_section_id = $section_id",
    ],
    [
        'table'     => 'logo_library',
        'label'     => 'Logo Library',
        'col'       => 'filename',
        'extra'     => null,
        'where'     => '',
    ],
    [
        'table'     => 'pdf_library',
        'label'     => 'PDF Library',
        'col'       => 'title',
        'extra'     => 'filename',
        'where'     => '',
    ],
    [
        'table'     => 'section_stats',
        'label'     => 'Statistics',
        'col'       => 'label',
        'extra'     => 'value',
        'where'     => "page_section_id = $section_id",
    ],
];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Recycle Bin</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; }
        .container { max-width: 1100px; margin: 0 auto; padding: 20px; }
        .section-block { background: white; border: 1px solid #dee2e6; border-radius: 8px; margin-bottom: 25px; overflow: hidden; }
        .section-header { background: #343a40; color: white; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
        .section-header h3 { margin: 0; font-size: 1rem; }
        .section-header .count { background: #dc3545; color: white; border-radius: 12px; padding: 2px 10px; font-size: 0.8rem; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f3f5; padding: 10px 15px; text-align: left; font-size: 0.85rem; border-bottom: 2px solid #dee2e6; }
        td { padding: 10px 15px; border-bottom: 1px solid #f1f1f1; font-size: 0.85rem; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f8f9fa; }
        .btn { padding: 5px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.8rem; text-decoration: none; display: inline-block; }
        .btn-restore { background: #28a745; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-restore:hover { background: #218838; }
        .btn-delete:hover { background: #c82333; }
        .empty-state { padding: 20px; text-align: center; color: #aaa; font-style: italic; }
        .thumbnail { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .deleted-time { color: #999; font-size: 0.75rem; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 0.75rem; background: #e9ecef; color: #495057; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-bar">
        <div>
            <h1 style="margin:0; font-size: 1.5rem;">🗑️ Recycle Bin</h1>
            <?php if ($section_id): ?>
                <small style="color:#666;">Section ID: <?= $section_id ?></small>
            <?php endif; ?>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="edit_section.php?section_id=<?= $section_id ?>" class="btn" style="background:#007bff; color:white;">← Back to Editor</a>
            <a href="recycle_bin.php?section_id=<?= $section_id ?>&empty_trash=1"
               onclick="return confirm('Permanently delete ALL trashed items? This cannot be undone.')"
               class="btn btn-delete">🗑 Empty Trash</a>
        </div>
    </div>

    <?php foreach ($trashed as $group):
        $result = fetchTrashed($conn, $group['table'], $group['col'], $group['extra'], $group['where']);
        $count = $result ? $result->num_rows : 0;
    ?>
    <div class="section-block">
        <div class="section-header">
            <h3><?= $group['label'] ?></h3>
            <span class="count"><?= $count ?> item<?= $count !== 1 ? 's' : '' ?></span>
        </div>

        <?php if ($count === 0): ?>
            <div class="empty-state">No deleted items</div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name / Title</th>
                    <?php if ($group['extra']): ?>
                        <th>Preview / Extra</th>
                    <?php endif; ?>
                    <th>Deleted At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row[$group['col']] ?? '—') ?></td>
                    <?php if ($group['extra']): ?>
                    <td>
                        <?php
                        $extraVal = $row[$group['extra']] ?? '';
                        $imageExtensions = ['jpg','jpeg','png','gif','webp','svg'];
                        $ext = strtolower(pathinfo($extraVal, PATHINFO_EXTENSION));
                        if (in_array($ext, $imageExtensions) && !empty($extraVal)):
                        ?>
                            <img src="../uploads/<?= htmlspecialchars($extraVal) ?>" class="thumbnail" alt="preview">
                        <?php elseif (!empty($extraVal)): ?>
                            <span class="badge"><?= htmlspecialchars($extraVal) ?></span>
                        <?php else: ?>
                            <span style="color:#ccc;">—</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <td class="deleted-time"><?= $row['deleted_at'] ?></td>
                    <td>
                        <a href="recycle_bin.php?section_id=<?= $section_id ?>&restore=1&table=<?= $group['table'] ?>&id=<?= $row['id'] ?>"
                           class="btn btn-restore">↩ Restore</a>
                        <a href="recycle_bin.php?section_id=<?= $section_id ?>&permanent_delete=1&table=<?= $group['table'] ?>&id=<?= $row['id'] ?>"
                           onclick="return confirm('Permanently delete this item? This cannot be undone.')"
                           class="btn btn-delete">✕ Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
</body>
</html>
<?php include 'footer.php'; ?>