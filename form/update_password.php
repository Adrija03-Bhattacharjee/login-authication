<?php
session_start();

// Check if logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php?message=Please login first&type=error");
    exit;
}

include('db.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($new_password !== $confirm_password) {
        header("Location: profile.php?message=Passwords do not match.&type=error");
        exit;
    }

    if (strlen($new_password) < 6) {
        header("Location: profile.php?message=Password must be at least 6 characters.&type=error");
        exit;
    }

    // Hash password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // Update in database
    $sql = "UPDATE users SET password='$hashed_password' WHERE id='$user_id'";

    if ($conn->query($sql) === TRUE) {
        // Destroy session and redirect to login
        session_destroy();
        header("Location: login.php?message=Password changed successfully. Please login again.&type=success");
        exit;
    } else {
        header("Location: profile.php?message=Error updating password: " . $conn->error . "&type=error");
        exit;
    }
}

$conn->close();
?>
