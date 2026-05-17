<?php
require_once 'layout.php';
$db = getDB();
$totalProducts  = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders    = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalCustomers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalRevenue   = $db->query("SELECT SUM(total_amount) FROM orders WHERE status!='cancelled'")->fetchColumn() ?? 0;
$recentOrders   = $db->query("SELECT o.*, u.name as customer FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 10")->fetchAll();
?>

<div class="row">
  <div class="col-lg-3 col-6">
    <div class="small-box bg-danger">
      <div class="inner"><h3><?= $totalProducts ?></h3><p>Products</p></div>
      <div class="icon"><i class="fas fa-box"></i></div>
      <a href="products.php" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box bg-warning">
      <div class="inner"><h3><?= $totalOrders ?></h3><p>Orders</p></div>
      <div class="icon"><i class="fas fa-receipt"></i></div>
      <a href="orders.php" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box bg-success">
      <div class="inner"><h3><?= $totalCustomers ?></h3><p>Customers</p></div>
      <div class="icon"><i class="fas fa-users"></i></div>
      <a href="customers.php" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box bg-info">
      <div class="inner"><h3>₹<?= number_format($totalRevenue, 2) ?></h3><p>Revenue</p></div>
      <div class="icon"><i class="fas fa-dollar-sign"></i></div>
      <a href="orders.php" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Recent Orders</h3></div>
  <div class="card-body p-0">
    <table class="table table-striped">
      <thead><tr><th>#</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td><?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['customer'] ?? 'Guest') ?></td>
          <td>₹<?= number_format($o['total_amount'], 2) ?></td>
          <td><span class="badge badge-<?= $o['status']==='completed'?'success':($o['status']==='cancelled'?'danger':'warning') ?>"><?= $o['status'] ?></span></td>
          <td><?= $o['created_at'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'layout_end.php'; ?>
