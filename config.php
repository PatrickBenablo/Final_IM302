<?php
// Secure PDO Database Configuration
// Update credentials if needed (XAMPP default: root/no password)

$host = 'localhost';
$dbname = 'banking_system';
$username = 'root';
$password = ''; // Default XAMPP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // True prepared statements for security
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session if not already
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Simple role check function (to be used in pages)
function requireRole($allowed_roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], (array)$allowed_roles)) {
        header('Location: index.php?error=access_denied');
        exit();
    }
}
?>