<?php
require_once 'db.php';
require_login();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        if (strlen($name) < 2) {
            flash('danger', 'Name is too short.');
        } else {
            $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?")->execute([$name, $phone, $uid]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Profile updated.');
        }
    }
    if (isset($_POST['change_password'])) {
        $st = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $st->execute([$uid]);
        $row = $st->fetch();
        if (!password_verify($_POST['old'], $row['password'])) {
            flash('danger', 'Old password is wrong.');
        } elseif (strlen($_POST['new']) < 6) {
            flash('danger', 'New password must be at least 6 characters.');
        } else {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed.');
        }
    }
    if (isset($_POST['cancel_order'])) {
        $oid = (int)$_POST['order_id'];
        $st = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'Pending'");
        $st->execute([$oid, $uid]);
        if ($st->fetch()) {
            // put the stock back
            $pdo->prepare("UPDATE products p JOIN order_items oi ON oi.product_id = p.id SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?")->execute([$oid]);
            $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?")->execute([$oid]);
            flash('info', "Order #$oid cancelled.");
        }
    }
    redirect('profile.php');
}

$st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$st->execute([$uid]);
$user = $st->fetch();

$st = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$st->execute([$uid]);
$orders = $st->fetchAll();

$st = $pdo->prepare("SELECT p.* FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ?");
$st->execute([$uid]);
$wish = $st->fetchAll();

$page_title = 'My account';
include 'includes/header.php';
?>
<h3>Hello, <?= e($user['name']) ?></h3>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#t-orders">My orders</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-wish">Wishlist (<?= count($wish) ?>)</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-details">Account details</button></li>
</ul>
<div class="tab-content">
  <div class="tab-pane fade show active" id="t-orders">
    <?php if (!$orders) echo '<p class="text-muted">You have not placed any orders yet.</p>'; ?>
    <?php foreach ($orders as $o):
      $it = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
      $it->execute([$o['id']]);
      $its = $it->fetchAll(); ?>
      <div class="card mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap">
          <strong>Order #<?= $o['id'] ?></strong>
          <span class="badge bg-secondary"><?= e($o['status']) ?></span>
        </div>
        <small class="text-muted"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?> | <?= e($o['payment_method']) ?> (<?= e($o['payment_status']) ?>)</small>
        <ul class="mt-2 mb-2">
          <?php foreach ($its as $i): ?>
            <li><?= e($i['name']) ?><?= $i['variation'] ? ' (' . e($i['variation']) . ')' : '' ?> x <?= $i['quantity'] ?> - <?= money($i['price'] * $i['quantity']) ?></li>
          <?php endforeach; ?>
        </ul>
        <strong>Total: <?= money($o['total_amount']) ?></strong>
        <?php if ($o['status'] == 'Pending'): ?>
          <form method="post" class="d-inline float-end" onsubmit="return confirm('Cancel this order?')">
            <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
            <button name="cancel_order" class="btn btn-sm btn-outline-danger">Cancel order</button>
          </form>
          <?php if ($o['payment_status'] == 'Unpaid' && $o['payment_method'] == 'Razorpay'): ?><a class="btn btn-sm btn-warning float-end me-2" href="pay_razorpay.php?order=<?= $o['id'] ?>">Pay now</a><?php endif; ?>
          <?php if ($o['payment_status'] == 'Unpaid' && $o['payment_method'] == 'Stripe'): ?><a class="btn btn-sm btn-warning float-end me-2" href="pay_stripe.php?order=<?= $o['id'] ?>">Pay now</a><?php endif; ?>
        <?php endif; ?>
      </div></div>
    <?php endforeach; ?>
  </div>

  <div class="tab-pane fade" id="t-wish">
    <?php if (!$wish) echo '<p class="text-muted">Nothing in your wishlist yet.</p>'; ?>
    <div class="row"><?php foreach ($wish as $p) product_card($p); ?></div>
  </div>

  <div class="tab-pane fade" id="t-details">
    <div class="row">
      <div class="col-md-5 mb-3">
        <form method="post" class="card card-body">
          <?= csrf_field() ?>
          <h5>Profile</h5>
          <label class="form-label">Name</label><input type="text" name="name" class="form-control mb-2" value="<?= e($user['name']) ?>" required>
          <label class="form-label">Email</label><input type="text" class="form-control mb-2" value="<?= e($user['email']) ?>" disabled>
          <label class="form-label">Phone</label><input type="text" name="phone" class="form-control mb-3" value="<?= e($user['phone']) ?>">
          <button name="update_profile" class="btn btn-primary">Save</button>
        </form>
      </div>
      <div class="col-md-5 mb-3">
        <form method="post" class="card card-body">
          <?= csrf_field() ?>
          <h5>Change password</h5>
          <label class="form-label">Old password</label><input type="password" name="old" class="form-control mb-2" required>
          <label class="form-label">New password</label><input type="password" name="new" class="form-control mb-3" required>
          <button name="change_password" class="btn btn-primary">Change password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
