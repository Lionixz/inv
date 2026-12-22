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

// Get Approving Administrator's Employee Information
$admin_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT a.last_name, a.first_name, a.surname
    FROM users u
    INNER JOIN accounts a ON a.user_id = u.id
    WHERE u.id = ? AND u.role = 'admin'
    LIMIT 1
");
if (!$stmt) die('Query preparation failed: ' . $conn->error);

$stmt->bind_param("i", $admin_id);
if (!$stmt->execute()) die('Query execution failed: ' . $stmt->error);

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) die('Approving admin employee record not found.');

// Combine Administrator's Full Name
$approved_by = trim($admin['last_name'] . ', ' . $admin['first_name'] . ' ' . $admin['surname']);

// Approve Pending Account
$stmt = $conn->prepare("
    UPDATE users
    SET role = 'user', approved_at = NOW(), approved_by = ?
    WHERE id = ? AND role = 'pending' AND deleted_at IS NULL
");
if (!$stmt) die('Query preparation failed: ' . $conn->error);

$stmt->bind_param("si", $approved_by, $user_id);
if (!$stmt->execute()) die('Approval failed: ' . $stmt->error);

$approved = $stmt->affected_rows > 0;
$stmt->close();

// Redirect
if ($approved) {
    header('Location: ' . BASE_URL . 'admin/accounts/list.php?success=approved');
    exit;
}

header('Location: ' . BASE_URL . 'admin/accounts/pending.php?error=not_found');
exit;
