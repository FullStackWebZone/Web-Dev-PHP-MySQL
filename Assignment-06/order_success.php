<?php
require_once 'db.php';
require_login();
$id = (int)$_GET['id'];
$st = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$st->execute([$id, $_SESSION['user_id']]);
$o = $st->fetch();
if (!$o) redirect('index.php');
$page_title = 'Order placed';
include 'includes/header.php';
?>
<div class="text-center py-5">
  <h2 class="text-success">Thank you! Your order is placed.</h2>
  <p>Order number: <strong>#<?= $o['id'] ?></strong></p>
  <p>Payment: <?= e($o['payment_method']) ?> (<?= e($o['payment_status']) ?>) | Total: <?= money($o['total_amount']) ?></p>
  <a href="profile.php" class="btn btn-primary">View my orders</a>
  <a href="index.php" class="btn btn-outline-secondary">Keep shopping</a>
</div>
<?php include 'includes/footer.php'; ?>
