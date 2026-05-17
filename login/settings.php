<?php
require_once 'layout.php';
$db  = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['new_password'])) {
        // Password change form
        $np = $_POST['new_password'];
        if (strlen($np) >= 6) {
            $hash = password_hash($np, PASSWORD_DEFAULT);
            $db->prepare("UPDATE admins SET password=? WHERE id=?")->execute([$hash, $_SESSION['admin_id']]);
            $msg = 'success:Password updated';
        } else {
            $msg = 'error:Min 6 characters';
        }
    } else {
        $fields = ['app_name', 'timezone', 'whatsapp', 'currency'];
        $stmt   = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                $stmt->execute([$f, trim($_POST[$f])]);
            }
        }
        if (!empty($_FILES['logo']['name'])) {
            $ext  = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $logo = 'logo.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_PATH . $logo);
            $stmt->execute(['logo', $logo]);
        }
        $msg = 'success:Settings saved';
    }
}

$rows = $db->query("SELECT key, value FROM settings")->fetchAll();
$s    = [];
foreach ($rows as $r) $s[$r['key']] = $r['value'];
$timezones = ['Asia/Kuala_Lumpur','Asia/Kolkata','Asia/Singapore','Asia/Jakarta','Asia/Manila','Asia/Dubai','Asia/Bangkok','UTC'];
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($msgText) ?></div>
<?php endif; ?>

<div class="row">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header"><h3 class="card-title">App Settings</h3></div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
          <div class="form-group">
            <label>App Name</label>
            <input type="text" name="app_name" class="form-control" value="<?= htmlspecialchars($s['app_name'] ?? 'Homebase') ?>">
          </div>
          <div class="form-group">
            <label>Logo</label><br>
            <?php if (!empty($s['logo'])): ?>
              <img src="<?= UPLOAD_URL ?><?= htmlspecialchars($s['logo']) ?>" height="60" class="mb-2 d-block" style="object-fit:contain">
            <?php endif; ?>
            <input type="file" name="logo" class="form-control-file" accept="image/*">
          </div>
          <div class="form-group">
            <label>WhatsApp Number (include country code, no +)</label>
            <input type="text" name="whatsapp" class="form-control" value="<?= htmlspecialchars($s['whatsapp'] ?? '') ?>" placeholder="60123456789">
          </div>
          <div class="form-group">
            <label>Currency Symbol</label>
            <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($s['currency'] ?? 'RM') ?>">
          </div>
          <div class="form-group">
            <label>Timezone</label>
            <select name="timezone" class="form-control">
              <?php foreach ($timezones as $tz): ?>
                <option value="<?= $tz ?>" <?= ($s['timezone'] ?? '') === $tz ? 'selected' : '' ?>><?= $tz ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Change Admin Password</h3></div>
      <div class="card-body">
        <form method="POST">
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
          </div>
          <button type="submit" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once 'layout_end.php'; ?>
