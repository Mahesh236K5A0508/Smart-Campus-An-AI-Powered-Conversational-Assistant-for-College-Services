<?php
include '../includes/db.php';

$section_id = (int)($_POST['section_id'] ?? 0);
$new_order  = (int)($_POST['new_order'] ?? 0);

if (!$section_id || $new_order < 1) {
    die("Invalid request");
}

/* ===== CURRENT SECTION ===== */
$current = $conn->query("
    SELECT id, page_id, section_order
    FROM page_sections
    WHERE id = $section_id
")->fetch_assoc();

if (!$current) {
    die("Section not found");
}

$page_id   = (int)$current['page_id'];
$old_order = (int)$current['section_order'];

/* ===== SHIFT OTHER SECTIONS ===== */
if ($new_order > $old_order) {
    // Move DOWN
    $conn->query("
        UPDATE page_sections
        SET section_order = section_order - 1
        WHERE page_id = $page_id
          AND section_order > $old_order
          AND section_order <= $new_order
    ");
} elseif ($new_order < $old_order) {
    // Move UP
    $conn->query("
        UPDATE page_sections
        SET section_order = section_order + 1
        WHERE page_id = $page_id
          AND section_order < $old_order
          AND section_order >= $new_order
    ");
}

/* ===== SET NEW ORDER ===== */
$conn->query("
    UPDATE page_sections
    SET section_order = $new_order
    WHERE id = $section_id
");

/* ===== REDIRECT BACK ===== */
header("Location: page_builder.php?page_id=$page_id#sections");
exit;
