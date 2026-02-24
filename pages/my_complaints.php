<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireHosteller();

$pdo = getDB();
$hid = $_SESSION['hosteller_id'];
$B   = BASE_URL;

$filter_status = $_GET['status']   ?? '';
$filter_cat    = (int)($_GET['category'] ?? 0);

$where  = ['c.hosteller_id = ?'];
$params = [$hid];

if ($filter_status) { $where[] = 'c.current_status = ?'; $params[] = $filter_status; }
if ($filter_cat)    { $where[] = 'c.category_id = ?';    $params[] = $filter_cat; }

$stmt = $pdo->prepare(
    'SELECT c.complaint_id, c.severity, c.current_status, c.created_at,
            c.description, cat.name AS category
     FROM complaint c
     JOIN category cat ON c.category_id = cat.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY c.created_at DESC'
);
$stmt->execute($params);
$complaints = $stmt->fetchAll();
$categories = $pdo->query('SELECT * FROM category ORDER BY name')->fetchAll();

$pageTitle = 'My Complaints';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>My Complaints</h1>
    <a href="<?= $B ?>/pages/complaint_new.php" class="btn btn-primary">+ New</a>
</div>

<div class="card" style="padding:1rem">
    <form method="GET" style="display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end">
        <div class="form-group" style="margin:0; flex:1; min-width:150px">
            <label>Status</label>
            <select name="status">
                <option value="">All</option>
                <?php foreach (['Pending','In Progress','Resolved','Rejected'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0; flex:1; min-width:150px">
            <label>Category</label>
            <select name="category">
                <option value="">All</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['category_id'] ?>"
                        <?= ($filter_cat === (int)$cat['category_id']) ? 'selected' : '' ?>>
                        <?= sanitize($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Filter</button>
        <a href="<?= $B ?>/pages/my_complaints.php" class="btn btn-sm">Clear</a>
    </form>
</div>

<div class="card">
    <?php if ($complaints): ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Category</th><th>Description</th><th>Severity</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($complaints as $c):
            $sc = match($c['current_status']) {
                'In Progress' => 'inprogress', 'Resolved' => 'resolved',
                'Rejected' => 'rejected', default => 'pending'
            };
        ?>
            <tr>
                <td><?= (int)$c['complaint_id'] ?></td>
                <td><?= sanitize($c['category']) ?></td>
                <td><?= sanitize(mb_strimwidth($c['description'], 0, 60, '…')) ?></td>
                <td><span class="badge badge-<?= strtolower($c['severity']) ?>"><?= sanitize($c['severity']) ?></span></td>
                <td><span class="badge badge-<?= $sc ?>"><?= sanitize($c['current_status']) ?></span></td>
                <td><?= sanitize(date('d M Y', strtotime($c['created_at']))) ?></td>
                <td><a href="<?= $B ?>/pages/complaint_view.php?id=<?= (int)$c['complaint_id'] ?>" class="btn btn-sm btn-primary">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
        <p style="color:var(--muted); text-align:center; padding:2rem 0;">No complaints found.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
