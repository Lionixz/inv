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

// Validate project site ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: settings.php?error=invalid_id");
    exit;
}

$error = '';
$site_name = '';

// Fetch existing project site
$stmt = $conn->prepare("
    SELECT site_name
    FROM project_sites
    WHERE site_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$site = $result->fetch_assoc();

$stmt->close();

if (!$site) {
    header("Location: settings.php?error=site_not_found");
    exit;
}

// Set existing site name
$site_name = $site['site_name'];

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

        $site_name = trim($_POST['site_name'] ?? '');

        if ($site_name === '') {
            $error = 'Site name is required.';
        } else {

            $stmt = $conn->prepare("
                UPDATE project_sites
                SET site_name = ?
                WHERE site_id = ?
            ");

            $stmt->bind_param("si", $site_name, $id);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: settings.php?success=project_site_updated");
                exit;
            } else {

                $error = $stmt->errno === 1062
                    ? 'This project site already exists.'
                    : 'Unable to update project site.';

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
                        name="site_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($site_name) ?>"
                        placeholder="Enter site name"
                        required>
                </div>

                <button type="submit" class="btn-add">
                    Update Project Site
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