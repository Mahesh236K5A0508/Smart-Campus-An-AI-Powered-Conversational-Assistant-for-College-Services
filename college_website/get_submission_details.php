<?php
include 'includes/db.php';

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("
        SELECT fs.*, ps.title as section_title, st.type_key as section_type 
        FROM feedback_submissions fs
        JOIN page_sections ps ON fs.section_id = ps.id
        JOIN section_types st ON ps.section_type_id = st.id
        WHERE fs.id = ?
    ");
    
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $submission = $result->fetch_assoc();
        $submission['submission_data'] = json_decode($submission['submission_data'], true);
        
        echo json_encode(['success' => true, 'submission' => $submission]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Submission not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>