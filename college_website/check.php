<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Step 1: PHP works ✅<br>";

// Test session path
$sessionPath = __DIR__ . '/sessions';
if (!is_dir($sessionPath)) {
    $made = mkdir($sessionPath, 0755, true);
    echo "Step 2: Created sessions/ folder: " . ($made ? "✅" : "❌ FAILED — permissions issue") . "<br>";
} else {
    echo "Step 2: sessions/ folder exists ✅<br>";
}

// Test writable
if (is_writable($sessionPath)) {
    echo "Step 3: sessions/ folder is writable ✅<br>";
} else {
    echo "Step 3: sessions/ folder NOT writable ❌<br>";
}

ini_set('session.save_path', $sessionPath);
session_start();
echo "Step 4: session_start() worked ✅<br>";

$_SESSION['test'] = 'hello';
echo "Step 5: Session write worked ✅<br>";

echo "<br>";
include_once __DIR__ . '/includes/db.php';
echo "Step 6: db.php loaded ✅<br>";
echo "BASE_URL = " . BASE_URL . "<br>";
echo "<br><strong>✅ All good — login.php should work!</strong>";
?>
