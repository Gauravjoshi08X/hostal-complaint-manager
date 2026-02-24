<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();
$B   = BASE_URL;
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category, h.name AS hosteller_name, h.email, h.phone
     FROM complaint c
     JOIN category  cat ON c.category_id  = cat.category_id
     JOIN hosteller h   ON c.hosteller_id = h.hosteller_id
     WHERE c.complaint_id = ?'
);
$stmt->execute([$id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    http_response_code(404);
    echo '<p style="padding:2rem">Complaint not found.</p>';
    exit;
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action_type'] ?? '';

        if ($action === 'update_status') {
            $new_status = $_POST['new_status'] ?? '';
            if (!in_array($new_status, ['Pending','In Progress','Resolved','Rejected'])) {
                $error = 'Invalid status.';
            } elseif ($new_status === $complaint['current_status']) {
                $error = 'Status is already ' . $new_status;
            } else {
                $old_status = $complaint['current_status'];
                $pdo->prepare('UPDATE complaint SET current_status = ? WHERE complaint_id = ?')
                    ->execute([$new_status, $id]);
                $pdo->prepare(
                    'INSERT INTO complaint_status_history (complaint_id, old_status, new_status) VALUES (?, ?, ?)'
                )->execute([$id, $old_status, $new_status]);
                $complaint['current_status'] = $new_status;
                $success = 'Status updated to "' . $new_status . '".';
            }

        } elseif ($action === 'add_action') {
            $action_text = trim($_POST['action_text'] ?? '');
            if (strlen($action_text) < 5) {
                $error = 'Note must be at least 5 characters.';
            } else {
                $pdo->prepare(
                    'INSERT INTO complaint_action (complaint_id, action_text) VALUES (?, ?)'
                )->execute([$id, $action_text]);
                $success = 'Action note added.';
            }
        }
    }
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

$pageTitle = 'Manage Complaint #' . $id;
require_once __DIR__ . '/../includes/header.php';

$sc = match($complaint['current_status']) {
    'In Progress' => 'inprogress', 'Resolved' => 'resolved',
    'Rejected' => 'rejected', default => 'pending'
};
?>

<?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

<div class="page-header">
    <h1>Complaint #<?= $id ?></h1>
    <a href="<?= $B ?>/admin/complaints.php" class="btn btn-sm btn-primary">← All Complaints</a>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem">
    <div class="card">
        <h2>Details</h2>
        <table>
            <tr><th>Hosteller</th><td><?= sanitize($complaint['hosteller_name']) ?></td></tr>
            <tr><th>Email</th>    <td><?= sanitize($complaint['email']) ?></td></tr>
            <tr><th>Phone</th>    <td><?= sanitize($complaint['phone']) ?></td></tr>
            <tr><th>Category</th> <td><?= sanitize($complaint['category']) ?></td></tr>
            <tr><th>Severity</th> <td><span class="badge badge-<?= strtolower($complaint['severity']) ?>"><?= sanitize($complaint['severity']) ?></span></td></tr>
            <tr><th>Status</th>   <td><span class="badge badge-<?= $sc ?>"><?= sanitize($complaint['current_status']) ?></span></td></tr>
            <tr><th>Filed</th>    <td><?= sanitize(date('d M Y, H:i', strtotime($complaint['created_at']))) ?></td></tr>
        </table>
        <p style="margin-top:1rem; line-height:1.7"><?= nl2br(sanitize($complaint['description'])) ?></p>
    </div>

    <div>
        <div class="card">
            <h2>Update Status</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="action_type" value="update_status">
                <div class="form-group">
                    <label>New Status</label>
                    <select name="new_status">
                        <?php foreach (['Pending','In Progress','Resolved','Rejected'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($complaint['current_status'] === $st) ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>

        <div class="card">
            <h2>Add Action Note</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="action_type" value="add_action">
                <div class="form-group">
                    <label>Note</label>
                    <textarea name="action_text" placeholder="e.g. Electrician dispatched, will visit tomorrow" required></textarea>
                </div>
                <button type="submit" class="btn btn-success">Add Note</button>
            </form>
        </div>
    </div>
</div>

<?php if ($actions): ?>
<div class="card">
    <h2>Action Notes</h2>
    <?php foreach ($actions as $a): ?>
        <div style="border-left:3px solid var(--success); padding:.5rem 1rem; margin-bottom:.75rem; background:#f0fdf4; border-radius:4px;">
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
