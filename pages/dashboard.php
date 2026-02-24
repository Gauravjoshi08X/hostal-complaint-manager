<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireHosteller();

$pdo = getDB();
$hid = $_SESSION['hosteller_id'];
$B   = BASE_URL;

$stats = $pdo->prepare(
    'SELECT COUNT(*) AS total,
        SUM(current_status = "Pending")     AS pending,
        SUM(current_status = "In Progress") AS in_progress,
        SUM(current_status = "Resolved")    AS resolved
     FROM complaint WHERE hosteller_id = ?'
);
$stats->execute([$hid]);
$s = $stats->fetch();

$recent = $pdo->prepare(
    'SELECT c.complaint_id, c.description, c.severity, c.current_status,
            c.created_at, cat.name AS category
     FROM complaint c
     JOIN category cat ON c.category_id = cat.category_id
     WHERE c.hosteller_id = ?
     ORDER BY c.created_at DESC LIMIT 5'
);
$recent->execute([$hid]);
$complaints = $recent->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>👋 Hello, <?= sanitize($_SESSION['hosteller_name']) ?></h1>
    <a href="<?= $B ?>/pages/complaint_new.php" class="btn btn-primary">+ New Complaint</a>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-number"><?= (int)$s['total'] ?></div><div class="stat-label">Total</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--warning)"><?= (int)$s['pending'] ?></div><div class="stat-label">Pending</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--info)"><?= (int)$s['in_progress'] ?></div><div class="stat-label">In Progress</div></div>
    <div class="stat-card"><div class="stat-number" style="color:var(--success)"><?= (int)$s['resolved'] ?></div><div class="stat-label">Resolved</div></div>
</div>

<div class="card">
    <h2>Recent Complaints</h2>
    <?php if ($complaints): ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>#</th><th>Category</th><th>Description</th><th>Severity</th><th>Status</th><th>Date</th><th></th></tr>
        </thead>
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
                <td><?= sanitize(mb_strimwidth($c['description'], 0, 50, '…')) ?></td>
                <td><span class="badge badge-<?= strtolower($c['severity']) ?>"><?= sanitize($c['severity']) ?></span></td>
                <td><span class="badge badge-<?= $sc ?>"><?= sanitize($c['current_status']) ?></span></td>
                <td><?= sanitize(date('d M Y', strtotime($c['created_at']))) ?></td>
                <td><a href="<?= $B ?>/pages/complaint_view.php?id=<?= (int)$c['complaint_id'] ?>" class="btn btn-sm btn-primary">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p style="margin-top:.75rem; font-size:.85rem;">
        <a href="<?= $B ?>/pages/my_complaints.php">View all complaints →</a>
    </p>
    <?php else: ?>
        <p style="color:var(--muted); text-align:center; padding:2rem 0;">
            No complaints yet. <a href="<?= $B ?>/pages/complaint_new.php">Raise one now.</a>
        </p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
