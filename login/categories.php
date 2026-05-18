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
            $ext   = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'categories/' . $image);
        }
        $db->prepare("INSERT INTO categories (name, image, status) VALUES (?,?,?)")->execute([$name, $image, $status]);
        $msg = 'success:Category added';
    } elseif ($act === 'edit' && $id) {
        $image = $db->query("SELECT image FROM categories WHERE id=$id")->fetchColumn() ?? '';
        if (!empty($_FILES['image']['name'])) {
            $ext   = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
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

<style>
/* ── Modal overlay ──────────────────────────── */
.modal-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.75);
  z-index: 1000;
  align-items: center;
  justify-content: center;
  padding: 16px;
  backdrop-filter: blur(4px);
}
.modal-overlay.open { display: flex; }

.modal-box {
  background: #161b22;
  border: 1px solid #21262d;
  border-radius: 16px;
  width: 100%;
  max-width: 480px;
  box-shadow: 0 24px 64px rgba(0,0,0,.7);
  animation: modalIn .2s ease;
  overflow: hidden;
}
@keyframes modalIn {
  from { opacity: 0; transform: translateY(-16px) scale(.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

.modal-hdr {
  display: flex; align-items: center; justify-content: space-between;
  padding: 18px 20px;
  border-bottom: 1px solid #21262d;
}
.modal-hdr.add  { background: linear-gradient(135deg,rgba(0,255,136,.08),transparent); }
.modal-hdr.edit { background: linear-gradient(135deg,rgba(245,158,11,.08),transparent); }

.modal-hdr-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 16px; font-weight: 700; color: #e6edf3;
}
.modal-hdr-title .hdr-icon {
  width: 32px; height: 32px; border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px;
}
.hdr-icon.add  { background: rgba(0,255,136,.15); color: #00ff88; }
.hdr-icon.edit { background: rgba(245,158,11,.15); color: #fbbf24; }

.modal-close {
  background: none; border: none; color: #4b5563;
  font-size: 20px; cursor: pointer; padding: 4px 6px;
  border-radius: 6px; line-height: 1;
  transition: background .15s, color .15s;
}
.modal-close:hover { background: rgba(255,255,255,.06); color: #e6edf3; }

.modal-bdy { padding: 20px; }
.modal-ftr { padding: 14px 20px; border-top: 1px solid #21262d;
             display: flex; justify-content: flex-end; gap: 10px; }

/* file input dark override */
input[type="file"] {
  background: #0d1117; border: 1px solid #21262d; border-radius: 8px;
  color: #8b949e; padding: 8px 12px; font-size: 13px; width: 100%;
  cursor: pointer;
}
input[type="file"]::-webkit-file-upload-button {
  background: #1c2128; border: 1px solid #21262d; border-radius: 6px;
  color: #e6edf3; padding: 5px 12px; cursor: pointer; font-size: 12px;
  transition: background .15s;
}
input[type="file"]::-webkit-file-upload-button:hover { background: #21262d; }

.img-preview {
  display: none; margin-bottom: 10px;
}
.img-preview img {
  height: 80px; object-fit: cover; border-radius: 8px;
  border: 1px solid #21262d;
}
.img-preview small { display: block; color: #4b5563; font-size: 11px; margin-top: 4px; }

/* confirm dialog */
.confirm-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.8); z-index: 1100;
  align-items: center; justify-content: center;
  backdrop-filter: blur(4px);
}
.confirm-overlay.open { display: flex; }
.confirm-box {
  background: #161b22; border: 1px solid #21262d;
  border-radius: 14px; padding: 28px; max-width: 360px; width: 100%;
  text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,.8);
  animation: modalIn .18s ease;
}
.confirm-icon { font-size: 40px; color: #ef4444; margin-bottom: 14px; }
.confirm-title { font-size: 16px; font-weight: 700; color: #e6edf3; margin-bottom: 8px; }
.confirm-msg   { font-size: 13px; color: #4b5563; margin-bottom: 22px; }
.confirm-btns  { display: flex; gap: 10px; justify-content: center; }
</style>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>" id="flashMsg">
    <i class="fas fa-<?= $msgType === 'success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
    <?= htmlspecialchars($msgText) ?>
    <button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;margin-left:auto;color:inherit;font-size:16px;">&times;</button>
  </div>
<?php endif; ?>

<!-- TABLE CARD -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Categories</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('addModal')">
      <i class="fas fa-plus"></i> Add Category
    </button>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped">
      <thead>
        <tr><th>#</th><th>Image</th><th>Name</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($categories as $cat): ?>
        <tr>
          <td><?= $cat['id'] ?></td>
          <td>
            <?php if ($cat['image']): ?>
              <img src="<?= UPLOAD_URL ?>categories/<?= htmlspecialchars($cat['image']) ?>"
                   width="46" height="46" style="object-fit:cover;border-radius:8px;border:1px solid #21262d">
            <?php else: ?>
              <span class="badge badge-secondary">No Image</span>
            <?php endif; ?>
          </td>
          <td style="font-weight:500"><?= htmlspecialchars($cat['name']) ?></td>
          <td><span class="badge badge-<?= $cat['status'] ? 'success' : 'danger' ?>"><?= $cat['status'] ? 'Active' : 'Inactive' ?></span></td>
          <td style="display:flex;gap:6px;align-items:center">
            <button class="btn btn-sm btn-warning"
              onclick="openEdit(<?= htmlspecialchars(json_encode($cat)) ?>)">
              <i class="fas fa-pen"></i>
            </button>
            <button class="btn btn-sm btn-danger"
              onclick="confirmDelete(<?= $cat['id'] ?>, '<?= htmlspecialchars(addslashes($cat['name'])) ?>')">
              <i class="fas fa-trash"></i>
            </button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$categories): ?>
        <tr><td colspan="5" style="text-align:center;color:#4b5563;padding:32px">No categories yet</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="overlayClose(event,'addModal')">
  <div class="modal-box">
    <div class="modal-hdr add">
      <div class="modal-hdr-title">
        <div class="hdr-icon add"><i class="fas fa-plus"></i></div>
        Add Category
      </div>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="add">
      <div class="modal-bdy">
        <div class="form-group">
          <label>Name *</label>
          <input type="text" name="name" class="form-control" placeholder="Category name" required>
        </div>
        <div class="form-group">
          <label>Image</label>
          <div class="img-preview" id="addPrevWrap">
            <img id="addPrevImg" src="">
          </div>
          <input type="file" name="image" accept="image/*"
            onchange="previewImg(this,'addPrevImg','addPrevWrap')">
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" class="form-control">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-ftr">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal" onclick="overlayClose(event,'editModal')">
  <div class="modal-box">
    <div class="modal-hdr edit">
      <div class="modal-hdr-title">
        <div class="hdr-icon edit"><i class="fas fa-pen"></i></div>
        Edit Category
      </div>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-bdy">
        <div class="form-group">
          <label>Name *</label>
          <input type="text" name="name" id="editName" class="form-control" placeholder="Category name" required>
        </div>
        <div class="form-group">
          <label>Image</label>
          <div class="img-preview" id="editPrevWrap">
            <img id="editPrevImg" src="">
            <small>Current image — upload new to replace</small>
          </div>
          <input type="file" name="image" id="editImgFile" accept="image/*"
            onchange="previewImg(this,'editPrevImg','editPrevWrap')">
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" id="editStatus" class="form-control">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-ftr">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-warning" style="color:#0d1117"><i class="fas fa-check"></i> Update</button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE CONFIRM -->
<div class="confirm-overlay" id="confirmOverlay" onclick="overlayClose(event,'confirmOverlay')">
  <div class="confirm-box">
    <div class="confirm-icon"><i class="fas fa-triangle-exclamation"></i></div>
    <div class="confirm-title">Delete Category?</div>
    <div class="confirm-msg" id="confirmMsg">This action cannot be undone.</div>
    <div class="confirm-btns">
      <button class="btn btn-secondary" onclick="closeModal('confirmOverlay')">Cancel</button>
      <form method="POST" id="deleteForm" style="display:inline">
        <input type="hidden" name="act" value="delete">
        <input type="hidden" name="id" id="deleteId">
        <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</button>
      </form>
    </div>
  </div>
</div>

<script>
var uploadsBase = '<?= UPLOAD_URL ?>categories/';

function openModal(id) {
  document.getElementById(id).classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id).classList.remove('open');
  document.body.style.overflow = '';
}
function overlayClose(e, id) {
  if (e.target === document.getElementById(id)) closeModal(id);
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    ['addModal','editModal','confirmOverlay'].forEach(closeModal);
  }
});

function previewImg(input, imgId, wrapId) {
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById(imgId).src = e.target.result;
      document.getElementById(wrapId).style.display = 'block';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function openEdit(cat) {
  document.getElementById('editId').value     = cat.id;
  document.getElementById('editName').value   = cat.name;
  document.getElementById('editStatus').value = cat.status;
  document.getElementById('editImgFile').value = '';
  var wrap = document.getElementById('editPrevWrap');
  var img  = document.getElementById('editPrevImg');
  if (cat.image) {
    img.src = uploadsBase + cat.image;
    wrap.style.display = 'block';
  } else {
    wrap.style.display = 'none';
  }
  openModal('editModal');
}

function confirmDelete(id, name) {
  document.getElementById('deleteId').value = id;
  document.getElementById('confirmMsg').textContent = 'Delete "' + name + '"? This cannot be undone.';
  openModal('confirmOverlay');
}
</script>

<?php require_once 'layout_end.php'; ?>
