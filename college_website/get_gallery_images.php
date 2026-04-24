<?php
// get_gallery_images.php
include 'includes/db.php';

header('Content-Type: application/json');

if (isset($_GET['section_id'])) {
    $section_id = (int)$_GET['section_id'];
    
    // Get images for the specified section
    $images_query = $conn->query("SELECT * FROM section_images WHERE page_section_id = $section_id ORDER BY id ASC");
    
    $images = [];
    while ($image = $images_query->fetch_assoc()) {
        $images[] = [
            'id' => $image['id'],
            'image' => $image['image'],
            'name' => $image['name'] ?? 'Image',
            'title' => $image['title'] ?? '',
            'department' => $image['department'] ?? 'ALL'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'images' => $images
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Section ID not provided'
    ]);
}
?>