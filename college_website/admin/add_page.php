<!-- add_page.php -->
<?php
include 'header.php';
include '../includes/db.php';
include 'slug.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $menu_id = (int)$_POST['menu_id'];
    $title   = trim($_POST['title']);
    $slug    = makeSlug($title);
    $status  = 1;

    // Page logo upload
    $page_logo = null;
    if (!empty($_FILES['page_logo']['name'])) {
        $ext = pathinfo($_FILES['page_logo']['name'], PATHINFO_EXTENSION);
        $page_logo = 'page_logo_' . time() . '.' . $ext;

        move_uploaded_file(
            $_FILES['page_logo']['tmp_name'],
            "../uploads/$page_logo"
        );
    }

    $stmt = $conn->prepare("
        INSERT INTO pages (menu_id, title, slug, status, page_logo)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issis", $menu_id, $title, $slug, $status, $page_logo);
    $stmt->execute();

    echo "<p style='color:green'>✅ Page created successfully</p>";
}
?>

<h2>Add Page</h2>

<form method="post" enctype="multipart/form-data">

    <label>Page Title</label><br>
    <input type="text" name="title" required style="width:100%"><br><br>

    <label>Select Menu</label><br>
    <select name="menu_id" required>
        <option value="">-- Select Menu --</option>
        <?php
        $menus = $conn->query("SELECT id, title FROM menus ORDER BY title");
        while ($m = $menus->fetch_assoc()) {
            echo "<option value='{$m['id']}'>" . htmlspecialchars($m['title']) . "</option>";
        }
        ?>
    </select><br><br>

    <label>Page Logo (optional)</label><br>
    <input type="file" name="page_logo"><br><br>

    <button type="submit">Save Page</button>

</form>

<?php include 'footer.php'; ?>
