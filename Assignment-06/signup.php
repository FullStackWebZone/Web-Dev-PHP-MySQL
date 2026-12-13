<?php
require_once 'db.php';
if (is_logged_in()) redirect('index.php');

$errors = [];
$name = $email = $shop = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $pass2 = $_POST['confirm'];
    $is_vendor = isset($_POST['is_vendor']);
    $shop = trim($_POST['shop']);

    if (strlen($name) < 2) $errors[] = 'Name is too short.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if ($is_vendor && strlen($shop) < 3) $errors[] = 'Enter your shop name (min 3 letters).';

    if (!$errors) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors[] = 'This email is already registered. Try logging in.';
        }
    }

    if (!$errors) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $role = $is_vendor ? 'vendor' : 'customer';
        $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)")->execute([$name, $email, $hash, $role]);
        $uid = $pdo->lastInsertId();
        if ($is_vendor) {
            $pdo->prepare("INSERT INTO vendors (user_id, name, status) VALUES (?,?, 'pending')")->execute([$uid, $shop]);
        }
        send_mail($email, 'Welcome to ' . setting('site_name'), "Hi $name,\n\nYour account has been created.");
        flash('success', $is_vendor ? 'Account created. Your vendor account will be active after admin approval. You can login now.' : 'Account created! Please login.');
        redirect('login.php');
    }
}
$page_title = 'Sign up';
include 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6">
<div class="card card-body">
  <h4>Create an account</h4>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="<?= e($name) ?>" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="confirm" class="form-control" required></div>
    <div class="form-check mb-2">
      <input type="checkbox" class="form-check-input" name="is_vendor" id="isv" onchange="document.getElementById('shopbox').style.display = this.checked ? 'block' : 'none'" <?= isset($_POST['is_vendor']) ? 'checked' : '' ?>>
      <label class="form-check-label" for="isv">I want to sell on <?= e(setting('site_name')) ?> (vendor account)</label>
    </div>
    <div class="mb-3" id="shopbox" style="display:<?= isset($_POST['is_vendor']) ? 'block' : 'none' ?>">
      <label class="form-label">Shop name</label><input type="text" name="shop" class="form-control" value="<?= e($shop) ?>">
    </div>
    <button class="btn btn-primary w-100">Sign up</button>
  </form>
  <p class="mt-3 mb-0 small">Already have an account? <a href="login.php">Login</a></p>
</div></div></div>
<?php include 'includes/footer.php'; ?>
