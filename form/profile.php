<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php?message=Please login first&type=error");
    exit;
}

// Handle CV Update - ADD THIS SECTION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_cv'])) {
    include('db.php');
    
    $user_id = $_SESSION['user_id'];
    $upload_dir = "uploads/";
    
    // Create uploads directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (isset($_FILES['new_cv']) && $_FILES['new_cv']['error'] === UPLOAD_ERR_OK) {
        $file_name = basename($_FILES['new_cv']['name']);
        $file_tmp = $_FILES['new_cv']['tmp_name'];
        $file_size = $_FILES['new_cv']['size'];
        
        // Validate file type
        $allowed_types = ['pdf', 'doc', 'docx'];
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_types)) {
            header("Location: profile.php?message=Invalid file type. Only PDF, DOC, and DOCX files are allowed.&type=error");
            exit;
        }
        
        // Validate file size (5MB limit)
        if ($file_size > 5 * 1024 * 1024) {
            header("Location: profile.php?message=File size must be less than 5MB.&type=error");
            exit;
        }
        
        // Generate unique filename
        $new_file_name = uniqid() . '_' . $file_name;
        $cv_path = $upload_dir . $new_file_name;
        
        if (move_uploaded_file($file_tmp, $cv_path)) {
            // Update database with new CV path
            $sql = "UPDATE users SET cv = '$cv_path' WHERE id = '$user_id'";
            
            if ($conn->query($sql) === TRUE) {
                header("Location: profile.php?message=CV updated successfully&type=success");
                exit;
            } else {
                header("Location: profile.php?message=Error updating CV: " . $conn->error . "&type=error");
                exit;
            }
        } else {
            header("Location: profile.php?message=File upload failed&type=error");
            exit;
        }
    } else {
        header("Location: profile.php?message=Please select a valid file&type=error");
        exit;
    }
}

// Include database connection
include('db.php');

// Use session EmpID instead of URL parameter
$EmpID = $conn->real_escape_string(trim($_SESSION['EmpID']));

// Fetch user details
$sql = "SELECT * FROM users WHERE `Emp-id` = '$EmpID'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    header("Location: login.php?message=Employee not found!&type=error");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Profile</title>
  <!-- Add FontAwesome for edit icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: Arial, sans-serif;
      /* background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); */
      display: flex;
      justify-content: center;
      align-items: flex-start;
      min-height: 100vh;
      padding: 20px;
    }

    .profile-container {
      background: white;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      width: 90%;
      max-width: 800px;
      margin-top: 20px;
    }

    h2 {
      text-align: center;
      margin-bottom: 30px;
      color: #333;
      font-size: 28px;
      border-bottom: 2px solid #667eea;
      padding-bottom: 10px;
    }

    .profile-details {
      margin-bottom: 30px;
    }

    .detail-row {
      display: flex;
      margin-bottom: 15px;
      padding: 15px;
      border-bottom: 1px solid #eee;
      align-items: flex-start;
    }

    .detail-label {
      font-weight: bold;
      width: 180px;
      color: #555;
      font-size: 16px;
    }

    .detail-value {
      flex: 1;
      color: #333;
      font-size: 16px;
      /* display: flex; */
      align-items: center;
      justify-content: space-between;
    }

    .edit-icon {
      color: #007bff;
      margin-left: 15px;
      cursor: pointer;
      font-size: 16px;
      padding: 5px;
      border-radius: 3px;
      transition: all 0.3s;
    }

    .edit-icon:hover {
      color: #0056b3;
      background: #f8f9fa;
    }

    .cv-container {
      width: 100%;
      margin-top: 10px;
      border: 1px solid #ddd;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .cv-container embed {
      width: 100%;
      height: 500px;
      border: none;
    }

    .download-link {
      display: inline-block;
      margin-top: 10px;
      background: #28a745;
      color: white;
      padding: 8px 15px;
      text-decoration: none;
      border-radius: 5px;
      font-size: 14px;
      
      
    }

    .download-link:hover {
      background: #218838;
    }

    .back-link {
      text-align: center;
      margin-top: 30px;
      padding-top: 20px;
      border-top: 1px solid #eee;
    }

    .logout-btn {
      background: #dc3545;
      color: white;
      border: none;
      padding: 12px 25px;
      border-radius: 5px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      font-size: 16px;
      transition: background 0.3s;
    }

    .logout-btn:hover {
      background: #c82333;
      text-decoration: none;
      color: white;
    }

    .no-cv {
      color: #6c757d;
      font-style: italic;
    }

    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
    }

    .modal-content {
      background-color: white;
      margin: 5% auto;
      padding: 30px;
      border-radius: 10px;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }

    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      border-bottom: 1px solid #eee;
      padding-bottom: 15px;
    }

    .modal-title {
      font-size: 20px;
      font-weight: bold;
      color: #333;
    }

    .close {
      color: #aaa;
      font-size: 24px;
      font-weight: bold;
      cursor: pointer;
    }

    .close:hover {
      color: #000;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
      color: #555;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 16px;
      
    }

    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
    }

    .btn-primary {
      background: #007bff;
      color: white;
    }

    .btn-primary:hover {
      background: #0056b3;
    }

    .btn-secondary {
      background: #6c757d;
      color: white;
      margin-left: 10px;
    }

    .btn-secondary:hover {
      background: #545b62;
    }

    /* Success/Error Messages */
    .message {
      padding: 10px;
      margin-bottom: 20px;
      border-radius: 5px;
      text-align: center;
    }

    .success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    /* Align language checkboxes neatly inside modal */
#fieldInputContainer label {
  display: flex;
  align-items: center;
  gap: 8px;               /* space between checkbox and text */
  line-height: 1px;
  margin: 6px 0;
  font-size: 16px;
  cursor: pointer;
}

#fieldInputContainer input[type="checkbox"] {
  display: flex;
  margin: 0;              /* removes weird browser spacing */
  vertical-align: middle; /* ensures perfect vertical alignment */
  transform: scale(1.1);  /* optional – slightly larger checkbox */
  accent-color: #007bff;  /* makes checkbox tick blue */
}

    /* Responsive design */
    @media (max-width: 768px) {
      .profile-container {
        width: 95%;
        padding: 20px;
      }
      
      .detail-row {
        flex-direction: column;
      }
      
      .detail-label {
        width: 100%;
        margin-bottom: 5px;
      }
      
      .detail-value {
        width: 100%;
      }
      
      .cv-container embed {
        height: 400px;
      }
    }
  </style>
</head>
<body>
  <div class="profile-container">
    <h2>User Profile</h2>

    <!-- Display Messages -->
    <?php
    if (isset($_GET['message'])) {
      $message = htmlspecialchars($_GET['message']);
      $type = isset($_GET['type']) ? $_GET['type'] : 'success';
      echo "<div class='message $type'>$message</div>";
    }
    ?>
    
    <div class="profile-details">
      <div class="detail-row">
        <div class="detail-label">Employee ID:</div>
        <div class="detail-value">
          <?php echo htmlspecialchars($user['Emp-id']); ?>
          <!-- <i class="fas fa-info-circle" title="Employee ID cannot be changed"></i> -->
        </div>
      </div>
      
      <div class="detail-row">
        <div class="detail-label">Full Name:</div>
        <div class="detail-value">
          <?php echo htmlspecialchars($user['name']); ?>
          <i class="fas fa-edit edit-icon" onclick="openEditModal('name', '<?php echo htmlspecialchars($user['name']); ?>')" title="Edit Name"></i>
        </div>
      </div>
      
      <div class="detail-row">
        <div class="detail-label">Email:</div>
        <div class="detail-value">
          <?php echo htmlspecialchars($user['email']); ?>
          <i class="fas fa-edit edit-icon" onclick="openEditModal('email', '<?php echo htmlspecialchars($user['email']); ?>')" title="Edit Email"></i>
        </div>
      </div>
      
      <div class="detail-row">
        <div class="detail-label">Phone:</div>
        <div class="detail-value">
          <?php echo htmlspecialchars($user['phone']); ?>
          <i class="fas fa-edit edit-icon" onclick="openEditModal('phone', '<?php echo htmlspecialchars($user['phone']); ?>')" title="Edit Phone"></i>
        </div>
      </div>
      
      <div class="detail-row">
        <div class="detail-label">Gender:</div>
        <div class="detail-value">
          <?php echo htmlspecialchars($user['gender']); ?>
          <i class="fas fa-edit edit-icon" onclick="openEditModal('gender', '<?php echo htmlspecialchars($user['gender']); ?>')" title="Edit Gender"></i>
        </div>
      </div>
      
      <div class="detail-row">
        <div class="detail-label">Languages:</div>
        <div class="detail-value">
          <?php echo htmlspecialchars($user['language']); ?>
          <i class="fas fa-edit edit-icon" onclick="openEditModal('language', '<?php echo htmlspecialchars($user['language']); ?>')" title="Edit Languages"></i>
        </div>
      </div>






<!-- Add this after Languages section -->
<div class="detail-row">
    <div class="detail-label">State:</div>
    <div class="detail-value">
        <?php 
        // Fetch state name
        $state_id = $user['state_id'];
        $state_query = "SELECT state_name FROM states WHERE id = '$state_id'";
        $state_result = $conn->query($state_query);
        $state_name = $state_result->fetch_assoc()['state_name'] ?? 'Not set';
        echo  htmlspecialchars($state_name); 
        ?>
        <i class="fas fa-edit edit-icon" onclick="openLocationModal()" title="Edit State & City"></i>
    </div>
</div>

<div class="detail-row">
    <div class="detail-label">City:</div>
    <div class="detail-value">
        <?php 
        // Fetch city name
        $city_id = $user['city_id'];
        $city_query = "SELECT city_name FROM cities WHERE id = '$city_id'";
        $city_result = $conn->query($city_query);
        $city_name = $city_result->fetch_assoc()['city_name'] ?? 'Not set';
        echo  htmlspecialchars($city_name); 
        ?>
    </div>
</div>
















      
      <!-- CV Section -->
<div class="detail-row">
    <div class="detail-label">CV File:</div>
    <div class="detail-value">
        <?php 
        if (!empty($user['cv']) && file_exists($user['cv'])) {
            $file_path = $user['cv'];
            $original_name = basename($file_path);
            if (strpos($original_name, '_') !== false) {
                $original_name = substr($original_name, strpos($original_name, '_') + 1);
            }
            
            // Check if file is PDF
            $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            
            if ($file_extension === 'pdf') {
                // Show file name
                echo '<div style="margin-bottom: 10px;"><strong>File:</strong> ' . htmlspecialchars($original_name) . '</div>';
                
                // Embed PDF viewer below the label
                echo '<div class="cv-container">';
                echo '<embed src="' . htmlspecialchars($file_path) . '#toolbar=0&navpanes=0" type="application/pdf">';
                echo '</div>';
                
                // Download link and edit icon
                echo '<div style="margin-top: 10px; item-align: center">';
                echo '<a href="' . htmlspecialchars($file_path) . '" download class="download-link">Download PDF</a>';
                echo '<i class="fas fa-edit edit-icon" onclick="openCVEditModal()" title="Change CV" style="margin-left: 15px;"></i>';
                echo '</div>';
            } else {
                // For non-PDF files
                echo '<a href="download.php?id=' . $user['id'] . '" class="download-link">Download CV (' . htmlspecialchars($original_name) . ')</a>';
                echo '<i class="fas fa-edit edit-icon" onclick="openCVEditModal()" title="Change CV" style="margin-left: 15px;"></i>';
            }
        } else {
            echo '<span class="no-cv">No CV uploaded</span>';
            echo '<i class="fas fa-edit edit-icon" onclick="openCVEditModal()" title="Upload CV" style="margin-left: 15px;"></i>';
        }
        ?>
    </div>
</div>

<!-- Change Password Section -->
<div class="detail-row">
  <div class="detail-label">Change Password:</div>
  <div class="detail-value">
    <button class="btn btn-primary" onclick="openPasswordModal()">Change Password</button>
  </div>
</div>

<!-- Password Modal -->
<div id="passwordModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 class="modal-title">Change Password</h3>
      <span class="close" onclick="closePasswordModal()">&times;</span>
    </div>
    <form method="POST" action="update_password.php">
      <div class="form-group">
        <label for="new_password">New Password:</label>
        <input type="password" id="new_password" name="new_password" required minlength="6">
      </div>
      <div class="form-group">
        <label for="confirm_password">Confirm Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
      </div>
      <div style="text-align: right;">
        <button type="button" class="btn btn-secondary" onclick="closePasswordModal()">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Password</button>
      </div>
    </form>
  </div>
</div>


    <div class="back-link">
      <a href="logout.php" class="logout-btn">Logout</a>
    </div>
  </div>

  <!-- Edit Modal -->
  <div id="editModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title" id="modalTitle">Edit Field</h3>
        <span class="close" onclick="closeModal()">&times;</span>
      </div>
      <form id="editForm" method="POST" action="update_profile.php">
        <input type="hidden" id="fieldName" name="field_name">
        <div class="form-group">
          <label id="fieldLabel">Value:</label>
          <div id="fieldInputContainer">
            <!-- Dynamic input will be inserted here -->
          </div>
        </div>
        <div style="text-align: right;">
          <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
  <!-- CV Edit Modal -->
<div id="cvEditModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Update CV File</h3>
            <span class="close" onclick="closeCVModal()">&times;</span>
        </div>
        <form method="POST" action="profile.php" enctype="multipart/form-data">
            <input type="hidden" name="update_cv" value="true">
            <div class="form-group">
                <label for="new_cv">Select New CV File (PDF, DOC, DOCX):</label>
                <input type="file" id="new_cv" name="new_cv" accept=".pdf,.doc,.docx" required>
                <small style="color: #666;">Maximum file size: 5MB</small>
            </div>
            <div style="text-align: right;">
                <button type="button" class="btn btn-secondary" onclick="closeCVModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload New CV</button>
            </div>
        </form>
    </div>
</div>  



<!-- Location Edit Modal -->
<div id="locationModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Edit State & City</h3>
            <span class="close" onclick="closeLocationModal()">&times;</span>
        </div>
        <form method="POST" action="update_profile.php">
            <div class="form-group">
                <label for="state">State:</label>
                <select id="state" name="state" required onchange="loadCities(this.value)">
                    <option value="">Select State</option>
                    <?php
                    // Fetch only visible states
                    $state_options = "SELECT * FROM states WHERE status = 1 ORDER BY state_name";
                    $state_options_result = $conn->query($state_options);
                    
                    while ($state_opt = $state_options_result->fetch_assoc()) {
                        $selected = ($state_opt['id'] == $user['state_id']) ? 'selected' : '';
                        echo "<option value='{$state_opt['id']}' $selected>{$state_opt['state_name']}</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="city">City:</label>
                <select id="city" name="city" required>
                    <option value="">Select City</option>
                    <?php
                    // Fetch cities for current state
                    if ($user['state_id']) {
                        $city_options = "SELECT * FROM cities WHERE state_id = '{$user['state_id']}' ORDER BY city_name";
                        $city_options_result = $conn->query($city_options);
                        
                        while ($city_opt = $city_options_result->fetch_assoc()) {
                            $selected = ($city_opt['id'] == $user['city_id']) ? 'selected' : '';
                            echo "<option value='{$city_opt['id']}' $selected>{$city_opt['city_name']}</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            
            <div style="text-align: right;">
                <button type="button" class="btn btn-secondary" onclick="closeLocationModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>









  <script>
    function openEditModal(fieldName, currentValue) {
      const modal = document.getElementById('editModal');
      const modalTitle = document.getElementById('modalTitle');
      const fieldNameInput = document.getElementById('fieldName');
      const fieldInputContainer = document.getElementById('fieldInputContainer');
      
      // Clear previous input
      fieldInputContainer.innerHTML = '';
      
      const fieldLabels = {
        'name': 'Full Name',
        'email': 'Email Address', 
        'phone': 'Phone Number',
        'gender': 'Gender',
        'language': 'Languages'
      };
      
      modalTitle.textContent = 'Edit ' + fieldLabels[fieldName];
      fieldNameInput.value = fieldName;
      
      let inputField;
      
      switch(fieldName) {
        case 'gender':
          inputField = document.createElement('select');
          inputField.name = 'field_value';
          inputField.id = 'fieldValue';
          inputField.className = 'form-control';
          inputField.innerHTML = `
            <option value="Male" ${currentValue === 'Male' ? 'selected' : ''}>Male</option>
            <option value="Female" ${currentValue === 'Female' ? 'selected' : ''}>Female</option>
            <option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option>
          `;
          fieldInputContainer.appendChild(inputField);
          break;
          
        case 'language':
          const languages = ['English', 'Hindi', 'Bengali'];
          const currentLangs = currentValue.split(', ').filter(lang => lang.trim() !== '');
          
          languages.forEach(lang => {
            const isChecked = currentLangs.includes(lang);
            const label = document.createElement('label');
            label.style.display = 'block';
            label.style.margin = '5px 0';
            label.innerHTML = `
              <input type="checkbox" name="languages[]" value="${lang}" ${isChecked ? 'checked' : ''}>
              ${lang}
            `;
            fieldInputContainer.appendChild(label);
          });
          break;
          
        default:
          inputField = document.createElement('input');
          inputField.type = fieldName === 'email' ? 'email' : 
                           fieldName === 'phone' ? 'tel' : 'text';
          inputField.name = 'field_value';
          inputField.id = 'fieldValue';
          inputField.value = currentValue;
          inputField.className = 'form-control';
          inputField.required = true;
          
          if (fieldName === 'phone') {
            inputField.pattern = '[0-9]{10}';
            inputField.title = 'Please enter exactly 10 digits';
          }
          
          fieldInputContainer.appendChild(inputField);
      }
      
      modal.style.display = 'block';
    }
    
    function closeModal() {
      document.getElementById('editModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('editModal');
      if (event.target === modal) {
        closeModal();
      }
    }

    function openCVEditModal() {
    document.getElementById('cvEditModal').style.display = 'block';
}

function closeCVModal() {
    document.getElementById('cvEditModal').style.display = 'none';
}

function openPasswordModal() {
  document.getElementById('passwordModal').style.display = 'block';
}

function closePasswordModal() {
  document.getElementById('passwordModal').style.display = 'none';
}

function openLocationModal() {
    document.getElementById('locationModal').style.display = 'block';
}

function closeLocationModal() {
    document.getElementById('locationModal').style.display = 'none';
}

function loadCities(stateId) {
    var citySelect = document.getElementById('city');
    
    if (stateId) {
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'get_cities.php?state_id=' + stateId, true);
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

// Update the existing window.onclick function to handle location modal
window.onclick = function(event) {
    const modal = document.getElementById('editModal');
    const cvModal = document.getElementById('cvEditModal');
    const passwordModal = document.getElementById('passwordModal');
    const locationModal = document.getElementById('locationModal');
    
    if (event.target === modal) {
        closeModal();
    }
    if (event.target === cvModal) {
        closeCVModal();
    }
    if (event.target === passwordModal) {
        closePasswordModal();
    }
    if (event.target === locationModal) {
        closeLocationModal();
    }
}

  </script>
</body>
</html>

<?php $conn->close(); ?>