<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireHosteller();

$pdo = getDB();
$B   = BASE_URL;
$categories = $pdo->query('SELECT * FROM category ORDER BY name')->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $category_id  = (int)($_POST['category_id']  ?? 0);
        $severity     = $_POST['severity']     ?? '';
        $description  = trim($_POST['description'] ?? '');

        $valid_cats = array_map('intval', array_column($categories, 'category_id'));

        if (!$category_id || !in_array($category_id, $valid_cats)) {
            $error = 'Please select a valid category.';
        } elseif (!in_array($severity, ['Low','Medium','High'])) {
            $error = 'Invalid severity.';
        } elseif (strlen($description) < 10) {
            $error = 'Description must be at least 10 characters.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO complaint (hosteller_id, category_id, severity, description)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$_SESSION['hosteller_id'], $category_id, $severity, $description]);
            $newId = $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO complaint_status_history (complaint_id, old_status, new_status) VALUES (?, ?, ?)'
            )->execute([$newId, '', 'Pending']);

            header('Location: ' . BASE_URL . '/pages/complaint_view.php?id=' . $newId . '&created=1');
            exit;
        }
    }
}

$pageTitle = 'New Complaint';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>New Complaint</h1>
    <a href="<?= $B ?>/pages/dashboard.php" class="btn btn-sm btn-primary">← Back</a>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

<div class="card">
    <form method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        <div class="form-group">
            <label>Category</label>
            <select name="category_id" required>
                <option value="">— Select category —</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['category_id'] ?>"
                        <?= ((int)($_POST['category_id'] ?? 0) === (int)$cat['category_id']) ? 'selected' : '' ?>>
                        <?= sanitize($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Severity</label>
            <select name="severity" required>
                <option value="">— Select severity —</option>
                <?php foreach (['Low','Medium','High'] as $sev): ?>
                    <option value="<?= $sev ?>" <?= (($_POST['severity'] ?? '') === $sev) ? 'selected' : '' ?>><?= $sev ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" required minlength="10"
                placeholder="Describe your complaint in detail..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Submit Complaint</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
