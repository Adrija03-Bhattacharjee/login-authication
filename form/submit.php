<?php
// Include database connection
include('db.php');

// Function to auto-generate Employee ID - DEFINE THIS FIRST
function generateEmployeeId($conn) {
    $current_year = date('Y');
    
    // Use current year, if beyond 2025, use 2025
    $year = ($current_year <= 2025) ? $current_year : 2025;
    
    // Find the highest sequence number for the selected year
    $sql = "SELECT `Emp-id` FROM users WHERE `Emp-id` LIKE 'EMP-TIG-$year-%' ORDER BY `Emp-id` DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $last_emp = $result->fetch_assoc();
        $last_sequence = intval(substr($last_emp['Emp-id'], -4));
        $new_sequence = str_pad($last_sequence + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $new_sequence = '0001'; // Start from 0001 instead of 0000
    }
    
    return "EMP-TIG-$year-$new_sequence";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize form data
    $fname = $conn->real_escape_string(trim($_POST['fname']));
    $lname = $conn->real_escape_string(trim($_POST['lname']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $gender = $conn->real_escape_string($_POST['gender']);
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $state_id = (int)$_POST['state'];
    $city_id = (int)$_POST['city'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Auto-generate Employee ID - CALL FUNCTION AFTER DEFINITION
    $EmpID = generateEmployeeId($conn);

    // Combine first name and last name
    $full_name = $fname . ' ' . $lname;

    // Initialize variables
    $languages_str = "";
    $cv_path = "";
    $errors = [];

    // Validate password match
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match!";
    }

    // Validate password strength
    if (strlen($password) < 6) { // Fixed: changed from < 0 to < 6
        $errors[] = "Password must be at least 6 characters long!";
    }

    // Validate phone number (exactly 10 digits)
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits!";
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address!";
    }

    // Validate state and city selection
    if ($state_id <= 0) {
        $errors[] = "Please select a state!";
    }
    
    if ($city_id <= 0) {
        $errors[] = "Please select a city!";
    }

    // Language (multiple selections) - FIXED
    if (isset($_POST['language']) && is_array($_POST['language'])) {
        $languages = $_POST['language'];
        // Sanitize each language
        $sanitized_languages = array();
        foreach ($languages as $lang) {
            $sanitized_languages[] = $conn->real_escape_string(trim($lang));
        }
        $languages_str = implode(", ", $sanitized_languages);
    } else {
        $languages_str = "None";
    }

    // File upload handling - FIXED
    $cv_path = "";
    if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
        $file_name = basename($_FILES['cv']['name']);
        $file_tmp = $_FILES['cv']['tmp_name'];
        $file_size = $_FILES['cv']['size'];
        $upload_dir = "uploads/";
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Validate file type
        $allowed_types = ['pdf', 'doc', 'docx'];
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_types)) {
            $errors[] = "Invalid file type. Only PDF, DOC, and DOCX files are allowed.";
        }
        
        // Validate file size (5MB limit)
        if ($file_size > 5 * 1024 * 1024) {
            $errors[] = "File size must be less than 5MB.";
        }
        
        if (empty($errors)) {
            // Generate unique filename
            $new_file_name = uniqid() . '_' . $file_name;
            $cv_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $cv_path)) {
                // File uploaded successfully
                echo "<script>console.log('File uploaded to: $cv_path');</script>";
            } else {
                $errors[] = "File upload failed!";
            }
        }
    } else {
        $errors[] = "Please upload a CV file. Error: " . $_FILES['cv']['error'];
    }

    // If no errors, proceed with database insertion
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert the record with state and city
        $sql = "INSERT INTO users (name, email, phone, gender, language, cv, password, `Emp-id`, state_id, city_id)
                VALUES ('$full_name', '$email', '$phone', '$gender', '$languages_str', '$cv_path', '$hashed_password', '$EmpID', '$state_id', '$city_id')";

        echo "<script>console.log('SQL: $sql');</script>";

        if ($conn->query($sql) === TRUE) {
            header("Location: index.php?message=Registration Successful!&type=success");
            exit;
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
    }

    // If there are errors, redirect back with error messages
    if (!empty($errors)) {
        $error_message = urlencode(implode("\\n", $errors));
        header("Location: index.php?message=$error_message&type=error");
        exit;
    }

    $conn->close();
} else {
    header("Location: index.php");
    exit;
}
?>