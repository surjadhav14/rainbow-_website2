<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();
$s   = getAllSettings();

// ---- Handle Delete ----
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM invoices WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: invoices.php?deleted=1'); exit;
}

// ---- Handle Status Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $invId  = (int)$_POST['inv_id'];
    $status = $_POST['status'];
    $paid   = (float)($_POST['amount_paid'] ?? 0);
    $bal    = $pdo->prepare("SELECT grand_total FROM invoices WHERE id=?")->execute([$invId]) ? $pdo->query("SELECT grand_total FROM invoices WHERE id=$invId")->fetchColumn() : 0;
    $pdo->prepare("UPDATE invoices SET status=?, amount_paid=?, balance_due=grand_total-? WHERE id=?")->execute([$status, $paid, $paid, $invId]);
    header('Location: invoices.php?view=' . $invId . '&updated=1'); exit;
}

// ---- Handle New Invoice Save ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_invoice'])) {
    $isAjax = !empty($_POST['ajax']);

    $respond = function ($ok, $payload = []) use ($isAjax) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(array_merge(['success' => $ok], $payload));
            exit;
        }
        if ($ok) { header('Location: invoice_print.php?id=' . $payload['id'] . '&new=1'); exit; }
        header('Location: invoices.php?action=create&error=' . urlencode($payload['message'] ?? 'Could not save invoice.')); exit;
    };

    try {
        // Validate at least one real line item up front
        $names = $_POST['item_name'] ?? [];
        $hasItem = false;
        foreach ($names as $n) { if (trim($n) !== '') { $hasItem = true; break; } }
        if (!$hasItem) {
            $respond(false, ['message' => 'Please add at least one line item before saving.']);
        }

        $customerId = (int)($_POST['customer_id'] ?? 0);
        $cust = null;
        if ($customerId) {
            $cs = $pdo->prepare("SELECT * FROM customers WHERE id=?"); $cs->execute([$customerId]); $cust = $cs->fetch();
        }
        $invDate  = $_POST['invoice_date'] ?? date('Y-m-d');
        $dueDate  = $_POST['due_date'] ?? date('Y-m-d', strtotime('+30 days'));
        $discPct  = (float)($_POST['discount_pct'] ?? 0);
        $notes    = trim($_POST['notes'] ?? '');
        $terms    = trim($_POST['terms'] ?? ($s['bill_terms'] ?? ''));
        $payMethod = trim($_POST['payment_method'] ?? '');
        $amountPaidNow = (float)($_POST['amount_paid_now'] ?? 0);

        // line items
        $lineItems = [];
        $subtotal  = 0;
        $cgstTotal = 0; $sgstTotal = 0; $igstTotal = 0;
        $custState = strtolower(trim($cust['state'] ?? 'maharashtra'));
        $compState = strtolower(trim($s['bill_state'] ?? 'maharashtra'));
        $isInterState = ($custState !== $compState) && !empty($cust);
        for ($i = 0; $i < count($names); $i++) {
            if (empty(trim($names[$i]))) continue;
            $qty    = (float)($_POST['item_qty'][$i] ?? 0);
            $rate   = (float)($_POST['item_rate'][$i] ?? 0);
            $gstPct = (float)($_POST['item_gst'][$i] ?? 18);
            $iid    = (int)($_POST['item_id'][$i] ?? 0);
            $unit   = $_POST['item_unit'][$i] ?? 'Kg';
            $hsn    = $_POST['item_hsn'][$i] ?? '';
            $amount = $qty * $rate;
            $subtotal += $amount;
            $cgst = $sgst = $igst = 0;
            if ($isInterState) { $igst = round($amount * $gstPct / 100, 2); }
            else { $cgst = round($amount * ($gstPct/2) / 100, 2); $sgst = $cgst; }
            $cgstTotal += $cgst; $sgstTotal += $sgst; $igstTotal += $igst;
            $lineItems[] = ['iid'=>$iid,'name'=>$names[$i],'code'=>$_POST['item_code'][$i]??'','hsn'=>$hsn,'unit'=>$unit,'qty'=>$qty,'rate'=>$rate,'amount'=>$amount,'gst'=>$gstPct,'cgst'=>$cgst,'sgst'=>$sgst,'igst'=>$igst,'total'=>$amount+$cgst+$sgst+$igst];
        }
        if (!$lineItems) {
            $respond(false, ['message' => 'Please add at least one valid line item before saving.']);
        }
        $discAmt   = round($subtotal * $discPct / 100, 2);
        $taxable   = $subtotal - $discAmt;
        $totalTax  = $cgstTotal + $sgstTotal + $igstTotal;
        $grandTotal= round($taxable + $totalTax, 2);
        $amountPaidNow = min($amountPaidNow, $grandTotal); // can't pay more than total
        $balDue    = round($grandTotal - $amountPaidNow, 2);
        $initStatus = 'draft';
        if ($amountPaidNow >= $grandTotal) $initStatus = 'paid';
        elseif ($amountPaidNow > 0) $initStatus = 'partial';

        $prefix = $s['bill_prefix'] ?? 'INV';

        // Everything below happens in one transaction. We also lock the
        // matching rows with FOR UPDATE while computing the next invoice
        // number, so two invoices saved at the same moment can never collide
        // on the same number (which previously could throw a uniqueness
        // error and make the save appear to silently fail).
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare("SELECT invoice_number FROM invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $lock->execute([$prefix . '-%']);
            $lastRow = $lock->fetch();
            $lastNum = 0;
            if ($lastRow && preg_match('/-(\d+)$/', $lastRow['invoice_number'], $m)) {
                $lastNum = (int)$m[1];
            }
            $nextNum = max((int)($s['bill_start_number'] ?? 1001), $lastNum + 1);
            $invNum  = $prefix . '-' . $nextNum;

            $ins = $pdo->prepare("INSERT INTO invoices (invoice_number,invoice_date,due_date,customer_id,customer_snapshot,subtotal,discount_pct,discount_amt,taxable_amount,cgst_total,sgst_total,igst_total,total_tax,grand_total,amount_paid,balance_due,payment_method,status,notes,terms) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $ins->execute([$invNum,$invDate,$dueDate,$customerId ?: null,json_encode($cust ?: null),$subtotal,$discPct,$discAmt,$taxable,$cgstTotal,$sgstTotal,$igstTotal,$totalTax,$grandTotal,$amountPaidNow,$balDue,$payMethod,$initStatus,$notes,$terms]);
            $invId = $pdo->lastInsertId();

            foreach ($lineItems as $li) {
                $pdo->prepare("INSERT INTO invoice_items (invoice_id,item_id,item_name,item_code,hsn_code,unit,qty,rate,amount,gst_rate,cgst,sgst,igst,line_total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$invId,$li['iid']?:null,$li['name'],$li['code'],$li['hsn'],$li['unit'],$li['qty'],$li['rate'],$li['amount'],$li['gst'],$li['cgst'],$li['sgst'],$li['igst'],$li['total']]);
                if ($li['iid']) {
                    $pdo->prepare("UPDATE inventory_items SET stock_qty = stock_qty - ? WHERE id=?")->execute([$li['qty'],$li['iid']]);
                    $pdo->prepare("INSERT INTO stock_transactions (item_id,type,qty,rate,reference,notes) VALUES (?,?,?,?,?,?)")->execute([$li['iid'],'out',$li['qty'],$li['rate'],$invNum,'Invoice sale']);
                }
            }
            $pdo->commit();
        } catch (Throwable $inner) {
            $pdo->rollBack();
            throw $inner;
        }

        $respond(true, ['id' => $invId, 'invoice_number' => $invNum, 'redirect' => 'invoice_print.php?id=' . $invId . '&new=1']);
    } catch (Throwable $e) {
        error_log('[invoice save] ' . $e->getMessage());
        $respond(false, ['message' => 'Could not save the invoice: ' . $e->getMessage()]);
    }
}

// ---- View Single ----
$viewing = null;
$viewItems = [];
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT i.*,c.name as cname,c.company,c.phone,c.email,c.address,c.city,c.state,c.pincode,c.gstin FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id WHERE i.id=?");
    $stmt->execute([(int)$_GET['view']]);
    $viewing = $stmt->fetch();
    if ($viewing) {
        $vi = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id=?");
        $vi->execute([$viewing['id']]);
        $viewItems = $vi->fetchAll();
    }
}

// ---- List + Create ----
$action    = $_GET['action'] ?? '';
$preCustomer = null;
if ($action === 'create' && isset($_GET['cid'])) {
    $pc = $pdo->prepare("SELECT * FROM customers WHERE id=?"); $pc->execute([(int)$_GET['cid']]); $preCustomer = $pc->fetch();
}
$statusFilter = $_GET['status'] ?? '';
$whereClause  = $statusFilter ? "WHERE i.status='$statusFilter'" : '';
$invoices     = $pdo->query("SELECT i.*,c.name as cname FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id $whereClause ORDER BY i.created_at DESC LIMIT 100")->fetchAll();
$customers    = $pdo->query("SELECT * FROM customers ORDER BY name")->fetchAll();
$invItems     = $pdo->query("SELECT * FROM inventory_items WHERE is_active=1 ORDER BY type,name")->fetchAll();

$pageTitle = 'Invoices';
include 'layout.php';
?>

<div class="admin-header-row">
  <div><h1>Invoices</h1><p>Create, manage and track all customer invoices.</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <?php if ($viewing): ?>
    <a href="invoice_print.php?id=<?= $viewing['id'] ?>" target="_blank" class="btn-sm btn-success-sm"><i class="fas fa-print"></i> Print / PDF</a>
    <a href="invoices.php" class="btn-sm btn-outline-sm"><i class="fas fa-arrow-left"></i> Back</a>
    <?php else: ?>
    <a href="invoices.php?action=create" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> New Invoice</a>
    <?php endif; ?>
  </div>
</div>

<?php if(isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Invoice deleted.</div><?php endif; ?>
<?php if(isset($_GET['updated'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Invoice status updated.</div><?php endif; ?>
<?php if(isset($_GET['error'])): ?><div class="alert alert-danger"><i class="fas fa-triangle-exclamation"></i> <?= htmlspecialchars($_GET['error']) ?></div><?php endif; ?>

<?php if ($action === 'create'): ?>
<!-- ============ CREATE INVOICE FORM ============ -->
<div class="invoice-create-wrap">
  <form method="POST" id="invoiceForm">
    <input type="hidden" name="save_invoice" value="1" />
    <div class="inv-form-grid">

      <!-- LEFT: Customer & Details -->
      <div class="inv-left-col">
        <div class="inv-section-card">
          <h4><i class="fas fa-user"></i> Bill To (Customer)</h4>
          <div class="sf-group">
            <label>Select Customer</label>
            <select name="customer_id" id="custSelect" onchange="fillCustomer()">
              <option value="">— Walk-in / Manual Entry —</option>
              <?php foreach ($customers as $c): ?>
              <option value="<?= $c['id'] ?>" data-c='<?= htmlspecialchars(json_encode($c),ENT_QUOTES) ?>' <?= ($preCustomer && $preCustomer['id']==$c['id'])?'selected':'' ?>><?= htmlspecialchars($c['name']) ?><?= $c['company']?' ('.$c['company'].')':'' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div id="custPreview" class="cust-preview" style="display:none;"></div>
          <a href="customers.php?action=add" class="btn-sm btn-outline-sm" style="font-size:0.75rem;margin-top:6px;"><i class="fas fa-plus"></i> New Customer</a>
        </div>

        <div class="inv-section-card">
          <h4><i class="fas fa-calendar"></i> Invoice Details</h4>
          <div class="form-grid-2">
            <div class="sf-group"><label>Invoice Date</label><input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required /></div>
            <div class="sf-group"><label>Due Date</label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" /></div>
            <div class="sf-group"><label>Payment Method</label>
              <select name="payment_method">
                <option value="">—</option>
                <option>Cash</option><option>NEFT/RTGS</option><option>UPI</option><option>Cheque</option><option>Credit</option>
              </select>
            </div>
            <div class="sf-group"><label>Discount (%)</label><input type="number" name="discount_pct" id="discPct" step="0.01" value="0" min="0" max="100" onchange="calcTotals()" /></div>
          </div>
          <div class="sf-group"><label>Notes</label><textarea name="notes" rows="2" placeholder="Optional note to customer..."></textarea></div>
          <div class="sf-group"><label>Terms &amp; Conditions</label><textarea name="terms" rows="2"><?= htmlspecialchars($s['bill_terms'] ?? 'Payment due within 30 days.') ?></textarea></div>
        </div>
      </div>

      <!-- RIGHT: Line Items -->
      <div class="inv-right-col">
        <div class="inv-section-card">
          <h4><i class="fas fa-list"></i> Line Items</h4>
          <div class="line-items-wrap">
            <table class="line-table" id="lineTable">
              <thead>
                <tr>
                  <th style="width:30%;">Item</th>
                  <th>HSN</th>
                  <th>Unit</th>
                  <th style="width:70px;">Qty</th>
                  <th style="width:90px;">Rate (₹)</th>
                  <th>GST%</th>
                  <th>Amount</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="lineBody"></tbody>
            </table>
          </div>
          <button type="button" class="btn-sm btn-outline-sm" onclick="addLine()" style="margin-top:10px;"><i class="fas fa-plus"></i> Add Line</button>
        </div>

        <!-- TOTALS -->
        <div class="inv-totals-card">
          <div class="tot-row"><span>Subtotal</span><strong id="totSubtotal">₹0.00</strong></div>
          <div class="tot-row"><span>Discount (<span id="discLabel">0</span>%)</span><strong id="totDiscount">-₹0.00</strong></div>
          <div class="tot-row"><span>Taxable Amount</span><strong id="totTaxable">₹0.00</strong></div>
          <div class="tot-row" id="cgstRow"><span>CGST</span><strong id="totCGST">₹0.00</strong></div>
          <div class="tot-row" id="sgstRow"><span>SGST</span><strong id="totSGST">₹0.00</strong></div>
          <div class="tot-row" id="igstRow" style="display:none;"><span>IGST</span><strong id="totIGST">₹0.00</strong></div>
          <div class="tot-row grand"><span>GRAND TOTAL</span><strong id="totGrand">₹0.00</strong></div>
          <div class="tot-words" id="totWords"></div>
          <!-- Paid Amount Section -->
          <div style="margin-top:14px;border-top:1px solid var(--border);padding-top:14px;">
            <div class="sf-group" style="margin-bottom:8px;">
              <label style="font-size:0.75rem;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.4px;display:block;margin-bottom:5px;">Amount Paid Now (₹)</label>
              <input type="number" name="amount_paid_now" id="amtPaidNow" step="0.01" min="0" value="0" placeholder="0.00" onchange="calcBalance()" style="width:100%;padding:9px 12px;background:var(--dark2);border:1px solid var(--border);border-radius:7px;color:var(--text);font-family:inherit;font-size:0.87rem;outline:none;" />
            </div>
            <div class="tot-row" style="color:var(--green);"><span>Paid</span><strong id="totPaid" style="color:var(--green);">₹0.00</strong></div>
            <div class="tot-row" style="color:var(--orange);"><span>Balance Due</span><strong id="totBalance" style="color:var(--orange);">₹0.00</strong></div>
          </div>
        </div>
        <div id="invFormError" class="alert alert-danger" style="display:none;margin-top:12px;margin-bottom:0;"></div>
        <button type="submit" class="btn-save-invoice" id="saveInvoiceBtn"><i class="fas fa-file-invoice-dollar"></i> Save &amp; Generate Invoice</button>
      </div>
    </div>
  </form>
</div>

<?php elseif ($viewing): ?>
<!-- ============ VIEW INVOICE ============ -->
<div class="invoice-view-wrap">
  <div class="inv-view-header">
    <div>
      <h2><?= htmlspecialchars($viewing['invoice_number']) ?></h2>
      <p><?= date('d M Y', strtotime($viewing['invoice_date'])) ?> &bull; Due: <?= date('d M Y', strtotime($viewing['due_date'])) ?></p>
    </div>
    <span class="inv-badge <?= $viewing['status'] ?> lg"><?= ucfirst($viewing['status']) ?></span>
  </div>

  <div class="inv-view-grid">
    <div class="ivg-card">
      <h5>Bill To</h5>
      <strong><?= htmlspecialchars($viewing['cname'] ?? json_decode($viewing['customer_snapshot'],true)['name'] ?? 'Walk-in') ?></strong>
      <?php $cs = json_decode($viewing['customer_snapshot'],true) ?? []; ?>
      <?php if (!empty($cs['company'])): ?><p><?= htmlspecialchars($cs['company']) ?></p><?php endif; ?>
      <?php if (!empty($cs['address'])): ?><p><?= nl2br(htmlspecialchars($cs['address'])) ?></p><?php endif; ?>
      <?php if (!empty($cs['gstin'])): ?><p><strong>GSTIN:</strong> <?= htmlspecialchars($cs['gstin']) ?></p><?php endif; ?>
    </div>
    <div class="ivg-card">
      <h5>Payment Info</h5>
      <p><strong>Method:</strong> <?= htmlspecialchars($viewing['payment_method']?:'—') ?></p>
      <p><strong>Grand Total:</strong> ₹<?= number_format($viewing['grand_total'],2) ?></p>
      <p><strong>Paid:</strong> ₹<?= number_format($viewing['amount_paid'],2) ?></p>
      <p><strong>Balance:</strong> <span style="color:<?= $viewing['balance_due']>0?'var(--red)':'var(--green)' ?>;">₹<?= number_format($viewing['balance_due'],2) ?></span></p>
    </div>
    <div class="ivg-card">
      <h5>Update Status</h5>
      <form method="POST">
        <input type="hidden" name="update_status" value="1" />
        <input type="hidden" name="inv_id" value="<?= $viewing['id'] ?>" />
        <div class="sf-group"><label>Status</label>
          <select name="status">
            <?php foreach (['draft','sent','paid','partial','overdue','cancelled'] as $st): ?>
            <option <?= $viewing['status']===$st?'selected':'' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="sf-group"><label>Amount Paid (₹)</label><input type="number" name="amount_paid" step="0.01" value="<?= $viewing['amount_paid'] ?>" /></div>
        <button type="submit" class="btn-sm btn-primary-sm" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Update</button>
      </form>
    </div>
  </div>

  <!-- ITEMS TABLE -->
  <div class="table-card" style="margin-top:20px;">
    <div class="table-header-row"><h3>Invoice Items</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Item</th><th>HSN</th><th>Unit</th><th>Qty</th><th>Rate</th><th>Amount</th><th>GST</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($viewItems as $i => $li): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><strong><?= htmlspecialchars($li['item_name']) ?></strong><?= $li['item_code'] ? '<br><small style="color:var(--muted);">'.htmlspecialchars($li['item_code']).'</small>' : '' ?></td>
          <td><small><?= htmlspecialchars($li['hsn_code']?:'—') ?></small></td>
          <td><?= htmlspecialchars($li['unit']) ?></td>
          <td><?= $li['qty']+0 ?></td>
          <td>₹<?= number_format($li['rate'],2) ?></td>
          <td>₹<?= number_format($li['amount'],2) ?></td>
          <td><?= $li['gst_rate']+0 ?>%<?= $li['cgst']>0 ? ' (C+S)' : ' (I)' ?></td>
          <td><strong>₹<?= number_format($li['line_total'],2) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="6"></td><td><strong>Subtotal</strong></td><td colspan="2"><strong>₹<?= number_format($viewing['subtotal'],2) ?></strong></td></tr>
          <?php if ($viewing['discount_amt'] > 0): ?><tr><td colspan="6"></td><td>Discount (<?= $viewing['discount_pct'] ?>%)</td><td colspan="2">-₹<?= number_format($viewing['discount_amt'],2) ?></td></tr><?php endif; ?>
          <?php if ($viewing['cgst_total'] > 0): ?><tr><td colspan="6"></td><td>CGST</td><td colspan="2">₹<?= number_format($viewing['cgst_total'],2) ?></td></tr><tr><td colspan="6"></td><td>SGST</td><td colspan="2">₹<?= number_format($viewing['sgst_total'],2) ?></td></tr><?php endif; ?>
          <?php if ($viewing['igst_total'] > 0): ?><tr><td colspan="6"></td><td>IGST</td><td colspan="2">₹<?= number_format($viewing['igst_total'],2) ?></td></tr><?php endif; ?>
          <tr class="grand-row"><td colspan="6"></td><td><strong>GRAND TOTAL</strong></td><td colspan="2"><strong style="font-size:1.1rem;">₹<?= number_format($viewing['grand_total'],2) ?></strong></td></tr>
        </tfoot>
      </table>
    </div>
  </div>
  <?php if (!empty($viewing['notes'])): ?><div class="inv-notes-box"><strong>Notes:</strong> <?= nl2br(htmlspecialchars($viewing['notes'])) ?></div><?php endif; ?>
  <div style="margin-top:16px;display:flex;gap:10px;">
    <a href="invoice_print.php?id=<?= $viewing['id'] ?>" target="_blank" class="btn-sm btn-primary-sm"><i class="fas fa-print"></i> Print Invoice</a>
    <a href="invoices.php?delete=<?= $viewing['id'] ?>" class="btn-sm btn-danger-sm" data-confirm="Delete this invoice?"><i class="fas fa-trash"></i> Delete</a>
  </div>
</div>

<?php else: ?>
<!-- ============ INVOICE LIST ============ -->
<div class="inv-status-tabs">
  <?php foreach ([''=>'All','draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $v => $l): ?>
  <a href="invoices.php<?= $v?"?status=$v":'' ?>" class="<?= $statusFilter===$v?'active':'' ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>
<div class="table-card">
  <div class="table-header-row"><h3>Invoices (<?= count($invoices) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($invoices as $inv): ?>
      <tr>
        <td><strong><?= htmlspecialchars($inv['invoice_number']) ?></strong></td>
        <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
        <td><?= htmlspecialchars($inv['cname'] ?? '—') ?></td>
        <td>₹<?= number_format($inv['grand_total'],2) ?></td>
        <td style="color:var(--green);">₹<?= number_format($inv['amount_paid'],2) ?></td>
        <td style="color:<?= $inv['balance_due']>0?'var(--red)':'var(--muted)'; ?>;">₹<?= number_format($inv['balance_due'],2) ?></td>
        <td><span class="inv-badge <?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
        <td>
          <div class="action-btns">
            <a href="invoices.php?view=<?= $inv['id'] ?>" class="icon-btn" title="View"><i class="fas fa-eye"></i></a>
            <a href="invoice_print.php?id=<?= $inv['id'] ?>" target="_blank" class="icon-btn" title="Print"><i class="fas fa-print"></i></a>
            <a href="invoices.php?delete=<?= $inv['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Delete invoice <?= htmlspecialchars($inv['invoice_number']) ?>?"><i class="fas fa-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$invoices): ?><tr><td colspan="8" class="no-data"><i class="fas fa-receipt"></i><br>No invoices. <a href="invoices.php?action=create">Create one now</a></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- JS for invoice form -->
<script>
const INV_ITEMS = <?= json_encode(array_values($invItems)) ?>;
let lineCount = 0;

function addLine(name='',code='',hsn='',unit='Kg',qty=1,rate=0,gst=18,iid=0) {
  lineCount++;
  const tr = document.createElement('tr');
  tr.id = 'line_' + lineCount;
  const itemOpts = INV_ITEMS.map(it => `<option value="${it.id}" data-rate="${it.selling_price}" data-unit="${it.unit}" data-hsn="${it.hsn_code||''}" data-gst="${it.gst_rate}" data-code="${it.code||''}" ${it.id==iid?'selected':''}>[${it.type==='raw_material'?'RM':'FG'}] ${it.name}</option>`).join('');
  tr.innerHTML = `
    <td>
      <select name="item_id[]" onchange="fillLine(this,${lineCount})" style="width:100%;background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:5px 7px;font-family:inherit;font-size:0.82rem;margin-bottom:4px;">
        <option value="0">— Manual entry —</option>${itemOpts}
      </select>
      <input type="text" name="item_name[]" value="${name}" placeholder="Item name" required style="width:100%;background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 8px;font-family:inherit;font-size:0.82rem;" />
      <input type="hidden" name="item_code[]" id="lc_${lineCount}" value="${code}" />
    </td>
    <td><input type="text" name="item_hsn[]" value="${hsn}" placeholder="HSN" style="width:70px;background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 7px;font-family:inherit;font-size:0.82rem;" /></td>
    <td>
      <select name="item_unit[]" style="background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 5px;font-family:inherit;font-size:0.82rem;">
        ${['Kg','Gm','Ton','Meter','Feet','Inch','Ltr','ML','Nos','Set','Box'].map(u=>`<option ${u===unit?'selected':''}>${u}</option>`).join('')}
      </select>
    </td>
    <td><input type="number" name="item_qty[]" id="qty_${lineCount}" value="${qty}" step="0.001" min="0" onchange="calcTotals()" style="width:70px;background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 7px;font-family:inherit;font-size:0.82rem;" /></td>
    <td><input type="number" name="item_rate[]" id="rate_${lineCount}" value="${rate}" step="0.01" min="0" onchange="calcTotals()" style="width:90px;background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 7px;font-family:inherit;font-size:0.82rem;" /></td>
    <td>
      <select name="item_gst[]" id="gst_${lineCount}" onchange="calcTotals()" style="background:var(--dark2);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 5px;font-family:inherit;font-size:0.82rem;">
        ${[0,5,12,18,28].map(g=>`<option value="${g}" ${g===gst?'selected':''}>${g}%</option>`).join('')}
      </select>
    </td>
    <td id="lamt_${lineCount}" style="font-weight:600;">₹0.00</td>
    <td><button type="button" onclick="removeLine(${lineCount})" style="background:rgba(230,57,70,0.12);border:1px solid rgba(230,57,70,0.2);color:var(--red);border-radius:5px;width:26px;height:26px;cursor:pointer;"><i class="fas fa-times"></i></button></td>`;
  document.getElementById('lineBody').appendChild(tr);
  calcTotals();
}

function fillLine(sel, n) {
  const opt = sel.options[sel.selectedIndex];
  if (opt.value == 0) return;
  const nameInput = sel.parentElement.querySelector('input[name="item_name[]"]');
  const codeInput = sel.parentElement.querySelector('input[name="item_code[]"]');
  const hsnInput  = sel.closest('tr').querySelector('input[name="item_hsn[]"]');
  const rateInput = document.getElementById('rate_'+n);
  const gstSel    = document.getElementById('gst_'+n);
  const unitSel   = sel.closest('tr').querySelector('select[name="item_unit[]"]');
  if (nameInput) nameInput.value = opt.textContent.replace(/^\[(RM|FG)\] /,'').trim();
  if (codeInput) codeInput.value = opt.dataset.code;
  if (hsnInput)  hsnInput.value  = opt.dataset.hsn;
  if (rateInput) rateInput.value = opt.dataset.rate;
  if (gstSel)   { for(let o of gstSel.options) if(o.value==opt.dataset.gst) o.selected=true; }
  if (unitSel)  { for(let o of unitSel.options) if(o.text===opt.dataset.unit) o.selected=true; }
  calcTotals();
}

function removeLine(n) { const r=document.getElementById('line_'+n); if(r) r.remove(); calcTotals(); }

function calcTotals() {
  const rows = document.querySelectorAll('#lineBody tr');
  let subtotal=0, cgst=0, sgst=0, igst=0;
  rows.forEach((tr,idx) => {
    const qtyEl  = tr.querySelector('input[name="item_qty[]"]');
    const rateEl = tr.querySelector('input[name="item_rate[]"]');
    const gstEl  = tr.querySelector('select[name="item_gst[]"]');
    const amtEl  = tr.querySelector('[id^="lamt_"]');
    if (!qtyEl||!rateEl) return;
    const qty  = parseFloat(qtyEl.value)||0;
    const rate = parseFloat(rateEl.value)||0;
    const gstP = parseFloat(gstEl?.value)||0;
    const amt  = qty * rate;
    subtotal  += amt;
    const cg = Math.round(amt*(gstP/2)/100*100)/100;
    const ig = Math.round(amt*gstP/100*100)/100;
    cgst += cg; sgst += cg; // default intrastate
    if (amtEl) amtEl.textContent = '₹'+amt.toFixed(2);
  });
  const discPct = parseFloat(document.getElementById('discPct')?.value)||0;
  const discAmt = subtotal * discPct / 100;
  const taxable = subtotal - discAmt;
  const totalTax = cgst + sgst;
  const grand = taxable + totalTax;
  setText('totSubtotal','₹'+subtotal.toFixed(2));
  setText('totDiscount','-₹'+discAmt.toFixed(2));
  setText('totTaxable','₹'+taxable.toFixed(2));
  setText('totCGST','₹'+cgst.toFixed(2));
  setText('totSGST','₹'+sgst.toFixed(2));
  setText('totGrand','₹'+grand.toFixed(2));
  setText('discLabel',discPct);
  setText('totWords', numberToWords(Math.round(grand)) + ' Rupees Only');
  calcBalance();
}

function calcBalance() {
  const grandEl = document.getElementById('totGrand');
  const paidEl  = document.getElementById('amtPaidNow');
  if (!grandEl || !paidEl) return;
  const grand = parseFloat(grandEl.textContent.replace('₹',''))||0;
  const paid  = parseFloat(paidEl.value)||0;
  const bal   = Math.max(0, grand - paid);
  setText('totPaid','₹'+paid.toFixed(2));
  setText('totBalance','₹'+bal.toFixed(2));
}

function showInvFormError(msg) {
  const box = document.getElementById('invFormError');
  if (!box) { alert(msg); return; }
  box.innerHTML = '<i class="fas fa-triangle-exclamation"></i> ' + msg;
  box.style.display = 'flex';
  box.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

const invForm = document.getElementById('invoiceForm');
if (invForm) {
  invForm.addEventListener('submit', function (e) {
    e.preventDefault();
    const btn = document.getElementById('saveInvoiceBtn');
    if (btn.disabled) return; // guard against double submit

    const errBox = document.getElementById('invFormError');
    if (errBox) errBox.style.display = 'none';

    // Validate at least one line item client-side first (fast feedback)
    const rows = document.querySelectorAll('#lineBody tr');
    let hasItem = false;
    rows.forEach(tr => {
      const nameEl = tr.querySelector('input[name="item_name[]"]');
      if (nameEl && nameEl.value.trim()) hasItem = true;
    });
    if (!hasItem) { showInvFormError('Please add at least one line item before saving.'); return; }

    const originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.style.opacity = '0.8';
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating Invoice...';

    const fd = new FormData(invForm);
    fd.append('ajax', '1');

    // Client-side timeout guard: if the server hasn't responded in 20s,
    // stop spinning and tell the user instead of leaving them staring at
    // an endless spinner (the old "taking too much time" symptom).
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 20000);

    fetch('invoices.php', { method: 'POST', body: fd, signal: controller.signal })
      .then(res => {
        clearTimeout(timeoutId);
        return res.json().catch(() => { throw new Error('Server returned an unexpected response.'); });
      })
      .then(data => {
        if (data.success) {
          btn.innerHTML = '<i class="fas fa-check"></i> Invoice Generated!';
          if (typeof showToast === 'function') showToast('Invoice ' + (data.invoice_number || '') + ' generated!', 'success');
          setTimeout(() => { window.location.href = data.redirect; }, 300);
        } else {
          showInvFormError(data.message || 'Could not save the invoice.');
          btn.disabled = false;
          btn.style.opacity = '1';
          btn.innerHTML = originalHTML;
        }
      })
      .catch(err => {
        clearTimeout(timeoutId);
        const msg = err.name === 'AbortError'
          ? 'The server is taking too long to respond. Please check your connection and try again.'
          : 'Could not reach the server. Please try again.';
        showInvFormError(msg);
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.innerHTML = originalHTML;
      });
  });
}

function setText(id, v) { const e=document.getElementById(id); if(e) e.textContent=v; }

function fillCustomer() {
  const sel = document.getElementById('custSelect');
  const opt = sel.options[sel.selectedIndex];
  const prev = document.getElementById('custPreview');
  if (!opt.dataset.c) { prev.style.display='none'; return; }
  const c = JSON.parse(opt.dataset.c);
  prev.style.display = '';
  prev.innerHTML = `<strong>${c.name||''}</strong>${c.company?'<br>'+c.company:''}<br>${c.address||''} ${c.city||''}<br>${c.gstin?'<strong>GSTIN:</strong> '+c.gstin:''}`;
}

function numberToWords(n) {
  if (n === 0) return 'Zero';
  const ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
  const tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
  function convert(n) {
    if (n < 20) return ones[n];
    if (n < 100) return tens[Math.floor(n/10)] + (n%10?' '+ones[n%10]:'');
    if (n < 1000) return ones[Math.floor(n/100)]+' Hundred'+(n%100?' '+convert(n%100):'');
    if (n < 100000) return convert(Math.floor(n/1000))+' Thousand'+(n%1000?' '+convert(n%1000):'');
    if (n < 10000000) return convert(Math.floor(n/100000))+' Lakh'+(n%100000?' '+convert(n%100000):'');
    return convert(Math.floor(n/10000000))+' Crore'+(n%10000000?' '+convert(n%10000000):'');
  }
  return convert(n);
}

// Add first line on load (for create form)
if (document.getElementById('lineBody')) { addLine(); addLine(); }
</script>

<?php include 'layout_end.php'; ?>
