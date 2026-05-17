<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act    = $_POST['act'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $link   = trim($_POST['link'] ?? '');
    $status = (int)($_POST['status'] ?? 1);

    if ($act === 'add') {
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'banners/' . $image);
            $db->prepare("INSERT INTO banners (image, link, status) VALUES (?,?,?)")->execute([$image, $link, $status]);
            $msg = 'success:Banner added';
        } else {
            $msg = 'error:Image required';
        }
    } elseif ($act === 'edit' && $id) {
        $image = $db->query("SELECT image FROM banners WHERE id=$id")->fetchColumn();
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'banners/' . $image);
        }
        $db->prepare("UPDATE banners SET image=?, link=?, status=? WHERE id=?")->execute([$image, $link, $status, $id]);
        $msg = 'success:Banner updated';
    } elseif ($act === 'delete' && $id) {
        $db->prepare("DELETE FROM banners WHERE id=?")->execute([$id]);
        $msg = 'success:Banner deleted';
    }
}

$banners = $db->query("SELECT * FROM banners ORDER BY sort_order ASC, created_at DESC")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($msgText) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Banners</h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus"></i> Add Banner
      </button>
    </div>
  </div>
  <div class="card-body">
    <div class="row">
    <?php foreach ($banners as $b): ?>
      <div class="col-md-4 mb-3">
        <div class="card">
          <img src="<?= UPLOAD_URL ?>banners/<?= htmlspecialchars($b['image']) ?>" class="card-img-top" style="height:160px;object-fit:cover">
          <div class="card-body p-2">
            <p class="mb-1 small"><?= htmlspecialchars($b['link'] ?: 'No link') ?></p>
            <span class="badge badge-<?= $b['status'] ? 'success' : 'danger' ?>"><?= $b['status'] ? 'Active' : 'Inactive' ?></span>
            <div class="mt-2">
              <button class="btn btn-sm btn-warning" onclick="editBanner(<?= htmlspecialchars(json_encode($b)) ?>)"><i class="fas fa-edit"></i></button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete banner?')">
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="id" value="<?= $b['id'] ?>">
                <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="addModal">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-primary"><h5 class="modal-title text-white">Add Banner</h5>
      <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="add">
      <div class="modal-body">
        <div class="form-group"><label>Image * (Recommended: 1200×400)</label><input type="file" name="image" class="form-control-file" accept="image/*" required></div>
        <div class="form-group"><label>Link (optional)</label><input type="text" name="link" class="form-control" placeholder="https://..."></div>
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
    <div class="modal-header bg-warning"><h5 class="modal-title">Edit Banner</h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body">
        <div class="form-group"><label>Image (leave blank to keep current)</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
        <div class="form-group"><label>Link</label><input type="text" name="link" id="editLink" class="form-control"></div>
        <div class="form-group"><label>Status</label>
          <select name="status" id="editStatus" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
    </form>
  </div></div>
</div>

<script>
function editBanner(b) {
  document.getElementById('editId').value     = b.id;
  document.getElementById('editLink').value   = b.link || '';
  document.getElementById('editStatus').value = b.status;
  $('#editModal').modal('show');
}
</script>

<?php require_once 'layout_end.php'; ?>
