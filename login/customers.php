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

<style>
.modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.78); z-index: 1000;
  align-items: center; justify-content: center;
  padding: 16px; backdrop-filter: blur(4px);
}
.modal-overlay.open { display: flex; }

.modal-box {
  background: #161b22; border: 1px solid #21262d;
  border-radius: 16px; width: 100%; max-width: 460px;
  box-shadow: 0 24px 64px rgba(0,0,0,.7);
  animation: modalIn .2s ease; overflow: hidden;
}
@keyframes modalIn {
  from { opacity: 0; transform: translateY(-14px) scale(.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

.modal-hdr {
  display: flex; align-items: center; justify-content: space-between;
  padding: 18px 22px; border-bottom: 1px solid #21262d;
}
.modal-hdr.add  { background: linear-gradient(135deg,rgba(0,255,136,.1),#161b22); }
.modal-hdr.edit { background: linear-gradient(135deg,rgba(245,158,11,.1),#161b22); }

.modal-hdr-title { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; color: #e6edf3; }
.hdr-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; }
.hdr-icon.add  { background: rgba(0,255,136,.15); color: #00ff88; }
.hdr-icon.edit { background: rgba(245,158,11,.15); color: #fbbf24; }

.modal-close {
  background: none; border: none; color: #4b5563; font-size: 20px;
  cursor: pointer; padding: 4px 6px; border-radius: 6px; line-height: 1; transition: background .15s, color .15s;
}
.modal-close:hover { background: rgba(255,255,255,.06); color: #e6edf3; }

.modal-bdy { padding: 22px; }
.modal-ftr { padding: 14px 22px; border-top: 1px solid #21262d; display: flex; justify-content: flex-end; gap: 10px; }

.input-icon-wrap { position: relative; }
.input-icon-wrap i {
  position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
  color: #4b5563; font-size: 13px; pointer-events: none;
}
.input-icon-wrap .form-control { padding-left: 36px; }

.pass-hint {
  font-size: 11px; color: #4b5563; margin-top: 5px;
  display: flex; align-items: center; gap: 5px;
}

/* avatar initials */
.avatar {
  width: 36px; height: 36px; border-radius: 50%;
  background: linear-gradient(135deg,#1c2128,#21262d);
  border: 1px solid #21262d;
  display: flex; align-items: center; justify-content: center;
  font-size: 13px; font-weight: 700; color: #8b949e;
  flex-shrink: 0; text-transform: uppercase;
}

.confirm-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.82); z-index: 1100;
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

<div class="card">
  <div class="card-header">
    <span class="card-title">Customers</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('addModal')">
      <i class="fas fa-plus"></i> Add Customer
    </button>
  </div>
  <div class="card-body p-0">
    <div style="overflow-x:auto">
    <table class="table table-striped">
      <thead>
        <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td style="color:#4b5563"><?= $c['id'] ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <div class="avatar"><?= mb_substr($c['name'], 0, 2) ?></div>
              <span style="font-weight:500"><?= htmlspecialchars($c['name']) ?></span>
            </div>
          </td>
          <td style="color:#8b949e"><?= htmlspecialchars($c['email']) ?></td>
          <td style="color:#8b949e"><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
          <td>
            <?php if ($c['order_count'] > 0): ?>
              <span style="background:rgba(59,130,246,.12);color:#60a5fa;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600">
                <?= $c['order_count'] ?> order<?= $c['order_count'] != 1 ? 's' : '' ?>
              </span>
            <?php else: ?>
              <span style="color:#30363d;font-size:12px">—</span>
            <?php endif; ?>
          </td>
          <td style="color:#4b5563;font-size:12px"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
          <td style="display:flex;gap:6px;align-items:center">
            <button class="btn btn-sm btn-warning"
              onclick="openEdit(<?= htmlspecialchars(json_encode($c)) ?>)">
              <i class="fas fa-pen"></i>
            </button>
            <button class="btn btn-sm btn-danger"
              onclick="confirmDelete(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['name'])) ?>')">
              <i class="fas fa-trash"></i>
            </button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$customers): ?>
        <tr><td colspan="7" style="text-align:center;color:#4b5563;padding:40px">No customers yet</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="overlayClose(event,'addModal')">
  <div class="modal-box">
    <div class="modal-hdr add">
      <div class="modal-hdr-title">
        <div class="hdr-icon add"><i class="fas fa-user-plus"></i></div>
        Add Customer
      </div>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="add">
      <div class="modal-bdy">
        <div class="form-group">
          <label>Name *</label>
          <div class="input-icon-wrap">
            <i class="fas fa-user"></i>
            <input type="text" name="name" class="form-control" placeholder="Full name" required>
          </div>
        </div>
        <div class="form-group">
          <label>Email *</label>
          <div class="input-icon-wrap">
            <i class="fas fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="email@example.com" required>
          </div>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <div class="input-icon-wrap">
            <i class="fas fa-phone"></i>
            <input type="text" name="phone" class="form-control" placeholder="+91 00000 00000">
          </div>
        </div>
        <div class="form-group">
          <label>Password</label>
          <div class="input-icon-wrap">
            <i class="fas fa-lock"></i>
            <input type="password" name="password" class="form-control" placeholder="Leave blank for default">
          </div>
          <div class="pass-hint"><i class="fas fa-circle-info"></i> Default: <code style="background:#1c2128;padding:1px 6px;border-radius:4px;color:#00ff88">password123</code></div>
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
        <div class="hdr-icon edit"><i class="fas fa-user-pen"></i></div>
        <span id="editTitle">Edit Customer</span>
      </div>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-bdy">
        <div class="form-group">
          <label>Name *</label>
          <div class="input-icon-wrap">
            <i class="fas fa-user"></i>
            <input type="text" name="name" id="editName" class="form-control" placeholder="Full name" required>
          </div>
        </div>
        <div class="form-group">
          <label>Email *</label>
          <div class="input-icon-wrap">
            <i class="fas fa-envelope"></i>
            <input type="email" name="email" id="editEmail" class="form-control" required>
          </div>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <div class="input-icon-wrap">
            <i class="fas fa-phone"></i>
            <input type="text" name="phone" id="editPhone" class="form-control" placeholder="+91 00000 00000">
          </div>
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
    <div class="confirm-title">Delete Customer?</div>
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
function openModal(id)  { document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
function overlayClose(e, id) { if (e.target === document.getElementById(id)) closeModal(id); }

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') ['addModal','editModal','confirmOverlay'].forEach(closeModal);
});

function openEdit(c) {
  document.getElementById('editId').value    = c.id;
  document.getElementById('editName').value  = c.name;
  document.getElementById('editEmail').value = c.email;
  document.getElementById('editPhone').value = c.phone || '';
  document.getElementById('editTitle').textContent = 'Edit — ' + c.name;
  openModal('editModal');
}

function confirmDelete(id, name) {
  document.getElementById('deleteId').value = id;
  document.getElementById('confirmMsg').textContent = 'Delete "' + name + '"? Their orders will remain but account will be removed.';
  openModal('confirmOverlay');
}
</script>

<?php require_once 'layout_end.php'; ?>
