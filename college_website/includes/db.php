<?php
if (!defined('BASE_URL')) {
    // Auto-detect base URL — works on localhost, cPanel, any subfolder
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host_name = $_SERVER['HTTP_HOST'];
    
    // Get the project root folder path relative to document root
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
    $currentDir = rtrim(str_replace('\\', '/', __DIR__), '/');
    
    // __DIR__ is the "includes" folder, so go one level up to get project root
    $projectDir = dirname($currentDir);
    
    // Get relative path from document root to project folder
    $relativePath = str_replace($docRoot, '', $projectDir);
    $relativePath = trim($relativePath, '/');
    
    // Build BASE_URL
    $base = $relativePath ? '/' . $relativePath . '/' : '/';
    
    define('BASE_URL', $protocol . '://' . $host_name . $base);

}

$host = "localhost";
$user = "admin";
$pass = "Ideal@2026";
$db   = "college_website";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>