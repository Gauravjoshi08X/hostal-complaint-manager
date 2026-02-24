<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireHosteller();

$pdo = getDB();
$B   = BASE_URL;
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category, h.name AS hosteller_name
     FROM complaint c
     JOIN category  cat ON c.category_id  = cat.category_id
     JOIN hosteller h   ON c.hosteller_id = h.hosteller_id
     WHERE c.complaint_id = ? AND c.hosteller_id = ?'
);
$stmt->execute([$id, $_SESSION['hosteller_id']]);
$complaint = $stmt->fetch();

if (!$complaint) {
    http_response_code(404);
    echo '<p style="padding:2rem">Complaint not found.</p>';
    exit;
}

$history = $pdo->prepare(
    'SELECT * FROM complaint_status_history WHERE complaint_id = ? ORDER BY changed_at ASC'
);
$history->execute([$id]);
$history = $history->fetchAll();

$actions = $pdo->prepare(
    'SELECT * FROM complaint_action WHERE complaint_id = ? ORDER BY action_time ASC'
);
$actions->execute([$id]);
$actions = $actions->fetchAll();

$pageTitle = 'Complaint #' . $id;
require_once __DIR__ . '/../includes/header.php';

$sc = match($complaint['current_status']) {
    'In Progress' => 'inprogress', 'Resolved' => 'resolved',
    'Rejected' => 'rejected', default => 'pending'
};
?>

<?php if ($_GET['created'] ?? false): ?>
    <div class="alert alert-success">Complaint submitted successfully!</div>
<?php endif; ?>

<div class="page-header">
    <h1>Complaint #<?= $id ?></h1>
    <a href="<?= $B ?>/pages/my_complaints.php" class="btn btn-sm btn-primary">← All Complaints</a>
</div>

<div class="card">
    <table style="max-width:600px">
        <tr><th>Category</th>   <td><?= sanitize($complaint['category']) ?></td></tr>
        <tr><th>Severity</th>   <td><span class="badge badge-<?= strtolower($complaint['severity']) ?>"><?= sanitize($complaint['severity']) ?></span></td></tr>
        <tr><th>Status</th>     <td><span class="badge badge-<?= $sc ?>"><?= sanitize($complaint['current_status']) ?></span></td></tr>
        <tr><th>Filed on</th>   <td><?= sanitize(date('d M Y, H:i', strtotime($complaint['created_at']))) ?></td></tr>
        <tr><th>Description</th><td><?= nl2br(sanitize($complaint['description'])) ?></td></tr>
    </table>
</div>

<?php if ($actions): ?>
<div class="card">
    <h2>Admin Notes</h2>
    <?php foreach ($actions as $a): ?>
        <div style="border-left:3px solid var(--primary); padding:.5rem 1rem; margin-bottom:.75rem; background:#f8fafc; border-radius:4px;">
            <p><?= nl2br(sanitize($a['action_text'])) ?></p>
            <small style="color:var(--muted)"><?= sanitize(date('d M Y, H:i', strtotime($a['action_time']))) ?></small>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <h2>Status History</h2>
    <ul class="timeline">
        <?php foreach ($history as $h): ?>
            <li>
                <?php if ($h['old_status']): ?>
                    <strong><?= sanitize($h['old_status']) ?> → <?= sanitize($h['new_status']) ?></strong>
                <?php else: ?>
                    <strong>Complaint created</strong> (<?= sanitize($h['new_status']) ?>)
                <?php endif; ?>
                <span class="ts-time"><?= sanitize(date('d M Y, H:i', strtotime($h['changed_at']))) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
