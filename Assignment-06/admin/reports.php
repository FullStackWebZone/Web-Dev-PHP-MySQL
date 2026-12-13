<?php
require_once '../db.php';
require_admin();
$title = 'Reports';

$from = isset($_GET['from']) && $_GET['from'] ? $_GET['from'] : date('Y-m-01');
$to = isset($_GET['to']) && $_GET['to'] ? $_GET['to'] : date('Y-m-d');

$st = $pdo->prepare("SELECT o.id, o.created_at, u.name, o.total_amount, o.discount, o.payment_method, o.payment_status, o.status
                     FROM orders o JOIN users u ON u.id = o.user_id
                     WHERE DATE(o.created_at) BETWEEN ? AND ? ORDER BY o.id");
$st->execute([$from, $to]);
$rows = $st->fetchAll();

// CSV export of the same report
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . $from . '_to_' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order ID', 'Date', 'Customer', 'Total', 'Discount', 'Payment', 'Payment status', 'Order status']);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

$revenue = 0; $count = 0; $disc = 0;
foreach ($rows as $r) {
    if ($r['status'] != 'Cancelled') { $revenue += $r['total_amount']; $disc += $r['discount']; $count++; }
}

$st = $pdo->prepare("SELECT c.name, SUM(oi.price * oi.quantity) AS total, SUM(oi.quantity) AS qty
                     FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
                     LEFT JOIN categories c ON c.id = p.category_id
                     WHERE o.status != 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ? GROUP BY c.id, c.name ORDER BY total DESC");
$st->execute([$from, $to]);
$by_cat = $st->fetchAll();

$st = $pdo->prepare("SELECT COALESCE(v.name, 'Bazaarly') AS vname, SUM(oi.price * oi.quantity) AS total
                     FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
                     LEFT JOIN vendors v ON v.id = p.vendor_id
                     WHERE o.status != 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ? GROUP BY v.id, v.name ORDER BY total DESC");
$st->execute([$from, $to]);
$by_vendor = $st->fetchAll();

include 'includes/header.php';
?>
<h3>Sales report</h3>
<form method="get" class="d-flex gap-2 mb-3 no-print align-items-center">
  From <input type="date" name="from" value="<?= e($from) ?>" class="form-control w-auto">
  To <input type="date" name="to" value="<?= e($to) ?>" class="form-control w-auto">
  <button class="btn btn-primary">Show</button>
  <a class="btn btn-outline-success" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&csv=1">Export CSV</a>
  <button type="button" class="btn btn-outline-dark" onclick="window.print()">Print / Save as PDF</button>
</form>

<div class="row mb-3">
  <div class="col-md-4"><div class="card card-body"><small>Revenue (<?= e($from) ?> to <?= e($to) ?>)</small><div class="fs-4">Rs. <?= number_format($revenue, 2) ?></div></div></div>
  <div class="col-md-4"><div class="card card-body"><small>Orders (not cancelled)</small><div class="fs-4"><?= $count ?></div></div></div>
  <div class="col-md-4"><div class="card card-body"><small>Discounts given</small><div class="fs-4">Rs. <?= number_format($disc, 2) ?></div></div></div>
</div>

<div class="row">
  <div class="col-md-6"><h6>Sales by category</h6>
    <table class="table table-sm bg-white"><tr><th>Category</th><th>Units</th><th>Amount</th></tr>
    <?php foreach ($by_cat as $c): ?><tr><td><?= e($c['name'] ? $c['name'] : 'Uncategorised') ?></td><td><?= $c['qty'] ?></td><td>Rs. <?= number_format($c['total'], 2) ?></td></tr><?php endforeach; ?></table></div>
  <div class="col-md-6"><h6>Sales by vendor</h6>
    <table class="table table-sm bg-white"><tr><th>Vendor</th><th>Amount</th></tr>
    <?php foreach ($by_vendor as $v): ?><tr><td><?= e($v['vname']) ?></td><td>Rs. <?= number_format($v['total'], 2) ?></td></tr><?php endforeach; ?></table></div>
</div>

<h6>All orders in this period</h6>
<table class="table table-sm table-bordered bg-white">
  <tr><th>#</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= $r['id'] ?></td><td><?= date('d M Y', strtotime($r['created_at'])) ?></td><td><?= e($r['name']) ?></td>
      <td>Rs. <?= number_format($r['total_amount'], 2) ?></td><td><?= e($r['payment_method']) ?> (<?= e($r['payment_status']) ?>)</td><td><?= e($r['status']) ?></td></tr>
  <?php endforeach; ?>
</table>
<?php include 'includes/footer.php'; ?>
