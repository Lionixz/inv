<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if missing
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate project Department ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: settings.php?error=invalid_id");
    exit;
}

$error = '';
$department = '';

// Fetch existing project Department
$stmt = $conn->prepare("
    SELECT department_name
    FROM departments
    WHERE department_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$departments = $result->fetch_assoc();

$stmt->close();

if (!$departments) {
    header("Location: settings.php?error=site_not_found");
    exit;
}

// Set existing department name
$department = $departments['department_name'];

// Process update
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

        $department = trim($_POST['department'] ?? '');

        if ($department === '') {
            $error = 'Department name is required.';
        } else {

            $stmt = $conn->prepare("
                UPDATE departments
                SET department_name = ?
                WHERE department_id = ?
            ");

            $stmt->bind_param("si", $department, $id);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: settings.php?success=project_department_updated");
                exit;
            } else {

                $error = $stmt->errno === 1062
                    ? 'This project department already exists.'
                    : 'Unable to update project department.';

                $stmt->close();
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

    <title>Update Project Site</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Update Project Site</h2>
                <p>Update the information of an existing project site.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">
                    <label for="site_name">Site Name</label>

                    <input
                        type="text"
                        id="site_name"
                        name="department"
                        maxlength="100"
                        value="<?= htmlspecialchars($department) ?>"
                        placeholder="Enter department name"
                        required>
                </div>

                <button type="submit" class="btn-add">
                    Update Project Department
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