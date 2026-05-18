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
            $ext   = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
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
            $ext   = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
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

<style>
.modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.75); z-index: 1000;
  align-items: center; justify-content: center;
  padding: 16px; backdrop-filter: blur(4px);
}
.modal-overlay.open { display: flex; }

.modal-box {
  background: #161b22; border: 1px solid #21262d;
  border-radius: 16px; width: 100%; max-width: 520px;
  box-shadow: 0 24px 64px rgba(0,0,0,.7);
  animation: modalIn .2s ease; overflow: hidden;
}
@keyframes modalIn {
  from { opacity: 0; transform: translateY(-14px) scale(.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

.modal-hdr {
  display: flex; align-items: center; justify-content: space-between;
  padding: 18px 20px; border-bottom: 1px solid #21262d;
}
.modal-hdr.add  { background: linear-gradient(135deg,rgba(0,255,136,.08),transparent); }
.modal-hdr.edit { background: linear-gradient(135deg,rgba(245,158,11,.08),transparent); }

.modal-hdr-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 16px; font-weight: 700; color: #e6edf3;
}
.hdr-icon {
  width: 32px; height: 32px; border-radius: 8px;
  display: flex; align-items: center; justify-content: center; font-size: 14px;
}
.hdr-icon.add  { background: rgba(0,255,136,.15); color: #00ff88; }
.hdr-icon.edit { background: rgba(245,158,11,.15); color: #fbbf24; }

.modal-close {
  background: none; border: none; color: #4b5563;
  font-size: 20px; cursor: pointer; padding: 4px 6px;
  border-radius: 6px; line-height: 1; transition: background .15s, color .15s;
}
.modal-close:hover { background: rgba(255,255,255,.06); color: #e6edf3; }

.modal-bdy { padding: 20px; }
.modal-ftr {
  padding: 14px 20px; border-top: 1px solid #21262d;
  display: flex; justify-content: flex-end; gap: 10px;
}

input[type="file"] {
  background: #0d1117; border: 1px solid #21262d; border-radius: 8px;
  color: #8b949e; padding: 8px 12px; font-size: 13px; width: 100%; cursor: pointer;
}
input[type="file"]::-webkit-file-upload-button {
  background: #1c2128; border: 1px solid #21262d; border-radius: 6px;
  color: #e6edf3; padding: 5px 12px; cursor: pointer; font-size: 12px;
  transition: background .15s;
}
input[type="file"]::-webkit-file-upload-button:hover { background: #21262d; }

.img-preview { display: none; margin-bottom: 10px; }
.img-preview img { width: 100%; max-height: 140px; object-fit: cover;
                   border-radius: 8px; border: 1px solid #21262d; }
.img-preview small { display: block; color: #4b5563; font-size: 11px; margin-top: 4px; }

/* banner grid cards */
.banner-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(280px,1fr)); gap: 16px; padding: 18px; }
.banner-card {
  background: #1c2128; border: 1px solid #21262d; border-radius: 12px; overflow: hidden;
  transition: border-color .2s, box-shadow .2s;
}
.banner-card:hover { border-color: #30363d; box-shadow: 0 4px 20px rgba(0,0,0,.4); }
.banner-card img { width: 100%; height: 150px; object-fit: cover; display: block; }
.banner-card-body { padding: 12px 14px; }
.banner-link { font-size: 12px; color: #4b5563; margin-bottom: 8px;
               white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.banner-actions { display: flex; align-items: center; justify-content: space-between; margin-top: 10px; }

/* confirm */
.confirm-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.8); z-index: 1100;
  align-items: center; justify-content: center; backdrop-filter: blur(4px);
}
.confirm-overlay.open { display: flex; }
.confirm-box {
  background: #161b22; border: 1px solid #21262d; border-radius: 14px;
  padding: 28px; max-width: 360px; width: 100%; text-align: center;
  box-shadow: 0 20px 60px rgba(0,0,0,.8); animation: modalIn .18s ease;
}
.confirm-icon  { font-size: 40px; color: #ef4444; margin-bottom: 14px; }
.confirm-title { font-size: 16px; font-weight: 700; color: #e6edf3; margin-bottom: 8px; }
.confirm-msg   { font-size: 13px; color: #4b5563; margin-bottom: 22px; }
.confirm-btns  { display: flex; gap: 10px; justify-content: center; }
</style>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>">
    <i class="fas fa-<?= $msgType === 'success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
    <?= htmlspecialchars($msgText) ?>
    <button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;margin-left:auto;color:inherit;font-size:16px;">&times;</button>
  </div>
<?php endif; ?>

<!-- TABLE CARD -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Banners</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('addModal')">
      <i class="fas fa-plus"></i> Add Banner
    </button>
  </div>

  <?php if ($banners): ?>
    <div class="banner-grid">
      <?php foreach ($banners as $b): ?>
        <div class="banner-card">
          <img src="<?= UPLOAD_URL ?>banners/<?= htmlspecialchars($b['image']) ?>" alt="banner">
          <div class="banner-card-body">
            <div class="banner-link">
              <i class="fas fa-link" style="margin-right:4px;color:#30363d"></i>
              <?= $b['link'] ? htmlspecialchars($b['link']) : 'No link' ?>
            </div>
            <div class="banner-actions">
              <span class="badge badge-<?= $b['status'] ? 'success' : 'danger' ?>">
                <?= $b['status'] ? 'Active' : 'Inactive' ?>
              </span>
              <div style="display:flex;gap:6px">
                <button class="btn btn-sm btn-warning"
                  onclick="openEdit(<?= htmlspecialchars(json_encode($b)) ?>)">
                  <i class="fas fa-pen"></i>
                </button>
                <button class="btn btn-sm btn-danger"
                  onclick="confirmDelete(<?= $b['id'] ?>)">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div style="text-align:center;padding:48px;color:#4b5563">
      <i class="fas fa-images" style="font-size:40px;display:block;margin-bottom:12px"></i>
      No banners yet
    </div>
  <?php endif; ?>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="overlayClose(event,'addModal')">
  <div class="modal-box">
    <div class="modal-hdr add">
      <div class="modal-hdr-title">
        <div class="hdr-icon add"><i class="fas fa-plus"></i></div>
        Add Banner
      </div>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="add">
      <div class="modal-bdy">
        <div class="form-group">
          <label>Image * <span style="color:#4b5563;font-weight:400;text-transform:none">(recommended 1200×400)</span></label>
          <div class="img-preview" id="addPrevWrap">
            <img id="addPrevImg" src="">
          </div>
          <input type="file" name="image" accept="image/*" required
            onchange="previewImg(this,'addPrevImg','addPrevWrap')">
        </div>
        <div class="form-group">
          <label>Link <span style="color:#4b5563;font-weight:400;text-transform:none">(optional)</span></label>
          <input type="text" name="link" class="form-control" placeholder="https://...">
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
        Edit Banner
      </div>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-bdy">
        <div class="form-group">
          <label>Image <span style="color:#4b5563;font-weight:400;text-transform:none">(leave blank to keep current)</span></label>
          <div class="img-preview" id="editPrevWrap">
            <img id="editPrevImg" src="">
            <small>Current image — upload new to replace</small>
          </div>
          <input type="file" name="image" id="editImgFile" accept="image/*"
            onchange="previewImg(this,'editPrevImg','editPrevWrap')">
        </div>
        <div class="form-group">
          <label>Link</label>
          <input type="text" name="link" id="editLink" class="form-control" placeholder="https://...">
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
    <div class="confirm-title">Delete Banner?</div>
    <div class="confirm-msg">This action cannot be undone.</div>
    <div class="confirm-btns">
      <button class="btn btn-secondary" onclick="closeModal('confirmOverlay')">Cancel</button>
      <form method="POST" style="display:inline">
        <input type="hidden" name="act" value="delete">
        <input type="hidden" name="id" id="deleteId">
        <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</button>
      </form>
    </div>
  </div>
</div>

<script>
var uploadsBase = '<?= UPLOAD_URL ?>banners/';

function openModal(id)  { document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
function overlayClose(e, id) { if (e.target === document.getElementById(id)) closeModal(id); }

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') ['addModal','editModal','confirmOverlay'].forEach(closeModal);
});

function previewImg(input, imgId, wrapId) {
  if (input.files && input.files[0]) {
    var r = new FileReader();
    r.onload = function(e) {
      document.getElementById(imgId).src = e.target.result;
      document.getElementById(wrapId).style.display = 'block';
    };
    r.readAsDataURL(input.files[0]);
  }
}

function openEdit(b) {
  document.getElementById('editId').value     = b.id;
  document.getElementById('editLink').value   = b.link || '';
  document.getElementById('editStatus').value = b.status;
  document.getElementById('editImgFile').value = '';
  var wrap = document.getElementById('editPrevWrap');
  var img  = document.getElementById('editPrevImg');
  if (b.image) { img.src = uploadsBase + b.image; wrap.style.display = 'block'; }
  else          { wrap.style.display = 'none'; }
  openModal('editModal');
}

function confirmDelete(id) {
  document.getElementById('deleteId').value = id;
  openModal('confirmOverlay');
}
</script>

<?php require_once 'layout_end.php'; ?>
