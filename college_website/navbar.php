<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "college_website");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Fetch all menus ordered
$sql = "SELECT * FROM menus ORDER BY parent_id IS NOT NULL, parent_id, menu_order, id";
$result = $conn->query($sql);

// Build multi-dimensional array
$menuItems = [];
while ($row = $result->fetch_assoc()) {
    $menuItems[$row['parent_id']][] = $row;
}

// Recursive function to render menus
function renderMenu($parent_id, $menuItems) {
    if (isset($menuItems[$parent_id])) {
        echo "<ul>";
        foreach ($menuItems[$parent_id] as $menu) {

            // Check if menu has children
            $hasChildren = isset($menuItems[$menu['id']]);

            if ($hasChildren) {
                // Parent menu → dropdown only
                echo "<li>";
                echo "<a href='#' onclick='toggleSubMenu(event, this)'>
                        {$menu['title']} <span class='arrow'>▾</span>
                      </a>";
                renderMenu($menu['id'], $menuItems);
                echo "</li>";
            } else {
                // Normal menu → opens page
                echo '<li>';
                echo '<a href="page.php?slug=' . $menu['link'] . '">' . $menu['title'] . '</a>';
                echo '</li>';
            }

        }
        echo "</ul>";
    }
}
?>

<!-- Navbar container -->
<nav class="navbar">
    <?php renderMenu(NULL, $menuItems); ?>
</nav>
