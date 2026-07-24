<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $data = ['name'=>trim($_POST['name']??''),'company'=>trim($_POST['company']??''),'phone'=>trim($_POST['phone']??''),'email'=>trim($_POST['email']??''),'address'=>trim($_POST['address']??''),'city'=>trim($_POST['city']??''),'state'=>trim($_POST['state']??'Maharashtra'),'pincode'=>trim($_POST['pincode']??''),'gstin'=>strtoupper(trim($_POST['gstin']??''))];
    if ($id) { $set=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data))); $pdo->prepare("UPDATE customers SET $set WHERE id=?")->execute(array_merge(array_values($data),[$id])); }
    else { $cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data))); $vals=implode(',',array_fill(0,count($data),'?')); $pdo->prepare("INSERT INTO customers ($cols) VALUES ($vals)")->execute(array_values($data)); }
    header('Location: customers.php?saved=1'); exit;
}
if (isset($_GET['delete'])) { $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([(int)$_GET['delete']]); header('Location: customers.php?deleted=1'); exit; }
$editing = null;
if (isset($_GET['edit'])) { $stmt=$pdo->prepare("SELECT * FROM customers WHERE id=?"); $stmt->execute([(int)$_GET['edit']]); $editing=$stmt->fetch(); }
$isAdd = isset($_GET['action']) && $_GET['action']==='add';
$customers = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM invoices WHERE customer_id=c.id) as inv_count, (SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE customer_id=c.id AND status!='cancelled') as total_billed FROM customers c ORDER BY c.name")->fetchAll();
$pageTitle = 'Customers';
include 'layout.php';
?>
<div class="admin-header-row">
  <div><h1>Customers</h1><p>Manage customer master for billing and invoicing.</p></div>
  <a href="customers.php?action=add" class="btn-sm btn-primary-sm"><i class="fas fa-user-plus"></i> Add Customer</a>
</div>
<?php if(isset($_GET['saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Customer saved.</div><?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Customer deleted.</div><?php endif; ?>

<?php if (isset($_GET['edit']) || $isAdd): ?>
<div class="table-card" style="padding:28px;margin-bottom:24px;">
  <h3 style="margin-bottom:20px;"><?= $editing ? 'Edit Customer' : 'Add New Customer' ?></h3>
  <form method="POST">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>" /><?php endif; ?>
    <div class="form-grid-2">
      <div class="sf-group"><label>Customer Name *</label><input type="text" name="name" value="<?= htmlspecialchars($editing['name']??'') ?>" required /></div>
      <div class="sf-group"><label>Company / Firm Name</label><input type="text" name="company" value="<?= htmlspecialchars($editing['company']??'') ?>" /></div>
      <div class="sf-group"><label>Phone</label><input type="tel" name="phone" value="<?= htmlspecialchars($editing['phone']??'') ?>" /></div>
      <div class="sf-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($editing['email']??'') ?>" /></div>
      <div class="sf-group" style="grid-column:1/-1;"><label>Address</label><textarea name="address" rows="2"><?= htmlspecialchars($editing['address']??'') ?></textarea></div>
      <div class="sf-group"><label>City</label><input type="text" name="city" value="<?= htmlspecialchars($editing['city']??'') ?>" /></div>
      <div class="sf-group"><label>State</label><input type="text" name="state" value="<?= htmlspecialchars($editing['state']??'Maharashtra') ?>" /></div>
      <div class="sf-group"><label>Pincode</label><input type="text" name="pincode" value="<?= htmlspecialchars($editing['pincode']??'') ?>" /></div>
      <div class="sf-group"><label>GSTIN</label><input type="text" name="gstin" value="<?= htmlspecialchars($editing['gstin']??'') ?>" placeholder="27AABCS1234A1ZT" style="text-transform:uppercase;" /></div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-save"></i> Save Customer</button>
      <a href="customers.php" class="btn-sm btn-outline-sm"><i class="fas fa-times"></i> Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="table-card">
  <div class="table-header-row"><h3>Customer List (<?= count($customers) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Name / Company</th><th>Phone</th><th>GSTIN</th><th>City</th><th>Invoices</th><th>Total Billed</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($customers as $i => $c): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><strong><?= htmlspecialchars($c['name']) ?></strong><?= $c['company'] ? '<br><small style="color:var(--muted);">'.htmlspecialchars($c['company']).'</small>' : '' ?></td>
        <td><?= htmlspecialchars($c['phone']?:'—') ?></td>
        <td><small><?= htmlspecialchars($c['gstin']?:'—') ?></small></td>
        <td><?= htmlspecialchars($c['city']?:'—') ?></td>
        <td><span class="badge read"><?= $c['inv_count'] ?></span></td>
        <td><strong>₹<?= number_format($c['total_billed'],2) ?></strong></td>
        <td>
          <div class="action-btns">
            <a href="invoices.php?action=create&cid=<?= $c['id'] ?>" class="icon-btn" title="New Invoice"><i class="fas fa-file-invoice-dollar"></i></a>
            <a href="customers.php?edit=<?= $c['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
            <a href="customers.php?delete=<?= $c['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Delete this customer?"><i class="fas fa-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$customers): ?><tr><td colspan="8" class="no-data"><i class="fas fa-users"></i><br>No customers yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'layout_end.php'; ?>
