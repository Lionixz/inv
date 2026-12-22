<?php

session_start();

$conn = require __DIR__ . '/../config/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'], $_SESSION['session_token'])) {
    header('Location: index.php');
    exit;
}

// Verify session and retrieve account information
$stmt = $conn->prepare(
    "SELECT role, approved_at, approved_by
     FROM users
     WHERE id = ? AND session_token = ?"
);

$stmt->bind_param(
    "is",
    $_SESSION['user_id'],
    $_SESSION['session_token']
);

$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

// Invalid session
if (!$user) {
    session_unset();
    session_destroy();

    header('Location: ../public/index.php');
    exit;
}

// Redirect approved user accounts
if ($user['role'] === 'user') {
    header('Location: ../users/dashboard.php');
    exit;
}

// Redirect admin accounts
if ($user['role'] === 'admin') {
    header('Location: ../admin/dashboard.php');
    exit;
}

// Only pending accounts can access this page
if ($user['role'] !== 'pending') {
    header('Location: ../public/index.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Account Pending Approval</title>

    <link rel="icon"
        href="../images/system/favicon.ico"
        type="image/x-icon">

    <link rel="stylesheet" href="css/pending.css">
</head>

<body>

    <div class="pending-container">

        <div class="icon">
            &#9203;
        </div>

        <h1>Account Pending Approval</h1>

        <div class="status">
            Awaiting Approval
        </div>

        <p class="message">
            Thank you for registering!

            Your account has been successfully created and is
            currently awaiting administrator approval.
        </p>

        <div class="notice">
            <strong>What's next?</strong><br>

            An administrator will review your account.
            Once your account has been approved, you will
            be able to access the system.

            Please check back later.
        </div>

        <a href="../handlers/logout.php" class="logout-btn">
            Sign Out
        </a>

        <div class="footer">
            &copy; <?php echo date('Y'); ?> All Rights Reserved.
        </div>

    </div>

</body>

</html>