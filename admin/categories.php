<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo     = getDB();
$B       = BASE_URL;
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $act  = $_POST['action'] ?? '';
        $name = trim($_POST['name'] ?? '');

        if ($act === 'add') {
            if (strlen($name) < 2) {
                $error = 'Category name must be at least 2 characters.';
            } else {
                try {
                    $pdo->prepare('INSERT INTO category (name) VALUES (?)')->execute([$name]);
                    $success = 'Category "' . sanitize($name) . '" added.';
                } catch (PDOException $e) {
                    $error = 'Category already exists.';
                }
            }
        } elseif ($act === 'delete') {
            $cid = (int)($_POST['category_id'] ?? 0);
            $c = $pdo->prepare('SELECT COUNT(*) FROM complaint WHERE category_id = ?');
            $c->execute([$cid]);
            if ($c->fetchColumn() > 0) {
                $error = 'Cannot delete: category is in use by existing complaints.';
            } else {
                $pdo->prepare('DELETE FROM category WHERE category_id = ?')->execute([$cid]);
                $success = 'Category deleted.';
            }
        }
    }
}

$categories = $pdo->query(
    'SELECT cat.*, COUNT(c.complaint_id) AS complaint_count
     FROM category cat
     LEFT JOIN complaint c ON c.category_id = cat.category_id
     GROUP BY cat.category_id ORDER BY cat.name'
)->fetchAll();

$pageTitle = 'Manage Categories';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Manage Categories</h1>
    <a href="<?= $B ?>/admin/dashboard.php" class="btn btn-sm btn-primary">← Dashboard</a>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

<div class="card">
    <h2>Add Category</h2>
    <form method="POST" style="display:flex; gap:1rem; align-items:flex-end">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-group" style="flex:1; margin:0">
            <label>Category Name</label>
            <input type="text" name="name" required maxlength="100" placeholder="e.g. Pest Control">
        </div>
        <button type="submit" class="btn btn-primary">Add</button>
    </form>
</div>

<div class="card">
    <h2>Existing Categories</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Name</th><th>Complaints</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= (int)$cat['category_id'] ?></td>
                <td><?= sanitize($cat['name']) ?></td>
                <td><?= (int)$cat['complaint_count'] ?></td>
                <td>
                    <?php if ((int)$cat['complaint_count'] === 0): ?>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger"
                            data-confirm="Delete category &quot;<?= sanitize($cat['name']) ?>&quot;?">
                            Delete
                        </button>
                    </form>
                    <?php else: ?>
                        <span style="color:var(--muted); font-size:.8rem">In use</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
