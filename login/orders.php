<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act    = $_POST['act'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($act === 'update_status' && $id && $status) {
        $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status, $id]);
        $msg = 'success:Order status updated';
    } elseif ($act === 'delete' && $id) {
        $db->prepare("DELETE FROM orders WHERE id=?")->execute([$id]);
        $msg = 'success:Order deleted';
    }
}

$orders = $db->query("SELECT o.*, u.name as customer, u.phone as cust_phone FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
$statuses = ['pending','confirmed','processing','completed','cancelled'];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($msgText) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h3 class="card-title">Orders</h3></div>
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-striped">
      <thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['customer'] ?? 'Guest') ?></td>
          <td><?= htmlspecialchars($o['cust_phone'] ?? '—') ?></td>
          <td>₹<?= number_format($o['total_amount'], 2) ?></td>
          <td>
            <?php $sc = ['pending'=>'warning','confirmed'=>'info','processing'=>'primary','completed'=>'success','cancelled'=>'danger']; ?>
            <span class="badge badge-<?= $sc[$o['status']] ?? 'secondary' ?>"><?= $o['status'] ?></span>
          </td>
          <td><?= $o['created_at'] ?></td>
          <td>
            <button class="btn btn-sm btn-info" onclick="viewOrder(<?= htmlspecialchars(json_encode($o)) ?>)"><i class="fas fa-eye"></i></button>
            <button class="btn btn-sm btn-warning" onclick="updateStatus(<?= $o['id'] ?>, '<?= $o['status'] ?>')"><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete order?')">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="id" value="<?= $o['id'] ?>">
              <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="viewModal">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header bg-info text-white"><h5 class="modal-title">Order Details</h5>
      <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
    </div>
    <div class="modal-body" id="viewBody"></div>
  </div></div>
</div>

<div class="modal fade" id="statusModal">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-warning"><h5 class="modal-title">Update Status</h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="update_status">
      <input type="hidden" name="id" id="statusOrderId">
      <div class="modal-body">
        <div class="form-group"><label>Status</label>
          <select name="status" id="statusSelect" class="form-control">
            <?php foreach ($statuses as $s): ?>
              <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
    </form>
  </div></div>
</div>

<script>
function viewOrder(o) {
  let items = [];
  try { items = JSON.parse(o.items); } catch(e) { items = o.items || []; }
  let html = '<table class="table"><thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead><tbody>';
  if (Array.isArray(items)) {
    items.forEach(i => {
      html += `<tr><td>${i.name||'—'}</td><td>${i.quantity||1}</td><td>₹${parseFloat(i.price||0).toFixed(2)}</td><td>₹${parseFloat(i.subtotal||0).toFixed(2)}</td></tr>`;
    });
  }
  html += `</tbody><tfoot><tr><th colspan="3">Total</th><th>₹${parseFloat(o.total_amount).toFixed(2)}</th></tr></tfoot></table>`;
  html += `<p><b>Customer:</b> ${o.customer||'Guest'} | <b>Phone:</b> ${o.cust_phone||'—'}</p><p><b>Date:</b> ${o.created_at}</p>`;
  document.getElementById('viewBody').innerHTML = html;
  $('#viewModal').modal('show');
}
function updateStatus(id, current) {
  document.getElementById('statusOrderId').value = id;
  document.getElementById('statusSelect').value  = current;
  $('#statusModal').modal('show');
}
</script>

<?php require_once 'layout_end.php'; ?>
