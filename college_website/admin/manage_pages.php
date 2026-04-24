<?php
include 'header.php';
include '../includes/db.php';

/* SAVE PAGE */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)$_POST['id'];
    $title   = $_POST['title'];
    $content = $_POST['content'];
    $slug    = $_POST['slug'];

    $stmt = $conn->prepare("
        UPDATE pages 
        SET title=?, content=?, slug=? 
        WHERE id=?
    ");
    $stmt->bind_param("sssi", $title, $content, $slug, $id);
    $stmt->execute();

    echo "<p style='color:green'>Page updated</p>";
}

/* FETCH PAGES */
$pages = $conn->query("SELECT * FROM pages");
?>

<h2>Manage Pages</h2>

<table border="1" cellpadding="8" width="100%">
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Slug</th>
    <th>Action</th>
</tr>

<?php while ($p = $pages->fetch_assoc()): ?>
<tr>
    <td><?= $p['id'] ?></td>
    <td><?= htmlspecialchars($p['title']) ?></td>
    <td><?= htmlspecialchars($p['slug']) ?></td>
    <td>
        <a href="?edit=<?= $p['id'] ?>">✏ Edit</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

<?php
/* EDIT FORM */
if (isset($_GET['edit'])):
$id = (int)$_GET['edit'];
$page = $conn->query("SELECT * FROM pages WHERE id=$id")->fetch_assoc();
?>

<hr>
<h3>Edit Page</h3>

<form method="post">
    <input type="hidden" name="id" value="<?= $page['id'] ?>">

    <label>Title</label><br>
    <input name="title" value="<?= htmlspecialchars($page['title']) ?>" style="width:100%"><br><br>

    <label>Slug</label><br>
    <input name="slug" value="<?= htmlspecialchars($page['slug']) ?>"><br><br>

    <label>Hero / Page Content</label><br>
    <textarea name="content" rows="5" style="width:100%"><?= htmlspecialchars($page['content']) ?></textarea><br><br>

    <button>Save</button>
</form>

<?php endif; ?>

<?php include 'footer.php'; ?>