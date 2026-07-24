<?php
require_once __DIR__ . '/db.php';
// Enable output buffering for faster page delivery
if (!ob_get_level()) ob_start('ob_gzhandler') || ob_start();
session_start();

// ---- Friendly error handling ----
// Log real errors to a file instead of printing them to visitors, and never
// let a fatal error render as a silent blank page (which is exactly what
// makes something like "Save & Generate Invoice" look like it's hanging or
// doing nothing when it actually failed).
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../admin_error.log');

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (ob_get_level()) { @ob_end_clean(); }
        http_response_code(500);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Something went wrong on the server. Please try again, and contact support if it keeps happening.']);
        } else {
            echo '<div style="font-family:sans-serif;max-width:520px;margin:80px auto;padding:28px;background:#141b26;color:#e2e8f4;border:1px solid #1e2a3a;border-radius:12px;text-align:center;">'
               . '<div style="font-size:2rem;margin-bottom:10px;">⚠️</div>'
               . '<h2 style="margin-bottom:8px;">Something went wrong</h2>'
               . '<p style="color:#6b7a99;font-size:0.9rem;">The page hit an unexpected error and could not finish. Please go back and try again.</p>'
               . '<a href="javascript:history.back()" style="display:inline-block;margin-top:16px;padding:10px 20px;background:#4361ee;color:#fff;border-radius:8px;text-decoration:none;">Go Back</a>'
               . '</div>';
        }
    }
});

// ---- Settings ----
function getSetting($key, $default = '') {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function getAllSettings() {
    $pdo = getDB();
    $rows = $pdo->query("SELECT `key`, `value` FROM settings")->fetchAll();
    $out = [];
    foreach ($rows as $r) $out[$r['key']] = $r['value'];
    return $out;
}

function setSetting($key, $value) {
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?");
    $stmt->execute([$key, $value, $value]);
}

// ---- Auth ----
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize($str) {
    return htmlspecialchars(trim($str ?? ''), ENT_QUOTES, 'UTF-8');
}

// ---- Nav helper ----
function navLink($page, $label, $current) {
    $active = ($current === $page) ? ' active' : '';
    return "<li><a href=\"{$page}.php\" class=\"nav-link{$active}\">{$label}</a></li>";
}

// ---- Header/Footer includes ----
function renderHeader($activePage = 'index') {
    $s = getAllSettings();
    $phone = $s['phone'] ?? '+91 97675 07507';
    $addr  = $s['address'] ?? 'Kopargaon Industrial Estate, Plot No. A/40, Kopargaon, Dist. Ahilyanagar - 423603';
    $addrParts = array_map('trim', explode(',', $addr));
    $addrShort = trim($addrParts[0] ?? '') . (!empty($addrParts[1]) ? ', ' . $addrParts[1] : '');
    $pages = [
        'index'    => 'HOME',
        'about'    => 'ABOUT US',
        'products' => 'PRODUCTS',
        'services' => 'SERVICES',
        'gallery'  => 'GALLERY',
        'contact'  => 'CONTACT US',
    ];
    echo '<!-- HEADER -->
    <header class="header" id="header">
      <div class="rainbow-bar"></div>
      <nav class="navbar">
        <a href="index.php" class="logo">
          <div class="logo-icon">' . rainbowSVG(44) . '</div>
          <div class="logo-text">
            <span class="logo-name">RAINBOW</span>
            <span class="logo-sub">COLOURS</span>
          </div>
        </a>
        <ul class="nav-links" id="navLinks">';
    foreach ($pages as $slug => $label) {
        $file = $slug === 'index' ? 'index.php' : $slug . '.php';
        $cls  = ($activePage === $slug) ? 'nav-link active' : 'nav-link';
        echo "<li><a href=\"{$file}\" class=\"{$cls}\">{$label}</a></li>";
    }
    echo '</ul>
        <div class="nav-location">
          <i class="fas fa-location-dot"></i>
          <div>
            <span class="loc-label">Location</span>
            <span class="loc-text">' . htmlspecialchars($addrShort) . '</span>
          </div>
        </div>
        <button class="hamburger" id="hamburger" aria-label="Menu"><span></span><span></span><span></span></button>
      </nav>
    </header>';
}

function renderFooter() {
    $s = getAllSettings();
    echo '
    <footer class="footer">
      <div class="footer-top">
        <div class="footer-brand">
          <a href="index.php" class="logo" style="margin-bottom:16px;">
            <div class="logo-icon">' . rainbowSVG(36) . '</div>
            <div class="logo-text"><span class="logo-name">RAINBOW</span><span class="logo-sub">COLOURS</span></div>
          </a>
          <p>' . htmlspecialchars($s['tagline'] ?? 'Strength, Style & Colour') . '</p>
          <div class="social-links">
            <a href="' . htmlspecialchars($s['facebook'] ?? '#') . '" target="_blank"><i class="fab fa-facebook-f"></i></a>
            <a href="' . htmlspecialchars($s['instagram'] ?? '#') . '" target="_blank"><i class="fab fa-instagram"></i></a>
            <a href="' . htmlspecialchars($s['linkedin'] ?? '#') . '" target="_blank"><i class="fab fa-linkedin-in"></i></a>
            <a href="' . htmlspecialchars($s['youtube'] ?? '#') . '" target="_blank"><i class="fab fa-youtube"></i></a>
            ' . (!empty($s['whatsapp']) ? '<a href="https://wa.me/' . preg_replace('/[^0-9]/','',$s['whatsapp']) . '" target="_blank"><i class="fab fa-whatsapp"></i></a>' : '') . '
          </div>
        </div>
        <div class="footer-links-col">
          <h4>QUICK LINKS</h4>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="products.php">Products</a></li>
            <li><a href="services.php">Services</a></li>
            <li><a href="gallery.php">Gallery</a></li>
            <li><a href="contact.php">Contact Us</a></li>
          </ul>
        </div>
        <div class="footer-links-col">
          <h4>OUR PRODUCTS</h4>
          <ul>';
    $pdo = getDB();
    $prods = $pdo->query("SELECT name FROM products WHERE is_active=1 ORDER BY sort_order LIMIT 6")->fetchAll();
    foreach ($prods as $p) echo '<li><a href="products.php">' . htmlspecialchars($p['name']) . '</a></li>';
    echo '</ul>
        </div>
        <div class="footer-links-col">
          <h4>OUR SERVICES</h4>
          <ul>';
    $svcs = $pdo->query("SELECT name FROM services WHERE is_active=1 ORDER BY sort_order LIMIT 6")->fetchAll();
    foreach ($svcs as $sv) echo '<li><a href="services.php">' . htmlspecialchars($sv['name']) . '</a></li>';
    echo '</ul>
        </div>
        <div class="footer-links-col">
          <h4>CONTACT INFO</h4>
          <ul class="contact-list">
            <li><i class="fas fa-location-dot"></i> ' . htmlspecialchars($s['address'] ?? '') . '</li>
            <li><i class="fas fa-phone"></i> ' . htmlspecialchars($s['phone'] ?? '') . (!empty($s['phone2']) ? ' / '.htmlspecialchars($s['phone2']) : '') . (!empty($s['phone3']) ? ' / '.htmlspecialchars($s['phone3']) : '') . '</li>
            <li><i class="fas fa-envelope"></i> ' . htmlspecialchars($s['email'] ?? '') . '</li>
            <li><i class="fas fa-globe"></i> ' . htmlspecialchars($s['website'] ?? '') . '</li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; ' . date('Y') . ' ' . htmlspecialchars($s['company_name'] ?? 'RainBow Colours') . '. All Rights Reserved.</p>
        <p>Designed with <i class="fas fa-heart" style="color:#e63946;"></i> for quality &amp; innovation.</p>
      </div>
    </footer>';
}

function pageHead($title, $extra = '') {
    $company = getSetting('company_name', 'RainBow Colours');
    echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>' . htmlspecialchars($title) . ' – ' . htmlspecialchars($company) . '</title>
  <link rel="stylesheet" href="/assets/css/style.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  ' . $extra . '
</head>
<body>';
}

function pageEnd() {
    echo '<script src="/assets/js/main.js"></script></body></html>';
}

function rainbowSVG($size = 44, $id = '') {
    $id = $id ?: 'rg' . rand(1000,9999);
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M8 36L22 8L36 36" stroke="url(#'.$id.'a)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M14 26H30" stroke="url(#'.$id.'b)" stroke-width="3" stroke-linecap="round"/>
      <defs>
        <linearGradient id="'.$id.'a" x1="8" y1="8" x2="36" y2="36" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/>
        </linearGradient>
        <linearGradient id="'.$id.'b" x1="14" y1="26" x2="30" y2="26" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/>
        </linearGradient>
      </defs>
    </svg>';
}
