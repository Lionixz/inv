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
$department_name = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
    ) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $department_name = trim($_POST['department_name'] ?? '');

        // Validate required fields
        if ($department_name === '') {
            $error = 'Please complete all required fields.';
        } elseif (strlen($department_name) > 100) {
            $error = 'Department name exceeds the allowed length.';
        } else {

            // Check if department already exists
            $check = $conn->prepare("
                SELECT department_id
                FROM departments
                WHERE department_name = ?
            ");

            if ($check) {
                $check->bind_param("s", $department_name);
                $check->execute();
                $check->store_result();

                $department_exists = $check->num_rows > 0;
                $check->close();

                if ($department_exists) {
                    $error = 'Department name already exists.';
                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO departments (
                            department_name
                        )
                        VALUES (?)
                    ");

                    if ($stmt) {

                        $stmt->bind_param(
                            "s",
                            $department_name
                        );

                        if ($stmt->execute()) {

                            $stmt->close();

                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                            header("Location: " . BASE_URL . "admin/settings.php?tab=departments&success=department_added");
                            exit;
                        }

                        $error = 'Unable to add department.';
                        $stmt->close();
                    } else {
                        $error = 'Database query failed.';
                    }
                }
            } else {
                $error = 'Database query failed.';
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
    <title>Add Department</title>

    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
    <main>
        <div class="container">

            <div class="page-header">
                <h2>Add Department</h2>
                <p>Create a new department for your organization.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="department_name">Department Name</label>
                    <input
                        type="text"
                        id="department_name"
                        name="department_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($department_name, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter department name"
                        required>
                </div>

                <button type="submit" class="btn-add">
                    Save Department
                </button>

                <a href="<?= BASE_URL ?>admin/settings.php?tab=departments" class="btn-cancel">
                    Cancel
                </a>

            </form>

        </div>
    </main>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

</body>

</html>