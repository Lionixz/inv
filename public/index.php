<?php
session_start();
$client = require __DIR__ . '/../config/config.php';
// Redirect authenticated users to their dashboard
if (isset($_SESSION['user_id'], $_SESSION['session_token'])) {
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
    if ($user) {
        $destination = $user['role'] === 'admin'
            ? '../admin/index.php'
            : '../users/index.php';
        header("Location: $destination");
        exit;
    }
    $stmt->close();
    session_unset();
    session_destroy();
    session_start();
}
$loginUrl = '/inv/handlers/google_auth.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Student Account</title>
    <link rel="icon" href="images/system/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="css/login.css">
</head>

<body>
    <div class="login-container">
        <div class="right-side">
            <div class="login-form">
                <h2>Register Student Account</h2>
                <a
                    id="googleLoginBtn"
                    href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="btn-google">
                    Login with Google
                </a>
                <div class="info-text">
                    Please login using your Google account
                    to access your student portal.
                </div>
                <?php if (isset($_GET['error'])): ?>
                    <p class="error-message">
                        <?php
                        echo htmlspecialchars(
                            $_GET['error'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="js/login.index.js"></script>

</body>

</html>