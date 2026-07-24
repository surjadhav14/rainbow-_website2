<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

// ── Filters ──────────────────────────────────────────────────────────────
$fStatus    = $_GET['status']     ?? '';
$fFrom      = $_GET['date_from']  ?? '';
$fTo        = $_GET['date_to']    ?? '';
$fCustomer  = $_GET['customer']   ?? '';
$fSearch    = trim($_GET['search'] ?? '');
$export     = $_GET['export']     ?? '';   // csv | excel

// Build WHERE
$where  = ['1=1'];
$params = [];

if ($fStatus) {
    $where[]  = 'i.status = ?';
    $params[] = $fStatus;
}
if ($fFrom) {
    $where[]  = 'i.invoice_date >= ?';
    $params[] = $fFrom;
}
if ($fTo) {
    $where[]  = 'i.invoice_date <= ?';
    $params[] = $fTo;
}
if ($fCustomer) {
    $where[]  = 'i.customer_id = ?';
    $params[] = (int)$fCustomer;
}
if ($fSearch) {
    $where[]  = '(i.invoice_number LIKE ? OR c.name LIKE ? OR c.company LIKE ?)';
    $s = "%$fSearch%";
    $params = array_merge($params, [$s, $s, $s]);
}

$whereSQL = implode(' AND ', $where);

$sql = "SELECT i.*, c.name as cname, c.company, c.phone
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE $whereSQL
        ORDER BY i.invoice_date DESC, i.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

// ── Export ────────────────────────────────────────────────────────────────
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="invoice-report-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Invoice #','Customer','Company','Phone','Date','Due Date','Status','Subtotal','Discount','Tax','Grand Total','Paid','Balance']);
    foreach ($invoices as $r) {
        fputcsv($out, [
            $r['invoice_number'],
            $r['cname'] ?: (json_decode($r['customer_snapshot'] ?? '{}', true)['name'] ?? 'Walk-in'),
            $r['company'] ?? '',
            $r['phone']   ?? '',
            $r['invoice_date'],
            $r['due_date'],
            $r['status'],
            $r['subtotal'],
            $r['discount_amt'],
            ($r['cgst_total'] + $r['sgst_total'] + $r['igst_total']),
            $r['grand_total'],
            $r['amount_paid'],
            $r['balance_due'],
        ]);
    }
    fclose($out);
    exit;
}

if ($export === 'excel') {
    // Simple Excel XML (SpreadsheetML — opens in Excel/LibreOffice)
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="invoice-report-' . date('Y-m-d') . '.xls"');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Styles>
      <Style ss:ID="h"><Font ss:Bold="1"/><Interior ss:Color="#1e2330" ss:Pattern="Solid"/><Font ss:Color="#ffffff" ss:Bold="1"/></Style>
      <Style ss:ID="n"><NumberFormat ss:Format="#,##0.00"/></Style>
    </Styles>
    <Worksheet ss:Name="Invoice Report"><Table>';
    $cols = ['Invoice #','Customer','Company','Phone','Date','Due Date','Status','Subtotal','Discount','Tax','Grand Total','Paid','Balance'];
    echo '<Row>';
    foreach ($cols as $c) echo '<Cell ss:StyleID="h"><Data ss:Type="String">' . htmlspecialchars($c) . '</Data></Cell>';
    echo '</Row>';
    foreach ($invoices as $r) {
        $cust = $r['cname'] ?: (json_decode($r['customer_snapshot'] ?? '{}', true)['name'] ?? 'Walk-in');
        $tax  = $r['cgst_total'] + $r['sgst_total'] + $r['igst_total'];
        $row  = [
            $r['invoice_number'], $cust, $r['company'] ?? '', $r['phone'] ?? '',
            $r['invoice_date'], $r['due_date'], $r['status'],
            $r['subtotal'], $r['discount_amt'], $tax,
            $r['grand_total'], $r['amount_paid'], $r['balance_due'],
        ];
        echo '<Row>';
        foreach ($row as $i => $v) {
            $isNum = $i >= 7;
            echo '<Cell' . ($isNum ? ' ss:StyleID="n"' : '') . '><Data ss:Type="' . ($isNum ? 'Number' : 'String') . '">' . htmlspecialchars((string)$v) . '</Data></Cell>';
        }
        echo '</Row>';
    }
    echo '</Table></Worksheet></Workbook>';
    exit;
}

// ── Summary stats ─────────────────────────────────────────────────────────
$totalInvoices  = count($invoices);
$totalRevenue   = array_sum(array_column($invoices, 'grand_total'));
$totalPaid      = array_sum(array_column($invoices, 'amount_paid'));
$totalBalance   = array_sum(array_column($invoices, 'balance_due'));

// Status breakdown
$statusCounts = [];
$statusTotals = [];
foreach ($invoices as $r) {
    $st = $r['status'];
    $statusCounts[$st] = ($statusCounts[$st] ?? 0) + 1;
    $statusTotals[$st] = ($statusTotals[$st] ?? 0) + $r['grand_total'];
}

// Monthly revenue (last 12 months)
$monthlySQL = "SELECT DATE_FORMAT(invoice_date,'%Y-%m') as ym,
                      SUM(grand_total) as rev,
                      COUNT(*) as cnt
               FROM invoices
               WHERE invoice_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                 AND status != 'cancelled'
               GROUP BY ym ORDER BY ym";
$monthly = $pdo->query($monthlySQL)->fetchAll();

// Customers list for filter
$customers = $pdo->query("SELECT id,name,company FROM customers ORDER BY name")->fetchAll();

$pageTitle = 'Billing Reports';
include 'layout.php';
?>

<style>
.rp-filter-card{background:var(--card);border:1px solid var(--border);border-radius:13px;padding:20px 24px;margin-bottom:22px;}
.rp-filter-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;align-items:end;}
.rp-filter-grid label{display:block;font-size:0.78rem;color:var(--muted);margin-bottom:4px;font-weight:600;letter-spacing:.3px;}
.rp-filter-grid input,.rp-filter-grid select{width:100%;padding:9px 11px;border:1px solid var(--border);border-radius:8px;background:var(--dark2);color:var(--text);font-size:0.85rem;font-family:inherit;outline:none;transition:border .2s;}
.rp-filter-grid input:focus,.rp-filter-grid select:focus{border-color:var(--blue);}
.rp-filter-btns{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;}
.rp-stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
@media(max-width:700px){.rp-stat-row{grid-template-columns:repeat(2,1fr);}}
.rp-stat{position:relative;background:linear-gradient(180deg, rgba(255,255,255,.02), transparent 40%), var(--card);border:1px solid var(--border);border-radius:13px;padding:16px 18px;display:flex;align-items:center;gap:14px;overflow:hidden;transition:transform .2s ease,box-shadow .2s ease;}
.rp-stat::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--rp-accent,linear-gradient(90deg,var(--blue),var(--purple)));}
.rp-stat:hover{transform:translateY(-3px);box-shadow:0 10px 24px rgba(0,0,0,.3);}
.rp-stat-icon{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;color:#fff;background:var(--rp-accent);box-shadow:0 4px 12px rgba(0,0,0,.22);}
.rp-stat-icon.blue{--rp-accent:linear-gradient(135deg,#3a86ff,#6a4c93);}
.rp-stat-icon.green{--rp-accent:linear-gradient(135deg,#2a9d8f,#06d6a0);}
.rp-stat-icon.orange{--rp-accent:linear-gradient(135deg,#f4a261,#ff8c42);}
.rp-stat-icon.red{--rp-accent:linear-gradient(135deg,#e63946,#ff8094);}
.rp-stat-body .val{font-size:1.28rem;font-weight:800;color:var(--text);letter-spacing:-.2px;}
.rp-stat-body .lbl{font-size:0.74rem;color:var(--muted);margin-top:3px;font-weight:500;}
.rp-charts-grid{display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:22px;}
@media(max-width:800px){.rp-charts-grid{grid-template-columns:1fr;}}
.rp-chart-card{background:var(--card);border:1px solid var(--border);border-radius:13px;padding:18px 20px;}
.rp-chart-card h4{font-size:0.9rem;font-weight:700;color:var(--text);margin-bottom:14px;}
canvas{max-width:100%;}
.rp-table-card{background:var(--card);border:1px solid var(--border);border-radius:13px;overflow:hidden;margin-bottom:22px;}
.rp-table-head{display:flex;align-items:center;justify-content:space-between;padding:15px 20px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:10px;}
.rp-table-head h3{font-size:0.95rem;font-weight:700;}
.export-btns{display:flex;gap:8px;}
.rp-table-wrap{overflow-x:auto;}
.rp-table-wrap table{width:100%;border-collapse:collapse;font-size:0.83rem;}
.rp-table-wrap thead th{background:var(--dark3);color:var(--muted);padding:11px 14px;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:.5px;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid var(--border);}
.rp-table-wrap tbody td{padding:11px 14px;border-bottom:1px solid var(--border);vertical-align:middle;color:var(--text);}
.rp-table-wrap tbody tr:hover td{background:rgba(255,255,255,.02);}
.donut-legend{margin-top:12px;}
.donut-legend-item{display:flex;align-items:center;gap:8px;font-size:0.8rem;margin-bottom:6px;color:var(--text);}
.donut-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.no-data-row td{text-align:center;padding:44px;color:var(--muted);}
</style>

<div class="admin-header-row">
  <div>
    <h1><i class="fas fa-chart-bar" style="color:var(--blue);margin-right:8px;"></i>Billing Reports</h1>
    <p>Invoice history, analytics, and exports</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="billing.php" class="btn-sm btn-outline-sm"><i class="fas fa-arrow-left"></i> Back to Billing</a>
    <a href="invoices.php?action=create" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> New Invoice</a>
  </div>
</div>

<!-- FILTERS -->
<div class="rp-filter-card">
  <form method="GET" action="">
    <div class="rp-filter-grid">
      <div>
        <label>Search</label>
        <input type="text" name="search" placeholder="Invoice # or customer…" value="<?= htmlspecialchars($fSearch) ?>">
      </div>
      <div>
        <label>Status</label>
        <select name="status">
          <option value="">All Statuses</option>
          <?php foreach(['draft','sent','paid','partial','overdue','cancelled'] as $st): ?>
          <option value="<?= $st ?>" <?= $fStatus===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Customer</label>
        <select name="customer">
          <option value="">All Customers</option>
          <?php foreach($customers as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $fCustomer==(string)$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?><?= $c['company']?' ('.$c['company'].')':'' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Date From</label>
        <input type="date" name="date_from" value="<?= htmlspecialchars($fFrom) ?>">
      </div>
      <div>
        <label>Date To</label>
        <input type="date" name="date_to" value="<?= htmlspecialchars($fTo) ?>">
      </div>
    </div>
    <div class="rp-filter-btns">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-filter"></i> Apply Filters</button>
      <a href="billing_reports.php" class="btn-sm btn-outline-sm"><i class="fas fa-times"></i> Clear</a>
    </div>
  </form>
</div>

<!-- STATS -->
<div class="rp-stat-row">
  <div class="rp-stat">
    <div class="rp-stat-icon blue"><i class="fas fa-receipt"></i></div>
    <div class="rp-stat-body"><div class="val"><?= $totalInvoices ?></div><div class="lbl">Invoices</div></div>
  </div>
  <div class="rp-stat">
    <div class="rp-stat-icon green"><i class="fas fa-indian-rupee-sign"></i></div>
    <div class="rp-stat-body"><div class="val">₹<?= number_format($totalRevenue,2) ?></div><div class="lbl">Total Revenue</div></div>
  </div>
  <div class="rp-stat">
    <div class="rp-stat-icon orange"><i class="fas fa-check-circle"></i></div>
    <div class="rp-stat-body"><div class="val">₹<?= number_format($totalPaid,2) ?></div><div class="lbl">Amount Collected</div></div>
  </div>
  <div class="rp-stat">
    <div class="rp-stat-icon red"><i class="fas fa-clock"></i></div>
    <div class="rp-stat-body"><div class="val">₹<?= number_format($totalBalance,2) ?></div><div class="lbl">Outstanding</div></div>
  </div>
</div>

<!-- CHARTS -->
<div class="rp-charts-grid">
  <div class="rp-chart-card">
    <h4><i class="fas fa-chart-line" style="color:var(--blue);margin-right:6px;"></i>Monthly Revenue (Last 12 Months)</h4>
    <canvas id="monthlyChart" height="200"></canvas>
  </div>
  <div class="rp-chart-card">
    <h4><i class="fas fa-chart-pie" style="color:var(--purple,#6a4c93);margin-right:6px;"></i>Status Breakdown</h4>
    <canvas id="statusChart" height="200"></canvas>
    <div class="donut-legend" id="statusLegend"></div>
  </div>
</div>

<!-- TABLE -->
<div class="rp-table-card">
  <div class="rp-table-head">
    <h3><i class="fas fa-list" style="color:var(--blue);margin-right:6px;"></i>Invoice History
      <span style="font-weight:400;font-size:0.82rem;color:var(--muted);margin-left:8px;">(<?= $totalInvoices ?> records)</span>
    </h3>
    <div class="export-btns">
      <a href="?<?= http_build_query(array_merge($_GET,['export'=>'csv'])) ?>" class="btn-sm btn-success-sm"><i class="fas fa-file-csv"></i> Export CSV</a>
      <a href="?<?= http_build_query(array_merge($_GET,['export'=>'excel'])) ?>" class="btn-sm btn-outline-sm"><i class="fas fa-file-excel"></i> Export Excel</a>
    </div>
  </div>
  <div class="rp-table-wrap">
    <table>
      <thead>
        <tr>
          <th>Invoice #</th>
          <th>Customer</th>
          <th>Date</th>
          <th>Due Date</th>
          <th>Status</th>
          <th style="text-align:right;">Subtotal</th>
          <th style="text-align:right;">Tax</th>
          <th style="text-align:right;">Grand Total</th>
          <th style="text-align:right;">Paid</th>
          <th style="text-align:right;">Balance</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$invoices): ?>
        <tr class="no-data-row"><td colspan="11"><i class="fas fa-inbox" style="font-size:2rem;opacity:.3;"></i><br>No invoices match your filters.</td></tr>
        <?php endif; ?>
        <?php foreach($invoices as $r): 
          $cust = $r['cname'] ?: (json_decode($r['customer_snapshot']??'{}',true)['name'] ?? 'Walk-in');
          $tax  = $r['cgst_total'] + $r['sgst_total'] + $r['igst_total'];
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['invoice_number']) ?></strong></td>
          <td><?= htmlspecialchars($cust) ?><?php if($r['company']): ?><br><small style="color:var(--muted);"><?= htmlspecialchars($r['company']) ?></small><?php endif; ?></td>
          <td><?= date('d M Y', strtotime($r['invoice_date'])) ?></td>
          <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
          <td><span class="inv-badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
          <td style="text-align:right;">₹<?= number_format($r['subtotal'],2) ?></td>
          <td style="text-align:right;">₹<?= number_format($tax,2) ?></td>
          <td style="text-align:right;font-weight:700;">₹<?= number_format($r['grand_total'],2) ?></td>
          <td style="text-align:right;color:#16a34a;">₹<?= number_format($r['amount_paid'],2) ?></td>
          <td style="text-align:right;color:<?= $r['balance_due']>0?'#dc2626':'#16a34a' ?>;font-weight:600;">₹<?= number_format($r['balance_due'],2) ?></td>
          <td style="display:flex;gap:4px;">
            <a href="invoices.php?view=<?= $r['id'] ?>" class="icon-btn" title="View"><i class="fas fa-eye"></i></a>
            <a href="invoice_print.php?id=<?= $r['id'] ?>" target="_blank" class="icon-btn" title="Print"><i class="fas fa-print"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
// Monthly Revenue Chart
const monthlyData = <?= json_encode(array_map(fn($r)=>['ym'=>$r['ym'],'rev'=>(float)$r['rev'],'cnt'=>(int)$r['cnt']], $monthly)) ?>;
const months = monthlyData.map(r => {
  const [y,m] = r.ym.split('-');
  return new Date(y,m-1).toLocaleString('default',{month:'short',year:'2-digit'});
});
const revs = monthlyData.map(r => r.rev);

const isDark = document.body.classList.contains('dark') || window.matchMedia('(prefers-color-scheme:dark)').matches;
const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
const textColor = isDark ? '#aaa' : '#555';

new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: months,
    datasets: [{
      label: 'Revenue (₹)',
      data: revs,
      backgroundColor: 'rgba(58,134,255,0.7)',
      borderColor: '#3a86ff',
      borderWidth: 1,
      borderRadius: 4,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { ticks: { color: textColor, callback: v => '₹' + v.toLocaleString('en-IN') }, grid: { color: gridColor } },
      x: { ticks: { color: textColor }, grid: { color: 'transparent' } }
    }
  }
});

// Status Donut
const statusData = <?= json_encode(array_values(array_map(fn($st)=>['status'=>$st,'count'=>$statusCounts[$st]??0,'total'=>$statusTotals[$st]??0],['paid','sent','partial','draft','overdue','cancelled']))) ?>;
const palette = {'paid':'#2a9d8f','sent':'#3a86ff','partial':'#e9c46a','draft':'#f4a261','overdue':'#e63946','cancelled':'#9ca3af'};
const sLabels = statusData.map(r => r.status.charAt(0).toUpperCase()+r.status.slice(1));
const sCounts = statusData.map(r => r.count);
const sColors = statusData.map(r => palette[r.status] || '#999');

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: { labels: sLabels, datasets: [{ data: sCounts, backgroundColor: sColors, borderWidth: 2 }] },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    cutout: '65%'
  }
});

// Legend
const leg = document.getElementById('statusLegend');
statusData.forEach((r,i) => {
  if (!r.count) return;
  leg.innerHTML += `<div class="donut-legend-item"><div class="donut-dot" style="background:${sColors[i]};"></div><span>${sLabels[i]}: <strong>${r.count}</strong> (₹${parseFloat(r.total).toLocaleString('en-IN',{minimumFractionDigits:2})})</span></div>`;
});
</script>

<?php include 'layout_end.php'; ?>
