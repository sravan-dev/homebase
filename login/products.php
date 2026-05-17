<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act      = $_POST['act'] ?? '';
    $id       = (int)($_POST['id'] ?? 0);
    $name     = trim($_POST['name'] ?? '');
    $catId    = (int)($_POST['category_id'] ?? 0);
    $subCatId = (int)($_POST['subcategory_id'] ?? 0) ?: null;
    $desc     = trim($_POST['description'] ?? '');
    $price    = (float)($_POST['price'] ?? 0);
    $stock    = (int)($_POST['stock'] ?? 0);
    $status     = (int)($_POST['status'] ?? 1);
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

    if (($act === 'add' || $act === 'edit') && $name && $catId && $price > 0) {
        $image = $act === 'edit' ? ($db->query("SELECT image FROM products WHERE id=$id")->fetchColumn() ?? '') : '';
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . 'products/' . $image);
        }
        if ($act === 'add') {
            $db->prepare("INSERT INTO products (category_id, subcategory_id, name, description, price, stock, image, status, is_featured) VALUES (?,?,?,?,?,?,?,?,?)")
               ->execute([$catId, $subCatId, $name, $desc, $price, $stock, $image, $status, $isFeatured]);
            $msg = 'success:Product added';
        } else {
            $db->prepare("UPDATE products SET category_id=?, subcategory_id=?, name=?, description=?, price=?, stock=?, image=?, status=?, is_featured=? WHERE id=?")
               ->execute([$catId, $subCatId, $name, $desc, $price, $stock, $image, $status, $isFeatured, $id]);
            $msg = 'success:Product updated';
        }
    } elseif ($act === 'delete' && $id) {
        $db->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
        $msg = 'success:Product deleted';
    }
}

$products   = $db->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC")->fetchAll();
$categories = $db->query("SELECT * FROM categories WHERE status=1 ORDER BY name")->fetchAll();
$subcats    = $db->query("SELECT * FROM subcategories WHERE status=1 ORDER BY name")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($msgText) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Products</h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus"></i> Add Product
      </button>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-striped">
      <thead><tr><th>#</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?= $p['id'] ?></td>
          <td>
            <?php if ($p['image']): ?>
              <img src="<?= UPLOAD_URL ?>products/<?= htmlspecialchars($p['image']) ?>" width="50" height="50" style="object-fit:cover;border-radius:6px">
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td><?= htmlspecialchars($p['cat_name']) ?></td>
          <td>₹<?= number_format($p['price'], 2) ?></td>
          <td><?= $p['stock'] ?></td>
          <td><?= !empty($p['is_featured']) ? '<span class="badge badge-warning"><i class="fas fa-star"></i> Featured</span>' : '—' ?></td>
          <td><span class="badge badge-<?= $p['status'] ? 'success' : 'danger' ?>"><?= $p['status'] ? 'Active' : 'Inactive' ?></span></td>
          <td>
            <button class="btn btn-sm btn-warning" onclick="editProd(<?= htmlspecialchars(json_encode($p)) ?>)"><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete?')">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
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

<?php foreach ([['addModal','add','Add','bg-primary','text-white','btn-primary'],['editModal','edit','Edit','bg-warning','','btn-warning']] as [$modalId,$act,$label,$hBg,$hTxt,$btnClass]): ?>
<div class="modal fade" id="<?= $modalId ?>">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header <?= $hBg ?>">
      <h5 class="modal-title <?= $hTxt ?>"><?= $label ?> Product</h5>
      <button type="button" class="close <?= $hTxt ?>" data-dismiss="modal">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="<?= $act ?>">
      <?php if ($act === 'edit'): ?><input type="hidden" name="id" id="editId"><?php endif; ?>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group"><label>Category *</label>
              <select name="category_id" id="<?= $act ?>CatId" class="form-control" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group"><label>Subcategory</label>
              <select name="subcategory_id" id="<?= $act ?>SubCatId" class="form-control">
                <option value="">None</option>
                <?php foreach ($subcats as $s): ?>
                  <option value="<?= $s['id'] ?>" data-cat="<?= $s['category_id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group"><label>Product Name *</label><input type="text" name="name" id="<?= $act ?>Name" class="form-control" required></div>
          </div>
          <div class="col-md-6">
            <div class="form-group"><label>Price (RM) *</label><input type="number" name="price" id="<?= $act ?>Price" class="form-control" step="0.01" min="0" required></div>
          </div>
          <div class="col-md-6">
            <div class="form-group"><label>Stock</label><input type="number" name="stock" id="<?= $act ?>Stock" class="form-control" min="0" value="0"></div>
          </div>
          <div class="col-md-12">
            <div class="form-group"><label>Description</label><textarea name="description" id="<?= $act ?>Desc" class="form-control" rows="3"></textarea></div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Image</label>
              <?php if ($act === 'edit'): ?>
              <div id="editProdImgPreviewWrap" class="mb-2" style="display:none">
                <img id="editProdImgPreview" src="" style="height:90px;object-fit:cover;border-radius:6px;border:1px solid #ddd">
                <small class="d-block text-muted mt-1">Current — upload new to replace</small>
              </div>
              <input type="file" name="image" id="editProdImgFile" class="form-control-file" accept="image/*"
                onchange="previewProdImg(this,'editProdImgPreview','editProdImgPreviewWrap')">
              <?php else: ?>
              <div id="addProdImgPreviewWrap" class="mb-2" style="display:none">
                <img id="addProdImgPreview" src="" style="height:90px;object-fit:cover;border-radius:6px;border:1px solid #ddd">
              </div>
              <input type="file" name="image" class="form-control-file" accept="image/*"
                onchange="previewProdImg(this,'addProdImgPreview','addProdImgPreviewWrap')">
              <?php endif; ?>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group"><label>Status</label>
              <select name="status" id="<?= $act ?>Status" class="form-control">
                <option value="1">Active</option><option value="0">Inactive</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label class="d-block">Featured Product</label>
              <div class="custom-control custom-switch mt-1">
                <input type="checkbox" class="custom-control-input" name="is_featured" id="<?= $act ?>Featured" value="1">
                <label class="custom-control-label" for="<?= $act ?>Featured">Show on Home Screen</label>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn <?= $btnClass ?>"><?= $act === 'edit' ? 'Update' : 'Save' ?></button></div>
    </form>
  </div></div>
</div>
<?php endforeach; ?>

<script>
var prodUploadsBase = '<?= UPLOAD_URL ?>products/';

function previewProdImg(input, imgId, wrapId) {
  var wrap = document.getElementById(wrapId);
  var img  = document.getElementById(imgId);
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) { img.src = e.target.result; wrap.style.display = 'block'; };
    reader.readAsDataURL(input.files[0]);
  }
}

function editProd(p) {
  document.getElementById('editId').value       = p.id;
  document.getElementById('editCatId').value    = p.category_id;
  document.getElementById('editSubCatId').value = p.subcategory_id || '';
  document.getElementById('editName').value     = p.name;
  document.getElementById('editPrice').value    = p.price;
  document.getElementById('editStock').value    = p.stock;
  document.getElementById('editDesc').value     = p.description || '';
  document.getElementById('editStatus').value   = p.status;
  document.getElementById('editFeatured').checked = p.is_featured == 1;
  document.getElementById('editProdImgFile').value = '';
  var wrap = document.getElementById('editProdImgPreviewWrap');
  var img  = document.getElementById('editProdImgPreview');
  if (p.image) {
    img.src = prodUploadsBase + p.image;
    wrap.style.display = 'block';
  } else {
    wrap.style.display = 'none';
  }
  $('#editModal').modal('show');
}
</script>

<?php require_once 'layout_end.php'; ?>
