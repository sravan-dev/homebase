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
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  table th { background: #f8f9fa; }
</style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<nav class="main-header navbar navbar-expand navbar-dark">
  <ul class="navbar-nav">
    <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li>
  </ul>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item dropdown">
      <a class="nav-link" href="#"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['admin_name']) ?></a>
    </li>
    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</nav>

<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <a href="index.php" class="brand-link">
    <?php if (!empty($settings['logo'])): ?>
      <img src="<?= UPLOAD_URL ?><?= htmlspecialchars($settings['logo']) ?>" alt="Logo" class="brand-image" style="height:33px;width:auto;object-fit:contain">
    <?php endif; ?>
    <span class="brand-text font-weight-bold"><?= htmlspecialchars($appName) ?></span>
  </a>
  <div class="sidebar">
    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
      <div class="image"><i class="fas fa-user-circle fa-2x text-white ml-2"></i></div>
      <div class="info"><a href="#" class="d-block text-white"><?= htmlspecialchars($_SESSION['admin_name']) ?></a></div>
    </div>
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
        <?php
        $menu = [
          ['index',        'tachometer-alt', 'Dashboard'],
          ['banners',      'images',         'Banners'],
          ['categories',   'th-large',       'Categories'],
          ['subcategories','list',           'Subcategories'],
          ['products',     'box',            'Products'],
          ['orders',       'receipt',        'Orders'],
          ['customers',    'users',          'Customers'],
          ['settings',     'cog',            'Settings'],
        ];
        foreach ($menu as [$page, $icon, $label]) {
            $active = $current === $page ? 'active' : '';
            echo "<li class='nav-item'><a href='{$page}.php' class='nav-link {$active}'>"
               . "<i class='nav-icon fas fa-{$icon}'></i><p>{$label}</p></a></li>";
        }
        ?>
      </ul>
    </nav>
  </div>
</aside>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0"><?= ucfirst($current) ?></h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item active"><?= ucfirst($current) ?></li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <div class="content"><div class="container-fluid">
