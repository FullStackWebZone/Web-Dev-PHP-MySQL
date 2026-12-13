<?php
require_once '../db.php';
$title = 'Orders';
$vendor = require_vendor();
$vid = $vendor['id'];
$allowed = ['Processing', 'Shipped', 'Delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $oid = (int)$_POST['id'];
    // only allow if this order really contains one of this vendor's products
    $st = $pdo->prepare("SELECT COUNT(*) FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? AND p.vendor_id = ?");
    $st->execute([$oid, $vid]);
    if ($st->fetchColumn() > 0 && in_array($_POST['status'], $allowed)) {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ? AND status != 'Cancelled'")->execute([$_POST['status'], $oid]);
        flash('success', "Order #$oid updated.");
    }
    redirect('orders.php');
}

$st = $pdo->prepare("SELECT DISTINCT o.*, u.name AS customer FROM orders o
                     JOIN order_items oi ON oi.order_id = o.id JOIN products p ON p.id = oi.product_id
                     JOIN users u ON u.id = o.user_id WHERE p.vendor_id = ? ORDER BY o.id DESC");
$st->execute([$vid]);
$orders = $st->fetchAll();
include 'includes/header.php';
?>
<h3>Orders for my products</h3>
<?php if (!$orders) echo '<p class="text-muted">No orders yet.</p>'; ?>
<?php foreach ($orders as $o):
  $it = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? AND p.vendor_id = ?");
  $it->execute([$o['id'], $vid]);
  $items = $it->fetchAll();
  $mine = 0; foreach ($items as $i) $mine += $i['price'] * $i['quantity']; ?>
  <div class="card mb-3"><div class="card-body"><div class="row">
    <div class="col-md-4">
      <strong>Order #<?= $o['id'] ?></strong> <span class="badge bg-secondary"><?= e($o['status']) ?></span><br>
      <small><?= date('d M Y', strtotime($o['created_at'])) ?> | <?= e($o['customer']) ?></small><br>
      <small>Ship to: <?= e($o['ship_name']) ?>, <?= e($o['ship_phone']) ?><br><?= nl2br(e($o['ship_address'])) ?></small>
    </div>
    <div class="col-md-5">
      <ul class="small mb-1"><?php foreach ($items as $i): ?><li><?= e($i['name']) ?><?= $i['variation'] ? ' (' . e($i['variation']) . ')' : '' ?> x <?= $i['quantity'] ?></li><?php endforeach; ?></ul>
      <strong>My share: Rs. <?= number_format($mine, 2) ?></strong>
    </div>
    <div class="col-md-3">
      <?php if ($o['status'] != 'Cancelled'): ?>
      <form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
        <select name="status" class="form-select form-select-sm"><?php foreach ($allowed as $s): ?><option <?= $o['status'] == $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
        <button class="btn btn-sm btn-success">Update</button>
      </form>
      <?php endif; ?>
    </div>
  </div></div></div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>
