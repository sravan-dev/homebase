<?php
require_once __DIR__ . '/config.php';
session_start();
if (isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM admins WHERE username=?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid username or password';
}

$db       = getDB();
$rows     = $db->query("SELECT key, value FROM settings")->fetchAll();
$settings = [];
foreach ($rows as $r) $settings[$r['key']] = $r['value'];
$appName  = $settings['app_name'] ?? 'Homebase';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($appName) ?> Admin — Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #0d1117;
    font-family: 'Segoe UI', system-ui, sans-serif;
    overflow: hidden;
  }

  /* animated grid background */
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
      linear-gradient(rgba(0,255,136,.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(0,255,136,.04) 1px, transparent 1px);
    background-size: 40px 40px;
    pointer-events: none;
  }

  /* glow blobs */
  .blob {
    position: fixed;
    border-radius: 50%;
    filter: blur(80px);
    opacity: .18;
    pointer-events: none;
  }
  .blob-1 { width: 400px; height: 400px; background: #00ff88; top: -100px; left: -100px; }
  .blob-2 { width: 300px; height: 300px; background: #ff3b3b; bottom: -80px; right: -80px; }

  .login-wrap {
    position: relative;
    z-index: 10;
    width: 100%;
    max-width: 420px;
    padding: 16px;
  }

  .brand {
    text-align: center;
    margin-bottom: 28px;
  }
  .brand-icon {
    width: 56px; height: 56px;
    background: linear-gradient(135deg, #00ff88 0%, #00cc6a 100%);
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 12px;
    box-shadow: 0 0 24px rgba(0,255,136,.35);
  }
  .brand-icon i { font-size: 26px; color: #0d1117; }
  .brand-name {
    font-size: 22px; font-weight: 700;
    color: #fff; letter-spacing: .5px;
  }
  .brand-sub { font-size: 12px; color: #4b5563; margin-top: 2px; }

  .card {
    background: #161b22;
    border: 1px solid #21262d;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 20px 60px rgba(0,0,0,.6);
  }

  .card-title { font-size: 18px; font-weight: 600; color: #e6edf3; margin-bottom: 4px; }
  .card-sub   { font-size: 13px; color: #4b5563; margin-bottom: 24px; }

  .alert-error {
    background: rgba(239,68,68,.12);
    border: 1px solid rgba(239,68,68,.3);
    border-radius: 8px;
    color: #f87171;
    padding: 10px 14px;
    font-size: 13px;
    margin-bottom: 18px;
    display: flex; align-items: center; gap: 8px;
  }

  .form-group { margin-bottom: 16px; }
  label { display: block; font-size: 12px; font-weight: 600;
          color: #8b949e; text-transform: uppercase; letter-spacing: .6px; margin-bottom: 6px; }

  .input-wrap { position: relative; }
  .input-wrap i {
    position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
    color: #4b5563; font-size: 14px; pointer-events: none;
  }
  input[type="text"], input[type="password"] {
    width: 100%;
    background: #0d1117;
    border: 1px solid #21262d;
    border-radius: 8px;
    color: #e6edf3;
    font-size: 14px;
    padding: 12px 14px 12px 40px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
  }
  input[type="text"]:focus, input[type="password"]:focus {
    border-color: #00ff88;
    box-shadow: 0 0 0 3px rgba(0,255,136,.12);
  }
  input::placeholder { color: #4b5563; }

  .btn-signin {
    width: 100%;
    padding: 13px;
    background: linear-gradient(135deg, #00ff88 0%, #00cc6a 100%);
    border: none; border-radius: 8px;
    color: #0d1117; font-size: 15px; font-weight: 700;
    cursor: pointer; margin-top: 8px;
    box-shadow: 0 0 20px rgba(0,255,136,.3);
    transition: opacity .2s, box-shadow .2s;
    letter-spacing: .3px;
  }
  .btn-signin:hover { opacity: .9; box-shadow: 0 0 30px rgba(0,255,136,.45); }
  .btn-signin:active { opacity: .8; }

  .footer-note {
    text-align: center; margin-top: 20px;
    font-size: 12px; color: #4b5563;
  }
  .footer-note span { color: #00ff88; }

  .ticker {
    display: flex; justify-content: center; gap: 24px;
    margin-top: 28px; font-size: 11px; color: #4b5563;
  }
  .ticker-item span { color: #00ff88; margin-left: 4px; }
  .ticker-item .dn  { color: #ef4444; margin-left: 4px; }
</style>
</head>
<body>
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>

<div class="login-wrap">
  <div class="brand">
    <div class="brand-icon">
      <?php if (!empty($settings['logo'])): ?>
        <img src="<?= UPLOAD_URL ?><?= htmlspecialchars($settings['logo']) ?>"
             alt="Logo" style="height:34px;width:auto;object-fit:contain;">
      <?php else: ?>
        <i class="fas fa-bolt"></i>
      <?php endif; ?>
    </div>
    <div class="brand-name"><?= htmlspecialchars($appName) ?></div>
    <div class="brand-sub">Admin Control Panel</div>
  </div>

  <div class="card">
    <div class="card-title">Sign In</div>
    <div class="card-sub">Enter credentials to access the dashboard</div>

    <?php if ($error): ?>
      <div class="alert-error">
        <i class="fas fa-circle-exclamation"></i>
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label>Username</label>
        <div class="input-wrap">
          <i class="fas fa-user"></i>
          <input type="text" name="username" placeholder="Enter username" required
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="input-wrap">
          <i class="fas fa-lock"></i>
          <input type="password" name="password" placeholder="Enter password" required>
        </div>
      </div>
      <button type="submit" class="btn-signin">
        <i class="fas fa-arrow-right-to-bracket" style="margin-right:6px;"></i>Sign In
      </button>
    </form>
  </div>

  <div class="footer-note">
    Secured admin access &nbsp;·&nbsp; <span><?= htmlspecialchars($appName) ?></span> &copy; <?= date('Y') ?>
  </div>

  <div class="ticker">
    <div class="ticker-item">Products<span class="up"> ▲</span></div>
    <div class="ticker-item">Orders<span class="up"> ▲</span></div>
    <div class="ticker-item">Revenue<span class="up"> ▲</span></div>
  </div>
</div>
</body>
</html>
