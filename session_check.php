<?php
session_start();
header('Content-Type: application/json');

// Example: users set $_SESSION['user_id'] (or 'username') on successful login
echo json_encode([
    'loggedIn' => isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])
]);
