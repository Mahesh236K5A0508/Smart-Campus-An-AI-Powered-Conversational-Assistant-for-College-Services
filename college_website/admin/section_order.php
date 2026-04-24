<?php
include '../includes/db.php';

$id  = (int)($_GET['id'] ?? 0);
$dir = $_GET['dir'] ?? '';

if (!$id || !in_array($dir, ['up', 'down'])) {
    die('Invalid request');
}

/* ================= CURRENT SECTION ================= */
$current = $conn->query("
    SELECT id, page_id, section_order
    FROM page_sections
    WHERE id = $id
")->fetch_assoc();

if (!$current) {
    die('Section not found');
}

$page_id = $current['page_id'];
$order   = $current['section_order'];

/* ================= FIND TARGET SECTION ================= */
if ($dir === 'up') {
    $target = $conn->query("
        SELECT id, section_order
        FROM page_sections
        WHERE page_id = $page_id
          AND section_order < $order
        ORDER BY section_order DESC
        LIMIT 1
    ")->fetch_assoc();
} else {
    $target = $conn->query("
        SELECT id, section_order
        FROM page_sections
        WHERE page_id = $page_id
          AND section_order > $order
        ORDER BY section_order ASC
        LIMIT 1
    ")->fetch_assoc();
}

/* ================= IF NO MOVE POSSIBLE ================= */
if (!$target) {
    header("Location: page_builder.php");
    exit;
}

/* ================= SWAP ORDERS ================= */
$conn->query("
    UPDATE page_sections
    SET section_order = {$target['section_order']}
    WHERE id = {$current['id']}
");

$conn->query("
    UPDATE page_sections
    SET section_order = $order
    WHERE id = {$target['id']}
");

/* ================= BACK TO BUILDER ================= */
header("Location: page_builder.php");
exit;
