<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();
$totalEnq   = $pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();
$newEnq     = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status='New'")->fetchColumn();
$repliedEnq = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status='Replied'")->fetchColumn();
$closedEnq  = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status='Closed'")->fetchColumn();
$recent     = $pdo->query("SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 8")->fetchAll();
$todayEnq   = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$pageTitle  = 'Dashboard';
include 'layout.php';
?>
<div class="admin-header-row">
  <div>
    <h1>Dashboard</h1>
    <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></strong> — <?= date('l, d F Y') ?></p>
  </div>
  <a href="enquiries.php" class="btn-sm btn-primary-sm"><i class="fas fa-inbox"></i> View All Enquiries</a>
</div>

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon red"><i class="fas fa-inbox"></i></div>
    <div><div class="stat-val"><?= $totalEnq ?></div><div class="stat-label">Total Enquiries</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-bell"></i></div>
    <div><div class="stat-val"><?= $newEnq ?></div><div class="stat-label">New / Unread</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
    <div><div class="stat-val"><?= $repliedEnq ?></div><div class="stat-label">Replied</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"><i class="fas fa-calendar-day"></i></div>
    <div><div class="stat-val"><?= $todayEnq ?></div><div class="stat-label">Today's Enquiries</div></div>
  </div>
</div>

<div class="table-card">
  <div class="table-header-row">
    <h3><i class="fas fa-clock" style="color:var(--blue);margin-right:6px;"></i> Recent Enquiries</h3>
    <a href="enquiries.php" class="btn-sm btn-outline-sm">View All <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Date & Time</th><th>Name</th><th>Email</th><th>Subject</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php foreach ($recent as $e): ?>
      <tr class="<?= $e['status']==='New' ? 'row-new' : '' ?>">
        <td style="white-space:nowrap;">
          <?= date('d M Y', strtotime($e['created_at'])) ?>
          <br><small style="color:var(--muted);"><?= date('H:i', strtotime($e['created_at'])) ?></small>
        </td>
        <td>
          <strong><?= htmlspecialchars($e['name']) ?></strong>
          <?= $e['company'] ? '<br><small style="color:var(--muted);">'.htmlspecialchars($e['company']).'</small>' : '' ?>
        </td>
        <td><?= htmlspecialchars($e['email']) ?></td>
        <td><?= htmlspecialchars($e['subject'] ?? '—') ?></td>
        <td><span class="badge <?= strtolower($e['status']) ?>"><?= htmlspecialchars($e['status']) ?></span></td>
        <td>
          <a href="enquiries.php?view=<?= $e['id'] ?>" class="icon-btn" title="View Details"><i class="fas fa-eye"></i></a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?>
      <tr><td colspan="6" class="no-data"><i class="fas fa-inbox"></i><br>No enquiries yet. They'll appear here when visitors submit the contact form.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Quick Links -->
<div class="quick-links-grid">
  <a href="products.php" class="ql-card"><div class="ql-icon blue"><i class="fas fa-boxes-stacked"></i></div><div><strong>Products</strong><p>Manage product catalogue</p></div><i class="fas fa-arrow-right ql-arrow"></i></a>
  <a href="services.php" class="ql-card"><div class="ql-icon green"><i class="fas fa-gears"></i></div><div><strong>Services</strong><p>Update service offerings</p></div><i class="fas fa-arrow-right ql-arrow"></i></a>
  <a href="gallery.php" class="ql-card"><div class="ql-icon orange"><i class="fas fa-images"></i></div><div><strong>Gallery</strong><p>Add or remove images</p></div><i class="fas fa-arrow-right ql-arrow"></i></a>
  <a href="settings.php" class="ql-card"><div class="ql-icon purple"><i class="fas fa-sliders"></i></div><div><strong>Settings</strong><p>Edit company info & content</p></div><i class="fas fa-arrow-right ql-arrow"></i></a>
</div>

<style>
.quick-links-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-top:20px; }
.ql-card { background:var(--card); border:1px solid var(--border); border-radius:12px; padding:18px 20px; display:flex; align-items:center; gap:14px; text-decoration:none; color:var(--text); transition:border-color .2s,transform .2s; }
.ql-card:hover { border-color:var(--blue); transform:translateY(-2px); }
.ql-icon { width:42px; height:42px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
.ql-icon.blue { background:rgba(58,134,255,.14); color:var(--blue); }
.ql-icon.green { background:rgba(42,157,143,.14); color:var(--green); }
.ql-icon.orange { background:rgba(244,162,97,.14); color:#c97d36; }
.ql-icon.purple { background:rgba(106,76,147,.14); color:var(--purple); }
.ql-card strong { display:block; font-size:0.88rem; font-weight:700; }
.ql-card p { font-size:0.75rem; color:var(--muted); margin-top:2px; }
.ql-arrow { margin-left:auto; color:var(--muted); font-size:0.8rem; }
@media(max-width:700px){.quick-links-grid{grid-template-columns:repeat(2,1fr);}}
</style>

<?php include 'layout_end.php'; ?>
