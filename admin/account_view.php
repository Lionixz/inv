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
        u.last_seen,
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
        a.status AS account_status,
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
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    die("User account not found.");
}

// Escape output
function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? '—'),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Format date
function formatDate(?string $date): string
{
    if (empty($date)) {
        return '—';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date('F d, Y', $timestamp)
        : '—';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Account</title>

    <?php include __DIR__ . '/../includes/admin_head.php'; ?>

    <link rel="stylesheet" href="../public/css/index.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main>

        <div class="container">

            <h2>View Account</h2>

            <!-- Google Profile -->
            <div>

                <?php if (!empty($user['picture'])): ?>

                    <img
                        src="<?= e($user['picture']) ?>"
                        alt="Profile Picture"
                        width="90"
                        height="90">

                <?php else: ?>

                    <span>👤</span>

                <?php endif; ?>

                <div>

                    <h3><?= e($user['google_name']) ?></h3>

                    <p><?= e($user['google_email']) ?></p>

                    <p><?= e(ucfirst($user['role'])) ?></p>

                </div>

            </div>

            <!-- Google Account Information -->
            <section>

                <h3>Google Account Information</h3>

                <p>User ID: <?= e($user['user_id']) ?></p>

                <p>Google ID: <?= e($user['google_id']) ?></p>

                <p>Google Name: <?= e($user['google_name']) ?></p>

                <p>Google Email: <?= e($user['google_email']) ?></p>

                <p>Role: <?= e(ucfirst($user['role'])) ?></p>

                <p>
                    Last Seen:
                    <?= e(formatDate($user['last_seen'])) ?>
                </p>

                <p>
                    Google Account Created:
                    <?= e(formatDate($user['user_created_at'])) ?>
                </p>

            </section>

            <!-- Employee Information -->
            <section>

                <h3>Employee Information</h3>

                <?php if (!empty($user['account_id'])): ?>

                    <p>Employee ID: <?= e($user['account_id']) ?></p>

                    <p>Employee Number: <?= e($user['employee_no']) ?></p>

                    <p>Last Name: <?= e($user['last_name']) ?></p>

                    <p>First Name: <?= e($user['first_name']) ?></p>

                    <p>Surname: <?= e($user['surname']) ?></p>

                    <p>Phone: <?= e($user['phone']) ?></p>

                    <p>Department: <?= e($user['department']) ?></p>

                    <p>Position: <?= e($user['position']) ?></p>

                    <p>
                        Hire Date:
                        <?= e(formatDate($user['hire_date'])) ?>
                    </p>

                    <p>
                        Employment Status:
                        <?= e($user['account_status']) ?>
                    </p>

                    <p>
                        Employee Record Created:
                        <?= e(formatDate($user['account_created_at'])) ?>
                    </p>

                    <a href="account_update.php?user_id=<?= (int)$user['user_id'] ?>">
                        Update Employee
                    </a>

                <?php else: ?>

                    <p>No employee record found for this Google account.</p>

                    <a href="account_update.php?user_id=<?= (int)$user['user_id'] ?>">
                        Update Employee
                    </a>

                <?php endif; ?>

            </section>

        </div>

    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>