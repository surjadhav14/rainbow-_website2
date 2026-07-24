<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$totalInvoices  = $pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
$totalRevenue   = $pdo->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE status != 'cancelled'")->fetchColumn();
$paidRevenue    = $pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM invoices WHERE status != 'cancelled'")->fetchColumn();
$pendingAmt     = $pdo->query("SELECT COALESCE(SUM(balance_due),0) FROM invoices WHERE status IN ('sent','partial','overdue')")->fetchColumn();
$totalItems     = $pdo->query("SELECT COUNT(*) FROM inventory_items WHERE is_active=1")->fetchColumn();
$lowStock       = $pdo->query("SELECT COUNT(*) FROM inventory_items WHERE stock_qty <= min_stock_qty AND is_active=1")->fetchColumn();
$recentInvoices = $pdo->query("SELECT i.*,c.name as cname FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id ORDER BY i.created_at DESC LIMIT 8")->fetchAll();
$lowStockItems  = $pdo->query("SELECT * FROM inventory_items WHERE stock_qty <= min_stock_qty AND is_active=1 ORDER BY stock_qty ASC LIMIT 6")->fetchAll();
$monthRevenue   = $pdo->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) AND status != 'cancelled'")->fetchColumn();

$pageTitle = 'Billing Dashboard';
include 'layout.php';
?>

<div class="admin-header-row">
  <div><h1><i class="fas fa-file-invoice-dollar" style="color:var(--blue);margin-right:8px;"></i>Billing & Inventory</h1><p>Manage invoices, inventory stock and customers from one place.</p></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="billing_reports.php" class="btn-sm btn-outline-sm"><i class="fas fa-chart-bar"></i> Reports & History</a>
    <a href="invoices.php?action=create" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> New Invoice</a>
    <a href="inventory.php?action=add" class="btn-sm btn-success-sm"><i class="fas fa-plus"></i> Add Item</a>
    <a href="customers.php?action=add" class="btn-sm btn-outline-sm"><i class="fas fa-user-plus"></i> Add Customer</a>
  </div>
</div>

<!-- STATS -->
<div class="billing-stats-row">
  <div class="bstat-card green">
    <div class="bstat-icon"><i class="fas fa-indian-rupee-sign"></i></div>
    <div class="bstat-body">
      <div class="bstat-val">₹<?= number_format($totalRevenue,2) ?></div>
      <div class="bstat-label">Total Revenue</div>
    </div>
  </div>
  <div class="bstat-card blue">
    <div class="bstat-icon"><i class="fas fa-check-circle"></i></div>
    <div class="bstat-body">
      <div class="bstat-val">₹<?= number_format($paidRevenue,2) ?></div>
      <div class="bstat-label">Amount Collected</div>
    </div>
  </div>
  <div class="bstat-card orange">
    <div class="bstat-icon"><i class="fas fa-clock"></i></div>
    <div class="bstat-body">
      <div class="bstat-val">₹<?= number_format($pendingAmt,2) ?></div>
      <div class="bstat-label">Outstanding Balance</div>
    </div>
  </div>
  <div class="bstat-card purple">
    <div class="bstat-icon"><i class="fas fa-calendar-month"></i></div>
    <div class="bstat-body">
      <div class="bstat-val">₹<?= number_format($monthRevenue,2) ?></div>
      <div class="bstat-label">This Month</div>
    </div>
  </div>
  <div class="bstat-card red">
    <div class="bstat-icon"><i class="fas fa-receipt"></i></div>
    <div class="bstat-body">
      <div class="bstat-val"><?= $totalInvoices ?></div>
      <div class="bstat-label">Total Invoices</div>
    </div>
  </div>
  <div class="bstat-card <?= $lowStock > 0 ? 'red-alert' : 'teal' ?>">
    <div class="bstat-icon"><i class="fas fa-warehouse"></i></div>
    <div class="bstat-body">
      <div class="bstat-val"><?= $totalItems ?> <small style="font-size:.5em;opacity:.7;">items</small></div>
      <div class="bstat-label"><?= $lowStock > 0 ? "$lowStock Low Stock!" : 'Inventory OK' ?></div>
    </div>
  </div>
</div>

<div class="billing-grid-2">
  <!-- RECENT INVOICES -->
  <div class="table-card">
    <div class="table-header-row">
      <h3><i class="fas fa-receipt" style="color:var(--blue);margin-right:6px;"></i> Recent Invoices</h3>
      <a href="invoices.php" class="btn-sm btn-outline-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Invoice #</th><th>Customer</th><th>Date</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($recentInvoices as $inv): ?>
        <tr>
          <td><strong><?= htmlspecialchars($inv['invoice_number']) ?></strong></td>
          <td><?= htmlspecialchars($inv['cname'] ?? json_decode($inv['customer_snapshot'],true)['name'] ?? '—') ?></td>
          <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
          <td><strong>₹<?= number_format($inv['grand_total'],2) ?></strong></td>
          <td><span class="inv-badge <?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
          <td style="display:flex;gap:4px;">
            <a href="invoices.php?view=<?= $inv['id'] ?>" class="icon-btn" title="View"><i class="fas fa-eye"></i></a>
            <a href="invoice_print.php?id=<?= $inv['id'] ?>" target="_blank" class="icon-btn" title="Print"><i class="fas fa-print"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recentInvoices): ?>
        <tr><td colspan="6" class="no-data"><i class="fas fa-receipt"></i><br>No invoices yet. <a href="invoices.php?action=create">Create your first invoice</a></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- LOW STOCK ALERTS -->
  <div class="table-card">
    <div class="table-header-row">
      <h3><i class="fas fa-triangle-exclamation" style="color:var(--orange);margin-right:6px;"></i> Low Stock Alerts</h3>
      <a href="inventory.php" class="btn-sm btn-outline-sm">Inventory</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Item</th><th>Type</th><th>Stock</th><th>Min Req.</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($lowStockItems as $it): ?>
        <tr>
          <td><strong><?= htmlspecialchars($it['name']) ?></strong><br><small style="color:var(--muted);"><?= htmlspecialchars($it['code']) ?></small></td>
          <td><span class="badge <?= $it['type']==='raw_material'?'read':'replied' ?>"><?= $it['type']==='raw_material'?'Raw Material':'Finished Good' ?></span></td>
          <td style="color:var(--red);font-weight:700;"><?= $it['stock_qty']+0 ?> <?= htmlspecialchars($it['unit']) ?></td>
          <td><?= $it['min_stock_qty']+0 ?> <?= htmlspecialchars($it['unit']) ?></td>
          <td><a href="inventory.php?edit=<?= $it['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lowStockItems): ?>
        <tr><td colspan="5" class="no-data" style="padding:30px;"><i class="fas fa-check-circle" style="color:var(--green);"></i><br>All stock levels are healthy!</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- QUICK ACTIONS -->
<div class="quick-actions-bar">
  <a href="billing_reports.php" class="qa-btn blue"><i class="fas fa-chart-bar"></i><span>Reports</span></a>
  <a href="invoices.php?action=create" class="qa-btn blue"><i class="fas fa-file-invoice-dollar"></i><span>New Invoice</span></a>
  <a href="inventory.php?action=add" class="qa-btn green"><i class="fas fa-cubes"></i><span>Add Inventory</span></a>
  <a href="inventory.php?action=stock_in" class="qa-btn teal"><i class="fas fa-arrow-down"></i><span>Stock In</span></a>
  <a href="customers.php?action=add" class="qa-btn orange"><i class="fas fa-user-plus"></i><span>Add Customer</span></a>
  <a href="invoices.php" class="qa-btn purple"><i class="fas fa-list"></i><span>All Invoices</span></a>
  <a href="settings.php#billing" class="qa-btn gray"><i class="fas fa-sliders"></i><span>Bill Settings</span></a>
</div>

<?php include 'layout_end.php'; ?>
