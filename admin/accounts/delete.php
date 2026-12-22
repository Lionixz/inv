
<?php
require_once __DIR__ . '/../../middleware/checkSession.php';

// Only Accept POST Requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'admin/accounts/pending.php');
    exit;
}

// Validate CSRF Token
if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) die('Invalid CSRF token.');

// Validate User ID
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
if (!$user_id || $user_id <= 0) die('Invalid user ID.');

// Permanently Delete Pending User
$stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'pending'");
if (!$stmt) die('Query preparation failed: ' . $conn->error);

$stmt->bind_param("i", $user_id);
if (!$stmt->execute()) die('Deletion failed: ' . $stmt->error);

$deleted = $stmt->affected_rows > 0;
$stmt->close();

// Redirect
if ($deleted) {
    header('Location: ' . BASE_URL . 'admin/accounts/list.php?success=deleted');
    exit;
}

header('Location: ' . BASE_URL . 'admin/accounts/pending.php?error=not_found');
exit;
?>
