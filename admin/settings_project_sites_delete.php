
<?php
include_once __DIR__ . '/../middleware/checkSession.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../config/db.php';
// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: settings.php");
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
) {
    header("Location: settings.php?error=invalid_request");
    exit;
}

// Get project site ID
$site_id = filter_var(
    $_POST['site_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$site_id) {
    header("Location: settings.php?error=invalid_project_site");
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

$stmt->bind_param("i", $site_id);
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $stmt->close();
        header("Location: settings.php?success=project_site_deleted");
        exit;
    }
    $stmt->close();
    header("Location: settings.php?error=project_site_not_found");
    exit;
} else {
    $stmt->close();
    header("Location: settings.php?error=delete_failed");
    exit;
}
