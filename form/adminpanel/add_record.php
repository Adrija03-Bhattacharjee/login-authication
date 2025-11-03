<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

include_once '../db.php';

// Function to auto-generate Employee ID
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
    $name = $conn->real_escape_string(trim($_POST['name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $gender = $conn->real_escape_string($_POST['gender']);
    $state_id = isset($_POST['state']) ? (int)$_POST['state'] : 0;
    $city_id = isset($_POST['city']) ? (int)$_POST['city'] : 0;
    
    // Handle multiple language selection
    if (isset($_POST['language']) && is_array($_POST['language'])) {
        $language = $conn->real_escape_string(implode(', ', $_POST['language']));
    } else {
        $language = '';
    }

    $errors = [];

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address!";
    }

    // Validate phone number (exactly 10 digits)
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits!";
    }

    // Validate state and city selection
    if ($state_id <= 0) {
        $errors[] = "Please select a state!";
    }
    
    if ($city_id <= 0) {
        $errors[] = "Please select a city!";
    }

    // Verify that the city belongs to the selected state
    if ($state_id > 0 && $city_id > 0) {
        $verify_sql = "SELECT id FROM cities WHERE id = '$city_id' AND state_id = '$state_id'";
        $verify_result = $conn->query($verify_sql);
        if ($verify_result->num_rows === 0) {
            $errors[] = "Selected city does not belong to the selected state!";
        }
    }

    // If no validation errors, proceed with insertion
    if (empty($errors)) {
        // Generate Employee ID
        $emp_id = generateEmployeeId($conn);
        
        // Set default password as fullname (hashed)
        $default_password = password_hash($name, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (name, email, phone, gender, language, `Emp-id`, password, state_id, city_id) 
                VALUES ('$name', '$email', '$phone', '$gender', '$language', '$emp_id', '$default_password', '$state_id', '$city_id')";

        if ($conn->query($sql) === TRUE) {
            $_SESSION['message'] = "Record added successfully! Employee ID: " . $emp_id . " | Default Password: " . $name;
            // Clear form data on success
            unset($_SESSION['form_data']);
        } else {
            $_SESSION['error'] = "Error adding record: " . $conn->error;
            $_SESSION['show_add_form'] = true;
            // Save form data to repopulate
            $_SESSION['form_data'] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'gender' => $gender,
                'language' => $language,
                'state' => $state_id,
                'city' => $city_id
            ];
        }
    } else {
        // If validation errors, show them and keep form open with data
        $_SESSION['error'] = implode("\\n", $errors);
        $_SESSION['show_add_form'] = true;
        // Save form data to repopulate
        $_SESSION['form_data'] = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
            'language' => $language,
            'state' => $state_id,
            'city' => $city_id
        ];
    }

    $conn->close();
    header("Location: admin_dashboard.php");
    exit();
}
?>