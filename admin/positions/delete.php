<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
    ) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $position_id = filter_input(INPUT_POST, 'position_id', FILTER_VALIDATE_INT);

        if (!$position_id || $position_id <= 0) {
            $error = 'Invalid position selected.';
        } else {

            $stmt = $conn->prepare("
                DELETE FROM positions
                WHERE position_id = ?
            ");

            if ($stmt) {

                $stmt->bind_param("i", $position_id);

                if ($stmt->execute()) {

                    if ($stmt->affected_rows > 0) {

                        $stmt->close();

                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        header("Location: " . BASE_URL . "admin/settings.php?tab=positions&success=position_deleted");
                        exit;
                    } else {
                        $error = 'Position not found.';
                    }
                } else {
                    // Handle foreign key constraint
                    if ($stmt->errno === 1451) {
                        $error = 'Unable to delete position because it is currently assigned to an employee.';
                    } else {
                        $error = 'Unable to delete position.';
                    }
                }

                $stmt->close();
            } else {
                $error = 'Database query failed.';
            }
        }
    }
}

// Redirect if accessed directly without POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "admin/settings.php?tab=positions");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Position</title>

    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Delete Position</h2>
                <p>Delete an employee position from your organization.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>admin/settings.php?tab=positions" class="btn-cancel">
                Back to Positions
            </a>

        </div>
    </main>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

</body>

</html>