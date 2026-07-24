<?php
$newCount = getDB()->query("SELECT COUNT(*) FROM enquiries WHERE status='New'")->fetchColumn();
$newInvCount = getDB()->query("SELECT COUNT(*) FROM invoices WHERE status='draft'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> – Rainbow Admin</title>
  <!-- Preconnect for faster external resources -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" />
  <!-- Critical CSS first -->
  <link rel="stylesheet" href="admin.css" />
  <!-- Non-blocking font load -->
  <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'" />
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" /></noscript>
  <!-- Non-blocking icon load -->
  <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'" />
  <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" /></noscript>
</head>
<body>
<div class="admin-rainbow-bar"></div>
<div class="admin-wrap">
  <aside class="sidebar" id="sidebar">
    <div class="sb-logo">
      <svg width="30" height="30" viewBox="0 0 44 44" fill="none">
        <path d="M8 36L22 8L36 36" stroke="url(#slg1)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M14 26H30" stroke="url(#slg2)" stroke-width="3" stroke-linecap="round"/>
        <defs>
          <linearGradient id="slg1" x1="8" y1="8" x2="36" y2="36" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/></linearGradient>
          <linearGradient id="slg2" x1="14" y1="26" x2="30" y2="26" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/></linearGradient>
        </defs>
      </svg>
      <div class="sb-logo-text">RAINBOW COLOURS<span>ADMIN PANEL</span></div>
      <button class="sb-close" id="sbClose"><i class="fas fa-times"></i></button>
    </div>
    <nav class="sb-nav">
      <div class="sb-section">Main</div>
      <a href="index.php" class="<?= ($pageTitle??'')==='Dashboard'?'active':'' ?>"><i class="fas fa-gauge"></i> Dashboard</a>
      <a href="enquiries.php" class="<?= ($pageTitle??'')==='Enquiries'?'active':'' ?>">
        <i class="fas fa-inbox"></i> Enquiries
        <?php if ($newCount > 0): ?><span class="sb-badge"><?= $newCount ?></span><?php endif; ?>
      </a>
      <div class="sb-section">Billing & Inventory</div>
      <a href="billing.php" class="<?= in_array($pageTitle??'',['Billing Dashboard','Create Invoice','Invoices'])? 'active':'' ?>" style="background:<?= in_array($pageTitle??'',['Billing Dashboard','Create Invoice','Invoices'])?'rgba(58,134,255,0.07)':'';?>">
        <i class="fas fa-file-invoice-dollar"></i> Billing Dashboard
        <?php if ($newInvCount > 0): ?><span class="sb-badge" style="background:var(--orange);color:#fff;"><?= $newInvCount ?></span><?php endif; ?>
      </a>
      <a href="invoices.php" class="<?= ($pageTitle??'')==='Invoices'?'active':'' ?>"><i class="fas fa-receipt"></i> Invoices</a>
      <a href="inventory.php" class="<?= ($pageTitle??'')==='Inventory'?'active':'' ?>"><i class="fas fa-warehouse"></i> Inventory</a>
      <a href="customers.php" class="<?= ($pageTitle??'')==='Customers'?'active':'' ?>"><i class="fas fa-users"></i> Customers</a>
      <div class="sb-section">Website</div>
      <a href="products.php" class="<?= ($pageTitle??'')==='Products'?'active':'' ?>"><i class="fas fa-boxes-stacked"></i> Products</a>
      <a href="services.php" class="<?= ($pageTitle??'')==='Services'?'active':'' ?>"><i class="fas fa-gears"></i> Services</a>
      <a href="gallery.php" class="<?= ($pageTitle??'')==='Gallery'?'active':'' ?>"><i class="fas fa-images"></i> Gallery</a>
      <div class="sb-section">System</div>
      <a href="settings.php" class="<?= ($pageTitle??'')==='Settings'?'active':'' ?>"><i class="fas fa-sliders"></i> Settings</a>
    </nav>
    <div class="sb-footer">
      <a href="../index.php" target="_blank"><i class="fas fa-globe"></i> View Website</a>
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>
  <div class="sb-overlay" id="sbOverlay"></div>
  <main class="admin-main">
    <div class="admin-topbar">
      <button class="topbar-menu" id="topbarMenu"><i class="fas fa-bars"></i></button>
      <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? '') ?></div>
      <div class="topbar-right">
        <a href="billing.php" class="topbar-bill-btn" title="Billing Dashboard">
          <i class="fas fa-file-invoice-dollar"></i> Billing
        </a>
        <span class="topbar-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></span>
        <a href="logout.php" class="topbar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
      </div>
    </div>
    <div class="admin-content">
