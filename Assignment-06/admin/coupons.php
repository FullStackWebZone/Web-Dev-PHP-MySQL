<?php
require_once '../db.php';
require_admin();
$title = 'Coupons';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['add'])) {
        $code = strtoupper(trim($_POST['code']));
        $type = $_POST['discount_type'] == 'fixed' ? 'fixed' : 'percent';
        $value = (float)$_POST['value'];
        $min = (float)$_POST['min_order'];
        $expiry = $_POST['expiry'];
        if ($code === '' || $value <= 0 || !$expiry) {
            flash('danger', 'Please fill code, value and expiry date.');
        } elseif ($type == 'percent' && $value > 100) {
            flash('danger', 'Percentage cannot be more than 100.');
        } else {
            try {
                $pdo->prepare("INSERT INTO coupons (code, discount_type, value, min_order, expiry) VALUES (?,?,?,?,?)")->execute([$code, $type, $value, $min, $expiry]);
                flash('success', 'Coupon created.');
            } catch (PDOException $ex) {
                flash('danger', 'This coupon code already exists.');
            }
        }
    }
    if (isset($_POST['toggle'])) {
        $pdo->prepare("UPDATE coupons SET status = 1 - status WHERE id = ?")->execute([(int)$_POST['id']]);
    }
    if (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('success', 'Coupon deleted.');
    }
    redirect('coupons.php');
}
$coupons = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM orders WHERE coupon_code = c.code) AS used FROM coupons c ORDER BY id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Coupons &amp; discounts</h3>
<form method="post" class="card card-body mb-4">
  <?= csrf_field() ?>
  <div class="row g-2">
    <div class="col-md-2"><input type="text" name="code" class="form-control" placeholder="CODE" required></div>
    <div class="col-md-2"><select name="discount_type" class="form-select"><option value="percent">Percent (%)</option><option value="fixed">Fixed amount</option></select></div>
    <div class="col-md-2"><input type="number" step="0.01" name="value" class="form-control" placeholder="Value" required></div>
    <div class="col-md-2"><input type="number" step="0.01" name="min_order" class="form-control" placeholder="Min order" value="0"></div>
    <div class="col-md-2"><input type="date" name="expiry" class="form-control" required></div>
    <div class="col-md-2"><button name="add" class="btn btn-primary w-100">Create</button></div>
  </div>
</form>
<table class="table table-bordered bg-white align-middle">
  <tr><th>Code</th><th>Discount</th><th>Min order</th><th>Expiry</th><th>Used</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($coupons as $c): $expired = $c['expiry'] < date('Y-m-d'); ?>
  <tr>
    <td><strong><?= e($c['code']) ?></strong></td>
    <td><?= $c['discount_type'] == 'percent' ? $c['value'] . '%' : 'Rs. ' . $c['value'] ?></td>
    <td>Rs. <?= $c['min_order'] ?></td>
    <td><?= $c['expiry'] ?> <?= $expired ? '<span class="badge bg-danger">expired</span>' : '' ?></td>
    <td><?= $c['used'] ?></td>
    <td><?= $c['status'] ? 'Active' : 'Disabled' ?></td>
    <td>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
        <button name="toggle" class="btn btn-sm btn-outline-secondary"><?= $c['status'] ? 'Disable' : 'Enable' ?></button>
        <button name="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete coupon?')">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include 'includes/footer.php'; ?>
