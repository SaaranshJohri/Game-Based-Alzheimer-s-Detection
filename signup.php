<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Signup - Alzheimer Detection</title>
  <link rel="stylesheet" href="auth.css"> <!-- same CSS file -->
</head>
<body>
  <!-- Particle background -->
  <div id="particles-js"></div>

  <!-- Signup Form -->
  <div class="form-container">
    <h2>Sign Up</h2>
    <form action="index.php" method="POST">
      <input type="hidden" name="action" value="signup">

      <!-- IMPORTANT: keep username (for session) -->
      <input type="text" name="username" placeholder="Username" required>
      
      <!-- Email can still be stored later in DB if needed -->
      <input type="email" name="email" placeholder="Email" required>
      
      <input type="password" name="password" placeholder="Password" required>
      
      <!-- Keep submit name so index.php knows it’s signup -->
      <button type="submit" name="signup">Signup</button>
    </form>
    <p>Already have an account? <a href="login.php">Login</a></p>
  </div>

  <!-- particles.js script -->
  <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
  <script src="particles-config.js"></script>
</body>
</html>
