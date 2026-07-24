<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

// Stock adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stock_adjust'])) {
    $itemId = (int)$_POST['item_id'];
    $qty    = (float)$_POST['qty'];
    $type   = $_POST['adj_type']; // in, out, adjustment
    $notes  = trim($_POST['notes']??'');
    $ref    = trim($_POST['reference']??'');
    $rate   = (float)($_POST['rate']??0);
    if ($qty > 0 && $itemId) {
        $change = ($type === 'out') ? -$qty : $qty;
        $pdo->prepare("UPDATE inventory_items SET stock_qty = stock_qty + ? WHERE id=?")->execute([$change, $itemId]);
        $pdo->prepare("INSERT INTO stock_transactions (item_id,type,qty,rate,reference,notes) VALUES (?,?,?,?,?,?)")->execute([$itemId,$type,$qty,$rate,$ref,$notes]);
    }
    header('Location: inventory.php?stock_saved=1'); exit;
}

// Save item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['stock_adjust'])) {
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'code'           => strtoupper(trim($_POST['code']??'')),
        'name'           => trim($_POST['name']??''),
        'type'           => $_POST['type']??'finished_good',
        'category'       => trim($_POST['category']??''),
        'unit'           => trim($_POST['unit']??'Kg'),
        'hsn_code'       => trim($_POST['hsn_code']??''),
        'purchase_price' => (float)($_POST['purchase_price']??0),
        'selling_price'  => (float)($_POST['selling_price']??0),
        'gst_rate'       => (float)($_POST['gst_rate']??18),
        'min_stock_qty'  => (float)($_POST['min_stock_qty']??0),
        'description'    => trim($_POST['description']??''),
        'is_active'      => isset($_POST['is_active'])?1:0,
    ];
    if ($id) {
        $set = implode(',', array_map(fn($k)=>"`$k`=?", array_keys($data)));
        $pdo->prepare("UPDATE inventory_items SET $set WHERE id=?")->execute(array_merge(array_values($data),[$id]));
    } else {
        $data['stock_qty'] = (float)($_POST['opening_stock']??0);
        $cols = implode(',', array_map(fn($k)=>"`$k`", array_keys($data)));
        $vals = implode(',', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO inventory_items ($cols) VALUES ($vals)")->execute(array_values($data));
    }
    header('Location: inventory.php?saved=1'); exit;
}
if (isset($_GET['delete'])) { $pdo->prepare("DELETE FROM inventory_items WHERE id=?")->execute([(int)$_GET['delete']]); header('Location: inventory.php?deleted=1'); exit; }

$editing = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) { $stmt=$pdo->prepare("SELECT * FROM inventory_items WHERE id=?"); $stmt->execute([(int)$_GET['edit']]); $editing=$stmt->fetch(); }
$action   = $_GET['action'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$where    = $typeFilter ? "WHERE type='$typeFilter' AND is_active=1" : "WHERE is_active=1";
$items    = $pdo->query("SELECT * FROM inventory_items $where ORDER BY type,name")->fetchAll();
$rawCount = $pdo->query("SELECT COUNT(*) FROM inventory_items WHERE type='raw_material' AND is_active=1")->fetchColumn();
$fgCount  = $pdo->query("SELECT COUNT(*) FROM inventory_items WHERE type='finished_good' AND is_active=1")->fetchColumn();
$lowCount = $pdo->query("SELECT COUNT(*) FROM inventory_items WHERE stock_qty<=min_stock_qty AND is_active=1")->fetchColumn();

// Stock transactions for selected item
$txns = [];
if (isset($_GET['txn'])) {
    $txns = $pdo->prepare("SELECT * FROM stock_transactions WHERE item_id=? ORDER BY created_at DESC LIMIT 20");
    $txns->execute([(int)$_GET['txn']]);
    $txns = $txns->fetchAll();
}

$pageTitle = 'Inventory';
include 'layout.php';
?>
<div class="admin-header-row">
  <div><h1>Inventory Management</h1><p>Track raw materials and finished goods — <span class="badge red"><?= $lowCount ?> low stock</span></p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="inventory.php?action=stock_in" class="btn-sm btn-success-sm"><i class="fas fa-arrow-down"></i> Stock In</a>
    <a href="inventory.php?action=add" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> Add Item</a>
  </div>
</div>
<?php if(isset($_GET['saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Item saved successfully.</div><?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Item deleted.</div><?php endif; ?>
<?php if(isset($_GET['stock_saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Stock updated.</div><?php endif; ?>

<!-- INVENTORY SUMMARY CARDS -->
<div class="inv-summary">
  <div class="inv-sum-card"><div class="inv-sum-icon blue"><i class="fas fa-cubes"></i></div><div><strong><?= count($items) ?></strong><span>Active Items</span></div></div>
  <div class="inv-sum-card"><div class="inv-sum-icon orange"><i class="fas fa-industry"></i></div><div><strong><?= $rawCount ?></strong><span>Raw Materials</span></div></div>
  <div class="inv-sum-card"><div class="inv-sum-icon green"><i class="fas fa-box"></i></div><div><strong><?= $fgCount ?></strong><span>Finished Goods</span></div></div>
  <div class="inv-sum-card"><div class="inv-sum-icon red"><i class="fas fa-triangle-exclamation"></i></div><div><strong><?= $lowCount ?></strong><span>Low Stock</span></div></div>
</div>

<?php if (isset($_GET['action']) || isset($_GET['edit'])): ?>
<!-- ADD / EDIT FORM -->
<div class="table-card" style="padding:28px;margin-bottom:24px;">
  <?php if ($action === 'stock_in' || $action === 'stock_out' || $action === 'stock_adjust'): ?>
  <h3 style="margin-bottom:20px;"><i class="fas fa-boxes-stacked" style="color:var(--blue);"></i> <?= $action==='stock_in'?'Stock In (Receive)':($action==='stock_out'?'Stock Out (Issue)':'Stock Adjustment') ?></h3>
  <form method="POST">
    <input type="hidden" name="stock_adjust" value="1" />
    <div class="form-grid-2">
      <div class="sf-group"><label>Select Item *</label>
        <select name="item_id" required>
          <option value="">— Select Item —</option>
          <?php foreach ($pdo->query("SELECT * FROM inventory_items WHERE is_active=1 ORDER BY name") as $it): ?>
          <option value="<?= $it['id'] ?>">[<?= htmlspecialchars($it['type']==='raw_material'?'RM':'FG') ?>] <?= htmlspecialchars($it['name']) ?> (<?= $it['stock_qty']+0 ?> <?= htmlspecialchars($it['unit']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="sf-group"><label>Transaction Type</label>
        <select name="adj_type">
          <option value="in" <?= $action==='stock_in'?'selected':'' ?>>Stock In (Receive / Purchase)</option>
          <option value="out" <?= $action==='stock_out'?'selected':'' ?>>Stock Out (Issue / Use)</option>
          <option value="adjustment">Manual Adjustment</option>
        </select>
      </div>
      <div class="sf-group"><label>Quantity *</label><input type="number" name="qty" step="0.001" min="0.001" required /></div>
      <div class="sf-group"><label>Rate per Unit (₹)</label><input type="number" name="rate" step="0.01" min="0" value="0" /></div>
      <div class="sf-group"><label>Reference (PO No. / Invoice No.)</label><input type="text" name="reference" placeholder="e.g. PO-2024-001" /></div>
      <div class="sf-group"><label>Notes</label><input type="text" name="notes" placeholder="Optional notes" /></div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-save"></i> Update Stock</button>
      <a href="inventory.php" class="btn-sm btn-outline-sm">Cancel</a>
    </div>
  </form>
  <?php else: ?>
  <h3 style="margin-bottom:6px;"><?= $editing ? 'Edit Inventory Item' : 'Add New Item' ?></h3>
  <p style="color:var(--muted);font-size:0.83rem;margin-bottom:22px;">Choose type: <strong>Raw Material</strong> (for purchase/production) or <strong>Finished Good</strong> (for direct selling to customers)</p>
  <form method="POST">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>" /><?php endif; ?>
    <div class="form-grid-2">
      <div class="sf-group"><label>Item Type *</label>
        <select name="type" id="itemType" required onchange="togglePriceFields()">
          <option value="raw_material" <?= ($editing['type']??'')==='raw_material'?'selected':'' ?>>🏭 Raw Material (for production/input)</option>
          <option value="finished_good" <?= ($editing['type']??'finished_good')==='finished_good'?'selected':'' ?>>📦 Finished Good (direct selling)</option>
        </select>
      </div>
      <div class="sf-group"><label>Item Code</label><input type="text" name="code" value="<?= htmlspecialchars($editing['code']??'') ?>" placeholder="e.g. ALU-RM-001" style="text-transform:uppercase;" /></div>
      <div class="sf-group" style="grid-column:1/-1;"><label>Item Name *</label><input type="text" name="name" value="<?= htmlspecialchars($editing['name']??'') ?>" required /></div>
      <div class="sf-group"><label>Category</label><input type="text" name="category" value="<?= htmlspecialchars($editing['category']??'') ?>" placeholder="e.g. Raw Material, Sections" /></div>
      <div class="sf-group"><label>Unit of Measure</label>
        <select name="unit">
          <?php foreach (['Kg','Gm','Ton','Meter','Feet','Inch','Ltr','ML','Nos','Set','Box','Pair'] as $u): ?>
          <option <?= ($editing['unit']??'Kg')===$u?'selected':'' ?>><?= $u ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="sf-group"><label>HSN Code</label><input type="text" name="hsn_code" value="<?= htmlspecialchars($editing['hsn_code']??'') ?>" placeholder="e.g. 7604" /></div>
      <div class="sf-group" id="purchasePriceField"><label>Purchase Price (₹/unit)</label><input type="number" name="purchase_price" step="0.01" value="<?= $editing['purchase_price']??0 ?>" /></div>
      <div class="sf-group" id="sellingPriceField"><label>Selling Price (₹/unit)</label><input type="number" name="selling_price" step="0.01" value="<?= $editing['selling_price']??0 ?>" /></div>
      <div class="sf-group"><label>GST Rate (%)</label>
        <select name="gst_rate">
          <?php foreach ([0,5,12,18,28] as $g): ?>
          <option value="<?= $g ?>" <?= (float)($editing['gst_rate']??18)===$g?'selected':'' ?>><?= $g ?>%</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="sf-group"><label>Min. Stock Alert Level</label><input type="number" name="min_stock_qty" step="0.001" value="<?= $editing['min_stock_qty']??0 ?>" /></div>
      <?php if (!$editing): ?>
      <div class="sf-group"><label>Opening Stock Qty</label><input type="number" name="opening_stock" step="0.001" value="0" /></div>
      <?php endif; ?>
      <div class="sf-group" style="grid-column:1/-1;"><label>Description</label><textarea name="description" rows="2"><?= htmlspecialchars($editing['description']??'') ?></textarea></div>
      <div class="sf-group"><label><input type="checkbox" name="is_active" <?= ($editing['is_active']??1)?'checked':'' ?> /> Active</label></div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-save"></i> Save Item</button>
      <a href="inventory.php" class="btn-sm btn-outline-sm">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- FILTER TABS -->
<div class="inv-filter-tabs">
  <a href="inventory.php" class="<?= !$typeFilter?'active':'' ?>">All Items (<?= $rawCount+$fgCount ?>)</a>
  <a href="inventory.php?type=raw_material" class="<?= $typeFilter==='raw_material'?'active':'' ?>">🏭 Raw Materials (<?= $rawCount ?>)</a>
  <a href="inventory.php?type=finished_good" class="<?= $typeFilter==='finished_good'?'active':'' ?>">📦 Finished Goods (<?= $fgCount ?>)</a>
</div>

<!-- INVENTORY TABLE -->
<div class="table-card">
  <div class="table-header-row"><h3>Inventory Items (<?= count($items) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Unit</th><th>HSN</th><th>Purchase ₹</th><th>Selling ₹</th><th>GST%</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it):
        $isLow = $it['stock_qty'] <= $it['min_stock_qty'];
      ?>
      <tr class="<?= $isLow ? 'row-low-stock' : '' ?>">
        <td><small><?= htmlspecialchars($it['code']?:'—') ?></small></td>
        <td><strong><?= htmlspecialchars($it['name']) ?></strong><?= $it['category'] ? '<br><small style="color:var(--muted);">'.htmlspecialchars($it['category']).'</small>' : '' ?></td>
        <td><?= $it['type']==='raw_material' ? '<span class="badge read">Raw Material</span>' : '<span class="badge replied">Finished Good</span>' ?></td>
        <td><?= htmlspecialchars($it['unit']) ?></td>
        <td><small><?= htmlspecialchars($it['hsn_code']?:'—') ?></small></td>
        <td>₹<?= number_format($it['purchase_price'],2) ?></td>
        <td>₹<?= number_format($it['selling_price'],2) ?></td>
        <td><?= $it['gst_rate']+0 ?>%</td>
        <td style="font-weight:700;color:<?= $isLow ? 'var(--red)' : 'var(--green)' ?>;">
          <?= $it['stock_qty']+0 ?> <?= htmlspecialchars($it['unit']) ?>
          <?= $isLow ? '<br><small style="color:var(--red);font-weight:600;">LOW</small>' : '' ?>
        </td>
        <td><?= $it['is_active'] ? '<span class="badge replied">Active</span>' : '<span class="badge closed">Inactive</span>' ?></td>
        <td>
          <div class="action-btns">
            <a href="inventory.php?action=stock_in&item=<?= $it['id'] ?>" class="icon-btn" title="Stock In" style="color:var(--green);"><i class="fas fa-arrow-down"></i></a>
            <a href="inventory.php?action=stock_out&item=<?= $it['id'] ?>" class="icon-btn" title="Stock Out" style="color:var(--orange);"><i class="fas fa-arrow-up"></i></a>
            <a href="inventory.php?edit=<?= $it['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
            <a href="inventory.php?delete=<?= $it['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Delete this item?"><i class="fas fa-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="11" class="no-data"><i class="fas fa-warehouse"></i><br>No items found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function togglePriceFields() {
  const t = document.getElementById('itemType').value;
  const pf = document.getElementById('purchasePriceField');
  const sf = document.getElementById('sellingPriceField');
  if (!pf || !sf) return;
  if (t === 'raw_material') { pf.style.display=''; sf.style.display='none'; }
  else { pf.style.display='none'; sf.style.display=''; }
}
document.addEventListener('DOMContentLoaded', togglePriceFields);
</script>

<?php include 'layout_end.php'; ?>
