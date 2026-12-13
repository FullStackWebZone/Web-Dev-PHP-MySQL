<?php
require_once '../db.php';
$title = 'Vendor dashboard';
include 'includes/header.php';
$vid = $vendor['id'];

$q = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = ?");
$q->execute([$vid]);
$products_n = $q->fetchColumn();

$q = $pdo->prepare("SELECT COUNT(DISTINCT o.id) AS orders, COALESCE(SUM(oi.price * oi.quantity),0) AS sales, COALESCE(SUM(oi.quantity),0) AS units
                    FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
                    WHERE p.vendor_id = ? AND o.status != 'Cancelled'");
$q->execute([$vid]);
$stats = $q->fetch();

$q = $pdo->prepare("SELECT p.name, SUM(oi.quantity) AS qty FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
                    WHERE p.vendor_id = ? AND o.status != 'Cancelled' GROUP BY p.id ORDER BY qty DESC LIMIT 5");
$q->execute([$vid]);
$top = $q->fetchAll();

$q = $pdo->prepare("SELECT DATE_FORMAT(o.created_at, '%b %Y') AS m, SUM(oi.price * oi.quantity) AS t
                    FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
                    WHERE p.vendor_id = ? AND o.status != 'Cancelled' AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY m ORDER BY MIN(o.created_at)");
$q->execute([$vid]);
$monthly = $q->fetchAll();

$q = $pdo->prepare("SELECT name, stock FROM products WHERE vendor_id = ? AND stock < 10 ORDER BY stock LIMIT 5");
$q->execute([$vid]);
$low = $q->fetchAll();
?>
<h3>Dashboard</h3>
<div class="row mb-4">
  <?php foreach ([['My products', $products_n], ['Orders', $stats['orders']], ['Units sold', $stats['units']], ['Total sales', 'Rs. ' . number_format($stats['sales'], 2)]] as $c): ?>
    <div class="col-6 col-md-3 mb-2"><div class="card card-body"><small class="text-muted"><?= $c[0] ?></small><div class="fs-4 fw-bold"><?= $c[1] ?></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row">
  <div class="col-md-7 mb-3"><div class="card card-body"><h6>Monthly sales</h6><canvas id="c" height="130"></canvas></div></div>
  <div class="col-md-5 mb-3">
    <div class="card card-body mb-3"><h6>Best sellers</h6>
      <?php if (!$top) echo '<p class="text-muted small mb-0">No sales yet.</p>'; ?>
      <ol class="mb-0"><?php foreach ($top as $t): ?><li><?= e($t['name']) ?> (<?= $t['qty'] ?>)</li><?php endforeach; ?></ol></div>
    <div class="card card-body"><h6>Low stock</h6>
      <?php if (!$low) echo '<p class="text-muted small mb-0">Nothing running low.</p>'; ?>
      <?php foreach ($low as $l): ?><div><?= e($l['name']) ?> - <span class="text-danger"><?= $l['stock'] ?> left</span></div><?php endforeach; ?></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('c'), {
  type: 'line',
  data: { labels: <?= json_encode(array_column($monthly, 'm')) ?>,
    datasets: [{ label: 'Sales (Rs.)', data: <?= json_encode(array_map('floatval', array_column($monthly, 't'))) ?>, borderColor: '#2d6a4f', tension: .3 }] }
});
</script>
<?php include 'includes/footer.php'; ?>
