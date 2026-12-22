<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================
// INCLUDE REQUIRED FILES
// =====================================

require_once __DIR__ . '/../middleware/checkSession.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// =====================================
// GENERATE CSRF TOKEN
// =====================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =====================================
// ESCAPE OUTPUT
// =====================================

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// =====================================
// FETCH DEPARTMENTS
// =====================================

$departments = $conn->query("
    SELECT *
    FROM departments
    ORDER BY department_id DESC
");

// =====================================
// FETCH POSITIONS
// =====================================

$positions = $conn->query("
    SELECT *
    FROM positions
    ORDER BY position_id DESC
");

// =====================================
// FETCH CLIENTS
// =====================================

$clients = $conn->query("
    SELECT *
    FROM clients
    ORDER BY client_id DESC
");

// =====================================
// FETCH PROJECT SITES
// =====================================

$project_sites = $conn->query("
    SELECT
        ps.site_id,
        ps.client_id,
        ps.project_name,
        ps.location,
        ps.start_date,
        ps.end_date,
        ps.created_at,
        c.client_name,
        c.company_name
    FROM project_sites ps
    LEFT JOIN clients c ON ps.client_id = c.client_id
    ORDER BY ps.site_id DESC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Settings</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/index.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>public/css/admin_settings.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>

        <div class="container">

            <!-- PAGE HEADER -->
            <div class="settings-intro">
                <div>
                    <h1>Settings</h1>
                    <p>Manage your organization's configurations and business information.</p>
                </div>
            </div>

            <!-- SETTINGS CATEGORY NAVIGATION -->
            <nav class="settings-tabs" aria-label="Settings categories">

                <button type="button"
                    class="settings-tab active"
                    data-target="project-sites"
                    aria-selected="true">

                    <i class="fa-solid fa-location-dot"></i>
                    <span>Project Sites</span>

                </button>

                <button type="button"
                    class="settings-tab"
                    data-target="clients"
                    aria-selected="false">

                    <i class="fa-solid fa-users"></i>
                    <span>Clients</span>

                </button>

                <button type="button"
                    class="settings-tab"
                    data-target="departments"
                    aria-selected="false">

                    <i class="fa-solid fa-building"></i>
                    <span>Departments</span>

                </button>

                <button type="button"
                    class="settings-tab"
                    data-target="positions"
                    aria-selected="false">

                    <i class="fa-solid fa-briefcase"></i>
                    <span>Positions</span>

                </button>

            </nav>


            <!-- ===================================== -->
            <!-- PROJECT SITE MANAGEMENT -->
            <!-- ===================================== -->

            <div id="project-sites" class="settings-panel active">

                <section class="settings-section">

                    <div class="settings-header">

                        <div>
                            <h2>Project Site Management</h2>
                            <p>Manage project locations, schedules, and assigned clients.</p>
                        </div>

                        <a href="<?= BASE_URL ?>admin/project_sites/settings_project_sites_create.php"
                            class="btn-add">

                            <i class="fa-solid fa-plus"></i>
                            Add Project Site

                        </a>

                    </div>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Project Name</th>
                                    <th>Company</th>
                                    <th>Client</th>
                                    <th>Location</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($project_sites && $project_sites->num_rows > 0): ?>

                                    <?php while ($row = $project_sites->fetch_assoc()): ?>

                                        <tr>

                                            <td><?= (int)$row['site_id'] ?></td>

                                            <td><?= e($row['project_name']) ?></td>

                                            <td><?= e($row['company_name']) ?></td>

                                            <td><?= e($row['client_name']) ?></td>

                                            <td><?= e($row['location']) ?></td>

                                            <td><?= e($row['start_date']) ?></td>

                                            <td><?= e($row['end_date']) ?></td>

                                            <td>

                                                <a href="<?= BASE_URL ?>admin/project_sites/settings_project_sites_update.php?id=<?= (int)$row['site_id'] ?>"
                                                    class="btn-update">
                                                    Update
                                                </a>

                                                <form method="POST"
                                                    action="<?= BASE_URL ?>admin/project_sites/settings_project_sites_delete.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this project site?');">

                                                    <input type="hidden"
                                                        name="site_id"
                                                        value="<?= (int)$row['site_id'] ?>">

                                                    <input type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_token']) ?>">

                                                    <button type="submit" class="btn-delete">
                                                        Delete
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8">No project sites found.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </div>


            <!-- ===================================== -->
            <!-- CLIENT MANAGEMENT -->
            <!-- ===================================== -->

            <div id="clients" class="settings-panel">

                <section class="settings-section">

                    <div class="settings-header">

                        <div>
                            <h2>Client Management</h2>
                            <p>Manage client information and company contacts.</p>
                        </div>

                        <a href="<?= BASE_URL ?>admin/settings_clients_create.php"
                            class="btn-add">

                            <i class="fa-solid fa-plus"></i>
                            Add Client

                        </a>

                    </div>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Client Name</th>
                                    <th>Company</th>
                                    <th>Contact Person</th>
                                    <th>Contact Number</th>
                                    <th>Email</th>
                                    <th>Address</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($clients && $clients->num_rows > 0): ?>

                                    <?php while ($row = $clients->fetch_assoc()): ?>

                                        <tr>

                                            <td><?= (int)$row['client_id'] ?></td>

                                            <td><?= e($row['client_name']) ?></td>

                                            <td><?= e($row['company_name']) ?></td>

                                            <td><?= e($row['contact_person']) ?></td>

                                            <td><?= e($row['contact_number']) ?></td>

                                            <td><?= e($row['contact_email']) ?></td>

                                            <td><?= e($row['address']) ?></td>

                                            <td>

                                                <a href="<?= BASE_URL ?>admin/settings_clients_update.php?id=<?= (int)$row['client_id'] ?>"
                                                    class="btn-update">
                                                    Update
                                                </a>

                                                <form method="POST"
                                                    action="<?= BASE_URL ?>admin/settings_clients_delete.php"
                                                    style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this client?');">

                                                    <input type="hidden"
                                                        name="client_id"
                                                        value="<?= (int)$row['client_id'] ?>">

                                                    <input type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_token']) ?>">

                                                    <button type="submit" class="btn-delete">
                                                        Delete
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8">No clients found.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </div>


            <!-- ===================================== -->
            <!-- DEPARTMENT MANAGEMENT -->
            <!-- ===================================== -->

            <div id="departments" class="settings-panel">

                <section class="settings-section">

                    <div class="settings-header">

                        <div>
                            <h2>Department Management</h2>
                            <p>Manage company departments and organizational structure.</p>
                        </div>

                        <a href="<?= BASE_URL ?>admin/settings_departments_create.php"
                            class="btn-add">

                            <i class="fa-solid fa-plus"></i>
                            Add Department

                        </a>

                    </div>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Department Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($departments && $departments->num_rows > 0): ?>

                                    <?php while ($row = $departments->fetch_assoc()): ?>

                                        <tr>

                                            <td><?= (int)$row['department_id'] ?></td>

                                            <td><?= e($row['department_name']) ?></td>

                                            <td>

                                                <a href="<?= BASE_URL ?>admin/settings_departments_update.php?id=<?= (int)$row['department_id'] ?>"
                                                    class="btn-update">
                                                    Update
                                                </a>

                                                <form method="POST"
                                                    action="<?= BASE_URL ?>admin/settings_departments_delete.php"
                                                    style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this department?');">

                                                    <input type="hidden"
                                                        name="department_id"
                                                        value="<?= (int)$row['department_id'] ?>">

                                                    <input type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_token']) ?>">

                                                    <button type="submit" class="btn-delete">
                                                        Delete
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="3">No departments found.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </div>


            <!-- ===================================== -->
            <!-- POSITION MANAGEMENT -->
            <!-- ===================================== -->

            <div id="positions" class="settings-panel">

                <section class="settings-section">

                    <div class="settings-header">

                        <div>
                            <h2>Position Management</h2>
                            <p>Manage employee job titles and positions.</p>
                        </div>

                        <a href="<?= BASE_URL ?>admin/settings_positions_create.php"
                            class="btn-add">

                            <i class="fa-solid fa-plus"></i>
                            Add Position

                        </a>

                    </div>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Position Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($positions && $positions->num_rows > 0): ?>

                                    <?php while ($row = $positions->fetch_assoc()): ?>

                                        <tr>

                                            <td><?= (int)$row['position_id'] ?></td>

                                            <td><?= e($row['position_name']) ?></td>

                                            <td>

                                                <a href="<?= BASE_URL ?>admin/settings_positions_update.php?id=<?= (int)$row['position_id'] ?>"
                                                    class="btn-update">
                                                    Update
                                                </a>

                                                <form method="POST"
                                                    action="<?= BASE_URL ?>admin/settings_positions_delete.php"
                                                    style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this position?');">

                                                    <input type="hidden"
                                                        name="position_id"
                                                        value="<?= (int)$row['position_id'] ?>">

                                                    <input type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_token']) ?>">

                                                    <button type="submit" class="btn-delete">
                                                        Delete
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="3">No positions found.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </div>

        </div>

    </main>

    <!-- TAB NAVIGATION -->
    <script src="<?= BASE_URL ?>public/js/admin_tab_navigation.js"></script>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>