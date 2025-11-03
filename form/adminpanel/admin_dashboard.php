<?php
session_start();
// Redirect to admin login if not logged in as admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

include_once '../db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            margin: 5px;
        }
        .btn-primary {
            max-width: 100px;
            max-height: 50px;
            background-color: #007bff;
            color: white;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .btn-secondary {
            max-width: 70px;
            max-height: 50px;            
            background-color: #6c757d;
            color: white;
        }
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .add-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
            display: none; /* Hidden by default */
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
        .grid-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .actions {
            display: flex;
            gap: 5px;
        }
        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .close-btn {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .emp-id-info {
            background-color: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 4px;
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

        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .filter-buttons {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .active-filters {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            border-left: 4px solid #007bff;
        }

        .filter-tag {
            display: inline-block;
            background: #007bff;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-right: 8px;
            margin-bottom: 5px;
        }



        input:invalid {
            border-color: #dc3545;
        }

        input:valid {
            border-color: #28a745;
        }

        .phone-valid {
            border-color: #28a745 !important;
        }

        .phone-invalid {
            border-color: #dc3545 !important;
        }

        .dropdown-checkbox {
    position: relative;
}

.dropdown-toggle {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: white;
    text-align: left;
    cursor: pointer;
}

.dropdown-toggle:hover {
    border-color: #007bff;
}

.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 10px;
    z-index: 1000;
    max-height: 200px;
    overflow-y: auto;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.dropdown-menu label {
    display: block;
    padding: 0;
    cursor: pointer;
    margin: 0;
    font-weight: normal;
}

.dropdown-menu label:hover {
    background-color: #f8f9fa;
}

.dropdown-menu input[type="checkbox"] {
    margin-right: 8px;
}
    </style>
</head>
<body>
    <div class="header">
        <h1>Admin Dashboard</h1>
        <div>
            <span>Welcome, <strong><?php echo $_SESSION['admin_username']; ?></strong></span>
            <a href="admin_logout.php" class="btn btn-danger" style="margin-left: 15px;">Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Display Messages -->
        <?php
        if (isset($_SESSION['message'])) {
            echo '<div class="message success">' . $_SESSION['message'] . '</div>';
            unset($_SESSION['message']);
        }
        if (isset($_SESSION['error'])) {
            echo '<div class="message error">' . $_SESSION['error'] . '</div>';
            unset($_SESSION['error']);
        }
        ?>

        <!-- Add New Record Button -->
        <div style="margin-bottom: 20px;">
            <button type="button" class="btn btn-success" id="showAddForm">
                + Add New Record
            </button>
        </div>

        <!-- Add New Record Form (Hidden by default) -->
        <div class="add-form" id="addForm">
            <div class="form-header">
                <h3>Add New Record</h3>
                <button type="button" class="close-btn" id="hideAddForm">&times;</button>
            </div>
            
            <div class="emp-id-info">
                <strong>Note:</strong> Employee ID will be auto-generated and default password will be set as the Full Name.
            </div>
            
            <form method="POST" action="add_record.php">
                <div class="grid-form">
                    <div class="form-group">
                        <label for="name">Full Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo isset($_SESSION['form_data']['name']) ? htmlspecialchars($_SESSION['form_data']['name']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address:</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number:</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo isset($_SESSION['form_data']['phone']) ? htmlspecialchars($_SESSION['form_data']['phone']) : ''; ?>" 
                               required 
                               pattern="[0-9]{10}"
                               oninput="validatePhone()">
                        <small id="phoneError" style="color: #dc3545; font-size: 12px; display: none;">
                            Phone number must be exactly 10 digits
                        </small>
                        <small id="phoneHelp" style="color: #666; font-size: 12px; display: block;">
                            Must be exactly 10 digits
                        </small>
                    </div>  
            <!-- State and City Selection -->
            <div class="form-group">
                <label for="state">State:</label>
                <select id="state" name="state" required onchange="loadCitiesForAdd(this.value)">
                    <option value="">Select State</option>
                    <?php
                    // Fetch states for dropdown
                    $states_sql = "SELECT * FROM states WHERE status = 1 ORDER BY state_name";
                    $states_result = $conn->query($states_sql);
                    
                    $selected_state = isset($_SESSION['form_data']['state']) ? $_SESSION['form_data']['state'] : '';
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
                    <option value="">Select State First</option>
                    <?php
                    // Pre-load cities if state is already selected
                    if (isset($_SESSION['form_data']['state']) && !empty($_SESSION['form_data']['state'])) {
                        $selected_state_id = $_SESSION['form_data']['state'];
                        $selected_city = isset($_SESSION['form_data']['city']) ? $_SESSION['form_data']['city'] : '';
                        
                        $cities_sql = "SELECT * FROM cities WHERE state_id = '$selected_state_id' ORDER BY city_name";
                        $cities_result = $conn->query($cities_sql);
                        
                        if ($cities_result && $cities_result->num_rows > 0) {
                            while ($city = $cities_result->fetch_assoc()) {
                                $selected = ($city['id'] == $selected_city) ? 'selected' : '';
                                echo "<option value='{$city['id']}' $selected>{$city['city_name']}</option>";
                            }
                        }
                    }
                    ?>
                </select>
            </div>












                    <div class="form-group">
                        <label for="gender">Gender:</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo (isset($_SESSION['form_data']['gender']) && $_SESSION['form_data']['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($_SESSION['form_data']['gender']) && $_SESSION['form_data']['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo (isset($_SESSION['form_data']['gender']) && $_SESSION['form_data']['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Languages:</label>
                        <div class="checkbox-group">
                            <?php
                            $selected_languages = isset($_SESSION['form_data']['language']) ? explode(', ', $_SESSION['form_data']['language']) : [];
                            ?>
                            <label style="display: inline-block; margin-right: 15px; margin-bottom: 8px;">
                                <input type="checkbox" name="language[]" value="English" <?php echo in_array('English', $selected_languages) ? 'checked' : ''; ?>> English
                            </label>
                            <label style="display: inline-block; margin-right: 15px; margin-bottom: 8px;">
                                <input type="checkbox" name="language[]" value="Hindi" <?php echo in_array('Hindi', $selected_languages) ? 'checked' : ''; ?>> Hindi
                            </label>
                            <label style="display: inline-block; margin-right: 15px; margin-bottom: 8px;">
                                <input type="checkbox" name="language[]" value="Bengali" <?php echo in_array('Bengali', $selected_languages) ? 'checked' : ''; ?>> Bengali
                            </label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-success">Add Record</button>
                <button type="button" class="btn btn-secondary" id="cancelAddForm">Cancel</button>
            </form>
        </div>

<!-- Search and Filter Section -->
<div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #dee2e6;">
    <h4>Search & Filter</h4>
    
    <form method="GET" action="" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
        <!-- Search -->
        <div class="form-group" style="grid-column: span 4;">
            <label for="search">Search</label>
            <input type="text" id="search" name="search" placeholder="Search by name, email, phone, location..." 
                   value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" 
                   style="width: 100%;">
        </div>
                


        <!-- State Filter -->
        <div class="form-group">
            <label for="state_filter">State</label>
            <select id="state_filter" name="state_filter" style="width: 100%;" onchange="loadFilterCities(this.value)">
                <option value="">All States</option>
                <?php
                $states_filter_sql = "SELECT * FROM states WHERE status = 1 ORDER BY state_name";
                $states_filter_result = $conn->query($states_filter_sql);
                
                $selected_state = isset($_GET['state_filter']) ? $_GET['state_filter'] : '';
                while ($state = $states_filter_result->fetch_assoc()) {
                    $selected = ($state['id'] == $selected_state) ? 'selected' : '';
                    echo "<option value='{$state['id']}' $selected>{$state['state_name']}</option>";
                }
                ?>
            </select>
        </div>
        
        <!-- City Filter -->
        <div class="form-group">
            <label for="city_filter">City</label>
            <select id="city_filter" name="city_filter" style="width: 100%;">
                <option value="">All Cities</option>
                <?php
                if (isset($_GET['state_filter']) && !empty($_GET['state_filter'])) {
                    $selected_state_id = $_GET['state_filter'];
                    $selected_city = isset($_GET['city_filter']) ? $_GET['city_filter'] : '';
                    
                    $cities_filter_sql = "SELECT * FROM cities WHERE state_id = '$selected_state_id' ORDER BY city_name";
                    $cities_filter_result = $conn->query($cities_filter_sql);
                    
                    if ($cities_filter_result && $cities_filter_result->num_rows > 0) {
                        while ($city = $cities_filter_result->fetch_assoc()) {
                            $selected = ($city['id'] == $selected_city) ? 'selected' : '';
                            echo "<option value='{$city['id']}' $selected>{$city['city_name']}</option>";
                        }
                    }
                }
                ?>
            </select>
        </div>




                <!-- Gender Filter -->
                <div class="form-group">
                    <label for="gender_filter">Gender</label>
                    <select id="gender_filter" name="gender_filter" style="width: 100%;">
                        <option value="">All Genders</option>
                        <option value="Male" <?php echo (isset($_GET['gender_filter']) && $_GET['gender_filter'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo (isset($_GET['gender_filter']) && $_GET['gender_filter'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo (isset($_GET['gender_filter']) && $_GET['gender_filter'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <!-- Language Filter - Multiple Selection -->
<!-- Language Filter - Checkbox Dropdown -->
<div class="form-group">
    <label for="language_filter">Languages</label>
    <div class="dropdown-checkbox" style="position: relative;">
        <button type="button" class="dropdown-toggle" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: white; text-align: left; cursor: pointer;">
            <span class="dropdown-text">Select Languages</span>
            <span style="float: right;">▼</span>
        </button>
        <div class="dropdown-menu" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-radius: 4px; padding: 10px; z-index: 1000; max-height: 200px; overflow-y: auto; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <?php
            // Safely get selected languages as array
            $selected_languages = isset($_GET['language_filter']) ? 
                (is_array($_GET['language_filter']) ? $_GET['language_filter'] : [$_GET['language_filter']]) : [];
            ?>
            <label style="display: block; padding: 8px; cursor: pointer;">
                <input type="checkbox" name="language_filter[]" value="English" <?php echo in_array('English', $selected_languages) ? 'checked' : ''; ?> 
                       onchange="updateLanguageDropdown()"> English
            </label>
            <label style="display: block; padding: 8px; cursor: pointer;">
                <input type="checkbox" name="language_filter[]" value="Hindi" <?php echo in_array('Hindi', $selected_languages) ? 'checked' : ''; ?> 
                       onchange="updateLanguageDropdown()"> Hindi
            </label>
            <label style="display: block; padding: 8px; cursor: pointer;">
                <input type="checkbox" name="language_filter[]" value="Bengali" <?php echo in_array('Bengali', $selected_languages) ? 'checked' : ''; ?> 
                       onchange="updateLanguageDropdown()"> Bengali
            </label>
        </div>
    </div>


    
    <!-- <small style="color: #666; font-size: 12px; display: block;">
        Click to select multiple languages
    </small> -->
</div>
                
                <!-- Buttons -->
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Apply</button>
                    <a href="admin_dashboard.php" class="btn btn-secondary" style="width: 100%; margin-top: 5px; display: inline-block; text-align: center;">Reset</a>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <h3>Registered Users</h3>
        <?php
        // Build the base query with filters
 // Build the base query with filters - UPDATED TO INCLUDE STATE AND CITY
$sql = "SELECT u.id, u.name, u.email, u.phone, u.gender, u.language, u.`Emp-id`, 
               u.state_id, u.city_id, 
               s.state_name, c.city_name 
        FROM users u 
        LEFT JOIN states s ON u.state_id = s.id 
        LEFT JOIN cities c ON u.city_id = c.id 
        WHERE 1=1";

// Add search filter - UPDATED TO INCLUDE STATE AND CITY
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $sql .= " AND (u.name LIKE '%$search%' 
                  OR u.email LIKE '%$search%' 
                  OR u.phone LIKE '%$search%' 
                  OR u.`Emp-id` LIKE '%$search%'
                  OR s.state_name LIKE '%$search%'
                  OR c.city_name LIKE '%$search%')";
}

// Add gender filter
if (isset($_GET['gender_filter']) && !empty($_GET['gender_filter'])) {
    $gender_filter = $conn->real_escape_string($_GET['gender_filter']);
    $sql .= " AND u.gender = '$gender_filter'";
}

// Add state filter
if (isset($_GET['state_filter']) && !empty($_GET['state_filter'])) {
    $state_filter = (int)$_GET['state_filter'];
    $sql .= " AND u.state_id = '$state_filter'";
}

// Add city filter
if (isset($_GET['city_filter']) && !empty($_GET['city_filter'])) {
    $city_filter = (int)$_GET['city_filter'];
    $sql .= " AND u.city_id = '$city_filter'";
}

// Add language filter (multiple selection)
if (isset($_GET['language_filter']) && !empty($_GET['language_filter'])) {
    // Ensure it's always treated as an array
    $selected_languages = is_array($_GET['language_filter']) ? $_GET['language_filter'] : [$_GET['language_filter']];
    
    $language_conditions = [];
    foreach ($selected_languages as $lang) {
        $safe_lang = $conn->real_escape_string(trim($lang));
        if (!empty($safe_lang)) {
            $language_conditions[] = "u.language LIKE '%$safe_lang%'";
        }
    }
    if (!empty($language_conditions)) {
        $sql .= " AND (" . implode(' OR ', $language_conditions) . ")";
    }
}

// Add ordering
$sql .= " ORDER BY u.`Emp-id` ASC";

        // Execute the query
        $result = $conn->query($sql);

        // Show result count
        echo '<small style="color: #666; font-size: 14px; display: block; margin-bottom: 15px;">';
        echo '(' . $result->num_rows . ' records found)';
        echo '</small>';

        if ($result->num_rows > 0) {
            echo '<table>';
            echo '<thead><tr>
                    <th>Employee ID</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Phone Number</th>
                    <th>Gender</th>
                    <th>Languages</th>
                    <th>State </th>
                    <th>City </th>            
                    <th>Actions</th>
                  </tr></thead>';
            echo '<tbody>';

while($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td><strong>' . htmlspecialchars($row["Emp-id"]) . '</strong></td>';
    echo '<td>' . htmlspecialchars($row["name"]) . '</td>';
    echo '<td>' . htmlspecialchars($row["email"]) . '</td>';
    echo '<td>' . htmlspecialchars($row["phone"]) . '</td>';
    echo '<td>' . htmlspecialchars($row["gender"]) . '</td>';
    echo '<td>' . htmlspecialchars($row["language"]) . '</td>';
    echo '<td>' . ($row["state_name"] ? htmlspecialchars($row["state_name"]) : 'N/A') . '</td>';
    echo '<td>' . ($row["city_name"] ? htmlspecialchars($row["city_name"]) : 'N/A') . '</td>';
    echo '<td>
            <div class="actions">
                <a href="edit_record.php?id=' . $row["id"] . '" class="btn btn-primary">Edit</a>
                <a href="delete_record.php?id=' . $row["id"] . '" class="btn btn-danger" onclick="return confirm(\'Are you sure you want to delete this record?\')">Delete</a>
            </div>
          </td>';
    echo '</tr>';
}
echo '</tbody></table>';
        } else {
            echo '<p>No records found in the database.</p>';
        }
        $conn->close();
        ?>
    </div>

    <script>
        // Show/Hide Add Form functionality
        document.getElementById('showAddForm').addEventListener('click', function() {
            document.getElementById('addForm').style.display = 'block';
            this.style.display = 'none'; // Hide the "Add New Record" button
        });

        document.getElementById('hideAddForm').addEventListener('click', function() {
            document.getElementById('addForm').style.display = 'none';
            document.getElementById('showAddForm').style.display = 'inline-block'; // Show the button again
        });

        document.getElementById('cancelAddForm').addEventListener('click', function() {
            document.getElementById('addForm').style.display = 'none';
            document.getElementById('showAddForm').style.display = 'inline-block'; // Show the button again
        });

        // Auto-hide messages after 5 seconds
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(function(message) {
                message.style.display = 'none';
            });
        }, 5000);

        // Show form if there was an error during submission
        <?php if (isset($_SESSION['show_add_form']) && $_SESSION['show_add_form'] === true): ?>
            document.getElementById('addForm').style.display = 'block';
            document.getElementById('showAddForm').style.display = 'none';
            <?php unset($_SESSION['show_add_form']); ?>
        <?php endif; ?>

        // Phone validation function
        function validatePhone() {
            const phoneInput = document.getElementById('phone');
            const phoneError = document.getElementById('phoneError');
            const phoneHelp = document.getElementById('phoneHelp');
            const phoneValue = phoneInput.value.replace(/[^0-9]/g, '');
            
            // Update the input value (numbers only)
            phoneInput.value = phoneValue;
            
            // Show/hide error message
            if (phoneValue.length > 0 && phoneValue.length !== 10) {
                phoneError.style.display = 'block';
                phoneHelp.style.display = 'none';
                phoneInput.style.borderColor = '#dc3545';
            } else {
                phoneError.style.display = 'none';
                phoneHelp.style.display = 'block';
                phoneInput.style.borderColor = phoneValue.length === 10 ? '#28a745' : '#ddd';
            }
            
            // Limit to 10 digits
            if (phoneValue.length > 10) {
                phoneInput.value = phoneValue.slice(0, 10);
            }
        }

        // Real-time phone validation
        document.getElementById('phone').addEventListener('input', validatePhone);

        // Form submission validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const phoneInput = document.getElementById('phone');
            const phoneValue = phoneInput.value.replace(/[^0-9]/g, '');
            
            if (phoneValue.length !== 10) {
                e.preventDefault();
                validatePhone(); // Show error
                phoneInput.focus();
            }
        });

        // Initialize phone validation on page load
        document.addEventListener('DOMContentLoaded', function() {
            validatePhone();
        });

        // Clear form data from session when page loads normally (not after validation)
        <?php if (!isset($_SESSION['show_add_form']) || $_SESSION['show_add_form'] !== true): ?>
            <?php unset($_SESSION['form_data']); ?>
        <?php endif; ?>

        // Clear the show_add_form flag after page loads
        <?php unset($_SESSION['show_add_form']); ?>


        // Language dropdown functionality
document.addEventListener('DOMContentLoaded', function() {
    const dropdownToggle = document.querySelector('.dropdown-toggle');
    const dropdownMenu = document.querySelector('.dropdown-menu');
    
    // Toggle dropdown
    dropdownToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        dropdownMenu.style.display = dropdownMenu.style.display === 'block' ? 'none' : 'block';
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function() {
        dropdownMenu.style.display = 'none';
    });
    
    // Prevent dropdown from closing when clicking inside
    dropdownMenu.addEventListener('click', function(e) {
        e.stopPropagation();
    });
    
    // Initialize dropdown text
    updateLanguageDropdown();
});

// Update dropdown button text based on selected languages
function updateLanguageDropdown() {
    const checkboxes = document.querySelectorAll('input[name="language_filter[]"]');
    const selectedLanguages = [];
    
    checkboxes.forEach(checkbox => {
        if (checkbox.checked) {
            selectedLanguages.push(checkbox.value);
        }
    });
    
    const dropdownText = document.querySelector('.dropdown-text');
    if (selectedLanguages.length > 0) {
        dropdownText.textContent = selectedLanguages.join(', ');
    } else {
        dropdownText.textContent = 'Select Languages';
    }
}

// Function to load cities for add form
function loadCitiesForAdd(stateId) {
    var citySelect = document.getElementById('city');
    
    if (stateId) {
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '../get_cities.php?state_id=' + stateId, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                citySelect.innerHTML = xhr.responseText;
            }
        };
        xhr.send();
    } else {
        citySelect.innerHTML = '<option value="">Select State First</option>';
    }
}


// Function to load cities for filter
function loadFilterCities(stateId) {
    var citySelect = document.getElementById('city_filter');
    
    if (stateId) {
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '../get_cities.php?state_id=' + stateId, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                // Add "All Cities" option back
                citySelect.innerHTML = '<option value="">All Cities</option>' + xhr.responseText;
            }
        };
        xhr.send();
    } else {
        citySelect.innerHTML = '<option value="">All Cities</option>';
    }
}

// Initialize cities if state is already selected when page loads
document.addEventListener('DOMContentLoaded', function() {
    var stateFilter = document.getElementById('state_filter');
    if (stateFilter.value) {
        loadFilterCities(stateFilter.value);
    }
});

// Initialize cities if state is already selected when form opens
document.addEventListener('DOMContentLoaded', function() {
    // Check if we need to show the add form (after validation errors)
    <?php if (isset($_SESSION['show_add_form']) && $_SESSION['show_add_form'] === true): ?>
        document.getElementById('addForm').style.display = 'block';
        document.getElementById('showAddForm').style.display = 'none';
        
        // If state is already selected, load its cities
        var stateSelect = document.getElementById('state');
        if (stateSelect.value) {
            setTimeout(function() {
                loadCitiesForAdd(stateSelect.value);
            }, 500); // Small delay to ensure form is fully rendered
        }
    <?php endif; ?>
});
    </script>
</body>
</html>