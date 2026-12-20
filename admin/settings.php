<?php
include_once __DIR__ . '/../middleware/checkSession.php';
include __DIR__ . '/../config/db.php';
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

            <?php include __DIR__ . '/../admin/settings_category.php'; ?>

        </div>
    </main>

    <?php include __DIR__ . '/../includes/admin_footer.php'; ?>

</body>

</html>