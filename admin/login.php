<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedInAdmin()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $pass     = $_POST['password'] ?? '';

        if (!$username || !$pass) {
            $error = 'Please fill all fields.';
        } else {
            $pdo  = getDB();
            $stmt = $pdo->prepare('SELECT * FROM admin WHERE username = ?');
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($pass, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']   = $admin['admin_id'];
                $_SESSION['admin_name'] = $admin['username'];
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
                exit;
            } else {
                $error = 'Invalid credentials.';
            }
        }
    }
}

$pageTitle = 'Admin Login';
require_once __DIR__ . '/../includes/header.php';
$B = BASE_URL;
?>

<div class="auth-wrap">
    <h1>🔐 Admin Login</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required autofocus
                       value="<?= sanitize($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Login</button>
        </form>
    </div>
    <p style="text-align:center; font-size:.85rem; color:var(--muted)">
        Default: admin / admin123 — change after first login!
    </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
