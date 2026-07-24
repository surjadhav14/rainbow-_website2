<?php
// ===== BRAND UPDATE SCRIPT =====
// Run this ONCE on your LIVE site to push the new company details into an
// already-installed database. (install.php uses INSERT IGNORE, so it will
// NOT update rows that already exist — this script does an UPDATE/UPSERT.)
//
// Access: http://yourdomain.com/includes/update_branding.php
// DELETE this file after running!

require_once __DIR__ . '/db.php';
$pdo = getDB();

$settings = [
  'company_name'  => 'RainBow Colours',
  'address'       => 'Kopargaon Industrial Estate, Plot No. A/40, Kopargaon, Dist. Ahilyanagar - 423603, Maharashtra, India',
  'phone'         => '9767507507',
  'phone2'        => '9272180494',
  'phone3'        => '9112792000',
  'email'         => 'rainbowcolurs@gmail.com',
  'email2'        => 'rainbowcolurs@gmail.com',
  'whatsapp'      => '+919767507507',
  'about_text'    => 'RainBow Colours is a premier manufacturer and supplier of high-quality aluminium profiles and solutions based in Kopargaon, Ahilyanagar, Maharashtra.',
  'bill_terms'    => "Payment due within 30 days.\nGoods once sold will not be taken back.\nSubject to Ahilyanagar jurisdiction.",
  'bill_upi'      => 'rainbowcolours@sbi',
];

$stmt = $pdo->prepare(
  "INSERT INTO settings (`key`, `value`) VALUES (?, ?)
   ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)"
);

$updated = [];
foreach ($settings as $k => $v) {
    $stmt->execute([$k, $v]);
    $updated[] = $k;
}

echo '<div style="font-family:sans-serif;padding:40px;">';
echo '<h1 style="color:green;">✅ Branding updated successfully!</h1>';
echo '<p>The following settings were written to the database:</p><ul>';
foreach ($settings as $k => $v) {
    echo '<li><strong>' . htmlspecialchars($k) . ':</strong> ' . nl2br(htmlspecialchars($v)) . '</li>';
}
echo '</ul>';
echo '<p style="color:red;font-weight:bold;">⚠️ Delete this file now: includes/update_branding.php</p>';
echo '</div>';
