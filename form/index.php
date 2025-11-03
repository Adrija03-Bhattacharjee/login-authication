<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registration Form</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f0f0f0;
      display: flex;
      justify-content: center;
      align-items: baseline;
      height: 100vh;
      margin: 0;
    }

    form {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      width: 400px;
    }

    h2 {
      text-align: center;
      margin-bottom: 20px;
      color: #333;
    }

    label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
      color: #555;
    }

    input, select {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      box-sizing: border-box;
    }

    input[type="submit"] {
      background: #007bff;
      color: white;
      font-weight: bold;
      cursor: pointer;
      border: none;
      padding: 12px;
      transition: background 0.3s;
      width: 100%;
    }

    input[type="submit"]:hover {
      background: #0056b3;
    }

    .radio-group, .checkbox-group {
      display: flex;
      gap: 15px;
      margin-bottom: 15px;
      flex-wrap: wrap;
    }

    .radio-group label, .checkbox-group label {
      display: flex;
      align-items: center;
      gap: 5px;
      font-weight: normal;
    }

    .message {
      text-align: center;
      padding: 10px;
      margin-bottom: 15px;
      border-radius: 5px;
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
  </style>
</head>
<body>
  <form action="submit.php" method="POST" enctype="multipart/form-data">
    <h2>Registration Form</h2>

    <?php
    if (isset($_GET['message'])) {
      $message = htmlspecialchars($_GET['message']);
      $type = isset($_GET['type']) ? $_GET['type'] : 'success';
      echo "<div class='message $type'>$message</div>";
    }
    ?>

    <label for="fname">First Name:</label>
    <input type="text" id="fname" name="fname" required>

    <label for="lname">Last Name:</label>
    <input type="text" id="lname" name="lname" required>

    <label for="email">Email:</label>
    <input type="email" id="email" name="email" pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$" title="Please enter a valid email address (e.g., user@example.com)" required>

    <label for="phone">Phone Number (10 digits):</label>
    <input type="tel" id="phone" name="phone" pattern="[0-9]{10}" title="Please enter exactly 10 digits" required>

    <!-- State and City Dropdowns -->
    <label for="state">State:</label>
    <select id="state" name="state" required>
        <option value="">Select State</option>
        <?php
        // Include database connection
        include('db.php');
        
        // Fetch only visible states (status = 1)
        $state_query = "SELECT * FROM states WHERE status = 1 ORDER BY state_name";
        $state_result = $conn->query($state_query);
        
        while ($state = $state_result->fetch_assoc()) {
            echo "<option value='{$state['id']}'>{$state['state_name']}</option>";
        }
        ?>
    </select>

    <label for="city">City:</label>
    <select id="city" name="city" required>
        <option value="">Select State First</option>
    </select>

    <label>Gender:</label>
    <div class="radio-group">
      <label><input type="radio" name="gender" value="Male" required> Male</label>
      <label><input type="radio" name="gender" value="Female"> Female</label>
      <label><input type="radio" name="gender" value="Other"> Other</label>
    </div>

    <label>Language:</label>
    <div class="checkbox-group">
      <label><input type="checkbox" name="language[]" value="English"> English</label>
      <label><input type="checkbox" name="language[]" value="Hindi"> Hindi</label>
      <label><input type="checkbox" name="language[]" value="Bengali"> Bengali</label>
    </div>

    <label for="cv">Upload CV (PDF, DOC, DOCX):</label>
    <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" required>

    <label for="password">Password:</label>
    <input type="password" id="password" name="password" required>

    <label for="confirm_password">Confirm Password:</label>
    <input type="password" id="confirm_password" name="confirm_password" required>

    <input type="submit" value="Register">

    <div style="text-align: center; margin-top: 15px;">
      <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
  </form>

  <script>
    // AJAX for dynamic city loading
    document.getElementById('state').addEventListener('change', function() {
        var stateId = this.value;
        var citySelect = document.getElementById('city');
        
        if (stateId) {
            // Clear existing options
            citySelect.innerHTML = '<option value="">Loading cities...</option>';
            
            // Fetch cities for selected state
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
    });
  </script>

</body>
</html>