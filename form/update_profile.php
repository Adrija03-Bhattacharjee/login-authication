<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php?message=Please login first&type=error");
    exit;
}

// Include database connection
include('db.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    
    // Check if this is a location update request
    if (isset($_POST['state']) && isset($_POST['city'])) {
        // Handle location update
        $state_id = (int)$_POST['state'];
        $city_id = (int)$_POST['city'];
        
        // Validate inputs
        if ($state_id <= 0 || $city_id <= 0) {
            header("Location: profile.php?message=Please select both state and city&type=error");
            exit;
        }
        
        // Verify that the city belongs to the selected state
        $verify_sql = "SELECT id FROM cities WHERE id = ? AND state_id = ?";
        $stmt = $conn->prepare($verify_sql);
        $stmt->bind_param("ii", $city_id, $state_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            header("Location: profile.php?message=Invalid city selection&type=error");
            exit;
        }
        
        // Update user's state and city
        $update_sql = "UPDATE users SET state_id = ?, city_id = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("iii", $state_id, $city_id, $user_id);
        
        if ($stmt->execute()) {
            header("Location: profile.php?message=Location updated successfully&type=success");
        } else {
            header("Location: profile.php?message=Error updating location: " . $conn->error . "&type=error");
        }
        
        $stmt->close();
        
    } else {
        // Handle regular profile field updates
        $field_name = $conn->real_escape_string($_POST['field_name']);
        
        // Handle different field types
        if ($field_name === 'language' && isset($_POST['languages'])) {
            $field_value = implode(', ', $_POST['languages']);
        } else {
            $field_value = $conn->real_escape_string($_POST['field_value']);
        }
        
        // Validate input based on field type
        $errors = [];
        
        switch($field_name) {
            case 'email':
                if (!filter_var($field_value, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Invalid email format";
                }
                break;
            case 'phone':
                if (!preg_match('/^[0-9]{10}$/', $field_value)) {
                    $errors[] = "Phone must be exactly 10 digits";
                }
                break;
            case 'name':
                if (strlen(trim($field_value)) < 2) {
                    $errors[] = "Name must be at least 2 characters";
                }
                break;
        }
        
        if (empty($errors)) {
            // Update the field in database
            $sql = "UPDATE users SET $field_name = '$field_value' WHERE id = '$user_id'";
            
            if ($conn->query($sql) === TRUE) {
                header("Location: profile.php?message=Profile updated successfully&type=success");
                exit;
            } else {
                header("Location: profile.php?message=Error updating profile: " . $conn->error . "&type=error");
                exit;
            }
        } else {
            header("Location: profile.php?message=" . urlencode(implode(', ', $errors)) . "&type=error");
            exit;
        }
    }
} else {
    header("Location: profile.php");
    exit;
}

$conn->close();
?>