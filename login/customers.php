<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act   = $_POST['act'] ?? '';
    $id    = (int)($_POST['id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($act === 'add' && $name && $email) {
        $password = $_POST['password'] ?? 'password123';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $db->prepare("INSERT INTO users (name, email, phone, password) VALUES (?,?,?,?)")->execute([$name, $email, $phone, $hash]);
            $msg = 'success:Customer added';
        } catch (Exception $e) {
            $msg = 'error:Email already exists';
        }
    } elseif ($act === 'edit' && $id && $name) {
        $db->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?")->execute([$name, $email, $phone, $id]);
        $msg = 'success:Customer updated';
    } elseif ($act === 'delete' && $id) {
        $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        $msg = 'success:Customer deleted';
    }
}

$customers = $db->query("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count FROM users u ORDER BY u.created_at DESC")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($msgText) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Customers</h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus"></i> Add Customer
      </button>
    </div>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped">
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><?= $c['id'] ?></td>
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['email']) ?></td>
          <td><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
          <td><span class="badge badge-info"><?= $c['order_count'] ?></span></td>
          <td><?= $c['created_at'] ?></td>
          <td>
            <button class="btn btn-sm btn-warning" onclick="editCust(<?= htmlspecialchars(json_encode($c)) ?>)"><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete customer?')">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="addModal">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-primary"><h5 class="modal-title text-white">Add Customer</h5>
      <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="add">
      <div class="modal-body">
        <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" placeholder="Default: password123"></div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="editModal">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-warning"><h5 class="modal-title">Edit Customer</h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body">
        <div class="form-group"><label>Name *</label><input type="text" name="name" id="editName" class="form-control" required></div>
        <div class="form-group"><label>Email *</label><input type="email" name="email" id="editEmail" class="form-control" required></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" id="editPhone" class="form-control"></div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
    </form>
  </div></div>
</div>

<script>
function editCust(c) {
  document.getElementById('editId').value    = c.id;
  document.getElementById('editName').value  = c.name;
  document.getElementById('editEmail').value = c.email;
  document.getElementById('editPhone').value = c.phone || '';
  $('#editModal').modal('show');
}
</script>

<?php require_once 'layout_end.php'; ?>
