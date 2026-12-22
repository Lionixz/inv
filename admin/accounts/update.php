<?php
require_once __DIR__ . '/../../middleware/checkSession.php';

$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
if (!$user_id || $user_id <= 0) die("Invalid user ID.");

$admin_google_id = $_SESSION['google_id'] ?? '';
if (!$admin_google_id) die("Admin Google ID not found.");

$admin_stmt = $conn->prepare("
    SELECT a.last_name, a.first_name, a.surname
    FROM users u
    INNER JOIN accounts a ON a.user_id = u.id
    WHERE u.google_id = ? LIMIT 1
");
$admin_stmt->bind_param("s", $admin_google_id);
$admin_stmt->execute();
$admin = $admin_stmt->get_result()->fetch_assoc();
$admin_stmt->close();

if (!$admin) die("Admin employee record not found.");

$updated_by = trim($admin['last_name'] . ', ' . $admin['first_name'] . ' ' . $admin['surname']);

function getAccount($conn, $user_id)
{
    $stmt = $conn->prepare("
        SELECT u.id AS user_id, u.google_id, u.name AS google_name,
               u.email AS google_email, u.picture, u.role,
               a.id AS account_id, a.user_id AS account_user_id,
               a.employee_no, a.last_name, a.first_name, a.surname,
               a.email AS employee_email, a.phone, a.department,
               a.position, a.hire_date, a.status, a.created_at AS account_created_at,
               a.updated_at, a.updated_by
        FROM users u
        LEFT JOIN accounts a ON a.user_id = u.id
        WHERE u.id = ? LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result;
}

$account = getAccount($conn, $user_id);
if (!$account) die("Google account not found.");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_no = trim($_POST['employee_no'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $hire_date = !empty($_POST['hire_date']) ? trim($_POST['hire_date']) : null;
    $status = $_POST['status'] ?? 'active';

    if (!$employee_no || !$last_name || !$first_name || !$surname) {
        $error = "Please fill in all required fields.";
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = "Invalid employment status.";
    } elseif ($hire_date !== null && (
        !DateTime::createFromFormat('!Y-m-d', $hire_date) ||
        DateTime::createFromFormat('!Y-m-d', $hire_date)->format('Y-m-d') !== $hire_date
    )) {
        $error = "Invalid hire date.";
    } else {
        $account_id = (int) ($account['account_id'] ?? 0);

        $check = $conn->prepare("
            SELECT id FROM accounts
            WHERE employee_no = ? AND id != ? LIMIT 1
        ");
        $check->bind_param("si", $employee_no, $account_id);
        $check->execute();
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();

        if ($duplicate) {
            $error = "Employee number already exists. Please use another employee number.";
        }

        if ($error === '') {
            if ($account_id) {
                $stmt = $conn->prepare("
                    UPDATE accounts SET employee_no=?, last_name=?, first_name=?,
                    surname=?, phone=?, department=?, position=?, hire_date=?,
                    status=?, updated_by=? WHERE user_id=?
                ");
                $stmt->bind_param(
                    "ssssssssssi",
                    $employee_no,
                    $last_name,
                    $first_name,
                    $surname,
                    $phone,
                    $department,
                    $position,
                    $hire_date,
                    $status,
                    $updated_by,
                    $user_id
                );
                $success_message = "Employee information updated successfully.";
            } else {
                $employee_email = $account['google_email'];

                $stmt = $conn->prepare("
                    INSERT INTO accounts (
                        user_id, employee_no, last_name, first_name, surname,
                        email, phone, department, position, hire_date, status, updated_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param(
                    "isssssssssss",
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
                    $status,
                    $updated_by
                );
                $success_message = "Employee record created and linked successfully.";
            }

            if (!$stmt) {
                $error = "Database preparation failed: " . $conn->error;
            } elseif ($stmt->execute()) {
                $success = $success_message;
            } else {
                $error = $stmt->errno === 1062
                    ? "Employee number or email already exists."
                    : "Database operation failed: " . $stmt->error;
            }

            if (isset($stmt)) $stmt->close();
        }

        if ($success !== '') $account = getAccount($conn, $user_id);
    }
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Account</title>
    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">
            <h2>Update Account</h2>
            <h3>Google Account Information</h3>

            <?php if (!empty($account['picture'])): ?>
                <img src="<?= e($account['picture']) ?>" alt="Profile Picture" width="80" height="80">
            <?php endif; ?>

            <p>Google Name: <?= e($account['google_name']) ?></p>
            <p>Google Email: <?= e($account['google_email']) ?></p>

            <hr>
            <h3>Employee Information</h3>

            <?php if ($error): ?><p style="color:red;"><?= e($error) ?></p><?php endif; ?>
            <?php if ($success): ?><p style="color:green;"><?= e($success) ?></p><?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>admin/accounts/update.php?user_id=<?= (int) $user_id ?>">
                <p><label>Employee Number</label><br><input type="text" name="employee_no" value="<?= e($account['employee_no']) ?>" required></p>
                <p><label>Last Name</label><br><input type="text" name="last_name" value="<?= e($account['last_name']) ?>" required></p>
                <p><label>First Name</label><br><input type="text" name="first_name" value="<?= e($account['first_name']) ?>" required></p>
                <p><label>Surname</label><br><input type="text" name="surname" value="<?= e($account['surname']) ?>" required></p>
                <p><label>Phone</label><br><input type="text" name="phone" value="<?= e($account['phone']) ?>"></p>
                <p><label>Department</label><br><input type="text" name="department" value="<?= e($account['department']) ?>"></p>
                <p><label>Position</label><br><input type="text" name="position" value="<?= e($account['position']) ?>"></p>
                <p><label>Hire Date</label><br><input type="date" name="hire_date" value="<?= e($account['hire_date']) ?>"></p>

                <p>
                    <label>Employment Status</label><br>
                    <select name="status" required>
                        <option value="active" <?= ($account['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($account['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </p>

                <button type="submit">
                    <?= $account['account_id'] === null ? 'Create Employee Record' : 'Update Account' ?>
                </button>
                <a href="<?= BASE_URL ?>admin/accounts/view.php?user_id=<?= (int) $user_id ?>">Cancel</a>
            </form>
        </div>
    </main>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
</body>

</html>