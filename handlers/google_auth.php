
<?php
session_start();
$client = require __DIR__ . '/../config/config.php';
$conn = require __DIR__ . '/../config/db.php';
// Redirect helper
function redirectTo(string $url): never
{
    header("Location: $url");
    exit;
}

// Check existing authenticated session
if (isset($_SESSION['user_id'], $_SESSION['session_token'])) {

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

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();

    if ($row) {

        // Redirect according to existing account role
        $destination = match ($row['role']) {
            'admin' => '../admin/dashboard.php',
            'user' => '../users/dashboard.php',
            'pending' => '../public/pending.php',
            default => '../public/index.php'
        };

        redirectTo($destination);
    }

    // Invalid session: clear PHP session
    session_unset();
    session_destroy();
    session_start();
}

// Handle Google OAuth callback
if (isset($_GET['code'])) {

    // Validate OAuth state
    $receivedState = $_GET['state'] ?? '';
    $storedState = $_SESSION['oauth_state'] ?? '';

    if (
        empty($receivedState) ||
        empty($storedState) ||
        !hash_equals($storedState, $receivedState)
    ) {
        unset($_SESSION['oauth_state']);

        error_log('Google OAuth: Invalid state parameter.');

        redirectTo('../public/index.php?error=invalid_state');
    }

    unset($_SESSION['oauth_state']);

    try {

        // Exchange authorization code for access token
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

        if (!empty($token['error'])) {
            throw new RuntimeException(
                $token['error_description'] ?? $token['error']
            );
        }

        $client->setAccessToken($token);

        // Retrieve Google account information
        $oauth = new Google\Service\Oauth2($client);
        $googleUser = $oauth->userinfo->get();

        $googleId = $googleUser->id;
        $name = $googleUser->name;
        $email = $googleUser->email;
        $picture = $googleUser->picture;

        if (empty($googleId) || empty($email)) {
            throw new RuntimeException(
                'Google account information is incomplete.'
            );
        }

        $now = date('Y-m-d H:i:s');

        // Find existing account by Google ID
        $stmt = $conn->prepare(
            "SELECT id, role FROM users WHERE google_id = ?"
        );

        $stmt->bind_param("s", $googleId);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        if (!$user) {

            // Create new account with pending approval
            $role = 'pending';

            $stmt = $conn->prepare(
                "INSERT INTO users
                (google_id, name, email, picture, role, last_seen)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $googleId,
                $name,
                $email,
                $picture,
                $role,
                $now
            );

            $stmt->execute();

            $userId = $conn->insert_id;

            $stmt->close();
        } else {

            // Update existing account without changing its role
            $userId = (int) $user['id'];
            $role = $user['role'];

            $stmt = $conn->prepare(
                "UPDATE users
                 SET name = ?, email = ?, picture = ?, last_seen = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "ssssi",
                $name,
                $email,
                $picture,
                $now,
                $userId
            );

            $stmt->execute();
            $stmt->close();
        }

        // Regenerate secure PHP session
        session_regenerate_id(true);

        // Generate a new secure session token
        $sessionToken = bin2hex(random_bytes(32));

        $stmt = $conn->prepare(
            "UPDATE users
             SET session_token = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "si",
            $sessionToken,
            $userId
        );

        $stmt->execute();
        $stmt->close();

        // Store authenticated user information
        $_SESSION['user_id'] = $userId;
        $_SESSION['google_id'] = $googleId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_picture'] = $picture;
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['role'] = $role;

        // Redirect according to account role
        $destination = match ($role) {
            'admin' => '../admin/dashboard.php',
            'user' => '../users/dashboard.php',
            'pending' => '../public/pending.php',
            default => '../public/index.php'
        };

        redirectTo($destination);
    } catch (Throwable $e) {

        error_log(
            'Google Authentication Error: ' . $e->getMessage()
        );

        unset($_SESSION['oauth_state']);

        redirectTo(
            '../public/index.php?error=authentication_failed'
        );
    }
}

// Start Google OAuth login
if (!isset($_GET['code'])) {

    // Generate CSRF protection state
    $state = bin2hex(random_bytes(32));

    $_SESSION['oauth_state'] = $state;

    $client->setState($state);

    // Redirect user to Google
    redirectTo($client->createAuthUrl());
}
