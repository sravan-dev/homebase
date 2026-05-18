<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
$db       = getDB();
$settings = [];
$rows     = $db->query("SELECT key, value FROM settings")->fetchAll();
foreach ($rows as $r) $settings[$r['key']] = $r['value'];
$appName  = $settings['app_name'] ?? 'Homebase';
$current  = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($appName) ?> Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg:        #0d1117;
    --surface:   #161b22;
    --surface2:  #1c2128;
    --border:    #21262d;
    --accent:    #00ff88;
    --accent-dk: #00cc6a;
    --danger:    #ef4444;
    --warn:      #f59e0b;
    --text:      #e6edf3;
    --muted:     #8b949e;
    --sidebar-w: 240px;
    --header-h:  56px;
  }

  html, body { height: 100%; }
  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'Segoe UI', system-ui, sans-serif;
    font-size: 14px;
    display: flex;
    overflow: hidden;
  }

  /* ── SIDEBAR ─────────────────────────────────── */
  .sidebar {
    width: var(--sidebar-w);
    height: 100vh;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    position: fixed; top: 0; left: 0; bottom: 0;
    z-index: 100;
    transition: transform .25s ease;
  }

  .brand-link {
    display: flex; align-items: center; gap: 10px;
    padding: 0 16px;
    height: var(--header-h);
    border-bottom: 1px solid var(--border);
    text-decoration: none;
    flex-shrink: 0;
  }
  .brand-icon {
    width: 32px; height: 32px;
    background: linear-gradient(135deg, var(--accent), var(--accent-dk));
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 0 12px rgba(0,255,136,.3);
    flex-shrink: 0;
  }
  .brand-icon i { color: #0d1117; font-size: 15px; }
  .brand-text { font-size: 15px; font-weight: 700; color: var(--text); }

  .user-panel {
    display: flex; align-items: center; gap: 10px;
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
  }
  .user-avatar {
    width: 34px; height: 34px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
  }
  .user-avatar i { color: var(--muted); font-size: 16px; }
  .user-name { font-size: 13px; font-weight: 600; color: var(--text); }
  .user-role { font-size: 11px; color: var(--muted); }

  .nav-section { padding: 16px 12px 4px; font-size: 10px; font-weight: 700;
                 color: var(--muted); text-transform: uppercase; letter-spacing: .8px; }

  .nav-menu { list-style: none; padding: 4px 8px; flex: 1; overflow-y: auto; }
  .nav-menu::-webkit-scrollbar { width: 3px; }
  .nav-menu::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }

  .nav-menu li a {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 12px;
    border-radius: 8px;
    text-decoration: none;
    color: var(--muted);
    font-size: 13px; font-weight: 500;
    transition: background .15s, color .15s;
    margin-bottom: 2px;
  }
  .nav-menu li a i { width: 16px; text-align: center; font-size: 13px; }
  .nav-menu li a:hover { background: var(--surface2); color: var(--text); }
  .nav-menu li a.active {
    background: rgba(0,255,136,.1);
    color: var(--accent);
    border-left: 2px solid var(--accent);
  }
  .nav-menu li a.active i { color: var(--accent); }

  .sidebar-footer {
    padding: 12px 16px;
    border-top: 1px solid var(--border);
    flex-shrink: 0;
  }
  .sidebar-footer a {
    display: flex; align-items: center; gap: 8px;
    color: var(--muted); text-decoration: none; font-size: 13px;
    padding: 8px 10px; border-radius: 8px;
    transition: background .15s, color .15s;
  }
  .sidebar-footer a:hover { background: rgba(239,68,68,.1); color: var(--danger); }

  /* ── MAIN AREA ───────────────────────────────── */
  .main-wrap {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    overflow: hidden;
  }

  /* ── TOPBAR ──────────────────────────────────── */
  .topbar {
    height: var(--header-h);
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center;
    padding: 0 24px;
    flex-shrink: 0;
    position: sticky; top: 0; z-index: 90;
    gap: 12px;
  }
  .topbar-menu-btn {
    background: none; border: none; color: var(--muted);
    cursor: pointer; font-size: 16px; padding: 6px;
    border-radius: 6px; display: none;
    transition: color .15s;
  }
  .topbar-menu-btn:hover { color: var(--text); }

  .breadcrumb-wrap { flex: 1; }
  .page-title { font-size: 16px; font-weight: 700; color: var(--text); }
  .breadcrumb { display: flex; align-items: center; gap: 6px;
                font-size: 12px; color: var(--muted); list-style: none; }
  .breadcrumb li + li::before { content: '/'; margin-right: 6px; }
  .breadcrumb a { color: var(--muted); text-decoration: none; }
  .breadcrumb .active { color: var(--accent); }

  .topbar-right { display: flex; align-items: center; gap: 12px; }
  .live-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: var(--accent);
    box-shadow: 0 0 8px var(--accent);
    animation: pulse 2s infinite;
  }
  @keyframes pulse {
    0%,100% { box-shadow: 0 0 6px var(--accent); }
    50%      { box-shadow: 0 0 16px var(--accent); }
  }
  .live-label { font-size: 11px; color: var(--muted); }

  /* ── CONTENT ─────────────────────────────────── */
  .content-wrap {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    background: var(--bg);
  }
  .content-wrap::-webkit-scrollbar { width: 4px; }
  .content-wrap::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }

  /* ── FOOTER ──────────────────────────────────── */
  .main-footer {
    border-top: 1px solid var(--border);
    background: var(--surface);
    padding: 10px 24px;
    font-size: 12px; color: var(--muted);
    flex-shrink: 0;
  }

  /* ── GLOBAL COMPONENTS ───────────────────────── */
  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    margin-bottom: 20px;
    overflow: hidden;
  }
  .card-header {
    background: var(--surface2);
    border-bottom: 1px solid var(--border);
    padding: 14px 18px;
    display: flex; align-items: center; justify-content: space-between;
  }
  .card-title { font-size: 14px; font-weight: 600; color: var(--text); }
  .card-body { padding: 18px; }

  /* small stat boxes */
  .small-box {
    border-radius: 12px;
    padding: 20px;
    position: relative;
    overflow: hidden;
    margin-bottom: 20px;
    border: 1px solid var(--border);
  }
  .small-box .inner h3 { font-size: 28px; font-weight: 700; color: #fff; }
  .small-box .inner p  { font-size: 13px; color: rgba(255,255,255,.7); margin: 0; }
  .small-box .icon {
    position: absolute; right: 16px; top: 50%; transform: translateY(-50%);
    opacity: .25; font-size: 48px;
  }
  .small-box .small-box-footer {
    display: block; margin-top: 14px; font-size: 12px;
    color: rgba(255,255,255,.6); text-decoration: none;
    transition: color .15s;
  }
  .small-box .small-box-footer:hover { color: #fff; }
  .small-box .small-box-footer i { margin-left: 4px; }

  .bg-danger  { background: linear-gradient(135deg, #b91c1c, #7f1d1d); border-color: #b91c1c44; }
  .bg-warning { background: linear-gradient(135deg, #b45309, #78350f); border-color: #b4530944; }
  .bg-success { background: linear-gradient(135deg, #15803d, #14532d); border-color: #15803d44; }
  .bg-info    { background: linear-gradient(135deg, #0369a1, #0c4a6e); border-color: #0369a144; }

  /* tables */
  .table { width: 100%; border-collapse: collapse; }
  .table th {
    background: var(--surface2);
    color: var(--muted);
    font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px;
    padding: 10px 14px; border-bottom: 1px solid var(--border);
  }
  .table td { padding: 12px 14px; border-bottom: 1px solid var(--border); color: var(--text); font-size: 13px; }
  .table tbody tr:hover { background: var(--surface2); }
  .table tbody tr:last-child td { border-bottom: none; }
  .table-striped tbody tr:nth-child(odd) { background: rgba(255,255,255,.015); }

  /* badges */
  .badge {
    display: inline-block; padding: 3px 9px; border-radius: 20px;
    font-size: 11px; font-weight: 600; letter-spacing: .3px;
  }
  .badge-success { background: rgba(0,255,136,.12); color: var(--accent); }
  .badge-danger  { background: rgba(239,68,68,.12);  color: #f87171; }
  .badge-warning { background: rgba(245,158,11,.12); color: #fbbf24; }
  .badge-info    { background: rgba(59,130,246,.12); color: #60a5fa; }
  .badge-secondary{ background: var(--surface2); color: var(--muted); }

  /* buttons */
  .btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 16px; border-radius: 8px; border: none;
    font-size: 13px; font-weight: 600; cursor: pointer;
    text-decoration: none; transition: opacity .15s, box-shadow .15s;
  }
  .btn-primary {
    background: linear-gradient(135deg, var(--accent), var(--accent-dk));
    color: #0d1117;
    box-shadow: 0 0 16px rgba(0,255,136,.25);
  }
  .btn-primary:hover { opacity: .9; box-shadow: 0 0 24px rgba(0,255,136,.4); }
  .btn-danger  { background: rgba(239,68,68,.15); color: #f87171; border: 1px solid rgba(239,68,68,.3); }
  .btn-danger:hover  { background: rgba(239,68,68,.25); }
  .btn-warning { background: rgba(245,158,11,.15); color: #fbbf24; border: 1px solid rgba(245,158,11,.3); }
  .btn-warning:hover { background: rgba(245,158,11,.25); }
  .btn-secondary { background: var(--surface2); color: var(--muted); border: 1px solid var(--border); }
  .btn-secondary:hover { color: var(--text); }
  .btn-sm { padding: 5px 10px; font-size: 12px; }
  .btn-block { width: 100%; justify-content: center; }

  /* forms */
  .form-group { margin-bottom: 16px; }
  .form-group label { display: block; font-size: 11px; font-weight: 700;
    color: var(--muted); text-transform: uppercase; letter-spacing: .6px; margin-bottom: 6px; }
  .form-control {
    width: 100%;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    padding: 10px 12px;
    font-size: 13px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
  }
  .form-control:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(0,255,136,.1);
  }
  select.form-control { appearance: none; cursor: pointer; }
  textarea.form-control { resize: vertical; min-height: 90px; }

  /* alerts */
  .alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
  .alert-danger  { background: rgba(239,68,68,.1);  border: 1px solid rgba(239,68,68,.25);  color: #f87171; }
  .alert-success { background: rgba(0,255,136,.08); border: 1px solid rgba(0,255,136,.2);  color: var(--accent); }
  .alert-warning { background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.25); color: #fbbf24; }

  /* input-group for admin-lte compat */
  .input-group { display: flex; }
  .input-group .form-control { border-radius: 8px 0 0 8px; flex: 1; }
  .input-group-append .input-group-text {
    background: var(--surface2); border: 1px solid var(--border); border-left: none;
    border-radius: 0 8px 8px 0; padding: 0 14px; color: var(--muted);
  }

  /* pagination compat */
  .pagination { display: flex; gap: 4px; list-style: none; flex-wrap: wrap; }
  .pagination .page-item .page-link {
    display: block; padding: 6px 12px; border-radius: 6px;
    background: var(--surface2); border: 1px solid var(--border);
    color: var(--muted); text-decoration: none; font-size: 13px;
    transition: background .15s, color .15s;
  }
  .pagination .page-item.active .page-link { background: rgba(0,255,136,.12); color: var(--accent); border-color: var(--accent); }
  .pagination .page-item .page-link:hover  { background: var(--surface); color: var(--text); }

  /* modal dark */
  .modal-content { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
  .modal-header  { border-bottom: 1px solid var(--border); padding: 16px 20px; }
  .modal-title   { color: var(--text); font-size: 16px; font-weight: 600; }
  .modal-body    { padding: 20px; }
  .modal-footer  { border-top: 1px solid var(--border); padding: 14px 20px; }
  .close { color: var(--muted); opacity: 1; background: none; border: none; font-size: 20px; cursor: pointer; }
  .close:hover { color: var(--text); }
  .modal-backdrop.show { opacity: .7; background: #000; }

  /* row / col bootstrap-like */
  .row { display: flex; flex-wrap: wrap; margin: 0 -10px; }
  .col-lg-3, .col-6, .col-md-6, .col-12 { padding: 0 10px; }
  .col-12    { flex: 0 0 100%; max-width: 100%; }
  .col-6     { flex: 0 0 50%;  max-width: 50%; }
  @media(min-width:768px)  { .col-md-6 { flex: 0 0 50%; max-width: 50%; } }
  @media(min-width:992px)  { .col-lg-3 { flex: 0 0 25%; max-width: 25%; }
                             .col-lg-6 { flex: 0 0 50%; max-width: 50%; }
                             .col-lg-12{ flex: 0 0 100%;max-width: 100%; } }
  .col-sm-6  { flex: 0 0 50%; max-width: 50%; }
  @media(max-width:576px)  { .col-sm-6 { flex: 0 0 100%; max-width: 100%; } }

  .mb-2  { margin-bottom: 8px; }
  .mb-3  { margin-bottom: 16px; }
  .mb-4  { margin-bottom: 24px; }
  .mt-2  { margin-top: 8px; }
  .mt-3  { margin-top: 16px; }
  .p-0   { padding: 0; }
  .m-0   { margin: 0; }
  .ml-auto { margin-left: auto; }
  .d-flex { display: flex; }
  .align-items-center { align-items: center; }
  .justify-content-between { justify-content: space-between; }
  .text-right { text-align: right; }
  .float-sm-right { float: right; }
  .breadcrumb-item + .breadcrumb-item::before { content: '/'; padding: 0 6px; color: var(--muted); }

  /* mobile sidebar */
  .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 99; }
  @media(max-width: 768px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.open { transform: translateX(0); }
    .sidebar-overlay.show { display: block; }
    .main-wrap { margin-left: 0; }
    .topbar-menu-btn { display: flex; }
  }
</style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <a href="index.php" class="brand-link">
    <div class="brand-icon">
      <?php if (!empty($settings['logo'])): ?>
        <img src="<?= UPLOAD_URL ?><?= htmlspecialchars($settings['logo']) ?>"
             alt="Logo" style="height:20px;width:auto;object-fit:contain;">
      <?php else: ?>
        <i class="fas fa-bolt"></i>
      <?php endif; ?>
    </div>
    <span class="brand-text"><?= htmlspecialchars($appName) ?></span>
  </a>

  <div class="user-panel">
    <div class="user-avatar"><i class="fas fa-user-circle"></i></div>
    <div>
      <div class="user-name"><?= htmlspecialchars($_SESSION['admin_name']) ?></div>
      <div class="user-role">Administrator</div>
    </div>
  </div>

  <div class="nav-section">Main Menu</div>
  <ul class="nav-menu">
    <?php
    $menu = [
      ['index',        'gauge-high',   'Dashboard'],
      ['banners',      'images',       'Banners'],
      ['categories',   'th-large',     'Categories'],
      ['subcategories','list',         'Subcategories'],
      ['products',     'box',          'Products'],
      ['orders',       'receipt',      'Orders'],
      ['customers',    'users',        'Customers'],
      ['settings',     'gear',         'Settings'],
    ];
    foreach ($menu as [$page, $icon, $label]) {
        $active = $current === $page ? 'active' : '';
        echo "<li><a href='{$page}.php' class='{$active}'>"
           . "<i class='fas fa-{$icon}'></i><span>{$label}</span></a></li>";
    }
    ?>
  </ul>

  <div class="sidebar-footer">
    <a href="logout.php"><i class="fas fa-right-from-bracket"></i> Sign Out</a>
  </div>
</aside>

<!-- MAIN -->
<div class="main-wrap">

  <!-- TOPBAR -->
  <nav class="topbar">
    <button class="topbar-menu-btn" onclick="toggleSidebar()">
      <i class="fas fa-bars"></i>
    </button>

    <div class="breadcrumb-wrap">
      <div class="page-title"><?= ucfirst($current) ?></div>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item active"><?= ucfirst($current) ?></li>
      </ol>
    </div>

    <div class="topbar-right">
      <div class="live-dot"></div>
      <span class="live-label">Live</span>
    </div>
  </nav>

  <!-- PAGE CONTENT INJECTED HERE -->
  <div class="content-wrap"><div class="container-fluid" style="padding:0">
