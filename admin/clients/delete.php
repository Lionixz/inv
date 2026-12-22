
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "admin/settings.php");
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
) {
    die("Invalid request. Please refresh the page.");
}

// Get client ID
$client_id = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);

if (!$client_id || $client_id <= 0) {
    die("Invalid client ID.");
}

// Delete client
$stmt = $conn->prepare("
    DELETE FROM clients
    WHERE client_id = ?
");

if (!$stmt) {
    die("Database query failed.");
}

$stmt->bind_param("i", $client_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $stmt->close();

        header("Location: " . BASE_URL . "admin/settings.php?tab=clients&success=client_deleted");
        exit;
    }

    $stmt->close();
    header("Location: " . BASE_URL . "admin/settings.php?tab=clients&error=client_not_found");
    exit;
}

$stmt->close();

header("Location: " . BASE_URL . "admin/settings.php?tab=clients&error=delete_failed");
exit;
