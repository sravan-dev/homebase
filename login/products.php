<?php
// ── AJAX handler (must be before layout.php outputs HTML) ────────────────────
if (isset($_GET['ajax'])) {
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/auth.php';
    requireAdmin();

    $db        = getDB();
    $search    = trim($_GET['q']   ?? '');
    $catFilter = (int)($_GET['cat']  ?? 0);
    $page      = max(1, (int)($_GET['page'] ?? 1));
    $perPage   = 10;

    $where  = 'WHERE 1';
    $params = [];
    if ($search)    { $where .= ' AND p.name LIKE ?'; $params[] = '%'.$search.'%'; }
    if ($catFilter) { $where .= ' AND p.category_id = ?'; $params[] = $catFilter; }

    $totalStmt = $db->prepare("SELECT COUNT(*) FROM products p $where");
    $totalStmt->execute($params);
    $total      = (int)$totalStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    $qParams = array_merge($params, [$perPage, $offset]);
    $stmt = $db->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute($qParams);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $uploadUrl = UPLOAD_URL;

    // Build table rows HTML
    ob_start();
    if ($products) {
        foreach ($products as $p) {
            $cat   = htmlspecialchars($p['cat_name'] ?? '—');
            $name  = htmlspecialchars($p['name']);
            $pData = htmlspecialchars(json_encode($p), ENT_QUOTES);
            $delName = htmlspecialchars(addslashes($p['name']));
            $img   = $p['image']
                ? "<img src=\"{$uploadUrl}products/".htmlspecialchars($p['image'])."\" width=\"46\" height=\"46\" style=\"object-fit:cover;border-radius:8px;border:1px solid #21262d\">"
                : "<div style=\"width:46px;height:46px;background:#1c2128;border-radius:8px;border:1px solid #21262d;display:flex;align-items:center;justify-content:center;color:#30363d\"><i class=\"fas fa-image\"></i></div>";
            $stockColor = $p['stock'] > 0 ? '#00ff88' : '#ef4444';
            $featured   = !empty($p['is_featured'])
                ? '<span class="badge badge-warning"><i class="fas fa-star"></i> Featured</span>'
                : '<span style="color:#30363d">—</span>';
            $statusBadge = $p['status']
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-danger">Inactive</span>';
            echo "<tr>
              <td>{$p['id']}</td>
              <td>$img</td>
              <td style=\"font-weight:500;max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis\">$name</td>
              <td><span style=\"background:rgba(0,255,136,.08);color:#00ff88;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600\">$cat</span></td>
              <td style=\"font-weight:600;color:#e6edf3\">₹".number_format($p['price'],2)."</td>
              <td><span style=\"color:{$stockColor};font-weight:600\">{$p['stock']}</span></td>
              <td>$featured</td>
              <td>$statusBadge</td>
              <td style=\"display:flex;gap:6px;align-items:center\">
                <button class=\"btn btn-sm btn-warning\" onclick=\"openEdit($pData)\"><i class=\"fas fa-pen\"></i></button>
                <button class=\"btn btn-sm btn-danger\" onclick=\"confirmDelete({$p['id']},'$delName')\"><i class=\"fas fa-trash\"></i></button>
              </td>
            </tr>";
        }
    } else {
        $msg = $search || $catFilter ? 'No products match your search' : 'No products yet';
        echo "<tr><td colspan=\"9\" style=\"text-align:center;color:#4b5563;padding:40px\">
            <i class=\"fas fa-box\" style=\"display:block;font-size:32px;margin-bottom:10px;color:#21262d\"></i>$msg
          </td></tr>";
    }
    $rows = ob_get_clean();

    // Build pagination HTML
    ob_start();
    if ($totalPages > 1) {
        $from = ($offset + 1);
        $to   = min($offset + $perPage, $total);
        echo "<div class=\"pagination-wrap\">
          <span class=\"page-info\">Showing {$from}–{$to} of {$total}</span>
          <div class=\"page-btns\">";
        echo "<button class=\"page-btn wide ".($page<=1?'disabled':'')."\" onclick=\"loadPage(1)\"><i class=\"fas fa-angles-left\"></i></button>";
        echo "<button class=\"page-btn ".($page<=1?'disabled':'')."\" onclick=\"loadPage(".max(1,$page-1).")\"><i class=\"fas fa-angle-left\"></i></button>";
        $start = max(1, $page-2); $end = min($totalPages, $page+2);
        if ($start>1) echo '<span style="padding:0 4px;color:#4b5563;line-height:34px">…</span>';
        for ($i=$start;$i<=$end;$i++)
            echo "<button class=\"page-btn ".($i===$page?'active':'')."\" onclick=\"loadPage($i)\">$i</button>";
        if ($end<$totalPages) echo '<span style="padding:0 4px;color:#4b5563;line-height:34px">…</span>';
        echo "<button class=\"page-btn ".($page>=$totalPages?'disabled':'')."\" onclick=\"loadPage(".min($totalPages,$page+1).")\"><i class=\"fas fa-angle-right\"></i></button>";
        echo "<button class=\"page-btn wide ".($page>=$totalPages?'disabled':'')."\" onclick=\"loadPage($totalPages)\"><i class=\"fas fa-angles-right\"></i></button>";
        echo "</div></div>";
    }
    $pagination = ob_get_clean();

    header('Content-Type: application/json');
    echo json_encode([
        'rows'       => $rows,
        'pagination' => $pagination,
        'total'      => $total,
        'page'       => $page,
        'totalPages' => $totalPages,
        'search'     => $search,
        'catFilter'  => $catFilter,
    ]);
    exit;
}
// ─────────────────────────────────────────────────────────────────────────────

require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act        = $_POST['act'] ?? '';
    $id         = (int)($_POST['id'] ?? 0);
    $name       = trim($_POST['name'] ?? '');
    $catId      = (int)($_POST['category_id'] ?? 0);
    $subCatId   = (int)($_POST['subcategory_id'] ?? 0) ?: null;
    $desc       = trim($_POST['description'] ?? '');
    $price      = (float)($_POST['price'] ?? 0);
    $stock      = (int)($_POST['stock'] ?? 0);
    $status     = (int)($_POST['status'] ?? 1);
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

    if (($act === 'add' || $act === 'edit') && $name && $catId && $price > 0) {
        $image = $act === 'edit' ? ($db->query("SELECT image FROM products WHERE id=$id")->fetchColumn() ?? '') : '';
        if (!empty($_FILES['image']['name'])) {
            $ext   = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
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

// Initial page load — page 1, no filter
$perPage    = 10;
$categories = $db->query("SELECT * FROM categories WHERE status=1 ORDER BY name")->fetchAll();
$subcats    = $db->query("SELECT * FROM subcategories WHERE status=1 ORDER BY name")->fetchAll();
$total      = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<style>
/* ── Modals ──────────────────────────────────────────────────────────────── */
.modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.78); z-index: 1000;
  align-items: center; justify-content: center;
  padding: 16px; backdrop-filter: blur(4px); overflow-y: auto;
}
.modal-overlay.open { display: flex; }
.modal-box {
  background: #161b22; border: 1px solid #21262d; border-radius: 16px;
  width: 100%; max-width: 720px; box-shadow: 0 24px 64px rgba(0,0,0,.7);
  animation: modalIn .2s ease; overflow: hidden; margin: auto;
}
@keyframes modalIn {
  from { opacity:0; transform:translateY(-14px) scale(.97); }
  to   { opacity:1; transform:translateY(0) scale(1); }
}
.modal-hdr {
  display:flex; align-items:center; justify-content:space-between;
  padding:18px 22px; border-bottom:1px solid #21262d; position:sticky; top:0; z-index:2;
}
.modal-hdr.add  { background:linear-gradient(135deg,rgba(0,255,136,.1),#161b22); }
.modal-hdr.edit { background:linear-gradient(135deg,rgba(245,158,11,.1),#161b22); }
.modal-hdr-title { display:flex; align-items:center; gap:10px; font-size:16px; font-weight:700; color:#e6edf3; }
.hdr-icon { width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:14px; }
.hdr-icon.add  { background:rgba(0,255,136,.15); color:#00ff88; }
.hdr-icon.edit { background:rgba(245,158,11,.15); color:#fbbf24; }
.modal-close { background:none; border:none; color:#4b5563; font-size:20px; cursor:pointer; padding:4px 6px; border-radius:6px; line-height:1; transition:background .15s,color .15s; }
.modal-close:hover { background:rgba(255,255,255,.06); color:#e6edf3; }
.modal-bdy { padding:22px; }
.modal-ftr { padding:14px 22px; border-top:1px solid #21262d; display:flex; justify-content:flex-end; gap:10px; }

.form-row { display:grid; gap:16px; }
.form-row.col-2 { grid-template-columns:1fr 1fr; }
@media(max-width:580px) { .form-row.col-2 { grid-template-columns:1fr; } }

input[type="file"] { background:#0d1117; border:1px solid #21262d; border-radius:8px; color:#8b949e; padding:8px 12px; font-size:13px; width:100%; cursor:pointer; }
input[type="file"]::-webkit-file-upload-button { background:#1c2128; border:1px solid #21262d; border-radius:6px; color:#e6edf3; padding:5px 12px; cursor:pointer; font-size:12px; }
.img-preview { display:none; margin-bottom:10px; }
.img-preview img { height:90px; object-fit:cover; border-radius:8px; border:1px solid #21262d; }
.img-preview small { display:block; color:#4b5563; font-size:11px; margin-top:4px; }

.switch-wrap { display:flex; align-items:center; gap:10px; margin-top:4px; }
.switch { position:relative; width:42px; height:24px; flex-shrink:0; }
.switch input { opacity:0; width:0; height:0; }
.switch-slider { position:absolute; inset:0; background:#21262d; border-radius:24px; cursor:pointer; transition:background .2s; }
.switch-slider::before { content:''; position:absolute; height:18px; width:18px; left:3px; top:3px; background:#4b5563; border-radius:50%; transition:transform .2s,background .2s; }
.switch input:checked + .switch-slider { background:rgba(0,255,136,.2); }
.switch input:checked + .switch-slider::before { transform:translateX(18px); background:#00ff88; }
.switch-label { font-size:13px; color:#8b949e; }

.section-divider { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; color:#30363d; margin:20px 0 12px; display:flex; align-items:center; gap:8px; }
.section-divider::after { content:''; flex:1; height:1px; background:#21262d; }

/* ── Confirm ─────────────────────────────────────────────────────────────── */
.confirm-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.82); z-index:1100; align-items:center; justify-content:center; backdrop-filter:blur(4px); }
.confirm-overlay.open { display:flex; }
.confirm-box { background:#161b22; border:1px solid #21262d; border-radius:14px; padding:28px; max-width:360px; width:100%; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.8); animation:modalIn .18s ease; }
.confirm-icon  { font-size:40px; color:#ef4444; margin-bottom:14px; }
.confirm-title { font-size:16px; font-weight:700; color:#e6edf3; margin-bottom:8px; }
.confirm-msg   { font-size:13px; color:#4b5563; margin-bottom:22px; }
.confirm-btns  { display:flex; gap:10px; justify-content:center; }

/* ── Search bar ──────────────────────────────────────────────────────────── */
.search-bar {
  display:flex; gap:10px; flex-wrap:wrap;
  padding:14px 18px; border-bottom:1px solid #21262d; background:#1c2128;
  align-items:center;
}
.search-input-wrap { position:relative; flex:1; min-width:200px; }
.search-input-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#4b5563; font-size:13px; pointer-events:none; }
.search-input-wrap input {
  width:100%; background:#0d1117; border:1px solid #21262d; border-radius:8px;
  color:#e6edf3; font-size:13px; padding:9px 36px 9px 36px; outline:none;
  transition:border-color .2s, box-shadow .2s;
}
.search-input-wrap input:focus { border-color:#00ff88; box-shadow:0 0 0 3px rgba(0,255,136,.1); }
.search-input-wrap input::placeholder { color:#4b5563; }
.search-clear {
  position:absolute; right:10px; top:50%; transform:translateY(-50%);
  background:none; border:none; color:#4b5563; cursor:pointer; font-size:14px;
  padding:2px 4px; border-radius:4px; display:none; transition:color .15s;
}
.search-clear:hover { color:#e6edf3; }
.filter-select {
  background:#0d1117; border:1px solid #21262d; border-radius:8px;
  color:#e6edf3; font-size:13px; padding:9px 12px; outline:none;
  cursor:pointer; min-width:160px; transition:border-color .2s;
}
.filter-select:focus { border-color:#00ff88; }

/* ── Search meta ─────────────────────────────────────────────────────────── */
.search-meta {
  display:flex; align-items:center; gap:10px; flex-wrap:wrap;
  padding:9px 18px; border-bottom:1px solid #21262d;
  font-size:12px; color:#4b5563; background:#161b22; min-height:38px;
}
.meta-total { color:#8b949e; }
.meta-tag { display:inline-flex; align-items:center; gap:5px; background:rgba(0,255,136,.08); color:#00ff88; padding:2px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.meta-pages { margin-left:auto; }

/* ── Spinner overlay ─────────────────────────────────────────────────────── */
.table-wrap { position:relative; }
.table-spinner {
  display:none; position:absolute; inset:0; background:rgba(13,17,23,.6);
  align-items:center; justify-content:center; z-index:10; border-radius:0 0 12px 12px;
}
.table-spinner.show { display:flex; }
.spinner { width:28px; height:28px; border:3px solid #21262d; border-top-color:#00ff88; border-radius:50%; animation:spin .7s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }

/* ── Pagination ──────────────────────────────────────────────────────────── */
.pagination-wrap { display:flex; align-items:center; justify-content:space-between; padding:14px 18px; border-top:1px solid #21262d; background:#161b22; flex-wrap:wrap; gap:10px; }
.page-info { font-size:12px; color:#4b5563; }
.page-btns { display:flex; gap:4px; }
.page-btn { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; padding:0 8px; border-radius:8px; font-size:13px; font-weight:600; border:1px solid #21262d; background:#1c2128; color:#8b949e; cursor:pointer; transition:all .15s; }
.page-btn:hover:not(.disabled):not(.active) { background:#21262d; color:#e6edf3; }
.page-btn.active { background:rgba(0,255,136,.12); color:#00ff88; border-color:rgba(0,255,136,.3); }
.page-btn.disabled { opacity:.3; pointer-events:none; cursor:default; }
</style>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>">
    <i class="fas fa-<?= $msgType === 'success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
    <?= htmlspecialchars($msgText) ?>
    <button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;margin-left:auto;color:inherit;font-size:16px;">&times;</button>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">Products</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('addModal')">
      <i class="fas fa-plus"></i> Add Product
    </button>
  </div>

  <!-- Search bar -->
  <div class="search-bar">
    <div class="search-input-wrap">
      <i class="fas fa-magnifying-glass"></i>
      <input type="text" id="searchInput" placeholder="Search products…" autocomplete="off">
      <button class="search-clear" id="searchClear" onclick="clearSearch()" title="Clear">&times;</button>
    </div>
    <select id="catFilter" class="filter-select">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- Results meta -->
  <div class="search-meta" id="searchMeta">
    <span class="meta-total" id="metaTotal"><?= $total ?> product<?= $total != 1 ? 's' : '' ?></span>
    <span class="meta-pages" id="metaPages"></span>
  </div>

  <!-- Table -->
  <div class="card-body p-0">
    <div style="overflow-x:auto" class="table-wrap">
      <div class="table-spinner" id="tableSpinner"><div class="spinner"></div></div>
      <table class="table table-striped">
        <thead>
          <tr><th>#</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody id="tableBody">
          <tr><td colspan="9" style="text-align:center;color:#4b5563;padding:40px">
            <div class="spinner" style="margin:0 auto"></div>
          </td></tr>
        </tbody>
      </table>
    </div>
    <div id="paginationWrap"></div>
  </div>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="overlayClose(event,'addModal')">
  <div class="modal-box">
    <div class="modal-hdr add">
      <div class="modal-hdr-title"><div class="hdr-icon add"><i class="fas fa-plus"></i></div>Add Product</div>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="add">
      <div class="modal-bdy">
        <div class="section-divider">Category</div>
        <div class="form-row col-2">
          <div class="form-group">
            <label>Category *</label>
            <select name="category_id" id="addCatId" class="form-control" required onchange="filterSubcats('addSubCatId',this.value)">
              <option value="">Select category</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Subcategory</label>
            <select name="subcategory_id" id="addSubCatId" class="form-control">
              <option value="">None</option>
              <?php foreach ($subcats as $s): ?>
                <option value="<?= $s['id'] ?>" data-cat="<?= $s['category_id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="section-divider">Product Info</div>
        <div class="form-group">
          <label>Product Name *</label>
          <input type="text" name="name" class="form-control" placeholder="Enter product name" required>
        </div>
        <div class="form-row col-2">
          <div class="form-group">
            <label>Price (₹) *</label>
            <input type="number" name="price" class="form-control" step="0.01" min="0" placeholder="0.00" required>
          </div>
          <div class="form-group">
            <label>Stock</label>
            <input type="number" name="stock" class="form-control" min="0" value="0">
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" class="form-control" rows="3" placeholder="Product description..."></textarea>
        </div>
        <div class="section-divider">Image & Settings</div>
        <div class="form-row col-2">
          <div class="form-group">
            <label>Image</label>
            <div class="img-preview" id="addPrevWrap"><img id="addPrevImg" src=""></div>
            <input type="file" name="image" accept="image/*" onchange="previewImg(this,'addPrevImg','addPrevWrap')">
          </div>
          <div>
            <div class="form-group">
              <label>Status</label>
              <select name="status" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
            </div>
            <div class="form-group">
              <label>Featured Product</label>
              <div class="switch-wrap">
                <label class="switch"><input type="checkbox" name="is_featured" id="addFeatured" value="1"><span class="switch-slider"></span></label>
                <span class="switch-label">Show on home screen</span>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-ftr">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save Product</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal" onclick="overlayClose(event,'editModal')">
  <div class="modal-box">
    <div class="modal-hdr edit">
      <div class="modal-hdr-title"><div class="hdr-icon edit"><i class="fas fa-pen"></i></div>Edit Product</div>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-bdy">
        <div class="section-divider">Category</div>
        <div class="form-row col-2">
          <div class="form-group">
            <label>Category *</label>
            <select name="category_id" id="editCatId" class="form-control" required onchange="filterSubcats('editSubCatId',this.value)">
              <option value="">Select category</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Subcategory</label>
            <select name="subcategory_id" id="editSubCatId" class="form-control">
              <option value="">None</option>
              <?php foreach ($subcats as $s): ?>
                <option value="<?= $s['id'] ?>" data-cat="<?= $s['category_id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="section-divider">Product Info</div>
        <div class="form-group">
          <label>Product Name *</label>
          <input type="text" name="name" id="editName" class="form-control" placeholder="Enter product name" required>
        </div>
        <div class="form-row col-2">
          <div class="form-group">
            <label>Price (₹) *</label>
            <input type="number" name="price" id="editPrice" class="form-control" step="0.01" min="0" required>
          </div>
          <div class="form-group">
            <label>Stock</label>
            <input type="number" name="stock" id="editStock" class="form-control" min="0">
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" id="editDesc" class="form-control" rows="3"></textarea>
        </div>
        <div class="section-divider">Image & Settings</div>
        <div class="form-row col-2">
          <div class="form-group">
            <label>Image <span style="color:#4b5563;font-weight:400;text-transform:none">(leave blank to keep)</span></label>
            <div class="img-preview" id="editPrevWrap"><img id="editPrevImg" src=""><small>Current — upload new to replace</small></div>
            <input type="file" name="image" id="editImgFile" accept="image/*" onchange="previewImg(this,'editPrevImg','editPrevWrap')">
          </div>
          <div>
            <div class="form-group">
              <label>Status</label>
              <select name="status" id="editStatus" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
            </div>
            <div class="form-group">
              <label>Featured Product</label>
              <div class="switch-wrap">
                <label class="switch"><input type="checkbox" name="is_featured" id="editFeatured" value="1"><span class="switch-slider"></span></label>
                <span class="switch-label">Show on home screen</span>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-ftr">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-warning" style="color:#0d1117"><i class="fas fa-check"></i> Update Product</button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE CONFIRM -->
<div class="confirm-overlay" id="confirmOverlay" onclick="overlayClose(event,'confirmOverlay')">
  <div class="confirm-box">
    <div class="confirm-icon"><i class="fas fa-triangle-exclamation"></i></div>
    <div class="confirm-title">Delete Product?</div>
    <div class="confirm-msg" id="confirmMsg">This action cannot be undone.</div>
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
var prodBase   = '<?= UPLOAD_URL ?>products/';
var currentPage = 1;
var debounceTimer;

// ── AJAX search ───────────────────────────────────────────────────────────────
function loadPage(page) {
  currentPage = page || 1;
  var q   = document.getElementById('searchInput').value.trim();
  var cat = document.getElementById('catFilter').value;

  document.getElementById('tableSpinner').classList.add('show');

  var params = new URLSearchParams({ ajax: 1, q: q, cat: cat, page: currentPage });

  fetch('products.php?' + params)
    .then(function(r) { return r.json(); })
    .then(function(data) {
      document.getElementById('tableBody').innerHTML      = data.rows;
      document.getElementById('paginationWrap').innerHTML = data.pagination;
      updateMeta(data);
      document.getElementById('tableSpinner').classList.remove('show');
    })
    .catch(function() {
      document.getElementById('tableSpinner').classList.remove('show');
    });
}

function updateMeta(data) {
  var q   = document.getElementById('searchInput').value.trim();
  var cat = document.getElementById('catFilter').value;
  var catName = '';
  if (cat) {
    var opt = document.querySelector('#catFilter option[value="'+cat+'"]');
    if (opt) catName = opt.textContent;
  }

  var total = document.getElementById('metaTotal');
  total.textContent = data.total + ' product' + (data.total != 1 ? 's' : '');

  // tags
  var existing = document.querySelectorAll('.meta-tag');
  existing.forEach(function(e) { e.remove(); });

  if (q) {
    var tag = document.createElement('span');
    tag.className = 'meta-tag';
    tag.innerHTML = '"' + q + '" <span style="cursor:pointer;opacity:.7" onclick="clearSearch()">×</span>';
    total.after(tag);
  }
  if (catName) {
    var tag2 = document.createElement('span');
    tag2.className = 'meta-tag';
    tag2.innerHTML = catName + ' <span style="cursor:pointer;opacity:.7" onclick="clearCat()">×</span>';
    total.after(tag2);
  }

  var pages = document.getElementById('metaPages');
  pages.textContent = data.totalPages > 1 ? 'Page ' + data.page + ' of ' + data.totalPages : '';

  // clear button visibility
  document.getElementById('searchClear').style.display = q ? 'block' : 'none';
}

function clearSearch() {
  document.getElementById('searchInput').value = '';
  document.getElementById('searchClear').style.display = 'none';
  loadPage(1);
}
function clearCat() {
  document.getElementById('catFilter').value = '';
  loadPage(1);
}

document.getElementById('searchInput').addEventListener('input', function() {
  clearTimeout(debounceTimer);
  var val = this.value.trim();
  document.getElementById('searchClear').style.display = val ? 'block' : 'none';
  debounceTimer = setTimeout(function() { loadPage(1); }, 350);
});

document.getElementById('catFilter').addEventListener('change', function() {
  loadPage(1);
});

// ── Modal helpers ─────────────────────────────────────────────────────────────
function openModal(id)  { document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
function overlayClose(e, id) { if (e.target === document.getElementById(id)) closeModal(id); }

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') ['addModal','editModal','confirmOverlay'].forEach(closeModal);
});

function previewImg(input, imgId, wrapId) {
  if (input.files && input.files[0]) {
    var r = new FileReader();
    r.onload = function(e) { document.getElementById(imgId).src = e.target.result; document.getElementById(wrapId).style.display='block'; };
    r.readAsDataURL(input.files[0]);
  }
}

function filterSubcats(selectId, catId) {
  var sel  = document.getElementById(selectId);
  var opts = sel.querySelectorAll('option[data-cat]');
  opts.forEach(function(o) { o.style.display = (!catId || o.dataset.cat === catId) ? '' : 'none'; });
  sel.value = '';
}

function openEdit(p) {
  document.getElementById('editId').value       = p.id;
  document.getElementById('editName').value     = p.name;
  document.getElementById('editPrice').value    = p.price;
  document.getElementById('editStock').value    = p.stock;
  document.getElementById('editDesc').value     = p.description || '';
  document.getElementById('editStatus').value   = p.status;
  document.getElementById('editFeatured').checked = p.is_featured == 1;
  document.getElementById('editCatId').value    = p.category_id;
  filterSubcats('editSubCatId', String(p.category_id));
  document.getElementById('editSubCatId').value = p.subcategory_id || '';
  document.getElementById('editImgFile').value  = '';
  var wrap = document.getElementById('editPrevWrap');
  var img  = document.getElementById('editPrevImg');
  if (p.image) { img.src = prodBase + p.image; wrap.style.display='block'; }
  else          { wrap.style.display='none'; }
  openModal('editModal');
}

function confirmDelete(id, name) {
  document.getElementById('deleteId').value = id;
  document.getElementById('confirmMsg').textContent = 'Delete "' + name + '"? This cannot be undone.';
  openModal('confirmOverlay');
}

// ── Initial load ──────────────────────────────────────────────────────────────
loadPage(1);
</script>

<?php require_once 'layout_end.php'; ?>
