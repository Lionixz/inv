<?php
require_once __DIR__ . '/../../middleware/checkSession.php';

// Get pending accounts
$stmt = $conn->prepare("
    SELECT id AS user_id, google_id, name AS google_name, email AS google_email, picture, role, created_at AS user_created_at, deleted_at, deleted_by, approved_at, approved_by
    FROM users
    WHERE role = 'pending' AND deleted_at IS NULL AND deleted_by IS NULL
    ORDER BY id DESC
");
if (!$stmt) die("Query preparation failed: " . $conn->error);
$stmt->execute();
$accounts = $stmt->get_result();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Account List</title>
    <?php include __DIR__ . '/../../includes/admin_head.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
    <main>
        <div class="container">
            <h2>Pending Account List</h2>
            <table>
                <thead>
                    <tr>
                        <th>Picture</th>
                        <th>Google Name</th>
                        <th>Google Email</th>
                        <th>Role</th>
                        <th>Registered Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($accounts->num_rows > 0): ?>
                        <?php while ($row = $accounts->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($row['picture'])): ?>
                                        <img src="<?= htmlspecialchars($row['picture'], ENT_QUOTES, 'UTF-8') ?>" alt="Profile Picture">
                                        <?php else: ?>—<?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['google_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['google_email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(ucfirst($row['role']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= !empty($row['user_created_at']) ? htmlspecialchars(date('M d, Y h:i A', strtotime($row['user_created_at'])), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                <td>
                                    <form action="<?= BASE_URL ?>admin/users/approved.php" method="POST" onsubmit="return confirm('Are you sure you want to approve this account?');">
                                        <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Approve</button>
                                    </form>

                                    <form action="<?= BASE_URL ?>admin/users/pending_delete.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                        <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No pending accounts found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
</body>

</html>
<?php $stmt->close(); ?>