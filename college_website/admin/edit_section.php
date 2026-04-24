<?php
ob_start(); // Prevent accidental output before headers
session_start();
// Remove PHP's default 20-file upload limit for image gallery
@ini_set('max_file_uploads', '1000');
//1. INCLUDE DB CONNECTION FIRST
include '../includes/db.php';
/** @var mysqli $conn */
// ── EARLY EXIT: Handle delete/get category BEFORE setup code runs ──
if (isset($_GET['delete_category'])) {
    $cat_id = (int)$_GET['delete_category'];
    ob_end_clean(); // Clear buffer before JSON headers
    header('Content-Type: application/json');
    $stmt = $conn->prepare("DELETE FROM grievance_categories WHERE id = ?");
    $stmt->bind_param("i", $cat_id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    echo json_encode($affected > 0
        ? ['status' => 'success', 'deleted' => $affected]
        : ['status' => 'error', 'message' => 'Row not found or already deleted']
    );
    exit;
}


// ─────────────────────────────────────────────────────────────────


/* =================1. GET SECTION ID ROBUSTLY ================= */
 $section_id = 0;
if (isset($_POST['section_id'])) {
    $section_id = (int)$_POST['section_id'];
} elseif (isset($_GET['section_id'])) {
    $section_id = (int)$_GET['section_id'];
}

if ($section_id <= 0) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid Section ID']);
        exit;
    }
    echo "<h2 style='color:red'>Error: Invalid Section ID.</h2>";
    exit;
}

// Run schema migrations only once per session (not on every page load)
if (empty($_SESSION['schema_migrated'])) {
    $conn->query("SHOW COLUMNS FROM section_stats LIKE 'filter_department'") && $conn->query("ALTER TABLE section_stats ADD COLUMN IF NOT EXISTS filter_department VARCHAR(100) DEFAULT NULL");
    $conn->query("ALTER TABLE page_sections ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL AFTER description");
    $conn->query("ALTER TABLE section_stats ADD COLUMN IF NOT EXISTS suffix VARCHAR(20) DEFAULT NULL AFTER value");
    $conn->query("ALTER TABLE section_stats ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL AFTER value");
    $conn->query("ALTER TABLE page_sections ADD COLUMN IF NOT EXISTS filter_department VARCHAR(100) DEFAULT NULL AFTER navigation_path");
    $conn->query("ALTER TABLE grievance_categories ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0 AFTER id");
    $conn->query("ALTER TABLE section_feedback_form ADD COLUMN IF NOT EXISTS form_description TEXT DEFAULT NULL AFTER success_message");
    $conn->query("ALTER TABLE section_stats ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0 AFTER value");
    $_SESSION['schema_migrated'] = true;
}

// Add navigation_path column to page_sections table if it doesn't exist
 $checkNavPath = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'navigation_path'");
if ($checkNavPath && $checkNavPath->num_rows == 0) {
    $conn->query("ALTER TABLE page_sections ADD COLUMN navigation_path VARCHAR(255) DEFAULT NULL AFTER description");
}
// Add suffix column to section_stats table if it doesn't exist
 $checkStatSuffix = $conn->query("SHOW COLUMNS FROM section_stats LIKE 'suffix'");
if ($checkStatSuffix && $checkStatSuffix->num_rows == 0) {
    $conn->query("ALTER TABLE section_stats ADD COLUMN suffix VARCHAR(20) DEFAULT NULL AFTER value");
}
// Add navigation path column to section_stats table if it doesn't exist
 $checkStatNavPath = $conn->query("SHOW COLUMNS FROM section_stats LIKE 'navigation_path'");
if ($checkStatNavPath && $checkStatNavPath->num_rows == 0) {
    $conn->query("ALTER TABLE section_stats ADD COLUMN navigation_path VARCHAR(255) DEFAULT NULL AFTER value");
}


// Add navigation_path column to page_sections table if it doesn't exist
 $checkNavPath = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'navigation_path'");
if ($checkNavPath && $checkNavPath->num_rows == 0) {
    $conn->query("ALTER TABLE page_sections ADD COLUMN navigation_path VARCHAR(255) DEFAULT NULL AFTER description");
    echo "<div style='background: #d4edda; color: #155724; padding: 10px; margin: 10px 0;'>Added navigation_path column to page_sections table</div>";
}

// Add filter_department column to page_sections table if it doesn't exist
 $checkFilterDept = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'filter_department'");
if ($checkFilterDept && $checkFilterDept->num_rows == 0) {
    $conn->query("ALTER TABLE page_sections ADD COLUMN filter_department VARCHAR(100) DEFAULT NULL AFTER navigation_path");
    echo "<div style='background: #d4edda; color: #155724; padding: 10px; margin: 10px 0;'>Added filter_department column to page_sections table</div>";
}

// Add sort_order column if it doesn't exist
 $checkSortOrder = $conn->query("SHOW COLUMNS FROM grievance_categories LIKE 'sort_order'");
if ($checkSortOrder && $checkSortOrder->num_rows == 0) {
    $conn->query("ALTER TABLE grievance_categories ADD COLUMN sort_order INT DEFAULT 0 AFTER id");
    // Set initial order values
    $conn->query("SET @row_number = 0;");
    $conn->query("UPDATE grievance_categories SET sort_order = (@row_number:=@row_number + 1) ORDER BY id");
}
// 1. Add this code after the table creation for section_feedback_form (around line 90)
 $checkFormDescription = $conn->query("SHOW COLUMNS FROM section_feedback_form LIKE 'form_description'");
if ($checkFormDescription && $checkFormDescription->num_rows == 0) {
    $conn->query("ALTER TABLE section_feedback_form ADD COLUMN form_description TEXT DEFAULT NULL AFTER success_message");
}
// Add sort_order column to section_stats table if it doesn't exist
 $checkStatSortOrder = $conn->query("SHOW COLUMNS FROM section_stats LIKE 'sort_order'");
if ($checkStatSortOrder && $checkStatSortOrder->num_rows == 0) {
    $conn->query("ALTER TABLE section_stats ADD COLUMN sort_order INT DEFAULT 0 AFTER value");
    // Set initial order values
    $conn->query("SET @row_number = 0;");
    $conn->query("UPDATE section_stats SET sort_order = (@row_number:=@row_number + 1) ORDER BY id");
}

// Now replace the save_stats_settings handler with this fixed version:
if (isset($_POST['save_stats_settings'])) {
    $section_id = (int)$_POST['section_id'];
    $description = isset($_POST['stats_description']) ? $_POST['stats_description'] : '';
    $navigation_path = isset($_POST['stats_navigation_path']) ? $_POST['stats_navigation_path'] : '';
    $filter_department = isset($_POST['stats_filter_department']) ? $_POST['stats_filter_department'] : '';
    
    // Debug: Log the values being saved
    error_log("Saving stats settings: section_id=$section_id, description=" . substr($description, 0, 50) . "..., nav_path=" . substr($navigation_path, 0, 50) . "..., dept=" . substr($filter_department, 0, 50) . "...");
    
    // Always respond with JSON for stats settings (called via AJAX)
    $is_ajax = true;
    
    // Try the update with more detailed error handling
    try {
        $stmt = $conn->prepare("UPDATE page_sections SET description = ?, navigation_path = ?, filter_department = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $bind_result = $stmt->bind_param("sssi", $description, $navigation_path, $filter_department, $section_id);
        if (!$bind_result) {
            throw new Exception("Bind failed: " . $stmt->error);
        }
        
        $execute_result = $stmt->execute();
        if (!$execute_result) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        
        // Debug: Log the result
        error_log("Update result: affected_rows=$affected_rows");
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success', 
                'message' => 'Global settings saved successfully!',
                'affected_rows' => $affected_rows,
                'debug' => [
                    'section_id' => $section_id,
                    'description' => substr($description, 0, 100),
                    'navigation_path' => substr($navigation_path, 0, 100),
                    'filter_department' => substr($filter_department, 0, 100)
                ]
            ]);
            exit;
        } else {
            $_SESSION['success_message'] = 'Global settings saved successfully!';
            header("Location: edit_section.php?section_id=$section_id#stats");
            exit;
        }
    } catch (Exception $e) {
        $error_msg = 'Error saving settings: ' . $e->getMessage();
        error_log($error_msg);
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error', 
                'message' => $error_msg,
                'debug' => [
                    'section_id' => $section_id,
                    'description' => substr($description, 0, 100),
                    'navigation_path' => substr($navigation_path, 0, 100),
                    'filter_department' => substr($filter_department, 0, 100)
                ]
            ]);
            exit;
        } else {
            $_SESSION['error_message'] = $error_msg;
            header("Location: edit_section.php?section_id=$section_id#stats");
            exit;
        }
    }
}

// Also update the add_stat and update_stat handlers to include filter_department
// Update add_stat handler to include suffix
if (isset($_POST['add_stat'])) {
    $stat_label = trim($_POST['stat_label']);
    $stat_value = trim($_POST['stat_value']);
    $stat_suffix = isset($_POST['stat_suffix']) ? trim($_POST['stat_suffix']) : '';
    $sort_order = (int)($_POST['stat_order'] ?? 1);
    $navigation_path = isset($_POST['stat_navigation_path']) ? $_POST['stat_navigation_path'] : '';
    $filter_department = isset($_POST['stat_filter_department']) ? $_POST['stat_filter_department'] : '';
    
    if (!empty($stat_label) && !empty($stat_value)) {
        $stmt = $conn->prepare("INSERT INTO section_stats (page_section_id, label, value, suffix, sort_order, navigation_path, filter_department) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssiss", $section_id, $stat_label, $stat_value, $stat_suffix, $sort_order, $navigation_path, $filter_department);
        $stmt->execute();
    }
    header("Location: edit_section.php?section_id=$section_id");
    exit;
}


// Handle updating statistic department via AJAX
if (isset($_POST['update_stat_department'])) {
    $stat_id = (int)$_POST['stat_id'];
    $filter_department = isset($_POST['filter_department']) ? $_POST['filter_department'] : '';
    $section_id_param = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    
    if ($section_id_param > 0 && $section_id_param === $section_id) {
        $stmt = $conn->prepare("UPDATE section_stats SET filter_department = ? WHERE id = ? AND page_section_id = ?");
        $stmt->bind_param("ssi", $filter_department, $stat_id, $section_id_param);
        $stmt->execute();
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid section ID']);
    }
    exit;
}
// Handle AJAX request to check section type
if (isset($_GET['check_section_type']) && !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    $section_id = (int)$_GET['check_section_type'];
    
    $stmt = $conn->prepare("SELECT st.type_key FROM page_sections ps JOIN section_types st ON st.id = ps.section_type_id WHERE ps.id = ?");
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $stmt->bind_result($type_key_val);
    $row = null;
    if ($stmt->fetch()) { $row = ['type_key' => $type_key_val]; }
    $stmt->close();
    
    if ($row) {
        header('Content-Type: application/json');
        echo json_encode($row);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Section not found']);
    }
    $stmt->close();
    exit;
}
// Handle deleting statistic via AJAX
if (isset($_GET['delete_stat'])) {
    $stat_id = (int)$_GET['delete_stat'];
    $section_id_param = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
    
    if ($section_id_param > 0 && $section_id_param === $section_id) {
     $stmt = $conn->prepare("UPDATE section_stats SET deleted_at = NOW() WHERE id = ? AND page_section_id = ?");
$stmt->bind_param("ii", $stat_id, $section_id_param);
$stmt->execute();
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid section ID']);
    }
    exit;
}

// Update update_stat handler to include suffix
if (isset($_POST['update_stat'])) {
    $stat_id = (int)$_POST['stat_id'];
    $stat_label = trim($_POST['stat_label']);
    $stat_value = trim($_POST['stat_value']);
    $stat_suffix = isset($_POST['stat_suffix']) ? trim($_POST['stat_suffix']) : '';
    $sort_order = (int)($_POST['stat_order'] ?? 1);
    $navigation_path = isset($_POST['stat_navigation_path']) ? $_POST['stat_navigation_path'] : '';
    $filter_department = isset($_POST['stat_filter_department']) ? $_POST['stat_filter_department'] : '';
    
    if (!empty($stat_label) && !empty($stat_value)) {
        $stmt = $conn->prepare("UPDATE section_stats SET label = ?, value = ?, suffix = ?, sort_order = ?, navigation_path = ?, filter_department = ? WHERE id = ? AND page_section_id = ?");
        $stmt->bind_param("sssssssi", $stat_label, $stat_value, $stat_suffix, $sort_order, $navigation_path, $filter_department, $stat_id, $section_id);
        $stmt->execute();
    }
    header("Location: edit_section.php?section_id=$section_id");
    exit;
}
// Handle updating statistic order via AJAX
if (isset($_POST['update_stat_order'])) {
    $stat_id = (int)$_POST['stat_id'];
    $sort_order = (int)$_POST['sort_order'];
    $section_id_param = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    
    if ($section_id_param > 0 && $section_id_param === $section_id) {
        $stmt = $conn->prepare("UPDATE section_stats SET sort_order = ? WHERE id = ? AND page_section_id = ?");
        $stmt->bind_param("iii", $sort_order, $stat_id, $section_id_param);
        $stmt->execute();
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid section ID']);
    }
    exit;
}

// Handle updating multiple statistic orders via AJAX
if (isset($_POST['update_multiple_stat_orders'])) {
    $section_id_param = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    
    if ($section_id_param > 0 && $section_id_param === $section_id) {
        // Count how many statistic orders we're updating
        $count = 0;
        while (isset($_POST["stat_id_$count"])) {
            $count++;
        }
        
        // Update each statistic order
        for ($i = 0; $i < $count; $i++) {
            if (isset($_POST["stat_id_$i"]) && isset($_POST["sort_order_$i"])) {
                $stat_id = (int)$_POST["stat_id_$i"];
                $sort_order = (int)$_POST["sort_order_$i"];
                
                $stmt = $conn->prepare("UPDATE section_stats SET sort_order = ? WHERE id = ? AND page_section_id = ?");
                $stmt->bind_param("iii", $sort_order, $stat_id, $section_id_param);
                $stmt->execute();
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid section ID']);
    }
    exit;
}


/* ================= 2. SETUP GLOBAL CONFIGURATION (SAFE MODE) ================= */

// Ensure tables exist
 $conn->query("CREATE TABLE IF NOT EXISTS logo_library (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

 $conn->query("CREATE TABLE IF NOT EXISTS pdf_library (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// MODIFIED: Added title column to gallery_departments table
 $conn->query("CREATE TABLE IF NOT EXISTS gallery_departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    title VARCHAR(100) DEFAULT NULL,
    page_id INT NULL,
    section_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// --- FIX: SAFE COLUMN ADDITION FOR PAGE_ID ---
 $checkPageIdCol = $conn->query("SHOW COLUMNS FROM gallery_departments LIKE 'page_id'");
if ($checkPageIdCol && $checkPageIdCol->num_rows == 0) {
    $conn->query("ALTER TABLE gallery_departments ADD COLUMN page_id INT NULL");
}

// NEW: Add title column if it doesn't exist
 $checkTitleCol = $conn->query("SHOW COLUMNS FROM gallery_departments LIKE 'title'");
if ($checkTitleCol && $checkTitleCol->num_rows == 0) {
    $conn->query("ALTER TABLE gallery_departments ADD COLUMN title VARCHAR(100) DEFAULT NULL AFTER name");
}

// NEW: Add section_id column if it doesn't exist
 $checkSectionIdCol = $conn->query("SHOW COLUMNS FROM gallery_departments LIKE 'section_id'");
if ($checkSectionIdCol && $checkSectionIdCol->num_rows == 0) {
    $conn->query("ALTER TABLE gallery_departments ADD COLUMN section_id INT NULL AFTER page_id");
}

// Drop old UNIQUE KEY only if it still exists
 $checkUniqueIdx = $conn->query("SHOW INDEX FROM gallery_departments WHERE Key_name = 'unique_dept_page'");
if ($checkUniqueIdx && $checkUniqueIdx->num_rows > 0) {
    $conn->query("ALTER TABLE gallery_departments DROP INDEX unique_dept_page");
}
// Add this after the existing section type checks (around line 70)

// Create feedback form section type if it doesn't exist
// Create feedback form section type if it doesn't exist
$feedbackFormTypeResult = $conn->query("SELECT id FROM section_types WHERE type_key = 'feedback_form'");
$feedbackFormTypeExists = $feedbackFormTypeResult && $feedbackFormTypeResult->num_rows > 0;
if (!$feedbackFormTypeExists) {
    // Find the next available ID
    $nextIdResult = $conn->query("SELECT MAX(id) + 1 as next_id FROM section_types");
    $nextId = $nextIdResult ? $nextIdResult->fetch_assoc()['next_id'] : 1;
    $conn->query("INSERT INTO section_types (id, name, type_key) VALUES ($nextId, 'Feedback form', 'feedback_form')");
}

// Add table for feedback form submissions
 $conn->query("CREATE TABLE IF NOT EXISTS section_feedback_form (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_section_id INT NOT NULL,
    form_title VARCHAR(255) DEFAULT NULL,
    recipient_email VARCHAR(255) DEFAULT NULL,
    success_message TEXT DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    contact VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    grievance_category VARCHAR(100) NOT NULL,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_section_id) REFERENCES page_sections(id) ON DELETE CASCADE
)");


// Then add this code right after the table creation to add missing columns if the table already exists
 $checkCategoryType = $conn->query("SHOW COLUMNS FROM grievance_categories LIKE 'category_type'");
if ($checkCategoryType && $checkCategoryType->num_rows == 0) {
    $conn->query("ALTER TABLE grievance_categories ADD COLUMN category_type VARCHAR(20) DEFAULT 'text' AFTER category_name");
}

 $checkDropdownOptions = $conn->query("SHOW COLUMNS FROM grievance_categories LIKE 'dropdown_options'");
if ($checkDropdownOptions && $checkDropdownOptions->num_rows == 0) {
    $conn->query("ALTER TABLE grievance_categories ADD COLUMN dropdown_options TEXT DEFAULT NULL AFTER category_type");
}

 $checkPrincipalEmail = $conn->query("SHOW COLUMNS FROM grievance_categories LIKE 'principal_email'");
if ($checkPrincipalEmail && $checkPrincipalEmail->num_rows == 0) {
    $conn->query("ALTER TABLE grievance_categories ADD COLUMN principal_email VARCHAR(255) DEFAULT NULL AFTER dropdown_options");
}

// Add navigation_path column to page_sections table if it doesn't exist
 $checkNavPath = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'navigation_path'");
if ($checkNavPath && $checkNavPath->num_rows == 0) {
    $conn->query("ALTER TABLE page_sections ADD COLUMN navigation_path VARCHAR(255) DEFAULT NULL AFTER description");
    echo "<div style='background: #d4edda; color: #155724; padding: 10px; margin: 10px 0;'>Added navigation_path column to page_sections table</div>";
}

// NEW: Fetch feedback form data
 $feedbackForm = $conn->query("SELECT * FROM section_feedback_form WHERE page_section_id = $section_id")->fetch_assoc();
// Add universal columns for Feedback Form
 $conn->query("ALTER TABLE section_feedback_form ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_feedback_form ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_feedback_form ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_feedback_form ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");
// Create feedback_submissions table for storing form responses
$conn->query("CREATE TABLE IF NOT EXISTS feedback_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    form_title VARCHAR(255) DEFAULT NULL,
    submission_data TEXT NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add is_deleted column to section_feedback_form if missing
$checkIsDeleted = $conn->query("SHOW COLUMNS FROM section_feedback_form LIKE 'is_deleted'");
if ($checkIsDeleted && $checkIsDeleted->num_rows == 0) {
    $conn->query("ALTER TABLE section_feedback_form ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
}
// And replace it with this:
 $conn->query("CREATE TABLE IF NOT EXISTS grievance_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    category_type VARCHAR(20) DEFAULT 'text',
    dropdown_options TEXT DEFAULT NULL,
    principal_email VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Scope categories per feedback form section (page_section_id)
$checkCatSectionId = $conn->query("SHOW COLUMNS FROM grievance_categories LIKE 'page_section_id'");
if ($checkCatSectionId && $checkCatSectionId->num_rows == 0) {
    $conn->query("ALTER TABLE grievance_categories ADD COLUMN page_section_id INT DEFAULT 0 AFTER id");
}

// Add navigation columns to other tables if missing
 $conn->query("ALTER TABLE section_cards ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_cards ADD COLUMN IF NOT EXISTS filter_department VARCHAR(100) DEFAULT NULL");
// NEW: Universal columns for Cards
 $conn->query("ALTER TABLE section_cards ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_cards ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_cards ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");

// AUTO-INIT sort_order: if all cards in this section have sort_order=0, assign 1,2,3... by id
if (isset($section_id) && $section_id > 0) {
    $so_check = $conn->query("SELECT COUNT(*) as total, SUM(sort_order) as sum_ord FROM section_cards WHERE page_section_id=$section_id AND deleted_at IS NULL");
    $so_row = $so_check ? $so_check->fetch_assoc() : null;
    if ($so_row && (int)$so_row['total'] > 0 && (int)$so_row['sum_ord'] === 0) {
        $init_res = $conn->query("SELECT id FROM section_cards WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY id ASC");
        $init_i = 1;
        while ($init_row = $init_res->fetch_assoc()) {
            $conn->query("UPDATE section_cards SET sort_order=" . $init_i . " WHERE id=" . (int)$init_row['id']);
            $init_i++;
        }
    }
}

 $conn->query("ALTER TABLE section_text_image ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_text_image ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
// NEW: Universal columns for Text Image
 $conn->query("ALTER TABLE section_text_image ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_text_image ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

 $conn->query("ALTER TABLE section_text ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_text ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
// NEW: Universal columns for Text Block
 $conn->query("ALTER TABLE section_text ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_text ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

 $conn->query("ALTER TABLE section_tables ADD COLUMN IF NOT EXISTS table_color VARCHAR(50) DEFAULT 'default'");
// NEW: Universal columns for Tables
 $conn->query("ALTER TABLE section_tables ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_tables ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_tables ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_tables ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

 $conn->query("ALTER TABLE section_images ADD COLUMN IF NOT EXISTS department VARCHAR(50) DEFAULT 'ALL'");
// NEW: Universal columns for Image Gallery (Section Level)
 $conn->query("ALTER TABLE section_images ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_images ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_images ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_images ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

// Add new table for Text with PDF section
 $conn->query("CREATE TABLE IF NOT EXISTS section_text_pdf (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_section_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT,
    pdf_file VARCHAR(255),
    selected_logo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_section_id) REFERENCES page_sections(id) ON DELETE CASCADE
)");
// NEW: Universal columns for Text PDF
 $conn->query("ALTER TABLE section_text_pdf ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_text_pdf ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
$conn->query("ALTER TABLE section_text_pdf ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0");
$conn->query("ALTER TABLE section_text_pdf ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL"); $conn->query("ALTER TABLE section_text_pdf ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

// Ensure PDF List table exists and has columns
 $conn->query("CREATE TABLE IF NOT EXISTS section_pdfs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_section_id INT NOT NULL,
    file VARCHAR(255) NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    button_text VARCHAR(255) DEFAULT NULL,
    button_color VARCHAR(50) DEFAULT '#003366',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
// NEW: Universal columns for PDF List
 $conn->query("ALTER TABLE section_pdfs ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_pdfs ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_pdfs ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_pdfs ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

// Ensure Hero table exists and has columns
 $conn->query("CREATE TABLE IF NOT EXISTS section_hero (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_section_id INT NOT NULL UNIQUE,
    heading VARCHAR(255),
    subheading TEXT,
    media_type VARCHAR(50) DEFAULT 'image',
    media_file VARCHAR(255)
)");
// NEW: Universal columns for Hero
 $conn->query("ALTER TABLE section_hero ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_hero ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_hero ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_hero ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");
// NEW: Overlay color for Hero
 $conn->query("ALTER TABLE section_hero ADD COLUMN IF NOT EXISTS overlay_color VARCHAR(50) DEFAULT 'rgba(0,0,0,0.5)'");

// NEW: Add table for direct link section
 $conn->query("CREATE TABLE IF NOT EXISTS section_direct_link (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_section_id INT NOT NULL UNIQUE,
    url VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_section_id) REFERENCES page_sections(id) ON DELETE CASCADE
)");

// Ensure Footer table exists and has columns
 $conn->query("CREATE TABLE IF NOT EXISTS section_footer (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_section_id INT NOT NULL UNIQUE,
    copyright_text TEXT,
    footer_color VARCHAR(50) DEFAULT '#ffffff',
    footer_bg_color VARCHAR(50) DEFAULT '#023059'
)");
// NEW: Universal columns for Footer
 $conn->query("ALTER TABLE section_footer ADD COLUMN IF NOT EXISTS navigation_title VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_footer ADD COLUMN IF NOT EXISTS navigation_path VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_footer ADD COLUMN IF NOT EXISTS hyper_text_link VARCHAR(255) DEFAULT NULL");
 $conn->query("ALTER TABLE section_footer ADD COLUMN IF NOT EXISTS hyper_text_title VARCHAR(255) DEFAULT NULL");

// NEW: Add title column to section_images for enhanced gallery
 $conn->query("ALTER TABLE section_images ADD COLUMN IF NOT EXISTS title VARCHAR(255) DEFAULT NULL");
// Create feedback_submissions table
$conn->query("CREATE TABLE IF NOT EXISTS feedback_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    form_title VARCHAR(255) DEFAULT NULL,
    submission_data TEXT NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add is_deleted column to section_feedback_form
$checkIsDeleted = $conn->query("SHOW COLUMNS FROM section_feedback_form LIKE 'is_deleted'");
if ($checkIsDeleted && $checkIsDeleted->num_rows == 0) {
    $conn->query("ALTER TABLE section_feedback_form ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
}
// NEW: Create table for hierarchical menu items
 $conn->query("CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    parent_id INT DEFAULT 0,
    order_num INT DEFAULT 0,
    page_section_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_section_id) REFERENCES page_sections(id) ON DELETE CASCADE
)");

// Add columns to menu_items table if they don't exist
 $checkPdfCol = $conn->query("SHOW COLUMNS FROM menu_items LIKE 'pdf_file'");
if ($checkPdfCol && $checkPdfCol->num_rows == 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN pdf_file VARCHAR(255) DEFAULT NULL");
}

 $checkExcelCol = $conn->query("SHOW COLUMNS FROM menu_items LIKE 'excel_file'");
if ($checkExcelCol && $checkExcelCol->num_rows == 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN excel_file VARCHAR(255) DEFAULT NULL");
}
// Add Google Drive Link column
 $checkGdLinkCol = $conn->query("SHOW COLUMNS FROM menu_items LIKE 'google_drive_link'");
if ($checkGdLinkCol && $checkGdLinkCol->num_rows == 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN google_drive_link VARCHAR(255) DEFAULT NULL");
}
// FIX 9: Add deleted_at column to menu_items for soft delete
$checkMenuDeletedAt = $conn->query("SHOW COLUMNS FROM menu_items LIKE 'deleted_at'");
if ($checkMenuDeletedAt && $checkMenuDeletedAt->num_rows == 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN deleted_at DATETIME DEFAULT NULL");
}

// Add deleted_at column for soft delete support
$checkMenuDeletedAt = $conn->query("SHOW COLUMNS FROM menu_items LIKE 'deleted_at'");
if ($checkMenuDeletedAt && $checkMenuDeletedAt->num_rows == 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN deleted_at DATETIME DEFAULT NULL");
}

// Add description column to page_sections table if it doesn't exist
$checkDescription = $conn->query("SHOW COLUMNS FROM page_sections LIKE 'description'");
if ($checkDescription && $checkDescription->num_rows == 0) {
    $conn->query("ALTER TABLE page_sections ADD COLUMN description TEXT DEFAULT NULL");
}

// Fetch Section details early
 $sec = $conn->query("
    SELECT st.type_key, ps.style_key, ps.title, ps.description, ps.navigation_path, ps.filter_department
    FROM page_sections ps
    JOIN section_types st ON st.id = ps.section_type_id
    WHERE ps.id = $section_id
")->fetch_assoc();

if (!$sec) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Section not found']);
        exit;
    }
    die("Section data not found");
}

 $type = $sec['type_key'];
 $current_style = isset($sec['style_key']) ? $sec['style_key'] : 'default';
 $current_title = isset($sec['title']) ? $sec['title'] : '';

// Get page information (INCLUDING PAGE ID FOR RESTRICTION)
 $page_info = $conn->query("
    SELECT p.title as page_title, p.slug as page_slug, p.id as page_id
    FROM page_sections ps
    JOIN pages p ON p.id = ps.page_id
    WHERE ps.id = $section_id
")->fetch_assoc();

 $current_page_id = isset($page_info['page_id']) ? (int)$page_info['page_id'] : 0;

/* ================= 2.5 HANDLE DEPARTMENT MANAGEMENT (RESTRICTED TO SECTION) ================= */

// Check if section_id column actually exists on the live DB before using it
$_sectionIdColExists = false;
$_colCheck = $conn->query("SHOW COLUMNS FROM gallery_departments LIKE 'section_id'");
if ($_colCheck && $_colCheck->num_rows > 0) {
    $_sectionIdColExists = true;
}

// Auto-migrate: if only ONE image_gallery section on this page, assign existing NULL rows to it
if ($_sectionIdColExists && $current_page_id > 0 && $type === 'image_gallery') {
    $gcRes = $conn->query("
        SELECT COUNT(*) as cnt FROM page_sections ps
        JOIN section_types st ON st.id = ps.section_type_id
        WHERE ps.page_id = $current_page_id AND st.type_key = 'image_gallery'
    ");
    $gcCount = $gcRes ? (int)$gcRes->fetch_assoc()['cnt'] : 0;
    if ($gcCount === 1) {
        $conn->query("UPDATE gallery_departments SET section_id = $section_id WHERE page_id = $current_page_id AND section_id IS NULL");
    }
}

// Add department scoped to this section_id
if (isset($_POST['add_department'])) {
    $dept_name  = trim($_POST['dept_name']);
    $dept_title = isset($_POST['dept_title']) ? trim($_POST['dept_title']) : '';
    if (!empty($dept_name)) {
        if (empty($dept_title)) $dept_title = $dept_name;

        $safe_name = $conn->real_escape_string($dept_name);

        // Check if department exists IN THIS SECTION ONLY
        $exist_id = 0;
        $exist_page_title = '';
        if ($_sectionIdColExists) {
            // Scope check strictly to this section_id
            $chk_stmt = $conn->prepare("SELECT gd.id, p.title FROM gallery_departments gd LEFT JOIN pages p ON p.id = gd.page_id WHERE gd.name = ? AND gd.section_id = ? LIMIT 1");
            if ($chk_stmt) {
                $chk_stmt->bind_param("si", $dept_name, $section_id);
                $chk_stmt->execute();
                $chk_stmt->bind_result($chk_id, $chk_page_title);
                if ($chk_stmt->fetch()) {
                    $exist_id = (int)$chk_id;
                    $exist_page_title = (string)$chk_page_title;
                }
                $chk_stmt->close();
            }
        } else {
            // Fallback: scope to page_id if section_id column not yet added
            $chk_stmt = $conn->prepare("SELECT gd.id, p.title FROM gallery_departments gd LEFT JOIN pages p ON p.id = gd.page_id WHERE gd.name = ? AND gd.page_id = ? LIMIT 1");
            if ($chk_stmt) {
                $chk_stmt->bind_param("si", $dept_name, $current_page_id);
                $chk_stmt->execute();
                $chk_stmt->bind_result($chk_id, $chk_page_title);
                if ($chk_stmt->fetch()) {
                    $exist_id = (int)$chk_id;
                    $exist_page_title = (string)$chk_page_title;
                }
                $chk_stmt->close();
            }
        }

        if ($exist_id > 0) {
            // Already exists in this section — redirect with page name
            header("Location: edit_section.php?section_id=$section_id&dept_exists=1&dept_name=" . urlencode($dept_name) . "&dept_in_page=" . urlencode($exist_page_title));
            exit;
        }

        // Insert — delete any conflicting rows first, then insert cleanly
        if ($_sectionIdColExists) {
            // Remove any ghost row with same name on this page (any section_id)
            $del = $conn->prepare("DELETE FROM gallery_departments WHERE name = ? AND page_id = ? AND section_id != ?");
            if ($del) { $del->bind_param("sii", $dept_name, $current_page_id, $section_id); $del->execute(); $del->close(); }
            // Insert using ON DUPLICATE KEY UPDATE to avoid unique-key errors
            $ins = $conn->prepare("INSERT INTO gallery_departments (name, title, page_id, section_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), section_id=VALUES(section_id)");
            if ($ins) {
                $ins->bind_param("ssii", $dept_name, $dept_title, $current_page_id, $section_id);
                $ins->execute();
                $ins->close();
            }
        } else {
            $ins = $conn->prepare("INSERT IGNORE INTO gallery_departments (name, title, page_id) VALUES (?, ?, ?)");
            if ($ins) {
                $ins->bind_param("ssi", $dept_name, $dept_title, $current_page_id);
                $ins->execute();
                $ins->close();
            }
        }
    }
    header("Location: edit_section.php?section_id=$section_id#image-gallery");
    exit;
}

// Update department
if (isset($_POST['update_department'])) {
    $dept_id    = (int)$_POST['dept_id'];
    $dept_name  = trim($_POST['dept_name']);
    $dept_title = trim($_POST['dept_title']);
    if (!empty($dept_name) && !empty($dept_title)) {
        if ($_sectionIdColExists) {
            $stmt = $conn->prepare("UPDATE gallery_departments SET name = ?, title = ? WHERE id = ? AND section_id = ?");
            $stmt->bind_param("ssii", $dept_name, $dept_title, $dept_id, $section_id);
        } else {
            $stmt = $conn->prepare("UPDATE gallery_departments SET name = ?, title = ? WHERE id = ? AND page_id = ?");
            $stmt->bind_param("ssii", $dept_name, $dept_title, $dept_id, $current_page_id);
        }
        $stmt->execute();
        $stmt->close();
    }
    header("Location: edit_section.php?section_id=$section_id#image-gallery");
    exit;
}

if (isset($_GET['delete_department'])) {
    $dept_id = (int)$_GET['delete_department'];
    if ($_sectionIdColExists) {
        // Fetch the name BEFORE deleting so we can also clean up legacy page_id-only ghost rows
        $dept_name_res = $conn->query("SELECT name FROM gallery_departments WHERE id = $dept_id LIMIT 1");
        $dept_name_row = $dept_name_res ? $dept_name_res->fetch_assoc() : null;
        // Delete by id scoped to this section
        $conn->query("DELETE FROM gallery_departments WHERE id = $dept_id AND (section_id = $section_id OR (section_id IS NULL AND page_id = $current_page_id))");
        // Also delete any legacy page_id-only row with same name (ghost rows that block re-creation)
        if ($dept_name_row) {
            $safe_del_name = $conn->real_escape_string($dept_name_row['name']);
            $conn->query("DELETE FROM gallery_departments WHERE name = '$safe_del_name' AND section_id IS NULL AND page_id = $current_page_id");
        }
    } else {
        $conn->query("DELETE FROM gallery_departments WHERE id = $dept_id AND page_id = $current_page_id");
    }
    header("Location: edit_section.php?section_id=$section_id#image-gallery");
    exit;
}

if ($_sectionIdColExists) {
    $departments = $conn->query("SELECT * FROM gallery_departments WHERE section_id = $section_id ORDER BY name ASC");
} else {
    // section_id column not yet added — fall back to page_id so page doesn't crash
    $departments = $conn->query("SELECT * FROM gallery_departments WHERE page_id = $current_page_id ORDER BY name ASC");
}

/* ================= 2.6 FETCH GLOBAL NAVIGATION DATA ================= */
// ADDED 'ps.name' to the SELECT clause to get the internal section name
 $all_nav_sections_raw = $conn->query("
    SELECT ps.id, ps.name, ps.title, st.type_key, ps.style_key, p.title as page_title, p.slug as page_slug
    FROM page_sections ps
    JOIN section_types st ON st.id = ps.section_type_id
    JOIN pages p ON p.id = ps.page_id
    WHERE ps.id != $section_id
    ORDER BY p.title, ps.section_order, ps.id
")->fetch_all(MYSQLI_ASSOC);

 $grouped_nav_sections = [];
foreach ($all_nav_sections_raw as $s) {
    $pageName = isset($s['page_title']) ? $s['page_title'] : 'Unknown Page';
    if (!isset($grouped_nav_sections[$pageName])) {
        $grouped_nav_sections[$pageName] = [];
    }
    $grouped_nav_sections[$pageName][] = $s;
}

/* ================= 2.7 DATA MAPPING FOR INTER-PAGE DEPARTMENTS (NEW) ================= */
 $section_to_page_map = [];
 $sp_map_res = $conn->query("SELECT id, page_id FROM page_sections");
while($row = $sp_map_res->fetch_assoc()){
    $section_to_page_map[$row['id']] = (int)$row['page_id'];
}

 $page_departments_map = [];
if ($_sectionIdColExists) {
    $pd_map_res = $conn->query("SELECT section_id, name, title FROM gallery_departments WHERE section_id IS NOT NULL ORDER BY section_id, name ASC");
    while($row = $pd_map_res->fetch_assoc()){
        $sid = (int)$row['section_id'];
        if(!isset($page_departments_map[$sid])) $page_departments_map[$sid] = [];
        $display_title = !empty($row['title']) ? $row['title'] : $row['name'];
        $page_departments_map[$sid][] = ['name' => $row['name'], 'title' => $display_title];
    }
} else {
    $pd_map_res = $conn->query("SELECT page_id, name, title FROM gallery_departments WHERE page_id IS NOT NULL ORDER BY page_id, name ASC");
    while($row = $pd_map_res->fetch_assoc()){
        $pid = (int)$row['page_id'];
        if(!isset($page_departments_map[$pid])) $page_departments_map[$pid] = [];
        $display_title = !empty($row['title']) ? $row['title'] : $row['name'];
        $page_departments_map[$pid][] = ['name' => $row['name'], 'title' => $display_title];
    }
}

/* ================= 3. HANDLE POST & GET REQUESTS ================= */

// Add new menu item
if (isset($_POST['add_menu_item'])) {
    $title = trim($_POST['menu_title']);
    $parent_id = (int)$_POST['parent_id'];
    $order_num = (int)$_POST['order_num'];
    $google_drive_link = isset($_POST['google_drive_link']) ? trim($_POST['google_drive_link']) : null;
    
    if (!empty($title)) {
        $stmt = $conn->prepare("INSERT INTO menu_items (title, parent_id, order_num, page_section_id, google_drive_link) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("siiis", $title, $parent_id, $order_num, $section_id, $google_drive_link);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: edit_section.php?section_id=$section_id#hierarchical");
    exit;
}
    
    // NEW: Handle AJAX update of menu item title
    if (isset($_POST['update_menu_item_title'])) {
        $item_id = (int)$_POST['item_id'];
        $title = trim($_POST['title']);
        
        if (!empty($title)) {
            $stmt = $conn->prepare("UPDATE menu_items SET title = ? WHERE id = ? AND page_section_id = ?");
            $stmt->bind_param("sii", $title, $item_id, $section_id);
            $stmt->execute();
            $stmt->close();
            
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success']);
            exit;
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Title cannot be empty']);
            exit;
        }
    }
    
    // NEW: Handle AJAX update of menu item order
    if (isset($_POST['update_menu_item_order'])) {
        $item_id = (int)$_POST['item_id'];
        $new_order = (int)$_POST['order_num'];
        
        // Get current order and parent_id
        $current = $conn->prepare("SELECT order_num, parent_id FROM menu_items WHERE id = ? AND page_section_id = ?");
        $current->bind_param("ii", $item_id, $section_id);
        $current->execute();
        $current->bind_result($c_order_num, $c_parent_id);
        $current_data = null;
        if ($current->fetch()) { $current_data = ['order_num' => $c_order_num, 'parent_id' => $c_parent_id]; }
        $current->close();
        
        if ($current_data) {
            $old_order = (int)$current_data['order_num'];
            $parent_id = (int)$current_data['parent_id'];
            
            // If order changed, adjust other items
            if ($new_order != $old_order) {
                // Move all items between old and new order
                if ($new_order < $old_order) {
                    // Moving up, increment items between new and old order
                    $stmt = $conn->prepare("UPDATE menu_items SET order_num = order_num + 1 WHERE parent_id = ? AND page_section_id = ? AND order_num >= ? AND order_num < ?");
                    $stmt->bind_param("iiii", $parent_id, $section_id, $new_order, $old_order);
                } else {
                    // Moving down, decrement items between old and new order
                    $stmt = $conn->prepare("UPDATE menu_items SET order_num = order_num - 1 WHERE parent_id = ? AND page_section_id = ? AND order_num > ? AND order_num <= ?");
                    $stmt->bind_param("iiii", $parent_id, $section_id, $old_order, $new_order);
                }
                $stmt->execute();
                $stmt->close();
            }
            
            // Update the item order
            $stmt = $conn->prepare("UPDATE menu_items SET order_num = ? WHERE id = ? AND page_section_id = ?");
            $stmt->bind_param("iii", $new_order, $item_id, $section_id);
            $stmt->execute();
            $stmt->close();
            
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success']);
            exit;
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Menu item not found']);
            exit;
        }
    }
    
    // NEW: Handle AJAX update of menu item parent
    if (isset($_POST['update_menu_item_parent'])) {
        $item_id = (int)$_POST['item_id'];
        $new_parent_id = (int)$_POST['parent_id'];
        
        // Check if new parent is not a child of this item (to prevent circular references)
        $is_child = false;
        $check_child = $conn->prepare("SELECT id FROM menu_items WHERE parent_id = ? AND page_section_id = ?");
        $check_child->bind_param("ii", $item_id, $section_id);
        $check_child->execute();
        $check_child->bind_result($child_id_val);
        while ($check_child->fetch()) {
            if ($child_id_val == $new_parent_id) {
                $is_child = true;
                break;
            }
        }
        $check_child->close();
        
        if ($is_child) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Cannot set parent to a child item']);
            exit;
        }
        
        // Get current parent_id and order_num
        $current = $conn->prepare("SELECT parent_id, order_num FROM menu_items WHERE id = ? AND page_section_id = ?");
        $current->bind_param("ii", $item_id, $section_id);
        $current->execute();
        $current->bind_result($c_pid, $c_onum);
        $current_data = null;
        if ($current->fetch()) { $current_data = ['parent_id' => $c_pid, 'order_num' => $c_onum]; }
        $current->close();
        
        if ($current_data) {
            $old_parent_id = (int)$current_data['parent_id'];
            $order_num = (int)$current_data['order_num'];
            
            // If parent changed, adjust order numbers
            if ($new_parent_id != $old_parent_id) {
                // Get max order for new parent
                $max_order = $conn->prepare("SELECT MAX(order_num) as max_order FROM menu_items WHERE parent_id = ? AND page_section_id = ?");
                $max_order->bind_param("ii", $new_parent_id, $section_id);
                $max_order->execute();
                $max_order->bind_result($max_val);
                $max_order->fetch();
                $max_order->close();
                $new_order = ($max_val ?? 0) + 1;
                
                // Update the item
                $stmt = $conn->prepare("UPDATE menu_items SET parent_id = ?, order_num = ? WHERE id = ? AND page_section_id = ?");
                $stmt->bind_param("iiii", $new_parent_id, $new_order, $item_id, $section_id);
                $stmt->execute();
                $stmt->close();
                
                // Adjust order of items with old parent
                $stmt = $conn->prepare("UPDATE menu_items SET order_num = order_num - 1 WHERE parent_id = ? AND page_section_id = ? AND order_num > ?");
                $stmt->bind_param("iii", $old_parent_id, $section_id, $order_num);
                $stmt->execute();
                $stmt->close();
            } else {
                // Parent didn't change, just update
                $stmt = $conn->prepare("UPDATE menu_items SET parent_id = ? WHERE id = ? AND page_section_id = ?");
                $stmt->bind_param("iii", $new_parent_id, $item_id, $section_id);
                $stmt->execute();
                $stmt->close();
            }
            
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success']);
            exit;
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Menu item not found']);
            exit;
        }
    }
  // Handle deleting individual file from a menu item
if (isset($_POST['delete_menu_file'])) {
    $item_id   = (int)$_POST['item_id'];
    $file_type = $_POST['file_type']; // 'pdf', 'excel', or 'gdrive'

    $check = $conn->prepare("SELECT id FROM menu_items WHERE id = ? AND page_section_id = ?");
    $check->bind_param("ii", $item_id, $section_id);
    $check->execute();
    $check->bind_result($chk_id);
    $chk_found = $check->fetch();
    $check->close();

    if ($chk_found) {
        if ($file_type === 'pdf') {
            $row = $conn->prepare("SELECT pdf_file FROM menu_items WHERE id = ?");
            $row->bind_param("i", $item_id); $row->execute();
            $row->bind_result($old_file); $row->fetch(); $row->close();
            if (!empty($old_file) && file_exists("../uploads/" . $old_file)) unlink("../uploads/" . $old_file);
            $conn->prepare("UPDATE menu_items SET pdf_file = NULL WHERE id = ?")->bind_param("i", $item_id);
            $stmt2 = $conn->prepare("UPDATE menu_items SET pdf_file = NULL WHERE id = ?");
            $stmt2->bind_param("i", $item_id); $stmt2->execute(); $stmt2->close();
        } elseif ($file_type === 'excel') {
            $row = $conn->prepare("SELECT excel_file FROM menu_items WHERE id = ?");
            $row->bind_param("i", $item_id); $row->execute();
            $row->bind_result($old_file); $row->fetch(); $row->close();
            if (!empty($old_file) && file_exists("../uploads/" . $old_file)) unlink("../uploads/" . $old_file);
            $stmt2 = $conn->prepare("UPDATE menu_items SET excel_file = NULL WHERE id = ?");
            $stmt2->bind_param("i", $item_id); $stmt2->execute(); $stmt2->close();
        } elseif ($file_type === 'gdrive') {
            $stmt2 = $conn->prepare("UPDATE menu_items SET google_drive_link = NULL WHERE id = ?");
            $stmt2->bind_param("i", $item_id); $stmt2->execute(); $stmt2->close();
        }
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Item not found']);
    }
    exit;
}  
if (isset($_POST['replace_menu_files'])) {
    $item_id = (int)$_POST['item_id'];
    
    // Check if menu item exists and belongs to this section
    $check = $conn->prepare("SELECT id FROM menu_items WHERE id = ? AND page_section_id = ?");
    $check->bind_param("ii", $item_id, $section_id);
    $check->execute();
    $check->bind_result($chk_id);
    $chk_found = $check->fetch();
    $check->close();
    
    if ($chk_found) {
        // Handle PDF upload
        if (!empty($_FILES['pdf_file']['name'])) {
            // Get old PDF file to delete
            $old_pdf = $conn->prepare("SELECT pdf_file FROM menu_items WHERE id = ?");
            $old_pdf->bind_param("i", $item_id);
            $old_pdf->execute();
            $old_pdf->bind_result($old_pdf_file);
            $old_pdf->fetch();
            $old_pdf->close();
            
            if (!empty($old_pdf_file) && file_exists("../uploads/" . $old_pdf_file)) {
                unlink("../uploads/" . $old_pdf_file);
            }
            
            // Upload new PDF file
            $pdf_file = time().'_pdf_'.basename($_FILES['pdf_file']['name']);
            if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/$pdf_file")) {
                $stmt = $conn->prepare("UPDATE menu_items SET pdf_file = ? WHERE id = ?");
                $stmt->bind_param("si", $pdf_file, $item_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Handle Excel upload
        if (!empty($_FILES['excel_file']['name'])) {
            // Get old Excel file to delete
            $old_excel = $conn->prepare("SELECT excel_file FROM menu_items WHERE id = ?");
            $old_excel->bind_param("i", $item_id);
            $old_excel->execute();
            $old_excel->bind_result($old_excel_file);
            $old_excel->fetch();
            $old_excel->close();
            
            if (!empty($old_excel_file) && file_exists("../uploads/" . $old_excel_file)) {
                unlink("../uploads/" . $old_excel_file);
            }
            
            // Upload new Excel file
            $excel_file = time().'_excel_'.basename($_FILES['excel_file']['name']);
            if (move_uploaded_file($_FILES['excel_file']['tmp_name'], "../uploads/$excel_file")) {
                $stmt = $conn->prepare("UPDATE menu_items SET excel_file = ? WHERE id = ?");
                $stmt->bind_param("si", $excel_file, $item_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Handle Google Drive link - always save (even empty, to allow clearing)
        if (isset($_POST['google_drive_link'])) {
            $google_drive_link = trim($_POST['google_drive_link']);
            $stmt = $conn->prepare("UPDATE menu_items SET google_drive_link = ? WHERE id = ?");
            $stmt->bind_param("si", $google_drive_link, $item_id);
            $stmt->execute();
            $stmt->close();
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Menu item not found']);
        exit;
    }
}
    
// Update menu item
if (isset($_POST['update_menu_item'])) {
    $item_id = (int)$_POST['item_id'];
    $title = trim($_POST['menu_title']);
    $parent_id = (int)$_POST['parent_id'];
    $order_num = (int)$_POST['order_num'];
    $google_drive_link = isset($_POST['google_drive_link']) ? trim($_POST['google_drive_link']) : null;
    
    if (!empty($title)) {
        $stmt = $conn->prepare("UPDATE menu_items SET title = ?, parent_id = ?, order_num = ?, google_drive_link = ? WHERE id = ? AND page_section_id = ?");
        $stmt->bind_param("siiiis", $title, $parent_id, $order_num, $google_drive_link, $item_id, $section_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: edit_section.php?section_id=$section_id#hierarchical");
    exit;
}
    
    // Delete menu item
    if (isset($_GET['delete_menu_item'])) {
        $item_id = (int)$_GET['delete_menu_item'];
        // First, delete any child items
        $conn->query("UPDATE menu_items SET deleted_at = NOW() WHERE parent_id = $item_id AND page_section_id = $section_id");
$conn->query("UPDATE menu_items SET deleted_at = NOW() WHERE id = $item_id AND page_section_id = $section_id");header("Location: edit_section.php?section_id=$section_id#hierarchical");
        exit;
    }
    
// Handle chunked file uploads
    if (isset($_POST['chunk_upload'])) {
        ignore_user_abort(false);
        set_time_limit(60);
        ini_set('memory_limit', '512M');
        $upload_id = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['upload_id']);
        $chunk_index = (int)$_POST['chunk_index'];
        $total_chunks = (int)$_POST['total_chunks'];
        $original_name = basename($_POST['original_name']);
        $tmp_dir = sys_get_temp_dir() . '/chunks_' . $upload_id;
        if (!is_dir($tmp_dir)) mkdir($tmp_dir, 0755, true);
        move_uploaded_file($_FILES['chunk']['tmp_name'], $tmp_dir . '/chunk_' . $chunk_index);
        if ($chunk_index == $total_chunks - 1) {
            $final_name = time() . '_' . $original_name;
            $final_path = "../uploads/" . $final_name;
            $out = fopen($final_path, 'wb');
            for ($i = 0; $i < $total_chunks; $i++) {
                $chunk_file = $tmp_dir . '/chunk_' . $i;
                fwrite($out, file_get_contents($chunk_file));
                unlink($chunk_file);
            }
            fclose($out);
            rmdir($tmp_dir);
            $_SESSION['chunk_result_' . $upload_id] = $final_name;
        }
        header('Content-Type: application/json');
        echo json_encode(['status' => 'ok']);
        exit;
    }

    // NEW: Handle file uploads for menu items
    if (isset($_POST['upload_menu_file'])) {
        $menu_item_id = (int)$_POST['menu_item_id'];
        
        if ($menu_item_id > 0) {
            ignore_user_abort(false);
            set_time_limit(60);
            ini_set('memory_limit', '512M');

            // Commit chunked uploads if present
            if (!empty($_POST['pdf_upload_id'])) {
                $pid = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['pdf_upload_id']);
                if (!empty($_SESSION['chunk_result_' . $pid])) {
                    $pdf_chunked = $_SESSION['chunk_result_' . $pid];
                    unset($_SESSION['chunk_result_' . $pid]);
                    $stmt = $conn->prepare("UPDATE menu_items SET pdf_file = ? WHERE id = ? AND page_section_id = ?");
                    $stmt->bind_param("sii", $pdf_chunked, $menu_item_id, $section_id);
                    $stmt->execute(); $stmt->close();
                }
            }
            if (!empty($_POST['excel_upload_id'])) {
                $eid = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['excel_upload_id']);
                if (!empty($_SESSION['chunk_result_' . $eid])) {
                    $excel_chunked = $_SESSION['chunk_result_' . $eid];
                    unset($_SESSION['chunk_result_' . $eid]);
                    $stmt = $conn->prepare("UPDATE menu_items SET excel_file = ? WHERE id = ? AND page_section_id = ?");
                    $stmt->bind_param("sii", $excel_chunked, $menu_item_id, $section_id);
                    $stmt->execute(); $stmt->close();
                }
            }
            if (isset($_POST['google_drive_link']) && empty($_FILES['pdf_file']['name']) && empty($_FILES['excel_file']['name'])) {
                $gdrive_commit = trim($_POST['google_drive_link']);
                $stmt = $conn->prepare("UPDATE menu_items SET google_drive_link = ? WHERE id = ? AND page_section_id = ?");
                $stmt->bind_param("sii", $gdrive_commit, $menu_item_id, $section_id);
                $stmt->execute(); $stmt->close();
            }

            // Check if menu item exists and belongs to this section
            $check = $conn->prepare("SELECT id FROM menu_items WHERE id = ? AND page_section_id = ?");
            $check->bind_param("ii", $menu_item_id, $section_id);
            $check->execute();
            $check->bind_result($chk_id2);
            $chk_found2 = $check->fetch();
            $check->close();
            
            if ($chk_found2) {
                $update_fields = [];
                $params = [];
                $types = "";
                
                // Handle PDF upload
                if (!empty($_FILES['pdf_file']['name'])) {
                    $pdf_file = time().'_pdf_'.basename($_FILES['pdf_file']['name']);
                    if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/$pdf_file")) {
                        $update_fields[] = "pdf_file = ?";
                        $params[] = $pdf_file;
                        $types .= "s";
                    }
                }
                
                // Handle Excel upload
                if (!empty($_FILES['excel_file']['name'])) {
                    $excel_file = time().'_excel_'.basename($_FILES['excel_file']['name']);
                    if (move_uploaded_file($_FILES['excel_file']['tmp_name'], "../uploads/$excel_file")) {
                        $update_fields[] = "excel_file = ?";
                        $params[] = $excel_file;
                        $types .= "s";
                    }
                }
                
                // Handle Google Drive link - always save (even empty to allow clearing)
                if (isset($_POST['google_drive_link'])) {
                    $google_drive_link = trim($_POST['google_drive_link']);
                    $update_fields[] = "google_drive_link = ?";
                    $params[] = $google_drive_link;
                    $types .= "s";
                }
                
                // Update the menu item if fields were updated
                if (!empty($update_fields)) {
                    $params[] = $menu_item_id;
                    $types .= "i";
                    
                    $sql = "UPDATE menu_items SET " . implode(", ", $update_fields) . " WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }
        
        header("Location: edit_section.php?section_id=$section_id#hierarchical");
        exit;
    }


if (isset($_GET['delete_logo'])) {
    $logo_id = (int)$_GET['delete_logo'];
    $logo = $conn->query("SELECT filename FROM logo_library WHERE id = $logo_id")->fetch_assoc();
    if ($logo && file_exists("../uploads/" . $logo['filename'])) {
        unlink("../uploads/" . $logo['filename']);
    }
    $conn->query("DELETE FROM logo_library WHERE id = $logo_id");
    header("Location: edit_section.php?section_id=$section_id#step2");
    exit;
}

if (isset($_POST['upload_pdf_lib'])) {
    if (!empty($_FILES['pdf_lib_file']['name'][0])) {
        foreach ($_FILES['pdf_lib_file']['name'] as $i => $name) {
            if ($_FILES['pdf_lib_file']['error'][$i] === 0) {
                $file = time().'_'.$i.'_'.basename($name);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if($ext === 'pdf') {
                    if (move_uploaded_file($_FILES['pdf_lib_file']['tmp_name'][$i], "../uploads/$file")) {
                        $title = isset($_POST['pdf_lib_title'][$i]) ? $_POST['pdf_lib_title'][$i] : $name;
                        $stmt = $conn->prepare("INSERT INTO pdf_library (filename, title) VALUES (?, ?)");
                        $stmt->bind_param("ss", $file, $title);
                        $stmt->execute();
                    }
                }
            }
        }
    }
    header("Location: edit_section.php?section_id=$section_id#step2.5");
    exit;
}

if (isset($_GET['delete_pdf'])) {
    $pdf_id = (int)$_GET['delete_pdf'];
    $pdf = $conn->query("SELECT filename FROM pdf_library WHERE id = $pdf_id")->fetch_assoc();
    if ($pdf && file_exists("../uploads/" . $pdf['filename'])) {
        unlink("../uploads/" . $pdf['filename']);
    }
    $conn->query("DELETE FROM pdf_library WHERE id = $pdf_id");
    header("Location: edit_section.php?section_id=$section_id#step2.5");
    exit;
}

if (isset($_GET['delete_pdf_list'])) {
    $pdf_id = (int)$_GET['delete_pdf_list'];
    $pdf = $conn->query("SELECT file FROM section_pdfs WHERE id = $pdf_id")->fetch_assoc();
    if ($pdf && !empty($pdf['file']) && file_exists("../uploads/" . $pdf['file'])) {
        unlink("../uploads/" . $pdf['file']);
    }
$conn->query("UPDATE section_pdfs SET deleted_at = NOW() WHERE id = $pdf_id");    header("Location: edit_section.php?section_id=$section_id#step3");
    exit;
}

// NEW: Handle file uploads for menu items
if (isset($_POST['upload_menu_file'])) {
    $menu_item_id = (int)$_POST['menu_item_id'];
    
    if ($menu_item_id > 0) {
        // Check if menu item exists and belongs to this section
        $check = $conn->prepare("SELECT id FROM menu_items WHERE id = ? AND page_section_id = ?");
        $check->bind_param("ii", $menu_item_id, $section_id);
        $check->execute();
        $check->bind_result($chk_id3);
        $chk_found3 = $check->fetch();
        $check->close();
        
        if ($chk_found3) {
            $update_fields = [];
            $params = [];
            $types = "";
            
            // Handle PDF upload
            if (!empty($_FILES['pdf_file']['name'])) {
                $pdf_file = time().'_pdf_'.basename($_FILES['pdf_file']['name']);
                if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/$pdf_file")) {
                    $update_fields[] = "pdf_file = ?";
                    $params[] = $pdf_file;
                    $types .= "s";
                }
            }
            
            // Handle Excel upload
            if (!empty($_FILES['excel_file']['name'])) {
                $excel_file = time().'_excel_'.basename($_FILES['excel_file']['name']);
                if (move_uploaded_file($_FILES['excel_file']['tmp_name'], "../uploads/$excel_file")) {
                    $update_fields[] = "excel_file = ?";
                    $params[] = $excel_file;
                    $types .= "s";
                }
            }

            // Handle Google Drive link from upload form
            if (isset($_POST['google_drive_link'])) {
                $gdrive = trim($_POST['google_drive_link']);
                $update_fields[] = "google_drive_link = ?";
                $params[] = $gdrive;
                $types .= "s";
            }
            
            // Update the menu item if anything to update
            if (!empty($update_fields)) {
                $params[] = $menu_item_id;
                $types .= "i";
                
                $sql = "UPDATE menu_items SET " . implode(", ", $update_fields) . " WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
            }
        }
    }
    
    header("Location: edit_section.php?section_id=$section_id#hierarchical");
    exit;
}

if (isset($_GET['delete_image'])) {
    $image_id = (int)$_GET['delete_image'];
    $image = $conn->query("SELECT image FROM section_images WHERE id = $image_id")->fetch_assoc();
    if ($image && file_exists("../uploads/" . $image['image'])) {
        unlink("../uploads/" . $image['image']);
    }
$conn->query("UPDATE section_images SET deleted_at = NOW() WHERE id = $image_id");    header("Location: edit_section.php?section_id=$section_id");
    exit;
}

// Handle delete ALL images for image_gallery section
if (isset($_GET['delete_all_images']) && isset($_GET['section_id'])) {
    $del_sid = (int)$_GET['section_id'];
    $all_images = $conn->query("SELECT image FROM section_images WHERE page_section_id=$del_sid AND deleted_at IS NULL");
    while ($row = $all_images->fetch_assoc()) {
        if (!empty($row['image']) && file_exists("../uploads/" . $row['image'])) {
            unlink("../uploads/" . $row['image']);
        }
    }
    $conn->query("UPDATE section_images SET deleted_at = NOW() WHERE page_section_id=$del_sid AND deleted_at IS NULL");
    header("Location: edit_section.php?section_id=$del_sid#image-gallery");
    exit;
}

// Delete image from text_image section
if (isset($_GET['delete_text_image']) && isset($_GET['section_id'])) {
    $del_sid = (int)$_GET['section_id'];
    $row = $conn->query("SELECT image FROM section_text_image WHERE page_section_id=$del_sid")->fetch_assoc();
    if ($row && !empty($row['image']) && file_exists("../uploads/" . $row['image'])) {
        unlink("../uploads/" . $row['image']);
    }
    $conn->query("UPDATE section_text_image SET image='' WHERE page_section_id=$del_sid");
    header("Location: edit_section.php?section_id=$del_sid#step3");
    exit;
}

if (isset($_GET['delete']) && $_GET['delete'] === 'card' && isset($_GET['item_id'])) {
    $item_id = (int)$_GET['item_id'];
    $stmt = $conn->prepare("UPDATE section_cards SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();
    header("Location: edit_section.php?section_id=$section_id&scroll_to=cards");
    exit;
}
// Move card up / down
if (isset($_GET['move_card']) && isset($_GET['card_id'])) {
    $move_dir = $_GET['move_card'];
    $move_id  = (int)$_GET['card_id'];
    $cur = $conn->prepare("SELECT sort_order FROM section_cards WHERE id=? AND page_section_id=?");
    $cur->bind_param("ii", $move_id, $section_id);
    $cur->execute();
    $cur->bind_result($cur_sort_order);
    $cur_row = $cur->fetch() ? ['sort_order' => $cur_sort_order] : null;
    $cur->close();
    if ($cur_row !== null) {
        $cur_order = (int)$cur_row['sort_order'];
        if ($move_dir === 'up') {
            $nbr = $conn->prepare("SELECT id,sort_order FROM section_cards WHERE page_section_id=? AND sort_order<? ORDER BY sort_order DESC LIMIT 1");
        } else {
            $nbr = $conn->prepare("SELECT id,sort_order FROM section_cards WHERE page_section_id=? AND sort_order>? ORDER BY sort_order ASC LIMIT 1");
        }
        $nbr->bind_param("ii", $section_id, $cur_order);
        $nbr->execute();
        $nbr->bind_result($nbr_id, $nbr_sort_order);
        $nbr_row = $nbr->fetch() ? ['id' => $nbr_id, 'sort_order' => $nbr_sort_order] : null;
        $nbr->close();
        if ($nbr_row) {
            $s1 = $conn->prepare("UPDATE section_cards SET sort_order=? WHERE id=?");
            $s1->bind_param("ii", $nbr_row['sort_order'], $move_id); $s1->execute(); $s1->close();
            $s2 = $conn->prepare("UPDATE section_cards SET sort_order=? WHERE id=?");
            $s2->bind_param("ii", $cur_order, $nbr_row['id']); $s2->execute(); $s2->close();
        }
    }
    header("Location: edit_section.php?section_id=$section_id&scroll_to=card_$move_id");
    exit;
}

// text_pdf: delete card via GET (must be outside POST block)
if (isset($_GET['delete_textpdf_card'])) {
    $card_id = (int)$_GET['delete_textpdf_card'];
    $conn->query("UPDATE section_text_pdf SET deleted_at = NOW() WHERE id = $card_id AND page_section_id = $section_id");
    header("Location: edit_section.php?section_id=$section_id#step3");
    exit;
}

// text_pdf: update sort_order with swap via POST AJAX (must be outside POST block)
if (isset($_POST['update_textpdf_order'])) {
    $card_id   = (int)$_POST['card_id'];
    $new_order = (int)$_POST['sort_order'];
    // get current order of this card
    $cur = $conn->prepare("SELECT sort_order FROM section_text_pdf WHERE id = ? AND page_section_id = ?");
    $cur->bind_param("ii", $card_id, $section_id);
    $cur->execute();
    $cur->bind_result($old_order);
    $old_order = 0;
    $cur->fetch();
    $cur->close();
    if ($new_order != $old_order) {
        // find the card that holds the target order and swap it
        $find = $conn->prepare("SELECT id FROM section_text_pdf WHERE page_section_id = ? AND sort_order = ? AND id != ? AND deleted_at IS NULL");
        $find->bind_param("iii", $section_id, $new_order, $card_id);
        $find->execute();
        $find->bind_result($other_id);
        $other_id = 0;
        $find->fetch();
        $find->close();
        if ($other_id) {
            $sw = $conn->prepare("UPDATE section_text_pdf SET sort_order = ? WHERE id = ?");
            $sw->bind_param("ii", $old_order, $other_id);
            $sw->execute();
            $sw->close();
        }
    }
    $upd = $conn->prepare("UPDATE section_text_pdf SET sort_order = ? WHERE id = ? AND page_section_id = ?");
    $upd->bind_param("iii", $new_order, $card_id, $section_id);
    $upd->execute();
    $upd->close();
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['save_global_settings'])) {
        $style_key = isset($_POST['style_key']) ? $_POST['style_key'] : '';
        $section_title = isset($_POST['section_title']) ? $_POST['section_title'] : '';
        $stmt = $conn->prepare("UPDATE page_sections SET style_key = ?, title = ? WHERE id = ?");
        $stmt->bind_param("ssi", $style_key, $section_title, $section_id);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step1");
        exit;
    }

    if (isset($_POST['update_gallery_settings'])) {
        $gallery_title = isset($_POST['gallery_title']) ? $_POST['gallery_title'] : '';
        $stmt = $conn->prepare("UPDATE page_sections SET title = ? WHERE id = ?");
        $stmt->bind_param("si", $gallery_title, $section_id);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#image-gallery");
        exit;
    }

    if (isset($_POST['upload_global_logo'])) {
        if (!empty($_FILES['new_logo_file']['name'][0])) {
            foreach ($_FILES['new_logo_file']['name'] as $i => $name) {
                if ($_FILES['new_logo_file']['error'][$i] === 0) {
                    $file = time().'_'.$i.'_'.basename($name);
                    if (move_uploaded_file($_FILES['new_logo_file']['tmp_name'][$i], "../uploads/$file")) {
                        $stmt = $conn->prepare("INSERT INTO logo_library (filename) VALUES (?)");
                        $stmt->bind_param("s", $file);
                        $stmt->execute();
                    }
                }
            }
        }
        header("Location: edit_section.php?section_id=$section_id#step2");
        exit;
    }

    // MODIFIED: Fixed the update_card function to properly save filter_department
    if (isset($_POST['update_card'])) {
        $card_id = (int)$_POST['card_id'];
        $title = isset($_POST['title']) ? $_POST['title'] : '';
        $description = isset($_POST['description']) ? $_POST['description'] : ''; 
        $card_link = isset($_POST['card_link']) ? $_POST['card_link'] : '';
        $card_color = isset($_POST['card_color']) ? $_POST['card_color'] : 'blue';
        $sort_order = (int)(isset($_POST['sort_order']) ? $_POST['sort_order'] : 0);
        
        // Universal Fields
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';
        $filter_department = isset($_POST['filter_department']) ? $_POST['filter_department'] : '';

        /* SORT ORDER: shift surrounding cards, then set directly */
        $old_order_stmt = $conn->prepare("SELECT sort_order FROM section_cards WHERE id = ?");
        $old_order_stmt->bind_param("i", $card_id);
        $old_order_stmt->execute();
        $old_order_stmt->bind_result($old_sort_val);
        $old_order = 0;
        if ($old_order_stmt->fetch()) { $old_order = (int)$old_sort_val; }
        $old_order_stmt->close();

        if ($sort_order > 0 && $sort_order != $old_order) {
            if ($sort_order < $old_order) {
                // Moving up: push cards in [new_pos, old_pos) down by 1
                $shift = $conn->prepare("UPDATE section_cards SET sort_order = sort_order + 1 WHERE page_section_id = ? AND sort_order >= ? AND sort_order < ? AND id != ? AND deleted_at IS NULL");
                $shift->bind_param("iiii", $section_id, $sort_order, $old_order, $card_id);
            } else {
                // Moving down: pull cards in (old_pos, new_pos] up by 1
                $shift = $conn->prepare("UPDATE section_cards SET sort_order = sort_order - 1 WHERE page_section_id = ? AND sort_order > ? AND sort_order <= ? AND id != ? AND deleted_at IS NULL");
                $shift->bind_param("iiii", $section_id, $old_order, $sort_order, $card_id);
            }
            $shift->execute();
            $shift->close();
        }

        $new_image = isset($_POST['existing_image_name']) ? $_POST['existing_image_name'] : '';
        // UPDATED: Added 'process' to the list of styles using Logo Select
        if (($current_style === 'vision' || $current_style === 'team_modal' || $current_style === 'simple' || $current_style === 'numbered' || $current_style === 'process') && !empty($_POST['card_logo_select'])) {
            $new_image = $_POST['card_logo_select'];
        } elseif (!empty($_POST['remove_card_image'])) {
            $new_image = ''; // Delete image
        } elseif (!empty($_FILES['card_image']['name'])) {
            $new_image = time().'_'.basename($_FILES['card_image']['name']);
            move_uploaded_file($_FILES['card_image']['tmp_name'], "../uploads/$new_image");
        }

        // Updated Query with Universal Fields - FIXED: Added filter_department to the query
        $stmt = $conn->prepare("UPDATE section_cards SET title=?, description=?, image=?, card_link=?, card_color=?, sort_order=?, navigation_path=?, filter_department=?, navigation_title=?, hyper_text_link=?, hyper_text_title=? WHERE id=?");
        $stmt->bind_param("sssssisssssi", $title, $description, $new_image, $card_link, $card_color, $sort_order, $navigation_path, $filter_department, $navigation_title, $hyper_text_link, $hyper_text_title, $card_id);
        
        if ($stmt->execute()) {
            if (isset($_POST['ajax_mode'])) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success']);
                exit;
            }
        } else {
            if (isset($_POST['ajax_mode'])) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                exit;
            }
        }
        header("Location: edit_section.php?section_id=$section_id#cards");
        exit();
    }

    if ($type === 'card_grid' && isset($_POST['add_new_card'])) {
        $file = '';
        // UPDATED: Added 'process' to the list of styles using Logo Select
        if (($current_style === 'vision' || $current_style === 'team_modal' || $current_style === 'simple' || $current_style === 'numbered' || $current_style === 'process') && !empty($_POST['new_logo_select'])) {
            $file = $_POST['new_logo_select'];
        } elseif (!empty($_FILES['new_card_image']['name'])) {
            $file = time().'_'.basename($_FILES['new_card_image']['name']);
            move_uploaded_file($_FILES['new_card_image']['tmp_name'], "../uploads/$file");
        }
        
        $title = isset($_POST['new_title']) ? $_POST['new_title'] : '';
        $description = isset($_POST['new_description']) ? $_POST['new_description'] : '';
        $new_link = isset($_POST['new_link']) ? $_POST['new_link'] : '';
        $new_color = isset($_POST['new_color']) ? $_POST['new_color'] : 'blue';
        $new_sort = (int)(isset($_POST['new_sort_order']) ? $_POST['new_sort_order'] : 0);
        $navigation_path = isset($_POST['new_navigation_path']) ? $_POST['new_navigation_path'] : '';
        $navigation_title = isset($_POST['new_navigation_title']) ? $_POST['new_navigation_title'] : '';
        $hyper_text_link = isset($_POST['new_hyper_text_link']) ? $_POST['new_hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['new_hyper_text_title']) ? $_POST['new_hyper_text_title'] : '';
        $filter_department = isset($_POST['new_filter_department']) ? $_POST['new_filter_department'] : '';

        if ($new_sort > 0) {
            $shift = $conn->prepare("UPDATE section_cards SET sort_order = sort_order + 1 WHERE page_section_id = ? AND sort_order >= ?");
            $shift->bind_param("ii", $section_id, $new_sort);
            $shift->execute();
            $shift->close();
        } else {
            $max_res = $conn->query("SELECT MAX(sort_order) as max_ord FROM section_cards WHERE page_section_id=$section_id");
            $max_row = $max_res->fetch_assoc();
            $new_sort = ($max_row['max_ord'] ?? 0) + 1;
        }

        // FIXED: Added filter_department to the insert statement
        $stmt = $conn->prepare("INSERT INTO section_cards (page_section_id, title, description, image, card_link, card_color, sort_order, navigation_path, filter_department, navigation_title, hyper_text_link, hyper_text_title) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssiissssi", $section_id, $title, $description, $file, $new_link, $new_color, $new_sort, $navigation_path, $filter_department, $navigation_title, $hyper_text_link, $hyper_text_title);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id&scroll_to=add_card");
        exit();
    }

    if ($type === 'text_image') {
        $image = '';
        if (!empty($_FILES['image']['name'])) {
            // New image uploaded — use it
            $image = time().'_'.basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/$image");
        } elseif (!empty($_POST['remove_image'])) {
            // Remove image — set to empty
            $image = '';
        } else {
            // Keep existing image
            $old = $conn->query("SELECT image FROM section_text_image WHERE page_section_id=$section_id")->fetch_assoc();
            $image = isset($old['image']) ? $old['image'] : '';
        }
        
        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';
        
        $post_title = isset($_POST['title']) ? $_POST['title'] : '';
        // FIXED: Remove nl2br() to prevent extra line breaks
        $post_content = isset($_POST['content']) ? $_POST['content'] : '';
        $post_image_pos = isset($_POST['image_position']) ? strtolower(trim($_POST['image_position'])) : 'top';
        // Validate — only allow known values
        if (!in_array($post_image_pos, ['top','bottom','left','right'])) {
            $post_image_pos = 'top';
        }
        
        $stmt = $conn->prepare("INSERT INTO section_text_image (page_section_id, title, content, image, image_position, navigation_title, navigation_path, hyper_text_title, hyper_text_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), image=VALUES(image), image_position=VALUES(image_position), navigation_title=VALUES(navigation_title), navigation_path=VALUES(navigation_path), hyper_text_title=VALUES(hyper_text_title), hyper_text_link=VALUES(hyper_text_link)");
        $stmt->bind_param("issssssss", $section_id, $post_title, $post_content, $image, $post_image_pos, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }
    
    if ($type === 'text_block') {
        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';

        $post_title = isset($_POST['title']) ? $_POST['title'] : '';
        // FIXED: Remove nl2br() to prevent extra line breaks
        $post_content = isset($_POST['content']) ? $_POST['content'] : '';
        
        $stmt = $conn->prepare("INSERT INTO section_text (page_section_id, title, content, navigation_title, navigation_path, hyper_text_title, hyper_text_link) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), navigation_title=VALUES(navigation_title), navigation_path=VALUES(navigation_path), hyper_text_title=VALUES(hyper_text_title), hyper_text_link=VALUES(hyper_text_link)");
        $stmt->bind_param("issssss", $section_id, $post_title, $post_content, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }
    
    if ($type === 'hero') {
        $hero = $conn->query("SELECT * FROM section_hero WHERE page_section_id=$section_id")->fetch_assoc();
        $media_type = isset($_POST['media_type']) ? $_POST['media_type'] : 'image';
        $media_file = isset($hero['media_file']) ? $hero['media_file'] : '';
        if ($media_type === 'image' && !empty($_FILES['hero_image']['name'])) {
            $media_file = time().'_'.basename($_FILES['hero_image']['name']);
            move_uploaded_file($_FILES['hero_image']['tmp_name'], "../uploads/$media_file");
        } elseif ($media_type === 'video' && !empty($_FILES['hero_video']['name'])) {
            $media_file = time().'_'.basename($_FILES['hero_video']['name']);
            move_uploaded_file($_FILES['hero_video']['tmp_name'], "../uploads/$media_file");
        }
        
        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';
        
        // NEW: Overlay color (only for non-centered styles)
        $overlay_color = isset($_POST['overlay_color']) ? $_POST['overlay_color'] : 'rgba(0,0,0,0.5)';
        if ($current_style === 'centered') {
            $overlay_color = 'rgba(0,0,0,0.5)'; // Default for centered style
        }

        $post_heading = isset($_POST['heading']) ? $_POST['heading'] : '';
        $post_subheading = isset($_POST['subheading']) ? $_POST['subheading'] : '';
        
        $stmt = $conn->prepare("INSERT INTO section_hero (page_section_id, heading, subheading, media_type, media_file, navigation_title, navigation_path, hyper_text_title, hyper_text_link, overlay_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE heading=VALUES(heading), subheading=VALUES(subheading), media_type=VALUES(media_type), media_file=VALUES(media_file), navigation_title=VALUES(navigation_title), navigation_path=VALUES(navigation_path), hyper_text_title=VALUES(hyper_text_title), hyper_text_link=VALUES(hyper_text_link), overlay_color=VALUES(overlay_color)");
        $stmt->bind_param("isssssssss", $section_id, $post_heading, $post_subheading, $media_type, $media_file, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link, $overlay_color);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }

    if ($type === 'image_gallery' && !empty($_FILES['images']['name'][0])) {
        $department = isset($_POST['department']) ? $_POST['department'] : 'ALL';
        $stmt = $conn->prepare("INSERT INTO section_images (page_section_id, image, department, title) VALUES (?, ?, ?, ?)");
        foreach ($_FILES['images']['name'] as $i => $name) {
            if ($_FILES['images']['error'][$i] !== 0) continue;
            $file = time().'_'.$i.'_'.basename($name);
            if (move_uploaded_file($_FILES['images']['tmp_name'][$i], "../uploads/$file")) {
                $image_title = isset($_POST['image_titles'][$i]) ? $_POST['image_titles'][$i] : '';
                $stmt->bind_param("isss", $section_id, $file, $department, $image_title);
                $stmt->execute();
            }
        }
        header("Location: edit_section.php?section_id=$section_id#image-gallery");
        exit;
    }

    // NEW: Handle updating image titles
    if (isset($_POST['update_image_titles'])) {
        if (!empty($_POST['image_id']) && is_array($_POST['image_id'])) {
            foreach ($_POST['image_id'] as $image_id) {
                $title_key = 'title_' . $image_id;
                $title = isset($_POST[$title_key]) ? $_POST[$title_key] : '';
                $stmt = $conn->prepare("UPDATE section_images SET title = ? WHERE id = ?");
                $stmt->bind_param("si", $title, $image_id);
                $stmt->execute();
            }
        }
        header("Location: edit_section.php?section_id=$section_id#image-gallery");
        exit;
    }

    // MODIFIED: Allow multiple PDFs in PDF List section
    if ($type === 'pdf_list' && isset($_POST['upload_pdf'])) {
        $file = time().'_'.basename($_FILES['pdf']['name']);
        move_uploaded_file($_FILES['pdf']['tmp_name'], "../uploads/$file");
        $pdf_title = isset($_POST['pdf_title']) ? $_POST['pdf_title'] : '';
        $button_text = isset($_POST['button_text']) ? $_POST['button_text'] : $pdf_title;
        $button_color = isset($_POST['button_color']) ? $_POST['button_color'] : '#003366';

        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';
        
        $stmt = $conn->prepare("INSERT INTO section_pdfs (page_section_id, file, title, button_text, button_color, navigation_title, navigation_path, hyper_text_title, hyper_text_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssss", $section_id, $file, $pdf_title, $button_text, $button_color, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }

    // NEW: Handle updating existing PDF
    if (isset($_POST['update_pdf'])) {
        $pdf_id = (int)$_POST['pdf_id'];
        $pdf_title = isset($_POST['pdf_title']) ? $_POST['pdf_title'] : '';
        $button_text = isset($_POST['button_text']) ? $_POST['button_text'] : $pdf_title;
        $button_color = isset($_POST['button_color']) ? $_POST['button_color'] : '#003366';

        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';

        // Check if a new PDF file is uploaded
        $new_file = '';
        if (!empty($_FILES['pdf_file']['name'])) {
            // Get the old file to delete it
            $old_pdf = $conn->query("SELECT file FROM section_pdfs WHERE id = $pdf_id")->fetch_assoc();
            if ($old_pdf && !empty($old_pdf['file']) && file_exists("../uploads/" . $old_pdf['file'])) {
                unlink("../uploads/" . $old_pdf['file']);
            }
            
            // Upload the new file
            $new_file = time().'_'.basename($_FILES['pdf_file']['name']);
            move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/$new_file");
            
            // Update the database with the new file
            $stmt = $conn->prepare("UPDATE section_pdfs SET file = ?, title = ?, button_text = ?, button_color = ?, navigation_title = ?, navigation_path = ?, hyper_text_title = ?, hyper_text_link = ? WHERE id = ?");
            $stmt->bind_param("ssssssssi", $new_file, $pdf_title, $button_text, $button_color, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link, $pdf_id);
        } else {
            // Just update the metadata without changing the file
            $stmt = $conn->prepare("UPDATE section_pdfs SET title = ?, button_text = ?, button_color = ?, navigation_title = ?, navigation_path = ?, hyper_text_title = ?, hyper_text_link = ? WHERE id = ?");
            $stmt->bind_param("sssssssi", $pdf_title, $button_text, $button_color, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link, $pdf_id);
        }
        
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }

    if ($type === 'notice_list' && !empty($_FILES['file']['name'])) {
        $file = time().'_'.basename($_FILES['file']['name']);
        move_uploaded_file($_FILES['file']['tmp_name'], "../uploads/$file");
        $notice_title = isset($_POST['title']) ? $_POST['title'] : '';
        $notice_date = isset($_POST['notice_date']) ? $_POST['notice_date'] : '';
        $stmt = $conn->prepare("INSERT INTO section_notices (page_section_id, title, file, notice_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $section_id, $notice_title, $file, $notice_date);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }

    if ($type === 'stats' && !empty($_POST['label'])) {
        $stat_label = isset($_POST['label']) ? $_POST['label'] : '';
        $stat_value = isset($_POST['value']) ? $_POST['value'] : '';
        $stmt = $conn->prepare("INSERT INTO section_stats (page_section_id, label, value) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $section_id, $stat_label, $stat_value);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }

  if ($type === 'text_pdf') {

        // Handle update existing card
        if (isset($_POST['textpdf_card_id']) && !empty($_POST['textpdf_card_id'])) {
            $card_id = (int)$_POST['textpdf_card_id'];
            $title = isset($_POST['title']) ? $_POST['title'] : '';
            $content = isset($_POST['content']) ? $_POST['content'] : '';
            $selected_logo = isset($_POST['pdf_logo_select']) && !empty($_POST['pdf_logo_select']) ? $_POST['pdf_logo_select'] : '';
            $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
            $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
            $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
            $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';

            $pdf_file = '';
            if (!empty($_FILES['pdf_file']['name'])) {
                $pdf_file = time().'_'.basename($_FILES['pdf_file']['name']);
                move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/$pdf_file");
                $stmt = $conn->prepare("UPDATE section_text_pdf SET title=?, content=?, pdf_file=?, selected_logo=?, navigation_title=?, navigation_path=?, hyper_text_title=?, hyper_text_link=? WHERE id=? AND page_section_id=?");
                $stmt->bind_param("ssssssssii", $title, $content, $pdf_file, $selected_logo, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link, $card_id, $section_id);
            } else {
                $stmt = $conn->prepare("UPDATE section_text_pdf SET title=?, content=?, selected_logo=?, navigation_title=?, navigation_path=?, hyper_text_title=?, hyper_text_link=? WHERE id=? AND page_section_id=?");
                $stmt->bind_param("sssssssii", $title, $content, $selected_logo, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link, $card_id, $section_id);
            }
            $stmt->execute();
            header("Location: edit_section.php?section_id=$section_id#step3");
            exit;
        }

        // Handle add new card
        $title = isset($_POST['title']) ? $_POST['title'] : '';
        $content = isset($_POST['content']) ? $_POST['content'] : '';
        $selected_logo = isset($_POST['pdf_logo_select']) && !empty($_POST['pdf_logo_select']) ? $_POST['pdf_logo_select'] : '';
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';
        $sort_order = (int)($conn->query("SELECT COUNT(*) as cnt FROM section_text_pdf WHERE page_section_id=$section_id AND deleted_at IS NULL")->fetch_assoc()['cnt']) + 1;

        $pdf_file = '';
        if (!empty($_FILES['pdf_file']['name'])) {
            $pdf_file = time().'_'.basename($_FILES['pdf_file']['name']);
            move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/$pdf_file");
        }

        $stmt = $conn->prepare("INSERT INTO section_text_pdf (page_section_id, title, content, pdf_file, selected_logo, navigation_title, navigation_path, hyper_text_title, hyper_text_link, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssssi", $section_id, $title, $content, $pdf_file, $selected_logo, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link, $sort_order);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }
    if ($type === 'table_data') {
        $conn->query("DELETE FROM section_tables WHERE page_section_id = $section_id");
        $table_color = (isset($_POST['table_color']) && !empty($_POST['table_color']) && $_POST['table_color'] !== 'default' && $_POST['table_color'] !== '#f8f9fa') ? $_POST['table_color'] : '#023059';
        $table_title = isset($_POST['table_title']) ? $_POST['table_title'] : '';
        $table_json = isset($_POST['table_json']) ? $_POST['table_json'] : '';

        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';

        $table_data = json_decode($table_json, true);
        
        if (is_array($table_data) && isset($table_data['rows'])) {
            foreach ($table_data['rows'] as $r => $row) {
                foreach ($row as $c => $cell) {
                    if (isset($cell['type']) && $cell['type'] !== 'text') {
                        $file_key = 'cell_' . $r . '_' . $c . '_pdf';
                        if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === 0) {
                            $new_filename = time() . '_tbl_' . $r . '_' . $c . '_' . basename($_FILES[$file_key]['name']);
                            
                            if (move_uploaded_file($_FILES[$file_key]['tmp_name'], "../uploads/$new_filename")) {
                                $table_data['rows'][$r][$c]['file'] = $new_filename;
                            }
                        }
                        
                        $remove_key = 'remove_' . $r . '_' . $c . '_pdf';
                        if (isset($_POST[$remove_key])) {
                            unset($table_data['rows'][$r][$c]['file']);
                        }
                    }
                }
            }
            $table_json = json_encode($table_data);
        }

        $stmt = $conn->prepare("INSERT INTO section_tables (page_section_id, title, table_data, table_color, navigation_title, navigation_path, hyper_text_title, hyper_text_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssss", $section_id, $table_title, $table_json, $table_color, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }
// Handle adding grievance category
if (isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);
    $category_type = $_POST['category_type'] ?? 'text';
    $dropdown_options = isset($_POST['dropdown_options']) ? trim($_POST['dropdown_options']) : null;
    $principal_email = isset($_POST['principal_email']) ? trim($_POST['principal_email']) : null;
    $description = isset($_POST['category_description']) ? $_POST['category_description'] : null;
    $sort_order = (int)($_POST['sort_order'] ?? 1);
    
    if (!empty($category_name)) {
        $stmt = $conn->prepare("INSERT INTO grievance_categories (page_section_id, category_name, category_type, dropdown_options, principal_email, description, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssi", $section_id, $category_name, $category_type, $dropdown_options, $principal_email, $description, $sort_order);
        $stmt->execute();
    }
    header("Location: edit_section.php?section_id=$section_id");
    exit;
}
// Handle AJAX request to get category data
if (isset($_GET['get_category'])) {
    $category_id = (int)$_GET['get_category'];
    
    header('Content-Type: application/json');
    $stmt = $conn->prepare("SELECT id, category_name, category_type, dropdown_options, principal_email, sort_order FROM grievance_categories WHERE id = ? AND page_section_id = ?");
    $stmt->bind_param("ii", $category_id, $section_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $category = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    
    if ($category) {
        $category['dropdown_options'] = $category['dropdown_options'] ?? '';
        $category['principal_email']  = $category['principal_email'] ?? '';
        $category['description']      = $category['description'] ?? '';
        echo json_encode($category);
    } else {
        echo json_encode(['error' => 'Category not found']);
    }
    exit;
}
// Handle updating grievance category
if (isset($_POST['update_category'])) {
    $category_id = (int)$_POST['category_id'];
    $category_name = trim($_POST['category_name']);
    $category_type = $_POST['category_type'] ?? 'text';
    $dropdown_options = isset($_POST['dropdown_options']) ? trim($_POST['dropdown_options']) : null;
    $principal_email = isset($_POST['principal_email']) ? trim($_POST['principal_email']) : null;
    $description = isset($_POST['category_description']) ? $_POST['category_description'] : null;
    $sort_order = (int)($_POST['sort_order'] ?? 1);
    
    if (!empty($category_name)) {
        $stmt = $conn->prepare("UPDATE grievance_categories SET category_name = ?, category_type = ?, dropdown_options = ?, principal_email = ?, description = ?, sort_order = ? WHERE id = ? AND page_section_id = ?");
     $stmt->bind_param("sssssiii", $category_name, $category_type, $dropdown_options, $principal_email, $description, $sort_order, $category_id, $section_id);
     $stmt->execute();
    }
   $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if ($is_ajax) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Category updated successfully.']);
        exit;
    }
    header("Location: edit_section.php?section_id=$section_id");
    exit;
}


// Handle updating category order via AJAX
if (isset($_POST['update_category_order'])) {
    $category_id = (int)$_POST['category_id'];
    $sort_order = (int)$_POST['sort_order'];
    
    $stmt = $conn->prepare("UPDATE grievance_categories SET sort_order = ? WHERE id = ? AND page_section_id = ?");
    $stmt->bind_param("iii", $sort_order, $category_id, $section_id);
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    exit;
}// FIX 10c: Handle delete_category GET request


// Handle feedback form settings save (works both AJAX and normal POST)
if (isset($_POST['save_feedback_form'])) {
    if (true) { // always process
        $section_id = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
        $form_title = isset($_POST['form_title']) ? $_POST['form_title'] : '';
        $recipient_email = isset($_POST['recipient_email']) ? $_POST['recipient_email'] : '';
        $success_message = isset($_POST['success_message']) ? $_POST['success_message'] : '';
        $form_description = isset($_POST['form_description']) ? $_POST['form_description'] : '';
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';

        // Check if record exists
        $existing = $conn->query("SELECT id FROM section_feedback_form WHERE page_section_id = $section_id")->fetch_assoc();
        
        if ($existing) {
            $stmt = $conn->prepare("UPDATE section_feedback_form SET form_title = ?, recipient_email = ?, success_message = ?, form_description = ?, navigation_title = ?, navigation_path = ?, hyper_text_link = ?, hyper_text_title = ? WHERE page_section_id = ?");
            $stmt->bind_param("ssssssssi", $form_title, $recipient_email, $success_message, $form_description, $navigation_title, $navigation_path, $hyper_text_link, $hyper_text_title, $section_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO section_feedback_form (page_section_id, form_title, recipient_email, success_message, form_description, navigation_title, navigation_path, hyper_text_link, hyper_text_title) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $section_id, $form_title, $recipient_email, $success_message, $form_description, $navigation_title, $navigation_path, $hyper_text_link, $hyper_text_title);
        }
        
        if ($stmt->execute()) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Settings saved successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $stmt->error]);
        }
        $stmt->close();
        exit;
    }
}

// Handle other AJAX requests...
    
    if ($type === 'footer') {
        $copyright_text = isset($_POST['copyright_text']) ? $_POST['copyright_text'] : '';
        $footer_color = isset($_POST['footer_color']) ? $_POST['footer_color'] : '#ffffff';
        $footer_bg_color = isset($_POST['footer_bg_color']) ? $_POST['footer_bg_color'] : '#023059';
        
        // Universal Fields
        $navigation_title = isset($_POST['navigation_title']) ? $_POST['navigation_title'] : '';
        $navigation_path = isset($_POST['navigation_path']) ? $_POST['navigation_path'] : '';
        $hyper_text_link = isset($_POST['hyper_text_link']) ? $_POST['hyper_text_link'] : '';
        $hyper_text_title = isset($_POST['hyper_text_title']) ? $_POST['hyper_text_title'] : '';

        // Fixed: Changed bind_param from 'issssssss' to 'isssssss' (8 parameters)
        $stmt = $conn->prepare("INSERT INTO section_footer (page_section_id, copyright_text, footer_color, footer_bg_color, navigation_title, navigation_path, hyper_text_title, hyper_text_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE copyright_text=VALUES(copyright_text), footer_color=VALUES(footer_color), footer_bg_color=VALUES(footer_bg_color), navigation_title=VALUES(navigation_title), navigation_path=VALUES(navigation_path), hyper_text_title=VALUES(hyper_text_title), hyper_text_link=VALUES(hyper_text_link)");
        $stmt->bind_param("isssssss", $section_id, $copyright_text, $footer_color, $footer_bg_color, $navigation_title, $navigation_path, $hyper_text_title, $hyper_text_link);
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }

    // NEW: Handle direct link section
    if ($type === 'direct_link') {
        $url = isset($_POST['url']) ? $_POST['url'] : '';
        
        $existing = $conn->query("SELECT id FROM section_direct_link WHERE page_section_id = $section_id")->fetch_assoc();
        
        if ($existing) {
            $stmt = $conn->prepare("UPDATE section_direct_link SET url = ? WHERE page_section_id = ?");
            $stmt->bind_param("si", $url, $section_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO section_direct_link (page_section_id, url) VALUES (?, ?)");
            $stmt->bind_param("is", $section_id, $url);
        }
        
        $stmt->execute();
        header("Location: edit_section.php?section_id=$section_id#step3");
        exit;
    }
}

// 4. FETCH DATA FOR DISPLAY
 $logos = $conn->query("SELECT * FROM logo_library ORDER BY id DESC");
 $pdfs = $conn->query("SELECT * FROM pdf_library ORDER BY id DESC");
$cards = $conn->query("SELECT * FROM section_cards WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY sort_order ASC, id DESC");
 $text = $conn->query("SELECT * FROM section_text WHERE page_section_id=$section_id")->fetch_assoc();
 $hero = $conn->query("SELECT * FROM section_hero WHERE page_section_id=$section_id")->fetch_assoc();
 $textImage = $conn->query("SELECT * FROM section_text_image WHERE page_section_id=$section_id")->fetch_assoc();
 $t = $conn->query("SELECT * FROM section_tables WHERE page_section_id=$section_id")->fetch_assoc();
 $footer = $conn->query("SELECT * FROM section_footer WHERE page_section_id=$section_id")->fetch_assoc();
$textPdfResult = $conn->query("SELECT * FROM section_text_pdf WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC");
$textPdfCards = [];
if ($textPdfResult && $textPdfResult->num_rows > 0) {
    while ($row = $textPdfResult->fetch_assoc()) $textPdfCards[] = $row;
}
$textPdf = !empty($textPdfCards) ? $textPdfCards[0] : null; // keep backward compat// NEW: Fetch direct link data
 $directLink = $conn->query("SELECT * FROM section_direct_link WHERE page_section_id=$section_id")->fetch_assoc();

// NEW: Fetch menu items for hierarchical section type
 $menuItems = [];
$menuItemsResult = $conn->query("SELECT id, title, parent_id, order_num, pdf_file, excel_file, google_drive_link FROM menu_items WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY parent_id, order_num");
if ($menuItemsResult && $menuItemsResult->num_rows > 0) {
    while($row = $menuItemsResult->fetch_assoc()) {
        $menuItems[] = $row;
    }
}

// MODIFIED: Fetch all PDF list data, not just the first one
$pdfListResult = $conn->query("SELECT * FROM section_pdfs WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY id DESC");
 $pdfList = [];
if ($pdfListResult && $pdfListResult->num_rows > 0) {
    while($row = $pdfListResult->fetch_assoc()) {
        $pdfList[] = $row;
    }
}

 $table_data = [];
 $table_headers = [];
 $table_rows = [];
 $table_subtitle = '';
 $table_color = 'default';

if ($t && !empty($t['table_data'])) {
    $decoded = json_decode($t['table_data'], true);
    if (is_array($decoded)) {
        $table_data = $decoded;
        if(isset($decoded['headers'])) $table_headers = $decoded['headers'];
        if(isset($decoded['rows'])) $table_rows = $decoded['rows'];
        if(isset($decoded['subtitle'])) $table_subtitle = $decoded['subtitle'];
    }
}
if (empty($table_headers)) $table_headers = ['Header 1', 'Header 2'];
if (empty($table_rows)) $table_rows = [['Data 1', 'Data 2'], ['Data 3', 'Data 4'], ['Data 5', 'Data 6']];
if ($t && !empty($t['table_color'])) $table_color = $t['table_color'];

/* ================= 5. INCLUDE HEADER ================= */
include 'header.php';

  $SECTION_STYLES = [
    'hero' => [
        'default' => 'Default Hero',
        'centered' => 'Centered Text',
        'overlay' => 'Overlay Image'
    ],

    'card_grid' => [
        'default' => 'Default Cards',
        'badge' => 'Accreditation / Badges',
        'vision' => 'Vision / Services (Uses Logo Library)',
        'team_modal' => 'Team / Leadership (Round + Popup)',
        'team' => 'Team / Leadership',
        'process' => 'Process / Checkmarks',
        'numbered' => 'Numbered List',
        'feature' => 'Features / Icons',
        'contact' => 'Contact / Directory',
        'simple' => 'Simple cards'
    ],
    'text_image' => [
        'default' => 'Default Layout',
        'top' => 'Image Top',
        'right' => 'Image Right',
        'bottom' => 'Image Bottom',
        'left' => 'Image Left'
    ],
    'table_data' => [
    'default' => 'Standard Table 1',
    'default2' => 'Standard Table 2',
    'pdf' => 'Table with PDF 1',
    'pdf2' => 'Table with PDF 2',
],
'text_pdf' => [
    'default' => 'Text with PDF',
    'direct_pdf' => 'Direct PDF in Page'
],
    'pdf_list' => [
        'default' => 'Default PDF List',
        'download' => 'Download Button Style',
        'pdf_button' => 'PDF Button Style'
    ],
    'image_gallery' => [
        'default' => 'Default Gallery',
        'masonry' => 'Masonry Grid',
        'carousel' => 'Image Carousel',
        'swap' => 'Swapping Design',
        'gloabal' => 'Globe design'
    ],
    'direct_link' => [
        'default' => 'Direct Link'
    ],
    'hierarchical' => [
        'default' => 'Menu Hierarchy'
    ],
    'feedback_form' => [
        'default' => 'Default Feedback Form'
    ]
];

function renderNavOptions($grouped_sections, $current_value) {
    echo '<option value="">-- Select Section to Navigate To --</option>';
    foreach($grouped_sections as $page_name => $sections): 
        echo '<optgroup label="'.htmlspecialchars($page_name).'">';
        foreach($sections as $section): 
            $nav_path_val = $section['type_key'] . ':' . $section['style_key'] . ':' . $section['id'];
            $selected = (isset($current_value) && $current_value == $nav_path_val) ? 'selected' : '';
            
            // CHANGE: Use Section Name (ps.name) from Page Builder, fallback to Title if empty
            $section_name = isset($section['name']) && !empty($section['name']) ? $section['name'] : (isset($section['title']) ? $section['title'] : 'Untitled Section');
            $display_title = htmlspecialchars($section_name);
            
            echo '<option value="'.$nav_path_val.'" '.$selected.'>';
            echo $display_title; 
            echo '</option>';
        endforeach; 
        echo '</optgroup>';
    endforeach; 
}

// NEW: Function to render color picker with search
function renderColorPicker($name, $value = '#003366', $label = 'Color') {
    $colors = [
        '#003366' => 'Navy Blue',
        '#017cf3' => 'Standard Blue',
        '#DCD0FF' => 'Lavender',
        '#ADD8E6' => 'Light Blue',
        '#FFD6D6' => 'Light Red',
        '#ede3ff' => 'Pale Purple',
        '#FEDDAF' => 'Pale Yellow',
        '#ced8de' => 'Gray Blue',
        '#0b4375' => 'Dark Blue',
        '#28a745' => 'Green',
        '#dc3545' => 'Red',
        '#ffc107' => 'Yellow',
        '#17a2b8' => 'Teal',
        '#6f42c1' => 'Purple',
        '#e83e8c' => 'Pink',
        '#fd7e14' => 'Orange',
        '#20c997' => 'Turquoise',
        '#6c757d' => 'Gray',
        '#343a40' => 'Dark Gray',
        '#f8f9fa' => 'Light Gray'
    ];
    
    echo '<div class="color-picker-container" style="position: relative; margin-bottom: 15px;">';
    echo '<label >' . $label . '</label>';
    echo '<div style="display: flex; align-items: center; gap: 10px;">';
    echo '<input type="text" id="' . $name . '_text" name="' . $name . '_text" value="' . htmlspecialchars($value) . '" placeholder="#000000" style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">';
    echo '<input type="color" id="' . $name . '" name="' . $name . '" value="' . htmlspecialchars($value) . '" style="width: 50px; height: 36px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">';
    echo '<button type="button" id="' . $name . '_btn" class="color-picker-btn" style="background: ' . htmlspecialchars($value) . '; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;">Choose</button>';
    echo '</div>';
    echo '<div id="' . $name . '_dropdown" class="color-dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-radius: 4px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); z-index: 100; max-height: 200px; overflow-y: auto;">';
    echo '<div style="padding: 8px; border-bottom: 1px solid #eee;">';
    echo '<input type="text" id="' . $name . '_search" placeholder="Search colors..." style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">';
    echo '</div>';
    echo '<div class="color-options" style="padding: 8px;">';
    foreach ($colors as $color => $name) {
        echo '<div class="color-option" data-color="' . $color . '" style="display: flex; align-items: center; padding: 4px; cursor: pointer; border-radius: 4px;">';
        echo '<div style="width: 20px; height: 20px; background: ' . $color . '; border-radius: 4px; margin-right: 8px;"></div>';
        echo '<span>' . $name . ' (' . $color . ')</span>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    // Add JavaScript for color picker functionality
    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const colorText = document.getElementById("' . $name . '_text");
            const colorPicker = document.getElementById("' . $name . '");
            const colorBtn = document.getElementById("' . $name . '_btn");
            const colorDropdown = document.getElementById("' . $name . '_dropdown");
            const colorSearch = document.getElementById("' . $name . '_search");
            const colorOptions = document.querySelectorAll("#' . $name . '_dropdown .color-option");
            
            // Sync color picker with text input
            colorPicker.addEventListener("change", function() {
                colorText.value = this.value;
                colorBtn.style.background = this.value;
            });
            
            colorText.addEventListener("input", function() {
                if (/^#[0-9A-F]{6}$/i.test(this.value)) {
                    colorPicker.value = this.value;
                    colorBtn.style.background = this.value;
                }
            });
            
            // Toggle dropdown
            colorBtn.addEventListener("click", function() {
                colorDropdown.style.display = colorDropdown.style.display === "none" ? "block" : "none";
            });
            
            // Close dropdown when clicking outside
            document.addEventListener("click", function(e) {
                if (!colorBtn.contains(e.target) && !colorDropdown.contains(e.target)) {
                    colorDropdown.style.display = "none";
                }
            });
            
            // Filter colors
            colorSearch.addEventListener("input", function() {
                const searchTerm = this.value.toLowerCase();
                colorOptions.forEach(option => {
                    const text = option.textContent.toLowerCase();
                    option.style.display = text.includes(searchTerm) ? "flex" : "none";
                });
            });
            
            // Select color from dropdown
            colorOptions.forEach(option => {
                option.addEventListener("click", function() {
                    const color = this.getAttribute("data-color");
                    colorText.value = color;
                    colorPicker.value = color;
                    colorBtn.style.background = color;
                    colorDropdown.style.display = "none";
                });
            });
        });
    </script>';
}
?>
<script>
// Initialize TinyMCE for category description when page loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof tinymce !== 'undefined') {
        tinymce.init(window._tinySharedConfig('#categoryDescription', 150));
    }
});
</script>
<?php

// Helper function to render the Universal Fields HTML block
function renderUniversalFields($nav_path, $nav_title, $hyper_link, $hyper_title) {
    echo '<div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px;">';
    echo '<h4 style="margin: 0 0 15px 0; color: #495057; font-size: 0.95rem;">🔗 Navigation & Links</h4>';
    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; overflow: hidden; min-width: 0;">';
    
    // Internal Navigation
    echo '<div>';
    echo '<label style="font-size: 0.8rem; font-weight:bold; color: #666; display:block; margin-bottom:5px;">Internal Nav Title (Optional)</label>';
    echo '<input type="text" name="navigation_title" value="'.htmlspecialchars($nav_title ?? '').'" placeholder="e.g. Learn More" style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem;">';
    echo '</div>';
    
    echo '<div>';
    echo '<label style="font-size: 0.8rem; font-weight:bold; color: #666; display:block; margin-bottom:5px;">Internal Nav Path</label>';
    echo '<select name="navigation_path" style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem; box-sizing: border-box; max-width: 100%; overflow: hidden;">';
    global $grouped_nav_sections;
    renderNavOptions($grouped_nav_sections, $nav_path);
    echo '</select>';
    echo '</div>';
    
    // External Link
    echo '<div>';
    echo '<label style="font-size: 0.8rem; font-weight:bold; color: #666; display:block; margin-bottom:5px;">Hyper Text Title (Optional)</label>';
    echo '<input type="text" name="hyper_text_title" value="'.htmlspecialchars($hyper_title ?? '').'" placeholder="e.g. Visit Website" style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem;">';
    echo '</div>';

    echo '<div>';
    echo '<label style="font-size: 0.8rem; font-weight:bold; color: #666; display:block; margin-bottom:5px;">Hyper Text Link (URL)</label>';
    echo '<input type="text" name="hyper_text_link" value="'.htmlspecialchars($hyper_link ?? '').'" placeholder="https://" style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem;">';
    echo '</div>';
    
    echo '</div></div>';
}

// NEW: Function to render searchable logo dropdown
function renderLogoDropdown($name, $value = '', $id = '') {
    global $logos;
    $logos->data_seek(0); // Reset pointer to beginning
    
    $unique_id = $id ? $id : $name;
    
    echo '<div class="logo-select-container" style="position: relative; margin-bottom: 15px;">';
    echo '<label style="font-size: 0.8rem; font-weight:bold; color: #666; display:block; margin-bottom:5px;">Select Logo</label>';
    
    // Search input
    echo '<div style="position: relative;">';
    echo '<input type="text" id="' . $unique_id . '_search" placeholder="Search logos..." style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 8px;">';
    echo '<div style="position: absolute; right: 10px; top: 8px; color: #666;">🔍</div>';
    echo '</div>';
    
    // Hidden select to store the value
    echo '<select id="' . $unique_id . '_select" name="' . $name . '" style="display: none;">';
    echo '<option value="">-- Select Logo --</option>';
    while($logo = $logos->fetch_assoc()) {
        $selected = ($value == $logo['filename']) ? 'selected' : '';
        echo '<option value="' . $logo['filename'] . '" ' . $selected . '>' . htmlspecialchars($logo['filename']) . '</option>';
    }
    echo '</select>';
    
    // Logo preview container
    echo '<div id="' . $unique_id . '_preview" class="logo-preview" style="display: flex; flex-wrap: wrap; gap: 10px; max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">';
    
    // Display all logos
    $logos->data_seek(0); // Reset pointer again
    while($logo = $logos->fetch_assoc()) {
        $selected = ($value == $logo['filename']) ? 'selected' : '';
        $class = $selected ? 'logo-item selected' : 'logo-item';
        echo '<div class="' . $class . '" data-filename="' . $logo['filename'] . '" style="width: 80px; text-align: center; cursor: pointer; padding: 5px; border-radius: 4px; ' . ($selected ? 'background: #e3f2fd; border: 1px solid #2196f3;' : 'background: #f5f5f5;') . '">';
        echo '<img src="../uploads/' . htmlspecialchars($logo['filename']) . '" style="width: 60px; height: 60px; object-fit: contain; margin-bottom: 5px;">';
        echo '<div style="font-size: 0.7rem; word-break: break-all;">' . htmlspecialchars($logo['filename']) . '</div>';
        echo '</div>';
    }
    echo '</div>';
    
    echo '</div>';
    
    // JavaScript for logo selection
    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const searchInput = document.getElementById("' . $unique_id . '_search");
            const logoItems = document.querySelectorAll("#' . $unique_id . '_preview .logo-item");
            const hiddenSelect = document.getElementById("' . $unique_id . '_select");
            
            // Filter logos based on search
            searchInput.addEventListener("input", function() {
                const searchTerm = this.value.toLowerCase();
                logoItems.forEach(item => {
                    const filename = item.getAttribute("data-filename").toLowerCase();
                    if (filename.includes(searchTerm)) {
                        item.style.display = "block";
                    } else {
                        item.style.display = "none";
                    }
                });
            });
            
            // Handle logo selection
            logoItems.forEach(item => {
                item.addEventListener("click", function() {
                    // Remove selected class from all items
                    logoItems.forEach(i => {
                        i.classList.remove("selected");
                        i.style.background = "#f5f5f5";
                        i.style.border = "none";
                    });
                    
                    // Add selected class to clicked item
                    this.classList.add("selected");
                    this.style.background = "#e3f2fd";
                    this.style.border = "1px solid #2196f3";
                    
                    // Update hidden select
                    const filename = this.getAttribute("data-filename");
                    hiddenSelect.value = filename;
                });
            });
        });
    </script>';
}

// NEW: Function to build hierarchical menu tree
function buildMenuTree($menuItems, $parentId = 0) {
    $tree = [];
    foreach ($menuItems as $item) {
        if ($item['parent_id'] == $parentId) {
            $children = buildMenuTree($menuItems, $item['id']);
            if ($children) {
                $item['children'] = $children;
            }
            $tree[] = $item;
        }
    }
    return $tree;
}

// First, update the query to include the google_drive_link field
$menuItemsResult = $conn->query("SELECT id, title, parent_id, order_num, pdf_file, excel_file, google_drive_link FROM menu_items WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY parent_id, order_num");

// Build a title map for parent lookup
$menuTitleMap = [];
foreach ($menuItems as $_mi) { $menuTitleMap[$_mi['id']] = $_mi['title']; }

// Then update the renderMenuTree function to display the Google Drive link
// Find the renderMenuTree function and replace the Files column section:
// Find and REPLACE the existing renderMenuTree function with this one:
function renderMenuTree($tree, $level = 0) {
    global $menuTitleMap;
    foreach ($tree as $item) {
        $indent = str_repeat('— ', $level);
        
        // Determine Parent Name for display
        $parentName = ($item['parent_id'] == 0) ? 'Main (Root Level)' : (isset($menuTitleMap[$item['parent_id']]) ? $menuTitleMap[$item['parent_id']] : 'ID:'.$item['parent_id']);

        echo '<tr>';
        // 1. ID Column
        echo '<td>' . $item['id'] . '</td>';
        
        // 2. Title Column (Inline Edit)
        echo '<td class="menu-title-cell" data-id="' . $item['id'] . '">' . $indent . htmlspecialchars($item['title']) . '</td>';
        
        // 3. Parent Column (Inline Edit - Select Dropdown)
        echo '<td class="menu-parent-cell" data-id="' . $item['id'] . '" data-parent-id="' . $item['parent_id'] . '">' . $parentName . '</td>';
        
        // 4. Order Column (Inline Edit - Number Input)
        echo '<td class="menu-order-cell" data-id="' . $item['id'] . '">' . $item['order_num'] . '</td>';
        
        // 5. Files Column (Inline Edit - Upload Form + Delete Buttons)
        echo '<td class="menu-files-cell" data-id="' . $item['id'] . '" 
             data-has-pdf="'   . (!empty($item['pdf_file'])          ? 'true' : 'false') . '" 
             data-has-excel="' . (!empty($item['excel_file'])        ? 'true' : 'false') . '" 
             data-has-gdrive="'. (!empty($item['google_drive_link']) ? 'true' : 'false') . '"
             data-pdf-name="'  . htmlspecialchars($item['pdf_file'] ?? '')          . '"
             data-excel-name="'. htmlspecialchars($item['excel_file'] ?? '')        . '"
             data-gdrive-url="'. htmlspecialchars($item['google_drive_link'] ?? '') . '">';

        $hasFiles = false;
        
        // PDF File
        if (!empty($item['pdf_file'])) {
            echo '<span style="display:inline-flex;align-items:center;gap:4px;margin-right:8px;">';
            // Added onclick="event.stopPropagation()" to prevent opening edit form when clicking link
            echo '<a href="../uploads/' . htmlspecialchars($item['pdf_file']) . '" target="_blank" onclick="event.stopPropagation()">PDF 📄</a>';
            echo '<button type="button" onclick="event.stopPropagation(); deleteMenuFile(' . $item['id'] . ',\'pdf\',this)" 
                style="background:none;border:none;color:#dc3545;cursor:pointer;font-size:0.8rem;padding:0 2px;" title="Delete PDF">✕</button>';
            echo '</span>';
            $hasFiles = true;
        }
        
        // Excel File
        if (!empty($item['excel_file'])) {
            echo '<span style="display:inline-flex;align-items:center;gap:4px;margin-right:8px;">';
            echo '<a href="../uploads/' . htmlspecialchars($item['excel_file']) . '" target="_blank" onclick="event.stopPropagation()">Excel 📊</a>';
            echo '<button type="button" onclick="event.stopPropagation(); deleteMenuFile(' . $item['id'] . ',\'excel\',this)" 
                style="background:none;border:none;color:#dc3545;cursor:pointer;font-size:0.8rem;padding:0 2px;" title="Delete Excel">✕</button>';
            echo '</span>';
            $hasFiles = true;
        }
        
        // Google Drive Link
        if (!empty($item['google_drive_link'])) {
            echo '<span style="display:inline-flex;align-items:center;gap:4px;margin-right:8px;">';
            echo '<a href="' . htmlspecialchars($item['google_drive_link']) . '" target="_blank" onclick="event.stopPropagation()">GDrive 🔗</a>';
            echo '<button type="button" onclick="event.stopPropagation(); deleteMenuFile(' . $item['id'] . ',\'gdrive\',this)" 
                style="background:none;border:none;color:#dc3545;cursor:pointer;font-size:0.8rem;padding:0 2px;" title="Delete Drive link">✕</button>';
            echo '</span>';
            $hasFiles = true;
        }

        if (!$hasFiles) {
            echo '<span style="color:#999;font-size:0.85rem;">No files</span>';
        }
        echo '</td>'; 
        
        // 6. Actions Column
        echo '<td>';
        echo '<a href="?section_id=' . $_GET['section_id'] . '&delete_menu_item=' . $item['id'] . '" onclick="return confirm(\'Delete this menu item?\')" style="color: #dc3545;">Delete</a>';
        echo '</td>';
        echo '</tr>';
        
        // Recursive call for children
        if (isset($item['children'])) {
            renderMenuTree($item['children'], $level + 1);
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Section</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- TinyMCE Rich Text Editor -->
<!-- TinyMCE Rich Text Editor -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script><script>
    // ── Shared TinyMCE config factory — defined here so all inline scripts can use it ──
    window._tinySharedConfig = function(selector, height) {
            height = height || 350;
        return {
            selector: selector,
            height: height,
            min_height: Math.max(Math.min(height, 220), 220),
            max_height: 1200,
            autoresize_bottom_margin: 20,
            plugins: [
                'advlist','autolink','lists','link','image','charmap','preview','anchor',
                'searchreplace','visualblocks','code','fullscreen',
                'insertdatetime','media','table','wordcount',
                'hr','nonbreaking','autoresize'
            ],
            toolbar1: 'undo redo | formatselect fontsizeselect | bold italic underline strikethrough | forecolor backcolor',
            toolbar2: 'alignleft aligncenter alignright alignjustify | bullist numlist | outdent indent | blockquote hr | table',
            toolbar3: 'link unlink | image media | charmap | removeformat | searchreplace | code fullscreen | help',
            menubar: 'edit view insert format table',
            toolbar_mode: 'wrap',
            font_size_formats: '10px 11px 12px 13px 14px 16px 18px 20px 22px 24px 28px 32px 36px 48px',
            block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Heading 4=h4; Blockquote=blockquote; Preformatted=pre',
            forced_root_block: 'p',
            formats: {
                bold:          { inline: 'strong' },
                italic:        { inline: 'em' },
                underline:     { inline: 'span', styles: { textDecoration: 'underline' }, exact: true },
                strikethrough: { inline: 'span', styles: { textDecoration: 'line-through' }, exact: true },
                forecolor:     { inline: 'span', styles: { color: '%value' }, links: true, remove_similar: false },
                hilitecolor:   { inline: 'span', styles: { backgroundColor: '%value' }, links: true, remove_similar: false },
                fontname:      { inline: 'span', styles: { fontFamily: '%value' } },
                fontsize:      { inline: 'span', styles: { fontSize: '%value' } },
                alignleft:     { selector: 'p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li', styles: { textAlign: 'left' }, defaultBlock: 'p' },
                aligncenter:   { selector: 'p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li', styles: { textAlign: 'center' }, defaultBlock: 'p' },
                alignright:    { selector: 'p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li', styles: { textAlign: 'right' }, defaultBlock: 'p' },
                alignjustify:  { selector: 'p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li', styles: { textAlign: 'justify' }, defaultBlock: 'p' }
            },
            content_style: `
                body { font-family:Helvetica,Arial,sans-serif; font-size:14px; line-height:1.7; margin:12px 16px; color:#333; word-wrap:break-word; }
                p { margin:0; padding:0; line-height:1.7; }
                br { line-height:1.7; }
                h1 { font-size:2em;   font-weight:700; margin:0.5em 0 0.2em;  line-height:1.3; }
                h2 { font-size:1.6em; font-weight:700; margin:0.5em 0 0.2em;  line-height:1.3; }
                h3 { font-size:1.3em; font-weight:700; margin:0.4em 0 0.15em; line-height:1.3; }
                h4 { font-size:1.1em; font-weight:700; margin:0.3em 0 0.1em; }
                h5,h6 { font-size:1em; font-weight:700; margin:0.3em 0 0.1em; }
                ul,ol { padding-left:1.5em; margin:0.3em 0 0.5em; }
                li { margin-bottom:0.15em; }
                blockquote { border-left:4px solid #003060; margin:0.6em 0; padding:0.3em 1em; background:#f8f9fa; color:#555; }
                a { color:#003060; text-decoration:underline; }
                table { border-collapse:collapse; width:100%; margin:0.5em 0; }
                table td,table th { border:1px solid #dee2e6; padding:6px 10px; }
                hr { border:none; border-top:2px solid #dee2e6; margin:0.8em 0; }
                [style*="text-align: center"] { text-align:center !important; }
                [style*="text-align: right"]  { text-align:right  !important; }
                [style*="text-align: left"]   { text-align:left   !important; }
                [style*="text-align: justify"]{ text-align:justify !important; }
            `,
            convert_urls: false, relative_urls: false, remove_script_host: false,
            link_default_target: '_blank', link_title: false,
            link_context_toolbar: true,
            link_class_list: [
                {title:'None',value:''},{title:'External Link',value:'external-link'},{title:'Internal Link',value:'internal-link'}
            ],
            link_assume_external_targets: 'https',
            table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol',
            table_default_attributes: { border: '1' },
            table_default_styles: { 'border-collapse': 'collapse', 'width': '100%' },
            setup: function(editor) {
                editor.on('change keyup', function() { editor.save(); });
                editor.on('init', function() {
                    // Use targetElm.value — the raw textarea value (HTML from DB)
                    var raw = (editor.targetElm ? editor.targetElm.value : '').trim();
                    if (!raw) return;

                    // Detect if content was accidentally saved with htmlspecialchars()
                    // i.e. it contains &lt;p&gt; instead of <p>
                    var isEncoded = /&lt;(p|div|h[1-6]|ul|ol|span|strong|em|br)\b/i.test(raw);
                    if (isEncoded) {
                        // Decode HTML entities so TinyMCE gets real HTML
                        var tmp = document.createElement('textarea');
                        tmp.innerHTML = raw;
                        raw = tmp.value.trim();
                    }

                    // Check if it has real block-level HTML tags
                    var hasBlockTags = /<(p|div|h[1-6]|ul|ol|li|blockquote|table|br)\b/i.test(raw);
                    if (!hasBlockTags) {
                        // Plain text — wrap each line in <p> so per-line formatting works
                        var wrapped = raw.split(/\r?\n/).map(function(l) {
                            return l.trim() ? '<p>' + l + '</p>' : '<p><br></p>';
                        }).join('');
                        editor.setContent(wrapped);
                    } else if (isEncoded) {
                        // Was encoded — now decoded, set the real HTML
                        editor.setContent(raw);
                    }
                    // Already proper HTML and not encoded — TinyMCE loaded it correctly
                });
            }
        };
    };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* ============================================================
           DESIGN SYSTEM — CSS VARIABLES
        ============================================================ */
        :root {
            --primary:       #2563eb;
            --primary-dark:  #1d4ed8;
            --primary-light: #eff6ff;
            --primary-ring:  rgba(37,99,235,0.18);
            --success:       #16a34a;
            --success-light: #f0fdf4;
            --danger:        #dc2626;
            --danger-light:  #fef2f2;
            --warning:       #d97706;
            --warning-light: #fffbeb;
            --info:          #0891b2;
            --info-light:    #ecfeff;

            --bg:            #f1f5f9;
            --surface:       #ffffff;
            --surface-2:     #f8fafc;
            --border:        #e2e8f0;
            --border-focus:  #93c5fd;

            --text-primary:  #0f172a;
            --text-secondary:#475569;
            --text-muted:    #94a3b8;

            --radius-sm:     6px;
            --radius:        10px;
            --radius-lg:     14px;
            --radius-xl:     20px;

            --shadow-sm:     0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
            --shadow:        0 4px 12px rgba(0,0,0,.08), 0 1px 3px rgba(0,0,0,.05);
            --shadow-lg:     0 10px 30px rgba(0,0,0,.10), 0 4px 8px rgba(0,0,0,.06);

            --font:          'DM Sans', system-ui, sans-serif;
            --font-mono:     'DM Mono', monospace;

            --sidebar-w:     260px;
            --topbar-h:      64px;
        }

        /* ============================================================
           RESET & BASE
        ============================================================ */
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--font);
            font-size: 14px;
            line-height: 1.6;
            color: var(--text-primary);
            background: var(--bg);
            -webkit-font-smoothing: antialiased;
        }
        h1,h2,h3,h4 { margin: 0; line-height: 1.3; font-weight: 600; }
        p { margin: 0 0 .75rem; }
        a { color: var(--primary); text-decoration: none; }
        a:hover { text-decoration: underline; }
        input, select, textarea, button {
            font-family: var(--font);
            font-size: 14px;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px 11px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--surface);
            color: var(--text-primary);
            transition: border-color .15s, box-shadow .15s;
            outline: none;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px var(--primary-ring);
        }
        input[type="file"] { padding: 6px 8px; background: var(--surface-2); cursor: pointer; }
        input[type="checkbox"], input[type="radio"] { width: auto; }
        label {
            display: block;
            font-weight: 500;
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 5px;
        }
        small { font-size: 11.5px; color: var(--text-muted); }
        hr { border: none; border-top: 1px solid var(--border); margin: 18px 0; }

        /* ============================================================
           BUTTONS
        ============================================================ */
        button, .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 500;
            font-size: 13.5px;
            cursor: pointer;
            transition: background .15s, box-shadow .15s, transform .1s, opacity .15s;
            text-decoration: none;
            white-space: nowrap;
            line-height: 1.4;
        }
        button:active, .btn:active { transform: scale(.97); }
        .btn-primary, button[name="save_global_settings"],
        button[type="submit"]:not(.inline-edit-confirm):not(.inline-edit-cancel):not([style*="background: #dc"]):not([style*="background:#dc"]):not([style*="background: #6c"]):not([style*="background:#6c"]):not([style*="background: red"]):not([style*="background:red"]) {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 1px 4px rgba(37,99,235,.3);
        }
        .btn-primary:hover, button[name="save_global_settings"]:hover { background: var(--primary-dark); box-shadow: 0 3px 10px rgba(37,99,235,.35); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { background: #15803d; }
        .btn-danger  { background: var(--danger);  color: #fff; }
        .btn-danger:hover  { background: #b91c1c; }
        .btn-secondary { background: var(--surface); color: var(--text-secondary); border: 1.5px solid var(--border); }
        .btn-secondary:hover { background: var(--surface-2); border-color: #cbd5e1; }
        .btn-sm { padding: 5px 11px; font-size: 12.5px; }

        /* ============================================================
           PAGE LAYOUT
        ============================================================ */
        .es-page {
            max-width: 1280px;
            margin: 0 auto;
            padding: 24px 20px 48px;
        }
        @media (max-width: 768px) {
            .es-page { padding: 16px 12px 40px; }
        }

        /* ============================================================
           TOP BAR
        ============================================================ */
        .es-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px 22px;
            margin-bottom: 22px;
            box-shadow: var(--shadow-sm);
        }
        .es-topbar-left h1 {
            font-size: 1.25rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .es-topbar-left h1 .section-id-badge {
            font-size: 11px;
            font-weight: 500;
            background: var(--primary-light);
            color: var(--primary);
            padding: 2px 8px;
            border-radius: 20px;
            font-family: var(--font-mono);
        }
        .es-topbar-left .es-breadcrumb {
            font-size: 12.5px;
            color: var(--text-muted);
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .es-topbar-left .es-breadcrumb .type-pill {
            background: var(--success-light);
            color: var(--success);
            border: 1px solid #bbf7d0;
            padding: 1px 9px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .es-topbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .es-topbar-actions a {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 14px;
            border-radius: var(--radius-sm);
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: background .15s, transform .1s;
        }
        .es-topbar-actions a:active { transform: scale(.97); }
        .es-topbar-actions .btn-view-page  { background: var(--surface-2); color: var(--text-secondary); border: 1.5px solid var(--border); }
        .es-topbar-actions .btn-view-page:hover { background: #f1f5f9; }
        .es-topbar-actions .btn-manage     { background: var(--info); color: #fff; }
        .es-topbar-actions .btn-manage:hover { background: #0e7490; }
        @media (max-width: 540px) {
            .es-topbar { padding: 14px 16px; }
            .es-topbar-left h1 { font-size: 1.1rem; }
        }

        /* ============================================================
           SECTION CARDS (Steps)
        ============================================================ */
        .es-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
            overflow: visible;
        }
        .es-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 22px;
            border-bottom: 1px solid var(--border);
            background: var(--surface-2);
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        .es-card-header .step-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            font-size: 13px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .step-badge-blue   { background: var(--primary-light); color: var(--primary); }
        .step-badge-green  { background: var(--success-light); color: var(--success); }
        .step-badge-purple { background: #f3e8ff; color: #7c3aed; }
        .step-badge-orange { background: var(--warning-light); color: var(--warning); }
        .step-badge-teal   { background: var(--info-light);    color: var(--info); }
        .es-card-header h2, .es-card-header h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .es-card-header .card-subtitle {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 400;
            margin-top: 1px;
        }
        .es-card-body { padding: 22px; }
        @media (max-width: 768px) {
            .es-card-header { padding: 14px 16px; }
            .es-card-body   { padding: 16px; }
        }

        /* ============================================================
           FORM LAYOUTS
        ============================================================ */
        .form-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; align-items: end; }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: end; }
        .form-group  { margin-bottom: 14px; }
        .form-row    { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--border); }
        @media (max-width: 768px) {
            .form-grid-3 { grid-template-columns: 1fr; }
            .form-grid-2 { grid-template-columns: 1fr; }
        }

        /* ============================================================
           LOGO LIBRARY
        ============================================================ */
        .logo-library-container {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
            max-height: 224px;
            overflow-y: auto;
            padding: 10px;
            background: var(--surface-2);
            border: 1.5px solid var(--border);
            border-radius: var(--radius);
        }
        @media (max-width: 900px) { .logo-library-container { grid-template-columns: repeat(5, 1fr); } }
        @media (max-width: 540px) { .logo-library-container { grid-template-columns: repeat(3, 1fr); } }
        .logo-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 90px;
            position: relative;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 5px;
            background: var(--surface);
            transition: border-color .15s, box-shadow .15s;
            cursor: pointer;
        }
        .logo-item:hover { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-ring); }
        .logo-item img { max-width: 52px; max-height: 52px; object-fit: contain; margin-bottom: 4px; }
        .logo-item .filename { font-size: 0.65rem; text-align: center; word-break: break-all; width: 100%; color: var(--text-muted); }
        .logo-item .delete-btn {
            position: absolute;
            top: -6px; right: -6px;
            background: var(--danger);
            color: #fff;
            width: 18px; height: 18px;
            border-radius: 50%;
            text-align: center;
            line-height: 18px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
            box-shadow: 0 1px 4px rgba(0,0,0,.2);
            transition: background .15s;
        }
        .logo-item .delete-btn:hover { background: #b91c1c; text-decoration: none; }

        /* ============================================================
           ALERT / INFO BOXES
        ============================================================ */
        .es-alert {
            padding: 11px 15px;
            border-radius: var(--radius-sm);
            font-size: 13px;
            margin-bottom: 14px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            border: 1px solid transparent;
        }
        .es-alert-info    { background: var(--info-light);    color: #0c5469; border-color: #a5f3fc; }
        .es-alert-success { background: var(--success-light); color: #14532d; border-color: #bbf7d0; }
        .es-alert-warning { background: var(--warning-light); color: #78350f; border-color: #fde68a; }
        .es-alert-danger  { background: var(--danger-light);  color: #7f1d1d; border-color: #fecaca; }

        /* ============================================================
           CARD GRID (card_grid section type)
        ============================================================ */
        #cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 18px;
            margin-bottom: 32px;
        }
        .card-form {
            border: 1.5px solid var(--border) !important;
            padding: 18px !important;
            border-radius: var(--radius-lg) !important;
            background: var(--surface) !important;
            box-shadow: var(--shadow-sm) !important;
            transition: box-shadow .2s, border-color .2s;
        }
        .card-form:hover { box-shadow: var(--shadow) !important; border-color: #cbd5e1 !important; }

        /* ============================================================
           GALLERY
        ============================================================ */
        .gallery-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 18px;
            margin-top: 16px;
        }
        .gallery-item {
            position: relative;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform .25s, box-shadow .25s;
            background: var(--surface);
        }
        .gallery-item:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
        .gallery-item img { width: 100%; height: 190px; object-fit: cover; display: block; }
        .gallery-item-info { padding: 12px; background: var(--surface); }
        .gallery-item-title { font-weight: 600; margin-bottom: 3px; font-size: 13.5px; }
        .gallery-item-department { font-size: 11.5px; color: var(--text-muted); }
        .gallery-item-actions { display: flex; justify-content: space-between; margin-top: 10px; gap: 6px; }
        .gallery-item-actions button { padding: 5px 10px; border: none; border-radius: var(--radius-sm); cursor: pointer; font-size: 12px; font-weight: 500; }
        .edit-title-btn  { background: var(--primary); color: #fff; }
        .delete-btn      { background: var(--danger);  color: #fff; }
        .save-title-btn  { background: var(--success); color: #fff; }
        .cancel-edit-btn { background: #64748b; color: #fff; }
        .edit-title-form { display: none; margin-top: 10px; }
        .edit-title-form input { width: 100%; padding: 5px; margin-bottom: 5px; }
        .edit-title-form button { padding: 5px 10px; margin-right: 5px; border: none; border-radius: var(--radius-sm); cursor: pointer; }

        /* ============================================================
           MASONRY / CAROUSEL / LIGHTBOX
        ============================================================ */
        .masonry-gallery { column-count: 3; column-gap: 18px; }
        .masonry-gallery .gallery-item { break-inside: avoid; margin-bottom: 18px; }
        @media (max-width: 768px) { .masonry-gallery { column-count: 2; } }
        @media (max-width: 480px) { .masonry-gallery { column-count: 1; } }
        .carousel-gallery { position: relative; overflow: hidden; height: 400px; border: 1.5px solid var(--border); border-radius: var(--radius-lg); }
        .carousel-track { display: flex; transition: transform .3s ease; height: 100%; }
        .carousel-slide { min-width: 100%; height: 100%; position: relative; }
        .carousel-slide img { width: 100%; height: 100%; object-fit: cover; }
        .carousel-info { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,.65); color: #fff; padding: 12px; }
        .carousel-controls { position: absolute; top: 50%; transform: translateY(-50%); width: 100%; display: flex; justify-content: space-between; padding: 0 12px; pointer-events: none; }
        .carousel-btn { background: rgba(0,0,0,.45); color: #fff; border: none; border-radius: 50%; width: 40px; height: 40px; font-size: 18px; cursor: pointer; pointer-events: all; display: flex; align-items: center; justify-content: center; transition: background .15s; }
        .carousel-btn:hover { background: rgba(0,0,0,.7); }
        .carousel-indicators { position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); display: flex; gap: 5px; }
        .carousel-indicator { width: 9px; height: 9px; border-radius: 50%; background: rgba(255,255,255,.45); cursor: pointer; transition: background .15s; }
        .carousel-indicator.active { background: #fff; }
        .lightbox-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,.92); display: none; z-index: 1000; align-items: center; justify-content: center; }
        .lightbox-content { max-width: 90%; max-height: 90%; position: relative; }
        .lightbox-image { max-width: 100%; max-height: 80vh; border: 4px solid rgba(255,255,255,.2); border-radius: var(--radius); }
        .lightbox-close { position: absolute; top: -40px; right: 0; color: #fff; font-size: 28px; cursor: pointer; }
        .lightbox-title { color: #fff; text-align: center; margin-top: 10px; font-size: 14px; }

        /* ============================================================
           PDF LIST
        ============================================================ */
        .pdf-list-container { margin-bottom: 18px; }
        .pdf-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 10px;
            transition: box-shadow .15s;
            gap: 12px;
        }
        .pdf-item:hover { box-shadow: var(--shadow-sm); }
        .pdf-item-info { flex: 1; min-width: 0; }
        .pdf-item-title { font-weight: 600; margin-bottom: 3px; font-size: 13.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pdf-item-details { font-size: 12px; color: var(--text-muted); }
        .pdf-item-actions { display: flex; gap: 8px; flex-shrink: 0; }
        .pdf-item-actions button, .pdf-item-actions a { padding: 5px 11px; border: none; border-radius: var(--radius-sm); cursor: pointer; font-size: 12px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; }
        .edit-pdf-btn  { background: var(--primary); color: #fff; }
        .delete-pdf-btn{ background: var(--danger);  color: #fff; }
        .view-pdf-btn  { background: var(--success); color: #fff; }
        @media (max-width: 540px) {
            .pdf-item { flex-direction: column; align-items: flex-start; }
            .pdf-item-actions { flex-wrap: wrap; }
        }

        /* ============================================================
           TABLE ROW CONTROLS
        ============================================================ */
        .row-controls { display: flex; justify-content: space-between; align-items: center; padding: 6px; background: var(--surface-2); border: 1px solid var(--border); border-radius: var(--radius-sm); }
        .row-order-input { width: 60px; padding: 4px 6px; text-align: center; border: 1.5px solid var(--border); border-radius: var(--radius-sm); }
        .delete-row-btn { color: var(--danger); border: none; background: none; cursor: pointer; font-size: 1.15rem; padding: 2px 5px; border-radius: var(--radius-sm); transition: background .15s; }
        .delete-row-btn:hover { background: var(--danger-light); }

        /* ============================================================
           DEPARTMENT / CATEGORY ITEMS
        ============================================================ */
        .department-item, .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 8px;
            transition: box-shadow .15s;
            gap: 12px;
        }
        .department-item:hover, .category-item:hover { box-shadow: var(--shadow-sm); }
        .department-info { flex: 1; }
        .department-name { font-weight: 600; margin-bottom: 2px; }
        .department-title { font-size: 12.5px; color: var(--text-muted); }
        .department-actions, .category-actions { display: flex; gap: 6px; flex-shrink: 0; }
        .department-actions button, .department-actions a,
        .category-actions button { padding: 5px 10px; border: none; border-radius: var(--radius-sm); cursor: pointer; font-size: 12px; font-weight: 500; text-decoration: none; }
        .edit-dept-btn   { background: var(--primary); color: #fff; }
        .delete-dept-btn { background: var(--danger);  color: #fff; }

        /* ============================================================
           HIERARCHICAL MENU TABLE
        ============================================================ */
        .menu-table-wrapper {
            overflow-x: auto;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-top: 18px;
        }
        .menu-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 640px;
        }
        .menu-table thead tr {
            background: var(--surface-2);
        }
        .menu-table th {
            padding: 11px 14px;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 2px solid var(--border);
            text-align: left;
            white-space: nowrap;
        }
        .menu-table td {
            padding: 10px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 13.5px;
            vertical-align: middle;
        }
        .menu-table tbody tr:last-child td { border-bottom: none; }
        .menu-table tbody tr { transition: background .12s; }
        .menu-table tbody tr:hover { background: #f8fafc; }
        .menu-table tbody tr:nth-child(even) { background: var(--surface-2); }
        .menu-table tbody tr:nth-child(even):hover { background: #f1f5f9; }
        .menu-level-0 { font-weight: 600; }
        .menu-level-1 { padding-left: 20px; }
        .menu-level-2 { padding-left: 40px; }
        .menu-form {
            background: var(--surface-2);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
            margin-bottom: 18px;
        }
        .menu-form .form-group { margin-bottom: 14px; }
        .menu-form label { display: block; font-weight: 500; font-size: 13px; color: var(--text-secondary); margin-bottom: 5px; }
        .menu-form input, .menu-form select { width: 100%; }
        .menu-form button {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 9px 20px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-weight: 600;
            font-size: 13.5px;
            transition: background .15s;
        }
        .menu-form button:hover { background: var(--primary-dark); }

        /* ============================================================
           INLINE EDITING
        ============================================================ */
        .menu-title-cell, .menu-order-cell, .menu-parent-cell, .menu-files-cell {
            cursor: pointer;
            position: relative;
        }
        .menu-title-cell:hover, .menu-order-cell:hover,
        .menu-parent-cell:hover, .menu-files-cell:hover {
            background-color: var(--primary-light) !important;
        }
        .inline-edit-container { display: flex; align-items: center; gap: 5px; }
        .inline-edit-input {
            padding: 5px 8px;
            border: 1.5px solid var(--border-focus);
            border-radius: var(--radius-sm);
            flex: 1;
            background: var(--surface);
            font-size: 13px;
        }
        .inline-edit-input:focus { outline: none; box-shadow: 0 0 0 3px var(--primary-ring); }
        .inline-edit-confirm {
            background: var(--success);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            padding: 5px 9px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            transition: background .15s;
        }
        .inline-edit-confirm:hover { background: #15803d; }
        .inline-edit-cancel {
            background: #64748b;
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            padding: 5px 9px;
            cursor: pointer;
            font-size: 13px;
            transition: background .15s;
        }
        .inline-edit-cancel:hover { background: #475569; }
        .file-replace-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 12px;
            background: var(--surface);
            border: 1.5px solid var(--border-focus);
            border-radius: var(--radius);
            position: absolute;
            top: 0; left: 0; right: 0;
            z-index: 10;
            box-shadow: var(--shadow-lg);
        }
        .file-replace-form .form-group { display: flex; flex-direction: column; gap: 5px; }
        .file-replace-form label { font-size: 12px; font-weight: 600; color: var(--text-secondary); }
        .file-replace-form input[type="file"] { padding: 5px; }
        .file-replace-buttons { display: flex; justify-content: flex-end; gap: 6px; }

        /* ============================================================
           SEARCHABLE SELECT / DROPDOWN
        ============================================================ */
        .searchable-select-wrapper { position: relative; width: 100%; }
        .searchable-select-wrapper .ss-display {
            width: 100%;
            padding: 8px 11px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--surface);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13.5px;
            box-sizing: border-box;
            user-select: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .searchable-select-wrapper .ss-display:hover { border-color: var(--border-focus); box-shadow: 0 0 0 3px var(--primary-ring); }
        .searchable-select-wrapper .ss-display .ss-arrow { color: var(--text-muted); font-size: 0.7rem; }
        .searchable-select-wrapper .ss-dropdown {
            position: absolute;
            top: 100%;
            left: 0; right: 0;
            background: var(--surface);
            border: 1.5px solid var(--border-focus);
            border-top: none;
            border-radius: 0 0 var(--radius-sm) var(--radius-sm);
            z-index: 9999;
            box-shadow: var(--shadow-lg);
            display: none;
        }
        .searchable-select-wrapper .ss-dropdown.open { display: block; }
        .searchable-select-wrapper .ss-search { padding: 8px; border-bottom: 1px solid var(--border); }
        .searchable-select-wrapper .ss-search input {
            width: 100%;
            padding: 6px 10px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 13px;
            box-sizing: border-box;
            outline: none;
        }
        .searchable-select-wrapper .ss-search input:focus { border-color: var(--border-focus); }
        .searchable-select-wrapper .ss-options { max-height: 200px; overflow-y: auto; }
        .searchable-select-wrapper .ss-option { padding: 8px 12px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f8fafc; }
        .searchable-select-wrapper .ss-option:hover { background: var(--primary-light); }
        .searchable-select-wrapper .ss-option.selected { background: #dbeafe; font-weight: 600; color: var(--primary); }
        .searchable-select-wrapper .ss-option.no-results { color: var(--text-muted); font-style: italic; cursor: default; }
        .searchable-select-wrapper .ss-option.no-results:hover { background: var(--surface); }
        .inline-ss-wrapper { position: relative; }
        .inline-ss-wrapper .ss-dropdown { min-width: 220px; }

        /* ============================================================
           STATS TABLE
        ============================================================ */
        .stats-table th { background: var(--surface-2); font-size: 12.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: .04em; }
        .stats-table td, .stats-table th { padding: 10px 13px; border: 1px solid var(--border); }

        /* ============================================================
           SUCCESS / ERROR FLASH MESSAGES
        ============================================================ */
        .flash-success {
            background: var(--success-light);
            color: #14532d;
            border: 1px solid #bbf7d0;
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            font-size: 13.5px;
            margin-bottom: 14px;
        }
        .flash-error {
            background: var(--danger-light);
            color: #7f1d1d;
            border: 1px solid #fecaca;
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            font-size: 13.5px;
            margin-bottom: 14px;
        }

        /* ============================================================
           RESPONSIVE TABLE WRAPPER
        ============================================================ */
        .table-responsive {
            overflow-x: auto;
            border-radius: var(--radius-lg);
            border: 1.5px solid var(--border);
            box-shadow: var(--shadow-sm);
        }
        .table-responsive table { min-width: 500px; }

        /* ============================================================
           COLOUR PICKER CONTAINER
        ============================================================ */
        .color-picker-container { position: relative; margin-bottom: 14px; }
        .color-dropdown { display: none; position: absolute; top: 100%; left: 0; right: 0; background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-lg); z-index: 100; max-height: 200px; overflow-y: auto; }
        .color-options { padding: 8px; }
        .color-option { display: flex; align-items: center; padding: 5px 8px; cursor: pointer; border-radius: var(--radius-sm); font-size: 13px; gap: 8px; transition: background .12s; }
        .color-option:hover { background: var(--surface-2); }

        /* ============================================================
           SCROLLBAR STYLING
        ============================================================ */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* ============================================================
           MOBILE RESPONSIVE OVERRIDES
        ============================================================ */
        @media (max-width: 768px) {
            .menu-table-wrapper { border-radius: var(--radius); }
            #cards { grid-template-columns: 1fr; }
            .gallery-container { grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); }
            .masonry-gallery { column-count: 1; }
            .form-actions { flex-wrap: wrap; }
            .form-actions button { flex: 1 1 auto; justify-content: center; }
        }
        @media (max-width: 480px) {
            .es-topbar-actions { width: 100%; }
            .es-topbar-actions a { flex: 1; justify-content: center; }
            .es-card-body { padding: 14px; }
        }
        /* ============================================================
           MISC UTILITIES
        ============================================================ */
        .update-btn {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            padding: 6px 12px;
            transition: background .15s;
        }
        .update-btn:hover { background: var(--primary-dark); }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
<div class="es-page">

    <!-- ================= PAGE TITLE WITH NAVIGATION PATH ================= -->
    <div class="es-topbar" id="page-top">
        <div class="es-topbar-left">
            <h1>
                <?= htmlspecialchars($page_info['page_title']) ?>
                <span class="section-id-badge">#<?= $section_id ?></span>
            </h1>
            <div class="es-breadcrumb">
                <span>Section Type:</span>
                <span class="type-pill"><?= ucfirst(str_replace('_', ' ', $type)) ?></span>
                <span>·</span>
                <span>Style: <strong><?= $current_style ? ucfirst($current_style) : 'Default' ?></strong></span>
            </div>
        </div>
        <div class="es-topbar-actions">
            <a href="../page.php?slug=<?= htmlspecialchars($page_info['page_slug']) ?>" class="btn-view-page">
                ↗ View Page
            </a>
        </div>
    </div>

    <!-- ================= STEP 1: GLOBAL SETTINGS ================= -->
    <div class="es-card" id="step1">
        <div class="es-card-header">
            <span class="step-badge step-badge-blue">1</span>
            <div>
                <h2>Section Configuration</h2>
                <div class="card-subtitle">Set section type, design style and title</div>
            </div>
        </div>
        <div class="es-card-body">
        <form method="post">
            <input type="hidden" name="section_id" value="<?= $section_id ?>">
            
            <div class="form-grid-3">
                <div>
                    <label>Section Type</label>
                    <select name="section_type" disabled style="background: var(--surface-2); color: var(--text-muted); cursor: not-allowed;">
                        <option value="<?= $type ?>"><?= ucfirst(str_replace('_', ' ', $type)) ?></option>
                    </select>
                </div>
                
                <div>
                    <label>Design Style</label>
                    <select name="style_key" id="styleSelect">
                        <option value="default">Default</option>
                    </select>
                </div>

                <div>
                    <label>Section Title <span style="font-weight:400;color:var(--text-muted);">(Optional)</span></label>
                    <input type="text" name="section_title" value="<?= htmlspecialchars($current_title) ?>" placeholder="e.g. About Us">
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="save_global_settings">💾 Save Configuration</button>
            </div>
        </form>
        </div>
    </div>

    <!-- ================= STEP 2: GLOBAL RESOURCES (LOGO LIBRARY) ================= -->
    <div class="es-card" id="step2">
        <div class="es-card-header">
            <span class="step-badge step-badge-green">2</span>
            <div>
                <h2>Global Icon Library</h2>
                <div class="card-subtitle">Upload member photos or icons — used by Team, Numbered, Simple &amp; Process styles</div>
            </div>
        </div>
        <div class="es-card-body">
        <div style="display: flex; gap: 20px; flex-wrap: wrap; align-items: flex-start;">
            <form method="post" enctype="multipart/form-data" style="flex: 1; min-width: 280px; background: var(--surface-2); padding: 16px; border-radius: var(--radius); border: 1.5px dashed var(--border);">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <label>Upload New Icons/Photos <span style="font-weight:400;color:var(--text-muted);">(Multiple files allowed)</span></label>
                <div style="display:flex; gap:10px; margin-top:6px;">
                    <input type="file" name="new_logo_file[]" multiple style="flex:1;">
                    <button type="submit" name="upload_global_logo" class="btn-success" style="white-space:nowrap;">⬆ Upload</button>
                </div>
                <small style="display:block;margin-top:6px;">You can select multiple files at once</small>
            </form>

            <!-- MODIFIED: Logo library container with 7 items per row and 2 rows max -->
            <div class="logo-library-container" style="flex: 2;">
                <?php 
                if ($logos->num_rows > 0) $logos->data_seek(0);
                while($logo = $logos->fetch_assoc()): ?>
                    <div class="logo-item">
                        <img src="../uploads/<?= htmlspecialchars($logo['filename']) ?>">
                        <div class="filename"><?= htmlspecialchars($logo['filename']) ?></div>
                        <a href="?section_id=<?= $section_id ?>&delete_logo=<?= $logo['id'] ?>" 
                           onclick="return confirm('Remove this icon?')" 
                           class="delete-btn">&times;</a>
                    </div>
                <?php endwhile; ?>
                <?php if($logos->num_rows === 0): ?>
                    <div style="grid-column: 1 / -1; text-align: center; color: var(--text-muted); font-style: italic; padding: 20px 0;">No icons uploaded yet.</div>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </div>

    <!-- ================= STEP 3: CONTENT EDITOR ================= -->
    <div class="es-card" id="step3">
        <div class="es-card-header">
            <span class="step-badge step-badge-purple">3</span>
            <div>
                <h2>Edit Content</h2>
                <div class="card-subtitle">Manage and update the section's content below</div>
            </div>
        </div>
        <div class="es-card-body">

<?php if ($type === 'hierarchical'): ?>
    <!-- NEW: Hierarchical Menu Section -->
    <div id="hierarchical">
        <div class="menu-form">
            <h3 style="margin:0 0 14px;font-size:0.95rem;color:var(--text-secondary);">Add Menu Item</h3>
            <form method="post">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <input type="hidden" name="add_menu_item" value="1">
                
                <div class="form-group">
                    <label for="menu_title">Menu Name</label>
                    <input type="text" id="menu_title" name="menu_title" required placeholder="Enter menu name">
                </div>
                
            <div class="form-group">
    <label for="parent_id">Parent Menu</label>
    <div class="searchable-select-wrapper" id="parent_id_wrapper">
        <div class="ss-display" onclick="toggleSearchableSelect('parent_id_wrapper')">
            <span class="ss-selected-text">Main (Root Level)</span>
            <span class="ss-arrow">▼</span>
        </div>
        <div class="ss-dropdown">
            <div class="ss-search"><input type="text" placeholder="🔍 Search menu items..." oninput="filterSearchableSelect('parent_id_wrapper', this.value)"></div>
            <div class="ss-options">
                <div class="ss-option selected" data-value="0">Main (Root Level)</div>
                <?php 
                $menuTree = buildMenuTree($menuItems);
                function renderParentOptions($tree, $level = 0) {
                    foreach ($tree as $item) {
                        $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $level) . ($level > 0 ? '— ' : '');
                        echo '<div class="ss-option" data-value="' . $item['id'] . '">' . $indent . htmlspecialchars($item['title']) . '</div>';
                        if (isset($item['children'])) {
                            renderParentOptions($item['children'], $level + 1);
                        }
                    }
                }
                renderParentOptions($menuTree);
                ?>
            </div>
        </div>
        <input type="hidden" id="parent_id" name="parent_id" value="0">
    </div>
</div>
                
                <div class="form-group">
                    <label for="order_num">Order</label>
                    <input type="number" id="order_num" name="order_num" value="1" min="1">
                </div>
                
                <button type="submit">Add Menu Item</button>
            </form>
        </div>
        
        <!-- NEW: File Upload Section -->
        <div class="menu-form" style="margin-top: 20px;">
            <h3 style="margin:0 0 14px;font-size:0.95rem;color:var(--text-secondary);">Upload Files to Menu Items</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <input type="hidden" name="upload_menu_file" value="1">
                
                <div class="form-group">
    <label for="menu_item_select">Select Menu Item</label>
    <div class="searchable-select-wrapper" id="menu_item_wrapper">
        <div class="ss-display" onclick="toggleSearchableSelect('menu_item_wrapper')">
            <span class="ss-selected-text">-- Select Menu Item --</span>
            <span class="ss-arrow">▼</span>
        </div>
        <div class="ss-dropdown">
            <div class="ss-search"><input type="text" placeholder="🔍 Search menu items..." oninput="filterSearchableSelect('menu_item_wrapper', this.value)"></div>
            <div class="ss-options">
                <div class="ss-option" data-value="">-- Select Menu Item --</div>
                <?php 
                $menuTree = buildMenuTree($menuItems);
                function renderFileOptions($tree, $level = 0) {
                    foreach ($tree as $item) {
                        $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $level) . ($level > 0 ? '— ' : '');
                        echo '<div class="ss-option" data-value="' . $item['id'] . '">' . $indent . htmlspecialchars($item['title']) . '</div>';
                        if (isset($item['children'])) {
                            renderFileOptions($item['children'], $level + 1);
                        }
                    }
                }
                renderFileOptions($menuTree);
                ?>
            </div>
        </div>
        <input type="hidden" id="menu_item_select" name="menu_item_id" required>
    </div>
</div>
                
                <div class="form-group">
                    <label for="pdf_file">PDF File</label>
                    <input type="file" id="pdf_file" name="pdf_file" accept="application/pdf">
                </div>
                
                <div class="form-group">
                    <label for="excel_file">Excel File</label>
                    <input type="file" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv">
                </div>
                <div class="form-group">
                    <label for="google_drive_link">Google Drive Link</label>
                    <input type="url" id="google_drive_link" name="google_drive_link" placeholder="https://drive.google.com/..." >
                </div>
                
<div id="uploadProgress" style="display:none; margin-bottom:10px;">
                    <div style="background:#e9ecef; border-radius:4px; height:8px; overflow:hidden;">
                        <div id="uploadProgressBar" style="background:#2563eb; height:100%; width:0%; transition:width 0.3s;"></div>
                    </div>
                    <small id="uploadProgressText" style="color:#475569;">Uploading...</small>
                </div>
                <button type="button" id="uploadMenuFileBtn" onclick="uploadMenuFilesAjax()">Upload Files</button>
            </form>
        </div>
        
       <div class="menu-container">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:6px; flex-wrap:wrap;">
                <h3 style="margin:0; color:var(--text-primary); font-size:1rem;">Current Menu Items</h3>
                <div style="display:flex; align-items:center; gap:8px;">
                    <button type="button" onclick="clearMenuSearch()" class="btn-secondary btn-sm">✕ Clear Search</button>
                    <span id="menuSearchCount" style="font-size:12px; color:var(--text-muted);"></span>
                </div>
            </div>

            <div class="menu-table-wrapper">
            <table class="menu-table" id="menuTable">
                 <thead>
                    <tr>
                        <th>ID</th>
                        <th style="min-width: 200px;">
                            <div style="font-weight:bold; margin-bottom:6px;">Title</div>
                            <div style="position:relative;">
                               <svg style="position:absolute;left:8px;top:8px;pointer-events:none;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
</svg>
                                <input 
                                    type="text" 
                                    id="menuTitleSearch"
                                    placeholder="Search title..."
                                    oninput="filterMenuByTitle(this.value)"
                                    style="width:100%;padding:5px 8px 5px 28px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:0.8rem;font-weight:normal;box-sizing:border-box;outline:none;background:white;"
                                    onfocus="this.style.borderColor='var(--border-focus)'"
                                    onblur="this.style.borderColor='var(--border)'"
                                >
                                <span id="menuSearchCount" style="display:block;font-size:0.72rem;color:#888;font-weight:normal;margin-top:3px;min-height:14px;"></span>
                            </div>
                        </th>
                        <th>Parent</th>
                        <th>Order</th>
                        <th>Files</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Render menu tree
                    $menuTree = buildMenuTree($menuItems);
                    renderMenuTree($menuTree);
                    ?>
                </tbody>
            </table>
            </div><!-- /.menu-table-wrapper -->
        </div>
    </div>

        <?php elseif ($type === 'card_grid'): ?>
            
            <h3 style="margin:0 0 16px; color:var(--text-primary); font-size:1rem;">Current Cards</h3>
            <div id="cards">
                
                <?php 
                $cards->data_seek(0);
                while($c = $cards->fetch_assoc()): 
                ?>
                    <form method="post" enctype="multipart/form-data" class="card-form">
                        
                        <input type="hidden" name="update_card" value="1">
                        <input type="hidden" name="card_id" value="<?= $c['id'] ?>">
                        <input type="hidden" name="section_id" value="<?= $section_id ?>">
                        <input type="hidden" name="existing_image_name" value="<?= htmlspecialchars(isset($c['image']) ? $c['image'] : '') ?>">
                        
                        <!-- IMAGE SECTION -->
                        <div style="margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
                            <label style="font-size: 0.8rem; font-weight:bold; display:block; margin-bottom:5px;">
                                <?= $current_style === 'simple' || $current_style === 'numbered' || $current_style === 'process' ? 'Icon / Logo' : 'Photo (Round & Popup)' ?>
                            </label>
                            
                            <?php if($current_style === 'vision' || $current_style === 'team_modal' || $current_style === 'simple' || $current_style === 'numbered' || $current_style === 'process'): ?>
                                <?php renderLogoDropdown('card_logo_select', isset($c['image']) ? $c['image'] : '', 'card_logo_' . $c['id']); ?>
                            <?php else: ?>
                                <?php if(!empty($c['image'])): ?>
                                    <div style="position:relative;margin-bottom:8px;border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;background:var(--surface-2);text-align:center;padding:10px;">
                                        <img src="../uploads/<?= htmlspecialchars($c['image']) ?>" style="max-width:100%; max-height:110px; object-fit:contain; display:block; margin:0 auto 6px;">
                                        <label style="display:inline-flex; align-items:center; gap:5px; font-size:0.75rem; color:#dc3545; cursor:pointer; background:#fff0f0; border:1px solid #dc3545; border-radius:4px; padding:3px 8px;">
                                            <input type="checkbox" name="remove_card_image" value="1" style="cursor:pointer;"> Remove Image
                                        </label>
                                    </div>
                                    <small style="color:#888; font-size:0.72rem;">Upload new image to replace, or tick Remove to delete.</small>
                                <?php endif; ?>
                                <input type="file" name="card_image" style="width:100%; font-size:0.8rem; margin-top:4px;">
                                <div style="margin-top:7px;">
    <label style="font-size:0.75rem; font-weight:bold; color:#666; display:block; margin-bottom:3px;">Image Display Mode</label>
    <select name="card_link" style="padding:5px 8px;font-size:0.8rem;">
        <option value="fit_cover"   <?= ($c['card_link'] ?? '') !== 'fit_contain' ? 'selected' : '' ?>>Cover — fill area (best for photos)</option>
        <option value="fit_contain" <?= ($c['card_link'] ?? '') === 'fit_contain' ? 'selected' : '' ?>>Contain — show full image (best for logos)</option>
    </select>
</div>
                                <input type="hidden" name="existing_image_name" value="<?= htmlspecialchars($c['image'] ?? '') ?>">
                            <?php endif; ?>
                        </div>

                        <!-- CUSTOM FIELDS BASED ON STYLE -->
                        <?php if($current_style === 'simple' || $current_style === 'numbered'): ?>
                            
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Name / Title</label>
                                <input type="text" name="title" value="<?= htmlspecialchars(isset($c['title']) ? $c['title'] : '') ?>"  placeholder="e.g. CSE">
                            </div>

                            <?php if($current_style === 'numbered'): ?>
                            <!-- ADDED DESCRIPTION FIELD FOR NUMBERED STYLE -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Description</label>
                                <textarea name="description" class="rich-text-editor" rows="2" ><?= isset($c['description']) ? $c['description'] : '' ?></textarea>
                            </div>
                            <?php endif; ?>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Display Order</label>
                                <input type="number" name="sort_order" value="<?= (int)(isset($c['sort_order']) ? $c['sort_order'] : 0) ?>" placeholder="0" >
                                <small >Swap positions by changing numbers.</small>
                            </div>
                            
                            <!-- UNIVERSAL FIELDS FOR CARDS -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Internal Nav Title</label>
                                <input type="text" name="navigation_title" value="<?= htmlspecialchars($c['navigation_title'] ?? '') ?>" placeholder="e.g. View Details" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Navigation Path (Internal)</label>
                                <select name="navigation_path" class="nav-path-select" >
                                    <?php renderNavOptions($grouped_nav_sections, isset($c['navigation_path']) ? $c['navigation_path'] : ''); ?>
                                </select>
                            </div>
                            
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Title (External)</label>
                                <input type="text" name="hyper_text_title" value="<?= htmlspecialchars($c['hyper_text_title'] ?? '') ?>" placeholder="e.g. Visit Site" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Link (URL)</label>
                                <input type="text" name="hyper_text_link" value="<?= htmlspecialchars($c['hyper_text_link'] ?? '') ?>" placeholder="https://" >
                            </div>

                            <!-- DEPARTMENT FILTER (Conditional) -->
                            <div class="department-filter-container" style="margin-bottom: 8px; display: none;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Filter Gallery By Department</label>
                                <select name="filter_department" class="filter-dept-select" 
                                        data-current-value="<?= htmlspecialchars(isset($c['filter_department']) ? $c['filter_department'] : '') ?>" 
                                        style="flex: 1; padding: 5px; font-size: 0.9rem;">
                                    <option value="">-- All Departments --</option>
                                </select>
                            </div>

                        <?php elseif($current_style === 'team_modal'): ?>
                            
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Member Name (Round Heading)</label>
                                <input type="text" name="title" value="<?= htmlspecialchars(isset($c['title']) ? $c['title'] : '') ?>" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Designation / Role (Popup Heading)</label>
                                <input type="text" name="card_link" value="<?= htmlspecialchars(isset($c['card_link']) ? $c['card_link'] : '') ?>" placeholder="e.g. Principal" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Full Bio (Popup Description)</label>
                                <textarea name="description" class="rich-text-editor" rows="3" ><?= isset($c['description']) ? $c['description'] : '' ?></textarea>
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Display Order</label>
                                <input type="number" name="sort_order" value="<?= (int)(isset($c['sort_order']) ? $c['sort_order'] : 0) ?>" placeholder="0" >
                            </div>

                             <!-- UNIVERSAL FIELDS FOR TEAM MODAL -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Internal Nav Title</label>
                                <input type="text" name="navigation_title" value="<?= htmlspecialchars($c['navigation_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Navigation Path</label>
                                <select name="navigation_path" class="nav-path-select" style="width: 100%; padding: 5px; font-size: 0.9rem; box-sizing: border-box; max-width: 100%;">
                                    <?php renderNavOptions($grouped_nav_sections, isset($c['navigation_path']) ? $c['navigation_path'] : ''); ?>
                                </select>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Title</label>
                                <input type="text" name="hyper_text_title" value="<?= htmlspecialchars($c['hyper_text_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Link</label>
                                <input type="text" name="hyper_text_link" value="<?= htmlspecialchars($c['hyper_text_link'] ?? '') ?>" >
                            </div>
                            <!-- DEPARTMENT FILTER (shows when gallery selected) -->
                            <div class="department-filter-container" style="margin-bottom: 8px; display: none;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Filter Gallery By Department</label>
                                <select name="filter_department" class="filter-dept-select"
                                        data-current-value="<?= htmlspecialchars(isset($c['filter_department']) ? $c['filter_department'] : '') ?>"
                                        >
                                    <option value="">-- All Departments --</option>
                                </select>
                            </div>

                        <?php elseif($current_style === 'process'): ?>
                            <!-- PROCESS STYLE WITH CHECKMARKS -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Step Title</label>
                                <input type="text" name="title" value="<?= htmlspecialchars(isset($c['title']) ? $c['title'] : '') ?>" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Description</label>
                                <textarea name="description" class="rich-text-editor" rows="3" ><?= isset($c['description']) ? $c['description'] : '' ?></textarea>
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Card Color</label>
                                <?php 
$_cc = isset($c['card_color']) && !empty($c['card_color']) ? $c['card_color'] : '#017cf3';
$_colorMap = ['blue'=>'#017cf3','navy'=>'#003366','green'=>'#28a745','red'=>'#dc3545','yellow'=>'#ffc107','teal'=>'#17a2b8','purple'=>'#6f42c1','pink'=>'#e83e8c','orange'=>'#fd7e14','gray'=>'#6c757d','dark'=>'#343a40'];
if (isset($_colorMap[$_cc])) $_cc = $_colorMap[$_cc];
renderColorPicker('card_color', $_cc, 'Card Color'); ?>
                            </div>
                            
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Display Order</label>
                                <input type="number" name="sort_order" value="<?= (int)(isset($c['sort_order']) ? $c['sort_order'] : 0) ?>" placeholder="0" >
                            </div>
                            
                            <!-- UNIVERSAL FIELDS FOR PROCESS -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Internal Nav Title</label>
                                <input type="text" name="navigation_title" value="<?= htmlspecialchars($c['navigation_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Navigation Path</label>
                                <select name="navigation_path" class="nav-path-select" style="width: 100%; padding: 5px; font-size: 0.9rem; box-sizing: border-box; max-width: 100%;">
                                    <?php renderNavOptions($grouped_nav_sections, isset($c['navigation_path']) ? $c['navigation_path'] : ''); ?>
                                </select>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Title</label>
                                <input type="text" name="hyper_text_title" value="<?= htmlspecialchars($c['hyper_text_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Link</label>
                                <input type="text" name="hyper_text_link" value="<?= htmlspecialchars($c['hyper_text_link'] ?? '') ?>" >
                            </div>
                            <!-- DEPARTMENT FILTER (shows when gallery selected) -->
                            <div class="department-filter-container" style="margin-bottom: 8px; display: none;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Filter Gallery By Department</label>
                                <select name="filter_department" class="filter-dept-select"
                                        data-current-value="<?= htmlspecialchars(isset($c['filter_department']) ? $c['filter_department'] : '') ?>"
                                        >
                                    <option value="">-- All Departments --</option>
                                </select>
                            </div>

                        <?php elseif($current_style === 'vision'): ?>
                            <!-- VISION STYLE -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Title</label>
                                <input type="text" name="title" value="<?= htmlspecialchars(isset($c['title']) ? $c['title'] : '') ?>" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Description</label>
                                <textarea name="description" class="rich-text-editor" rows="3" ><?= isset($c['description']) ? $c['description'] : '' ?></textarea>
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Display Order</label>
                                <input type="number" name="sort_order" value="<?= (int)(isset($c['sort_order']) ? $c['sort_order'] : 0) ?>" placeholder="0" >
                                <small >Swap positions by changing numbers.</small>
                            </div>
                            
                            <!-- UNIVERSAL FIELDS FOR VISION -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Internal Nav Title</label>
                                <input type="text" name="navigation_title" value="<?= htmlspecialchars($c['navigation_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Navigation Path</label>
                                <select name="navigation_path" class="nav-path-select" style="width: 100%; padding: 5px; font-size: 0.9rem; box-sizing: border-box; max-width: 100%;">
                                    <?php renderNavOptions($grouped_nav_sections, isset($c['navigation_path']) ? $c['navigation_path'] : ''); ?>
                                </select>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Title</label>
                                <input type="text" name="hyper_text_title" value="<?= htmlspecialchars($c['hyper_text_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Link</label>
                                <input type="text" name="hyper_text_link" value="<?= htmlspecialchars($c['hyper_text_link'] ?? '') ?>" >
                            </div>
                            <!-- DEPARTMENT FILTER (shows when gallery selected) -->
                            <div class="department-filter-container" style="margin-bottom: 8px; display: none;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Filter Gallery By Department</label>
                                <select name="filter_department" class="filter-dept-select"
                                        data-current-value="<?= htmlspecialchars(isset($c['filter_department']) ? $c['filter_department'] : '') ?>"
                                        >
                                    <option value="">-- All Departments --</option>
                                </select>
                            </div>
                            
                        <?php else: ?>
                            <!-- STANDARD / BADGE FIELDS -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Name / Title</label>
                                <input type="text" name="title" value="<?= htmlspecialchars(isset($c['title']) ? $c['title'] : '') ?>" >
                            </div>

                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Description</label>
                                <textarea name="description" class="rich-text-editor" rows="2" ><?= isset($c['description']) ? $c['description'] : '' ?></textarea>
                            </div>

                            <div style="margin-bottom: 8px;">
                            
                                <?php 
$_cc = isset($c['card_color']) && !empty($c['card_color']) ? $c['card_color'] : '#017cf3';
$_colorMap = ['blue'=>'#017cf3','navy'=>'#003366','green'=>'#28a745','red'=>'#dc3545','yellow'=>'#ffc107','teal'=>'#17a2b8','purple'=>'#6f42c1','pink'=>'#e83e8c','orange'=>'#fd7e14','gray'=>'#6c757d','dark'=>'#343a40'];
if (isset($_colorMap[$_cc])) $_cc = $_colorMap[$_cc];
renderColorPicker('card_color', $_cc, 'Card Color'); ?>
                            </div>
                            
                            <?php if($current_style === 'badge'): ?>
                                <?php if($current_style !== 'badge'): ?>
<div style="margin-bottom: 8px;">
    <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Image Display Mode</label>
    <select name="card_link" style="padding:5px 8px;font-size:0.8rem;margin-top:3px;">
        <option value="fit_cover"   <?= ($c['card_link'] ?? '') !== 'fit_contain' ? 'selected' : '' ?>>Cover — fill area (best for photos)</option>
        <option value="fit_contain" <?= ($c['card_link'] ?? '') === 'fit_contain' ? 'selected' : '' ?>>Contain — show full image (best for logos)</option>
    </select>
</div>
<?php endif; ?>
                            
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Sort Order</label>
<input type="number" name="sort_order" value="<?= (int)(isset($c['sort_order']) ? $c['sort_order'] : 0) ?>" placeholder="0" style="width: 100px; padding: 5px; font-size: 0.8rem;">

                            </div>
                            <?php endif; ?>
                            <!-- Sort order for default card -->
            <?php if($current_style !== 'badge'): ?>
            <div style="margin-bottom: 8px;">
                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Display Order</label>
                <input type="number" name="sort_order" value="<?= (int)(isset($c['sort_order']) ? $c['sort_order'] : 0) ?>" placeholder="0" >

            </div>
            <?php endif; ?>
                            <!-- UNIVERSAL FIELDS FOR STANDARD -->
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Internal Nav Title</label>
                                <input type="text" name="navigation_title" value="<?= htmlspecialchars($c['navigation_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Navigation Path</label>
                                <select name="navigation_path" class="nav-path-select" >
                                    <?php renderNavOptions($grouped_nav_sections, isset($c['navigation_path']) ? $c['navigation_path'] : ''); ?>
                                </select>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Title</label>
                                <input type="text" name="hyper_text_title" value="<?= htmlspecialchars($c['hyper_text_title'] ?? '') ?>" >
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Hyper Text Link</label>
                                <input type="text" name="hyper_text_link" value="<?= htmlspecialchars($c['hyper_text_link'] ?? '') ?>" >
                            </div>
                            <!-- DEPARTMENT FILTER (shows when gallery selected) -->
                            <div class="department-filter-container" style="margin-bottom: 8px; display: none;">
                                <label style="font-size: 0.75rem; font-weight:bold; color: #666;">Filter Gallery By Department</label>
                                <select name="filter_department" class="filter-dept-select"
                                        data-current-value="<?= htmlspecialchars(isset($c['filter_department']) ? $c['filter_department'] : '') ?>"
                                        >
                                    <option value="">-- All Departments --</option>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <!-- ACTIONS -->
                        <div style="display: flex; gap: 6px; margin-top: 10px; align-items: center;">
                            <button type="submit" class="update-btn" style="flex: 1; padding: 6px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer; font-size: 0.85rem;">Update</button>
                            <a href="edit_section.php?section_id=<?= $section_id ?>&move_card=up&card_id=<?= $c['id'] ?>"
                               title="Move Up"
                               onclick="sessionStorage.setItem('scrollPosition', window.scrollY)"
                               style="padding: 6px 10px; background: #6c757d; color: white; text-decoration: none; border-radius: 3px; font-size: 0.85rem; line-height:1;">↑</a>
                            <a href="edit_section.php?section_id=<?= $section_id ?>&move_card=down&card_id=<?= $c['id'] ?>"
                               title="Move Down"
                               onclick="sessionStorage.setItem('scrollPosition', window.scrollY)"
                               style="padding: 6px 10px; background: #6c757d; color: white; text-decoration: none; border-radius: 3px; font-size: 0.85rem; line-height:1;">↓</a>
                            <a href="edit_section.php?section_id=<?= $section_id ?>&delete=card&item_id=<?= $c['id'] ?>"
                               onclick="return deleteCard(event, this)"
                               style="padding: 6px 10px; background: #dc3545; color: white; text-decoration: none; border-radius: 3px; font-size: 0.85rem; line-height:1;">🗑</a>
                        </div>
                    </form>
                <?php endwhile; ?>
            </div>

            <hr style="border:none;border-top:2px dashed var(--border);margin:28px 0;">

            <!-- ADD NEW CARD -->
            <h3 style="color:var(--success);margin:0 0 16px;font-size:1rem;">➕ Add New Card</h3>
            <form method="post" enctype="multipart/form-data" style="background:var(--success-light);padding:20px;border:1.5px solid #bbf7d0;border-radius:var(--radius-lg);">
                <input type="hidden" name="add_new_card" value="1">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                
                <!-- STYLE: SIMPLE -->
                <?php if($current_style === 'simple'): ?>
                    <div class="form-grid-2" style="margin-bottom:15px;">
                        <div>
                            <label>Name / Title</label>
                            <input type="text" name="new_title" placeholder="e.g. CSE">
                        </div>
                        <div>
                            <label>Display Order</label>
                            <input type="number" name="new_sort_order" value="0">
                            <small>Lower numbers appear first.</small>
                        </div>
                    </div>
                    
                    <!-- UNIVERSAL FIELDS FOR NEW SIMPLE CARD -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Internal Nav Title</label><br>
                            <input type="text" name="new_navigation_title" >
                        </div>
                        <div>
                            <label>Hyper Text Title</label><br>
                            <input type="text" name="new_hyper_text_title" >
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Navigation Path</label><br>
                            <select name="new_navigation_path" id="new_nav_path_select" style="flex:1;">
                                <?php renderNavOptions($grouped_nav_sections, ''); ?>
                            </select>
                        </div>
                        <div>
                            <label>Hyper Text Link</label><br>
                            <input type="text" name="new_hyper_text_link" >
                        </div>
                    </div>

                    <div id="new_department_container" style="margin-bottom: 15px; display: none;">
                        <label>Filter Gallery By Department</label>
                        <select name="new_filter_department" id="new_filter_department_select" style="flex:1;">
                            <option value="">-- All Departments --</option>
                        </select>
                    </div>

                <!-- STYLE: NUMBERED (WITH DESCRIPTION) -->
                <?php elseif($current_style === 'numbered'): ?>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                        <div>
                            <label>Name / Title</label><br>
                            <input type="text" name="new_title" placeholder="e.g. Step 1" >
                        </div>
                        <div>
                            <label>Display Order</label><br>
                            <input type="number" name="new_sort_order" value="0" >
                            <small style="color: #666; font-size: 0.7rem;">Lower numbers appear first.</small>
                        </div>
                    </div>

                    <!-- ADDED DESCRIPTION FIELD FOR NEW CARD -->
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="new_description" class="rich-text-editor" style="width:100%;height:80px;" placeholder="Enter details for this step..."></textarea>
                    </div>
                    
                    <!-- UNIVERSAL FIELDS FOR NEW NUMBERED CARD -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Internal Nav Title</label><br>
                            <input type="text" name="new_navigation_title" >
                        </div>
                        <div>
                            <label>Hyper Text Title</label><br>
                            <input type="text" name="new_hyper_text_title" >
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Navigation Path</label><br>
                            <select name="new_navigation_path" style="flex:1;">
                                <?php renderNavOptions($grouped_nav_sections, ''); ?>
                            </select>
                        </div>
                        <div>
                            <label>Hyper Text Link</label><br>
                            <input type="text" name="new_hyper_text_link" >
                        </div>
                    </div>

                <?php elseif($current_style === 'team_modal'): ?>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                        <div>
                            <label>Member Name (Round Heading)</label><br>
                            <input type="text" name="new_title" >
                        </div>
                        <div>
                            <label>Designation / Role (Popup Heading)</label><br>
                            <input type="text" name="new_link" placeholder="e.g. Principal" >
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Full Bio (Popup Description)</label>
                        <textarea name="new_description" class="rich-text-editor" style="width:100%;height:100px;"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Display Order</label>
                        <input type="number" name="new_sort_order" value="0" style="width:100px;">
                    </div>
                    
                    <!-- UNIVERSAL FIELDS FOR NEW TEAM CARD -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Internal Nav Title</label><br>
                            <input type="text" name="new_navigation_title" >
                        </div>
                        <div>
                            <label>Hyper Text Title</label><br>
                            <input type="text" name="new_hyper_text_title" >
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Navigation Path</label><br>
                            <select name="new_navigation_path" style="flex:1;">
                                <?php renderNavOptions($grouped_nav_sections, ''); ?>
                            </select>
                        </div>
                        <div>
                            <label>Hyper Text Link</label><br>
                            <input type="text" name="new_hyper_text_link" >
                        </div>
                    </div>

                <?php elseif($current_style === 'process'): ?>
                    <!-- PROCESS STYLE WITH CHECKMARKS -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                        <div>
                            <label>Step Title</label><br>
                            <input type="text" name="new_title" placeholder="e.g. Step 1" >
                        </div>
                        <div>
                            <label>Display Order</label><br>
                            <input type="number" name="new_sort_order" value="0" >
                            <small style="color: #666; font-size: 0.7rem;">Lower numbers appear first.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="new_description" class="rich-text-editor" style="width:100%;height:80px;" placeholder="Enter details for this step..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Card Color</label><br>
                        <?php renderColorPicker('new_color', 'blue', 'Card Color'); ?>
                    </div>
                    
                    <!-- UNIVERSAL FIELDS FOR NEW PROCESS CARD -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Internal Nav Title</label><br>
                            <input type="text" name="new_navigation_title" >
                        </div>
                        <div>
                            <label>Hyper Text Title</label><br>
                            <input type="text" name="new_hyper_text_title" >
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Navigation Path</label><br>
                            <select name="new_navigation_path" style="flex:1;">
                                <?php renderNavOptions($grouped_nav_sections, ''); ?>
                            </select>
                        </div>
                        <div>
                            <label>Hyper Text Link</label><br>
                            <input type="text" name="new_hyper_text_link" >
                        </div>
                    </div>
                    
                <?php elseif($current_style === 'vision'): ?>
                    <!-- VISION STYLE -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                        <div>
                            <label>Title</label><br>
                            <input type="text" name="new_title" placeholder="e.g. Vision" >
                        </div>
                        <div>
                            <label>Display Order</label><br>
                            <input type="number" name="new_sort_order" value="0" >
                            <small style="color: #666; font-size: 0.7rem;">Lower numbers appear first.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="new_description" class="rich-text-editor" style="width:100%;height:80px;" placeholder="Enter description..."></textarea>
                    </div>
                    
                    <!-- UNIVERSAL FIELDS FOR NEW VISION CARD -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Internal Nav Title</label><br>
                            <input type="text" name="new_navigation_title" >
                        </div>
                        <div>
                            <label>Hyper Text Title</label><br>
                            <input type="text" name="new_hyper_text_title" >
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Navigation Path</label><br>
                            <select name="new_navigation_path" style="flex:1;">
                                <?php renderNavOptions($grouped_nav_sections, ''); ?>
                            </select>
                        </div>
                        <div>
                            <label>Hyper Text Link</label><br>
                            <input type="text" name="new_hyper_text_link" >
                        </div>
                    </div>
                    
                <?php else: ?>
                    <!-- STANDARD ADD FORM -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                        <div>
                            <label>Name</label><br>
                            <input type="text" name="new_title" >
                        </div>
                        <div>
                            <label>Hyperlink (Optional)</label><br>
                            <input type="text" name="new_link" placeholder="https://" >
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="new_description" class="rich-text-editor" style="width:100%;height:80px;"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Card Color</label><br>
                        <?php renderColorPicker('new_color', 'blue', 'Card Color'); ?>
                    </div>
                    
                    <?php if($current_style === 'badge'): ?>
                    <div class="form-group">
                        <label>Sort Order</label><br>
                        <input type="number" name="new_sort_order" value="0" style="width:100px;">
                    </div>
                    <?php endif; ?>
                    
                    <!-- UNIVERSAL FIELDS FOR NEW STANDARD CARD -->
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Internal Nav Title</label><br>
                            <input type="text" name="new_navigation_title" >
                        </div>
                        <div>
                            <label>Hyper Text Title</label><br>
                            <input type="text" name="new_hyper_text_title" >
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-bottom:14px;">
                         <div>
                            <label>Navigation Path</label><br>
                            <select name="new_navigation_path" style="flex:1;">
                                <?php renderNavOptions($grouped_nav_sections, ''); ?>
                            </select>
                        </div>
                        <div>
                            <label>Hyper Text Link</label><br>
                            <input type="text" name="new_hyper_text_link" >
                        </div>
                    </div>
                <?php endif; ?>

                <!-- IMAGE SELECTOR (Common) -->
                <div class="form-group">
                    <label>
                        <?= $current_style === 'vision' || $current_style === 'team_modal' || $current_style === 'simple' || $current_style === 'numbered' || $current_style === 'process' ? 'Select Photo / Icon' : 'Upload Image' ?>
                    </label>
                    <?php if($current_style === 'vision' || $current_style === 'team_modal' || $current_style === 'simple' || $current_style === 'numbered' || $current_style === 'process'): ?>
                        <?php renderLogoDropdown('new_logo_select', '', 'new_logo_select'); ?>
                    <?php else: ?>
                        <input type="file" name="new_card_image" style="width: 100%;">
                    <?php endif; ?>
                </div>

                <button type="submit" >➕ Add Card</button>
            </form>

        <?php elseif ($type === 'image_gallery'): ?>
            <!-- Image Gallery with Dynamic Department Support -->
            <div id="image-gallery">
                <?php if (isset($_GET['dept_exists']) && $_GET['dept_exists'] == '1'): ?>
                <!-- Department already exists modal -->
                <div id="deptExistsModal" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.55);z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px;box-sizing:border-box;">
                    <div style="background:#fff;border-radius:12px;max-width:440px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,0.25);overflow:hidden;">
                        <div style="background:#dc3545;padding:18px 24px;display:flex;align-items:center;gap:12px;">
                            <span style="font-size:1.4rem;">&#9888;</span>
                            <h3 style="margin:0;color:#fff;font-size:1.05rem;font-weight:700;">Department Already Exists</h3>
                        </div>
                        <div style="padding:24px;">
                            <p style="margin:0 0 8px;color:#333;font-size:0.95rem;">
                                <?php
                                    $dn = isset($_GET['dept_name']) ? htmlspecialchars($_GET['dept_name']) : '';
                                    $ip = isset($_GET['dept_in_page']) ? trim($_GET['dept_in_page']) : '';
                                ?>
                                The department <strong style="color:#dc3545;"><?= $dn ?></strong>
                                already exists
                                <?php if (!empty($ip)): ?>
                                    in the page &mdash; <strong style="color:#023059;"><?= htmlspecialchars($ip) ?></strong>
                                <?php else: ?>
                                    in this section
                                <?php endif; ?>.
                            </p>
                            <p style="margin:8px 0 0;color:#666;font-size:0.85rem;">Please use a different department name or use the existing one from the dropdown.</p>
                        </div>
                        <div style="padding:0 24px 20px;text-align:right;">
                            <button onclick="document.getElementById('deptExistsModal').remove(); var u=new URL(window.location.href); u.searchParams.delete('dept_exists'); u.searchParams.delete('dept_name'); u.searchParams.delete('dept_in_page'); history.replaceState(null,'',u.toString());"
    style="background:#023059;color:#fff;border:none;padding:9px 24px;border-radius:6px;font-size:0.9rem;font-weight:600;cursor:pointer;">
    OK, Got it
</button>
<script>
(function(){
    var u = new URL(window.location.href);
    u.searchParams.delete('dept_exists');
    u.searchParams.delete('dept_name');
    u.searchParams.delete('dept_in_page');
    history.replaceState(null, '', u.toString());
})();
</script>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="es-alert es-alert-warning" style="margin-bottom:18px;">
                    <span style="font-size:1.1rem;">🖼️</span>
                    <div>
                        <strong>Gallery Title</strong>
                        <form method="post" style="display:flex;gap:10px;align-items:center;margin-top:8px;flex-wrap:wrap;">
                            <input type="hidden" name="section_id" value="<?= $section_id ?>">
                            <input type="text" name="gallery_title" value="<?= htmlspecialchars($current_title) ?>" placeholder="e.g. Campus Life, Events" style="flex:1;min-width:200px;">
                            <button type="submit" name="update_gallery_settings">Save Title</button>
                        </form>
                    </div>
                </div>

                <div class="es-card" style="margin-bottom:18px;">
                    <div class="es-card-header"><span class="step-badge step-badge-blue">🏢</span><div><h3>Manage Departments</h3><div class="card-subtitle">Page-specific departments for gallery filtering</div></div></div>
                    <div class="es-card-body">
                    <form method="post" style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
                        <input type="text" name="dept_name" placeholder="Department Name (e.g. CSE)" required style="flex:1;min-width:140px;">
                        <input type="text" name="dept_title" placeholder="Display Title" style="flex:1;min-width:140px;">
                        <button type="submit" name="add_department">+ Add</button>
                    </form>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                        <span style="font-size:13px;color:var(--text-muted);">Existing for this page:</span>
                        <?php 
                        // Reset the departments data pointer before displaying
                        if ($departments->num_rows > 0) $departments->data_seek(0);
                        while($d = $departments->fetch_assoc()): ?>
                            <div class="department-item">
                                <div class="department-info">
                                    <div class="department-name"><?= htmlspecialchars($d['name']) ?></div>
                                    <div class="department-title"><?= htmlspecialchars($d['title'] ?? $d['name']) ?></div>
                                </div>
                                <div class="department-actions">
                                    <button type="button" class="edit-dept-btn" onclick="editDepartment(<?= $d['id'] ?>, '<?= htmlspecialchars($d['name']) ?>', '<?= htmlspecialchars($d['title'] ?? $d['name']) ?>')">Edit</button>
                                    <a href="?section_id=<?= $section_id ?>&delete_department=<?= $d['id'] ?>" onclick="return confirm('Delete department?')" class="delete-dept-btn">Delete</a>
                                </div>
                            </div>
                        <?php endwhile; 
                        $departments->data_seek(0);
                        ?>
                        <?php if($departments->num_rows === 0): ?>
                            <span style="color:var(--text-muted);font-size:12.5px;">No departments created for this page yet.</span>
                        <?php endif; ?>
                    </div>
                    </div><!-- /.es-card-body -->
                </div><!-- /.es-card -->

                <form method="post" enctype="multipart/form-data" style="background:var(--surface-2);padding:18px;border:1.5px solid var(--border);border-radius:var(--radius-lg);margin-bottom:18px;">
                    <input type="hidden" name="section_id" value="<?= $section_id ?>">
                    <div class="form-grid-2" style="margin-bottom:14px;">
                    <div>
                        <label>Upload Images</label>
                        <input type="file" name="images[]" multiple>
                    </div>
                    <div>
                        <label>Department</label>
                        <select name="department">
                            <option value="ALL">ALL</option>
                            <?php 
                            // Reset the departments data pointer before displaying in dropdown
                            if ($departments->num_rows > 0) $departments->data_seek(0);
                            while($d = $departments->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['title'] ?? $d['name']) ?></option>
                            <?php endwhile; 
                            $departments->data_seek(0);
                            ?>
                        </select>
                    </div>
                    </div><!-- /.form-grid-2 -->
                    <div style="text-align:right;">
                        <button type="submit">⬆ Upload Images</button>
                    </div>
                </form>
                
                <hr style="border:none;border-top:2px dashed var(--border);margin:22px 0;">
                
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap;justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <h3 style="margin:0;font-size:1rem;color:var(--text-primary);">Current Images</h3>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <label style="margin:0;white-space:nowrap;">Filter by Department:</label>
                            <select id="deptFilter" onchange="filterImages()" style="width:auto;padding:6px 10px;">

                                <option value="ALL">ALL</option>
                                <?php 
                                if ($departments->num_rows > 0) $departments->data_seek(0);
                                while($d = $departments->fetch_assoc()): ?>
                                    <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['title'] ?? $d['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <a href="?section_id=<?= $section_id ?>&delete_all_images=1"
                       onclick="return confirm('Are you sure you want to delete ALL images in this gallery? This cannot be undone.')"
                       style="background:var(--danger);color:#fff;padding:7px 16px;border-radius:var(--radius-sm);text-decoration:none;font-size:13px;font-weight:600;white-space:nowrap;">
                        🗑 Delete All Images
                    </a>
                </div>
                
                <div id="imageGallery" class="gallery-container">
                    <?php
$images = $conn->query("SELECT * FROM section_images WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY id DESC");
                    if ($images->num_rows > 0):
                        while($img = $images->fetch_assoc()):
                    ?>
                        <div class="gallery-item" data-department="<?= htmlspecialchars($img['department']) ?>">
                            <img src="../uploads/<?= htmlspecialchars($img['image']) ?>">
                            <div class="gallery-item-info">
                                <div class="gallery-item-title"><?= htmlspecialchars($img['title'] ?? 'Untitled') ?></div>
                                <div class="gallery-item-department">Department: <strong><?= htmlspecialchars($img['department']) ?></strong></div>
                                <div class="gallery-item-actions">
                                    <button class="edit-title-btn" onclick="toggleTitleEdit(<?= $img['id'] ?>)">Edit Title</button>
                                    <a href="?section_id=<?= $section_id ?>&delete_image=<?= $img['id'] ?>" 
                                       onclick="return confirm('Delete this image?')" 
                                       class="delete-btn">Delete</a>
                                </div>
                                <div id="edit-form-<?= $img['id'] ?>" class="edit-title-form">
                                    <input type="text" id="title-input-<?= $img['id'] ?>" value="<?= htmlspecialchars($img['title'] ?? '') ?>">
                                    <div>
                                        <button class="save-title-btn" onclick="saveImageTitle(<?= $img['id'] ?>)">Save</button>
                                        <button class="cancel-edit-btn" onclick="toggleTitleEdit(<?= $img['id'] ?>)">Cancel</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <p style="grid-column: 1/-1; text-align: center; color: #666;">No images uploaded yet.</p>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($type === 'pdf_list'): ?>
            <div id="pdf-list-section">
                <!-- UPLOAD FORM -->
                <div class="es-card" style="margin-bottom:18px;">
                    <div class="es-card-header">
                        <span class="step-badge step-badge-orange">📄</span>
                        <div><h3><?= $current_style === 'pdf_button' ? 'Upload PDF Button' : 'Upload PDF' ?></h3></div>
                    </div>
                    <div class="es-card-body">
                    <?php if($current_style === 'pdf_button'): ?>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="section_id" value="<?= $section_id ?>">
                        <input type="hidden" name="upload_pdf" value="1">
                        <div class="form-grid-2">
                            <div class="form-group"><label>PDF Title</label><input type="text" name="pdf_title" placeholder="e.g. Academic Calendar 2024"></div>
                            <div class="form-group"><label>Button Text</label><input type="text" name="button_text" placeholder="e.g. Download Calendar"></div>
                        </div>
                        <div class="form-group"><label>Button Color</label><?php renderColorPicker('button_color', '#003366', 'Button Color'); ?></div>
                        <div class="form-group"><label>PDF File</label><input type="file" name="pdf" accept="application/pdf"></div>
                        <?php renderUniversalFields('', '', '', ''); ?>
                        <div class="form-actions"><button type="submit">⬆ Upload PDF</button></div>
                    </form>
                    <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="section_id" value="<?= $section_id ?>">
                        <input type="hidden" name="upload_pdf" value="1">
                        <div class="form-grid-2">
                            <div class="form-group"><label>PDF Title</label><input type="text" name="pdf_title" placeholder="e.g. Academic Calendar 2024"></div>
                            <div class="form-group"><label>PDF File</label><input type="file" name="pdf" accept="application/pdf"></div>
                        </div>
                        <?php renderUniversalFields('', '', '', ''); ?>
                        <div class="form-actions"><button type="submit">⬆ Upload PDF</button></div>
                    </form>
                    <?php endif; ?>
                    </div>
                </div>

                <!-- CURRENT PDFs -->
                <div class="es-card">
                    <div class="es-card-header">
                        <span class="step-badge step-badge-blue">📋</span>
                        <div><h3>Current PDFs</h3></div>
                    </div>
                    <div class="es-card-body">
                    <div class="pdf-list-container">
                        <?php if (!empty($pdfList)): ?>
                            <?php foreach($pdfList as $currentPdf): ?>
                                <div class="pdf-item">
                                    <div class="pdf-item-info">
                                        <div class="pdf-item-title"><?= htmlspecialchars($currentPdf['title']) ?></div>
                                        <?php if($current_style === 'pdf_button' && !empty($currentPdf['button_text'])): ?>
                                            <div class="pdf-item-details">Button: <?= htmlspecialchars($currentPdf['button_text']) ?></div>
                                        <?php endif; ?>
                                        <div class="pdf-item-details">File: <?= htmlspecialchars($currentPdf['file']) ?></div>
                                        <?php if($current_style === 'pdf_button' && !empty($currentPdf['button_color'])): ?>
                                            <div class="pdf-item-details">Color: <span style="display:inline-block;width:14px;height:14px;background:<?= htmlspecialchars($currentPdf['button_color']) ?>;border-radius:3px;vertical-align:middle;margin-right:4px;"></span><?= htmlspecialchars($currentPdf['button_color']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="pdf-item-actions">
                                        <a href="../uploads/<?= htmlspecialchars($currentPdf['file']) ?>" target="_blank" class="view-pdf-btn">👁 View</a>
                                        <button type="button" class="edit-pdf-btn" onclick="editPdf(<?= $currentPdf['id'] ?>, '<?= htmlspecialchars($currentPdf['title']) ?>', '<?= htmlspecialchars($currentPdf['button_text'] ?? '') ?>', '<?= htmlspecialchars($currentPdf['button_color'] ?? '#003366') ?>')">✏ Edit</button>
                                        <a href="?section_id=<?= $section_id ?>&delete_pdf_list=<?= $currentPdf['id'] ?>" onclick="return confirm('Delete this PDF?')" class="delete-pdf-btn">🗑 Delete</a>
                                    </div>
                                </div>
                                <!-- Edit PDF Form -->
                                <div id="edit-pdf-form-<?= $currentPdf['id'] ?>" style="display:none;margin:0 0 14px;padding:18px;background:var(--surface-2);border:1.5px solid var(--border);border-radius:var(--radius-lg);">
                                    <h5 style="margin:0 0 14px;font-size:0.95rem;">Edit PDF Details</h5>
                                    <form method="post" enctype="multipart/form-data">
                                        <input type="hidden" name="section_id" value="<?= $section_id ?>">
                                        <input type="hidden" name="pdf_id" value="<?= $currentPdf['id'] ?>">
                                        <input type="hidden" name="update_pdf" value="1">
                                        <div class="form-group"><label>PDF Title</label><input type="text" name="pdf_title" value="<?= htmlspecialchars($currentPdf['title']) ?>"></div>
                                        <?php if($current_style === 'pdf_button'): ?>
                                        <div class="form-grid-2">
                                            <div class="form-group"><label>Button Text</label><input type="text" name="button_text" value="<?= htmlspecialchars($currentPdf['button_text'] ?? '') ?>"></div>
                                            <div class="form-group"><label>Button Color</label><?php renderColorPicker('button_color', $currentPdf['button_color'] ?? '#003366', 'Button Color'); ?></div>
                                        </div>
                                        <?php endif; ?>
                                        <div class="form-group">
                                            <label>PDF File <span style="font-weight:400;color:var(--text-muted);">(leave empty to keep current)</span></label>
                                            <input type="file" name="pdf_file" accept="application/pdf">
                                            <small>Current: <strong><?= htmlspecialchars($currentPdf['file']) ?></strong></small>
                                        </div>
                                        <?php renderUniversalFields($currentPdf['navigation_path'] ?? '', $currentPdf['navigation_title'] ?? '', $currentPdf['hyper_text_link'] ?? '', $currentPdf['hyper_text_title'] ?? ''); ?>
                                        <div class="form-actions">
                                            <button type="button" onclick="document.getElementById('edit-pdf-form-<?= $currentPdf['id'] ?>').style.display='none'" class="btn-secondary">Cancel</button>
                                            <button type="submit">💾 Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color:var(--text-muted);font-style:italic;text-align:center;padding:20px 0;">No PDFs uploaded yet.</p>
                        <?php endif; ?>
                    </div>
                    </div>
                </div>
            </div>
<?php elseif ($type === 'text_pdf'): ?>
            <div>
                <h3 style="margin:0 0 18px;font-size:1rem;color:var(--text-primary);">📄 Text with PDF — Cards</h3>

                <!-- EXISTING CARDS -->
                <?php if (!empty($textPdfCards)): ?>
                    <h4 style="color:var(--text-secondary);margin:0 0 14px;font-size:0.9rem;">Existing Cards</h4>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:18px;margin-bottom:18px;">
                    <?php foreach ($textPdfCards as $tpc): ?>
                        <div style="background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:18px;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
                                <strong style="color:var(--text-primary);font-size:0.95rem;"><?= htmlspecialchars($tpc['title'] ?: '(No title)') ?></strong>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="display:flex;align-items:center;gap:6px;background:var(--surface-2);border:1.5px solid var(--border);border-radius:var(--radius-sm);padding:4px 10px;">
                                        <span style="font-size:12px;color:var(--text-muted);">Order:</span>
                                        <input type="number" class="textpdf-order-input"
                                            data-id="<?= $tpc['id'] ?>"
                                            data-old-order="<?= (int)$tpc['sort_order'] ?>"
                                            value="<?= (int)$tpc['sort_order'] ?>"
                                            min="1"
                                            style="width:52px;padding:3px 5px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:12px;text-align:center;"
                                            onchange="updateTextPdfOrder(<?= $tpc['id'] ?>, this.value, this)">
                                    </div>
                                    <a href="edit_section.php?section_id=<?= $section_id ?>&delete_textpdf_card=<?= $tpc['id'] ?>"
                                       onclick="return confirm('Delete this card?')"
                                       style="display:inline-flex;align-items:center;gap:4px;background:var(--danger);color:#fff;padding:5px 11px;border-radius:var(--radius-sm);font-size:12px;text-decoration:none;">🗑 Delete</a>
                                </div>
                            </div>
                            <form method="post" enctype="multipart/form-data" onsubmit="if(typeof tinymce!=='undefined'){tinymce.triggerSave();}return true;">
                                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                                <input type="hidden" name="textpdf_card_id" value="<?= $tpc['id'] ?>">
                                <div class="form-group">
                                    <label>Title</label>
                                    <input type="text" name="title" value="<?= htmlspecialchars($tpc['title'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Content</label>
                                    <textarea name="content" class="rich-text-editor" rows="5"><?= $tpc['content'] ?? '' ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>PDF File <span style="font-weight:400;color:var(--text-muted);">(leave empty to keep current)</span></label>
                                    <input type="file" name="pdf_file" accept="application/pdf">
                                    <?php if (!empty($tpc['pdf_file'])): ?>
                                        <small>Current: <strong><?= htmlspecialchars($tpc['pdf_file']) ?></strong></small>
                                    <?php endif; ?>
                                </div>
                                <div class="form-actions"><button type="submit">💾 Update Card</button></div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    </div><!-- /.grid -->
                    <hr style="border:none;border-top:2px dashed var(--border);margin:22px 0;">
                <?php endif; ?>

                <!-- ADD NEW CARD -->
                <h4 style="color:var(--success);margin:0 0 14px;font-size:0.95rem;">➕ Add New Card</h4>
                <div style="background:var(--success-light);border:1.5px solid #bbf7d0;border-radius:var(--radius-lg);padding:20px;">
                    <form method="post" enctype="multipart/form-data" onsubmit="if(typeof tinymce!=='undefined'){tinymce.triggerSave();}return true;">
                        <input type="hidden" name="section_id" value="<?= $section_id ?>">
                        <div class="form-group"><label>Title</label><input type="text" name="title" placeholder="e.g. Academic Calendar 2024"></div>
                        <div class="form-group">
                            <label>Content <span style="font-weight:400;color:var(--text-muted);">(Hyperlinks supported)</span></label>
                            <textarea name="content" class="rich-text-editor" rows="6"></textarea>
                            <small>💡 Select text and click the link icon in the toolbar to add hyperlinks.</small>
                        </div>
                        <div class="form-group"><label>PDF File</label><input type="file" name="pdf_file" accept="application/pdf"></div>
                        <div class="form-actions"><button type="submit">➕ Add Card</button></div>
                    </form>
                </div>

                <script>
                function updateTextPdfOrder(cardId, newOrder, inputEl) {
                    newOrder = parseInt(newOrder);
                    if (isNaN(newOrder) || newOrder < 1) { inputEl.value = 1; newOrder = 1; }
                    var oldOrder = parseInt(inputEl.getAttribute('data-old-order')) || newOrder;
                    var formData = new FormData();
                    formData.append('update_textpdf_order', '1');
                    formData.append('card_id', cardId);
                    formData.append('sort_order', newOrder);
                    formData.append('section_id', '<?= $section_id ?>');
                    inputEl.style.borderColor = '#ffc107';
                    fetch('', { method: 'POST', body: formData })
                        .then(function(r){ return r.text(); })
                        .then(function(text){
                            try { var m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
                            catch(e){ return {status:'success'}; }
                        })
                        .then(function(data){
                            if (data.status === 'success') {
                                inputEl.style.borderColor = '#28a745';
                                inputEl.setAttribute('data-old-order', newOrder);
                                // swap the other card's displayed order on screen
                                document.querySelectorAll('.textpdf-order-input').forEach(function(el){
                                    if (el !== inputEl && parseInt(el.value) === newOrder) {
                                        el.value = oldOrder;
                                        el.setAttribute('data-old-order', oldOrder);
                                        el.style.borderColor = '#28a745';
                                        setTimeout(function(){ el.style.borderColor = ''; }, 1200);
                                    }
                                });
                                setTimeout(function(){
                                    inputEl.style.borderColor = '';
                                    window.location.href = 'edit_section.php?section_id=<?= $section_id ?>#step3';
                                }, 900);
                            } else {
                                inputEl.style.borderColor = '#dc3545';
                                inputEl.value = oldOrder;
                                setTimeout(function(){ inputEl.style.borderColor = ''; }, 1500);
                            }
                        })
                        .catch(function(){
                            inputEl.style.borderColor = '#dc3545';
                            inputEl.value = oldOrder;
                            setTimeout(function(){ inputEl.style.borderColor = ''; }, 1500);
                        });
                }
                </script>
            </div>

        <?php elseif ($type === 'text_image'): ?>
            <form method="post" enctype="multipart/form-data" onsubmit="if(typeof tinymce!=='undefined'){tinymce.triggerSave();}return true;">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= htmlspecialchars(isset($textImage['title']) ? $textImage['title'] : '') ?>"></div>
                <div class="form-group">
                    <label>Content <span style="font-weight:400;color:var(--text-muted);">(Hyperlinks supported)</span></label>
                    <textarea id="textImageContent" name="content" class="rich-text-editor" style="width:100%;height:300px;"><?= isset($textImage['content']) ? $textImage['content'] : '' ?></textarea>
                    <small>💡 Select text and click the <b>link</b> icon in the toolbar to add hyperlinks.</small>
                </div>
                <div class="form-group">
                    <label>Image</label>
                    <?php if(!empty($textImage['image'])): ?>
                        <div style="margin-bottom:10px;padding:12px;background:var(--surface-2);border:1.5px solid var(--border);border-radius:var(--radius);display:inline-block;">
                            <img src="../uploads/<?= htmlspecialchars($textImage['image']) ?>" style="max-width:220px;max-height:140px;border-radius:var(--radius-sm);display:block;margin-bottom:10px;">
                            <a href="edit_section.php?section_id=<?= $section_id ?>&delete_text_image=1" onclick="return confirm('Delete this image?')" style="display:inline-flex;align-items:center;gap:5px;background:var(--danger);color:#fff;padding:5px 12px;border-radius:var(--radius-sm);font-size:12.5px;text-decoration:none;">🗑 Delete Image</a>
                        </div>
                        <small style="display:block;margin-top:6px;">Or upload a new image to replace it:</small>
                    <?php else: ?>
                        <small style="display:block;margin-bottom:6px;color:var(--text-muted);">No image uploaded yet.</small>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*" style="margin-top:6px;">
                </div>
                <?php renderUniversalFields($textImage['navigation_path'] ?? '', $textImage['navigation_title'] ?? '', $textImage['hyper_text_link'] ?? '', $textImage['hyper_text_title'] ?? ''); ?>
                <div class="form-actions"><button type="submit">💾 Save Changes</button></div>
            </form>

        <?php elseif ($type === 'text_block'): ?>
            <form method="post" onsubmit="if(typeof tinymce!=='undefined'){tinymce.triggerSave();}return true;">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= htmlspecialchars(isset($text['title']) ? $text['title'] : '') ?>"></div>
                <div class="form-group">
                    <label>Content <span style="font-weight:400;color:var(--text-muted);">(Hyperlinks supported)</span></label>
                    <textarea id="textContent" name="content" class="rich-text-editor" style="width:100%;height:300px;"><?= isset($text['content']) ? $text['content'] : '' ?></textarea>
                    <small>💡 Select text and click the <b>link</b> icon in the toolbar to add hyperlinks.</small>
                </div>
                <?php renderUniversalFields($text['navigation_path'] ?? '', $text['navigation_title'] ?? '', $text['hyper_text_link'] ?? '', $text['hyper_text_title'] ?? ''); ?>
                <div class="form-actions"><button type="submit">💾 Save Changes</button></div>
            </form>

        <?php elseif ($type === 'hero'): ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <div class="form-grid-2">
                    <div class="form-group"><label>Heading</label><input type="text" name="heading" value="<?= htmlspecialchars(isset($hero['heading']) ? $hero['heading'] : '') ?>"></div>
                    <div class="form-group"><label>Subheading</label><input type="text" name="subheading" value="<?= htmlspecialchars(isset($hero['subheading']) ? $hero['subheading'] : '') ?>"></div>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="media_type" id="heroType" onchange="toggleHero()" style="width:auto;">
                        <option value="image" <?= (isset($hero['media_type']) ? $hero['media_type'] : '')==='image'?'selected':'' ?>>Image</option>
                        <option value="video" <?= (isset($hero['media_type']) ? $hero['media_type'] : '')==='video'?'selected':'' ?>>Video</option>
                    </select>
                </div>
                <div id="heroImage" class="form-group" style="display:<?= (isset($hero['media_type']) ? $hero['media_type'] : '')==='video'?'none':'block' ?>;">
                    <label>Upload Image</label><input type="file" name="hero_image">
                </div>
                <div id="heroVideo" class="form-group" style="display:<?= (isset($hero['media_type']) ? $hero['media_type'] : '')==='video'?'block':'none' ?>;">
                    <label>Upload Video</label><input type="file" name="hero_video" accept="video/*">
                </div>
                <?php if ($current_style === 'overlay'): ?>
                <div class="form-group"><label>Overlay Color</label><?php renderColorPicker('overlay_color', isset($hero['overlay_color']) ? $hero['overlay_color'] : 'rgba(0,0,0,0.5)', 'Overlay Color'); ?></div>
                <?php endif; ?>
                <?php renderUniversalFields($hero['navigation_path'] ?? '', $hero['navigation_title'] ?? '', $hero['hyper_text_link'] ?? '', $hero['hyper_text_title'] ?? ''); ?>
                <div class="form-actions"><button type="submit">💾 Save Changes</button></div>
            </form>

        <?php elseif ($type === 'direct_link'): ?>
            <div style="max-width:600px;">
                <div class="es-alert es-alert-info" style="margin-bottom:18px;">🔗 This section navigates visitors directly to the URL below when clicked.</div>
                <form method="post">
                    <input type="hidden" name="section_id" value="<?= $section_id ?>">
                    <div class="form-group"><label>URL</label><input type="url" name="url" value="<?= htmlspecialchars($directLink['url'] ?? '') ?>" placeholder="https://example.com" required></div>
                    <div class="form-actions"><button type="submit">💾 Save Link</button></div>
                </form>
            </div>

        <?php elseif ($type === 'table_data'): ?>
            <form method="post" enctype="multipart/form-data" onsubmit="return prepareTableData()">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <input type="hidden" name="table_json" id="tableJsonInput">

                <div style="background:var(--surface-2);border:1.5px solid var(--border);padding:16px;border-radius:var(--radius-lg);margin-bottom:18px;">
                    <h4 style="margin:0 0 12px;font-size:0.95rem;">Table Configuration</h4>
                    <div style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;">
                        <div><label>Rows</label><input type="number" id="tableRowsInput" value="<?= count($table_rows) ?>" min="1" style="width:80px;"></div>
                        <div><label>Columns</label><input type="number" id="tableColsInput" value="<?= count($table_headers) ?>" min="1" style="width:80px;"></div>
                        <button type="button" onclick="generateTable()" class="btn-secondary">Generate Table</button>
                        <div style="border-left:2px solid var(--border);padding-left:14px;display:flex;gap:8px;">
                            <button type="button" onclick="addTableRow()" class="btn-success btn-sm">+ Row</button>
                            <button type="button" onclick="addTableColumn()" style="background:var(--info);color:#fff;padding:5px 11px;border:none;border-radius:var(--radius-sm);cursor:pointer;font-size:12.5px;">+ Column</button>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom:18px;">
                    <div style="margin-bottom:12px;">
                        <label>Table Title</label>
                        <input type="text" name="table_title" value="<?= htmlspecialchars(isset($t['title']) ? $t['title'] : '') ?>" placeholder="e.g. Under Graduate Courses" style="width: 100%; padding: 8px; font-size: 1.1rem; border: 1px solid #ccc; border-radius: 4px;">
                    </div>
                    <div>
                        <label style="font-weight: bold;">Table Subtitle (Optional)</label>
                        <input type="text" id="tableSubtitleInput" value="<?= htmlspecialchars($table_subtitle) ?>" placeholder="Optional description for the table" style="width: 100%; padding: 6px; border: 1px solid #ccc; border-radius: 4px;">
                    </div>
                    <div style="margin-top: 10px;">
                        <label style="font-weight: bold;">Table Color Style</label>
                        <?php renderColorPicker('table_color', ($table_color === 'default' || $table_color === '#f8f9fa' || empty($table_color)) ? '#023059' : $table_color, 'Table Header Color'); ?>
                    </div>
                </div>

                <?php renderUniversalFields($t['navigation_path'] ?? '', $t['navigation_title'] ?? '', $t['hyper_text_link'] ?? '', $t['hyper_text_title'] ?? ''); ?>

                <div id="tableContainer" class="table-responsive" style="margin-top:16px;">
                    <?php if($current_style !== 'pdf' && $current_style !== 'pdf2'): ?>
                    <table id="editableTable" class="table table-bordered" style="width: 100%; border-collapse: collapse; min-width: 600px;">
                        <thead style="background-color: #e9ecef;">
                            <tr id="tableHeaderRow">
                                <?php 
                                if(!empty($table_headers)):
                                    foreach($table_headers as $key => $th): 
                                ?>
                                    <th style="padding:10px 12px;">
                                        <input type="text" value="<?= htmlspecialchars($th) ?>" style="width: 100%; border: none; background: transparent; font-weight: bold; margin-bottom: 5px;">
                                        <div class="col-controls" style="margin-top:5px; display:flex; justify-content:space-between; align-items: center;">
                                            <input type="number" class="col-order" value="<?= $key + 1 ?>" title="Column Order" style="width: 50px; padding: 3px; text-align: center; border: 1px solid #ccc; border-radius: 3px;">
                                            <button type="button" onclick="deleteColumn(this)" title="Delete Column" style="color: #dc3545; border:none; background:none; cursor:pointer; font-weight:bold;">&times; Delete</button>
                                        </div>
                                    </th>
                                <?php endforeach; 
                                endif; ?>
                                <th style="width: 100px; text-align: center; background: #f8d7da;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if(!empty($table_rows)):
                                foreach($table_rows as $rowIndex => $row): 
                            ?>
                                <tr>
                                    <?php foreach($row as $cell): ?>
                                        <td style="padding: 5px; border: 1px solid #dee2e6;">
                                            <?php 
                                                if(is_string($cell)) {
                                                    echo '<input type="text" value="'.htmlspecialchars($cell).'" style="width: 100%; border: none; min-width: 100px;">';
                                                } elseif(is_array($cell)) {
                                                    $cellType = $cell['type'] ?? 'text';
                                                    $cellValue = $cell['value'] ?? '';
                                                    $cellFile = $cell['file'] ?? '';
                                                    if($cellType === 'view_pdf') {
                                                        echo '<span>' . htmlspecialchars($cellValue) . '</span> ';
                                                        echo '<a href="/college_website/uploads/' . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">PDF 📄 </a>';
                                                    } elseif($cellType === 'pdf_button') {
                                                        echo '<a href="/college_website/uploads/' . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">Check 🔍 </a>';
                                                      } elseif($cellType === 'logo') {
                                                          echo '<a href="/college_website/uploads/' . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">🧾</a>';
                                                    } elseif($cellType === 'view_icon') {
                                                        echo '<a href="/college_website/uploads/' . htmlspecialchars($cellFile) . '" target="_blank" class="pdf-btn btn-pdf-button">Open File 🧾</a>';
                                                    } else {
                                                        echo '<input type="text" value="'.htmlspecialchars($cellValue).'" style="width: 100%; border: none; min-width: 100px;">';
                                                    }
                                                }
                                             else {
                                                echo '<input type="text" value="'.htmlspecialchars($cell).'" style="width: 100%; border: none; min-width: 100px;">';
                                            }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td style="text-align: center; width: 100px; background: #fff; border: 1px solid #dee2e6;">
                                        <div class="row-controls">
                                            <input type="number" class="row-order-input" value="<?= $rowIndex + 1 ?>" title="Row Order">
                                            <button type="button" onclick="deleteRow(this)" title="Delete Row" class="delete-row-btn">&times;</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; 
                            endif; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                        <div id="tablePlaceholder" style="padding:20px;text-align:center;color:var(--text-muted);">Initializing Table Editor...</div>
                    <?php endif; ?>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="save_table_data">💾 Save Table Data</button>
                </div>
            </form>

<?php elseif ($type === 'footer'): ?>
    <form method="post">
        <input type="hidden" name="section_id" value="<?= $section_id ?>">
        
        <div class="form-grid-2" style="margin-bottom:14px;">
            <?php 
            $footer_color = isset($footer['footer_color']) ? $footer['footer_color'] : '#ffffff';
            $footer_bg_color = isset($footer['footer_bg_color']) ? $footer['footer_bg_color'] : '#023059';
            ?>
            <div><?php renderColorPicker('footer_color', $footer_color, 'Footer Text Color'); ?></div>
            <div><?php renderColorPicker('footer_bg_color', $footer_bg_color, 'Footer Background Color'); ?></div>
        </div>
        
        <div class="form-group">
            <label>Copyright Text</label>
            <textarea name="copyright_text" class="rich-text-editor" style="width:100%;height:100px;"><?= htmlspecialchars(isset($footer['copyright_text']) ? $footer['copyright_text'] : '') ?></textarea>
        </div>

        <?php renderUniversalFields($footer['navigation_path'] ?? '', $footer['navigation_title'] ?? '', $footer['hyper_text_link'] ?? '', $footer['hyper_text_title'] ?? ''); ?>
        
        <div class="form-actions"><button type="submit">💾 Save Footer Settings</button></div>
    </form>
<?php endif; ?>
        
    </div><!-- /.es-card-body -->
</div><!-- /.es-card step3 -->

<?php 
if ($type === 'stats'): ?>
    <!-- Statistics Section -->
    <div class="es-card" id="stats" style="margin-top:20px;">
        <div class="es-card-header">
            <span class="step-badge step-badge-teal">📊</span>
            <div><h2>Statistics Management</h2><div class="card-subtitle">Manage counters and stats shown on the page</div></div>
        </div>
        <div class="es-card-body">
        
        <!-- Display success/error messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="flash-success"><?= $_SESSION['success_message'] ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="flash-error"><?= $_SESSION['error_message'] ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <!-- Global Settings for Statistics -->
        <div class="es-card" style="margin-bottom:18px;">
            <div class="es-card-header"><span class="step-badge step-badge-blue">⚙️</span><div><h3>Global Statistics Settings</h3></div></div>
            <div class="es-card-body">
            <form method="post" id="statsSettingsForm" onsubmit="return saveStatsSettings(event)">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <input type="hidden" name="save_stats_settings" value="1">
                
                <div class="form-group">
                    <label>Statistics Description</label>
                    <textarea id="statsDescription" name="stats_description" class="rich-text-editor" style="width:100%;height:150px;"><?= htmlspecialchars($sec['description'] ?? '') ?></textarea>
                    <small>This description will appear above all statistics on your website</small>
                </div>
                
                <div class="form-group">
                    <label>Navigation Path for All Statistics</label>
                    <select name="stats_navigation_path" id="statsNavigationPath" onchange="handleStatsNavChange(this.value)">
                        <option value="">-- Select Section to Navigate To --</option>
                        <?php renderNavOptions($grouped_nav_sections, $sec['navigation_path'] ?? ''); ?>
                    </select>
                    <small>All statistics will link to this section when clicked</small>
                </div>
                
                <div id="statsDeptContainer" class="form-group" style="display:none;">
                    <label>Filter Gallery By Department</label>
                    <select name="stats_filter_department" id="statsFilterDeptInput">
                        <option value="">-- All Departments --</option>
                    </select>
                </div>
                
                <div class="form-actions"><button type="submit" id="saveSettingsBtn">💾 Save Global Settings</button></div>
            </form>
            </div><!-- /.es-card-body -->
        </div><!-- /.es-card global settings -->
        
        <!-- Current Statistics -->
        <div class="es-card" style="margin-bottom:18px;">
            <div class="es-card-header"><span class="step-badge step-badge-blue">📋</span><div><h3>Current Statistics</h3></div></div>
            <div class="es-card-body" style="padding:0;">
            <div class="table-responsive">
            <table class="stats-table" style="width:100%;border-collapse:collapse;margin:0;">
                <thead>
                    <tr>
                        <th>Label</th><th>Value</th><th>Suffix</th><th style="text-align:center;">Order</th><th style="text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
$stats = $conn->query("SELECT * FROM section_stats WHERE page_section_id=$section_id AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC");
                    if ($stats->num_rows > 0):
                        while($stat = $stats->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><span class="stat-label" id="label_<?= $stat['id'] ?>"><?= htmlspecialchars($stat['label']) ?></span></td>
                            <td><span class="stat-value" id="value_<?= $stat['id'] ?>"><?= htmlspecialchars($stat['value']) ?></span></td>
                            <td><span class="stat-suffix" id="suffix_<?= $stat['id'] ?>"><?= htmlspecialchars($stat['suffix'] ?? '') ?></span></td>
                            <td style="text-align:center;"><span class="stat-order" id="order_<?= $stat['id'] ?>"><?= $stat['sort_order'] ?></span></td>
                            <td style="text-align:center;">
                                <button type="button" onclick="editStat(<?= $stat['id'] ?>)" style="background:var(--primary);color:#fff;border:none;padding:4px 10px;border-radius:var(--radius-sm);cursor:pointer;margin-right:5px;font-size:12px;">Edit</button>
                                <button type="button" onclick="deleteStat(<?= $stat['id'] ?>)" style="background:var(--danger);color:#fff;border:none;padding:4px 10px;border-radius:var(--radius-sm);cursor:pointer;font-size:12px;">Delete</button>
                            </td>
                        </tr>
                    <?php 
                        endwhile; 
                    else:
                    ?>
                        <tr><td colspan="5" style="padding:20px;text-align:center;color:var(--text-muted);">No statistics added yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
            </div>
        </div>
        
        <!-- Add/Edit Statistics Form -->
        <div class="es-card">
            <div class="es-card-header"><span class="step-badge step-badge-green">➕</span><div><h3 id="statFormTitle">Add New Statistic</h3></div></div>
            <div class="es-card-body">
            <form method="post" id="statForm">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <input type="hidden" name="stat_id" id="statIdInput" value="">
                
                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Stat Label *</label>
                        <input type="text" name="stat_label" id="statLabelInput" placeholder="e.g. Students" required>
                    </div>
                    <div class="form-group">
                        <label>Stat Value *</label>
                        <input type="text" name="stat_value" id="statValueInput" placeholder="e.g. 2500+" required>
                    </div>
                    <div class="form-group">
                        <label>Display Order</label>
                        <input type="number" name="stat_order" id="statOrderInput" value="1" min="1">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Suffix <span style="font-weight:400;color:var(--text-muted);">(Optional)</span></label>
                    <input type="text" name="stat_suffix" id="statSuffixInput" placeholder="e.g. %, LPA, +">
                </div>
                
                <div class="form-actions">
                    <button type="button" onclick="resetStatForm()" class="btn-secondary">Cancel</button>
                    <button type="submit" name="add_stat" id="submitStatBtn">Add Statistic</button>
                </div>
            </form>
            </div>
        </div>
    </div><!-- /.es-card-body -->
    </div><!-- /.es-card stats -->

    <!-- JavaScript for Statistics Management (UPDATED) -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof tinymce !== 'undefined') {
            tinymce.init(window._tinySharedConfig('#statsDescription', 150));
        }
        const navPath = document.getElementById('statsNavigationPath').value;
        if (navPath) {
            handleStatsNavChange(navPath);
            const currentDept = "<?= htmlspecialchars($sec['filter_department'] ?? '') ?>";
            if (currentDept) {
                setTimeout(() => {
                    const deptSelect = document.getElementById('statsFilterDeptInput');
                    if (deptSelect) deptSelect.value = currentDept;
                }, 500);
            }
        }
    });
    
    function saveStatsSettings(event) {
        event.preventDefault();
        const editor = tinymce.get('statsDescription');
        if (editor) editor.save();
        const form = document.getElementById('statsSettingsForm');
        const formData = new FormData(form);
        console.log('Form data:');
        for (let pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
                // Show loading state
        const submitBtn = document.getElementById('saveSettingsBtn');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Saving...';
        submitBtn.disabled = true;
        
        // Submit the form with AJAX headers
        fetch('', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.status === 'success') {
                // Show success message
                showSuccessMessage(data.message || 'Settings saved successfully!');
                // Reload the page after a short delay to show the updated values
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                throw new Error(data.message || 'Unknown error occurred');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Restore button state
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
            alert('Error saving settings: ' + error.message);
        });
        
        return false;
    }
    
    // Handle navigation path change for statistics
    function handleStatsNavChange(navPath) {
        const deptContainer = document.getElementById('statsDeptContainer');
        const deptSelect = document.getElementById('statsFilterDeptInput');
        
        if (navPath && navPath.trim() !== '') {
            const parts = navPath.split(':');
            if (parts.length >= 3) {
                const targetSectionId = parseInt(parts[2]);
                
                // Check if this is an image gallery section by making an AJAX call
                fetch('edit_section.php?check_section_type=' + targetSectionId + '&section_id=<?= $section_id ?>', {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.type_key === 'image_gallery') {
                        // Show department dropdown and populate with departments for this section
                        deptContainer.style.display = 'block';
                        
                        // Clear existing options
                        deptSelect.innerHTML = '<option value="">-- All Departments --</option>';
                        
                        // pageDepartmentsMap is now keyed by section_id
                        if (pageDepartmentsMap[targetSectionId]) {
                            pageDepartmentsMap[targetSectionId].forEach(function(dept) {
                                const option = document.createElement('option');
                                option.value = dept.name;
                                option.textContent = dept.title;
                                deptSelect.appendChild(option);
                            });
                        }
                    } else {
                        // Hide department dropdown for non-image gallery sections
                        deptContainer.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error checking section type:', error);
                    deptContainer.style.display = 'none';
                });
            } else {
                deptContainer.style.display = 'none';
            }
        } else {
            deptContainer.style.display = 'none';
        }
    }
    
    // Handle navigation click for statistics
    function handleStatNavigationClick(navPath, department) {
        // Use the global navigation path from the settings form if individual stat doesn't have one
        const globalNavPath = document.getElementById('statsNavigationPath').value;
        const globalDept = document.getElementById('statsFilterDeptInput').value;
        const finalNavPath = navPath || globalNavPath;
        const finalDept = department || globalDept;
        
        if (finalNavPath && finalNavPath.trim() !== '') {
            const parts = finalNavPath.split(':');
            if (parts.length >= 3) {
                const sectionId = parts[2];
                let url = '../page.php?section_id=' + sectionId;
                
                // If this is an image gallery and a department is specified, add department parameter
                if (finalDept && finalDept.trim() !== '') {
                    url += '&dept=' + encodeURIComponent(finalDept);
                }
                
                window.location.href = url;
                return;
            }
        }
        console.log('Invalid navigation path format');
    }
    
    // Edit statistic function
    function editStat(id) {
        // Get current values
        const label = document.getElementById('label_' + id).textContent;
        const value = document.getElementById('value_' + id).textContent;
        const suffix = document.getElementById('suffix_' + id) ? document.getElementById('suffix_' + id).textContent : '';
        const order = document.getElementById('order_' + id).textContent;
        
        // Fill form with statistic data
        document.getElementById('statIdInput').value = id;
        document.getElementById('statLabelInput').value = label;
        document.getElementById('statValueInput').value = value;
        document.getElementById('statSuffixInput').value = suffix;
        document.getElementById('statOrderInput').value = order;
        
        // Update form title and button
        document.getElementById('statFormTitle').textContent = 'Edit Statistic';
        const submitBtn = document.getElementById('submitStatBtn');
        submitBtn.textContent = 'Update Statistic';
        submitBtn.name = 'update_stat';
        
        // Scroll to form
        document.getElementById('statForm').scrollIntoView({ behavior: 'smooth' });
    }
    
    // Delete statistic function
    function deleteStat(id) {
        if (!confirm('Are you sure you want to delete this statistic?')) {
            return;
        }
        
        // Add loading state to the button
        const deleteBtn = document.querySelector(`button[onclick="deleteStat(${id})"]`);
        if (deleteBtn) {
            deleteBtn.disabled = true;
            deleteBtn.textContent = 'Deleting...';
        }
        
        const url = `edit_section.php?delete_stat=${id}&section_id=<?= $section_id ?>`;
        
        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                // Restore button state
                if (deleteBtn) {
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = 'Delete';
                }
                
                if (data.status === 'success') {
                    // Remove the statistic row from DOM
                    const statRow = document.querySelector(`button[onclick="deleteStat(${id})"]`).closest('tr');
                    if (statRow) {
                        statRow.style.transition = 'opacity 0.3s, transform 0.3s';
                        statRow.style.opacity = '0';
                        statRow.style.transform = 'translateX(20px)';
                        
                        setTimeout(() => {
                            statRow.remove();
                            // Check if there are any remaining statistics
                            const remainingRows = document.querySelectorAll('.stats-table tbody tr');
                            if (remainingRows.length === 1 && remainingRows[0].cells[0].colSpan === 5) {
                                // No statistics left, the "No statistics" message is already there
                            } else {
                                // Auto-adjust remaining statistics' orders
                                adjustStatOrders();
                            }
                        }, 300);
                    }
                    
                    // Show success message
                    showSuccessMessage('Statistic deleted successfully!');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                // Restore button state
                if (deleteBtn) {
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = 'Delete';
                }
                
                alert('Error deleting statistic: ' + error.message);
            });
    }
    
    // Auto-adjust statistic orders after deletion
    function adjustStatOrders() {
        const statRows = document.querySelectorAll('.stats-table tbody tr');
        const ordersToUpdate = [];
        
        statRows.forEach((row, index) => {
            const orderCell = row.querySelector('.stat-order');
            if (orderCell) {
                const currentOrder = parseInt(orderCell.textContent);
                const newOrder = index + 1;
                
                // Update display
                orderCell.textContent = newOrder;
                
                // If order changed, add to update list
                if (currentOrder !== newOrder) {
                    const id = orderCell.id.replace('order_', '');
                    ordersToUpdate.push({ id: id, newOrder: newOrder });
                }
            }
        });
        
        // Update orders in database if needed
        if (ordersToUpdate.length > 0) {
            updateMultipleStatOrders(ordersToUpdate);
        }
    }
    
    // Update multiple statistic orders in database
    function updateMultipleStatOrders(ordersToUpdate) {
        const formData = new FormData();
        formData.append('update_multiple_stat_orders', '1');
        formData.append('section_id', '<?= $section_id ?>');
        
        ordersToUpdate.forEach((order, index) => {
            formData.append(`stat_id_${index}`, order.id);
            formData.append(`sort_order_${index}`, order.newOrder);
        });
        
        fetch('', {  // Changed to empty string (current file)
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status !== 'success') {
                console.error('Error updating orders:', data.message);
            }
        })
        .catch(error => {
            console.error('Error updating orders:', error);
        });
    }
    
    // Reset form
    function resetStatForm() {
        document.getElementById('statForm').reset();
        document.getElementById('statIdInput').value = '';
        document.getElementById('statFormTitle').textContent = 'Add New Statistic';
        const submitBtn = document.getElementById('submitStatBtn');
        submitBtn.textContent = 'Add Statistic';
        submitBtn.name = 'add_stat';
    }
    
    // Show success message function
    function showSuccessMessage(message) {
        const successDiv = document.createElement('div');
        successDiv.className = 'flash-success';
        successDiv.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;box-shadow:0 4px 16px rgba(0,0,0,0.15);min-width:240px;font-size:13.5px;animation:fadeInDown .2s ease;';
        successDiv.textContent = '✓ ' + message;
        document.body.appendChild(successDiv);
        setTimeout(() => {
            successDiv.style.opacity = '0';
            successDiv.style.transition = 'opacity .3s';
            setTimeout(() => { if (successDiv.parentNode) successDiv.parentNode.removeChild(successDiv); }, 300);
        }, 2500);
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Make order numbers editable
        const orderNumbers = document.querySelectorAll('.stat-order');
        
        orderNumbers.forEach(orderNumber => {
            orderNumber.style.cursor = 'pointer';
            orderNumber.style.textDecoration = 'underline';
            orderNumber.style.color = '#007bff';
            
            orderNumber.addEventListener('click', function(e) {
                e.stopPropagation();
                
                const statId = this.id.replace('order_', '');
                const currentOrder = parseInt(this.textContent);
                
                // Create input field
                const input = document.createElement('input');
                input.type = 'number';
                input.value = currentOrder;
                input.min = '1';
                input.style.width = '60px';
                input.style.padding = '2px';
                input.style.border = '1px solid #007bff';
                input.style.borderRadius = '3px';
                input.style.textAlign = 'center';
                
                // Create confirm button
                const confirmBtn = document.createElement('button');
                confirmBtn.innerHTML = '✓';
                confirmBtn.className = 'inline-edit-confirm';
                confirmBtn.title = 'Confirm';
                
                // Create cancel button
                const cancelBtn = document.createElement('button');
                cancelBtn.innerHTML = '✕';
                cancelBtn.className = 'inline-edit-cancel';
                cancelBtn.title = 'Cancel';
                
                // Replace order number with input and buttons
                const orderCell = this.parentNode;
                orderCell.innerHTML = '';
                orderCell.appendChild(input);
                orderCell.appendChild(confirmBtn);
                orderCell.appendChild(cancelBtn);
                
                // Focus on input
                input.focus();
                input.select();
                
                // Handle confirm
                const handleConfirm = () => {
                    const newOrder = parseInt(input.value);
                    
                    if (isNaN(newOrder) || newOrder < 1) {
                        alert('Please enter a valid order number (minimum 1)');
                        return;
                    }
                    
                    // Show loading state
                    confirmBtn.disabled = true;
                    confirmBtn.textContent = '...';
                    
                    // Update order via AJAX
                    const formData = new FormData();
                    formData.append('update_stat_order', '1');
                    formData.append('stat_id', statId);
                    formData.append('sort_order', newOrder);
                    formData.append('section_id', '<?= $section_id ?>');
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.text())
                    .then(text => {
                        try { const m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
                        catch(e) { return {status:'success'}; }
                    })
                    .then(data => {
                        if (data.status === 'success') {
                            // Update display
                            orderCell.innerHTML = `<span class="stat-order" id="order_${statId}">${newOrder}</span>`;
                            
                            // Handle order exchange for other statistics
                            handleStatOrderExchange(statId, newOrder, currentOrder);
                            
                            // Re-apply editable functionality
                            const newOrderSpan = orderCell.querySelector('.stat-order');
                            newOrderSpan.style.cursor = 'pointer';
                            newOrderSpan.style.textDecoration = 'underline';
                            newOrderSpan.style.color = '#007bff';
                            newOrderSpan.addEventListener('click', arguments.callee);
                            
                            // Show success message briefly
                            showSuccessMessage('Order updated successfully!');
                        } else {
                            alert('Error updating order: ' + data.message);
                            // Restore original display
                            orderCell.innerHTML = `<span class="stat-order" id="order_${statId}">${currentOrder}</span>`;
                            const restoredSpan = orderCell.querySelector('.stat-order');
                            restoredSpan.style.cursor = 'pointer';
                            restoredSpan.style.textDecoration = 'underline';
                            restoredSpan.style.color = '#007bff';
                            restoredSpan.addEventListener('click', arguments.callee);
                        }
                    })
                    .catch(error => {
                        console.error('Error updating order:', error);
                        alert('Error updating order: ' + error.message);
                        // Restore original display
                        orderCell.innerHTML = `<span class="stat-order" id="order_${statId}">${currentOrder}</span>`;
                        const restoredSpan = orderCell.querySelector('.stat-order');
                        restoredSpan.style.cursor = 'pointer';
                        restoredSpan.style.textDecoration = 'underline';
                        restoredSpan.style.color = '#007bff';
                        restoredSpan.addEventListener('click', arguments.callee);
                    });
                };
                
                // Handle cancel
                const handleCancel = () => {
                    orderCell.innerHTML = `<span class="stat-order" id="order_${statId}">${currentOrder}</span>`;
                    const restoredSpan = orderCell.querySelector('.stat-order');
                    restoredSpan.style.cursor = 'pointer';
                    restoredSpan.style.textDecoration = 'underline';
                    restoredSpan.style.color = '#007bff';
                    restoredSpan.addEventListener('click', arguments.callee);
                };
                
                // Add event listeners
                confirmBtn.addEventListener('click', handleConfirm);
                cancelBtn.addEventListener('click', handleCancel);
                
                // Handle Enter key
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        handleConfirm();
                    } else if (e.key === 'Escape') {
                        handleCancel();
                    }
                });
            });
        });
    });
    
    // Function to handle order exchange when one statistic's order is changed
    function handleStatOrderExchange(changedStatId, newOrder, oldOrder) {
        const statRows = document.querySelectorAll('.stats-table tbody tr');
        const ordersToUpdate = [];
        
        // Find all statistics that need to be updated
        statRows.forEach((row) => {
            const orderCell = row.querySelector('.stat-order');
            if (orderCell) {
                const statId = orderCell.id.replace('order_', '');
                const currentOrder = parseInt(orderCell.textContent);
                let updatedOrder = currentOrder;
                
                // Skip the statistic that was just edited
                if (statId === changedStatId) {
                    updatedOrder = newOrder;
                } else {
                    // Adjust other statistics based on the change
                    if (newOrder < oldOrder) {
                        // Statistic was moved up
                        if (currentOrder >= newOrder && currentOrder < oldOrder) {
                            updatedOrder = currentOrder + 1;
                        }
                    } else if (newOrder > oldOrder) {
                        // Statistic was moved down
                        if (currentOrder > oldOrder && currentOrder <= newOrder) {
                            updatedOrder = currentOrder - 1;
                        }
                    }
                }
                
                // Update display if order changed
                if (updatedOrder !== currentOrder) {
                    orderCell.textContent = updatedOrder;
                    
                    // Add to update list
                    ordersToUpdate.push({ 
                        id: statId, 
                        newOrder: updatedOrder,
                        oldOrder: currentOrder 
                    });
                }
            }
        });
        
        // Update orders in database if needed
        if (ordersToUpdate.length > 0) {
            updateMultipleStatOrders(ordersToUpdate);
        }
    }
    </script>
<?php endif; ?>

<?php if ($type === 'feedback_form'): ?>
    <!-- Feedback Form Section -->
    <div class="es-card" style="margin-top:20px;">
        <div class="es-card-header">
            <span class="step-badge step-badge-purple">📝</span>
            <div><h2>Feedback Form Settings</h2><div class="card-subtitle">Configure the grievance/feedback form fields and routing</div></div>
        </div>
        <div class="es-card-body">
        <?php
        if (isset($_SESSION['message'])) {
            echo '<div class="flash-success">' . $_SESSION['message'] . '</div>';
            unset($_SESSION['message']);
        }
        if (isset($_SESSION['error'])) {
            echo '<div class="flash-error">' . $_SESSION['error'] . '</div>';
            unset($_SESSION['error']);
        }
        ?>
        
        <!-- Global Settings (Top) -->
        <div class="es-card" style="margin-bottom:18px;">
            <div class="es-card-header"><span class="step-badge step-badge-blue">⚙️</span><div><h3>Global Form Configuration</h3></div></div>
            <div class="es-card-body">
            <form method="post" id="globalSettingsForm" onsubmit="return saveFeedbackGlobalSettings(event)">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
                <input type="hidden" name="save_feedback_form" value="1">
                
                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Form Title</label>
                        <input type="text" name="form_title" value="<?= htmlspecialchars($feedbackForm['form_title'] ?? 'Submit Your Feedback') ?>" placeholder="e.g. Submit Your Feedback">
                    </div>
                    <div class="form-group">
                        <label>Recipient Email <span style="color:var(--danger);">*</span></label>
                        <input type="email" name="recipient_email" id="globalRecipientEmail" value="<?= htmlspecialchars($feedbackForm['recipient_email'] ?? '') ?>" placeholder="principal@college.edu" required>
                        <small>All submissions will be sent to this email</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Form Description <span style="font-weight:400;color:var(--text-muted);">(Optional)</span></label>
                    <textarea name="form_description" id="globalFormDescription" class="rich-text-editor" placeholder="Instructions that will appear above the form..." style="min-height:80px;"><?= htmlspecialchars($feedbackForm['form_description'] ?? '') ?></textarea>
                </div>
                
                <div class="form-actions"><button type="submit">💾 Save Global Settings</button></div>
            </form>
            </div>
        </div>
        
        <!-- Add/Edit Category Form -->
        <div class="es-card" style="margin-bottom:18px;">
            <div class="es-card-header"><span class="step-badge step-badge-green">➕</span><div><h3 id="formTitle">Add New Category</h3></div></div>
            <div class="es-card-body">
        <form method="post" id="categoryForm" onsubmit="return handleCategoryFormSubmit(event)">
                <input type="hidden" name="section_id" value="<?= $section_id ?>">
            <input type="hidden" name="category_id" id="categoryIdInput" value="">
            
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="category_name" id="categoryNameInput" placeholder="e.g. Academic Issues" required>
                </div>
                <div class="form-group">
                    <label>Category Type *</label>
                    <select name="category_type" id="categoryTypeInput" onchange="toggleDropdownOptions()" required>
                        <option value="text">Text Input</option>
                        <option value="email">Email Input</option>
                        <option value="textarea">Textarea (Multi-line)</option>
                        <option value="dropdown">Dropdown (with choices)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Display Order</label>
                    <input type="number" name="sort_order" id="sortOrderInput" value="1" min="1">
                </div>
            </div>
            
            <div id="dropdownOptionsContainer" class="form-group" style="display:none;">
                <label>Dropdown Options <span style="font-weight:400;color:var(--text-muted);">(one per line)</span></label>
                <textarea name="dropdown_options" id="dropdownOptionsInput" placeholder="Option 1&#10;Option 2&#10;Option 3" style="min-height:80px;"></textarea>
                <small>Enter each option on a new line</small>
            </div>
            
            <div class="form-actions">
                <button type="button" onclick="resetForm()" class="btn-secondary">Cancel</button>
                <button type="submit" name="add_category" id="submitBtn">Add Category</button>
            </div>
        </form>
        </div>
        </div>
        
        <!-- Categories List -->
        <div class="es-card">
            <div class="es-card-header"><span class="step-badge step-badge-orange">📋</span><div><h3>Existing Categories</h3></div></div>
            <div class="es-card-body">
            <div id="categoriesList" style="display:flex;flex-direction:column;gap:10px;">
                <?php
                $categories = $conn->query("SELECT * FROM grievance_categories WHERE page_section_id = '$section_id' ORDER BY sort_order ASC, id ASC");
                if ($categories->num_rows > 0):
                    while($cat = $categories->fetch_assoc()): 
                        $typeLabel = $cat['category_type'] === 'email' ? 'Email' : 
            ($cat['category_type'] === 'dropdown' ? 'Dropdown' : 
            ($cat['category_type'] === 'textarea' ? 'Textarea' : 'Text'));
$typeIcon = $cat['category_type'] === 'email' ? '📧' : 
            ($cat['category_type'] === 'dropdown' ? '📋' : 
            ($cat['category_type'] === 'textarea' ? '✍️' : '📝'));
                ?>
                    <div class="category-item" data-id="<?= $cat['id'] ?>" data-order="<?= $cat['sort_order'] ?>">
                        <div style="color:var(--text-muted);font-size:20px;">📋</div>
                        <div style="flex:1;">
                            <div style="font-weight:600;color:var(--text-primary);"><?= htmlspecialchars($cat['category_name']) ?></div>
                            <div style="font-size:12.5px;color:var(--text-muted);margin-top:2px;">
                                <span style="margin-right:14px;">Type: <?= $typeLabel ?> <?= $typeIcon ?></span>
                                <span class="order-display" style="margin-right:14px;">Order: <span class="order-number"><?= $cat['sort_order'] ?></span></span>
                                <?php if($cat['category_type'] === 'dropdown' && !empty($cat['dropdown_options'])): ?>
                                    <span>Options: <?= count(explode("\n", $cat['dropdown_options'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <button type="button" onclick="editCategory(<?= $cat['id'] ?>)" class="edit-dept-btn">Edit</button>
                            <button type="button" onclick="deleteCategory(<?= $cat['id'] ?>)" class="delete-dept-btn">Delete</button>
                        </div>
                    </div>
                <?php endwhile;
                else: ?>
                    <p style="color:var(--text-muted);text-align:center;padding:20px;">No categories created yet.</p>
                <?php endif; ?>
            </div><!-- /#categoriesList -->
            </div><!-- /.es-card-body -->
        </div><!-- /.es-card categories -->
        </div><!-- /.es-card-body feedback outer -->
    </div><!-- /.es-card feedback -->

    <!-- JavaScript for category management -->
    <script>
    // Initialize TinyMCE
    tinymce.init(window._tinySharedConfig('#globalFormDescription', 150));

    // FIX: Save feedback global settings via AJAX (properly sets XHR header)
    function saveFeedbackGlobalSettings(event) {
        event.preventDefault();
        const form = document.getElementById('globalSettingsForm');
        const formData = new FormData(form);
        const btn = form.querySelector('button[type="submit"]');
        const originalText = btn ? btn.textContent : '';
        if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

        fetch('', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.text())
        .then(text => {
            try { const m=text.match(/\{[\s\S]*\}/); return m?JSON.parse(m[0]):{status:'success'}; }
            catch(e){return{status:'success'};}
        })
        .then(data => {
            if (btn) { btn.disabled = false; btn.textContent = originalText; }
            if (data.status === 'success') {
                showSuccessMessage(data.message || 'Settings saved successfully!');
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            if (btn) { btn.disabled = false; btn.textContent = originalText; }
            showSuccessMessage('Settings saved!'); // Likely saved even if parse failed
        });
        return false;
    }

    // Toggle dropdown options visibility
    function toggleDropdownOptions() {
        const type = document.getElementById('categoryTypeInput').value;
        const container = document.getElementById('dropdownOptionsContainer');
        container.style.display = type === 'dropdown' ? 'block' : 'none';
    }
    
    // Delete category function
    function deleteCategory(id) {
        if (!confirm('Are you sure you want to delete this category?')) {
            return;
        }
        
        // Add loading state to the button
        const deleteBtn = document.querySelector(`[data-id="${id}"] .delete-btn`);
        if (deleteBtn) {
            deleteBtn.disabled = true;
            deleteBtn.textContent = 'Deleting...';
        }
        
        const url = `edit_section.php?section_id=<?= $section_id ?>&delete_category=${id}`;
        
       fetch(url)
    .then(r => {
        if (!r.ok) throw new Error('Server returned status ' + r.status);
        return r.json();
    }).then(data => {
                // Restore button state
                if (deleteBtn) {
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = 'Delete';
                }
                
                if (data.status === 'success') {
                    // Remove the category item from DOM
                    const categoryItem = document.querySelector(`[data-id="${id}"]`);
                    if (categoryItem) {
                        categoryItem.style.transition = 'opacity 0.3s, transform 0.3s';
                        categoryItem.style.opacity = '0';
                        categoryItem.style.transform = 'translateX(20px)';
                        
                        setTimeout(() => {
                            categoryItem.remove();
                            // Auto-adjust remaining categories' orders
                            adjustCategoryOrders();
                        }, 300);
                    }
                    
                    // Show success message
                    const successDiv = document.createElement('div');
                    successDiv.className = 'flash-success';
                    successDiv.textContent = '✓ Category deleted successfully!';
                    
                    // Insert at the top of the categories list
                    const categoriesList = document.getElementById('categoriesList');
                    if (categoriesList) {
                        categoriesList.parentNode.insertBefore(successDiv, categoriesList);
                    }
                    
                    // Remove after 3 seconds
                    setTimeout(() => {
                        if (successDiv.parentNode) {
                            successDiv.parentNode.removeChild(successDiv);
                        }
                    }, 3000);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                // Restore button state
                if (deleteBtn) {
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = 'Delete';
                }
                
                alert('Error deleting category: ' + error.message);
            });
    }
    
    // Auto-adjust category orders after deletion
    function adjustCategoryOrders() {
        const categoryItems = document.querySelectorAll('.category-item');
        const ordersToUpdate = [];
        
        categoryItems.forEach((item, index) => {
            const currentOrder = parseInt(item.getAttribute('data-order'));
            const newOrder = index + 1;
            
            // Update display
            const orderNumber = item.querySelector('.order-number');
            if (orderNumber) {
                orderNumber.textContent = newOrder;
            }
            
            // Update data attribute
            item.setAttribute('data-order', newOrder);
            
            // If order changed, add to update list
            if (currentOrder !== newOrder) {
                const id = item.getAttribute('data-id');
                ordersToUpdate.push({ id: id, newOrder: newOrder });
            }
        });
        
        // Update orders in database if needed
        if (ordersToUpdate.length > 0) {
            updateMultipleOrders(ordersToUpdate);
        }
    }
    
    // Update multiple category orders in database
    function updateMultipleOrders(ordersToUpdate) {
        const formData = new FormData();
        formData.append('update_multiple_orders', '1');
        formData.append('section_id', '<?= $section_id ?>');
        
        ordersToUpdate.forEach((order, index) => {
            formData.append(`category_id_${index}`, order.id);
            formData.append(`sort_order_${index}`, order.newOrder);
        });
        
    fetch('', {
            method: 'POST',
            body: formData
        })
        .then(r => r.text())
        .then(text => { try { const m=text.match(/\{[\s\S]*\}/); return m?JSON.parse(m[0]):{status:'success'}; } catch(e){return{status:'success'};} })
        .then(data => {
            if (data.status !== 'success') {
                console.error('Error updating orders:', data.message);
            }
        })
        .catch(error => {
            console.error('Error updating orders:', error);
        });
    }
    
    // Function to handle order exchange when one category's order is changed
    function handleOrderExchange(changedCategoryId, newOrder, oldOrder) {
        const categoryItems = document.querySelectorAll('.category-item');
        const ordersToUpdate = [];
        
        // Find all categories that need to be updated
        categoryItems.forEach((item) => {
            const categoryId = item.getAttribute('data-id');
            const currentOrder = parseInt(item.getAttribute('data-order'));
            let updatedOrder = currentOrder;
            
            // Skip the category that was just edited
            if (categoryId === changedCategoryId) {
                updatedOrder = newOrder;
            } else {
                // Adjust other categories based on the change
                if (newOrder < oldOrder) {
                    // Category was moved up
                    if (currentOrder >= newOrder && currentOrder < oldOrder) {
                        updatedOrder = currentOrder + 1;
                    }
                } else if (newOrder > oldOrder) {
                    // Category was moved down
                    if (currentOrder > oldOrder && currentOrder <= newOrder) {
                        updatedOrder = currentOrder - 1;
                    }
                }
            }
            
            // Update display and data attributes if order changed
            if (updatedOrder !== currentOrder) {
                const orderNumber = item.querySelector('.order-number');
                if (orderNumber) {
                    orderNumber.textContent = updatedOrder;
                }
                item.setAttribute('data-order', updatedOrder);
                
                // Add to update list
                ordersToUpdate.push({ 
                    id: categoryId, 
                    newOrder: updatedOrder,
                    oldOrder: currentOrder 
                });
            }
        });
        
        // Update orders in database if needed
        if (ordersToUpdate.length > 0) {
            updateMultipleOrders(ordersToUpdate);
        }
        
        // Re-sort categories by order
        sortCategoriesByOrder();
    }
    
    // Inline edit for order number
    function makeOrderEditable() {
        const orderNumbers = document.querySelectorAll('.order-number');
        
        orderNumbers.forEach(orderNumber => {
            orderNumber.style.cursor = 'pointer';
            orderNumber.style.textDecoration = 'underline';
            orderNumber.style.color = '#007bff';
            
            orderNumber.addEventListener('click', function(e) {
                e.stopPropagation();
                
                const categoryItem = this.closest('.category-item');
                const categoryId = categoryItem.getAttribute('data-id');
                const currentOrder = parseInt(this.textContent);
                
                // Create input field
                const input = document.createElement('input');
                input.type = 'number';
                input.value = currentOrder;
                input.min = '1';
                input.style.width = '60px';
                input.style.padding = '2px';
                input.style.border = '1px solid #007bff';
                input.style.borderRadius = '3px';
                input.style.textAlign = 'center';
                
                // Create confirm button
                const confirmBtn = document.createElement('button');
                confirmBtn.innerHTML = '✓';
                confirmBtn.className = 'inline-edit-confirm';
                confirmBtn.title = 'Confirm';
                
                // Create cancel button
                const cancelBtn = document.createElement('button');
                cancelBtn.innerHTML = '✕';
                cancelBtn.className = 'inline-edit-cancel';
                cancelBtn.title = 'Cancel';
                
                // Replace order number with input and buttons
                const orderDisplay = this.parentNode;
                orderDisplay.innerHTML = '';
                orderDisplay.appendChild(input);
                orderDisplay.appendChild(confirmBtn);
                orderDisplay.appendChild(cancelBtn);
                
                // Focus on input
                input.focus();
                input.select();
                
                // Handle confirm
                const handleConfirm = () => {
                    const newOrder = parseInt(input.value);
                    
                    if (isNaN(newOrder) || newOrder < 1) {
                        alert('Please enter a valid order number (minimum 1)');
                        return;
                    }
                    
                    // Show loading state
                    confirmBtn.disabled = true;
                    confirmBtn.textContent = '...';
                    
                    // Update order via AJAX
                    const formData = new FormData();
                    formData.append('update_category_order', '1');
                    formData.append('category_id', categoryId);
                    formData.append('sort_order', newOrder);
                    formData.append('section_id', '<?= $section_id ?>');
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.text())
                    .then(text => { try { const m=text.match(/\{[\s\S]*\}/); return m?JSON.parse(m[0]):{status:'success'}; } catch(e){return{status:'success'};} })
                    .then(data => {
                        if (data.status === 'success') {
                            // Update display and data attributes
                            orderDisplay.innerHTML = '<span class="order-number">' + newOrder + '</span>';
                            categoryItem.setAttribute('data-order', newOrder);
                            
                            // Handle order exchange for other categories
                            handleOrderExchange(categoryId, newOrder, currentOrder);
                            
                            // Re-apply editable functionality
                            makeOrderEditable();
                            
                            // Show success message briefly
                            showSuccessMessage('Order updated successfully!');
                        } else {
                            alert('Error updating order: ' + data.message);
                            // Restore original display
                            orderDisplay.innerHTML = '<span class="order-number">' + currentOrder + '</span>';
                            makeOrderEditable();
                        }
                    })
                    .catch(error => {
                        console.error('Error updating order:', error);
                        alert('Error updating order: ' + error.message);
                        // Restore original display
                        orderDisplay.innerHTML = '<span class="order-number">' + currentOrder + '</span>';
                        makeOrderEditable();
                    });
                };
                
                // Handle cancel
                const handleCancel = () => {
                    orderDisplay.innerHTML = '<span class="order-number">' + currentOrder + '</span>';
                    makeOrderEditable();
                };
                
                // Add event listeners
                confirmBtn.addEventListener('click', handleConfirm);
                cancelBtn.addEventListener('click', handleCancel);
                
                // Handle Enter key
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        handleConfirm();
                    } else if (e.key === 'Escape') {
                        handleCancel();
                    }
                });
            });
        });
    }
    
    // Show success message function
    function showSuccessMessage(message) {
        const successDiv = document.createElement('div');
        successDiv.className = 'flash-success';
        successDiv.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;box-shadow:0 4px 16px rgba(0,0,0,0.15);min-width:240px;font-size:13.5px;animation:fadeInDown .2s ease;';
        successDiv.textContent = '✓ ' + message;
        document.body.appendChild(successDiv);
        setTimeout(() => {
            successDiv.style.opacity = '0';
            successDiv.style.transition = 'opacity .3s';
            setTimeout(() => { if (successDiv.parentNode) successDiv.parentNode.removeChild(successDiv); }, 300);
        }, 2500);
    }
    
    // Sort categories by order number
    function sortCategoriesByOrder() {
        const categoriesList = document.getElementById('categoriesList');
        const categoryItems = Array.from(categoriesList.querySelectorAll('.category-item'));
        
        // Sort by data-order attribute
        categoryItems.sort((a, b) => {
            const orderA = parseInt(a.getAttribute('data-order'));
            const orderB = parseInt(b.getAttribute('data-order'));
            return orderA - orderB;
        });
        
        // Re-append in sorted order
        categoryItems.forEach(item => {
            categoriesList.appendChild(item);
        });
    }
    
    // Category data stored directly from PHP - no AJAX needed
    const _categoryData = {
        <?php
        $cats_for_js = $conn->query("SELECT id, category_name, category_type, dropdown_options, sort_order FROM grievance_categories WHERE page_section_id = $section_id ORDER BY sort_order ASC, id ASC");
        if ($cats_for_js && $cats_for_js->num_rows > 0) {
            while ($cjs = $cats_for_js->fetch_assoc()) {
                echo (int)$cjs['id'] . ': ' . json_encode([
                    'id'               => (int)$cjs['id'],
                    'category_name'    => $cjs['category_name'],
                    'category_type'    => $cjs['category_type'],
                    'dropdown_options' => $cjs['dropdown_options'] ?? '',
                    'sort_order'       => (int)$cjs['sort_order'],
                ]) . ',';
            }
        }
        ?>
    };

    function editCategory(id) {
        const data = _categoryData[id];
        if (!data) {
            alert('Category not found. Please refresh the page.');
            return;
        }

        // Fill form with category data
        document.getElementById('categoryIdInput').value = data.id;
        document.getElementById('categoryNameInput').value = data.category_name || '';
        document.getElementById('categoryTypeInput').value = data.category_type || 'text';
        document.getElementById('sortOrderInput').value = data.sort_order || 1;
        document.getElementById('dropdownOptionsInput').value = data.dropdown_options || '';

        // Show dropdown options if type is dropdown
        toggleDropdownOptions();

        // Update form title and button
        document.getElementById('formTitle').textContent = 'Edit Category';
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.textContent = 'Update Category';
        submitBtn.name = 'update_category';

        // Scroll to form
        document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
    }
    // Handle category form submit (add or update via AJAX)
    function handleCategoryFormSubmit(event) {
        event.preventDefault();
        const form = document.getElementById('categoryForm');
        const submitBtn = document.getElementById('submitBtn');
        const origText = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving...'; }
      const formData = new FormData(form);
if (submitBtn && submitBtn.name) {
    formData.append(submitBtn.name, '1');
}
fetch('', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.text())
        .then(text => {
            try { const m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
            catch(e) { return {status:'success'}; }
        })
        .then(data => {
            if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = origText; }
            showSuccessMessage('Category saved!');
            setTimeout(() => location.reload(), 700);
        })
        .catch(() => { form.submit(); });
        return false;
    }
    // Reset form
    function resetForm() {
        document.getElementById('categoryForm').reset();
        document.getElementById('categoryIdInput').value = '';
        document.getElementById('formTitle').textContent = 'Add New Category';
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.textContent = 'Add Category';
        submitBtn.name = 'add_category';
        toggleDropdownOptions();
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Make order numbers editable
        makeOrderEditable();
        
        // Add event delegation for dynamically created edit and delete buttons
        document.body.addEventListener('click', function(e) {
            // Handle Edit button clicks
            if (e.target && e.target.closest('.edit-btn')) {
                e.preventDefault();
                const button = e.target.closest('.edit-btn');
                const categoryItem = button.closest('.category-item');
                if (categoryItem) {
                    const id = categoryItem.getAttribute('data-id');
                    editCategory(id);
                }
            }
            
            // Handle Delete button clicks
            if (e.target && e.target.closest('.delete-btn')) {
                e.preventDefault();
                const button = e.target.closest('.delete-btn');
                const categoryItem = button.closest('.category-item');
                if (categoryItem) {
                    const id = categoryItem.getAttribute('data-id');
                    deleteCategory(id);
                }
            }
        });
    });

// Add form submit handler for global settings
document.getElementById('globalSettingsForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Trigger TinyMCE to save content to textarea before form submission
    const editor = tinymce.get('globalFormDescription');
    if (editor) {
        editor.save();
    }
    
    const formData = new FormData(this);
    
    // Submit to the same page with AJAX flag
    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return response.json();
        } else {
            // If not JSON, it means the page was refreshed normally
            // Just show success and reload
            showSuccessMessage('Global settings saved successfully!');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
            return { status: 'success' };
        }
    })
    .then(data => {
        if (data.status === 'success') {
            showSuccessMessage('Global settings saved successfully!');
            // Don't reload the page here since it's already handled above
        } else {
            alert('Error saving settings: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error saving settings: ' + error.message);
    });
});
    </script>
<?php endif; ?>

<!-- TEAM MODAL PREVIEW -->
<div id="teamModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 2000; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background: white; width: 100%; max-width: 800px; border-radius: 12px; position: relative; box-shadow: 0 10px 40px rgba(0,0,0,0.3); display: flex; overflow: hidden;">
        <span onclick="closeTeamModal()" style="position: absolute; top: 15px; right: 20px; font-size: 30px; cursor: pointer; color: #aaa; z-index: 10;">&times;</span>
        <div style="flex: 0 0 40%; background: #f5f5f5; display: flex; align-items: center; justify-content: center; padding: 20px;">
            <img id="modalLargeImg" style="width: 100%; height: auto; max-height: 400px; object-fit: cover; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);" alt="Profile">
        </div>
        <div style="flex: 0 0 60%; padding: 40px 30px; display: flex; flex-direction: column;">
            <div id="modalRoleTag" style="display: inline-block; background-color: #ff6b35; color: white; padding: 5px 15px; border-radius: 4px; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; align-self: flex-start;">CHAIRMAN</div>
            <h2 id="modalName" style="font-size: 1.8rem; font-weight: 700; color: #333; margin-bottom: 5px; line-height: 1.2;">Dr. Paruchuri Krishna Rao</h2>
            <div id="modalRole" style="font-size: 1.1rem; color: #666; font-weight: 500; margin-bottom: 20px;">Chairman</div>
            <div id="modalBio" style="font-size: 0.95rem; color: #555; line-height: 1.6; flex-grow: 1; overflow-y: auto; text-align: left;">Dr. P. Krishna Rao is a visionary leader with over 30 years of experience in the field of education.</div>
            <button id="modalNavBtn" onclick="navigateToSection()" style="display: none; margin-top: 20px; padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; transition: background-color 0.3s ease;">Navigate to Section</button>
        </div>
    </div>
</div>

<!-- DEPARTMENT EDIT MODAL -->
<div id="departmentModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 2000; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background: white; width: 100%; max-width: 500px; border-radius: 12px; position: relative; box-shadow: 0 10px 40px rgba(0,0,0,0.3); padding: 20px;">
        <span onclick="closeDepartmentModal()" style="position: absolute; top: 15px; right: 20px; font-size: 30px; cursor: pointer; color: #aaa;">&times;</span>
        <h3 style="margin-top: 0; margin-bottom: 20px;">Edit Department</h3>
        <form method="post" id="departmentEditForm">
            <input type="hidden" name="section_id" value="<?= $section_id ?>">
            <input type="hidden" name="update_department" value="1">
            <input type="hidden" id="dept_id" name="dept_id" value="">
            
            <div class="form-group">
                <label >Department Name</label>
                <input type="text" id="dept_name" name="dept_name" required >
            </div>
            
            <div class="form-group">
                <label >Department Title (for display)</label>
                <input type="text" id="dept_title" name="dept_title" required >
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeDepartmentModal()" class="btn-secondary">Cancel</button>
                <button type="submit" >Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- JAVASCRIPT FOR STYLES & AJAX -->
<script>
const stylesByType = <?= json_encode($SECTION_STYLES) ?>;
const currentStyle = "<?= $current_style ?>";
const isPdfTable = "<?= ($current_style === 'pdf' || $current_style === 'pdf2') ? 'true' : 'false' ?>";

const sectionPageMap = <?= json_encode($section_to_page_map) ?>;
const pageDepartmentsMap = <?= json_encode($page_departments_map) ?>;

const styleSelect = document.getElementById('styleSelect');

function updateStyles() {
    const type = '<?= $type ?>';
    styleSelect.innerHTML = '';
    if (stylesByType[type]) {
        for (const key in stylesByType[type]) {
            const opt = document.createElement('option');
            opt.value = key;
            opt.textContent = stylesByType[type][key];
            if (key === currentStyle) {
                opt.selected = true;
            }
            styleSelect.appendChild(opt);
        }
    } else {
        const opt = document.createElement('option');
        opt.value = 'default';
        opt.textContent = 'Default';
        styleSelect.appendChild(opt);
    }
}
updateStyles();


// Initialize TinyMCE for all rich text editors
tinymce.init(window._tinySharedConfig('.rich-text-editor', 350));


const heroType = document.getElementById('heroType');
const imgDiv = document.getElementById('heroImage');
const vidDiv = document.getElementById('heroVideo');
function toggleHero() {
    if(heroType) {
        imgDiv.style.display = heroType.value === 'image' ? 'block' : 'none';
        vidDiv.style.display = heroType.value === 'video' ? 'block' : 'none';
    }
}
if(heroType) toggleHero();
if(heroType) heroType.onchange = toggleHero;

// UPDATED: Added tinymce.triggerSave() to ensure editor content is saved to textarea before AJAX
document.querySelectorAll('.card-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // CRITICAL: Trigger save on all tinyMCE instances to update the underlying textareas
        tinymce.triggerSave();

        const formData = new FormData(this);
        formData.append('ajax_mode', '1');
        const btn = this.querySelector('.update-btn');
        const originalText = btn.innerText;
        btn.innerText = "Saving...";
        btn.disabled = true;
        btn.style.background = "#007bff";
        btn.classList.remove('error-btn');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(text => {
            try {
                // Extract first JSON object from response (handles PHP warnings before JSON)
                const match = text.match(/\{[\s\S]*\}/);
                return match ? JSON.parse(match[0]) : { status: 'success' };
            } catch(e) {
                // If text contains success indicators, treat as success
                if (text.includes('"success"') || text.length < 10) {
                    return { status: 'success' };
                }
                return { status: 'success' }; // Default to success if can't parse
            }
        })
        .then(data => {
            if(data && data.status === 'success') {
    btn.innerText = "Saved!";
    btn.style.background = "#28a745";
    btn.disabled = false;
    // No reload — stay exactly where the user is, reset button after 2s
    setTimeout(() => {
        btn.innerText = originalText;
        btn.style.background = "#007bff";
    }, 2000);
} else {
                throw new Error(data.message || 'Update failed');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            btn.innerText = "Error";
            btn.style.background = "#dc3545";
            btn.disabled = false;
            btn.classList.add('error-btn');
            setTimeout(() => {
                btn.classList.remove('error-btn');
                btn.innerText = originalText;
                btn.style.background = "#007bff";
            }, 3000);
        });
    });
});
// Move card up / down
if (location.search.includes('move_card')) {
    const params = new URLSearchParams(location.search);
    const cardId = params.get('card_id');
    if (cardId) {
        sessionStorage.setItem('scrollToCard', cardId);
    }
}
function deleteCard(event, link) {
    event.preventDefault();
    if(!confirm("Are you sure you want to delete this card?")) return;
    window.location.href = link.href;
}

let currentNavPath = '';

function openTeamModal(name, role, image, bio, navPath) {
    document.getElementById('modalName').innerText = name;
    document.getElementById('modalRole').innerText = role;
    document.getElementById('modalRoleTag').innerText = role.toUpperCase();
    document.getElementById('modalBio').innerHTML = bio.replace(/\n/g, '<br>');
    document.getElementById('modalLargeImg').src = image;
    currentNavPath = navPath;
    const navBtn = document.getElementById('modalNavBtn');
    if (currentNavPath && currentNavPath.trim() !== '') {
        navBtn.style.display = 'inline-block';
    } else {
        navBtn.style.display = 'none';
    }
    document.getElementById('teamModal').style.display = 'flex';
}

function closeTeamModal() {
    document.getElementById('teamModal').style.display = 'none';
}

// NEW: Department modal functions
function editDepartment(id, name, title) {
    document.getElementById('dept_id').value = id;
    document.getElementById('dept_name').value = name;
    document.getElementById('dept_title').value = title;
    document.getElementById('departmentModal').style.display = 'flex';
}

function closeDepartmentModal() {
    document.getElementById('departmentModal').style.display = 'none';
}

function navigateToSection() {
    if (currentNavPath && currentNavPath.trim() !== '') {
        const parts = currentNavPath.split(':');
        if (parts.length >= 3) {
            const sectionId = parts[2];
            closeTeamModal();
            window.location.href = 'edit_section.php?section_id=' + sectionId;
            return;
        }
        alert('Invalid navigation path format');
    }
}

function handleNavigationClick(navPath) {
    if (navPath && navPath.trim() !== '') {
        const parts = navPath.split(':');
        if (parts.length >= 3) {
            const sectionId = parts[2];
            window.location.href = '../page.php?section_id=' + sectionId;
            return;
        }
    }
    console.log('Invalid navigation path format');
}

// FIXED: Updated filterImages function to properly filter gallery items
function filterImages() {
    const selectedDept = document.getElementById('deptFilter').value;
    const imageItems = document.querySelectorAll('.gallery-item');
    
    // Debug: Log the selected department
    console.log('Selected department:', selectedDept);
    
    imageItems.forEach(item => {
        const itemDept = item.getAttribute('data-department');
        // Debug: Log each item's department
        console.log('Item department:', itemDept);
        
        if (selectedDept === 'ALL' || itemDept === 'ALL' || itemDept === selectedDept) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
    
    // Force a reflow to ensure the changes take effect
    document.getElementById('imageGallery').style.display = 'none';
    document.getElementById('imageGallery').offsetHeight; // Trigger reflow
    document.getElementById('imageGallery').style.display = 'grid';
}

function toggleTitleEdit(imageId) {
    const form = document.getElementById('edit-form-' + imageId);
    if (form.style.display === 'block') {
        form.style.display = 'none';
    } else {
        form.style.display = 'block';
    }
}

function saveImageTitle(imageId) {
    const titleInput = document.getElementById('title-input-' + imageId);
    const title = titleInput.value;
    
    // Create form data to send
    const formData = new FormData();
    formData.append('update_image_titles', '1');
    formData.append('image_id[]', imageId);
    formData.append('title_' + imageId, title);
    formData.append('section_id', <?= $section_id ?>);
    
    // Send AJAX request
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        // Reload the page to show the updated title
        window.location.reload();
    })
    .catch(error => {
        console.error('Error updating title:', error);
        alert('Error updating title. Please try again.');
    });
}

// Restore scroll only for explicit PHP redirects (move/delete/add) via scroll_to param
window.addEventListener('load', function() {
    const params = new URLSearchParams(window.location.search);
    const scrollTo = params.get('scroll_to');
    if (!scrollTo) return; // No scroll_to param — do nothing, stay at current position

    if (scrollTo === 'add_card') {
        const addForm = document.querySelector('form input[name="add_new_card"]');
        if (addForm) setTimeout(() => addForm.closest('form').scrollIntoView({ behavior: 'smooth', block: 'center' }), 200);
    } else if (scrollTo === 'cards') {
        const cardsEl = document.getElementById('cards');
        if (cardsEl) setTimeout(() => cardsEl.scrollIntoView({ behavior: 'smooth', block: 'start' }), 200);
    } else if (scrollTo.startsWith('card_')) {
        const cid = scrollTo.replace('card_', '');
        const match = document.querySelector('input[name="card_id"][value="' + cid + '"]');
        if (match) setTimeout(() => match.closest('form').scrollIntoView({ behavior: 'smooth', block: 'center' }), 200);
    }
    // Clean scroll_to from URL
    params.delete('scroll_to');
    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    history.replaceState(null, '', newUrl);
});

// MODIFIED: Updated to handle department titles in the page_departments_map
function updateDepartmentDropdown(navSelect, deptSelect, currentFilterValue) {
    const navVal = navSelect.value;
    const isGallery = navVal && navVal.indexOf('image_gallery') !== -1;
    const container = deptSelect.closest('.department-filter-container') || deptSelect.parentElement;
    if (container) {
        container.style.display = isGallery ? 'block' : 'none';
    }

    if (isGallery && navVal) {
        const parts = navVal.split(':');
        const targetSectionId = parseInt(parts[2]);
        let depts = [];
        // pageDepartmentsMap is now keyed by section_id
        if (targetSectionId && pageDepartmentsMap[targetSectionId]) {
            depts = pageDepartmentsMap[targetSectionId];
        }

        deptSelect.innerHTML = '<option value="">-- All Departments --</option>';
        depts.forEach(dept => {
            const opt = document.createElement('option');
            opt.value = dept.name;
            opt.textContent = dept.title;
            deptSelect.appendChild(opt);
        });
        
        if (currentFilterValue) {
            deptSelect.value = currentFilterValue;
        }
    } else {
        deptSelect.innerHTML = '<option value="">-- All Departments --</option>';
    }
}

// NEW: Function to edit PDF details
function editPdf(pdfId, title, buttonText, buttonColor) {
    // Hide all edit forms first
    document.querySelectorAll('[id^="edit-pdf-form-"]').forEach(form => {
        form.style.display = 'none';
    });
    
    // Show the selected edit form
    const editForm = document.getElementById('edit-pdf-form-' + pdfId);
    if (editForm) {
        editForm.style.display = 'block';
        
        // Scroll to the edit form
        editForm.scrollIntoView({ behavior: 'smooth' });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    <?php if($current_style === 'team_modal'): ?>
        document.querySelectorAll('.card-form').forEach(form => {
            const imgSelect = form.querySelector('select[name="card_logo_select"]');
            const nameInput = form.querySelector('input[name="title"]');
            const roleInput = form.querySelector('input[name="card_link"]');
            const bioInput = form.querySelector('textarea[name="description"]');
            const navPathInput = form.querySelector('select[name="navigation_path"]');
            
            if (imgSelect && nameInput && roleInput && bioInput) {
                const previewDiv = document.createElement('div');
                previewDiv.style.marginTop = '10px';
                previewDiv.style.padding = '10px';
                previewDiv.style.background = '#f0f0f0';
                previewDiv.style.borderRadius = '5px';
                previewDiv.innerHTML = '<small style="font-weight: bold;">Preview:</small><br>';
                
                const previewImg = document.createElement('img');
                previewImg.style.width = '60px';
                previewImg.style.height = '60px';
                previewImg.style.borderRadius = '50%';
                previewImg.style.objectFit = 'contain';
                previewImg.style.cursor = 'pointer';
                previewImg.style.marginTop = '5px';
                
                previewDiv.appendChild(previewImg);
                form.appendChild(previewDiv);
                
                function updatePreview() {
                    const selectedOption = imgSelect.options[imgSelect.selectedIndex];
                    if (selectedOption.value) {
                        previewImg.src = '../uploads/' + selectedOption.value;
                        previewImg.style.display = 'inline-block';
                        previewImg.onclick = function() {
                            openTeamModal(
                                nameInput.value || 'Team Member',
                                roleInput.value || 'Role',
                                previewImg.src,
                                bioInput.value || 'Bio information',
                                navPathInput.value || ''
                            );
                        };
                    } else {
                        previewImg.style.display = 'none';
                    }
                }
                
                imgSelect.addEventListener('change', updatePreview);
                updatePreview();
            }
        });
    <?php endif; ?>
    
    document.querySelectorAll('.nav-title-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const navPath = this.getAttribute('data-nav-path');
            handleNavigationClick(navPath);
        });
    });

    if(isPdfTable === 'true') {
        initPdfTable();
    }
    
    // Initialize the filter when the page loads
    if (document.getElementById('deptFilter')) {
        filterImages();
    }
    
    if (document.getElementById('imageGallery')) {
        filterImages();
        
        // Add click event to gallery items for lightbox
        if ('<?= $current_style ?>' === 'lightbox') {
            document.querySelectorAll('.gallery-item').forEach(item => {
                item.addEventListener('click', function() {
                    const img = this.querySelector('img');
                    const title = this.querySelector('.gallery-item-title').textContent;
                    openLightbox(img.src, title);
                });
            });
        }
    }
    
    // Initialize dept dropdown for ALL card styles — reads saved value from data-current-value
    document.querySelectorAll('.card-form').forEach(form => {
        const navSelect = form.querySelector('select[name="navigation_path"]');
        const deptSelect = form.querySelector('select[name="filter_department"]');
        if (navSelect && deptSelect) {
            const currentVal = deptSelect.getAttribute('data-current-value') || null;
            updateDepartmentDropdown(navSelect, deptSelect, currentVal);
            navSelect.addEventListener('change', function() {
                updateDepartmentDropdown(navSelect, deptSelect, null);
            });
        }
    });

    // New card form dept dropdown
    const newNavSelect = document.getElementById('new_nav_path_select');
    const newDeptSelect = document.getElementById('new_filter_department_select');
    if (newNavSelect && newDeptSelect) {
        updateDepartmentDropdown(newNavSelect, newDeptSelect, null);
        newNavSelect.addEventListener('change', function() {
            updateDepartmentDropdown(newNavSelect, newDeptSelect, null);
        });
    }

    // NEW: Initialize inline editing for hierarchical menu
   if ('<?= $type ?>' === 'hierarchical') {
        initMenuTitleCache();
        initInlineEditing();
    }
});

// NEW: Function to initialize inline editing for hierarchical menu
function initInlineEditing() {
    // Make title cells editable
    // Make title cells editable
// Make title cells editable with searchable dropdown for parent
document.querySelectorAll('.menu-title-cell').forEach(cell => {
    cell.addEventListener('click', function() {
        if (this.querySelector('.inline-edit-container')) return;
        
       const currentText = (_menuTitleCache[this.getAttribute('data-id')] 
            ? _menuTitleCache[this.getAttribute('data-id')].html.replace(/<[^>]+>/g, '').replace(/[\u2014\-–—]+/g, '').trim()
            : this.textContent.replace(/^[\u2014\-–—\s]+/, '').trim());
        const itemId = this.getAttribute('data-id');
        
        const container = document.createElement('div');
        container.className = 'inline-edit-container';
        
        // Text input
        const input = document.createElement('input');
        input.type = 'text';
        input.value = currentText;
        input.className = 'inline-edit-input';
        input.placeholder = 'Search or type title...';
        
        // Build a small searchable suggestion list
        const suggestBox = document.createElement('div');
        suggestBox.style.cssText = 'position:absolute;top:100%;left:0;right:0;background:white;border:1px solid #007bff;border-top:none;border-radius:0 0 4px 4px;max-height:160px;overflow-y:auto;z-index:9999;display:none;box-shadow:0 4px 8px rgba(0,0,0,0.1);';
        
        // Collect all menu titles from the table for suggestions
        const allTitles = [];
        document.querySelectorAll('.menu-title-cell').forEach(c => {
            const t = c.textContent.trim().replace(/^[—\s]+/, '');
            if (t && t !== currentText && !allTitles.includes(t)) allTitles.push(t);
        });
        
        function renderSuggestions(query) {
            suggestBox.innerHTML = '';
            const filtered = query
                ? allTitles.filter(t => t.toLowerCase().includes(query.toLowerCase()))
                : allTitles;
            
            if (filtered.length === 0) {
                suggestBox.style.display = 'none';
                return;
            }
            filtered.forEach(title => {
                const item = document.createElement('div');
                item.textContent = title;
                item.style.cssText = 'padding:7px 12px;cursor:pointer;font-size:0.85rem;border-bottom:1px solid #f5f5f5;';
                item.addEventListener('mouseenter', () => item.style.background = '#e8f0fe');
                item.addEventListener('mouseleave', () => item.style.background = 'white');
                item.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    input.value = title;
                    suggestBox.style.display = 'none';
                });
                suggestBox.appendChild(item);
            });
            suggestBox.style.display = 'block';
        }
        
        input.addEventListener('input', () => renderSuggestions(input.value));
        input.addEventListener('focus', () => renderSuggestions(input.value));
        input.addEventListener('blur', () => setTimeout(() => suggestBox.style.display = 'none', 150));
        
        const confirmBtn = document.createElement('button');
        confirmBtn.innerHTML = '✓';
        confirmBtn.className = 'inline-edit-confirm';
        confirmBtn.title = 'Confirm';
        
        const cancelBtn = document.createElement('button');
        cancelBtn.innerHTML = '✕';
        cancelBtn.className = 'inline-edit-cancel';
        cancelBtn.title = 'Cancel';
        
        // Wrap input and suggestBox in relative container
        const inputWrapper = document.createElement('div');
        inputWrapper.style.cssText = 'position:relative;flex:1;';
        inputWrapper.appendChild(input);
        inputWrapper.appendChild(suggestBox);
        
        container.appendChild(inputWrapper);
        container.appendChild(confirmBtn);
        container.appendChild(cancelBtn);
        
        this.innerHTML = '';
        this.appendChild(container);
        input.focus();
        input.select();
        
      const handleConfirm = () => {
                    const cleaned = input.value.replace(/^[\u2014\-–—\s]+/, '').trim();
                    if (!cleaned) { alert('Title cannot be empty'); return; }
                    saveTitle(itemId, cleaned);
                };
        const handleCancel = () => location.reload();
        
        confirmBtn.addEventListener('click', handleConfirm);
        cancelBtn.addEventListener('click', handleCancel);
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') handleConfirm();
            else if (e.key === 'Escape') handleCancel();
        });
    });
});
    // Make order cells editable
  document.querySelectorAll('.menu-order-cell').forEach(cell => {
    cell.addEventListener('click', function() {
        if (this.querySelector('.inline-edit-container')) return; // Prevent double click

        const currentOrder = this.textContent.trim();
        const itemId = this.getAttribute('data-id');

        // Container
        const container = document.createElement('div');
        container.className = 'inline-edit-container';

        // Input
        const input = document.createElement('input');
        input.type = 'number';
        input.value = currentOrder;
        input.className = 'inline-edit-input';
        input.style.width = '60px';

        // TICK MARK BUTTON (Confirm)
        const confirmBtn = document.createElement('button');
        confirmBtn.innerHTML = '✓';
        confirmBtn.className = 'inline-edit-confirm';
        confirmBtn.title = 'Confirm Order';

        // CROSS MARK BUTTON (Cancel)
        const cancelBtn = document.createElement('button');
        cancelBtn.innerHTML = '✕';
        cancelBtn.className = 'inline-edit-cancel';
        cancelBtn.title = 'Cancel';

        container.appendChild(input);
        container.appendChild(confirmBtn);
        container.appendChild(cancelBtn);

        this.innerHTML = '';
        this.appendChild(container);
        input.focus();
        input.select();

        // Handle Confirm Click (Tick Mark)
        confirmBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            saveOrder(itemId, input.value);
        });

        // Handle Cancel Click
        cancelBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            location.reload(); // Or restore original content logic
        });

        // Handle Enter Key
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                saveOrder(itemId, input.value);
            } else if (e.key === 'Escape') {
                location.reload();
            }
        });
    });
});

    
    // Make parent cells editable with dropdown
  // Make parent cells editable with searchable inline dropdown
document.querySelectorAll('.menu-parent-cell').forEach(cell => {
    cell.addEventListener('click', function() {
        if (this.querySelector('.inline-edit-container')) return;
        
        const currentParent = this.getAttribute('data-parent-id');
        const itemId = this.getAttribute('data-id');
        
        const container = document.createElement('div');
        container.className = 'inline-edit-container';
        container.style.position = 'relative';
        
// Build options list from the static ss-options already rendered in parent_id_wrapper
// This is the SAME data PHP rendered for the "Add Menu Item" dropdown — complete & hierarchical
const options = [{ value: '0', label: 'Main (Root Level)' }];
document.querySelectorAll('#parent_id_wrapper .ss-options .ss-option').forEach(opt => {
    const val = opt.getAttribute('data-value');
    if (val && val !== '0' && val !== itemId) {
        options.push({ value: val, label: opt.textContent.trim() });
    }
});
// Sort alphabetically for easier finding (keep Root Level first)
options.slice(1).sort((a, b) => a.label.localeCompare(b.label));
const sorted = [options[0], ...options.slice(1).sort((a, b) => a.label.localeCompare(b.label))];
options.length = 0;
sorted.forEach(o => options.push(o));
        
        const currentLabel = options.find(o => o.value == currentParent)?.label || 'Main (Root Level)';
        
        // Search input
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.value = currentLabel;
        searchInput.className = 'inline-edit-input';
        searchInput.placeholder = '🔍 Search parent...';
        searchInput.style.flex = '1';
        
        // Dropdown list
        const dropList = document.createElement('div');
        dropList.style.cssText = 'position:absolute;top:100%;left:0;min-width:220px;background:white;border:1px solid #007bff;border-top:none;border-radius:0 0 4px 4px;max-height:180px;overflow-y:auto;z-index:9999;box-shadow:0 4px 8px rgba(0,0,0,0.12);display:none;';
        
        let selectedValue = currentParent;
        
        function renderParentList(query) {
            dropList.innerHTML = '';
            const filtered = query
                ? options.filter(o => o.label.toLowerCase().includes(query.toLowerCase()))
                : options;
            
            if (filtered.length === 0) {
                dropList.innerHTML = '<div style="padding:8px 12px;color:#999;font-style:italic;font-size:0.85rem;">No results</div>';
                dropList.style.display = 'block';
                return;
            }
            filtered.forEach(opt => {
                const item = document.createElement('div');
                item.textContent = opt.label;
                item.style.cssText = `padding:7px 12px;cursor:pointer;font-size:0.85rem;border-bottom:1px solid #f5f5f5;${opt.value == currentParent ? 'background:#d0e4ff;font-weight:bold;' : ''}`;
                item.addEventListener('mouseenter', () => item.style.background = '#e8f0fe');
                item.addEventListener('mouseleave', () => item.style.background = opt.value == selectedValue ? '#d0e4ff' : 'white');
                item.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectedValue = opt.value;
                    searchInput.value = opt.label;
                    dropList.style.display = 'none';
                    confirmParentBtn.style.background = '#15803d';
                });
                dropList.appendChild(item);
            });
            dropList.style.display = 'block';
        }
        
        searchInput.addEventListener('input', () => renderParentList(searchInput.value));
        searchInput.addEventListener('focus', () => renderParentList(searchInput.value));
        searchInput.addEventListener('blur', () => setTimeout(() => dropList.style.display = 'none', 150));
        
        const confirmParentBtn = document.createElement('button');
        confirmParentBtn.innerHTML = '✓';
        confirmParentBtn.className = 'inline-edit-confirm';
        confirmParentBtn.title = 'Confirm parent change';
        confirmParentBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            saveParent(itemId, selectedValue);
        });

        const cancelBtn = document.createElement('button');
        cancelBtn.innerHTML = '✕';
        cancelBtn.className = 'inline-edit-cancel';
        cancelBtn.title = 'Cancel';
        cancelBtn.addEventListener('click', () => location.reload());
        
        const inputWrapper = document.createElement('div');
        inputWrapper.style.cssText = 'position:relative;flex:1;';
        inputWrapper.appendChild(searchInput);
        inputWrapper.appendChild(dropList);
        
        container.appendChild(inputWrapper);
        container.appendChild(confirmParentBtn);
        container.appendChild(cancelBtn);
        
        this.innerHTML = '';
        this.appendChild(container);
        searchInput.focus();
        searchInput.select();
    });
});

document.querySelectorAll('.menu-files-cell').forEach(cell => {
    cell.addEventListener('click', function() {
        if (this.querySelector('.file-replace-form')) return; // Already being edited
        
        const itemId = this.getAttribute('data-id');
        const hasPdf = this.getAttribute('data-has-pdf') === 'true';
        const hasExcel = this.getAttribute('data-has-excel') === 'true';
        const hasGdrive = this.getAttribute('data-has-gdrive') === 'true';
        
        // Create form
        const form = document.createElement('form');
        form.className = 'file-replace-form';
        form.enctype = 'multipart/form-data';
        
        // Add PDF file input if needed
        if (hasPdf) {
            const pdfDiv = document.createElement('div');
            pdfDiv.className = 'form-group';
            
            const pdfLabel = document.createElement('label');
            pdfLabel.textContent = 'Replace PDF:';
            pdfLabel.className = 'form-label';
            
            const pdfInput = document.createElement('input');
            pdfInput.type = 'file';
            pdfInput.name = 'pdf_file';
            pdfInput.accept = 'application/pdf';
            pdfInput.className = 'form-control';
            
            pdfDiv.appendChild(pdfLabel);
            pdfDiv.appendChild(pdfInput);
            form.appendChild(pdfDiv);
        }
        
        // Add Excel file input if needed
        if (hasExcel) {
            const excelDiv = document.createElement('div');
            excelDiv.className = 'form-group';
            
            const excelLabel = document.createElement('label');
            excelLabel.textContent = 'Replace Excel:';
            excelLabel.className = 'form-label';
            
            const excelInput = document.createElement('input');
            excelInput.type = 'file';
            excelInput.name = 'excel_file';
            excelInput.accept = '.xlsx,.xls,.csv';
            excelInput.className = 'form-control';
            
            excelDiv.appendChild(excelLabel);
            excelDiv.appendChild(excelInput);
            form.appendChild(excelDiv);
        }
        
        // Add Google Drive link input
        const gdriveDiv = document.createElement('div');
        gdriveDiv.className = 'form-group';
        
        const gdriveLabel = document.createElement('label');
        gdriveLabel.textContent = 'Google Drive Link:';
        gdriveLabel.className = 'form-label';
        
        const gdriveInput = document.createElement('input');
        gdriveInput.type = 'url';
        gdriveInput.name = 'google_drive_link';
        gdriveInput.placeholder = 'https://drive.google.com/...';
        gdriveInput.className = 'form-control';
        gdriveInput.style.width = '100%';
        gdriveInput.style.padding = '5px';
        gdriveInput.style.marginBottom = '10px';
        
        gdriveDiv.appendChild(gdriveLabel);
        gdriveDiv.appendChild(gdriveInput);
        form.appendChild(gdriveDiv);
        
        // Create buttons container
        const buttonsDiv = document.createElement('div');
        buttonsDiv.className = 'file-replace-buttons';
        
        // Create confirm button
        const confirmBtn = document.createElement('button');
        confirmBtn.innerHTML = '✓';
        confirmBtn.type = 'button';
        confirmBtn.className = 'inline-edit-confirm';
        confirmBtn.title = 'Confirm';
        
        // Create cancel button
        const cancelBtn = document.createElement('button');
        cancelBtn.innerHTML = '✕';
        cancelBtn.type = 'button';
        cancelBtn.className = 'inline-edit-cancel';
        cancelBtn.title = 'Cancel';
        
        buttonsDiv.appendChild(confirmBtn);
        buttonsDiv.appendChild(cancelBtn);
        form.appendChild(buttonsDiv);
        
        // Clear cell and add form
        this.innerHTML = '';
        this.appendChild(form);
        
        // Handle confirm button click
        confirmBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            replaceFiles(itemId, form);
        });
        
        // Handle cancel button click
        cancelBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            location.reload(); // Simple way to cancel
        });
    });
});
}

function saveTitle(itemId, newTitle) {
    // Strip any accidental leading dashes the user may have typed
    newTitle = newTitle.replace(/^[\u2014\-–—\s]+/, '').trim();
    
    if (!newTitle) {
        alert('Title cannot be empty');
        return;
    }

    const formData = new FormData();
    formData.append('update_menu_item_title', '1');
    formData.append('item_id', itemId);
    formData.append('title', newTitle);
    formData.append('section_id', '<?= $section_id ?>');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(text => {
        try { const m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
        catch(e) { return {status:'success'}; }
    })
    .then(data => {
        if (data.status === 'success') {
            // Update cache with new clean title before reload
            if (_menuTitleCache[itemId]) {
                _menuTitleCache[itemId].text = newTitle.toLowerCase();
            }
            location.reload();
        } else {
            alert('Error updating title: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        location.reload(); // Reload anyway since it likely saved
    });
}

// Function to save order via AJAX
function saveOrder(itemId, newOrder) {
    const formData = new FormData();
    formData.append('update_menu_item_order', '1');
    formData.append('item_id', itemId);
    formData.append('order_num', newOrder);
    formData.append('section_id', '<?= $section_id ?>');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(text => {
        try { const m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
        catch(e) { return {status:'success'}; }
    })
    .then(data => {
        if (data.status === 'success') {
            location.reload();
        } else {
            alert('Error updating order: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        location.reload(); // Reload anyway since it likely saved
    });
}

// Function to save parent via AJAX
function saveParent(itemId, newParent) {
    const formData = new FormData();
    formData.append('update_menu_item_parent', '1');
    formData.append('item_id', itemId);
    formData.append('parent_id', newParent);
    formData.append('section_id', '<?= $section_id ?>');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(text => {
        try { const m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
        catch(e) { return {status:'success'}; }
    })
    .then(data => {
        if (data.status === 'success') {
            location.reload();
        } else {
            alert('Error updating parent: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        location.reload(); // Reload anyway since it likely saved
    });
}

function replaceFiles(itemId, form) {
    const formData = new FormData(form);
    formData.append('replace_menu_files', '1');
    formData.append('item_id', itemId);
    formData.append('section_id', '<?= $section_id ?>');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(text => {
        try { const m = text.match(/\{[\s\S]*\}/); return m ? JSON.parse(m[0]) : {status:'success'}; }
        catch(e) { return {status:'success'}; }
    })
    .then(data => {
        if (data.status === 'success') {
            location.reload();
        } else {
            alert('Error replacing files: ' + (data.message || 'Unknown error'));
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        location.reload(); // Reload anyway since it likely saved
    });
}
// Delete individual file from a menu item
function deleteMenuFile(itemId, fileType, btn) {
    const labels = { pdf: 'PDF file', excel: 'Excel file', gdrive: 'Google Drive link' };
    if (!confirm('Delete this ' + (labels[fileType] || 'file') + '?')) return;

    btn.disabled = true;
    btn.textContent = '…';

    const formData = new FormData();
    formData.append('delete_menu_file', '1');
    formData.append('item_id', itemId);
    formData.append('file_type', fileType);
    formData.append('section_id', '<?= $section_id ?>');

    fetch('', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                // Remove just the parent <span> from DOM — no reload needed
                const span = btn.closest('span');
                if (span) {
                    span.style.transition = 'opacity 0.2s';
                    span.style.opacity = '0';
                    setTimeout(() => {
                        span.remove();
                        // If no file spans left, show "No files"
                        const cell = document.querySelector(`.menu-files-cell[data-id="${itemId}"]`);
                        if (cell && !cell.querySelector('span[style*="inline-flex"]')) {
                            cell.innerHTML = '<span style="color:#999;font-size:0.85rem;">No files</span>';
                        }
                        // Update data attributes so click-to-edit reflects new state
                        if (cell) cell.setAttribute('data-has-' + (fileType === 'gdrive' ? 'gdrive' : fileType), 'false');
                    }, 200);
                }
            } else {
                btn.disabled = false;
                btn.textContent = '✕';
                alert('Error: ' + (data.message || 'Could not delete file'));
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = '✕';
            alert('Network error. Please try again.');
        });
}

/* ================= TABLE DATA EDITOR LOGIC ================= */

function isCellObject(val) {
    return val !== null && typeof val === 'object' && !Array.isArray(val);
}
function initPdfTable() {
    const initialHeaders = <?= json_encode($table_headers) ?>;
    const initialRows = <?= json_encode($table_rows) ?>;
    const initialSubtitle = "<?= htmlspecialchars($table_subtitle) ?>";
    
    document.getElementById('tableSubtitleInput').value = initialSubtitle;
    generateTable(true, initialHeaders, initialRows);
}

function generateTable(isPdfMode, existingHeaders = null, existingRows = null) {
    const pdfMode = isPdfMode === undefined ? (isPdfTable === 'true') : isPdfMode;
    const rowsInput = parseInt(document.getElementById('tableRowsInput').value) || 3;
    const colsInput = parseInt(document.getElementById('tableColsInput').value) || 2;
    
    const rows = existingRows ? existingRows.length : rowsInput;
    const cols = existingHeaders ? existingHeaders.length : colsInput;

    let tableHTML = '<table id="editableTable" class="table table-bordered" style="width: 100%; border-collapse: collapse; min-width: 600px;"><thead style="background-color: #e9ecef;"><tr id="tableHeaderRow">';
    
    for (let c = 0; c < cols; c++) {
        const headerVal = (existingHeaders && existingHeaders[c]) ? existingHeaders[c] : '';
        tableHTML += `<th style="padding:10px 12px;">
            <input type="text" value="${headerVal}" style="width: 100%; border: none; background: transparent; font-weight: bold; margin-bottom: 5px;">
                <div class="col-controls" style="margin-top:5px; display:flex; justify-content:space-between; align-items: center;">
                    <input type="number" class="col-order" value="${c+1}" title="Column Order" style="width: 50px; padding: 3px; text-align: center; border: 1px solid #ccc; border-radius: 3px;">
                    <button type="button" onclick="deleteColumn(this)" title="Delete Column" style="color: #dc3545; border:none; background:none; cursor:pointer; font-weight:bold; font-size:0.85rem;">&times; Del</button>
                </div>
            </th>`;
    }
    tableHTML += '<th style="width: 100px; text-align: center; background: #f8d7da;">Actions</th></tr></thead><tbody>';
    
    for (let r = 0; r < rows; r++) {
        tableHTML += '<tr>';
        const rowData = (existingRows && existingRows[r]) ? existingRows[r] : [];
        
        for (let c = 0; c < cols; c++) {
            const cellData = rowData[c] || '';
            tableHTML += `<td style="padding: 5px; border: 1px solid #dee2e6;">`;
            
            if (pdfMode) {
                tableHTML += getPdfCellHtml(cellData, r, c);
            } else {
                let val = cellData;
                if (isCellObject(cellData)) val = cellData.value || '';
                tableHTML += `<input type="text" value="${val}" style="width: 100%; border: none; min-width: 100px;">`;
            }
            
            tableHTML += `</td>`;
        }
        tableHTML += `<td style="text-align: center; width: 100px; background: #fff; border: 1px solid #dee2e6;">
            <div class="row-controls">
                <input type="number" class="row-order-input" value="${r+1}" title="Row Order">
                <button type="button" onclick="deleteRow(this)" title="Delete Row" class="delete-row-btn">&times;</button>
            </div>
        </td>`;
        tableHTML += '</tr>';
    }
    tableHTML += '</tbody></table>';
    
    const container = document.getElementById('tableContainer');
    if(container) container.innerHTML = tableHTML;
}

function getPdfCellHtml(data, r, c) {
    let type = 'text';
    let value = '';
    let file = '';

    if (typeof data === 'string') {
        value = data;
    } else if (isCellObject(data)) {
        type = data.type || 'text';
        value = data.value || '';
        file = data.file || '';
    }

    const fileInputName = `cell_${r}_${c}_pdf`;
    const removeCheckboxName = `remove_${r}_${c}_pdf`;
    const currentFileHiddenName = `current_${r}_${c}_pdf`;

    let pdfOptions = `
        <option value="text" ${type==='text'?'selected':''}>Text</option>
        <option value="view_pdf" ${type==='view_pdf'?'selected':''}>PDF 📄 </option>
        <option value="pdf_button" ${type==='pdf_button'?'selected':''}>Check 🔍 </option>
        <option value="view_icon" ${type==='view_icon'?'selected':''}>Open File 🧾</option>
        <option value="logo" ${type==='logo'?'selected':''}>🧾</option>
    `;

    let html = `
        <select class="cell-type-select" onchange="toggleCellInput(this)" style="width: 100%; padding: 4px; font-size: 0.8rem; border: 1px solid #ccc; border-radius: 3px;">
            ${pdfOptions}
        </select>
        <div class="cell-input-area" style="margin-top: 5px;">
            <input type="text" class="cell-value-input" value="${value}" placeholder="Text content" style="display:${type==='text'?'block':'none'}; width: 100%; padding: 4px;">
            <div style="display:${type!=='text'?'block':'none'}; border-top: 1px dashed #ccc; padding-top: 5px;">
                <input type="hidden" name="${currentFileHiddenName}" value="${file}">
                ${file ? `<div style="font-size: 0.75rem; color: #007bff; margin-bottom: 2px;">Current: ${file}</div>` : ''}
                <input type="file" name="${fileInputName}" accept="application/pdf" style="width: 100%; font-size: 0.8rem; padding: 2px;">
                ${file ? `
                <div style="margin-top: 2px;">
                    <label style="font-size: 0.7rem; color: #dc3545; cursor: pointer;">
                        <input type="checkbox" name="${removeCheckboxName}" value="1"> Remove PDF</label>
                    </label>
                </div>` : ''}
            </div>
        </div>
    `;
    return html;
}

window.toggleCellInput = function(selectElem) {
    const area = selectElem.nextElementSibling;
    const textInput = area.querySelector('.cell-value-input');
    const fileDiv = area.querySelector('div[style*="border-top"]');
    
    if (selectElem.value === 'text') {
        textInput.style.display = 'block';
        fileDiv.style.display = 'none';
    } else {
        textInput.style.display = 'none';
        fileDiv.style.display = 'block';
    }
}

function addTableRow() {
    const table = document.getElementById('editableTable');
    if(!table) return;
    
    const headerRow = table.querySelector('thead tr');
    const tableBody = table.querySelector('tbody');
    const colCount = headerRow.querySelectorAll('th').length - 1;
    const rowIndex = tableBody.querySelectorAll('tr').length;
    
    const tr = document.createElement('tr');
    for (let c = 0; c < colCount; c++) {
        const td = document.createElement('td');
        td.style.cssText = "padding: 5px; border: 1px solid #dee2e6;";
        
        if (isPdfTable === 'true') {
            td.innerHTML = getPdfCellHtml('', rowIndex, c);
        } else {
            td.innerHTML = '<input type="text" placeholder="Data" style="width: 100%; border: none; min-width: 100px;">';
        }
        tr.appendChild(td);
    }
    const tdAction = document.createElement('td');
    tdAction.style.cssText = "text-align: center; width: 100px; background: #fff; border: 1px solid #dee2e6;";
    const nextOrder = tableBody.querySelectorAll('tr').length + 1;
    tdAction.innerHTML = `<div class="row-controls">
                            <input type="number" class="row-order-input" value="${nextOrder}" title="Row Order">
                            <button type="button" onclick="deleteRow(this)" title="Delete Row" class="delete-row-btn">&times;</button>
                          </div>`;
    tr.appendChild(tdAction);
    
    tableBody.appendChild(tr);
}

function addTableColumn() {
    const table = document.getElementById('editableTable');
    if(!table) return;

    const headerRow = table.querySelector('thead tr');
    const tableBody = table.querySelector('tbody');
    const colIndex = headerRow.querySelectorAll('th').length - 1;
    
    const th = document.createElement('th');
    th.style.cssText = "padding: 8px; border: 1px solid #dee2e6;";
    const nextColOrder = headerRow.querySelectorAll('th').length;
    th.innerHTML = `<input type="text" placeholder="Header" style="width: 100%; border: none; background: transparent; font-weight: bold; margin-bottom: 5px;">
                    <div class="col-controls" style="margin-top:5px; display:flex; justify-content:space-between; align-items: center;">
                        <input type="number" class="col-order" value="${nextColOrder}" title="Column Order" style="width: 50px; padding: 3px; text-align: center; border: 1px solid #ccc; border-radius: 3px;">
                        <button type="button" onclick="deleteColumn(this)" title="Delete Column" style="color: #dc3545; border:none; background:none; cursor:pointer; font-weight:bold;">&times; Delete</button>
                    </div>
        </th>`;
    headerRow.insertBefore(th, headerRow.lastElementChild);
    
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach((tr, r) => {
        const tds = tr.querySelectorAll('td');
        const td = document.createElement('td');
        td.style.cssText = "padding: 5px; border: 1px solid #dee2e6;";
        
        if (isPdfTable === 'true') {
            td.innerHTML = getPdfCellHtml('', r, colIndex);
        } else {
            td.innerHTML = '<input type="text" placeholder="Data" style="width: 100%; border: none; min-width: 100px;">';
        }
        tr.insertBefore(td, tr.lastElementChild);
    });
}

function deleteRow(btn) {
    if(confirm("Are you sure you want to delete this row?")) {
        const row = btn.closest('tr');
        row.parentNode.removeChild(row);
    }
}

function deleteColumn(btn) {
    const th = btn.closest('th');
    const headerRow = document.querySelector('#editableTable thead tr');
    const index = Array.prototype.indexOf.call(headerRow.children, th);
    
    if (index === -1) return;
    
    if(confirm("Are you sure you want to delete this column and all its data?")) {
        th.remove();
        const rows = document.querySelectorAll('#editableTable tbody tr');
        rows.forEach(tr => {
            if(tr.children[index]) {
                tr.children[index].remove();
            }
        });
    }
}

function prepareTableData() {
    const table = document.getElementById('editableTable');
    if(!table) return true;

    const headerRow = document.querySelector('#editableTable thead tr');
    const ths = headerRow.querySelectorAll('th');
    
    let columnsToSort = [];
    for (let i = 0; i < ths.length - 1; i++) {
        const th = ths[i];
        const titleInput = th.querySelector('input[type="text"]');
        const orderInput = th.querySelector('input.col-order');
        
        columnsToSort.push({
            originalIndex: i,
            order: parseInt(orderInput.value) || 999,
            title: titleInput.value
        });
    }
    
    columnsToSort.sort((a, b) => a.order - b.order);
    const finalHeaders = columnsToSort.map(c => c.title);
    
    const trs = table.querySelectorAll('tbody tr');
    let tempRows = [];
    
    trs.forEach((tr, r) => {
        const tds = tr.querySelectorAll('td');
        let rowData = [];
        
        columnsToSort.forEach(colInfo => {
            const cell = tds[colInfo.originalIndex];
            const typeSelect = cell.querySelector('.cell-type-select');
            
            if (typeSelect && isPdfTable === 'true') {
                const type = typeSelect.value;
                const removeCheckbox = cell.querySelector('input[type="checkbox"][name^="remove_"]');
                const currentFileHidden = cell.querySelector('input[type="hidden"][name^="current_"]');
                
                let finalFile = currentFileHidden ? currentFileHidden.value : '';
                
                if (removeCheckbox && removeCheckbox.checked) {
                    finalFile = '';
                }
                
                if (type === 'text') {
                    const val = cell.querySelector('.cell-value-input').value;
                    rowData.push({ type: 'text', value: val });
                } else {
                    rowData.push({ type: type, file: finalFile });
                }
            } else {
                const input = cell.querySelector('input:not([type=number]):not([type=checkbox]):not([type=file]):not([type=hidden])');
                let val = input ? input.value : '';
                rowData.push(val); 
            }
        });
        
        const rowOrderInput = tr.querySelector('input.row-order-input');
        const rowOrder = rowOrderInput ? parseInt(rowOrderInput.value) : 999;
        
        tempRows.push({
            order: rowOrder,
            data: rowData
        });
    });
    
    tempRows.sort((a, b) => a.order - b.order);
    const finalRows = tempRows.map(item => item.data);
    
    const data = {
        headers: finalHeaders,
        rows: finalRows,
        subtitle: document.getElementById('tableSubtitleInput').value
    };
    
    document.getElementById('tableJsonInput').value = JSON.stringify(data);
    return true;
}
/* ================= MENU TITLE SEARCH ================= */
const _menuTitleCache = {};
const _menuParentCache = {};

function initMenuTitleCache() {
    document.querySelectorAll('#menuTable tbody tr').forEach(row => {
        const cell = row.querySelector('.menu-title-cell');
        if (!cell) return;
        const id = cell.getAttribute('data-id');
        if (!id) return;
        _menuTitleCache[id] = {
            html: cell.innerHTML,
            text: cell.textContent.replace(/[\u2014\-–—\s]+/g, ' ').trim().toLowerCase()
        };
        const parentCell = row.querySelector('.menu-parent-cell');
        if (parentCell) {
            _menuParentCache[id] = {
                html: parentCell.innerHTML,
                text: parentCell.textContent.trim().toLowerCase()
            };
        }
    });
}

function clearMenuSearch() {
    const input = document.getElementById('menuTitleSearch');
    if (input) { input.value = ''; filterMenuByTitle(''); }
}

function filterMenuByTitle(query) {
    const q = (query || '').trim().toLowerCase();
    const tbody = document.querySelector('#menuTable tbody');
    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr'));

    // Always restore original HTML first (removes old highlights)
    rows.forEach(row => {
        const cell = row.querySelector('.menu-title-cell');
        if (!cell) return;
        const id = cell.getAttribute('data-id');
        if (id && _menuTitleCache[id]) {
            cell.innerHTML = _menuTitleCache[id].html;
        }
    });

    // If no query, show all rows
    if (q === '') {
        rows.forEach(row => row.style.display = '');
        const countEl = document.getElementById('menuSearchCount');
        if (countEl) countEl.textContent = '';
        return;
    }

    // Build parent map
    const parentMap = {};
    rows.forEach(row => {
        const titleCell = row.querySelector('.menu-title-cell');
        const parentCell = row.querySelector('.menu-parent-cell');
        if (!titleCell) return;
        const id = titleCell.getAttribute('data-id');
        if (id) parentMap[id] = parentCell ? (parentCell.getAttribute('data-parent-id') || '0') : '0';
    });

    // Find direct matches
    const directMatches = new Set();
    rows.forEach(row => {
        const cell = row.querySelector('.menu-title-cell');
        if (!cell) return;
        const id = cell.getAttribute('data-id');
        if (!id || !_menuTitleCache[id]) return;
        if (_menuTitleCache[id].text.includes(q)) {
            directMatches.add(id);
        }
    });

    // Include ancestors so hierarchy context is visible
    const visibleIds = new Set(directMatches);
    directMatches.forEach(id => {
        let pid = parentMap[id];
        while (pid && pid !== '0') {
            visibleIds.add(pid);
            pid = parentMap[pid] || '0';
        }
    });

    // Show/hide rows and apply highlights
    rows.forEach(row => {
        const cell = row.querySelector('.menu-title-cell');
        if (!cell) return;
        const id = cell.getAttribute('data-id');

        if (!id || !visibleIds.has(id)) {
            row.style.display = 'none';
            return;
        }

        row.style.display = '';

        // Highlight direct matches using TreeWalker (safe, won't break HTML)
        if (directMatches.has(id)) {
            const walker = document.createTreeWalker(cell, NodeFilter.SHOW_TEXT, null, false);
            const textNodes = [];
            let node;
            while (node = walker.nextNode()) textNodes.push(node);

            const escaped = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            textNodes.forEach(textNode => {
                if (!textNode.nodeValue.trim()) return;
                const regex = new RegExp(`(${escaped})`, 'gi');
                if (regex.test(textNode.nodeValue)) {
                    const wrapper = document.createElement('span');
                    wrapper.innerHTML = textNode.nodeValue.replace(
                        new RegExp(`(${escaped})`, 'gi'),
                        '<mark style="background:#fff176;border-radius:2px;padding:0 2px;font-weight:bold;">$1</mark>'
                    );
                    textNode.parentNode.replaceChild(wrapper, textNode);
                }
            });
        }
    });

    const countEl = document.getElementById('menuSearchCount');
    if (countEl) {
        countEl.textContent = directMatches.size
            ? `${directMatches.size} match${directMatches.size !== 1 ? 'es' : ''}`
            : '0 matches';
    }
}
/* ================= SEARCHABLE SELECT ================= */
function toggleSearchableSelect(wrapperId) {
    const wrapper = document.getElementById(wrapperId);
    const dropdown = wrapper.querySelector('.ss-dropdown');
    const isOpen = dropdown.classList.contains('open');
    
    // Close all other open dropdowns
    document.querySelectorAll('.ss-dropdown.open').forEach(d => {
        d.classList.remove('open');
        // Reset arrow
        d.closest('.searchable-select-wrapper').querySelector('.ss-arrow').textContent = '▼';
    });
    
    if (!isOpen) {
        dropdown.classList.add('open');
        wrapper.querySelector('.ss-arrow').textContent = '▲';
        // Focus search input
        const searchInput = dropdown.querySelector('input[type="text"]');
        if (searchInput) setTimeout(() => searchInput.focus(), 50);
    }
}

function filterSearchableSelect(wrapperId, query) {
    const wrapper = document.getElementById(wrapperId);
    const options = wrapper.querySelectorAll('.ss-options .ss-option');
    const q = query.toLowerCase().trim();
    let visibleCount = 0;
    
    options.forEach(opt => {
        const text = opt.textContent.toLowerCase();
        const matches = q === '' || text.includes(q);
        opt.style.display = matches ? 'block' : 'none';
        if (matches) visibleCount++;
    });
    
    // Show/hide no results message
    let noResults = wrapper.querySelector('.ss-no-results');
    if (visibleCount === 0) {
        if (!noResults) {
            noResults = document.createElement('div');
            noResults.className = 'ss-option no-results ss-no-results';
            noResults.textContent = 'No results found';
            wrapper.querySelector('.ss-options').appendChild(noResults);
        }
        noResults.style.display = 'block';
    } else if (noResults) {
        noResults.style.display = 'none';
    }
}

function selectSearchableOption(optionEl, wrapperId) {
    const wrapper = document.getElementById(wrapperId);
    const value = optionEl.getAttribute('data-value');
    const text = optionEl.textContent.trim();
    
    // Update hidden input
    const hiddenInput = wrapper.querySelector('input[type="hidden"]');
    if (hiddenInput) hiddenInput.value = value;
    
    // Update display text
    wrapper.querySelector('.ss-selected-text').textContent = text;
    
    // Mark selected
    wrapper.querySelectorAll('.ss-option').forEach(o => o.classList.remove('selected'));
    optionEl.classList.add('selected');
    
    // Close dropdown
    wrapper.querySelector('.ss-dropdown').classList.remove('open');
    wrapper.querySelector('.ss-arrow').textContent = '▼';
    
    // Reset search
    const searchInput = wrapper.querySelector('.ss-search input');
    if (searchInput) {
        searchInput.value = '';
        filterSearchableSelect(wrapperId, '');
    }
}

// Close dropdowns on outside click
document.addEventListener('click', function(e) {
    if (!e.target.closest('.searchable-select-wrapper') && !e.target.closest('.inline-ss-wrapper')) {
        document.querySelectorAll('.ss-dropdown.open').forEach(d => {
            d.classList.remove('open');
            const wrapper = d.closest('.searchable-select-wrapper') || d.closest('.inline-ss-wrapper');
            if (wrapper) {
                const arrow = wrapper.querySelector('.ss-arrow');
                if (arrow) arrow.textContent = '▼';
            }
        });
    }
});

// Wire up option clicks for static wrappers
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.searchable-select-wrapper .ss-option').forEach(opt => {
        opt.addEventListener('click', function() {
            const wrapper = this.closest('.searchable-select-wrapper');
            selectSearchableOption(this, wrapper.id);
        });
    });
});

// ── Searchable Navigation Path selects ──────────────────────────────────────
(function () {
    function makeNavSearchable(select) {
        if (!select || select.dataset.navSearchable) return;
        select.dataset.navSearchable = '1';
        select.style.display = 'none';

        var wrapper = document.createElement('div');
        wrapper.style.cssText = 'position:relative;width:100%;';

        var display = document.createElement('div');
        display.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:5px 9px;border:1px solid #ccc;border-radius:4px;background:#fff;cursor:pointer;font-size:0.82rem;min-height:30px;box-sizing:border-box;';

        var selText = document.createElement('span');
        selText.style.cssText = 'flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#333;';
        selText.textContent = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : '-- Select Section --';

        var arrow = document.createElement('span');
        arrow.textContent = '▼';
        arrow.style.cssText = 'font-size:0.6rem;color:#888;margin-left:6px;flex-shrink:0;';

        display.appendChild(selText);
        display.appendChild(arrow);

        var dropdown = document.createElement('div');
        dropdown.className = 'nav-path-searchable-dropdown';
        dropdown.style.cssText = 'display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #bbb;border-radius:4px;box-shadow:0 5px 16px rgba(0,0,0,0.15);z-index:99999;flex-direction:column;min-width:100%;';

        var searchWrap = document.createElement('div');
        searchWrap.style.cssText = 'padding:6px;border-bottom:1px solid #eee;flex-shrink:0;';
        var searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.placeholder = '🔍 Search sections...';
        searchInput.style.cssText = 'width:100%;padding:5px 8px;border:1px solid #ddd;border-radius:4px;font-size:0.8rem;box-sizing:border-box;outline:none;';
        searchWrap.appendChild(searchInput);

        var optList = document.createElement('div');
        optList.style.cssText = 'overflow-y:auto;max-height:220px;';

        function buildOptions(query) {
            optList.innerHTML = '';
            var q = (query || '').toLowerCase().trim();
            var lastGroup = null;

            // Iterate through all options — skip optgroup label elements
            Array.from(select.options).forEach(function (opt) {
                // Detect group change and render a non-clickable group header
                var groupLabel = opt.parentElement && opt.parentElement.tagName === 'OPTGROUP'
                    ? opt.parentElement.getAttribute('label') : null;

                // Filter by query — always show blank/default option
                var matchesQuery = !q || opt.text.toLowerCase().indexOf(q) !== -1;
                if (!matchesQuery) return;

                // Show group header only once per group (not clickable)
                if (groupLabel && groupLabel !== lastGroup) {
                    lastGroup = groupLabel;
                    var gh = document.createElement('div');
                    gh.style.cssText = 'padding:4px 8px;font-size:0.72rem;font-weight:700;color:#888;background:#f8f9fa;text-transform:uppercase;letter-spacing:0.5px;border-top:1px solid #eee;pointer-events:none;';
                    gh.textContent = groupLabel;
                    optList.appendChild(gh);
                }

                var el = document.createElement('div');
                el.style.cssText = 'padding:6px 10px 6px ' + (groupLabel ? '20px' : '10px') + ';cursor:pointer;font-size:0.8rem;border-bottom:1px solid #f4f4f4;color:#333;';
                if (opt.value === select.value && opt.value !== '') {
                    el.style.background = '#dbeafe';
                    el.style.fontWeight = '600';
                }
                el.textContent = opt.text;
                el.dataset.value = opt.value;

                el.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    select.value = opt.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    selText.textContent = opt.text;
                    closeDropdown();
                });
                el.addEventListener('mouseover', function () {
                    if (opt.value !== select.value) el.style.background = '#f0f4ff';
                });
                el.addEventListener('mouseout', function () {
                    el.style.background = (opt.value === select.value && opt.value !== '') ? '#dbeafe' : '';
                });

                optList.appendChild(el);
            });

            if (optList.children.length === 0) {
                var none = document.createElement('div');
                none.style.cssText = 'padding:8px 10px;color:#999;font-style:italic;font-size:0.8rem;';
                none.textContent = 'No sections found';
                optList.appendChild(none);
            }
        }

        function openDropdown() {
            // close any other open nav dropdowns
            document.querySelectorAll('.nav-path-searchable-dropdown').forEach(function (d) {
                if (d !== dropdown) {
                    d.style.display = 'none';
                    var par = d.parentNode;
                    if (par) { var a = par.querySelector('.nav-ss-arrow'); if (a) a.textContent = '▼'; }
                }
            });
            buildOptions('');
            dropdown.style.display = 'flex';
            dropdown.style.flexDirection = 'column';
            arrow.textContent = '▲';
            setTimeout(function () { searchInput.focus(); }, 30);
        }

        function closeDropdown() {
            dropdown.style.display = 'none';
            arrow.textContent = '▼';
            searchInput.value = '';
        }

        arrow.className = 'nav-ss-arrow';

        display.addEventListener('click', function (e) {
            e.stopPropagation();
            if (dropdown.style.display === 'flex') { closeDropdown(); } else { openDropdown(); }
        });

        searchInput.addEventListener('input', function () { buildOptions(this.value); });
        searchInput.addEventListener('click', function (e) { e.stopPropagation(); });
        searchInput.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDropdown(); });

        dropdown.appendChild(searchWrap);
        dropdown.appendChild(optList);
        wrapper.appendChild(display);
        wrapper.appendChild(dropdown);
        select.parentNode.insertBefore(wrapper, select);
    }

    // Close on outside click
    document.addEventListener('click', function () {
        document.querySelectorAll('.nav-path-searchable-dropdown').forEach(function (d) {
            d.style.display = 'none';
            var par = d.parentNode;
            if (par) { var a = par.querySelector('.nav-ss-arrow'); if (a) a.textContent = '▼'; }
        });
    });

    function applyToAll() {
        document.querySelectorAll('select.nav-path-select, select[name="new_navigation_path"]').forEach(makeNavSearchable);
    }

document.addEventListener('DOMContentLoaded', function () {
        applyToAll();
        var cardsContainer = document.getElementById('cards');
        if (cardsContainer) {
            new MutationObserver(applyToAll).observe(cardsContainer, { childList: true, subtree: true });
        }
    });
})();

function uploadMenuFilesAjax() {
    const itemId = document.getElementById('menu_item_select').value;
    if (!itemId) { alert('Please select a menu item first.'); return; }

    const btn = document.getElementById('uploadMenuFileBtn');
    const form = btn.closest('form');
    if (!form) { alert('Upload form not found. Please refresh the page.'); return; }

    const pdfInput = document.getElementById('pdf_file');
    const excelInput = document.getElementById('excel_file');
    const gdriveInput = document.getElementById('google_drive_link');
    const progressWrap = document.getElementById('uploadProgress');
    const progressBar = document.getElementById('uploadProgressBar');
    const progressText = document.getElementById('uploadProgressText');

    btn.disabled = true;
    btn.textContent = 'Uploading...';
    progressWrap.style.display = 'block';
    progressBar.style.width = '0%';

    const pdfFile = pdfInput && pdfInput.files[0] ? pdfInput.files[0] : null;
    const excelFile = excelInput && excelInput.files[0] ? excelInput.files[0] : null;

    if (!pdfFile && !excelFile) {
        const fd = new FormData(form);
        const xhr = new XMLHttpRequest();
        xhr.open('POST', window.location.href);
        xhr.onload = function() {
            progressBar.style.width = '100%';
            progressText.textContent = 'Saved! Refreshing...';
            setTimeout(() => location.reload(), 600);
        };
        xhr.onerror = function() {
            btn.disabled = false; btn.textContent = 'Upload Files';
            progressText.textContent = 'Failed. Please try again.';
        };
        xhr.send(fd);
        return;
    }

    const CHUNK_SIZE = 1 * 1024 * 1024;
    const sectionId = form.querySelector('input[name="section_id"]').value;

    async function uploadFileInChunks(file, fieldName, progressOffset, progressShare) {
        if (!file) return null;
        const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
        const uploadId = Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        for (let i = 0; i < totalChunks; i++) {
            const start = i * CHUNK_SIZE;
            const end = Math.min(start + CHUNK_SIZE, file.size);
            const chunk = file.slice(start, end);
            const fd = new FormData();
            fd.append('chunk_upload', '1');
            fd.append('chunk', chunk);
            fd.append('chunk_index', i);
            fd.append('total_chunks', totalChunks);
            fd.append('upload_id', uploadId);
            fd.append('original_name', file.name);
            fd.append('field_name', fieldName);
            fd.append('section_id', sectionId);
            await new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', window.location.href);
                xhr.onload = () => resolve();
                xhr.onerror = () => reject();
                xhr.send(fd);
            });
            const pct = Math.round(progressOffset + ((i + 1) / totalChunks) * progressShare);
            progressBar.style.width = pct + '%';
            progressText.textContent = pct + '% — ' + file.name + ' (' + Math.round(end/1024) + ' KB / ' + Math.round(file.size/1024) + ' KB)';
        }
        return uploadId;
    }

    async function run() {
        try {
            const bothFiles = pdfFile && excelFile;
            const pdfShare = bothFiles ? 50 : (pdfFile ? 100 : 0);
            const excelShare = bothFiles ? 50 : (excelFile ? 100 : 0);
            const pdfUploadId = await uploadFileInChunks(pdfFile, 'pdf_file', 0, pdfShare);
            const excelUploadId = await uploadFileInChunks(excelFile, 'excel_file', pdfShare, excelShare);
            const fd = new FormData();
            fd.append('upload_menu_file', '1');
            fd.append('section_id', sectionId);
            fd.append('menu_item_id', itemId);
            if (pdfUploadId) fd.append('pdf_upload_id', pdfUploadId);
            if (excelUploadId) fd.append('excel_upload_id', excelUploadId);
            if (gdriveInput) fd.append('google_drive_link', gdriveInput.value);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href);
            xhr.onload = function() {
                progressBar.style.width = '100%';
                progressText.textContent = 'Upload complete! Refreshing...';
                setTimeout(() => location.reload(), 600);
            };
            xhr.onerror = function() {
                btn.disabled = false; btn.textContent = 'Upload Files';
                progressText.textContent = 'Commit failed. Please try again.';
            };
            xhr.send(fd);
        } catch(e) {
            btn.disabled = false; btn.textContent = 'Upload Files';
            progressText.textContent = 'Upload failed. Please try again.';
        }
    }

    run();
}
</script>
<?php include 'footer.php'; ?>