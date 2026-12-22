<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../middleware/checkSession.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';

// Get client ID from URL
$client_id = filter_input(INPUT_GET, 'client_id', FILTER_VALIDATE_INT);

if (!$client_id || $client_id <= 0) {
    die("Invalid client ID.");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

// Get existing client information
$stmt = $conn->prepare("
    SELECT
        client_id,
        client_name,
        company_name,
        contact_person,
        contact_number,
        contact_email,
        address
    FROM clients
    WHERE client_id = ?
");

if (!$stmt) {
    die("Database query failed.");
}

$stmt->bind_param("i", $client_id);
$stmt->execute();

$result = $stmt->get_result();
$client = $result->fetch_assoc();

$stmt->close();

if (!$client) {
    die("Client not found.");
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
    ) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $client_name = trim($_POST['client_name'] ?? '');
        $company_name = trim($_POST['company_name'] ?? '');
        $contact_person = trim($_POST['contact_person'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        // Validate required fields
        if ($client_name === '') {
            $error = 'Please complete all required fields.';
        } elseif (
            strlen($client_name) > 150 ||
            strlen($company_name) > 150 ||
            strlen($contact_person) > 100 ||
            strlen($contact_number) > 20 ||
            strlen($contact_email) > 100 ||
            strlen($address) > 255
        ) {
            $error = 'One or more fields exceed the allowed length.';
        } elseif (
            $contact_email !== '' &&
            !filter_var($contact_email, FILTER_VALIDATE_EMAIL)
        ) {
            $error = 'Please enter a valid email address.';
        } else {

            $stmt = $conn->prepare("
                UPDATE clients
                SET
                    client_name = ?,
                    company_name = ?,
                    contact_person = ?,
                    contact_number = ?,
                    contact_email = ?,
                    address = ?
                WHERE client_id = ?
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "ssssssi",
                    $client_name,
                    $company_name,
                    $contact_person,
                    $contact_number,
                    $contact_email,
                    $address,
                    $client_id
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: " . BASE_URL . "admin/settings.php?success=client_updated");
                    exit;
                }

                $error = 'Unable to update client.';
                $stmt->close();
            } else {
                $error = 'Database query failed.';
            }
        }
    }

    // Preserve submitted values when validation fails
    $client['client_name'] = $client_name;
    $client['company_name'] = $company_name;
    $client['contact_person'] = $contact_person;
    $client['contact_number'] = $contact_number;
    $client['contact_email'] = $contact_email;
    $client['address'] = $address;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Client</title>

    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>Update Client</h2>
                <p>Update the client's company and contact information.</p>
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
                    <label for="client_name">Client Name</label>

                    <input
                        type="text"
                        id="client_name"
                        name="client_name"
                        maxlength="150"
                        value="<?= htmlspecialchars($client['client_name'], ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter client name"
                        required>
                </div>

                <div class="form-group">
                    <label for="company_name">Company Name</label>

                    <input
                        type="text"
                        id="company_name"
                        name="company_name"
                        maxlength="150"
                        value="<?= htmlspecialchars($client['company_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter company name">
                </div>

                <div class="form-group">
                    <label for="contact_person">Contact Person</label>

                    <input
                        type="text"
                        id="contact_person"
                        name="contact_person"
                        maxlength="100"
                        value="<?= htmlspecialchars($client['contact_person'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter contact person">
                </div>

                <div class="form-group">
                    <label for="contact_number">Contact Number</label>

                    <input
                        type="text"
                        id="contact_number"
                        name="contact_number"
                        maxlength="20"
                        value="<?= htmlspecialchars($client['contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter contact number">
                </div>

                <div class="form-group">
                    <label for="contact_email">Contact Email</label>

                    <input
                        type="email"
                        id="contact_email"
                        name="contact_email"
                        maxlength="100"
                        value="<?= htmlspecialchars($client['contact_email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter contact email">
                </div>

                <div class="form-group">
                    <label for="address">Address</label>

                    <input
                        type="text"
                        id="address"
                        name="address"
                        maxlength="255"
                        value="<?= htmlspecialchars($client['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Enter client address">
                </div>

                <button type="submit" class="btn-add">
                    Update Client
                </button>

                <a href="<?= BASE_URL ?>admin/settings.php" class="btn-cancel">
                    Cancel
                </a>

            </form>

        </div>
    </main>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

</body>

</html>