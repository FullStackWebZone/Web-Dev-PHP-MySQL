<?php
require_once '../db.php';
require_admin();
$title = 'Dashboard';

$sales = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'Cancelled'")->fetchColumn();
$orders_n = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$users_n = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$products_n = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$pending_v = $pdo->query("SELECT COUNT(*) FROM vendors WHERE status = 'pending'")->fetchColumn();
$pending_o = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();

$top = $pdo->query("SELECT p.name, SUM(oi.quantity) AS qty FROM order_items oi
                    JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
                    WHERE o.status != 'Cancelled' GROUP BY p.id ORDER BY qty DESC LIMIT 5")->fetchAll();

// sales for the last 6 months (for the chart)
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%b %Y') AS m, SUM(total_amount) AS t
                        FROM orders WHERE status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                        GROUP BY m ORDER BY MIN(created_at)")->fetchAll();

$recent = $pdo->query("SELECT o.*, u.name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 5")->fetchAll();
$low = $pdo->query("SELECT name, stock FROM products WHERE stock < 10 ORDER BY stock LIMIT 5")->fetchAll();

include 'includes/header.php';
?>
<h3>Dashboard</h3>
<div class="row mb-4">
  <?php
  $cards = [['Total sales', 'Rs. ' . number_format($sales, 2), 'primary'], ['Orders', $orders_n, 'success'], ['Customers', $users_n, 'info'], ['Products', $products_n, 'secondary']];
  foreach ($cards as $c): ?>
    <div class="col-6 col-md-3 mb-2"><div class="card text-bg-<?= $c[2] ?>"><div class="card-body"><div class="small"><?= $c[0] ?></div><div class="fs-4 fw-bold"><?= $c[1] ?></div></div></div></div>
  <?php endforeach; ?>
</div>
<?php if ($pending_v || $pending_o): ?>
  <div class="alert alert-warning">
    <?= $pending_o ?> pending order(s) <a href="orders.php">view</a> | <?= $pending_v ?> vendor(s) waiting for approval <a href="vendors.php">view</a>
  </div>
<?php endif; ?>

<div class="row">
  <div class="col-md-7 mb-3"><div class="card card-body"><h6>Sales - last 6 months</h6><canvas id="salesChart" height="130"></canvas></div></div>
  <div class="col-md-5 mb-3"><div class="card card-body"><h6>Top selling products</h6>
    <?php if (!$top) echo '<p class="text-muted small">No sales yet.</p>'; ?>
    <ol class="mb-0"><?php foreach ($top as $t): ?><li><?= e($t['name']) ?> <span class="badge bg-primary"><?= $t['qty'] ?> sold</span></li><?php endforeach; ?></ol>
  </div></div>
</div>
<div class="row">
  <div class="col-md-7 mb-3"><div class="card card-body"><h6>Recent orders</h6>
    <table class="table table-sm mb-0"><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th></tr>
    <?php foreach ($recent as $o): ?><tr><td><?= $o['id'] ?></td><td><?= e($o['name']) ?></td><td>Rs. <?= number_format($o['total_amount'], 2) ?></td><td><?= e($o['status']) ?></td></tr><?php endforeach; ?>
    </table></div></div>
  <div class="col-md-5 mb-3"><div class="card card-body"><h6>Low stock</h6>
    <?php if (!$low) echo '<p class="text-muted small mb-0">All products are well stocked.</p>'; ?>
    <?php foreach ($low as $l): ?><div><?= e($l['name']) ?> - <span class="text-danger"><?= $l['stock'] ?> left</span></div><?php endforeach; ?>
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('salesChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($monthly, 'm')) ?>,
    datasets: [{ label: 'Sales (Rs.)', data: <?= json_encode(array_map('floatval', array_column($monthly, 't'))) ?>, backgroundColor: '#0d6efd' }]
  }
});
</script>
<?php include 'includes/footer.php'; ?>
