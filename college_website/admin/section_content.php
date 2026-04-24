<?php
include 'header.php';
include '../includes/db.php';

$section_id = (int)($_GET['section_id'] ?? 0);
$type       = (int)($_GET['type'] ?? 0);

if (!$section_id || !$type) {
    echo "Invalid section!";
    include 'footer.php';
    exit;
}

/* ================= SAVE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* TEXT */
    if ($type === 1) {
        $heading = $_POST['heading'] ?? '';
        $content = $_POST['content'] ?? '';

        $conn->query("DELETE FROM section_text WHERE page_section_id=$section_id");

        $stmt = $conn->prepare("
            INSERT INTO section_text (page_section_id, heading, content)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $section_id, $heading, $content);
        $stmt->execute();
        echo "<p style='color:green'>Text saved</p>";
    }

    /* IMAGE */
    if ($type === 2 && !empty($_FILES['image']['name'])) {
        $filename = time() . '_' . $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/$filename");

        $caption = $_POST['caption'] ?? '';
        $stmt = $conn->prepare("
            INSERT INTO section_images (page_section_id, image, caption)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $section_id, $filename, $caption);
        $stmt->execute();
        echo "<p style='color:green'>Image uploaded</p>";
    }

    /* TABLE */
    if ($type === 3 && isset($_POST['rows'])) {
        $table_data = json_encode($_POST['rows']);

        $conn->query("DELETE FROM section_tables WHERE page_section_id=$section_id");

        $stmt = $conn->prepare("
            INSERT INTO section_tables (page_section_id, table_data)
            VALUES (?, ?)
        ");
        $stmt->bind_param("is", $section_id, $table_data);
        $stmt->execute();
        echo "<p style='color:green'>Table saved</p>";
    }

    /* PDF */
    if ($type === 4 && !empty($_FILES['pdf']['name'])) {
        $filename = time() . '_' . $_FILES['pdf']['name'];
        move_uploaded_file($_FILES['pdf']['tmp_name'], "../uploads/$filename");

        $title = $_POST['title'] ?? 'Download PDF';

        $stmt = $conn->prepare("
            INSERT INTO section_pdfs (page_section_id, file, title)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $section_id, $filename, $title);
        $stmt->execute();
        echo "<p style='color:green'>PDF uploaded</p>";
    }
}
?>

<h2>Edit Section</h2>

<form method="post" enctype="multipart/form-data">

<?php if ($type === 1): ?>
    <input type="text" name="heading" placeholder="Heading" style="width:100%"><br><br>
    <textarea name="content" rows="6" style="width:100%"></textarea>

<?php elseif ($type === 2): ?>
    <input type="file" name="image" required><br><br>
    <input type="text" name="caption" placeholder="Caption">

<?php elseif ($type === 3): ?>
    Rows: <input type="number" name="r" min="1" max="20">
    Columns: <input type="number" name="c" min="1" max="10">
    <button type="submit" name="gen">Generate</button><br><br>

<?php if (isset($_POST['gen'])):
    for ($i=0;$i<$_POST['r'];$i++): ?>
        <tr>
        <?php for ($j=0;$j<$_POST['c'];$j++): ?>
            <input type="text" name="rows[<?= $i ?>][<?= $j ?>]" style="width:100px">
        <?php endfor; ?>
        </tr><br>
<?php endfor; endif; ?>

<?php elseif ($type === 4): ?>
    <input type="text" name="title" placeholder="PDF title"><br><br>
    <input type="file" name="pdf" required>

<?php endif; ?>

<br><br>
<button type="submit">Save</button>
</form>

<?php include 'footer.php'; ?>
