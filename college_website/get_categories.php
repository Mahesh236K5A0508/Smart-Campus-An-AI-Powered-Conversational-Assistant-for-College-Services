<?php
include 'includes/db.php';
header('Content-Type: application/json');

$section_id = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;

if ($section_id <= 0) {
    echo json_encode(['success' => false, 'categories' => []]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, category_name, category_type, dropdown_options 
     FROM grievance_categories 
     WHERE page_section_id = ?
     ORDER BY sort_order ASC, id ASC"
);

if (!$stmt) {
    echo json_encode(['success' => false, 'categories' => [], 'error' => $conn->error]);
    exit;
}

$stmt->bind_param("i", $section_id);
$stmt->execute();
$stmt->bind_result($id, $category_name, $category_type, $dropdown_options);

$categories = [];
while ($stmt->fetch()) {
    $categories[] = [
        'id'               => (int) $id,
        'category_name'    => $category_name,
        'category_type'    => $category_type,
        'dropdown_options' => $dropdown_options ?? '',
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'categories' => $categories]);
exit;
?>