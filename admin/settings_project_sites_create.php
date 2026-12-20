<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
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
                INSERT INTO project_sites (site_name)
                VALUES (?)
            ");

            $stmt->bind_param("s", $site_name);

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: settings.php?success=project_site_added");
                exit;
            } else {
                $error = $stmt->errno === 1062
                    ? 'This project site already exists.'
                    : 'Unable to add project site.';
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
    <title>Add Project Site</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Add Project Site</h2>
                <p>Create a new project site for your organization.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="error-message"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">
                    <label for="site_name">Site Name</label>

                    <input
                        type="text"
                        id="site_name"
                        name="site_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($_POST['site_name'] ?? '') ?>"
                        placeholder="Enter site name"
                        required>
                </div>

                <button type="submit" class="btn-add">Save Project Site</button>

                <a href="settings.php" class="btn-cancel">Cancel</a>

            </form>

        </div>
    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>