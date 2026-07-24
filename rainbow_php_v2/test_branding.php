<?php
// =====================================================================
//  BRANDING & DATA VERIFICATION TEST PAGE
// =====================================================================
//  Purpose: Confirms the RainBow Colours rebrand was applied correctly
//  across the website settings, and that every product has its own
//  distinct image.
//
//  Access:  http://yourdomain.com/test_branding.php
//  Safe to leave in place (read-only), but delete once verified if you
//  don't want it publicly reachable.
// =====================================================================

require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();
$s   = getAllSettings();

function check($label, $actual, $expected) {
    $pass = (trim((string)$actual) === trim((string)$expected));
    return [
        'label'    => $label,
        'actual'   => $actual,
        'expected' => $expected,
        'pass'     => $pass,
    ];
}

$expected = [
    'company_name' => 'RainBow Colours',
    'phone'         => '9767507507',
    'phone2'        => '9272180494',
    'phone3'        => '9112792000',
    'email'         => 'rainbowcolurs@gmail.com',
];

$results = [];
foreach ($expected as $key => $val) {
    $results[] = check(ucfirst(str_replace('_', ' ', $key)), $s[$key] ?? '(missing)', $val);
}

// Address is checked with "contains" logic since formatting/punctuation can vary slightly
$addr = $s['address'] ?? '';
$addrChecks = [
    'Contains "Kopargaon"'      => (stripos($addr, 'Kopargaon') !== false),
    'Contains "Plot No. A/40"'  => (stripos($addr, 'A/40') !== false),
    'Contains "Ahilyanagar"'    => (stripos($addr, 'Ahilyanagar') !== false),
    'Contains "423603"'         => (stripos($addr, '423603') !== false),
];

// Products: each must have a non-empty image_url, and all image_urls must be unique
$products = $pdo->query("SELECT id, name, image_url FROM products ORDER BY sort_order")->fetchAll();
$imageMap = [];
$dupImages = [];
foreach ($products as $p) {
    $url = trim($p['image_url'] ?? '');
    if ($url === '') continue;
    if (isset($imageMap[$url])) {
        $dupImages[] = $p['name'] . ' (shares image with ' . $imageMap[$url] . ')';
    } else {
        $imageMap[$url] = $p['name'];
    }
}
$allProductsHaveImages = count($products) > 0 && !in_array('', array_column($products, 'image_url'), true);
$allProductImagesUnique = empty($dupImages);

$overallPass = true;
foreach ($results as $r) { if (!$r['pass']) $overallPass = false; }
foreach ($addrChecks as $ok) { if (!$ok) $overallPass = false; }
if (!$allProductsHaveImages || !$allProductImagesUnique) $overallPass = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RainBow Colours — Branding Verification</title>
<style>
  body { font-family: 'Segoe UI', Arial, sans-serif; background:#f4f5f7; margin:0; padding:40px 20px; color:#222; }
  .wrap { max-width: 900px; margin: 0 auto; }
  h1 { font-size: 1.6rem; margin-bottom: 4px; }
  .status-banner { padding:16px 20px; border-radius:10px; font-weight:700; margin:20px 0 30px; font-size:1.05rem; }
  .status-pass { background:#e6f7ec; color:#1b7a3d; border:1px solid #b7e6c6; }
  .status-fail { background:#fdeceb; color:#b3261e; border:1px solid #f3c2be; }
  table { width:100%; border-collapse: collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,.06); margin-bottom:30px;}
  th, td { text-align:left; padding:12px 16px; border-bottom:1px solid #eee; font-size:0.92rem; }
  th { background:#fafafa; color:#555; text-transform:uppercase; font-size:0.75rem; letter-spacing:.05em;}
  .pill { display:inline-block; padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:700; }
  .pill-pass { background:#e6f7ec; color:#1b7a3d; }
  .pill-fail { background:#fdeceb; color:#b3261e; }
  .section-title { margin:30px 0 10px; font-size:1.1rem; }
  .prod-grid { display:grid; grid-template-columns: repeat(auto-fill,minmax(160px,1fr)); gap:14px; margin-bottom: 30px;}
  .prod-card { background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,.06); }
  .prod-card img { width:100%; height:100px; object-fit:cover; display:block; }
  .prod-card .pc-name { font-size:0.8rem; padding:8px 10px; font-weight:600; }
  code { background:#eee; padding:1px 6px; border-radius:4px; }
</style>
</head>
<body>
<div class="wrap">
  <h1>RainBow Colours — Branding &amp; Data Verification</h1>
  <p style="color:#666;">This page checks that the company rebrand (name, address, phone, email) and product images are correctly configured in the live database.</p>

  <div class="status-banner <?= $overallPass ? 'status-pass' : 'status-fail' ?>">
    <?= $overallPass ? '✅ All checks passed — branding is correctly applied.' : '⚠️ Some checks failed — see details below. If you just uploaded these files, run includes/update_branding.php once to push the new values into the database.' ?>
  </div>

  <h3 class="section-title">Company Details</h3>
  <table>
    <tr><th>Field</th><th>Current Value</th><th>Expected Value</th><th>Status</th></tr>
    <?php foreach ($results as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['label']) ?></td>
      <td><code><?= htmlspecialchars($r['actual']) ?></code></td>
      <td><code><?= htmlspecialchars($r['expected']) ?></code></td>
      <td><span class="pill <?= $r['pass'] ? 'pill-pass' : 'pill-fail' ?>"><?= $r['pass'] ? 'PASS' : 'FAIL' ?></span></td>
    </tr>
    <?php endforeach; ?>
    <tr>
      <td>Full Address</td>
      <td colspan="2"><code><?= htmlspecialchars($addr) ?></code></td>
      <td></td>
    </tr>
    <?php foreach ($addrChecks as $label => $ok): ?>
    <tr>
      <td><?= htmlspecialchars($label) ?></td>
      <td colspan="2"></td>
      <td><span class="pill <?= $ok ? 'pill-pass' : 'pill-fail' ?>"><?= $ok ? 'PASS' : 'FAIL' ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <h3 class="section-title">Product Images (each product must have its own distinct image)</h3>
  <table>
    <tr><th>Check</th><th>Result</th></tr>
    <tr><td>Every product has an image</td><td><span class="pill <?= $allProductsHaveImages ? 'pill-pass':'pill-fail' ?>"><?= $allProductsHaveImages ? 'PASS':'FAIL' ?></span></td></tr>
    <tr><td>No two products share the same image</td><td><span class="pill <?= $allProductImagesUnique ? 'pill-pass':'pill-fail' ?>"><?= $allProductImagesUnique ? 'PASS':'FAIL' ?></span></td></tr>
    <?php if (!empty($dupImages)): ?>
    <tr><td colspan="2">Duplicates: <?= htmlspecialchars(implode('; ', $dupImages)) ?></td></tr>
    <?php endif; ?>
  </table>

  <div class="prod-grid">
    <?php foreach ($products as $p): ?>
      <div class="prod-card">
        <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.style.background='#fdeceb';this.alt='Image failed to load';" />
        <div class="pc-name"><?= htmlspecialchars($p['name']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <h3 class="section-title">Live Header / Footer Preview</h3>
  <p style="color:#666;font-size:0.9rem;">This renders the actual header/footer functions used on every page, so you can confirm the new logo text and contact info visually.</p>
  <div style="border:1px solid #ddd;border-radius:10px;overflow:hidden;">
    <?php renderHeader('index'); ?>
    <?php renderFooter(); ?>
  </div>

  <p style="margin-top:30px;color:#999;font-size:0.8rem;">Generated <?= date('Y-m-d H:i:s') ?>. Delete this file (test_branding.php) once you're done verifying.</p>
</div>
</body>
</html>
