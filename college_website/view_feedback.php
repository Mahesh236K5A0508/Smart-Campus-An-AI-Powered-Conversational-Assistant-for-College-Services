<?php
include 'includes/db.php';
include 'includes/header.php';

// Get all feedback submissions with section information
 $stmt = $conn->query("
    SELECT fs.*, ps.title as section_title, st.type_key as section_type 
    FROM feedback_submissions fs
    JOIN page_sections ps ON fs.section_id = ps.id
    JOIN section_types st ON ps.section_type_id = st.id
    ORDER BY fs.submission_date DESC
");

 $submissions = [];
while ($row = $stmt->fetch_assoc()) {
    $submissions[] = $row;
}
?>

<div class="container mt-4">
    <h2>Feedback Submissions</h2>
    
    <?php if (count($submissions) > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Section</th>
                        <th>Type</th>
                        <th>Submission Date</th>
                        <th>IP Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $submission): ?>
                        <tr>
                            <td><?= $submission['id'] ?></td>
                            <td><?= htmlspecialchars($submission['section_title']) ?></td>
                            <td><?= htmlspecialchars($submission['section_type']) ?></td>
                            <td><?= $submission['submission_date'] ?></td>
                            <td><?= htmlspecialchars($submission['ip_address']) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary" 
                                        onclick="viewSubmissionDetails(<?= $submission['id'] ?>)">
                                    View Details
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <h4>No feedback submissions yet</h4>
            <p>When users submit feedback through the feedback form, their submissions will appear here.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal for viewing submission details -->
<div class="modal fade" id="submissionDetailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Feedback Submission Details</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="submissionDetailsContent">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function viewSubmissionDetails(submissionId) {
    fetch(`get_submission_details.php?id=${submissionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let content = '<div class="row">';
                content += '<div class="col-md-6"><strong>Submission ID:</strong> ' + data.submission.id + '</div>';
                content += '<div class="col-md-6"><strong>Section:</strong> ' + data.submission.section_title + '</div>';
                content += '<div class="col-md-6"><strong>Date:</strong> ' + data.submission.submission_date + '</div>';
                content += '<div class="col-md-6"><strong>IP Address:</strong> ' + data.submission.ip_address + '</div>';
                content += '</div><hr><h5>Submitted Information:</h5>';
                
                data.submission_data.forEach(field => {
                    content += '<p><strong>' + field.field_name + ':</strong> ' + field.field_value + '</p>';
                });
                
                content += '</div>';
                document.getElementById('submissionDetailsContent').innerHTML = content;
                $('#submissionDetailsModal').modal('show');
            } else {
                alert('Error loading submission details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading submission details');
        });
}
</script>

<?php include 'includes/footer.php'; ?>