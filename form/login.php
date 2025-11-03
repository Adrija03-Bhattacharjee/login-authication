
<?php
session_start();

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // User is already logged in - redirect to profile
    header("Location: profile.php");
    exit; // Stop executing the rest of login.php
}
?>

<!-- Your normal login form HTML below -->





<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f0f0f0;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }

    .container {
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

    input {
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

    .register-link {
      text-align: center;
      margin-top: 15px;
    }

    .register-link a {
      color: #007bff;
      text-decoration: none;
    }

    .register-link a:hover {
      text-decoration: underline;
    }

    .message {
      text-align: center;
      padding: 10px;
      margin-bottom: 15px;
      border-radius: 5px;
    }

    .error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    .success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Login</h2>

    <?php
    if (isset($_GET['message'])) {
      $message = htmlspecialchars($_GET['message']);
      $type = isset($_GET['type']) ? $_GET['type'] : 'success';
      echo "<div class='message $type'>$message</div>";
    }
    ?>

    <form action="login_check.php" method="POST">
      <label for="EmpID">Employee ID:</label>
      <input type="text" id="EmpID" name="EmpID" required>

      <label for="password">Password:</label>
      <input type="password" id="password" name="password" required>

      <input type="submit" value="Login">

      <div class="register-link">
        <p>Don't have an account? <a href="index.php">Register here</a></p>
      </div>
    </form>
  </div>
</body>
</html>