<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();
$s   = getAllSettings();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: invoices.php'); exit; }

$stmt = $pdo->prepare("SELECT i.*, c.name as cname,c.company,c.phone,c.email,c.address,c.city,c.state,c.pincode,c.gstin FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id WHERE i.id=?");
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) { die('<h2>Invoice not found.</h2>'); }

$vi = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id");
$vi->execute([$id]);
$items = $vi->fetchAll();

// Customer data - prefer joined, fallback snapshot
$cs = json_decode($inv['customer_snapshot'] ?? '{}', true) ?? [];
$custName    = $inv['cname']     ?: ($cs['name']    ?? 'Walk-in Customer');
$custCompany = $inv['company']   ?: ($cs['company'] ?? '');
$custAddr    = $inv['address']   ?: ($cs['address'] ?? '');
$custCity    = $inv['city']      ?: ($cs['city']    ?? '');
$custState   = $inv['state']     ?: ($cs['state']   ?? '');
$custPin     = $inv['pincode']   ?: ($cs['pincode'] ?? '');
$custGST     = $inv['gstin']     ?: ($cs['gstin']   ?? '');
$custPhone   = $inv['phone']     ?: ($cs['phone']   ?? '');

// Company info
$compName    = $s['company_name']   ?? 'Rainbow Colours';
$compAddr    = $s['address']        ?? '';
$compPhone   = $s['phone']          ?? '';
$compEmail   = $s['email']          ?? '';
$compGSTIN   = $s['bill_gstin']     ?? '';
$compPAN     = $s['bill_pan']       ?? '';
$compState   = $s['bill_state']     ?? 'Maharashtra';
$compStateCode = $s['bill_state_code'] ?? '27';
$bankName    = $s['bill_bank_name']    ?? '';
$bankAcc     = $s['bill_bank_account'] ?? '';
$bankIFSC    = $s['bill_bank_ifsc']    ?? '';
$bankBranch  = $s['bill_bank_branch']  ?? '';
$upi         = $s['bill_upi']          ?? '';

// Number to words
if (!function_exists('_rcConv')) {
    function _rcConv($n) {
        $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
        $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
        if ($n < 20) return $ones[$n];
        if ($n < 100) return $tens[(int)($n/10)].($n%10?' '.$ones[$n%10]:'');
        if ($n < 1000) return $ones[(int)($n/100)].' Hundred'.($n%100?' '._rcConv($n%100):'');
        if ($n < 100000) return _rcConv((int)($n/1000)).' Thousand'.($n%1000?' '._rcConv($n%1000):'');
        if ($n < 10000000) return _rcConv((int)($n/100000)).' Lakh'.($n%100000?' '._rcConv($n%100000):'');
        return _rcConv((int)($n/10000000)).' Crore'.($n%10000000?' '._rcConv($n%10000000):'');
    }
}
if (!function_exists('numToWords')) {
    function numToWords($n) {
        $n = (int)round($n);
        if ($n === 0) return 'Zero Rupees Only';
        return _rcConv($n).' Rupees Only';
    }
}

$isNew = isset($_GET['new']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Invoice <?= htmlspecialchars($inv['invoice_number']) ?> – <?= htmlspecialchars($compName) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'Inter',sans-serif; background:#e8e8e8; color:#111; font-size:12px; }

    /* Screen controls (hidden in print) */
    .print-controls { position:fixed; top:0; left:0; right:0; z-index:100; background:#1e2330; padding:10px 24px; display:flex; align-items:center; gap:12px; box-shadow:0 2px 8px rgba(0,0,0,.3); }
    .print-controls h3 { color:#fff; font-size:0.85rem; flex:1; }
    .pc-btn { padding:8px 16px; border-radius:6px; border:none; cursor:pointer; font-size:0.82rem; font-weight:600; font-family:inherit; display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
    .pc-btn.blue { background:linear-gradient(135deg,#3a86ff,#6a4c93); color:#fff; }
    .pc-btn.gray { background:rgba(255,255,255,.12); color:#ccc; }
    .pc-btn.green { background:rgba(42,157,143,.2); color:#2a9d8f; border:1px solid rgba(42,157,143,.3); }

    .page-wrap { padding: 80px 20px 40px; display:flex; justify-content:center; }

    /* A4 Invoice */
    .invoice-a4 {
      width:210mm;
      min-height:297mm;
      background:#fff;
      box-shadow:0 4px 32px rgba(0,0,0,.18);
      border-radius:2px;
      display:flex;
      flex-direction:column;
      overflow:hidden;
      position:relative;
    }

    /* RAINBOW TOP BAR */
    .inv-rainbow-bar { height:5px; background:linear-gradient(90deg,#e63946,#f4a261,#e9c46a,#2a9d8f,#3a86ff,#6a4c93); }

    /* HEADER */
    .inv-header { display:flex; align-items:flex-start; justify-content:space-between; padding:22px 28px 16px; border-bottom:2px solid #f0f0f0; }
    .inv-company { flex:1; }
    .inv-logo-row { display:flex; align-items:center; gap:10px; margin-bottom:8px; }
    .inv-logo-row svg { flex-shrink:0; }
    .inv-co-name { font-size:16px; font-weight:800; color:#111; letter-spacing:-0.3px; line-height:1.1; }
    .inv-co-tagline { font-size:9px; color:#e63946; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; margin-top:1px; }
    .inv-co-details { font-size:9.5px; color:#555; line-height:1.6; margin-top:8px; }
    .inv-co-details strong { color:#111; }
    .inv-title-box { text-align:right; }
    .inv-title-box .inv-word { font-size:28px; font-weight:900; color:#111; letter-spacing:-1px; line-height:1; }
    .inv-title-box .inv-number { font-size:12px; font-weight:700; color:#3a86ff; margin-top:4px; }
    .inv-title-box .inv-dates { font-size:9px; color:#777; margin-top:6px; line-height:1.7; }
    .inv-status-pill { display:inline-block; padding:3px 10px; border-radius:100px; font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; margin-top:6px; }
    .inv-status-pill.draft { background:#ffe9d0; color:#b45309; }
    .inv-status-pill.sent { background:#dbeafe; color:#1d4ed8; }
    .inv-status-pill.paid { background:#dcfce7; color:#166534; }
    .inv-status-pill.partial { background:#fef9c3; color:#854d0e; }
    .inv-status-pill.overdue { background:#fee2e2; color:#991b1b; }
    .inv-status-pill.cancelled { background:#f3f4f6; color:#6b7280; }

    /* BILL TO / FROM */
    .inv-parties { display:grid; grid-template-columns:1fr 1fr; gap:0; border-bottom:1px solid #f0f0f0; }
    .inv-party { padding:14px 28px; }
    .inv-party:first-child { border-right:1px solid #f0f0f0; }
    .inv-party-label { font-size:8px; font-weight:800; color:#e63946; letter-spacing:2px; text-transform:uppercase; margin-bottom:6px; }
    .inv-party-name { font-size:13px; font-weight:700; color:#111; }
    .inv-party-company { font-size:10px; font-weight:600; color:#444; margin-top:1px; }
    .inv-party-addr { font-size:9.5px; color:#666; margin-top:5px; line-height:1.6; }
    .inv-party-gst { font-size:9px; color:#333; margin-top:5px; }
    .inv-party-gst strong { color:#111; }

    /* ITEMS TABLE */
    .inv-table-wrap { padding:0 28px; flex:1; }
    .inv-table { width:100%; border-collapse:collapse; margin-top:18px; }
    .inv-table thead th { background:#111; color:#fff; font-size:9px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; padding:8px 10px; text-align:left; }
    .inv-table thead th:last-child, .inv-table thead th.right { text-align:right; }
    .inv-table tbody tr:nth-child(even) { background:#fafafa; }
    .inv-table tbody td { padding:8px 10px; font-size:10px; color:#333; border-bottom:1px solid #f0f0f0; vertical-align:top; }
    .inv-table tbody td.right { text-align:right; font-weight:600; }
    .inv-table tbody td.item-name { font-weight:600; color:#111; }
    .inv-table tbody td small { font-size:8.5px; color:#888; display:block; margin-top:1px; }
    .inv-table tfoot td { padding:7px 10px; font-size:10px; }
    .inv-table tfoot tr.sep td { border-top:1px solid #e0e0e0; }
    .inv-table tfoot tr.grand td { border-top:2px solid #111; background:#111; color:#fff; font-size:12px; font-weight:700; }

    /* TOTALS + BANK SIDE BY SIDE */
    .inv-footer-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; border-top:2px solid #111; margin:0 28px; }
    .inv-bank-section { padding:14px 18px 14px 0; border-right:1px solid #e0e0e0; }
    .inv-bank-section h5 { font-size:8.5px; font-weight:800; color:#e63946; letter-spacing:1.5px; text-transform:uppercase; margin-bottom:8px; }
    .inv-bank-row { display:flex; gap:6px; font-size:9.5px; color:#333; margin-bottom:3px; }
    .inv-bank-row strong { color:#111; min-width:70px; }
    .inv-amount-words { margin-top:10px; background:#fffbeb; border:1px solid #fde68a; border-radius:4px; padding:8px 10px; font-size:9.5px; color:#92400e; }
    .inv-amount-words strong { display:block; font-size:8px; text-transform:uppercase; letter-spacing:1px; color:#b45309; margin-bottom:3px; }
    .inv-totals-section { padding:14px 0 14px 18px; }
    .inv-tot-row { display:flex; justify-content:space-between; font-size:10px; color:#444; margin-bottom:5px; padding:3px 0; }
    .inv-tot-row.disc { color:#16a34a; }
    .inv-tot-row.sep { border-top:1px dashed #ddd; padding-top:8px; margin-top:4px; }
    .inv-tot-row.grand { border-top:2px solid #111; padding-top:8px; margin-top:6px; font-size:14px; font-weight:800; color:#111; }
    .inv-tot-row strong { color:#111; }

    /* TERMS & SIGN */
    .inv-terms-sign { display:grid; grid-template-columns:1fr 1fr; gap:0; padding:12px 28px 16px; border-top:1px solid #f0f0f0; margin-top:auto; }
    .inv-terms { font-size:9px; color:#666; line-height:1.7; }
    .inv-terms strong { display:block; font-size:8px; letter-spacing:1px; text-transform:uppercase; color:#333; margin-bottom:4px; }
    .inv-sign { text-align:right; }
    .inv-sign .sign-company { font-size:10px; font-weight:700; color:#111; margin-bottom:32px; }
    .inv-sign .sign-line { border-top:1px solid #333; display:inline-block; width:130px; font-size:8.5px; color:#555; padding-top:4px; }

    /* FOOTER */
    .inv-page-footer { background:#111; color:#aaa; font-size:8.5px; text-align:center; padding:8px 28px; letter-spacing:.3px; }
    .inv-page-footer span { color:#fff; }

    /* WATERMARK for paid */
    .inv-watermark { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) rotate(-35deg); font-size:80px; font-weight:900; color:rgba(42,157,143,.08); letter-spacing:4px; pointer-events:none; z-index:0; text-transform:uppercase; }

    /* ===== PRINT STYLES ===== */
    @media print {
      body { background:#fff; font-size:11px; }
      .print-controls { display:none !important; }
      .page-wrap { padding:0; display:block; }
      .invoice-a4 { width:100%; min-height:auto; box-shadow:none; border-radius:0; }
      @page { size:A4; margin:8mm; }
    }
  </style>
</head>
<body>

<!-- SCREEN CONTROLS (hidden on print) -->
<div class="print-controls">
  <h3><i class="fas fa-file-invoice-dollar" style="color:#3a86ff;margin-right:6px;"></i>
    Invoice <?= htmlspecialchars($inv['invoice_number']) ?>
    <?php if ($isNew): ?> <span style="background:#2a9d8f;color:#fff;padding:2px 8px;border-radius:100px;font-size:0.72rem;margin-left:8px;">NEW</span><?php endif; ?>
  </h3>
  <a href="invoices.php?view=<?= $id ?>" class="pc-btn gray"><i class="fas fa-arrow-left"></i> Back</a>
  <a href="invoices.php" class="pc-btn gray"><i class="fas fa-list"></i> All Invoices</a>
  <a href="invoices.php?action=create" class="pc-btn green"><i class="fas fa-plus"></i> New Invoice</a>
  <button onclick="window.print()" class="pc-btn blue"><i class="fas fa-print"></i> Print / Save as PDF</button>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</div>

<div class="page-wrap">
<div class="invoice-a4">

  <?php if ($inv['status'] === 'paid'): ?>
  <div class="inv-watermark">PAID</div>
  <?php elseif ($inv['status'] === 'cancelled'): ?>
  <div class="inv-watermark" style="color:rgba(230,57,70,0.08);">CANCELLED</div>
  <?php endif; ?>

  <!-- RAINBOW BAR -->
  <div class="inv-rainbow-bar"></div>

  <!-- HEADER -->
  <div class="inv-header">
    <div class="inv-company">
      <div class="inv-logo-row">
        <svg width="38" height="38" viewBox="0 0 44 44" fill="none">
          <path d="M8 36L22 8L36 36" stroke="url(#ip1)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M14 26H30" stroke="url(#ip2)" stroke-width="3" stroke-linecap="round"/>
          <defs>
            <linearGradient id="ip1" x1="8" y1="8" x2="36" y2="36" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/></linearGradient>
            <linearGradient id="ip2" x1="14" y1="26" x2="30" y2="26" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/></linearGradient>
          </defs>
        </svg>
        <div>
          <div class="inv-co-name"><?= htmlspecialchars($compName) ?></div>
          <div class="inv-co-tagline"><?= htmlspecialchars($s['tagline'] ?? 'Strength, Style & Colour') ?></div>
        </div>
      </div>
      <div class="inv-co-details">
        <?= nl2br(htmlspecialchars($compAddr)) ?><br>
        <?php if ($compPhone): ?><strong>Ph:</strong> <?= htmlspecialchars($compPhone) ?> &nbsp;&nbsp;<?php endif; ?>
        <?php if ($compEmail): ?><strong>Email:</strong> <?= htmlspecialchars($compEmail) ?><?php endif; ?><br>
        <?php if ($compGSTIN): ?><strong>GSTIN:</strong> <?= htmlspecialchars($compGSTIN) ?> &nbsp;&nbsp;<?php endif; ?>
        <?php if ($compPAN): ?><strong>PAN:</strong> <?= htmlspecialchars($compPAN) ?><?php endif; ?><br>
        <strong>State:</strong> <?= htmlspecialchars($compState) ?> (<?= htmlspecialchars($compStateCode) ?>)
      </div>
    </div>
    <div class="inv-title-box">
      <div class="inv-word">TAX INVOICE</div>
      <div class="inv-number"><?= htmlspecialchars($inv['invoice_number']) ?></div>
      <div class="inv-dates">
        <strong>Invoice Date:</strong> <?= date('d F Y', strtotime($inv['invoice_date'])) ?><br>
        <strong>Due Date:</strong> <?= date('d F Y', strtotime($inv['due_date'])) ?><br>
        <?php if ($inv['payment_method']): ?><strong>Payment:</strong> <?= htmlspecialchars($inv['payment_method']) ?><?php endif; ?>
      </div>
      <div><span class="inv-status-pill <?= $inv['status'] ?>"><?= strtoupper($inv['status']) ?></span></div>
    </div>
  </div>

  <!-- PARTIES -->
  <div class="inv-parties">
    <div class="inv-party">
      <div class="inv-party-label">Bill To</div>
      <div class="inv-party-name"><?= htmlspecialchars($custName) ?></div>
      <?php if ($custCompany): ?><div class="inv-party-company"><?= htmlspecialchars($custCompany) ?></div><?php endif; ?>
      <div class="inv-party-addr">
        <?= nl2br(htmlspecialchars($custAddr)) ?>
        <?= $custCity ? htmlspecialchars($custCity) : '' ?><?= $custState ? ', '.htmlspecialchars($custState) : '' ?><?= $custPin ? ' – '.htmlspecialchars($custPin) : '' ?>
        <?php if ($custPhone): ?><br><?= htmlspecialchars($custPhone) ?><?php endif; ?>
      </div>
      <?php if ($custGST): ?><div class="inv-party-gst"><strong>GSTIN:</strong> <?= htmlspecialchars($custGST) ?></div><?php endif; ?>
    </div>
    <div class="inv-party">
      <div class="inv-party-label">Place of Supply</div>
      <div class="inv-party-name" style="font-size:11px;"><?= htmlspecialchars($custState ?: $compState) ?></div>
      <?php if ($inv['notes']): ?>
      <div style="margin-top:10px;">
        <div class="inv-party-label" style="margin-bottom:3px;">Note</div>
        <div class="inv-party-addr"><?= nl2br(htmlspecialchars($inv['notes'])) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ITEMS TABLE -->
  <div class="inv-table-wrap">
    <table class="inv-table">
      <thead>
        <tr>
          <th style="width:30px;">#</th>
          <th>Description of Goods/Services</th>
          <th>HSN</th>
          <th>Unit</th>
          <th class="right">Qty</th>
          <th class="right">Rate (₹)</th>
          <th class="right">Amount (₹)</th>
          <th class="right">GST%</th>
          <?php if ($inv['cgst_total'] > 0): ?>
          <th class="right">CGST (₹)</th>
          <th class="right">SGST (₹)</th>
          <?php else: ?>
          <th class="right">IGST (₹)</th>
          <?php endif; ?>
          <th class="right">Total (₹)</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $i => $li): ?>
        <tr>
          <td style="color:#888;"><?= $i+1 ?></td>
          <td class="item-name"><?= htmlspecialchars($li['item_name']) ?><?php if ($li['item_code']): ?><small><?= htmlspecialchars($li['item_code']) ?></small><?php endif; ?><?php if ($li['description']): ?><small><?= htmlspecialchars($li['description']) ?></small><?php endif; ?></td>
          <td><?= htmlspecialchars($li['hsn_code']?:'—') ?></td>
          <td><?= htmlspecialchars($li['unit']) ?></td>
          <td class="right"><?= $li['qty']+0 ?></td>
          <td class="right"><?= number_format($li['rate'],2) ?></td>
          <td class="right"><?= number_format($li['amount'],2) ?></td>
          <td class="right"><?= $li['gst_rate']+0 ?>%</td>
          <?php if ($inv['cgst_total'] > 0): ?>
          <td class="right"><?= number_format($li['cgst'],2) ?></td>
          <td class="right"><?= number_format($li['sgst'],2) ?></td>
          <?php else: ?>
          <td class="right"><?= number_format($li['igst'],2) ?></td>
          <?php endif; ?>
          <td class="right" style="color:#111;"><?= number_format($li['line_total'],2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr class="sep">
          <td colspan="<?= $inv['cgst_total']>0?9:8 ?>" style="text-align:right;color:#555;">Subtotal</td>
          <td class="right" style="font-weight:700;">₹<?= number_format($inv['subtotal'],2) ?></td>
          <td></td>
        </tr>
        <?php if ($inv['discount_amt'] > 0): ?>
        <tr>
          <td colspan="<?= $inv['cgst_total']>0?9:8 ?>" style="text-align:right;color:#16a34a;">Discount (<?= $inv['discount_pct'] ?>%)</td>
          <td class="right" style="color:#16a34a;">-₹<?= number_format($inv['discount_amt'],2) ?></td>
          <td></td>
        </tr>
        <?php endif; ?>
        <?php if ($inv['cgst_total'] > 0): ?>
        <tr>
          <td colspan="9" style="text-align:right;color:#555;">CGST Total</td>
          <td class="right">₹<?= number_format($inv['cgst_total'],2) ?></td>
          <td></td>
        </tr>
        <tr>
          <td colspan="9" style="text-align:right;color:#555;">SGST Total</td>
          <td class="right">₹<?= number_format($inv['sgst_total'],2) ?></td>
          <td></td>
        </tr>
        <?php else: ?>
        <tr>
          <td colspan="8" style="text-align:right;color:#555;">IGST Total</td>
          <td class="right">₹<?= number_format($inv['igst_total'],2) ?></td>
          <td></td>
        </tr>
        <?php endif; ?>
        <tr class="grand">
          <td colspan="<?= $inv['cgst_total']>0?10:9 ?>" style="text-align:right;letter-spacing:.3px;">GRAND TOTAL</td>
          <td class="right">₹<?= number_format($inv['grand_total'],2) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- BANK + TOTALS -->
  <div class="inv-footer-grid">
    <div class="inv-bank-section">
      <h5>Bank Details</h5>
      <?php if ($bankName): ?><div class="inv-bank-row"><strong>Bank:</strong> <?= htmlspecialchars($bankName) ?></div><?php endif; ?>
      <?php if ($bankAcc): ?><div class="inv-bank-row"><strong>Account:</strong> <?= htmlspecialchars($bankAcc) ?></div><?php endif; ?>
      <?php if ($bankIFSC): ?><div class="inv-bank-row"><strong>IFSC:</strong> <?= htmlspecialchars($bankIFSC) ?></div><?php endif; ?>
      <?php if ($bankBranch): ?><div class="inv-bank-row"><strong>Branch:</strong> <?= htmlspecialchars($bankBranch) ?></div><?php endif; ?>
      <?php if ($upi): ?><div class="inv-bank-row"><strong>UPI:</strong> <?= htmlspecialchars($upi) ?></div><?php endif; ?>
      <div class="inv-amount-words">
        <strong>Amount in Words</strong>
        <?= htmlspecialchars(numToWords($inv['grand_total'])) ?>
      </div>
    </div>
    <div class="inv-totals-section">
      <div class="inv-tot-row"><span>Subtotal</span><strong>₹<?= number_format($inv['subtotal'],2) ?></strong></div>
      <?php if ($inv['discount_amt'] > 0): ?>
      <div class="inv-tot-row disc"><span>Discount (<?= $inv['discount_pct'] ?>%)</span><strong>-₹<?= number_format($inv['discount_amt'],2) ?></strong></div>
      <?php endif; ?>
      <div class="inv-tot-row"><span>Taxable Amount</span><strong>₹<?= number_format($inv['taxable_amount'],2) ?></strong></div>
      <?php if ($inv['cgst_total'] > 0): ?>
      <div class="inv-tot-row"><span>CGST</span><strong>₹<?= number_format($inv['cgst_total'],2) ?></strong></div>
      <div class="inv-tot-row"><span>SGST</span><strong>₹<?= number_format($inv['sgst_total'],2) ?></strong></div>
      <?php else: ?>
      <div class="inv-tot-row"><span>IGST</span><strong>₹<?= number_format($inv['igst_total'],2) ?></strong></div>
      <?php endif; ?>
      <div class="inv-tot-row grand"><span>GRAND TOTAL</span><strong>₹<?= number_format($inv['grand_total'],2) ?></strong></div>
      <?php if ($inv['amount_paid'] > 0): ?>
      <div class="inv-tot-row" style="color:#16a34a;"><span>Amount Received</span><strong>₹<?= number_format($inv['amount_paid'],2) ?></strong></div>
      <div class="inv-tot-row" style="color:<?= $inv['balance_due']>0?'#dc2626':'#16a34a'; ?>;font-weight:700;"><span>Balance Due</span><strong>₹<?= number_format($inv['balance_due'],2) ?></strong></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- TERMS + SIGNATURE -->
  <div class="inv-terms-sign">
    <div class="inv-terms">
      <strong>Terms &amp; Conditions</strong>
      <?= nl2br(htmlspecialchars($inv['terms'] ?? '')) ?>
    </div>
    <div class="inv-sign">
      <div class="sign-company">For <?= htmlspecialchars($compName) ?></div>
      <div class="sign-line">Authorised Signatory</div>
    </div>
  </div>

  <!-- PAGE FOOTER -->
  <div class="inv-page-footer">
    Thank you for your business! &bull; <span><?= htmlspecialchars($compName) ?></span> &bull; <?= htmlspecialchars($s['website'] ?? '') ?> &bull; <?= htmlspecialchars($compPhone) ?>
  </div>

</div><!-- /invoice-a4 -->
</div><!-- /page-wrap -->

<script>
<?php if ($isNew): ?>
// Auto-print on new invoice creation
window.addEventListener('load', function() {
  setTimeout(function() { window.print(); }, 800);
});
<?php endif; ?>
</script>
</body>
</html>
