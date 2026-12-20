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

// Validate position ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: settings.php?error=invalid_id");
    exit;
}

$error = '';
$position_name = '';

// Fetch existing position
$stmt = $conn->prepare("
    SELECT position_name
    FROM positions
    WHERE position_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$position = $result->fetch_assoc();

$stmt->close();

if (!$position) {
    header("Location: settings.php?error=position_not_found");
    exit;
}

// Set existing position name
$position_name = $position['position_name'];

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

        $position_name = trim($_POST['position_name'] ?? '');

        if ($position_name === '') {
            $error = 'Position name is required.';
        } else {

            $stmt = $conn->prepare("
                UPDATE positions
                SET position_name = ?
                WHERE position_id = ?
            ");

            $stmt->bind_param("si", $position_name, $id);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: settings.php?success=position_updated");
                exit;
            } else {

                $error = $stmt->errno === 1062
                    ? 'This position already exists.'
                    : 'Unable to update position.';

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

    <title>Update Position</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Update Position</h2>
                <p>Update the information of an existing position.</p>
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
                    <label for="position_name">Position Name</label>

                    <input
                        type="text"
                        id="position_name"
                        name="position_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($position_name) ?>"
                        placeholder="Enter position name"
                        required>
                </div>

                <button type="submit" class="btn-add">
                    Update Position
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