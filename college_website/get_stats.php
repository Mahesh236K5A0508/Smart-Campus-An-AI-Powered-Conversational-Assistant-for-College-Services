<?php
require_once __DIR__ . "/includes/db.php";
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$section_id = (int)($_GET['section_id'] ?? 0);

if (empty($section_id)) {
    echo json_encode(['success' => false, 'message' => 'Section ID required']);
    exit;
}

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $conn->connect_error]);
    exit;
}

// Get section info including navigation AND filter_department
$section_data = $conn->query("
    SELECT ps.id, ps.description, ps.navigation_path, ps.navigation_title, ps.filter_department, st.type_key
    FROM page_sections ps 
    JOIN section_types st ON ps.section_type_id = st.id 
    WHERE ps.id = $section_id
")->fetch_assoc();

if (!$section_data) {
    echo json_encode(['success' => false, 'message' => 'Section not found']);
    exit;
}

// Get stats rows
$stats_raw = $conn->query("
    SELECT label, value, suffix 
    FROM section_stats 
    WHERE page_section_id = $section_id 
    AND deleted_at IS NULL
    ORDER BY sort_order ASC, id ASC
");

$stats = [];
while ($row = $stats_raw->fetch_assoc()) {
    $stats[] = [
        'label'  => $row['label'],
        'value'  => (int)$row['value'],
        'suffix' => $row['suffix'] ?? ''
    ];
}

// =====================================================
// Find navigation — check BOTH the stats section row
// AND the section_cards row that links to this section
// =====================================================
$navigation_info = null;

// METHOD 1: Check navigation_path on the stats section itself
$nav_path       = $section_data['navigation_path']   ?? '';
$nav_title      = $section_data['navigation_title']  ?? 'View Gallery';
$filter_dept    = $section_data['filter_department'] ?? '';

// METHOD 2: If stats section has no nav path,
// find it from the card that points to this stats section
if (empty($nav_path)) {
    $card_nav = $conn->query("
        SELECT navigation_path, navigation_title 
        FROM section_cards 
        WHERE navigation_path LIKE '%:$section_id'
        AND deleted_at IS NULL
        LIMIT 1
    ");
    if ($card_nav && $card_nav->num_rows > 0) {
        $card_data = $card_nav->fetch_assoc();
        $page_id_query = $conn->query("
            SELECT page_id FROM page_sections WHERE id = $section_id
        ");
        if ($page_id_query && $page_id_query->num_rows > 0) {
            $page_id = $page_id_query->fetch_assoc()['page_id'];
            $gallery_query = $conn->query("
                SELECT ps.id, ps.title
                FROM page_sections ps
                JOIN section_types st ON ps.section_type_id = st.id
                WHERE ps.page_id = $page_id
                AND st.type_key = 'image_gallery'
                AND ps.deleted_at IS NULL
                LIMIT 1
            ");
            if ($gallery_query && $gallery_query->num_rows > 0) {
                $gallery    = $gallery_query->fetch_assoc();
                $nav_path   = 'section:image_gallery:' . $gallery['id'];
                $nav_title  = 'View Gallery';
            }
        }
    }
}

// Now resolve the navigation path to a URL
if (!empty($nav_path)) {
    $nav_parts = explode(':', $nav_path);
    if (count($nav_parts) >= 3) {
        $target_id = (int)$nav_parts[2];

        $type_check = $conn->query("
            SELECT st.type_key 
            FROM page_sections ps 
            JOIN section_types st ON ps.section_type_id = st.id 
            WHERE ps.id = $target_id
        ");

        if ($type_check && $type_check->num_rows > 0) {
            $target_type = $type_check->fetch_assoc()['type_key'];

            if ($target_type === 'image_gallery') {
                $slug_result = $conn->query("
                    SELECT p.slug 
                    FROM pages p 
                    JOIN page_sections ps ON p.id = ps.page_id 
                    WHERE ps.id = $target_id
                ");

                if ($slug_result && $slug_result->num_rows > 0) {
                    $target_slug = $slug_result->fetch_assoc()['slug'];
                    $navigation_info = [
                        'section_id'        => $target_id,
                        'title'             => $nav_title ?: 'View Gallery',
                        'url'               => 'page.php?slug=' . $target_slug . '#section-' . $target_id,
                        'filter_department' => $filter_dept   // ← THE MISSING PIECE
                    ];
                }
            }
        }
    }
}

echo json_encode([
    'success'     => true,
    'stats'       => $stats,
    'description' => $section_data['description'] ?? '',
    'navigation'  => $navigation_info
]);