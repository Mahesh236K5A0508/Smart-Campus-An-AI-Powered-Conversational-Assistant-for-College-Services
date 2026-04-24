<?php
if (!isset($sections) || empty($sections)) {
    return;
}

foreach ($sections as $section) {

    // Common variables available to section files
    $section_id    = $section['id'];
    $section_type  = $section['type'];     // hero, table_data, pdf_list etc
    $section_title = $section['title'] ?? '';
    $section_data  = $section['content'];  // JSON / array
    $section_style = $section['style'] ?? ''; // optional (dark, accent, etc)

    echo '<section class="section section-' . htmlspecialchars($section_type) . ' ' . htmlspecialchars($section_style) . '">';

    switch ($section_type) {

        case 'hero':
            include __DIR__ . '/../sections/hero.php';
            break;

        case 'notice_list':
            include __DIR__ . '/../sections/notice_list.php';
            break;

        case 'card_grid':
            include __DIR__ . '/../sections/card_grid.php';
            break;

        case 'table_data':
            include __DIR__ . '/../sections/table.php';
            break;

        case 'pdf_list':
            include __DIR__ . '/../sections/pdf.php';
            break;

        case 'image_gallery':
            include __DIR__ . '/../sections/gallery.php';
            break;

        case 'text_block':
            include __DIR__ . '/../sections/text.php';
            break;

        default:
            echo "<p style='color:red'>Unknown section type: {$section_type}</p>";
    }

    echo '</section>';
}
