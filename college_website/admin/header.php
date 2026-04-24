<?php
// admin/header.php
// ── Auth check ────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// ── DB connection ─────────────────────────────────────────────
include_once __DIR__ . "/../includes/db.php";

// ── Logo from site_settings ───────────────────────────────────
$settings = $conn->query("SELECT site_logo FROM site_settings LIMIT 1");
$logo     = $settings ? $settings->fetch_assoc()['site_logo'] ?? '' : '';

// ── Highlight active link ─────────────────────────────────────
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; margin: 0; }

        /* ── Sidebar ───────────────────────────────────────── */
        .sidebar {
            width: 220px;
            min-height: 100vh;
            background: #f4f4f4;
            position: fixed;
            top: 0; left: 0;
            padding: 15px;
            border-right: 1px solid #ddd;
        }
        .sidebar img {
            max-width: 100%;
            height: auto;
            margin-bottom: 12px;
            display: block;
        }
        .sidebar h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 12px 0;
            color: #111;
        }
        .sidebar a {
            display: block;
            padding: 8px 10px;
            text-decoration: none;
            color: #333;
            border-radius: 4px;
            font-size: 14px;
            margin-bottom: 2px;
        }
        .sidebar a:hover { background: #ddd; }
        .sidebar a.active {
            background: #023059;
            color: #fff;
            font-weight: 600;
        }
        .sidebar .logout-link { color: #c0392b; margin-top: 8px; }
        .sidebar .logout-link:hover { background: #fdecea; }

        /* ── Main content area ─────────────────────────────── */
        .content {
            margin-left: 220px;
            padding: 20px;
        }
    </style>
</head>
<body>

<div class="sidebar">

    <?php if (!empty($logo)): ?>
        <img src="../uploads/<?= htmlspecialchars($logo) ?>" alt="Logo">
    <?php endif; ?>

    <h3>Admin Panel</h3>

    <a href="dashboard.php"     <?= $current === 'dashboard.php'     ? 'class="active"' : '' ?>>Dashboard</a>
    <a href="menu.php"          <?= $current === 'menu.php'          ? 'class="active"' : '' ?>>Menu Manager</a>
    <a href="page_builder.php"  <?= $current === 'page_builder.php'  ? 'class="active"' : '' ?>>Page Builder</a>
    <a href="index.php"         <?= $current === 'index.php'         ? 'class="active"' : '' ?>>Home</a>
    <a href="site_settings.php" <?= $current === 'site_settings.php' ? 'class="active"' : '' ?>>Site Settings</a>
    <a href="trash.php"         <?= $current === 'trash.php'         ? 'class="active"' : '' ?>>Recycle Bin</a>
    <a href="logout.php" class="logout-link">Logout</a>

</div>

<div class="content">
<!-- page content starts here -->