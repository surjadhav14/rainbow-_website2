<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$s = getAllSettings();
$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed = ['company_name','tagline','about_text','address','phone','phone2','phone3','email','email2','website','working_hours','facebook','instagram','linkedin','youtube','whatsapp','hero_title','hero_desc','map_embed','bill_prefix','bill_start_number','bill_terms','bill_bank_name','bill_bank_account','bill_bank_ifsc','bill_bank_branch','bill_gstin','bill_pan','bill_state','bill_state_code','bill_upi','po_prefix'];
    foreach ($allowed as $k) { if (isset($_POST[$k])) setSetting($k, trim($_POST[$k])); }
    // Password change
    if (!empty($_POST['new_password']) && !empty($_POST['current_password'])) {
        $pdo = getDB();
        $user = $pdo->prepare("SELECT * FROM admin_users WHERE id=?");
        $user->execute([$_SESSION['admin_id']]);
        $u = $user->fetch();
        if ($u && password_verify($_POST['current_password'], $u['password'])) {
            if ($_POST['new_password'] === $_POST['confirm_password']) {
                $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE admin_users SET password=? WHERE id=?")->execute([$hash, $_SESSION['admin_id']]);
                $saved = 'credentials';
            } else { $error = 'New passwords do not match.'; }
        } else { $error = 'Current password is incorrect.'; }
    }
    if (!$saved) { $saved = true; }
    $s = getAllSettings();
}
$pageTitle = 'Settings'; include 'layout.php';
?>
<div class="admin-header-row"><div><h1>Settings</h1><p>Manage company info, content and credentials — all changes go live instantly.</p></div></div>

<?php if ($saved === true): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Settings saved successfully.</div><?php endif; ?>
<?php if ($saved === 'credentials'): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Credentials updated successfully.</div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert alert-danger"><i class="fas fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="POST">
<div class="settings-grid">

  <!-- Company Info -->
  <div class="settings-card">
    <h3><i class="fas fa-building"></i> Company Information</h3>
    <div class="sf-group"><label>Company Name</label><input type="text" name="company_name" value="<?= htmlspecialchars($s['company_name']??'') ?>" /></div>
    <div class="sf-group"><label>Tagline / Slogan</label><input type="text" name="tagline" value="<?= htmlspecialchars($s['tagline']??'') ?>" /></div>
    <div class="sf-group"><label>Address</label><textarea name="address" rows="3"><?= htmlspecialchars($s['address']??'') ?></textarea></div>
    <div class="form-grid-2">
      <div class="sf-group"><label>Phone 1</label><input type="text" name="phone" value="<?= htmlspecialchars($s['phone']??'') ?>" /></div>
      <div class="sf-group"><label>Phone 2</label><input type="text" name="phone2" value="<?= htmlspecialchars($s['phone2']??'') ?>" /></div>
      <div class="sf-group"><label>Phone 3</label><input type="text" name="phone3" value="<?= htmlspecialchars($s['phone3']??'') ?>" /></div>
      <div class="sf-group"><label>Email 1</label><input type="email" name="email" value="<?= htmlspecialchars($s['email']??'') ?>" /></div>
      <div class="sf-group"><label>Email 2</label><input type="email" name="email2" value="<?= htmlspecialchars($s['email2']??'') ?>" /></div>
    </div>
    <div class="sf-group"><label>Website</label><input type="text" name="website" value="<?= htmlspecialchars($s['website']??'') ?>" /></div>
    <div class="sf-group"><label>Working Hours</label><input type="text" name="working_hours" value="<?= htmlspecialchars($s['working_hours']??'') ?>" /></div>
  </div>

  <!-- Social Media -->
  <div class="settings-card">
    <h3><i class="fas fa-share-nodes"></i> Social Media</h3>
    <div class="sf-group"><label><i class="fab fa-facebook-f"></i> Facebook URL</label><input type="url" name="facebook" value="<?= htmlspecialchars($s['facebook']??'') ?>" /></div>
    <div class="sf-group"><label><i class="fab fa-instagram"></i> Instagram URL</label><input type="url" name="instagram" value="<?= htmlspecialchars($s['instagram']??'') ?>" /></div>
    <div class="sf-group"><label><i class="fab fa-linkedin-in"></i> LinkedIn URL</label><input type="url" name="linkedin" value="<?= htmlspecialchars($s['linkedin']??'') ?>" /></div>
    <div class="sf-group"><label><i class="fab fa-youtube"></i> YouTube URL</label><input type="url" name="youtube" value="<?= htmlspecialchars($s['youtube']??'') ?>" /></div>
    <div class="sf-group"><label><i class="fab fa-whatsapp"></i> WhatsApp Number</label><input type="text" name="whatsapp" value="<?= htmlspecialchars($s['whatsapp']??'') ?>" placeholder="+919876543210" /></div>
  </div>

  <!-- Homepage Content -->
  <div class="settings-card">
    <h3><i class="fas fa-home"></i> Homepage Content</h3>
    <div class="sf-group"><label>Hero Title (use \n for line breaks)</label><textarea name="hero_title" rows="3"><?= htmlspecialchars($s['hero_title']??'') ?></textarea></div>
    <div class="sf-group"><label>Hero Description</label><textarea name="hero_desc" rows="2"><?= htmlspecialchars($s['hero_desc']??'') ?></textarea></div>
  </div>

  <!-- About & Map -->
  <div class="settings-card">
    <h3><i class="fas fa-info-circle"></i> About &amp; Map</h3>
    <div class="sf-group"><label>About Text</label><textarea name="about_text" rows="6"><?= htmlspecialchars($s['about_text']??'') ?></textarea></div>
    <div class="sf-group"><label>Google Maps Embed URL</label><textarea name="map_embed" rows="3"><?= htmlspecialchars($s['map_embed']??'') ?></textarea></div>
  </div>

</div>

<div style="margin-top:24px;"><button type="submit" class="btn-sm btn-primary-sm" style="padding:14px 32px;font-size:0.92rem;"><i class="fas fa-save"></i> Save All Settings</button></div>
</form>


<!-- Billing Settings -->
<div class="settings-grid" style="margin-top:28px;" id="billing">
  <div class="settings-card">
    <h3><i class="fas fa-file-invoice-dollar"></i> Billing Configuration</h3>
    <div class="form-grid-2">
      <div class="sf-group"><label>Invoice Prefix</label><input type="text" name="bill_prefix" value="<?= htmlspecialchars($s['bill_prefix']??'INV') ?>" placeholder="INV" /></div>
      <div class="sf-group"><label>Start Number</label><input type="number" name="bill_start_number" value="<?= htmlspecialchars($s['bill_start_number']??'1001') ?>" /></div>
      <div class="sf-group"><label>GSTIN</label><input type="text" name="bill_gstin" value="<?= htmlspecialchars($s['bill_gstin']??'') ?>" placeholder="27AABCR1234A1ZT" /></div>
      <div class="sf-group"><label>PAN Number</label><input type="text" name="bill_pan" value="<?= htmlspecialchars($s['bill_pan']??'') ?>" /></div>
      <div class="sf-group"><label>State</label><input type="text" name="bill_state" value="<?= htmlspecialchars($s['bill_state']??'Maharashtra') ?>" /></div>
      <div class="sf-group"><label>State Code</label><input type="text" name="bill_state_code" value="<?= htmlspecialchars($s['bill_state_code']??'27') ?>" /></div>
      <div class="sf-group"><label>UPI ID</label><input type="text" name="bill_upi" value="<?= htmlspecialchars($s['bill_upi']??'') ?>" placeholder="yourname@bank" /></div>
      <div class="sf-group"><label>PO Prefix</label><input type="text" name="po_prefix" value="<?= htmlspecialchars($s['po_prefix']??'PO') ?>" /></div>
    </div>
    <div class="sf-group" style="margin-top:6px;"><label>Terms &amp; Conditions (appears on every invoice)</label><textarea name="bill_terms" rows="4"><?= htmlspecialchars($s['bill_terms']??'Payment due within 30 days.') ?></textarea></div>
    <button type="submit" class="btn-sm btn-primary-sm settings-save"><i class="fas fa-save"></i> Save Billing Settings</button>
  </div>

  <div class="settings-card">
    <h3><i class="fas fa-building-columns"></i> Bank Details (shown on invoices)</h3>
    <div class="sf-group"><label>Bank Name</label><input type="text" name="bill_bank_name" value="<?= htmlspecialchars($s['bill_bank_name']??'') ?>" /></div>
    <div class="sf-group"><label>Account Number</label><input type="text" name="bill_bank_account" value="<?= htmlspecialchars($s['bill_bank_account']??'') ?>" /></div>
    <div class="sf-group"><label>IFSC Code</label><input type="text" name="bill_bank_ifsc" value="<?= htmlspecialchars($s['bill_bank_ifsc']??'') ?>" /></div>
    <div class="sf-group"><label>Branch Name</label><input type="text" name="bill_bank_branch" value="<?= htmlspecialchars($s['bill_bank_branch']??'') ?>" /></div>
    <div style="margin-top:16px;padding:12px;background:var(--dark2);border:1px solid var(--border);border-radius:8px;font-size:0.83rem;color:var(--muted);">
      <i class="fas fa-info-circle" style="color:var(--blue);"></i> &nbsp;These bank details will appear on every printed invoice for customer payment.
    </div>
    <button type="submit" class="btn-sm btn-primary-sm settings-save" style="margin-top:14px;"><i class="fas fa-save"></i> Save Bank Details</button>
  </div>
</div>

<!-- Password change (separate form) -->
<div class="settings-grid" style="margin-top:28px;">
  <div class="settings-card">
    <h3><i class="fas fa-lock"></i> Change Admin Password</h3>
    <form method="POST">
      <div class="sf-group"><label>Current Password</label><input type="password" name="current_password" /></div>
      <div class="sf-group"><label>New Password</label><input type="password" name="new_password" /></div>
      <div class="sf-group"><label>Confirm New Password</label><input type="password" name="confirm_password" /></div>
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-key"></i> Update Password</button>
    </form>
  </div>
</div>

<?php include 'layout_end.php'; ?>
