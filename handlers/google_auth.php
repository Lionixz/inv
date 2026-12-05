
<?php

session_start();

$client = require __DIR__ . '/../config/config.php';
$conn = require __DIR__ . '/../config/db.php';

/*
|--------------------------------------------------------------------------
| Redirect Helper
|--------------------------------------------------------------------------
*/

function redirectTo(string $url): never
{
    header("Location: $url");
    exit;
}

/*
|--------------------------------------------------------------------------
| Check Existing Authenticated Session
|--------------------------------------------------------------------------
*/

if (
    !empty($_SESSION['user_id']) &&
    !empty($_SESSION['session_token'])
) {
    $stmt = $conn->prepare(
        "SELECT role
         FROM users
         WHERE id = ? AND session_token = ?"
    );

    $stmt->bind_param(
        "is",
        $_SESSION['user_id'],
        $_SESSION['session_token']
    );

    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($row) {

        $destination = match ($row['role']) {
            'admin' => '../admin/dashboard.php',
            'user' => '../users/dashboard.php',
            'pending' => '../public/pending.php',
            default => '../public/index.php'
        };

        redirectTo($destination);
    }

    // Invalid session
    session_unset();
    session_destroy();
    session_start();
}

/*
|--------------------------------------------------------------------------
| Handle Google OAuth Errors
|--------------------------------------------------------------------------
*/

if (isset($_GET['error'])) {

    error_log(
        'Google OAuth Error: ' . $_GET['error']
    );

    redirectTo('../public/index.php?error=google_login_failed');
}

/*
|--------------------------------------------------------------------------
| Handle Google OAuth Callback
|--------------------------------------------------------------------------
*/

if (isset($_GET['code'])) {

    /*
    |--------------------------------------------------------------------------
    | Validate OAuth State
    |--------------------------------------------------------------------------
    */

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

        /*
        |--------------------------------------------------------------------------
        | Exchange Authorization Code
        |--------------------------------------------------------------------------
        */

        $token = $client->fetchAccessTokenWithAuthCode(
            $_GET['code']
        );

        if (!empty($token['error'])) {
            throw new RuntimeException(
                $token['error_description'] ?? $token['error']
            );
        }

        $client->setAccessToken($token);

        /*
        |--------------------------------------------------------------------------
        | Retrieve Google Account Information
        |--------------------------------------------------------------------------
        */

        $oauth = new Google\Service\Oauth2($client);

        $googleUser = $oauth->userinfo->get();

        $googleId = $googleUser->id;
        $name = trim($googleUser->name ?? '');
        $email = strtolower(trim($googleUser->email ?? ''));
        $picture = $googleUser->picture ?? null;

        $emailVerified = $googleUser->getVerifiedEmail();

        // Require verified Google email
        if (
            empty($googleId) ||
            empty($email) ||
            !$emailVerified
        ) {
            throw new RuntimeException(
                'Google account email is missing or not verified.'
            );
        }

        $now = date('Y-m-d H:i:s');

        /*
        |--------------------------------------------------------------------------
        | Start Database Transaction
        |--------------------------------------------------------------------------
        */

        $conn->begin_transaction();

        try {

            $userId = null;
            $role = null;
            $employee = null;
            $user = null;

            /*
            |--------------------------------------------------------------------------
            | STEP 1: Find Existing User by Google ID
            |--------------------------------------------------------------------------
            */

            $stmt = $conn->prepare(
                "SELECT id, role, email
                 FROM users
                 WHERE google_id = ?
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->bind_param("s", $googleId);

            $stmt->execute();

            $user = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            /*
            |--------------------------------------------------------------------------
            | STEP 2: Find Employee by Gmail
            |--------------------------------------------------------------------------
            |
            | Admin-created employee records are stored in employees.
            | Only active employees can automatically access the system.
            |
            */

            $stmt = $conn->prepare(
                "SELECT id, user_id, status
                 FROM employees
                 WHERE email = ?
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->bind_param("s", $email);

            $stmt->execute();

            $employee = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            // Prevent inactive employees from logging in
            if (
                $employee &&
                $employee['status'] !== 'active'
            ) {
                throw new RuntimeException(
                    'Your employee account is inactive. Contact the administrator.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | STEP 3: Existing Google Account
            |--------------------------------------------------------------------------
            */

            if ($user) {

                $userId = (int) $user['id'];
                $role = $user['role'];

                // Do not allow unknown roles
                if (!in_array(
                    $role,
                    ['admin', 'user', 'pending'],
                    true
                )) {
                    throw new RuntimeException(
                        'Invalid account role.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Automatically Approve Pre-Registered Employees
                |--------------------------------------------------------------------------
                |
                | Pending accounts become user accounts if their Gmail
                | matches an active employee registered by admin.
                |
                | Admin accounts are never downgraded.
                |
                */

                if ($employee && $role === 'pending') {
                    $role = 'user';
                }

                /*
                |--------------------------------------------------------------------------
                | Link Employee to User
                |--------------------------------------------------------------------------
                */

                if ($employee) {

                    $employeeUserId = $employee['user_id'];

                    if (
                        $employeeUserId !== null &&
                        (int) $employeeUserId !== $userId
                    ) {
                        throw new RuntimeException(
                            'This employee is already linked to another account.'
                        );
                    }

                    $stmt = $conn->prepare(
                        "UPDATE employees
                         SET user_id = ?
                         WHERE id = ?
                         AND (user_id IS NULL OR user_id = ?)"
                    );

                    $stmt->bind_param(
                        "iii",
                        $userId,
                        $employee['id'],
                        $userId
                    );

                    $stmt->execute();
                    $stmt->close();
                }

                /*
                |--------------------------------------------------------------------------
                | Update Existing User Information
                |--------------------------------------------------------------------------
                */

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET name = ?,
                         email = ?,
                         picture = ?,
                         role = ?,
                         last_seen = ?
                     WHERE id = ?"
                );

                $stmt->bind_param(
                    "sssssi",
                    $name,
                    $email,
                    $picture,
                    $role,
                    $now,
                    $userId
                );

                $stmt->execute();
                $stmt->close();
            } else {

                /*
                |--------------------------------------------------------------------------
                | STEP 4: No Google ID Found
                |--------------------------------------------------------------------------
                |
                | Check whether the Gmail already exists in users.
                | This supports accounts created before Google login.
                |
                */

                $stmt = $conn->prepare(
                    "SELECT id, google_id, role
                     FROM users
                     WHERE email = ?
                     LIMIT 1
                     FOR UPDATE"
                );

                $stmt->bind_param("s", $email);

                $stmt->execute();

                $existingEmail = $stmt->get_result()->fetch_assoc();

                $stmt->close();

                if ($existingEmail) {

                    /*
                    |--------------------------------------------------------------------------
                    | Existing Email Account
                    |--------------------------------------------------------------------------
                    */

                    if (
                        !empty($existingEmail['google_id']) &&
                        $existingEmail['google_id'] !== $googleId
                    ) {
                        throw new RuntimeException(
                            'This email is already linked to another Google account.'
                        );
                    }

                    $userId = (int) $existingEmail['id'];

                    $role = $existingEmail['role'];

                    if (!in_array(
                        $role,
                        ['admin', 'user', 'pending'],
                        true
                    )) {
                        throw new RuntimeException(
                            'Invalid account role.'
                        );
                    }

                    // Approve only pending accounts matching employees
                    if ($employee && $role === 'pending') {
                        $role = 'user';
                    }

                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET google_id = ?,
                             name = ?,
                             picture = ?,
                             role = ?,
                             last_seen = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "sssssi",
                        $googleId,
                        $name,
                        $picture,
                        $role,
                        $now,
                        $userId
                    );

                    $stmt->execute();
                    $stmt->close();
                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | STEP 5: Create New User
                    |--------------------------------------------------------------------------
                    |
                    | Active employee Gmail = user
                    | Unregistered Gmail = pending
                    |
                    */

                    $role = $employee ? 'user' : 'pending';

                    $stmt = $conn->prepare(
                        "INSERT INTO users
                         (
                             google_id,
                             name,
                             email,
                             picture,
                             role,
                             last_seen
                         )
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
                }

                /*
                |--------------------------------------------------------------------------
                | STEP 6: Connect Employee to User
                |--------------------------------------------------------------------------
                */

                if ($employee) {

                    if (
                        $employee['user_id'] !== null &&
                        (int) $employee['user_id'] !== $userId
                    ) {
                        throw new RuntimeException(
                            'Employee is already connected to another account.'
                        );
                    }

                    $stmt = $conn->prepare(
                        "UPDATE employees
                         SET user_id = ?
                         WHERE id = ?
                         AND (user_id IS NULL OR user_id = ?)"
                    );

                    $stmt->bind_param(
                        "iii",
                        $userId,
                        $employee['id'],
                        $userId
                    );

                    $stmt->execute();

                    if ($stmt->affected_rows === 0) {

                        // Verify that the existing link belongs to this user
                        $stmt->close();

                        $stmt = $conn->prepare(
                            "SELECT id
                             FROM employees
                             WHERE id = ? AND user_id = ?"
                        );

                        $stmt->bind_param(
                            "ii",
                            $employee['id'],
                            $userId
                        );

                        $stmt->execute();

                        $linked = $stmt->get_result()->fetch_assoc();

                        $stmt->close();

                        if (!$linked) {
                            throw new RuntimeException(
                                'Unable to link employee account.'
                            );
                        }
                    } else {
                        $stmt->close();
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | STEP 7: Generate Secure Session Token
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | Commit Database Changes
            |--------------------------------------------------------------------------
            */

            $conn->commit();

            /*
            |--------------------------------------------------------------------------
            | STEP 8: Regenerate PHP Session
            |--------------------------------------------------------------------------
            */

            session_regenerate_id(true);

            $_SESSION['user_id'] = $userId;
            $_SESSION['google_id'] = $googleId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_picture'] = $picture;
            $_SESSION['session_token'] = $sessionToken;
            $_SESSION['role'] = $role;

            /*
            |--------------------------------------------------------------------------
            | STEP 9: Redirect According to Role
            |--------------------------------------------------------------------------
            */

            $destination = match ($role) {
                'admin' => '../admin/dashboard.php',
                'user' => '../users/dashboard.php',
                'pending' => '../public/pending.php',
                default => '../public/index.php'
            };

            redirectTo($destination);
        } catch (Throwable $e) {

            // Roll back incomplete database operations
            $conn->rollback();

            throw $e;
        }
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

/*
|--------------------------------------------------------------------------
| Start Google OAuth Login
|--------------------------------------------------------------------------
*/

if (!isset($_GET['code'])) {

    // Generate CSRF protection state
    $state = bin2hex(random_bytes(32));

    $_SESSION['oauth_state'] = $state;

    $client->setState($state);

    // Redirect to Google login
    redirectTo($client->createAuthUrl());
}
