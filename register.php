<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedInHosteller()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $pass  = $_POST['password']   ?? '';
        $pass2 = $_POST['password2']  ?? '';

        if (!$name || !$email || !$phone || !$pass) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($pass) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($pass !== $pass2) {
            $error = 'Passwords do not match.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT hosteller_id FROM hosteller WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already registered.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins  = $pdo->prepare(
                    'INSERT INTO hosteller (name, email, phone, password) VALUES (?, ?, ?, ?)'
                );
                $ins->execute([$name, $email, $phone, $hash]);
                $success = 'Registration successful! You can now log in.';
            }
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
$B = BASE_URL;
?>

<div class="auth-wrap">
    <h1>Create Account</h1>

    <?php if ($error):   ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <div class="card">
        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" required maxlength="100"
                       value="<?= sanitize($_POST['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required maxlength="150"
                       value="<?= sanitize($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone" required maxlength="20"
                       value="<?= sanitize($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="password2" required minlength="6">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Register</button>
        </form>
    </div>
    <p style="text-align:center; font-size:.9rem;">
        Already have an account? <a href="<?= $B ?>/login.php">Login →</a>
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
