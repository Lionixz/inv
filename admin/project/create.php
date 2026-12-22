<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$clients = [];

// Fetch available clients
$result = $conn->query("
    SELECT client_id, client_name, company_name
    FROM clients
    ORDER BY company_name ASC, client_name ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
    ) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $client_id = filter_var(
            $_POST['client_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $project_name = trim($_POST['project_name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date = trim($_POST['end_date'] ?? '');

        if (
            !$client_id ||
            $project_name === '' ||
            $location === '' ||
            $start_date === '' ||
            $end_date === ''
        ) {
            $error = 'Please complete all required fields.';
        } elseif (
            strlen($project_name) > 150 ||
            strlen($location) > 255
        ) {
            $error = 'Project name or location exceeds the allowed length.';
        } else {

            $start = DateTime::createFromFormat('!Y-m-d', $start_date);
            $end = DateTime::createFromFormat('!Y-m-d', $end_date);

            if (
                !$start ||
                !$end ||
                $start->format('Y-m-d') !== $start_date ||
                $end->format('Y-m-d') !== $end_date
            ) {
                $error = 'Please enter valid project dates.';
            } elseif ($end < $start) {
                $error = 'End date cannot be earlier than start date.';
            } else {

                // Confirm selected client exists
                $check = $conn->prepare("
                    SELECT client_id
                    FROM clients
                    WHERE client_id = ?
                ");

                $check->bind_param("i", $client_id);
                $check->execute();
                $check->store_result();

                $client_exists = $check->num_rows > 0;
                $check->close();

                if (!$client_exists) {
                    $error = 'Selected client does not exist.';
                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO project (
                            client_id,
                            project_name,
                            location,
                            start_date,
                            end_date
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    if ($stmt) {
                        $stmt->bind_param(
                            "issss",
                            $client_id,
                            $project_name,
                            $location,
                            $start_date,
                            $end_date
                        );

                        if ($stmt->execute()) {
                            $stmt->close();

                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                            header(
                                "Location: " .
                                    BASE_URL .
                                    "admin/settings.php?tab=project&success=project_site_added"
                            );
                            exit;
                        }

                        $error = 'Unable to add project site.';
                        $stmt->close();
                    } else {
                        $error = 'Database query failed.';
                    }
                }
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

    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Add Project Site</h2>
                <p>Create a new project site and assign it to a client.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if (empty($clients)): ?>

                <p class="error-message">
                    No clients are available. Please add a client first.
                </p>

                <a href="<?= BASE_URL ?>admin/clients/create.php?return_tab=project" class="btn-add">
                    Add Client
                </a>

                <a href="<?= BASE_URL ?>admin/settings.php?tab=project" class="btn-cancel">
                    Cancel
                </a>

            <?php else: ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">
                        <label for="client_id">Client / Company</label>

                        <select id="client_id" name="client_id" required>
                            <option value="">Select Client / Company</option>

                            <?php foreach ($clients as $client): ?>
                                <option
                                    value="<?= (int)$client['client_id'] ?>"
                                    <?= (($_POST['client_id'] ?? '') == $client['client_id']) ? 'selected' : '' ?>>

                                    <?= htmlspecialchars(
                                        $client['company_name'] ?: 'No Company',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                    -
                                    <?= htmlspecialchars(
                                        $client['client_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="project_name">Project Name</label>

                        <input
                            type="text"
                            id="project_name"
                            name="project_name"
                            maxlength="150"
                            value="<?= htmlspecialchars($_POST['project_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Enter project name"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="location">Project Location</label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            maxlength="255"
                            value="<?= htmlspecialchars($_POST['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Enter project location"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="start_date">Start Date</label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?= htmlspecialchars($_POST['start_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="end_date">End Date</label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?= htmlspecialchars($_POST['end_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            required>
                    </div>

                    <button type="submit" class="btn-add">
                        Save Project Site
                    </button>

                    <a href="<?= BASE_URL ?>admin/settings.php?tab=project" class="btn-cancel">
                        Cancel
                    </a>

                </form>

            <?php endif; ?>

        </div>
    </main>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

    <script>
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');

        if (startDate && endDate) {
            startDate.addEventListener('change', function() {
                endDate.min = this.value;

                if (endDate.value && endDate.value < this.value) {
                    endDate.value = '';
                }
            });

            endDate.addEventListener('change', function() {
                startDate.max = this.value;
            });

            if (startDate.value) {
                endDate.min = startDate.value;
            }

            if (endDate.value) {
                startDate.max = endDate.value;
            }
        }
    </script>

</body>

</html>