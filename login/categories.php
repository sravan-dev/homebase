<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act    = $_POST['act'] ?? '';
    $name   = trim($_POST['name'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);
    $status = (int)($_POST['status'] ?? 1);

    if ($act === 'add' && $name) {
        $image = '';
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'categories/' . $image);
        }
        $db->prepare("INSERT INTO categories (name, image, status) VALUES (?,?,?)")->execute([$name, $image, $status]);
        $msg = 'success:Category added';
    } elseif ($act === 'edit' && $id) {
        $image = $db->query("SELECT image FROM categories WHERE id=$id")->fetchColumn() ?? '';
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'categories/' . $image);
        }
        $db->prepare("UPDATE categories SET name=?, image=?, status=? WHERE id=?")->execute([$name, $image, $status, $id]);
        $msg = 'success:Category updated';
    } elseif ($act === 'delete' && $id) {
        $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        $msg = 'success:Category deleted';
    }
}

$categories = $db->query("SELECT * FROM categories ORDER BY created_at DESC")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?> alert-dismissible">
    <?= htmlspecialchars($msgText) ?> <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Categories</h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus"></i> Add Category
      </button>
    </div>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped">
      <thead><tr><th>#</th><th>Image</th><th>Name</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($categories as $cat): ?>
        <tr>
          <td><?= $cat['id'] ?></td>
          <td>
            <?php if ($cat['image']): ?>
              <img src="<?= UPLOAD_URL ?>categories/<?= htmlspecialchars($cat['image']) ?>" width="50" height="50" style="object-fit:cover;border-radius:6px">
            <?php else: ?>
              <span class="badge badge-secondary">No Image</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($cat['name']) ?></td>
          <td><span class="badge badge-<?= $cat['status'] ? 'success' : 'danger' ?>"><?= $cat['status'] ? 'Active' : 'Inactive' ?></span></td>
          <td>
            <button class="btn btn-sm btn-warning" onclick="editCat(<?= htmlspecialchars(json_encode($cat)) ?>)"><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this category?')">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="id" value="<?= $cat['id'] ?>">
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
    <div class="modal-header bg-primary"><h5 class="modal-title text-white">Add Category</h5>
      <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="add">
      <div class="modal-body">
        <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group">
          <label>Image</label>
          <div id="addImgPreviewWrap" class="mb-2" style="display:none">
            <img id="addImgPreview" src="" style="height:80px;object-fit:cover;border-radius:6px;border:1px solid #ddd">
          </div>
          <input type="file" name="image" class="form-control-file" accept="image/*"
            onchange="previewImg(this,'addImgPreview','addImgPreviewWrap')">
        </div>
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
    <div class="modal-header bg-warning"><h5 class="modal-title">Edit Category</h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body">
        <div class="form-group"><label>Name *</label><input type="text" name="name" id="editName" class="form-control" required></div>
        <div class="form-group">
          <label>Image</label>
          <div id="editImgPreviewWrap" class="mb-2" style="display:none">
            <img id="editImgPreview" src="" style="height:80px;object-fit:cover;border-radius:6px;border:1px solid #ddd">
            <small class="d-block text-muted mt-1">Current image — upload new to replace</small>
          </div>
          <input type="file" name="image" id="editImgFile" class="form-control-file" accept="image/*"
            onchange="previewImg(this,'editImgPreview','editImgPreviewWrap')">
        </div>
        <div class="form-group"><label>Status</label>
          <select name="status" id="editStatus" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
    </form>
  </div></div>
</div>

<script>
var uploadsBase = '<?= UPLOAD_URL ?>categories/';

function previewImg(input, imgId, wrapId) {
  var wrap = document.getElementById(wrapId);
  var img  = document.getElementById(imgId);
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) { img.src = e.target.result; wrap.style.display='block'; };
    reader.readAsDataURL(input.files[0]);
  }
}

function editCat(cat) {
  document.getElementById('editId').value     = cat.id;
  document.getElementById('editName').value   = cat.name;
  document.getElementById('editStatus').value = cat.status;
  document.getElementById('editImgFile').value = '';
  var wrap = document.getElementById('editImgPreviewWrap');
  var img  = document.getElementById('editImgPreview');
  if (cat.image) {
    img.src = uploadsBase + cat.image;
    wrap.style.display = 'block';
  } else {
    wrap.style.display = 'none';
  }
  $('#editModal').modal('show');
}
</script>

<?php require_once 'layout_end.php'; ?>
