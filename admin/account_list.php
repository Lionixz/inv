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

    <style>
        .account-table-wrapper {
            width: 100%;
            overflow-x: auto;
            margin-top: 20px;
            border: 1px solid var(--line-clr);
            border-radius: 10px;
            background: var(--card-bg);
        }

        .account-table {
            width: 100%;
            min-width: 1350px;
            border-collapse: collapse;
            font-size: 14px;
        }

        .account-table thead {
            background: var(--hover-clr);
        }

        .account-table th {
            padding: 15px;
            text-align: left;
            color: var(--secondary-text-clr);
            font-weight: 600;
            white-space: nowrap;
            border-bottom: 1px solid var(--line-clr);
        }

        .account-table td {
            padding: 13px 15px;
            color: var(--text-clr);
            white-space: nowrap;
            border-bottom: 1px solid var(--line-clr);
        }

        .account-table tbody tr:last-child td {
            border-bottom: none;
        }

        .account-table tbody tr:hover {
            background: var(--hover-clr);
        }

        .account-picture {
            display: block;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
        }

        .account-status,
        .account-role {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .account-status.active {
            color: #00a878;
            background: rgba(0, 200, 150, 0.15);
        }

        .account-status.inactive {
            color: #e04b4b;
            background: rgba(255, 0, 0, 0.12);
        }

        .account-role.admin {
            color: var(--accent-clr);
            background: rgba(94, 99, 255, 0.15);
        }

        .account-role.user {
            color: #00a878;
            background: rgba(0, 200, 150, 0.15);
        }

        .empty-message {
            text-align: center;
            padding: 30px !important;
            color: var(--secondary-text-clr) !important;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .action-buttons form {
            margin: 0;
        }

        .action-btn {
            display: inline-block;
            padding: 7px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            color: #fff;
            transition: 0.2s ease;
        }

        .action-btn:hover {
            opacity: 0.85;
        }

        .action-view {
            background: #42b72a;
        }

        .action-edit {
            background: #1877f2;
        }

        .action-delete {
            background: #e53935;
        }

        .action-add {
            background: #00a878;
        }
    </style>

</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>

        <div class="container">

            <h2>Account List</h2>

            <div class="account-table-wrapper">

                <table class="account-table">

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

                                    <!-- Picture -->
                                    <td>
                                        <?php if (!empty($row['picture'])): ?>
                                            <img
                                                src="<?= htmlspecialchars($row['picture'], ENT_QUOTES, 'UTF-8') ?>"
                                                alt="Profile Picture"
                                                class="account-picture">
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                    <!-- Employee Number -->
                                    <td>
                                        <?= htmlspecialchars($row['employee_no'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Last Name -->
                                    <td>
                                        <?= htmlspecialchars($row['last_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- First Name -->
                                    <td>
                                        <?= htmlspecialchars($row['first_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Surname -->
                                    <td>
                                        <?= htmlspecialchars($row['surname'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Google Email -->
                                    <td>
                                        <?= htmlspecialchars($row['google_email'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Phone -->
                                    <td>
                                        <?= htmlspecialchars($row['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Department -->
                                    <td>
                                        <?= htmlspecialchars($row['department'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Position -->
                                    <td>
                                        <?= htmlspecialchars($row['position'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Hire Date -->
                                    <td>
                                        <?php if (!empty($row['hire_date'])): ?>
                                            <?= htmlspecialchars(date('M d, Y', strtotime($row['hire_date'])), ENT_QUOTES, 'UTF-8') ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                    <!-- Role -->
                                    <td>
                                        <span class="account-role <?= htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(ucfirst($row['role']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <!-- Status -->
                                    <td>
                                        <?php if (!empty($row['status'])): ?>
                                            <span class="account-status <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars(ucfirst($row['status']), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                    <!-- Action Buttons -->
                                    <td>
                                        <div class="action-buttons">

                                            <a href="account_view.php?user_id=<?= (int)$row['user_id'] ?>"
                                                class="action-btn action-view">
                                                View
                                            </a>

                                            <a href="edit.php?user_id=<?= (int)$row['user_id'] ?>"
                                                class="action-btn action-edit">
                                                Update
                                            </a>

                                            <form action="delete.php" method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this employee?');">

                                                <input type="hidden" name="user_id"
                                                    value="<?= (int)$row['user_id'] ?>">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                <button type="submit" class="action-btn action-delete">
                                                    Delete
                                                </button>

                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="13" class="empty-message">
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