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

$orders   = $db->query("SELECT o.*, u.name as customer, u.phone as cust_phone FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC")->fetchAll();
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
$statuses = ['pending','confirmed','processing','completed','cancelled'];

$statusColor = [
  'pending'    => ['bg'=>'rgba(245,158,11,.12)', 'color'=>'#fbbf24'],
  'confirmed'  => ['bg'=>'rgba(59,130,246,.12)', 'color'=>'#60a5fa'],
  'processing' => ['bg'=>'rgba(168,85,247,.12)', 'color'=>'#c084fc'],
  'completed'  => ['bg'=>'rgba(0,255,136,.12)',  'color'=>'#00ff88'],
  'cancelled'  => ['bg'=>'rgba(239,68,68,.12)',  'color'=>'#f87171'],
];
?>

<style>
.modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.78); z-index: 1000;
  align-items: flex-start; justify-content: center;
  padding: 24px 16px; backdrop-filter: blur(4px);
  overflow-y: auto;
}
.modal-overlay.open { display: flex; }

.modal-box {
  background: #161b22; border: 1px solid #21262d;
  border-radius: 16px; width: 100%;
  box-shadow: 0 24px 64px rgba(0,0,0,.7);
  animation: modalIn .2s ease; overflow: hidden;
  margin: auto;
}
.modal-box.sm { max-width: 420px; }
.modal-box.lg { max-width: 680px; }

@keyframes modalIn {
  from { opacity: 0; transform: translateY(-14px) scale(.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

.modal-hdr {
  display: flex; align-items: center; justify-content: space-between;
  padding: 18px 22px; border-bottom: 1px solid #21262d;
}
.modal-hdr.view   { background: linear-gradient(135deg,rgba(59,130,246,.1),#161b22); }
.modal-hdr.edit   { background: linear-gradient(135deg,rgba(245,158,11,.1),#161b22); }

.modal-hdr-title { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; color: #e6edf3; }
.hdr-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; }
.hdr-icon.view { background: rgba(59,130,246,.15); color: #60a5fa; }
.hdr-icon.edit { background: rgba(245,158,11,.15); color: #fbbf24; }

.modal-close {
  background: none; border: none; color: #4b5563; font-size: 20px;
  cursor: pointer; padding: 4px 6px; border-radius: 6px; line-height: 1; transition: background .15s, color .15s;
}
.modal-close:hover { background: rgba(255,255,255,.06); color: #e6edf3; }

.modal-bdy { padding: 22px; }
.modal-ftr { padding: 14px 22px; border-top: 1px solid #21262d; display: flex; justify-content: flex-end; gap: 10px; }

/* order detail view */
.order-meta {
  display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
  background: #1c2128; border: 1px solid #21262d; border-radius: 10px;
  padding: 16px; margin-bottom: 20px;
}
.order-meta-item { }
.order-meta-label { font-size: 10px; font-weight: 700; text-transform: uppercase;
                    letter-spacing: .6px; color: #4b5563; margin-bottom: 4px; }
.order-meta-value { font-size: 14px; font-weight: 600; color: #e6edf3; }

.items-section-title {
  font-size: 11px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .6px; color: #4b5563; margin-bottom: 10px;
}

.items-table { width: 100%; border-collapse: collapse; }
.items-table th {
  background: #1c2128; color: #4b5563; font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .5px; padding: 8px 12px;
  border-bottom: 1px solid #21262d; text-align: left;
}
.items-table td { padding: 10px 12px; border-bottom: 1px solid #21262d; font-size: 13px; color: #e6edf3; }
.items-table tr:last-child td { border-bottom: none; }
.items-table tbody tr:hover { background: #1c2128; }
.items-table tfoot td { background: #1c2128; font-weight: 700; border-top: 1px solid #21262d; color: #00ff88; font-size: 14px; }

.status-pill {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;
}

/* status selector */
.status-options { display: flex; flex-direction: column; gap: 8px; }
.status-option {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 14px; border-radius: 8px; cursor: pointer;
  border: 1px solid #21262d; background: #1c2128;
  transition: border-color .15s;
}
.status-option input[type="radio"] { display: none; }
.status-option.selected { border-color: currentColor; }
.status-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.status-option-label { font-size: 13px; font-weight: 600; }

/* confirm */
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
    <span class="card-title">Orders</span>
    <span style="font-size:12px;color:#4b5563"><?= count($orders) ?> total</span>
  </div>
  <div class="card-body p-0">
    <div style="overflow-x:auto">
    <table class="table table-striped">
      <thead>
        <tr><th>#</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Date</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o):
        $sc = $statusColor[$o['status']] ?? ['bg'=>'rgba(100,100,100,.1)','color'=>'#8b949e'];
      ?>
        <tr>
          <td style="font-weight:600;color:#e6edf3">#<?= $o['id'] ?></td>
          <td style="font-weight:500"><?= htmlspecialchars($o['customer'] ?? 'Guest') ?></td>
          <td style="color:#8b949e"><?= htmlspecialchars($o['cust_phone'] ?? '—') ?></td>
          <td style="font-weight:700;color:#e6edf3">₹<?= number_format($o['total_amount'], 2) ?></td>
          <td>
            <span class="status-pill" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>">
              <span style="width:6px;height:6px;border-radius:50%;background:<?= $sc['color'] ?>;display:inline-block"></span>
              <?= ucfirst($o['status']) ?>
            </span>
          </td>
          <td style="color:#8b949e;font-size:12px"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></td>
          <td style="display:flex;gap:6px;align-items:center">
            <button class="btn btn-sm" style="background:rgba(59,130,246,.15);color:#60a5fa;border:1px solid rgba(59,130,246,.3)"
              onclick="viewOrder(<?= htmlspecialchars(json_encode($o)) ?>)">
              <i class="fas fa-eye"></i>
            </button>
            <button class="btn btn-sm btn-warning"
              onclick="openStatus(<?= $o['id'] ?>, '<?= $o['status'] ?>')">
              <i class="fas fa-pen"></i>
            </button>
            <button class="btn btn-sm btn-danger"
              onclick="confirmDelete(<?= $o['id'] ?>)">
              <i class="fas fa-trash"></i>
            </button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?>
        <tr><td colspan="7" style="text-align:center;color:#4b5563;padding:40px">No orders yet</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<!-- VIEW MODAL -->
<div class="modal-overlay" id="viewModal" onclick="overlayClose(event,'viewModal')">
  <div class="modal-box lg">
    <div class="modal-hdr view">
      <div class="modal-hdr-title">
        <div class="hdr-icon view"><i class="fas fa-receipt"></i></div>
        <span id="viewTitle">Order Details</span>
      </div>
      <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
    </div>
    <div class="modal-bdy">
      <div class="order-meta" id="viewMeta"></div>
      <div class="items-section-title">Order Items</div>
      <div style="overflow-x:auto">
        <table class="items-table">
          <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
          <tbody id="viewItems"></tbody>
          <tfoot><tr><td colspan="3" style="text-align:right;font-size:12px;font-weight:700;color:#4b5563;padding:10px 12px">TOTAL</td><td id="viewTotal"></td></tr></tfoot>
        </table>
      </div>
    </div>
    <div class="modal-ftr">
      <button class="btn btn-secondary" onclick="closeModal('viewModal')">Close</button>
    </div>
  </div>
</div>

<!-- STATUS MODAL -->
<div class="modal-overlay" id="statusModal" onclick="overlayClose(event,'statusModal')">
  <div class="modal-box sm">
    <div class="modal-hdr edit">
      <div class="modal-hdr-title">
        <div class="hdr-icon edit"><i class="fas fa-pen"></i></div>
        Update Order Status
      </div>
      <button class="modal-close" onclick="closeModal('statusModal')">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="update_status">
      <input type="hidden" name="id" id="statusOrderId">
      <div class="modal-bdy">
        <div class="status-options" id="statusOptions">
          <?php
          $statusMeta = [
            'pending'    => ['#fbbf24', 'fa-clock',        'Awaiting confirmation'],
            'confirmed'  => ['#60a5fa', 'fa-circle-check', 'Order confirmed'],
            'processing' => ['#c084fc', 'fa-gear',         'Being prepared'],
            'completed'  => ['#00ff88', 'fa-box',          'Delivered successfully'],
            'cancelled'  => ['#f87171', 'fa-xmark',        'Order cancelled'],
          ];
          foreach ($statuses as $s):
            [$color, $icon, $desc] = $statusMeta[$s];
          ?>
          <label class="status-option" data-status="<?= $s ?>" style="color:<?= $color ?>">
            <input type="radio" name="status" value="<?= $s ?>">
            <span class="status-dot" style="background:<?= $color ?>"></span>
            <div>
              <div class="status-option-label" style="color:<?= $color ?>"><?= ucfirst($s) ?></div>
              <div style="font-size:11px;color:#4b5563"><?= $desc ?></div>
            </div>
            <i class="fas <?= $icon ?>" style="margin-left:auto;font-size:13px"></i>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="modal-ftr">
        <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal')">Cancel</button>
        <button type="submit" class="btn btn-warning" style="color:#0d1117"><i class="fas fa-check"></i> Update</button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE CONFIRM -->
<div class="confirm-overlay" id="confirmOverlay" onclick="overlayClose(event,'confirmOverlay')">
  <div class="confirm-box">
    <div class="confirm-icon"><i class="fas fa-triangle-exclamation"></i></div>
    <div class="confirm-title">Delete Order?</div>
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
var statusColors = <?= json_encode($statusColor) ?>;

function openModal(id)  { document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
function overlayClose(e, id) { if (e.target === document.getElementById(id)) closeModal(id); }

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') ['viewModal','statusModal','confirmOverlay'].forEach(closeModal);
});

function viewOrder(o) {
  var sc = statusColors[o.status] || {bg:'rgba(100,100,100,.1)',color:'#8b949e'};
  document.getElementById('viewTitle').textContent = 'Order #' + o.id;

  document.getElementById('viewMeta').innerHTML =
    '<div class="order-meta-item"><div class="order-meta-label">Customer</div><div class="order-meta-value">' + (o.customer || 'Guest') + '</div></div>' +
    '<div class="order-meta-item"><div class="order-meta-label">Phone</div><div class="order-meta-value">' + (o.cust_phone || '—') + '</div></div>' +
    '<div class="order-meta-item"><div class="order-meta-label">Date</div><div class="order-meta-value" style="font-size:12px">' + o.created_at + '</div></div>' +
    '<div class="order-meta-item"><div class="order-meta-label">Status</div>' +
    '<div><span class="status-pill" style="background:' + sc.bg + ';color:' + sc.color + '">' +
    '<span style="width:6px;height:6px;border-radius:50%;background:' + sc.color + ';display:inline-block"></span>' +
    o.status.charAt(0).toUpperCase() + o.status.slice(1) + '</span></div></div>';

  var items = [];
  try { items = JSON.parse(o.items); } catch(e) { items = o.items || []; }

  var rows = '';
  if (Array.isArray(items) && items.length) {
    items.forEach(function(i) {
      rows += '<tr><td>' + (i.name||'—') + '</td><td style="text-align:center">' + (i.quantity||1) +
              '</td><td>₹' + parseFloat(i.price||0).toFixed(2) +
              '</td><td style="font-weight:600">₹' + parseFloat(i.subtotal||0).toFixed(2) + '</td></tr>';
    });
  } else {
    rows = '<tr><td colspan="4" style="text-align:center;color:#4b5563;padding:20px">No item details</td></tr>';
  }
  document.getElementById('viewItems').innerHTML = rows;
  document.getElementById('viewTotal').textContent = '₹' + parseFloat(o.total_amount).toFixed(2);

  openModal('viewModal');
}

function openStatus(id, current) {
  document.getElementById('statusOrderId').value = id;
  document.querySelectorAll('.status-option').forEach(function(el) {
    var s = el.dataset.status;
    el.classList.toggle('selected', s === current);
    el.querySelector('input').checked = (s === current);
  });
  openModal('statusModal');
}

document.querySelectorAll('.status-option').forEach(function(el) {
  el.addEventListener('click', function() {
    document.querySelectorAll('.status-option').forEach(function(e) { e.classList.remove('selected'); });
    el.classList.add('selected');
    el.querySelector('input').checked = true;
  });
});

function confirmDelete(id) {
  document.getElementById('deleteId').value = id;
  openModal('confirmOverlay');
}
</script>

<?php require_once 'layout_end.php'; ?>
