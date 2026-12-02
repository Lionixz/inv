<?php
session_start();

$client = require __DIR__ . '/../config/config.php';

// Check whether the user is already logged in
if (!empty($_SESSION['user_id']) && !empty($_SESSION['session_token'])) {

    $conn = require __DIR__ . '/../config/db.php';

    $stmt = $conn->prepare(
        "SELECT role FROM users
         WHERE id = ? AND session_token = ?"
    );

    $stmt->bind_param(
        "is",
        $_SESSION['user_id'],
        $_SESSION['session_token']
    );

    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {

        // Keep the existing session!
        $destination = match ($user['role']) {
            'admin' => '/inv/admin/dashboard.php',
            'user' => '/inv/users/dashboard.php',
            'pending' => '/inv/public/pending.php',
            default => null
        };

        if ($destination !== null) {
            header("Location: $destination");
            exit;
        }
    } else {

        // Only destroy the session if authentication is invalid
        session_unset();
        session_destroy();
        session_start();
    }
}

$loginUrl = '/inv/handlers/google_auth.php';
?>


<!DOCTYPE html>
<html lang="en">


<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Employee & Inventory Management</title>

    <!-- Favicon -->
    <link rel="icon" href="/inv/public/images/system/favicon.ico" type="image/x-icon">

    <!-- CSS -->
    <link rel="stylesheet" href="/inv/public/css/login.css">
</head>

<body>
    <div class="login-container">
        <div class="right-side">
            <div class="login-form">

                <div class="system-brand">
                    <h1>IMS</h1>
                </div>

                <h2>Welcome Back</h2>

                <div class="system-description">
                    Employee & Inventory Management System
                </div>

                <a
                    id="googleLoginBtn"
                    href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="btn-google">
                    Login with Google
                </a>

                <div class="info-text">
                    Sign in with your authorized Google account.
                </div>

                <?php if (isset($_GET['error'])): ?>
                    <p class="error-message">
                        <?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="js/login.index.js"></script>
</body>

</html>