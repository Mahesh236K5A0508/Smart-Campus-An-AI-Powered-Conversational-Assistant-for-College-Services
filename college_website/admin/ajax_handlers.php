<?php
// ajax_handlers.php - Separate file for AJAX requests
include '../includes/db.php';

// Handle AJAX request to get category data
if (isset($_GET['get_category'])) {
    // Clean any previous output
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $category_id = (int)$_GET['get_category'];
    
    // Prepare and execute the query
    $stmt = $conn->prepare("SELECT * FROM grievance_categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    if ($result->num_rows > 0) {
        $category = $result->fetch_assoc();
        // Ensure all fields are properly set
        $category['dropdown_options'] = $category['dropdown_options'] ?? '';
        $category['principal_email'] = $category['principal_email'] ?? '';
        $category['description'] = $category['description'] ?? '';
        
        echo json_encode($category);
    } else {
        echo json_encode(['error' => 'Category not found']);
    }
    exit;
}

// Handle deleting grievance category
if (isset($_GET['delete_category'])) {
    // Clean any previous output
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Log the request
    error_log("Delete category request received");
    
    $category_id = (int)$_GET['delete_category'];
    error_log("Category ID: " . $category_id);
    
    // First check if the category exists
    $check = $conn->prepare("SELECT id FROM grievance_categories WHERE id = ?");
    $check->bind_param("i", $category_id);
    $check->execute();
    $result = $check->get_result();
    
    error_log("Category exists: " . ($result->num_rows > 0 ? 'yes' : 'no'));
    
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    if ($result->num_rows > 0) {
        // Delete the category
        $stmt = $conn->prepare("DELETE FROM grievance_categories WHERE id = ?");
        $stmt->bind_param("i", $category_id);
        $result = $stmt->execute();
        
        error_log("Delete executed: " . ($result ? 'success' : 'failed'));
        
        if ($result) {
            echo json_encode(['status' => 'success', 'message' => 'Category deleted successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Delete failed']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Category not found!']);
    }
    exit;
}


// Handle updating category order via AJAX
if (isset($_POST['update_category_order'])) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $category_id = (int)$_POST['category_id'];
    $sort_order = (int)$_POST['sort_order'];
    
    $stmt = $conn->prepare("UPDATE grievance_categories SET sort_order = ? WHERE id = ?");
    $stmt->bind_param("ii", $sort_order, $category_id);
    $stmt->execute();
    
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    echo json_encode(['status' => 'success']);
    exit;
}
?>