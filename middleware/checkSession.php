
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$client = require __DIR__ . '/../config/config.php';
$conn = require __DIR__ . '/../config/db.php';

// Check required session values
if (
    empty($_SESSION['user_id']) ||
    empty($_SESSION['session_token'])
) {
    header("Location: ../public/index.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$sessionToken = $_SESSION['session_token'];

// Verify session against database
$stmt = $conn->prepare(
    "SELECT id, google_id, name, email, picture, role
     FROM users
     WHERE id = ? AND session_token = ?"
);

$stmt->bind_param("is", $userId, $sessionToken);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$user) {

    session_unset();
    session_destroy();

    header("Location: ../public/index.php");
    exit;
}

// Refresh session information
$_SESSION['google_id'] = $user['google_id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_picture'] = $user['picture'];
$_SESSION['role'] = $user['role'];
