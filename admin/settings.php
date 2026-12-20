<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch settings data
$departments = $conn->query("
    SELECT *
    FROM departments
    ORDER BY department_id DESC
");

$positions = $conn->query("
    SELECT *
    FROM positions
    ORDER BY position_id DESC
");

$project_sites = $conn->query("
    SELECT *
    FROM project_sites
    ORDER BY site_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Settings</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="page-header">
                <h2>System Settings</h2>
                <p>Manage the information and options used throughout the system.</p>
            </div>

            <!-- SITE MANAGEMENT -->
            <section class="settings-section">
                <div class="settings-header">
                    <h3>Site Management</h3>
                    <a href="settings_project_sites_create.php" class="btn-add">
                        + Add Project Site
                    </a>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Site Name</th>
                                <th>Date Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($project_sites && $project_sites->num_rows > 0): ?>
                                <?php while ($row = $project_sites->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= (int) $row['site_id'] ?></td>
                                        <td><?= htmlspecialchars($row['site_name']) ?></td>
                                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                                        <td>
                                            <a href="settings_project_sites_update.php?id=<?= (int) $row['site_id'] ?>"
                                                class="btn-update">Update</a>
                                            |

                                            <form action="settings_project_sites_delete.php?id=<?= (int) $row['site_id'] ?>"
                                                method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this project site?')">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                                <button type="submit" class="btn-delete">Delete</button>
                                            </form>

                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">No sites found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- DEPARTMENT MANAGEMENT -->
            <section class="settings-section">
                <div class="settings-header">
                    <h3>Department Management</h3>
                    <a href="settings_departments_create.php" class="btn-add">
                        + Add Department
                    </a>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Department Name</th>
                                <th>Date Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($departments && $departments->num_rows > 0): ?>
                                <?php while ($row = $departments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= (int) $row['department_id'] ?></td>
                                        <td><?= htmlspecialchars($row['department_name']) ?></td>
                                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                                        <td>
                                            <a href="settings_departments_update.php?id=<?= (int) $row['department_id'] ?>"
                                                class="btn-update">Update</a>
                                            |
                                            <form action="settings_departments_delete.php?id=<?= (int) $row['department_id'] ?>"
                                                method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this department?')">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                                <button type="submit" class="btn-delete">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">No departments found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>



            <!-- POSITION MANAGEMENT -->
            <section class="settings-section">
                <div class="settings-header">
                    <h3>Position Management</h3>
                    <a href="settings_positions_create.php" class="btn-add">
                        + Add Position
                    </a>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Position Name</th>
                                <th>Date Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($positions && $positions->num_rows > 0): ?>
                                <?php while ($row = $positions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= (int) $row['position_id'] ?></td>
                                        <td><?= htmlspecialchars($row['position_name']) ?></td>
                                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                                        <td>
                                            <a href="settings_positions_update.php?id=<?= (int) $row['position_id'] ?>"
                                                class="btn-update">Update</a>
                                            |
                                            <form action="settings_positions_delete.php?id=<?= (int) $row['position_id'] ?>"
                                                method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this position?')">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                                <button type="submit" class="btn-delete">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">No positions found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>