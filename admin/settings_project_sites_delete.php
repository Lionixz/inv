
<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: settings.php");
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
) {
    die('Invalid request. Please refresh the page.');
}

// Validate site ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: settings.php?error=invalid_id");
    exit;
}

// Delete project site
$stmt = $conn->prepare("
    DELETE FROM project_sites
    WHERE site_id = ?
");

if (!$stmt) {
    header("Location: settings.php?error=delete_failed");
    exit;
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        $stmt->close();
        header("Location: settings.php?success=project_site_deleted");
        exit;
    }

    $stmt->close();
    header("Location: settings.php?error=site_not_found");
    exit;
} else {
    $stmt->close();
    header("Location: settings.php?error=project_site_in_use");
    exit;
}
