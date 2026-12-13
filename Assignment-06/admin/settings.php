<?php
require_once '../db.php';
require_admin();
$title = 'Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['save_settings'])) {
        $keys = ['site_name', 'site_tagline', 'theme_color', 'meta_title', 'meta_description', 'meta_keywords', 'contact_email'];
        $up = $pdo->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)");
        foreach ($keys as $k) {
            $val = trim($_POST[$k]);
            if ($k == 'theme_color' && !preg_match('/^#[0-9a-fA-F]{6}$/', $val)) $val = '#0d6efd';
            $up->execute([$k, $val]);
        }
        $up->execute(['show_featured', isset($_POST['show_featured']) ? '1' : '0']);
        flash('success', 'Settings saved.');
    }
    if (isset($_POST['save_currency'])) {
        $pdo->prepare("UPDATE currencies SET rate = ? WHERE code = ?")->execute([(float)$_POST['rate'], $_POST['code']]);
        flash('success', 'Currency rate updated.');
    }
    if (isset($_POST['change_pass'])) {
        $st = $pdo->prepare("SELECT password FROM admin WHERE id = ?");
        $st->execute([$_SESSION['admin_id']]);
        if (!password_verify($_POST['old'], $st->fetchColumn())) {
            flash('danger', 'Old password is wrong.');
        } elseif (strlen($_POST['new']) < 6) {
            flash('danger', 'New password must be at least 6 characters.');
        } else {
            $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            flash('success', 'Admin password changed.');
        }
    }
    redirect('settings.php');
}
$s = [];
foreach ($pdo->query("SELECT * FROM settings") as $r) $s[$r['skey']] = $r['svalue'];
$currencies = $pdo->query("SELECT * FROM currencies")->fetchAll();
include 'includes/header.php';
?>
<h3>Settings</h3>
<div class="row">
  <div class="col-md-7 mb-3">
    <form method="post" class="card card-body">
      <?= csrf_field() ?>
      <h5>Site &amp; SEO</h5>
      <label class="form-label">Site name</label><input type="text" name="site_name" class="form-control mb-2" value="<?= e(isset($s['site_name']) ? $s['site_name'] : '') ?>">
      <label class="form-label">Tagline</label><input type="text" name="site_tagline" class="form-control mb-2" value="<?= e(isset($s['site_tagline']) ? $s['site_tagline'] : '') ?>">
      <label class="form-label">Contact email (receives contact form mails)</label><input type="email" name="contact_email" class="form-control mb-2" value="<?= e(isset($s['contact_email']) ? $s['contact_email'] : '') ?>">
      <label class="form-label">Theme colour</label><input type="color" name="theme_color" class="form-control form-control-color mb-2" value="<?= e(isset($s['theme_color']) ? $s['theme_color'] : '#0d6efd') ?>">
      <label class="form-label">Meta title</label><input type="text" name="meta_title" class="form-control mb-2" value="<?= e(isset($s['meta_title']) ? $s['meta_title'] : '') ?>">
      <label class="form-label">Meta description</label><textarea name="meta_description" class="form-control mb-2" rows="2"><?= e(isset($s['meta_description']) ? $s['meta_description'] : '') ?></textarea>
      <label class="form-label">Meta keywords</label><input type="text" name="meta_keywords" class="form-control mb-2" value="<?= e(isset($s['meta_keywords']) ? $s['meta_keywords'] : '') ?>">
      <div class="form-check mb-3"><input type="checkbox" name="show_featured" id="sf" class="form-check-input" <?= !empty($s['show_featured']) ? 'checked' : '' ?>><label for="sf" class="form-check-label">Show "Featured products" section on homepage</label></div>
      <button name="save_settings" class="btn btn-primary">Save settings</button>
    </form>
  </div>
  <div class="col-md-5">
    <div class="card card-body mb-3">
      <h5>Currency rates</h5>
      <p class="small text-muted">Prices are stored in INR. Rate = how much of that currency equals 1 INR.</p>
      <?php foreach ($currencies as $c): ?>
        <form method="post" class="d-flex gap-2 mb-2 align-items-center">
          <?= csrf_field() ?><input type="hidden" name="code" value="<?= e($c['code']) ?>">
          <span style="width:50px"><?= e($c['code']) ?></span>
          <input type="number" step="0.0001" name="rate" value="<?= e($c['rate']) ?>" class="form-control form-control-sm" <?= $c['code'] == 'INR' ? 'readonly' : '' ?>>
          <?php if ($c['code'] != 'INR'): ?><button name="save_currency" class="btn btn-sm btn-outline-primary">Save</button><?php endif; ?>
        </form>
      <?php endforeach; ?>
    </div>
    <form method="post" class="card card-body">
      <?= csrf_field() ?>
      <h5>Change admin password</h5>
      <input type="password" name="old" class="form-control mb-2" placeholder="Old password" required>
      <input type="password" name="new" class="form-control mb-2" placeholder="New password" required>
      <button name="change_pass" class="btn btn-secondary">Change password</button>
    </form>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
