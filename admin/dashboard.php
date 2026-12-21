<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';

function getCount(mysqli $conn, string $sql): int
{
    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

$totalEmployees = getCount($conn, "SELECT COUNT(*) AS total FROM users");

$activeEmployees = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM account WHERE status = 'Active'"
);

$totalUsers = getCount($conn, "SELECT COUNT(*) AS total FROM users");

$pendingAccounts = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'pending'"
);

$totalDepartments = getCount($conn, "SELECT COUNT(*) AS total FROM departments");

$totalPositions = getCount($conn, "SELECT COUNT(*) AS total FROM positions");

$totalProjectSites = getCount($conn, "SELECT COUNT(*) AS total FROM project_sites");

$totalClients = getCount($conn, "SELECT COUNT(*) AS total FROM clients");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
    <link rel="stylesheet" href="../public/css/admin_dashboard.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>
        <div class="container">

            <div class="dashboard-header">
                <h1>Admin Dashboard</h1>
                <p>Employee and Inventory Management Overview</p>
            </div>

            <section class="dashboard-cards">

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Total Employees</h3>
                        <p><?= number_format($totalEmployees) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-green">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Active Employees</h3>
                        <p><?= number_format($activeEmployees) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-purple">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Total User Accounts</h3>
                        <p><?= number_format($totalUsers) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-orange">
                        <i class="fas fa-user-clock"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Pending Accounts</h3>
                        <p><?= number_format($pendingAccounts) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-cyan">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Departments</h3>
                        <p><?= number_format($totalDepartments) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-purple">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Positions</h3>
                        <p><?= number_format($totalPositions) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-red">
                        <i class="fas fa-hard-hat"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Project Sites</h3>
                        <p><?= number_format($totalProjectSites) ?></p>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-icon card-blue">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="dashboard-card-info">
                        <h3>Clients</h3>
                        <p><?= number_format($totalClients) ?></p>
                    </div>
                </div>

            </section>

        </div>
    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>