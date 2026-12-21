<?php

include_once __DIR__ . '/../middleware/checkSession.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../config/db.php';

// =====================================
// GENERATE CSRF TOKEN
// =====================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$clients = [];
$project = null;

// =====================================
// GET SITE ID
// =====================================

$site_id = filter_var(
    $_GET['id'] ?? $_POST['site_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$site_id || $site_id <= 0) {
    header("Location: settings.php?error=invalid_project_site");
    exit;
}

// =====================================
// FETCH PROJECT SITE
// =====================================

$stmt = $conn->prepare("
    SELECT
        site_id,
        client_id,
        project_name,
        location,
        start_date,
        end_date
    FROM project_sites
    WHERE site_id = ?
");

$stmt->bind_param("i", $site_id);
$stmt->execute();

$result = $stmt->get_result();
$project = $result->fetch_assoc();

$stmt->close();

if (!$project) {
    header("Location: settings.php?error=project_site_not_found");
    exit;
}

// =====================================
// FETCH CLIENTS
// =====================================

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

// =====================================
// PROCESS UPDATE
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF VALIDATION

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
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

        // REQUIRED FIELDS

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

            // VALIDATE DATES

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

                // VERIFY CLIENT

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

                    // UPDATE PROJECT SITE

                    $update = $conn->prepare("
                        UPDATE project_sites
                        SET
                            client_id = ?,
                            project_name = ?,
                            location = ?,
                            start_date = ?,
                            end_date = ?
                        WHERE site_id = ?
                    ");

                    if ($update) {

                        $update->bind_param(
                            "issssi",
                            $client_id,
                            $project_name,
                            $location,
                            $start_date,
                            $end_date,
                            $site_id
                        );

                        if ($update->execute()) {

                            $update->close();

                            $_SESSION['csrf_token'] = bin2hex(
                                random_bytes(32)
                            );

                            header(
                                "Location: settings.php?success=project_site_updated"
                            );

                            exit;
                        } else {

                            $error = 'Unable to update project site.';
                            $update->close();
                        }
                    } else {

                        $error = 'Database query failed.';
                    }
                }
            }
        }
    }
}

// =====================================
// FORM VALUES
// =====================================

$form_client_id = $_POST['client_id'] ?? $project['client_id'];
$form_project_name = $_POST['project_name'] ?? $project['project_name'];
$form_location = $_POST['location'] ?? $project['location'];
$form_start_date = $_POST['start_date'] ?? $project['start_date'];
$form_end_date = $_POST['end_date'] ?? $project['end_date'];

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
                <p>Update project site information and assigned client.</p>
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

                <a href="settings_clients_create.php" class="btn-add">
                    Add Client
                </a>

            <?php else: ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="site_id"
                        value="<?= (int)$site_id ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                                    $_SESSION['csrf_token'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>">

                    <div class="form-group">

                        <label for="client_id">Client / Company</label>

                        <select id="client_id" name="client_id" required>

                            <option value="">
                                Select Client / Company
                            </option>

                            <?php foreach ($clients as $client): ?>

                                <option
                                    value="<?= (int)$client['client_id'] ?>"
                                    <?= ((string)$form_client_id === (string)$client['client_id']) ? 'selected' : '' ?>>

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
                            value="<?= htmlspecialchars(
                                        $form_project_name,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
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
                            value="<?= htmlspecialchars(
                                        $form_location,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                            placeholder="Enter project location"
                            required>
                    </div>
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?= htmlspecialchars(
                                        $form_start_date,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                            required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?= htmlspecialchars(
                                        $form_end_date,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                            required>

                    </div>
                    <button type="submit" class="btn-add">
                        Update Project Site
                    </button>
                    <a href="settings.php" class="btn-cancel">
                        Cancel
                    </a>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>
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