<?php
// Usage: include at the top of every page after requiring auth.php + db.php
$pageTitle = $pageTitle ?? 'Hostel Complaint System';
$B = BASE_URL; // shorthand
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> | HCS</title>
    <link rel="stylesheet" href="<?= $B ?>/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="brand" href="<?= $B ?>/">🏠 Hostel CMS</a>
    <div class="nav-links">
        <?php if (isLoggedInHosteller()): ?>
            <a href="<?= $B ?>/pages/dashboard.php">Dashboard</a>
            <a href="<?= $B ?>/pages/complaint_new.php">New Complaint</a>
            <a href="<?= $B ?>/pages/my_complaints.php">My Complaints</a>
            <a href="<?= $B ?>/logout.php" class="btn-logout">Logout</a>
        <?php elseif (isLoggedInAdmin()): ?>
            <a href="<?= $B ?>/admin/dashboard.php">Admin Panel</a>
            <a href="<?= $B ?>/admin/complaints.php">All Complaints</a>
            <a href="<?= $B ?>/admin/categories.php">Categories</a>
            <a href="<?= $B ?>/admin/logout.php" class="btn-logout">Logout</a>
        <?php else: ?>
            <a href="<?= $B ?>/login.php">Login</a>
            <a href="<?= $B ?>/register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
