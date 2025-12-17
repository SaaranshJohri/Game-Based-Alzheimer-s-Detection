<?php
session_start();
include('auth.php'); 

// Database connection (update with your credentials)
$host = "localhost";
$user = "root";      // your DB username
$pass = "";          // your DB password
$db   = "alzheimers_db"; // your DB name
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle signup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($email) && !empty($password)) {
        // hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // insert into users table
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $hashedPassword);

        if ($stmt->execute()) {
            $_SESSION['username'] = $username; // auto login after signup
        } else {
            echo "<script>alert('Signup failed. User may already exist.');</script>";
        }
        $stmt->close();
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username    = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($dbUsername, $dbPassword);
            $stmt->fetch();

            if (password_verify($password, $dbPassword)) {
                $_SESSION['username'] = $dbUsername;
            } else {
                echo "<script>alert('Invalid password.');</script>";
            }
        } else {
            echo "<script>alert('No user found with this username.');</script>";
        }
        $stmt->close();
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Alzheimer's Detection Platform</title>
  <link rel="stylesheet" href="index.css">
</head>
<body>
  <!-- Particles background -->
  <div id="particles-js"></div>

  <!-- Navbar -->
  <nav class="navbar">
    <h1>Alzheimer’s Cognitive Assessment</h1>
    <ul>
      <li><a href="index.php">Home</a></li>

      <?php if (isset($_SESSION['username'])): ?>
        <li class="welcome"><a href="#">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> 👋</a></li>
        <li><a href="index.php?logout=true">Logout</a></li>
      <?php else: ?>
        <li><a href="login.php">Login</a></li>
        <li><a href="signup.php">Signup</a></li>
      <?php endif; ?>
    </ul>
  </nav>

  <!-- Hero -->
  <section class="hero">
    <h2>Early Detection is Key</h2>
    <p>
      Our platform provides the <strong>Mini-Mental State Examination (MMSE)</strong> and
      engaging cognitive games to assess cognitive decline. The results help in identifying
      potential symptoms of Alzheimer’s early on.
    </p>
    <button onclick="window.location.href='test.html'">Take Alzheimer’s Test</button>
  </section>

  <!-- Info sections -->
  <div class="section">
    <h3>What is Alzheimer’s?</h3>
    <p>
      Alzheimer’s disease is a progressive neurodegenerative disorder that primarily affects memory, thinking, and behavior. Early detection of Alzheimer’s is crucial for timely intervention and management, as symptoms often develop gradually and may go unnoticed in the initial stages. This project aims to provide a non-invasive, engaging, and data-driven method to assess cognitive decline through game-based evaluations. By analyzing response times, accuracy, and memory performance collected from simple interactive games, the system can help identify early cognitive impairments associated with Alzheimer’s. The approach emphasizes accessibility and user engagement while supporting future integration with machine learning techniques for more precise detection and monitoring of disease progression.
    </p>
  </div>

  <div class="section">
    <h3>Why Early Detection?</h3>
    <p>
      Early detection of Alzheimer’s disease is vital because it allows timely medical intervention and lifestyle adjustments that can slow the progression of symptoms. Identifying the disease in its initial stages gives patients and families more time to plan for future care, make informed financial and legal decisions, and participate in clinical trials that may offer new treatment options. Moreover, early diagnosis helps doctors manage symptoms more effectively through medication, cognitive therapy, and behavioral support, improving the patient’s quality of life. Detecting Alzheimer’s early also aids in distinguishing it from other reversible causes of memory loss, ensuring accurate and personalized care.
    </p>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
  <script src="particles-config.js"></script>
  <script src="index.js"></script>
</body>
</html>
