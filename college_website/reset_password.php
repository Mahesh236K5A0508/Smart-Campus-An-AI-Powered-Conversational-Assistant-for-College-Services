<?php
include_once __DIR__ . '/includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirm     = trim($_POST['confirm_password'] ?? '');

    if (empty($newPassword)) {
        $message = ['type' => 'error', 'text' => 'Password cannot be empty.'];
    } elseif ($newPassword !== $confirm) {
        $message = ['type' => 'error', 'text' => 'Passwords do not match.'];
    } else {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $conn->query("UPDATE users SET password='" . $conn->real_escape_string($hash) . "' WHERE username='admin'");
        $message = ['type' => 'success', 'text' => "✅ Password updated! You can now login with your new password. DELETE this file from your server now!"];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Reset Admin Password</title>
  <style>
    body { font-family: sans-serif; display:flex; justify-content:center; align-items:center; min-height:100vh; background:#f0f0f0; }
    .box { background:white; padding:30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.1); width:100%; max-width:380px; }
    h2 { color:#1a3b5d; margin-bottom:20px; }
    label { display:block; margin-bottom:6px; font-weight:600; color:#333; font-size:0.9rem; }
    input { width:100%; padding:10px 12px; border:2px solid #ddd; border-radius:6px; font-size:1rem; margin-bottom:15px; box-sizing:border-box; }
    button { width:100%; padding:12px; background:#ff7b25; color:white; border:none; border-radius:50px; font-size:1rem; font-weight:700; cursor:pointer; }
    button:hover { background:#e06a1a; }
    .success { background:#e6ffed; border:1px solid #28a745; color:#155724; padding:12px; border-radius:6px; margin-bottom:15px; }
    .error   { background:#fff0f0; border:1px solid #dc3545; color:#721c24; padding:12px; border-radius:6px; margin-bottom:15px; }
    .warn { background:#fff8e1; border:1px solid #ffc107; color:#856404; padding:10px 12px; border-radius:6px; margin-bottom:20px; font-size:0.85rem; }
  </style>
</head>
<body>
<div class="box">
  <h2>🔐 Reset Admin Password</h2>
  <div class="warn">⚠️ Delete this file immediately after use!</div>

  <?php if ($message): ?>
    <div class="<?= $message['type'] ?>"><?= htmlspecialchars($message['text']) ?></div>
  <?php endif; ?>

  <form method="POST">
    <label>New Password</label>
    <input type="password" name="new_password" required placeholder="Enter new password">

    <label>Confirm Password</label>
    <input type="password" name="confirm_password" required placeholder="Repeat new password">

    <button type="submit">Update Password</button>
  </form>
</div>
</body>
</html>
