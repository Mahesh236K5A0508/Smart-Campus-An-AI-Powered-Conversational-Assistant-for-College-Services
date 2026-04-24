<?php
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);

    if ($id > 0 && !empty($name)) {
        // Update the name in the database
        $stmt = $conn->prepare("UPDATE page_sections SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $id);
        
        if ($stmt->execute()) {
            echo "Name updated successfully!";
        } else {
            echo "Error updating database.";
        }
    } else {
        echo "Invalid data.";
    }
} else {
    echo "Invalid request.";
}
?>