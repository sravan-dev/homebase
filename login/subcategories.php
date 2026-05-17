<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act    = $_POST['act'] ?? '';
    $name   = trim($_POST['name'] ?? '');
    $catId  = (int)($_POST['category_id'] ?? 0);
    $id     = (int)($_POST['id'] ?? 0);
    $status = (int)($_POST['status'] ?? 1);

    if (($act === 'add' || $act === 'edit') && $name && $catId) {
        $image = $act === 'edit' ? ($db->query("SELECT image FROM subcategories WHERE id=$id")->fetchColumn() ?? '') : '';
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'categories/' . $image);
        }
        if ($act === 'add') {
            $db->prepare("INSERT INTO subcategories (category_id, name, image, status) VALUES (?,?,?,?)")->execute([$catId, $name, $image, $status]);
            $msg = 'success:Subcategory added';
        } else {
            $db->prepare("UPDATE subcategories SET category_id=?, name=?, image=?, status=? WHERE id=?")->execute([$catId, $name, $image, $status, $id]);
            $msg = 'success:Subcategory updated';
        }
    } elseif ($act === 'delete' && $id) {
        $db->prepare("DELETE FROM subcategories WHERE id=?")->execute([$id]);
        $msg = 'success:Subcategory deleted';
    }
}

$subcats    = $db->query("SELECT s.*, c.name as cat_name FROM subcategories s LEFT JOIN categories c ON c.id=s.category_id ORDER BY s.created_at DESC")->fetchAll();
$categories = $db->query("SELECT * FROM categories WHERE status=1 ORDER BY name")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($msgText) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Subcategories</h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus"></i> Add Subcategory
      </button>
    </div>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped">
      <thead><tr><th>#</th><th>Category</th><th>Name</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($subcats as $s): ?>
        <tr>
          <td><?= $s['id'] ?></td>
          <td><?= htmlspecialchars($s['cat_name']) ?></td>
          <td><?= htmlspecialchars($s['name']) ?></td>
          <td><span class="badge badge-<?= $s['status'] ? 'success' : 'danger' ?>"><?= $s['status'] ? 'Active' : 'Inactive' ?></span></td>
          <td>
            <button class="btn btn-sm btn-warning" onclick="editSub(<?= htmlspecialchars(json_encode($s)) ?>)"><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete?')">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="id" value="<?= $s['id'] ?>">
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
    <div class="modal-header bg-primary"><h5 class="modal-title text-white">Add Subcategory</h5>
      <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="add">
      <div class="modal-body">
        <div class="form-group"><label>Category *</label>
          <select name="category_id" id="addCatId" class="form-control" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group"><label>Image</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
        <div class="form-group"><label>Status</label>
          <select name="status" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="editModal">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-warning"><h5 class="modal-title">Edit Subcategory</h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body">
        <div class="form-group"><label>Category *</label>
          <select name="category_id" id="editCatId" class="form-control" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Name *</label><input type="text" name="name" id="editName" class="form-control" required></div>
        <div class="form-group"><label>Image (leave blank to keep current)</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
        <div class="form-group"><label>Status</label>
          <select name="status" id="editStatus" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
    </form>
  </div></div>
</div>

<script>
function editSub(s) {
  document.getElementById('editId').value     = s.id;
  document.getElementById('editCatId').value  = s.category_id;
  document.getElementById('editName').value   = s.name;
  document.getElementById('editStatus').value = s.status;
  $('#editModal').modal('show');
}
</script>

<?php require_once 'layout_end.php'; ?>
