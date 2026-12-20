<?php
require_once __DIR__ . '/../middleware/checkSession.php';

// Get Google users and their employee information
$stmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.google_id,
        u.name AS google_name,
        u.email AS google_email,
        u.picture,
        u.role,
        u.created_at AS user_created_at,

        a.id AS account_id,
        a.employee_no,
        a.last_name,
        a.first_name,
        a.surname,
        a.phone,
        a.department,
        a.position,
        a.hire_date,
        a.status

    FROM users AS u

    LEFT JOIN account AS a
        ON u.id = a.user_id

    ORDER BY u.id DESC
");

if (!$stmt) {
    die("Query preparation failed: " . $conn->error);
}

$stmt->execute();
$accounts = $stmt->get_result();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Account List</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">



</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>


        <div class="container">

            <h2>Account List</h2>

            <div>

                <table>

                    <thead>
                        <tr>
                            <th>Picture</th>
                            <th>Employee No.</th>
                            <th>Last Name</th>
                            <th>First Name</th>
                            <th>Surname</th>
                            <th>Google Email</th>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Hire Date</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($accounts->num_rows > 0): ?>

                            <?php while ($row = $accounts->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php if (!empty($row['picture'])): ?>
                                            <img
                                                src="<?= htmlspecialchars($row['picture'], ENT_QUOTES, 'UTF-8') ?>"
                                                alt="Profile Picture">
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                    <td><?= htmlspecialchars($row['employee_no'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['last_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['first_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['surname'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['google_email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['department'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td><?= htmlspecialchars($row['position'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>

                                    <td>
                                        <?php if (!empty($row['hire_date'])): ?>
                                            <?= htmlspecialchars(date('M d, Y', strtotime($row['hire_date'])), ENT_QUOTES, 'UTF-8') ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(ucfirst($row['role']), ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($row['status'])): ?>
                                            <?= htmlspecialchars(ucfirst($row['status']), ENT_QUOTES, 'UTF-8') ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                    <td>

                                        <a href="account_view.php?user_id=<?= (int)$row['user_id'] ?>">
                                            View
                                        </a>

                                        <a href="account_update.php?user_id=<?= (int)$row['user_id'] ?>">
                                            Update
                                        </a>

                                        <form action="delete.php" method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this employee?');">

                                            <input type="hidden" name="user_id"
                                                value="<?= (int)$row['user_id'] ?>">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                            <button type="submit">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="13">
                                    No Google users found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>

<?php
$stmt->close();
?>