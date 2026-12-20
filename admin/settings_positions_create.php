<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$position = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        // Get position name
        $position = trim($_POST['position'] ?? '');

        if ($position === '') {

            $error = 'Position name is required.';
        } else {

            // Insert position into database
            $stmt = $conn->prepare("
                INSERT INTO positions (position_name)
                VALUES (?)
            ");

            if (!$stmt) {

                $error = 'Unable to prepare position insertion.';
            } else {

                $stmt->bind_param("s", $position);

                if ($stmt->execute()) {

                    $stmt->close();

                    // Success notification
                    $_SESSION['notification'] = [
                        'type' => 'success',
                        'message' => 'Position successfully added!'
                    ];

                    header("Location: settings.php");
                    exit;
                } else {

                    if ($stmt->errno === 1062) {
                        $error = 'This position already exists.';
                    } else {
                        $error = 'Unable to add position.';
                    }

                    $stmt->close();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Position</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Add Position</h2>
                <p>Create a new position for your organization.</p>
            </div>

            <!-- Error Message -->
            <?php if ($error !== ''): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <!-- Add Position Form -->
            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">

                    <label for="position">Position</label>

                    <input
                        type="text"
                        id="position"
                        name="position"
                        maxlength="100"
                        value="<?= htmlspecialchars($position) ?>"
                        placeholder="Enter position name"
                        required>

                </div>

                <button type="submit" class="btn-add">
                    Save Position
                </button>

                <a href="settings.php" class="btn-cancel">
                    Cancel
                </a>

            </form>

        </div>
    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>