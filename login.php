<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = filter_var(trim($_POST['username']), FILTER_SANITIZE_STRING);
    $password = $_POST['password']; // Simple for demo, hash in production

    // Demo hardcoded users (in production, query DB with password_hash)
    $users = [
        'admin' => ['role' => 'Admin', 'password' => 'admin'],
        'teller' => ['role' => 'Teller', 'password' => 'teller'],
        'customer' => ['role' => 'Customer', 'password' => 'customer']
    ];

    if (isset($users[$username]) && $users[$username]['password'] === $password) {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $users[$username]['role'];
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'invalid';
    }
}

header('Location: index.php?error=' . $error);
exit();
?>