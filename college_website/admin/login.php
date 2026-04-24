<?php
// admin/login.php
// Uses bind_result() instead of get_result() — works WITHOUT mysqlnd driver

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Already logged in → go to dashboard
if (!empty($_SESSION['admin'])) {
    header("Location: dashboard.php");
    exit;
}

// Use the correct DB connection (cPanel credentials)
include_once __DIR__ . "/../includes/db.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {

        // ── Use bind_result() — works without mysqlnd ──────────
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($db_id, $db_username, $db_password);
        $found = $stmt->fetch();
        $stmt->close();

        if ($found && password_verify($password, $db_password)) {
            session_regenerate_id(true);
            $_SESSION['admin']    = $db_username;
            $_SESSION['admin_id'] = $db_id;
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: #fff;
            width: 360px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.10);
            overflow: hidden;
        }
        .card-header {
            background: #023059;
            padding: 24px;
            text-align: center;
            color: #fff;
        }
        .card-header h2 { font-size: 20px; }
        .card-header p  { font-size: 13px; color: #a0bcd8; margin-top: 4px; }
        .card-body { padding: 24px; }
        .alert {
            background: #fff0f0;
            color: #c0392b;
            border: 1px solid #f5c6c6;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .fg { margin-bottom: 16px; }
        .fg label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        .fg input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            font-family: inherit;
        }
        .fg input:focus { border-color: #023059; }
        .btn {
            width: 100%;
            padding: 11px;
            background: #023059;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .btn:hover { background: #034a85; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <h2>Admin Login</h2>
        <p>Ideal Institute of Technology</p>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="login.php">
            <div class="fg">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       autofocus autocomplete="username">
            </div>
            <div class="fg">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password">
            </div>
            <button type="submit" class="btn">Login →</button>
        </form>
    </div>
</div>
</body>
</html>