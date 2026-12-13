<?php
// pay_demo.php - simulated payment page, used ONLY while the real gateway keys in db.php are not set.
// It imitates a Razorpay-style popup / Stripe-style checkout so the whole flow can be demoed offline.
require_once 'db.php';
require_login();

$id = (int)$_GET['order'];
$gateway = isset($_GET['gateway']) && $_GET['gateway'] === 'Stripe' ? 'Stripe' : 'Razorpay';

// safety: with real keys set this page must not be usable
if (!gateway_demo_mode($gateway)) redirect('profile.php');

$st = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_status = 'Unpaid'");
$st->execute([$id, $_SESSION['user_id']]);
$o = $st->fetch();
if (!$o) redirect('profile.php');

$it = $pdo->prepare("SELECT oi.quantity, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
$it->execute([$id]);
$items = $it->fetchAll();
$amount = number_format($o['total_amount'], 2);   // gateways charge in INR

// decides if the fake payment succeeds. returns an error text, or '' for success
function demo_check($post) {
    $method = isset($post['method']) ? $post['method'] : 'card';

    if ($method === 'card') {
        $num = preg_replace('/\D/', '', $post['card']);
        if (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*([0-9]{2})$#', trim($post['exp']), $m)) return 'Enter the expiry as MM/YY.';
        if ((2000 + (int)$m[2]) * 100 + (int)$m[1] < (int)date('Y') * 100 + (int)date('n')) return 'This card has expired.';
        if (!preg_match('/^[0-9]{3,4}$/', $post['cvc'])) return 'Enter a valid CVC.';
        if (in_array($num, ['4242424242424242', '4111111111111111', '5555555555554444'])) return '';
        if ($num === '4000000000000002') return 'Your card was declined by the bank (test card).';
        return 'Invalid test card. Use 4242 4242 4242 4242.';
    }
    if ($method === 'upi') {
        $upi = strtolower(trim($post['upi']));
        if ($upi === 'success@razorpay') return '';
        if ($upi === 'failure@razorpay') return 'Payment failed. The UPI request was rejected (test).';
        return 'For this demo use success@razorpay (or failure@razorpay to test a failure).';
    }
    // netbanking / wallet: the person picks the test outcome on the page
    if (isset($post['outcome']) && $post['outcome'] === 'success') return '';
    return 'Payment failed at the bank page (test).';
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $error = demo_check($_POST);
    if ($error === '') {
        $ref = 'DEMO-' . strtoupper(substr($gateway, 0, 3)) . '-' . rand(100000, 999999);
        $pdo->prepare("UPDATE orders SET payment_status = 'Paid', payment_ref = ? WHERE id = ? AND user_id = ?")->execute([$ref, $id, $_SESSION['user_id']]);
        send_mail($_SESSION['user_email'], "Payment received for order #$id", "We received your $gateway (demo) payment for order #$id. Ref: $ref");
        redirect("order_success.php?id=$id");
    }
}
$method_now = isset($_POST['method']) ? $_POST['method'] : 'card';
$is_rzp = ($gateway === 'Razorpay');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($gateway) ?> test payment</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: <?= $is_rzp ? '#3a4b6b' : '#f6f9fc' ?>; color: #1e293b; min-height: 100vh; }
  .demo-bar { background: #fff3cd; color: #664d03; text-align: center; font-size: 13px; padding: 6px 10px; }
  .wrap { display: flex; justify-content: center; padding: 28px 12px; }
  input, select { width: 100%; padding: 11px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 15px; margin-top: 4px; }
  input:focus, select:focus { outline: 2px solid <?= $is_rzp ? '#3395ff' : '#635bff' ?>; border-color: transparent; }
  label { font-size: 13px; color: #475569; display: block; margin-top: 12px; }
  .btn { width: 100%; border: 0; border-radius: 6px; color: #fff; font-size: 16px; padding: 13px; margin-top: 18px; cursor: pointer; background: <?= $is_rzp ? '#2b6cf6' : '#635bff' ?>; }
  .btn:hover { filter: brightness(.93); }
  .err { background: #fee2e2; color: #991b1b; border-radius: 6px; padding: 10px 12px; font-size: 14px; margin-top: 12px; }
  .hint { font-size: 12px; color: #64748b; margin-top: 6px; }
  .row { display: flex; gap: 10px; } .row > div { flex: 1; }
  .brand { float: right; font-size: 12px; font-weight: 700; color: #64748b; margin-top: -26px; }
  #overlay { display: none; position: fixed; inset: 0; background: rgba(255,255,255,.93); z-index: 50; text-align: center; padding-top: 22vh; }
  .spin { width: 46px; height: 46px; border: 5px solid #e2e8f0; border-top-color: <?= $is_rzp ? '#2b6cf6' : '#635bff' ?>; border-radius: 50%; margin: 0 auto 16px; animation: sp 0.8s linear infinite; }
  @keyframes sp { to { transform: rotate(360deg); } }
<?php if ($is_rzp): ?>
  .modal { background: #fff; width: 760px; max-width: 100%; border-radius: 10px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,.35); }
  .m-head { background: #2b3a67; color: #fff; padding: 16px 22px; display: flex; justify-content: space-between; align-items: center; }
  .m-head h3 { margin: 0; font-size: 18px; } .m-head small { opacity: .8; }
  .m-amt { font-size: 20px; font-weight: 600; }
  .m-body { display: flex; min-height: 330px; }
  .tabs { width: 210px; background: #f1f5f9; border-right: 1px solid #e2e8f0; }
  .tab { padding: 15px 18px; cursor: pointer; font-size: 15px; border-left: 4px solid transparent; }
  .tab.active { background: #fff; border-left-color: #2b6cf6; font-weight: 600; }
  .panel { display: none; flex: 1; padding: 18px 24px 24px; } .panel.active { display: block; }
  @media (max-width: 640px) { .m-body { flex-direction: column; } .tabs { width: 100%; display: flex; } .tab { flex: 1; text-align: center; padding: 11px 4px; font-size: 13px; border-left: 0; border-bottom: 3px solid transparent; } .tab.active { border-bottom-color: #2b6cf6; } }
<?php else: ?>
  .stripe { display: flex; width: 900px; max-width: 100%; background: #fff; border-radius: 10px; box-shadow: 0 8px 30px rgba(50,50,93,.15); overflow: hidden; }
  .s-left { flex: 1; background: #f6f9fc; padding: 34px 32px; border-right: 1px solid #e6ebf1; }
  .s-right { flex: 1; padding: 34px 32px; }
  .s-total { font-size: 34px; font-weight: 700; margin: 6px 0 18px; }
  .s-item { display: flex; justify-content: space-between; font-size: 14px; padding: 8px 0; border-bottom: 1px solid #e6ebf1; }
  @media (max-width: 700px) { .stripe { flex-direction: column; } .s-left { border-right: 0; border-bottom: 1px solid #e6ebf1; } }
<?php endif; ?>
</style></head>
<body>
<div class="demo-bar"><strong>Demo mode:</strong> real <?= e($gateway) ?> keys are not set in db.php, so this is a simulated test payment. No money moves.</div>
<div id="overlay"><div class="spin"></div><strong>Processing payment...</strong><div class="hint">Please do not refresh or press back</div></div>
<div class="wrap">

<form method="post" id="payform" autocomplete="off" style="display:contents">
<?= csrf_field() ?>
<input type="hidden" name="method" id="method" value="<?= e($method_now) ?>">

<?php if ($is_rzp): ?>
<!-- ================= Razorpay style popup ================= -->
<div class="modal">
  <div class="m-head">
    <div><h3><?= e(setting('site_name')) ?></h3><small>Order #<?= $id ?> &middot; Test mode</small></div>
    <div class="m-amt">&#8377;<?= $amount ?></div>
  </div>
  <div class="m-body">
    <div class="tabs">
      <div class="tab" data-m="card">Cards</div>
      <div class="tab" data-m="upi">UPI</div>
      <div class="tab" data-m="netbanking">Netbanking</div>
      <div class="tab" data-m="wallet">Wallet</div>
    </div>
    <div style="flex:1">
      <?php if ($error): ?><div class="err" style="margin:14px 24px 0"><?= e($error) ?></div><?php endif; ?>

      <div class="panel" data-p="card">
        <label>Card number</label><input type="text" name="card" id="card" value="4242 4242 4242 4242" maxlength="19" inputmode="numeric">
        <div class="hint" id="brand">Visa</div>
        <div class="row"><div><label>Expiry (MM/YY)</label><input type="text" name="exp" value="12/34" maxlength="5"></div>
        <div><label>CVV</label><input type="password" name="cvc" value="123" maxlength="4"></div></div>
        <label>Name on card</label><input type="text" value="<?= e($_SESSION['user_name']) ?>">
        <div class="hint">Test cards: 4242 4242 4242 4242 (success), 4000 0000 0000 0002 (declined).</div>
      </div>

      <div class="panel" data-p="upi">
        <label>UPI ID</label><input type="text" name="upi" value="success@razorpay" placeholder="name@bank">
        <div class="hint">Use <b>success@razorpay</b> to pass, <b>failure@razorpay</b> to fail.</div>
      </div>

      <div class="panel" data-p="netbanking">
        <label>Choose your bank</label>
        <select name="bank"><option>State Bank of India</option><option>HDFC Bank</option><option>ICICI Bank</option><option>Axis Bank</option><option>Kotak Mahindra Bank</option></select>
        <label>Test result at the bank page</label>
        <select name="outcome"><option value="success">Success</option><option value="failure">Failure</option></select>
      </div>

      <div class="panel" data-p="wallet">
        <label>Choose a wallet</label>
        <select name="wallet"><option>Paytm</option><option>PhonePe</option><option>Amazon Pay</option><option>Mobikwik</option></select>
        <label>Test result</label>
        <select name="outcome_w"><option value="success">Success</option><option value="failure">Failure</option></select>
      </div>

      <div style="padding:0 24px 22px"><button type="button" class="btn" id="paybtn">Pay &#8377;<?= $amount ?></button>
        <div style="text-align:center;margin-top:10px"><a href="profile.php" style="font-size:13px;color:#64748b">Cancel and return to shop</a></div></div>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ================= Stripe style checkout ================= -->
<div class="stripe">
  <div class="s-left">
    <a href="profile.php" style="font-size:13px;color:#64748b;text-decoration:none">&larr; Back to <?= e(setting('site_name')) ?></a>
    <div style="margin-top:22px;color:#64748b;font-size:14px">Pay <?= e(setting('site_name')) ?></div>
    <div class="s-total">&#8377;<?= $amount ?></div>
    <?php foreach ($items as $i): ?><div class="s-item"><span><?= e($i['name']) ?> &times; <?= $i['quantity'] ?></span></div><?php endforeach; ?>
    <?php if ($o['discount'] > 0): ?><div class="s-item" style="color:#15803d"><span>Discount applied</span><span>- &#8377;<?= number_format($o['discount'], 2) ?></span></div><?php endif; ?>
    <div class="s-item" style="font-weight:700;border:0"><span>Total due</span><span>&#8377;<?= $amount ?></span></div>
    <div class="hint">Order #<?= $id ?> &middot; Test mode</div>
  </div>
  <div class="s-right">
    <h4 style="margin:0 0 4px;font-size:18px">Pay with card</h4>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <label>Email</label><input type="text" value="<?= e($_SESSION['user_email']) ?>" readonly style="background:#f8fafc">
    <label>Card information</label>
    <input type="text" name="card" id="card" value="4242 4242 4242 4242" maxlength="19" inputmode="numeric" style="border-radius:6px 6px 0 0;margin-top:4px">
    <div class="row" style="gap:0"><input type="text" name="exp" value="12/34" maxlength="5" style="border-radius:0 0 0 6px;margin-top:-1px"><input type="password" name="cvc" value="123" maxlength="4" style="border-radius:0 0 6px 0;margin-top:-1px;margin-left:-1px"></div>
    <div class="hint" id="brand">Visa</div>
    <label>Name on card</label><input type="text" value="<?= e($_SESSION['user_name']) ?>">
    <label>Country</label><select><option>India</option><option>United States</option></select>
    <button type="button" class="btn" id="paybtn">Pay &#8377;<?= $amount ?></button>
    <div class="hint" style="text-align:center">Test cards: 4242 4242 4242 4242 (success) &middot; 4000 0000 0000 0002 (declined)</div>
  </div>
</div>
<?php endif; ?>

</form>
</div>

<script>
var methodInput = document.getElementById('method');
var tabs = document.querySelectorAll('.tab');
var panels = document.querySelectorAll('.panel');

function showMethod(m) {
  methodInput.value = m;
  tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.m === m); });
  panels.forEach(function (p) { p.classList.toggle('active', p.dataset.p === m); });
}
tabs.forEach(function (t) { t.onclick = function () { showMethod(t.dataset.m); }; });
if (tabs.length) showMethod(methodInput.value);

// format the card number in groups of 4 and show the card brand
var card = document.getElementById('card');
card.addEventListener('input', function () {
  var d = card.value.replace(/\D/g, '').substring(0, 16);
  card.value = d.replace(/(.{4})/g, '$1 ').trim();
  var b = 'Card';
  if (d[0] === '4') b = 'Visa'; else if (d[0] === '5') b = 'Mastercard'; else if (d.substring(0, 2) === '60' || d.substring(0, 2) === '65') b = 'RuPay';
  document.getElementById('brand').textContent = b;
});

// wallet uses its own outcome select - copy it into the field the server reads
document.getElementById('paybtn').onclick = function () {
  if (methodInput.value === 'wallet') {
    var w = document.querySelector('[name=outcome_w]');
    var hidden = document.createElement('input');
    hidden.type = 'hidden'; hidden.name = 'outcome'; hidden.value = w.value;
    document.getElementById('payform').appendChild(hidden);
  }
  document.getElementById('overlay').style.display = 'block';
  setTimeout(function () { document.getElementById('payform').submit(); }, 1800);   // fake processing delay
};
</script>
</body></html>
