<?php
require_once __DIR__ . '/../includes/db.php';
session_start();
if (isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_user'] = $user['username'];
        header('Location: index.php'); exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Login – RainBow Colours</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="admin.css" />
</head>
<body class="login-page">
  <div class="login-wrap">
    <div class="login-box">
      <div class="login-logo">
        <svg width="40" height="40" viewBox="0 0 44 44" fill="none">
          <path d="M8 36L22 8L36 36" stroke="url(#lg1)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M14 26H30" stroke="url(#lg2)" stroke-width="3" stroke-linecap="round"/>
          <defs>
            <linearGradient id="lg1" x1="8" y1="8" x2="36" y2="36" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/></linearGradient>
            <linearGradient id="lg2" x1="14" y1="26" x2="30" y2="26" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#e63946"/><stop offset="100%" stop-color="#6a4c93"/></linearGradient>
          </defs>
        </svg>
        <span>RAINBOW COLOURS ADMIN</span>
      </div>
      <p class="login-subtitle">Sign in to the Admin Panel</p>
      <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <div class="lf-group"><i class="fas fa-user"></i><input type="text" name="username" placeholder="Username" required autofocus /></div>
        <div class="lf-group"><i class="fas fa-lock"></i><input type="password" name="password" placeholder="Password" required /></div>
        <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> LOGIN</button>
      </form>
      <p class="login-hint">Default: <strong>admin</strong> / <strong>rainbow123</strong></p>
    </div>
  </div>
</body>
</html>
