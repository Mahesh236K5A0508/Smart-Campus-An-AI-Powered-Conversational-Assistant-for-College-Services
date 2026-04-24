<?php
include '../includes/db.php';

$section_id = (int)($_POST['id'] ?? 0);
$order = (int)($_POST['order'] ?? 0);

if ($section_id && $order) {
    $stmt = $conn->prepare("UPDATE page_sections SET section_order=? WHERE id=?");
    $stmt->bind_param("ii", $order, $section_id);
    $stmt->execute();
    echo "Order updated!";
} else {
    echo "Invalid data";
}
?>
