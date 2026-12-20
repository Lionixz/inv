<?php
require_once '../middleware/cache.php';
require_once '../middleware/checkSession.php';
require_once '../config/db.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include __DIR__ . '/../includes/user_head.php'; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <link rel="stylesheet" href="../public/css/user_index.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/user_sidebar.php'; ?>
    <main>
        <div class="container">
            <h1>User Management</h1>
            <p>Welcome to the user management page!</p>
        </div>
    </main>
</body>

<?php include __DIR__ . '/../includes/user_footer.php'; ?>

</html>