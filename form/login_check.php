<?php
session_start();








// Include database connection
include('db.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize form data
    $EmpID = $conn->real_escape_string(trim($_POST['EmpID']));
    $password = $_POST['password'];

    // Check if employee exists
    $sql = "SELECT * FROM users WHERE `Emp-id` = '$EmpID'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Employee found, verify password
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            // Password correct - Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['EmpID'] = $user['Emp-id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Redirect to profile page
            header("Location: profile.php");
            exit;
        } else {
            // Password incorrect
            header("Location: login.php?message=Invalid password!&type=error");
            exit;
        }
    } else {
        // Employee not found
        header("Location: login.php?message=Employee ID not found! Please register.&type=error");
        exit;
    }

    $conn->close();
} else {
    header("Location: login.php");
    exit;
}
?>


<!-- // Concept	-Example Used-	Purpose
//PHP Tag	
//Sessions	-session_start(),- $_SESSION	Persist login state
//nclude	-include('db.php')-	Load DB connection file
//Superglobals	-$_SERVER, $_POST, $_GET-	Access request data
//Conditionals	-if, else-	Control flow
//String functions	-trim(), real_escape_string()-	Sanitize input
//MySQLi methods-	$conn->query(), $result->num_rows, $result->fetch_assoc()-	Database operations
//Password handling	-password_verify()-	Secure password check
//HTTP headers	-header("Location: ...")-	Redirect user
//Session vars	-$_SESSION[...]-	Store user info
//Exit	exit;	-Stop -script execution