<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedInHosteller()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}
if (isLoggedInAdmin()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$pageTitle = 'Welcome';
require_once __DIR__ . '/includes/header.php';
$B = BASE_URL;
?>

<div style="text-align:center; padding: 4rem 1rem;">
    <h1 style="font-size:2.5rem; margin-bottom:1rem;">🏠 Hostel Complaint System</h1>
    <p style="color:var(--muted); max-width:480px; margin:0 auto 2rem;">
        Raise, track, and resolve hostel complaints efficiently.
    </p>
    <a href="<?= $B ?>/register.php" class="btn btn-primary" style="margin-right:.75rem;">Register</a>
    <a href="<?= $B ?>/login.php"    class="btn btn-primary">Login</a>
    <p style="margin-top:1.5rem; font-size:.85rem;">
        Admin? <a href="<?= $B ?>/admin/login.php">Admin Login →</a>
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
