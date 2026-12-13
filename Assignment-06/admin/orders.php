<?php
require_once '../db.php';
require_admin();
$title = 'Orders';
$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $oid = (int)$_POST['id'];
    $new = $_POST['status'];
    if (in_array($new, $statuses)) {
        $st = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $st->execute([$oid]);
        $o = $st->fetch();
        // if an order is cancelled by admin, return stock (only the first time)
        if ($o && $new == 'Cancelled' && $o['status'] != 'Cancelled') {
            $pdo->prepare("UPDATE products p JOIN order_items oi ON oi.product_id = p.id SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?")->execute([$oid]);
        }
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$new, $oid]);
        // Cash on delivery is paid when it's delivered
        if ($new == 'Delivered') {
            $pdo->prepare("UPDATE orders SET payment_status = 'Paid' WHERE id = ? AND payment_method = 'COD'")->execute([$oid]);
        }
        if ($o) {
            $u = $pdo->prepare("SELECT email FROM users WHERE id = ?");
            $u->execute([$o['user_id']]);
            send_mail($u->fetchColumn(), "Order #$oid is now $new", "Your order #$oid status has been updated to: $new");
        }
        flash('success', "Order #$oid marked as $new.");
    }
    redirect('orders.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$filter = isset($_GET['status']) && in_array($_GET['status'], $statuses) ? $_GET['status'] : '';
$sql = "SELECT o.*, u.name, u.email FROM orders o JOIN users u ON u.id = o.user_id";
$params = [];
if ($filter) { $sql .= " WHERE o.status = ?"; $params[] = $filter; }
$st = $pdo->prepare($sql . " ORDER BY o.id DESC");
$st->execute($params);
$orders = $st->fetchAll();

include 'includes/header.php';
?>
<h3>Orders</h3>
<div class="mb-3">
  <a href="orders.php" class="btn btn-sm <?= !$filter ? 'btn-dark' : 'btn-outline-dark' ?>">All</a>
  <?php foreach ($statuses as $s): ?><a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter == $s ? 'btn-dark' : 'btn-outline-dark' ?>"><?= $s ?></a> <?php endforeach; ?>
</div>
<?php foreach ($orders as $o):
  $it = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
  $it->execute([$o['id']]); ?>
  <div class="card mb-3"><div class="card-body">
    <div class="row">
      <div class="col-md-5">
        <strong>Order #<?= $o['id'] ?></strong> <small class="text-muted"><?= date('d M Y h:i A', strtotime($o['created_at'])) ?></small><br>
        <?= e($o['name']) ?> (<?= e($o['email']) ?>)<br>
        <small>Ship to: <?= e($o['ship_name']) ?>, <?= e($o['ship_phone']) ?><br><?= nl2br(e($o['ship_address'])) ?></small>
      </div>
      <div class="col-md-4">
        <ul class="small mb-1">
          <?php foreach ($it->fetchAll() as $i): ?><li><?= e($i['name']) ?><?= $i['variation'] ? ' (' . e($i['variation']) . ')' : '' ?> x <?= $i['quantity'] ?></li><?php endforeach; ?>
        </ul>
        <strong>Rs. <?= number_format($o['total_amount'], 2) ?></strong>
        <?php if ($o['coupon_code']): ?><small class="text-success">(coupon <?= e($o['coupon_code']) ?>)</small><?php endif; ?><br>
        <small><?= e($o['payment_method']) ?> - <?= e($o['payment_status']) ?></small>
      </div>
      <div class="col-md-3">
        <form method="post" class="d-flex gap-1">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
          <select name="status" class="form-select form-select-sm">
            <?php foreach ($statuses as $s): ?><option <?= $o['status'] == $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
          </select>
          <button class="btn btn-sm btn-primary">Save</button>
        </form>
      </div>
    </div>
  </div></div>
<?php endforeach; ?>
<?php if (!$orders) echo '<p class="text-muted">No orders found.</p>'; ?>
<?php include 'includes/footer.php'; ?>
