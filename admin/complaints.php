<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();
$B   = BASE_URL;

$filter_status   = $_GET['status']   ?? '';
$filter_severity = $_GET['severity'] ?? '';
$filter_cat      = (int)($_GET['category'] ?? 0);
$search          = trim($_GET['search'] ?? '');

$where  = ['1=1'];
$params = [];

if ($filter_status)   { $where[] = 'c.current_status = ?'; $params[] = $filter_status; }
if ($filter_severity) { $where[] = 'c.severity = ?';       $params[] = $filter_severity; }
if ($filter_cat)      { $where[] = 'c.category_id = ?';    $params[] = $filter_cat; }
if ($search) {
    $where[]  = '(h.name LIKE ? OR c.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    'SELECT c.complaint_id, c.severity, c.current_status, c.created_at,
            c.description, cat.name AS category, h.name AS hosteller
     FROM complaint c
     JOIN category  cat ON c.category_id  = cat.category_id
     JOIN hosteller h   ON c.hosteller_id = h.hosteller_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY c.created_at DESC'
);
$stmt->execute($params);
$complaints = $stmt->fetchAll();
$categories = $pdo->query('SELECT * FROM category ORDER BY name')->fetchAll();

$pageTitle = 'All Complaints';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>All Complaints (<?= count($complaints) ?>)</h1>
    <a href="<?= $B ?>/admin/dashboard.php" class="btn btn-sm btn-primary">← Dashboard</a>
</div>

<div class="card" style="padding:1rem">
    <form method="GET" style="display:flex; gap:.75rem; flex-wrap:wrap; align-items:flex-end">
        <div class="form-group" style="margin:0; flex:1; min-width:120px">
            <label>Search</label>
            <input type="text" name="search" placeholder="Hosteller / desc" value="<?= sanitize($search) ?>">
        </div>
        <div class="form-group" style="margin:0; flex:1; min-width:120px">
            <label>Status</label>
            <select name="status">
                <option value="">All</option>
                <?php foreach (['Pending','In Progress','Resolved','Rejected'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0; flex:1; min-width:120px">
            <label>Severity</label>
            <select name="severity">
                <option value="">All</option>
                <?php foreach (['Low','Medium','High'] as $sv): ?>
                    <option value="<?= $sv ?>" <?= ($filter_severity === $sv) ? 'selected' : '' ?>><?= $sv ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0; flex:1; min-width:120px">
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
        <a href="<?= $B ?>/admin/complaints.php" class="btn btn-sm">Clear</a>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
    <?php if ($complaints): ?>
    <table>
        <thead><tr><th>#</th><th>Hosteller</th><th>Category</th><th>Severity</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($complaints as $c):
            $sc = match($c['current_status']) {
                'In Progress' => 'inprogress', 'Resolved' => 'resolved',
                'Rejected' => 'rejected', default => 'pending'
            };
        ?>
            <tr>
                <td><?= (int)$c['complaint_id'] ?></td>
                <td><?= sanitize($c['hosteller']) ?></td>
                <td><?= sanitize($c['category']) ?></td>
                <td><span class="badge badge-<?= strtolower($c['severity']) ?>"><?= sanitize($c['severity']) ?></span></td>
                <td><span class="badge badge-<?= $sc ?>"><?= sanitize($c['current_status']) ?></span></td>
                <td><?= sanitize(date('d M Y', strtotime($c['created_at']))) ?></td>
                <td><a href="<?= $B ?>/admin/complaint_detail.php?id=<?= (int)$c['complaint_id'] ?>" class="btn btn-sm btn-primary">Manage</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="color:var(--muted); text-align:center; padding:2rem">No complaints found.</p>
    <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
