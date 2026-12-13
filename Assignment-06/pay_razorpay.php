<?php
// Step 1 of Razorpay: create a Razorpay order, then open the checkout popup
require_once 'db.php';
require_login();

$id = (int)$_GET['order'];
$st = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_status = 'Unpaid'");
$st->execute([$id, $_SESSION['user_id']]);
$o = $st->fetch();
if (!$o) redirect('profile.php');
if (gateway_demo_mode('Razorpay')) redirect("pay_demo.php?order=$id&gateway=Razorpay");

// call Razorpay REST API with cURL (amount is in paise)
$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['amount' => (int)round($o['total_amount'] * 100), 'currency' => 'INR', 'receipt' => 'order_' . $id]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$resp = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($resp['id'])) {
    flash('danger', 'Could not start Razorpay payment. Check your test keys in db.php. You can pay later from My account.');
    redirect('profile.php');
}
$page_title = 'Pay with Razorpay';
include 'includes/header.php';
?>
<div class="text-center py-5">
  <h4>Order #<?= $id ?> - pay <?= money($o['total_amount']) ?></h4>
  <button id="payBtn" class="btn btn-primary btn-lg">Pay now</button>
</div>
<form id="verifyForm" action="razorpay_verify.php" method="post">
  <input type="hidden" name="order" value="<?= $id ?>">
  <input type="hidden" name="razorpay_order_id" id="r_oid">
  <input type="hidden" name="razorpay_payment_id" id="r_pid">
  <input type="hidden" name="razorpay_signature" id="r_sig">
</form>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
var options = {
  key: "<?= RAZORPAY_KEY_ID ?>",
  amount: "<?= (int)round($o['total_amount'] * 100) ?>",
  currency: "INR",
  name: "<?= e(setting('site_name')) ?>",
  order_id: "<?= e($resp['id']) ?>",
  handler: function (r) {
    document.getElementById('r_oid').value = r.razorpay_order_id;
    document.getElementById('r_pid').value = r.razorpay_payment_id;
    document.getElementById('r_sig').value = r.razorpay_signature;
    document.getElementById('verifyForm').submit();
  }
};
document.getElementById('payBtn').onclick = function () { new Razorpay(options).open(); };
</script>
<?php include 'includes/footer.php'; ?>
