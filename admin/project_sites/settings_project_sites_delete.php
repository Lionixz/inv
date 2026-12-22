<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================
// INCLUDE REQUIRED FILES
// =====================================

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';

// =====================================
// ALLOW POST REQUESTS ONLY
// =====================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'admin/settings.php');
    exit;
}

// =====================================
// VERIFY CSRF TOKEN
// =====================================

if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    header('Location: ' . BASE_URL . 'admin/settings.php?error=invalid_request');
    exit;
}

// =====================================
// GET PROJECT SITE ID
// =====================================

$siteId = filter_input(INPUT_POST, 'site_id', FILTER_VALIDATE_INT);

if (!$siteId || $siteId <= 0) {
    header('Location: ' . BASE_URL . 'admin/settings.php?error=invalid_site');
    exit;
}

// =====================================
// CHECK IF PROJECT SITE EXISTS
// =====================================

$checkStmt = $conn->prepare(
    "SELECT site_id FROM project_sites WHERE site_id = ? LIMIT 1"
);

if (!$checkStmt) {
    header('Location: ' . BASE_URL . 'admin/settings.php?error=database_error');
    exit;
}

$checkStmt->bind_param("i", $siteId);
$checkStmt->execute();

$result = $checkStmt->get_result();
$site = $result->fetch_assoc();

$checkStmt->close();

if (!$site) {
    header('Location: ' . BASE_URL . 'admin/settings.php?error=site_not_found');
    exit;
}

// =====================================
// DELETE PROJECT SITE
// =====================================

$deleteStmt = $conn->prepare(
    "DELETE FROM project_sites WHERE site_id = ?"
);

if (!$deleteStmt) {
    header('Location: ' . BASE_URL . 'admin/settings.php?error=database_error');
    exit;
}

$deleteStmt->bind_param("i", $siteId);

if ($deleteStmt->execute() && $deleteStmt->affected_rows === 1) {

    // Generate a new CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $deleteStmt->close();

    header('Location: ' . BASE_URL . 'admin/settings.php?success=project_site_deleted');
    exit;
}

$deleteStmt->close();

header('Location: ' . BASE_URL . 'admin/settings.php?error=delete_failed');
exit;
