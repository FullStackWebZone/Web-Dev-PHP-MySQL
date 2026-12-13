<?php
require_once 'db.php';
require_login();

$items = cart_items();
if (!$items) {
    flash('info', 'Your cart is empty.');
    redirect('cart.php');
}
$total = cart_total();
$discount = 0;
$coupon = null;
if (!empty($_SESSION['coupon'])) {
    list($discount, $err) = apply_coupon($_SESSION['coupon'], $total);
    if ($err) { $discount = 0; unset($_SESSION['coupon']); } else { $coupon = $_SESSION['coupon']; }
}
$payable = $total - $discount;

$errors = [];
$name = $_SESSION['user_name'];
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $method = $_POST['payment_method'];

    if (strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'Phone number must be 10 digits.';
    if (strlen($address) < 10) $errors[] = 'Please enter a complete address.';
    if (!in_array($method, ['COD', 'Razorpay', 'Stripe'])) $errors[] = 'Choose a payment method.';

    // check stock again before placing the order
    foreach ($items as $i) {
        if ($i['qty'] > $i['product']['stock']) {
            $errors[] = $i['product']['name'] . ' has only ' . $i['product']['stock'] . ' left in stock.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare("INSERT INTO orders (user_id, total_amount, discount, coupon_code, payment_method, ship_name, ship_phone, ship_address)
                                  VALUES (?,?,?,?,?,?,?,?)");
            $ins->execute([$_SESSION['user_id'], $payable, $discount, $coupon, $method, $name, $phone, $address]);
            $order_id = $pdo->lastInsertId();

            $oi = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variation, quantity, price) VALUES (?,?,?,?,?)");
            $upd = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($items as $i) {
                $oi->execute([$order_id, $i['product']['id'], $i['variation'], $i['qty'], $i['product']['price']]);
                $upd->execute([$i['qty'], $i['product']['id']]);
            }
            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            die('Could not place order: ' . e($ex->getMessage()));
        }

        unset($_SESSION['cart'], $_SESSION['coupon']);

        if ($method === 'Razorpay') redirect("pay_razorpay.php?order=$order_id");
        if ($method === 'Stripe') redirect("pay_stripe.php?order=$order_id");

        // Cash on delivery - done
        send_mail($_SESSION['user_email'], "Order #$order_id placed", "Hi $name,\n\nThanks for your order #$order_id. Total: Rs. $payable (Cash on Delivery).\n\n- " . setting('site_name'));
        redirect("order_success.php?id=$order_id");
    }
}

$page_title = 'Checkout';
include 'includes/header.php';
?>
<h3>Checkout</h3>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<div class="row">
  <div class="col-md-7">
    <form method="post" class="card card-body mb-3">
      <?= csrf_field() ?>
      <h5>Shipping details</h5>
      <div class="mb-3"><label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control" value="<?= e($name) ?>" required></div>
      <div class="mb-3"><label class="form-label">Phone (10 digits)</label>
        <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>" maxlength="10" required></div>
      <div class="mb-3"><label class="form-label">Address</label>
        <textarea name="address" class="form-control" rows="3" required><?= e($address) ?></textarea></div>

      <h5>Payment method</h5>
      <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" value="COD" id="pm1" checked><label class="form-check-label" for="pm1">Cash on delivery</label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" value="Razorpay" id="pm2"><label class="form-check-label" for="pm2">Razorpay (test mode)</label></div>
      <div class="form-check mb-3"><input class="form-check-input" type="radio" name="payment_method" value="Stripe" id="pm3"><label class="form-check-label" for="pm3">Card via Stripe (test mode)</label></div>
      <button class="btn btn-primary">Place order</button>
    </form>
  </div>
  <div class="col-md-5">
    <div class="card card-body">
      <h5>Order summary</h5>
      <?php foreach ($items as $i): ?>
        <div class="d-flex justify-content-between small mb-1">
          <span><?= e($i['product']['name']) ?> x <?= $i['qty'] ?><?= $i['variation'] ? ' (' . e($i['variation']) . ')' : '' ?></span>
          <span><?= money($i['subtotal']) ?></span>
        </div>
      <?php endforeach; ?>
      <hr>
      <?php if ($discount > 0): ?><div class="d-flex justify-content-between text-success"><span>Discount</span><span>- <?= money($discount) ?></span></div><?php endif; ?>
      <div class="d-flex justify-content-between fw-bold"><span>Total</span><span><?= money($payable) ?></span></div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
