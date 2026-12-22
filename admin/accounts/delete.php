<?php
require_once __DIR__ . '/../../middleware/checkSession.php';

// Validate user ID
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
if (!$user_id || $user_id <= 0) {
    header("Location: " . BASE_URL . "admin/users/list.php?error=invalid_user");
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Get employee and Google account information
$stmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.name AS google_name,
        u.email AS google_email,
        u.role,
        a.employee_no,
        a.last_name,
        a.first_name,
        a.surname,
        a.department,
        a.position,
        a.status
    FROM users u
    LEFT JOIN accounts a ON a.user_id = u.id
    WHERE u.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    header("Location: " . BASE_URL . "admin/users/list.php?error=not_found");
    exit;
}

$error = '';

// Process final deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirmation = trim($_POST['confirmation'] ?? '');

    if (
        empty($_POST['csrf_token']) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } elseif ($confirmation !== 'DELETE') {
        $error = "You must type DELETE correctly.";
    } else {
        try {
            $conn->begin_transaction();

            // Verify and lock user
            $check = $conn->prepare("SELECT id FROM users WHERE id=? FOR UPDATE");
            $check->bind_param("i", $user_id);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$exists) {
                throw new Exception("User account not found.");
            }

            // Delete employee record
            $delete_account = $conn->prepare("DELETE FROM accounts WHERE user_id=?");
            $delete_account->bind_param("i", $user_id);
            $delete_account->execute();
            $delete_account->close();

            // Delete Google user record
            $delete_user = $conn->prepare("DELETE FROM users WHERE id=?");
            $delete_user->bind_param("i", $user_id);
            $delete_user->execute();

            if ($delete_user->affected_rows !== 1) {
                throw new Exception("User deletion failed.");
            }

            $delete_user->close();

            // Commit both deletions
            $conn->commit();

            unset($_SESSION['csrf_token']);

            header("Location: " . BASE_URL . "admin/users/list.php?success=deleted");
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log("Permanent deletion error: " . $e->getMessage());
            $error = "Deletion failed. No records were deleted. Check database constraints or server logs.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Employee Deletion</title>
    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">
            <h2>Permanent Employee Deletion</h2>

            <p style="color:red;font-weight:bold;">
                WARNING! This action permanently deletes the employee and Google account.
            </p>

            <h3>Employee Information</h3>

            <p><strong>Employee Number:</strong> <?= e($employee['employee_no'] ?? 'No employee record') ?></p>
            <p><strong>Employee Name:</strong> <?= e(trim(($employee['last_name'] ?? '') . ', ' . ($employee['first_name'] ?? '') . ' ' . ($employee['surname'] ?? ''))) ?></p>
            <p><strong>Google Name:</strong> <?= e($employee['google_name']) ?></p>
            <p><strong>Email:</strong> <?= e($employee['google_email']) ?></p>
            <p><strong>Department:</strong> <?= e($employee['department']) ?></p>
            <p><strong>Position:</strong> <?= e($employee['position']) ?></p>
            <p><strong>Role:</strong> <?= e($employee['role']) ?></p>
            <p><strong>Status:</strong> <?= e($employee['status']) ?></p>

            <hr>

            <h3>Final Confirmation</h3>
            <p>
                To permanently delete this record, type
                <strong>DELETE</strong> below.
            </p>

            <?php if ($error): ?>
                <p style="color:red;font-weight:bold;"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="POST"
                action="<?= BASE_URL ?>admin/accounts/delete.php?user_id=<?= (int)$user_id ?>"
                onsubmit="return confirm('FINAL WARNING! Are you absolutely sure you want to permanently delete this employee and Google account?');">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <p>
                    <label>Type DELETE to confirm:</label><br>
                    <input type="text"
                        name="confirmation"
                        id="confirmation"
                        placeholder="Type DELETE"
                        autocomplete="off"
                        required>
                </p>

                <button type="submit" id="deleteButton" disabled
                    style="background:#dc3545;color:white;opacity:.5;cursor:not-allowed;">
                    Permanently Delete Employee
                </button>

                <a href="<?= BASE_URL ?>admin/users/list.php">Cancel</a>
            </form>
        </div>
    </main>

    <script>
        const confirmation = document.getElementById('confirmation');
        const deleteButton = document.getElementById('deleteButton');

        confirmation.addEventListener('input', function() {
            const valid = this.value === 'DELETE';
            deleteButton.disabled = !valid;
            deleteButton.style.opacity = valid ? '1' : '.5';
            deleteButton.style.cursor = valid ? 'pointer' : 'not-allowed';
        });
    </script>

    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

</body>

</html>