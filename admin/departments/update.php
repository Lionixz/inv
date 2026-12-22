<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';

// Get department ID from URL
$department_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$department_id || $department_id <= 0) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=invalid_department");
    exit;
}

// Fetch department information
$stmt = $conn->prepare("
    SELECT department_id, department_name
    FROM departments
    WHERE department_id = ?
");

$stmt->bind_param("i", $department_id);
$stmt->execute();

$result = $stmt->get_result();
$department = $result->fetch_assoc();

$stmt->close();

if (!$department) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=department_not_found");
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$department_name = $department['department_name'];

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

            // Check if department name already exists
            $check = $conn->prepare("
                SELECT department_id
                FROM departments
                WHERE department_name = ?
                AND department_id != ?
            ");

            if ($check) {
                $check->bind_param("si", $department_name, $department_id);
                $check->execute();
                $check->store_result();

                $department_exists = $check->num_rows > 0;
                $check->close();

                if ($department_exists) {
                    $error = 'Department name already exists.';
                } else {

                    $stmt = $conn->prepare("
                        UPDATE departments
                        SET department_name = ?
                        WHERE department_id = ?
                    ");

                    if ($stmt) {

                        $stmt->bind_param(
                            "si",
                            $department_name,
                            $department_id
                        );

                        if ($stmt->execute()) {

                            $stmt->close();

                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                            header("Location: " . BASE_URL . "admin/settings.php?tab=departments&success=department_updated");
                            exit;
                        }

                        $error = 'Unable to update department.';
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
    <title>Update Department</title>

    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
    <main>
        <div class="container">

            <div class="page-header">
                <h2>Update Department</h2>
                <p>Update the department information.</p>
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
                    Update Department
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