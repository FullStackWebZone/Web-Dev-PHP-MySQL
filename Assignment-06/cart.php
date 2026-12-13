<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'add') {
        $pid = (int)$_POST['product_id'];
        $qty = max(1, (int)$_POST['qty']);
        $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $st->execute([$pid]);
        $p = $st->fetch();
        if (!$p || $p['stock'] < 1) {
            flash('danger', 'This product is not available.');
            redirect('index.php');
        }
        // build variation text like "Color: Black, Size: M"
        $var = '';
        if (!empty($_POST['var']) && is_array($_POST['var'])) {
            $parts = [];
            foreach ($_POST['var'] as $attr => $val) {
                // make sure this variation really exists for this product
                $chk = $pdo->prepare("SELECT stock FROM product_variations WHERE product_id = ? AND attribute = ? AND value = ?");
                $chk->execute([$pid, $attr, $val]);
                $row = $chk->fetch();
                if (!$row || $row['stock'] < 1) {
                    flash('danger', "$attr $val is not available.");
                    redirect("product.php?id=$pid");
                }
                $parts[] = "$attr: $val";
            }
            $var = implode(', ', $parts);
        }
        $key = $pid . '|' . $var;
        $current = isset($_SESSION['cart'][$key]) ? $_SESSION['cart'][$key]['qty'] : 0;
        $new = min($current + $qty, $p['stock']);   // can't go above stock
        $_SESSION['cart'][$key] = ['product_id' => $pid, 'variation' => $var, 'qty' => $new];
        flash('success', 'Added to cart.');
        redirect('cart.php');
    }

    if ($action === 'update') {
        foreach ($_POST['qty'] as $key => $q) {
            if (!isset($_SESSION['cart'][$key])) continue;
            $q = (int)$q;
            if ($q < 1) { unset($_SESSION['cart'][$key]); continue; }
            $st = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $st->execute([$_SESSION['cart'][$key]['product_id']]);
            $stock = (int)$st->fetchColumn();
            $_SESSION['cart'][$key]['qty'] = min($q, $stock);
        }
        flash('success', 'Cart updated.');
        redirect('cart.php');
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][$_POST['key']]);
        flash('info', 'Item removed.');
        redirect('cart.php');
    }

    if ($action === 'coupon') {
        list($d, $err) = apply_coupon($_POST['code'], cart_total());
        if ($err) {
            unset($_SESSION['coupon']);
            flash('danger', $err);
        } else {
            $_SESSION['coupon'] = strtoupper(trim($_POST['code']));
            flash('success', 'Coupon applied!');
        }
        redirect('cart.php');
    }
    if ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
        redirect('cart.php');
    }
}

$page_title = 'Shopping cart';
$items = cart_items();
$total = cart_total();
$discount = 0;
if (!empty($_SESSION['coupon'])) {
    list($discount, $err) = apply_coupon($_SESSION['coupon'], $total);
    if ($err) { unset($_SESSION['coupon']); $discount = 0; }
}
include 'includes/header.php';
?>
<h3>Your cart</h3>
<?php if (!$items): ?>
  <div class="alert alert-info">Your cart is empty. <a href="index.php">Continue shopping</a></div>
<?php else: ?>
<form method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="update">
  <div class="table-responsive">
  <table class="table bg-white align-middle">
    <thead><tr><th>Product</th><th>Price</th><th width="120">Qty</th><th>Subtotal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr>
        <td>
          <img src="<?= product_image($i['product']['image']) ?>" width="50" class="me-2 rounded">
          <a href="product.php?id=<?= $i['product']['id'] ?>"><?= e($i['product']['name']) ?></a>
          <?php if ($i['variation']): ?><br><small class="text-muted"><?= e($i['variation']) ?></small><?php endif; ?>
        </td>
        <td><?= money($i['product']['price']) ?></td>
        <td><input type="number" name="qty[<?= e($i['key']) ?>]" value="<?= $i['qty'] ?>" min="0" max="<?= $i['product']['stock'] ?>" class="form-control form-control-sm"></td>
        <td><?= money($i['subtotal']) ?></td>
        <td>
          <button type="submit" form="rm_<?= md5($i['key']) ?>" class="btn btn-sm btn-outline-danger">Remove</button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <button class="btn btn-secondary btn-sm">Update quantities</button>
</form>

<?php foreach ($items as $i): ?>
  <form method="post" id="rm_<?= md5($i['key']) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="remove">
    <input type="hidden" name="key" value="<?= e($i['key']) ?>">
  </form>
<?php endforeach; ?>

<div class="row mt-4">
  <div class="col-md-6 mb-3">
    <form method="post" class="d-flex gap-2">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="coupon">
      <input type="text" name="code" class="form-control" placeholder="Coupon code (try WELCOME10)" value="<?= isset($_SESSION['coupon']) ? e($_SESSION['coupon']) : '' ?>">
      <button class="btn btn-outline-primary">Apply</button>
    </form>
  </div>
  <div class="col-md-6">
    <div class="card"><div class="card-body">
      <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money($total) ?></span></div>
      <?php if ($discount > 0): ?>
        <div class="d-flex justify-content-between text-success"><span>Discount (<?= e($_SESSION['coupon']) ?>)</span><span>- <?= money($discount) ?></span></div>
      <?php endif; ?>
      <hr>
      <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span><?= money($total - $discount) ?></span></div>
      <a href="checkout.php" class="btn btn-primary w-100 mt-3">Proceed to checkout</a>
    </div></div>
  </div>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
