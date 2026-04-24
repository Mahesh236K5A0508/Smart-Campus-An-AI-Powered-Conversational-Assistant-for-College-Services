<!-- delete.php -->

<?php
include '../includes/db.php';

$section_id = (int)($_GET['id'] ?? 0);

if (!$section_id) {
    header("Location: page_builder.php");
    exit;
}

/* 🔍 Get page_id */
$res = $conn->query("
    SELECT page_id
    FROM page_sections
    WHERE id = $section_id
");
$row = $res->fetch_assoc();
$page_id = $row['page_id'] ?? 0;

/* 🗑 Delete section */
$conn->query("UPDATE page_sections SET deleted_at = NOW() WHERE id = $section_id");/* ✅ Redirect back to SAME PAGE + SCROLL TO SECTIONS */
if ($page_id) {
    header("Location: page_builder.php?page_id=$page_id#sections");
} else {
    header("Location: page_builder.php#sections");
}
exit;
