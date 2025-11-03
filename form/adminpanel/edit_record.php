<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

include_once '../db.php';

if (isset($_GET['id'])) {
    $id = $conn->real_escape_string($_GET['id']);
    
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

        // If no errors, proceed with update
        if (empty($errors)) {
            $sql = "UPDATE users SET name='$name', email='$email', phone='$phone', 
                    gender='$gender', language='$language', state_id='$state_id', city_id='$city_id' 
                    WHERE id='$id'";

            if ($conn->query($sql) === TRUE) {
                $_SESSION['message'] = "Record updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating record: " . $conn->error;
            }
            
            header("Location: admin_dashboard.php");
            exit();
        } else {
            // Store errors in session to display on the form
            $_SESSION['edit_errors'] = $errors;
            $_SESSION['edit_form_data'] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'gender' => $gender,
                'language' => $language,
                'state_id' => $state_id,
                'city_id' => $city_id
            ];
            header("Location: edit_record.php?id=" . $id);
            exit();
        }
    }

    // Fetch user data
    $sql = "SELECT * FROM users WHERE id='$id'";
    $result = $conn->query($sql);
    $user = $result->fetch_assoc();

    // Fetch all states for dropdown
    $states_sql = "SELECT * FROM states WHERE status = 1 ORDER BY state_name";
    $states_result = $conn->query($states_sql);

    // Fetch cities for current state if state is set
    $cities_result = null;
    if ($user['state_id']) {
        $cities_sql = "SELECT * FROM cities WHERE state_id = '{$user['state_id']}' ORDER BY city_name";
        $cities_result = $conn->query($cities_sql);
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Record</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            background-color: #f4f4f4;
        }
        .form-container { 
            max-width: 600px; 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group { 
            margin-bottom: 15px; 
        }
        label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: bold;
        }
        input, select { 
            width: 100%; 
            padding: 8px; 
            border: 1px solid #ddd; 
            border-radius: 4px; 
            box-sizing: border-box;
        }
        .btn { 
            padding: 10px 20px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
        }
        .btn-primary { 
            background: #007bff; 
            color: white; 
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 4px;
            display: inline-block;
        }
        .error {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .checkbox-group {
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 4px;
            background-color: #f9f9f9;
        }
        .checkbox-group label {
            display: inline-block;
            margin-right: 15px;
            margin-bottom: 8px;
            font-weight: normal;
            cursor: pointer;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin-right: 5px;
        }
        .info-box {
            background: #e7f3ff;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            border-left: 4px solid #007bff;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Edit Record</h2>
        
        <div class="info-box">
            <strong>Employee ID:</strong> <?php echo htmlspecialchars($user['Emp-id']); ?><br>
            <strong>Current State:</strong> 
            <?php 
            if ($user['state_id']) {
                $state_query = "SELECT state_name FROM states WHERE id = '{$user['state_id']}'";
                $state_name_result = $conn->query($state_query);
                $state_name = $state_name_result->fetch_assoc()['state_name'] ?? 'Unknown';
                echo "ID: " . $user['state_id'] . " - " . htmlspecialchars($state_name);
            } else {
                echo "Not set";
            }
            ?><br>
            <strong>Current City:</strong> 
            <?php 
            if ($user['city_id']) {
                $city_query = "SELECT city_name FROM cities WHERE id = '{$user['city_id']}'";
                $city_name_result = $conn->query($city_query);
                $city_name = $city_name_result->fetch_assoc()['city_name'] ?? 'Unknown';
                echo "ID: " . $user['city_id'] . " - " . htmlspecialchars($city_name);
            } else {
                echo "Not set";
            }
            ?>
        </div>

        <!-- Display Errors -->
        <?php
        if (isset($_SESSION['edit_errors'])) {
            echo '<div class="error">';
            echo '<strong>Please fix the following errors:</strong><ul>';
            foreach ($_SESSION['edit_errors'] as $error) {
                echo '<li>' . htmlspecialchars($error) . '</li>';
            }
            echo '</ul></div>';
            unset($_SESSION['edit_errors']);
        }
        ?>

        <form method="POST">
            <div class="form-group">
                <label for="name">Full Name:</label>
                <input type="text" id="name" name="name" 
                       value="<?php echo isset($_SESSION['edit_form_data']) ? htmlspecialchars($_SESSION['edit_form_data']['name']) : htmlspecialchars($user['name']); ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address:</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo isset($_SESSION['edit_form_data']) ? htmlspecialchars($_SESSION['edit_form_data']['email']) : htmlspecialchars($user['email']); ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number:</label>
                <input type="text" id="phone" name="phone" 
                       value="<?php echo isset($_SESSION['edit_form_data']) ? htmlspecialchars($_SESSION['edit_form_data']['phone']) : htmlspecialchars($user['phone']); ?>" 
                       required 
                       pattern="[0-9]{10}" 
                       title="Phone number must be exactly 10 digits">
                <small style="color: #666; font-size: 12px;">Must be exactly 10 digits</small>
            </div>
            
            <div class="form-group">
                <label for="gender">Gender:</label>
                <select id="gender" name="gender" required>
                    <option value="Male" <?php echo (isset($_SESSION['edit_form_data']) ? $_SESSION['edit_form_data']['gender'] : $user['gender']) == 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo (isset($_SESSION['edit_form_data']) ? $_SESSION['edit_form_data']['gender'] : $user['gender']) == 'Female' ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo (isset($_SESSION['edit_form_data']) ? $_SESSION['edit_form_data']['gender'] : $user['gender']) == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Languages:</label>
                <div class="checkbox-group">
                    <?php
                    $current_languages = isset($_SESSION['edit_form_data']) ? 
                        explode(', ', $_SESSION['edit_form_data']['language']) : 
                        explode(', ', $user['language']);
                    
                    $languages = ['English', 'Hindi', 'Bengali'];
                    foreach ($languages as $lang) {
                        $checked = in_array(trim($lang), $current_languages) ? 'checked' : '';
                        echo '<label style="display: inline-block; margin-right: 15px; margin-bottom: 8px;">';
                        echo '<input type="checkbox" name="language[]" value="' . $lang . '" ' . $checked . '> ' . $lang;
                        echo '</label>';
                    }
                    ?>
                </div>
            </div>
            
            <!-- State and City Selection -->
            <div class="form-group">
                <label for="state">State:</label>
                <select id="state" name="state" required onchange="loadCities(this.value)">
                    <option value="">Select State</option>
                    <?php
                    $selected_state = isset($_SESSION['edit_form_data']) ? $_SESSION['edit_form_data']['state_id'] : $user['state_id'];
                    mysqli_data_seek($states_result, 0); // Reset pointer
                    while ($state = $states_result->fetch_assoc()) {
                        $selected = ($state['id'] == $selected_state) ? 'selected' : '';
                        echo "<option value='{$state['id']}' $selected>{$state['state_name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="city">City:</label>
                <select id="city" name="city" required>
                    <option value="">Select City</option>
                    <?php
                    $selected_city = isset($_SESSION['edit_form_data']) ? $_SESSION['edit_form_data']['city_id'] : $user['city_id'];
                    if ($cities_result && $cities_result->num_rows > 0) {
                        mysqli_data_seek($cities_result, 0); // Reset pointer
                        while ($city = $cities_result->fetch_assoc()) {
                            $selected = ($city['id'] == $selected_city) ? 'selected' : '';
                            echo "<option value='{$city['id']}' $selected>{$city['city_name']}</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Update Record</button>
            <a href="admin_dashboard.php" class="btn-secondary" style="margin-left: 10px;">Cancel</a>
        </form>
    </div>

    <script>
        // Clear session form data when page loads
        <?php unset($_SESSION['edit_form_data']); ?>
        
        // Client-side validation for phone number
        document.getElementById('phone').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });

        // Function to load cities based on selected state
        function loadCities(stateId) {
            var citySelect = document.getElementById('city');
            
            if (stateId) {
                citySelect.innerHTML = '<option value="">Loading cities...</option>';
                
                var xhr = new XMLHttpRequest();
                // Use correct path - since edit_record.php is in admin folder, go up one level to root
                xhr.open('GET', '../get_cities.php?state_id=' + stateId, true);
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        citySelect.innerHTML = xhr.responseText;
                        
                        // Set previously selected city if available
                        <?php if (isset($selected_city) && $selected_city): ?>
                        setTimeout(function() {
                            var citySelect = document.getElementById('city');
                            citySelect.value = '<?php echo $selected_city; ?>';
                        }, 100);
                        <?php endif; ?>
                    }
                };
                xhr.send();
            } else {
                citySelect.innerHTML = '<option value="">Select State First</option>';
            }
        }

        // Initialize cities if state is already selected
        document.addEventListener('DOMContentLoaded', function() {
            var stateSelect = document.getElementById('state');
            if (stateSelect.value) {
                loadCities(stateSelect.value);
            }
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>
<?php } ?>