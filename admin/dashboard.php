<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();
$B   = BASE_URL;

$stats = $pdo->query(
    'SELECT COUNT(*) AS total,
        SUM(current_status = "Pending")     AS pending,
        SUM(current_status = "In Progress") AS in_progress,
        SUM(current_status = "Resolved")    AS resolved,
        SUM(current_status = "Rejected")    AS rejected
     FROM complaint'
)->fetch();

$latest = $pdo->query(
    'SELECT c.complaint_id, c.severity, c.current_status, c.created_at,
            c.description, cat.name AS category, h.name AS hosteller
     FROM complaint c
     JOIN category  cat ON c.category_id  = cat.category_id
     JOIN hosteller h   ON c.hosteller_id = h.hosteller_id
     ORDER BY c.created_at DESC LIMIT 10'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Admin Dashboard</h1>
    <a href="<?= $B ?>/admin/complaints.php" class="btn btn-primary">Manage All Complaints</a>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-number"><?= (int)$stats['total'] ?></div><div class="stat-label">Total</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--warning)"><?= (int)$stats['pending'] ?></div><div class="stat-label">Pending</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--info)"><?= (int)$stats['in_progress'] ?></div><div class="stat-label">In Progress</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--success)"><?= (int)$stats['resolved'] ?></div><div class="stat-label">Resolved</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--danger)"><?= (int)$stats['rejected'] ?></div><div class="stat-label">Rejected</div></div>
</div>

<div class="card">
    <h2>Latest Complaints</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Hosteller</th><th>Category</th><th>Severity</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($latest as $c):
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
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
