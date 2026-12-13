<?php
require_once '../db.php';
require_admin();
$title = 'Vendors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $status = $_POST['status'];
    if (in_array($status, ['pending', 'approved', 'blocked'])) {
        $pdo->prepare("UPDATE vendors SET status = ? WHERE id = ?")->execute([$status, (int)$_POST['id']]);
        flash('success', 'Vendor status changed to ' . $status . '.');
    }
    redirect('vendors.php');
}
$vendors = $pdo->query("SELECT v.*, u.name AS owner, u.email,
    (SELECT COUNT(*) FROM products WHERE vendor_id = v.id) AS products,
    (SELECT COALESCE(SUM(oi.price * oi.quantity),0) FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id WHERE p.vendor_id = v.id AND o.status != 'Cancelled') AS sales
    FROM vendors v JOIN users u ON u.id = v.user_id ORDER BY v.id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Vendors</h3>
<div class="table-responsive"><table class="table table-bordered bg-white align-middle">
  <tr><th>ID</th><th>Shop</th><th>Owner</th><th>Email</th><th>Products</th><th>Sales</th><th>Status</th><th>Change</th></tr>
  <?php foreach ($vendors as $v): ?>
  <tr>
    <td><?= $v['id'] ?></td><td><?= e($v['name']) ?></td><td><?= e($v['owner']) ?></td><td><?= e($v['email']) ?></td>
    <td><?= $v['products'] ?></td><td>Rs. <?= number_format($v['sales'], 2) ?></td>
    <td><span class="badge bg-<?= $v['status'] == 'approved' ? 'success' : ($v['status'] == 'blocked' ? 'danger' : 'warning') ?>"><?= $v['status'] ?></span></td>
    <td>
      <form method="post" class="d-flex gap-1">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['id'] ?>">
        <select name="status" class="form-select form-select-sm">
          <?php foreach (['pending', 'approved', 'blocked'] as $s): ?><option <?= $v['status'] == $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary">Update</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include 'includes/footer.php'; ?>
