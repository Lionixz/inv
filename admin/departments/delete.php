
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments");
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=invalid_request");
    exit;
}

// Get department ID
$department_id = filter_var(
    $_POST['department_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$department_id || $department_id <= 0) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=invalid_department");
    exit;
}

// Check if department exists
$check = $conn->prepare("
    SELECT department_id
    FROM departments
    WHERE department_id = ?
");

if (!$check) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=database_error");
    exit;
}

$check->bind_param("i", $department_id);
$check->execute();
$check->store_result();

$department_exists = $check->num_rows > 0;
$check->close();

if (!$department_exists) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=department_not_found");
    exit;
}

// Delete department
$stmt = $conn->prepare("
    DELETE FROM departments
    WHERE department_id = ?
");

if (!$stmt) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=database_error");
    exit;
}

$stmt->bind_param("i", $department_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        $stmt->close();

        // Regenerate CSRF token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header("Location: " . BASE_URL . "admin/settings.php?tab=departments&success=department_deleted");
        exit;
    }

    $stmt->close();

    header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=department_not_found");
    exit;
}

$stmt->close();

header("Location: " . BASE_URL . "admin/settings.php?tab=departments&error=delete_failed");
exit;
