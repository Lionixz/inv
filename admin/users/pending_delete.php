<?php
require_once __DIR__ . '/../../middleware/checkSession.php';

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'admin/users/pending.php');
    exit;
}

// Validate CSRF token
if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    die('Invalid CSRF token.');
}

// Validate user ID
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id || $user_id <= 0) {
    header('Location: ' . BASE_URL . 'admin/users/pending.php?error=invalid_id');
    exit;
}

// Get admin Google ID
$admin_google_id = $_SESSION['google_id'] ?? null;

if (empty($admin_google_id)) {
    die('Admin Google ID not found in session.');
}

// Verify admin account
$admin_stmt = $conn->prepare("
    SELECT id
    FROM users
    WHERE google_id = ?
      AND role = 'admin'
      AND deleted_at IS NULL
");

if (!$admin_stmt) {
    die('Admin query preparation failed: ' . $conn->error);
}

$admin_stmt->bind_param("s", $admin_google_id);
$admin_stmt->execute();

$admin = $admin_stmt->get_result()->fetch_assoc();
$admin_stmt->close();

if (!$admin) {
    die('Unauthorized access.');
}

// Permanently delete pending account
$delete_stmt = $conn->prepare("
    DELETE FROM users
    WHERE id = ?
      AND role = 'pending'
      AND deleted_at IS NULL
      AND deleted_by IS NULL
");

if (!$delete_stmt) {
    die('Delete query preparation failed: ' . $conn->error);
}

$delete_stmt->bind_param("i", $user_id);

if (!$delete_stmt->execute()) {
    die('Permanent deletion failed: ' . $delete_stmt->error);
}

$deleted = $delete_stmt->affected_rows;
$delete_stmt->close();

if ($deleted > 0) {
    header('Location: ' . BASE_URL . 'admin/users/pending.php?success=deleted');
    exit;
}

header('Location: ' . BASE_URL . 'admin/users/pending.php?error=delete_failed');
exit;
