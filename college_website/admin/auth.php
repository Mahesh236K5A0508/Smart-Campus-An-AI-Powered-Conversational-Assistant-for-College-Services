<?php
// admin/auth.php
// ─────────────────────────────────────────────────────────────
// Include this ONE LINE at the very top of every admin page:
//   require_once __DIR__ . '/auth.php';
//
// It will:
//   • Start the session
//   • Redirect to login.php if not logged in
//   • Do nothing extra if already logged in
// ─────────────────────────────────────────────────────────────

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If not logged in → send to login page
if (empty($_SESSION['admin'])) {
    // Remember which page they were trying to reach
    $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header("Location: login.php?redirect={$redirect}");
    exit;
}
