
<?php

session_start();

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

$conn = require __DIR__ . '/../config/db.php';

if (!empty($_SESSION['user_id'])) {

    $userId = (int) $_SESSION['user_id'];

    $stmt = $conn->prepare(
        "UPDATE users
         SET session_token = NULL, last_seen = NOW()
         WHERE id = ?"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}

// Destroy current session
$_SESSION = [];

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();
// Return to login page
header("Location: ../public/index.php");
exit;
