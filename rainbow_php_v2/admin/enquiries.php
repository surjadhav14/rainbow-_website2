<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $pdo->prepare("UPDATE enquiries SET status=? WHERE id=?")->execute([$_POST['status'], $_POST['id']]);
    header('Location: enquiries.php?updated=1'); exit;
}
// Handle delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM enquiries WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: enquiries.php?deleted=1'); exit;
}

// View single
$viewing = null;
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM enquiries WHERE id=?");
    $stmt->execute([(int)$_GET['view']]);
    $viewing = $stmt->fetch();
    if ($viewing && $viewing['status'] === 'New') {
        $pdo->prepare("UPDATE enquiries SET status='Read' WHERE id=?")->execute([$viewing['id']]);
        $viewing['status'] = 'Read';
    }
}

// Search/filter
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$where = []; $params = [];
if ($search) { $where[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ?)"; $p = "%$search%"; $params = array_merge($params, [$p, $p, $p]); }
if ($statusFilter) { $where[] = "status = ?"; $params[] = $statusFilter; }
$sql = "SELECT * FROM enquiries" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$enquiries = $stmt->fetchAll();

// CSV Export — must run before any HTML output (layout.php) is sent
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="rainbow_enquiries_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['#','Date','Name','Email','Phone','Company','Subject','Message','Status','IP']);
    foreach ($enquiries as $i => $e) {
        fputcsv($out, [$i+1, $e['created_at'], $e['name'], $e['email'], $e['phone'], $e['company'], $e['subject'], $e['message'], $e['status'], $e['ip_address']]);
    }
    fclose($out); exit;
}

$pageTitle = 'Enquiries';
include 'layout.php';
?>
<div class="admin-header-row">
  <div><h1>Enquiries</h1><p>All contact form submissions — real-time from the website.</p></div>
  <div style="display:flex;gap:8px;">
    <a href="enquiries.php?export=csv" class="btn-sm btn-success-sm"><i class="fas fa-download"></i> Export CSV</a>
  </div>
</div>

<?php if (isset($_GET['updated'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Status updated successfully.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Enquiry deleted.</div><?php endif; ?>

<?php if ($viewing): ?>
<!-- VIEW MODAL INLINE -->
<div class="detail-panel">
  <div class="detail-panel-header">
    <h3><i class="fas fa-envelope-open"></i> Enquiry from <?= htmlspecialchars($viewing['name']) ?></h3>
    <a href="enquiries.php" class="btn-sm btn-outline-sm"><i class="fas fa-arrow-left"></i> Back</a>
  </div>
  <div class="detail-grid">
    <div class="detail-body">
      <div class="detail-row-item"><i class="fas fa-user"></i><div><strong>Name</strong><p><?= htmlspecialchars($viewing['name']) ?></p></div></div>
      <div class="detail-row-item"><i class="fas fa-envelope"></i><div><strong>Email</strong><p><a href="mailto:<?= htmlspecialchars($viewing['email']) ?>"><?= htmlspecialchars($viewing['email']) ?></a></p></div></div>
      <div class="detail-row-item"><i class="fas fa-phone"></i><div><strong>Phone</strong><p><?= htmlspecialchars($viewing['phone'] ?: '—') ?></p></div></div>
      <div class="detail-row-item"><i class="fas fa-building"></i><div><strong>Company</strong><p><?= htmlspecialchars($viewing['company'] ?: '—') ?></p></div></div>
      <div class="detail-row-item"><i class="fas fa-tag"></i><div><strong>Subject</strong><p><?= htmlspecialchars($viewing['subject'] ?: '—') ?></p></div></div>
      <div class="detail-row-item"><i class="fas fa-calendar"></i><div><strong>Received</strong><p><?= date('d M Y, H:i', strtotime($viewing['created_at'])) ?></p></div></div>
      <div class="detail-msg"><strong>Message</strong><div class="msg-body"><?= nl2br(htmlspecialchars($viewing['message'])) ?></div></div>
    </div>
    <div class="detail-actions-panel">
      <h4>Update Status</h4>
      <form method="POST">
        <input type="hidden" name="id" value="<?= $viewing['id'] ?>" />
        <input type="hidden" name="update_status" value="1" />
        <select name="status" class="status-select">
          <?php foreach (['New','Read','Replied','Closed'] as $st): ?>
          <option <?= $viewing['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-sm btn-primary-sm" style="width:100%;margin-top:10px;justify-content:center;"><i class="fas fa-save"></i> Update</button>
      </form>
      <hr style="border-color:var(--border);margin:20px 0;" />
      <a href="mailto:<?= htmlspecialchars($viewing['email']) ?>" class="btn-sm btn-success-sm" style="width:100%;justify-content:center;"><i class="fas fa-reply"></i> Reply by Email</a>
      <?php if (!empty($viewing['phone'])): ?>
      <a href="tel:<?= htmlspecialchars($viewing['phone']) ?>" class="btn-sm btn-outline-sm" style="width:100%;justify-content:center;margin-top:8px;"><i class="fas fa-phone"></i> Call</a>
      <?php endif; ?>
      <a href="enquiries.php?delete=<?= $viewing['id'] ?>" class="btn-sm btn-danger-sm" style="width:100%;justify-content:center;margin-top:8px;" data-confirm="Delete this enquiry permanently?"><i class="fas fa-trash"></i> Delete</a>
    </div>
  </div>
</div>
<?php else: ?>
<!-- ENQUIRIES LIST -->
<div class="table-card">
  <div class="table-header-row">
    <h3>All Enquiries (<?= count($enquiries) ?>)</h3>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <form method="GET" style="display:flex;gap:8px;">
        <input class="search-input" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="🔍 Search name, email, subject..." />
        <select name="status" class="search-input" style="min-width:120px;">
          <option value="">All Status</option>
          <?php foreach (['New','Read','Replied','Closed'] as $st): ?>
          <option <?= $statusFilter===$st?'selected':'' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-search"></i></button>
        <?php if ($search || $statusFilter): ?>
        <a href="enquiries.php" class="btn-sm btn-outline-sm"><i class="fas fa-times"></i></a>
        <?php endif; ?>
      </form>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Date</th><th>Name</th><th>Contact</th><th>Subject</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($enquiries as $i => $e): ?>
      <tr class="<?= $e['status']==='New'?'row-new':'' ?>">
        <td><?= $i+1 ?></td>
        <td style="white-space:nowrap;"><?= date('d M Y', strtotime($e['created_at'])) ?><br><small><?= date('H:i', strtotime($e['created_at'])) ?></small></td>
        <td>
          <strong><?= htmlspecialchars($e['name']) ?></strong>
          <?= $e['company'] ? '<br><small style="color:var(--muted);">'.htmlspecialchars($e['company']).'</small>' : '' ?>
        </td>
        <td>
          <?= htmlspecialchars($e['email']) ?>
          <?= $e['phone'] ? '<br><small>'.htmlspecialchars($e['phone']).'</small>' : '' ?>
        </td>
        <td><?= htmlspecialchars($e['subject'] ?: '—') ?></td>
        <td><span class="badge <?= strtolower($e['status']) ?>"><?= $e['status'] ?></span></td>
        <td>
          <div class="action-btns">
            <a href="enquiries.php?view=<?= $e['id'] ?>" class="icon-btn" title="View"><i class="fas fa-eye"></i></a>
            <a href="mailto:<?= htmlspecialchars($e['email']) ?>" class="icon-btn" title="Reply"><i class="fas fa-reply"></i></a>
            <a href="enquiries.php?delete=<?= $e['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Delete this enquiry?"><i class="fas fa-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$enquiries): ?><tr><td colspan="7" class="no-data"><i class="fas fa-inbox"></i><br>No enquiries found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include 'layout_end.php'; ?>