<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$position_name = '';

// Get position ID
$position_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$position_id || $position_id <= 0) {
    header("Location: " . BASE_URL . "admin/settings.php?tab=positions");
    exit;
}

// Fetch existing position
$stmt = $conn->prepare("
    SELECT position_name
    FROM positions
    WHERE position_id = ?
");

if (!$stmt) {
    die('Database query failed.');
}

$stmt->bind_param("i", $position_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();

    header("Location: " . BASE_URL . "admin/settings.php?tab=positions");
    exit;
}

$row = $result->fetch_assoc();
$position_name = $row['position_name'];

$stmt->close();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
    ) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $position_name = trim($_POST['position_name'] ?? '');

        // Validate required fields
        if ($position_name === '') {
            $error = 'Please complete all required fields.';
        } elseif (strlen($position_name) > 100) {
            $error = 'Position name must not exceed 100 characters.';
        } else {

            $stmt = $conn->prepare("
                UPDATE positions
                SET position_name = ?
                WHERE position_id = ?
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "si",
                    $position_name,
                    $position_id
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: " . BASE_URL . "admin/settings.php?tab=positions&success=position_updated");
                    exit;
                }

                // Handle duplicate position name
                if ($stmt->errno === 1062) {
                    $error = 'Position name already exists.';
                } else {
                    $error = 'Unable to update position.';
                }

                $stmt->close();
            } else {
                $error = 'Database query failed.';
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
    <title>Update Position</title>

    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Update Position</h2>
                <p>Update the employee position information.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="position_name">Position Name</label>
                    <input
                        type="text"
                        id="position_name"
                        name="position_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($position_name, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter position name"
                        required>
                </div>

                <button type="submit" class="btn-add">
                    Update Position
                </button>

                <a href="<?= BASE_URL ?>admin/settings.php?tab=positions" class="btn-cancel">
                    Cancel
                </a>

            </form>

        </div>
    </main>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

</body>

</html>