<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Alzheimer Detection</title>
  <link rel="stylesheet" href="auth.css"> <!-- make sure path is correct -->
</head>
<body>
  <!-- Particle background -->
  <div id="particles-js"></div>

  <!-- Login Form -->
  <div class="form-container">
    <h2>Login</h2>
    <form action="index.php" method="POST">
      <!-- Hidden action (optional but safe) -->
      <input type="hidden" name="action" value="login">

      <!-- IMPORTANT: change 'email' to 'username' -->
      <input type="text" name="username" placeholder="Username" required>
      <input type="password" name="password" placeholder="Password" required>

      <!-- Keep this to trigger session in index.php -->
      <button type="submit" name="login">Login</button>
    </form>
    <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
  </div>

  <!-- particles.js script -->
  <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
  <script src="particles-config.js"></script>
</body>
</html>
