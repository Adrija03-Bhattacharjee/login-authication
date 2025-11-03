<?php
session_start();

// Default admin credentials (you should store these securely in a database in production)
$admin_username = "admin";
$admin_password = "admin123"; // Change this to a secure password

if ($_POST['username'] === $admin_username && $_POST['password'] === $admin_password) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_username'] = $admin_username;
    header("Location: admin_dashboard.php");
    exit();
} else {
    $_SESSION['login_error'] = "Invalid username or password!";
    header("Location: admin_login.php");
    exit();
}
?>