<?php
require_once __DIR__ . '/../middleware/checkSession.php';

// Get Google user ID from URL
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id || $user_id <= 0) {
    die("Invalid user ID.");
}

// Get Google user and linked employee information
$stmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.google_id,
        u.name AS google_name,
        u.email AS google_email,
        u.picture,
        u.role,
        a.id AS account_id,
        a.user_id AS account_user_id,
        a.employee_no,
        a.last_name,
        a.first_name,
        a.surname,
        a.email AS employee_email,
        a.phone,
        a.department,
        a.position,
        a.hire_date,
        a.status,
        a.created_at AS account_created_at

    FROM users AS u
    LEFT JOIN account AS a
        ON u.id = a.user_id

    WHERE u.id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Query preparation failed: " . $conn->error);
}

$stmt->bind_param("i", $user_id);

if (!$stmt->execute()) {
    die("Query execution failed: " . $stmt->error);
}

$result = $stmt->get_result();
$account = $result->fetch_assoc();

$stmt->close();

if (!$account) {
    die("Google account not found.");
}

// Messages
$error = '';
$success = '';

// Update employee information
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employee_no = trim($_POST['employee_no'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $hire_date = !empty($_POST['hire_date']) ? $_POST['hire_date'] : null;
    $status = $_POST['status'] ?? 'active';

    if (
        $employee_no === '' ||
        $last_name === '' ||
        $first_name === '' ||
        $surname === ''
    ) {
        $error = "Please fill in all required fields.";
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = "Invalid employment status.";
    } elseif (
        $hire_date !== null &&
        (
            !DateTime::createFromFormat('!Y-m-d', $hire_date) ||
            DateTime::createFromFormat('!Y-m-d', $hire_date)->format('Y-m-d') !== $hire_date
        )
    ) {
        $error = "Invalid hire date.";
    } else {

        if (!empty($account['account_id'])) {

            // Update existing employee using user_id
            $update = $conn->prepare("
                UPDATE account
                SET
                    employee_no = ?,
                    last_name = ?,
                    first_name = ?,
                    surname = ?,
                    email = ?,
                    phone = ?,
                    department = ?,
                    position = ?,
                    hire_date = ?,
                    status = ?
                WHERE user_id = ?
            ");

            if (!$update) {
                $error = "Update preparation failed: " . $conn->error;
            } else {

                $employee_email = $account['employee_email'] ?? '';

                $update->bind_param(
                    "ssssssssssi",
                    $employee_no,
                    $last_name,
                    $first_name,
                    $surname,
                    $employee_email,
                    $phone,
                    $department,
                    $position,
                    $hire_date,
                    $status,
                    $user_id
                );

                if ($update->execute()) {
                    $success = "Employee information updated successfully.";
                } else {
                    $error = $update->errno === 1062
                        ? "Employee number or email already exists."
                        : "Update failed: " . $update->error;
                }

                $update->close();
            }
        } else {

            // Create employee record and link it to users.id
            $insert = $conn->prepare("
                INSERT INTO account (
                    user_id,
                    employee_no,
                    last_name,
                    first_name,
                    surname,
                    email,
                    phone,
                    department,
                    position,
                    hire_date,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if (!$insert) {
                $error = "Insert preparation failed: " . $conn->error;
            } else {

                $employee_email = $account['google_email'];

                $insert->bind_param(
                    "issssssssss",
                    $user_id,
                    $employee_no,
                    $last_name,
                    $first_name,
                    $surname,
                    $employee_email,
                    $phone,
                    $department,
                    $position,
                    $hire_date,
                    $status
                );

                if ($insert->execute()) {
                    $success = "Employee record created and linked successfully.";
                } else {
                    $error = $insert->errno === 1062
                        ? "Employee number, email, or user is already linked to another record."
                        : "Insert failed: " . $insert->error;
                }

                $insert->close();
            }
        }

        // Reload employee information after successful save
        if ($success !== '') {

            $stmt = $conn->prepare("
                SELECT
                    u.id AS user_id,
                    u.google_id,
                    u.name AS google_name,
                    u.email AS google_email,
                    u.picture,
                    a.id AS account_id,
                    a.user_id AS account_user_id,
                    a.employee_no,
                    a.last_name,
                    a.first_name,
                    a.surname,
                    a.email AS employee_email,
                    a.phone,
                    a.department,
                    a.position,
                    a.hire_date,
                    a.status,
                    a.created_at AS account_created_at

                FROM users AS u
                LEFT JOIN account AS a
                    ON u.id = a.user_id

                WHERE u.id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $account = $stmt->get_result()->fetch_assoc();

            $stmt->close();
        }
    }
}

// Escape output
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Update Account</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>

        <div class="container">

            <h2>Update Account</h2>

            <h3>Google Account Information</h3>

            <?php if (!empty($account['picture'])): ?>
                <img
                    src="<?= e($account['picture']) ?>"
                    alt="Profile Picture"
                    width="80"
                    height="80">
            <?php endif; ?>

            <p>Google Name: <?= e($account['google_name']) ?></p>
            <p>Google Email: <?= e($account['google_email']) ?></p>

            <hr>

            <h3>Employee Information</h3>

            <?php if ($error !== ''): ?>
                <p style="color: red;">
                    <?= e($error) ?>
                </p>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <p style="color: green;">
                    <?= e($success) ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="account_update.php?user_id=<?= (int)$user_id ?>">

                <p>
                    <label>Employee Number</label><br>
                    <input
                        type="text"
                        name="employee_no"
                        value="<?= e($account['employee_no']) ?>"
                        required>
                </p>

                <p>
                    <label>Last Name</label><br>
                    <input
                        type="text"
                        name="last_name"
                        value="<?= e($account['last_name']) ?>"
                        required>
                </p>

                <p>
                    <label>First Name</label><br>
                    <input
                        type="text"
                        name="first_name"
                        value="<?= e($account['first_name']) ?>"
                        required>
                </p>

                <p>
                    <label>Surname</label><br>
                    <input
                        type="text"
                        name="surname"
                        value="<?= e($account['surname']) ?>"
                        required>
                </p>


                <p>
                    <label>Phone</label><br>
                    <input
                        type="text"
                        name="phone"
                        value="<?= e($account['phone']) ?>">
                </p>

                <p>
                    <label>Department</label><br>
                    <input
                        type="text"
                        name="department"
                        value="<?= e($account['department']) ?>">
                </p>

                <p>
                    <label>Position</label><br>
                    <input
                        type="text"
                        name="position"
                        value="<?= e($account['position']) ?>">
                </p>

                <p>
                    <label>Hire Date</label><br>
                    <input
                        type="date"
                        name="hire_date"
                        value="<?= e($account['hire_date']) ?>">
                </p>

                <p>
                    <label>Employment Status</label><br>

                    <select name="status" required>
                        <option value="active"
                            <?= ($account['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="inactive"
                            <?= ($account['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>
                    </select>
                </p>

                <button type="submit">
                    <?= empty($account['account_id']) ? 'Update Employee Record' : 'Update Account' ?>
                </button>

                <a href="account_view.php?user_id=<?= (int)$user_id ?>">
                    Cancel
                </a>

            </form>

        </div>

    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>