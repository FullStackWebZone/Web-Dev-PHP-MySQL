<?php
require_once 'db.php';
if (is_logged_in()) redirect('index.php');

$error = '';
// "remember me" only remembers the email so it is pre-filled next time
$email = isset($_COOKIE['remember_email']) ? $_COOKIE['remember_email'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email']);
    $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($_POST['password'], $u['password'])) {
        session_regenerate_id(true);   // stops session fixation
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['user_name'] = $u['name'];
        $_SESSION['user_email'] = $u['email'];
        $_SESSION['role'] = $u['role'];

        if (isset($_POST['remember'])) {
            setcookie('remember_email', $email, time() + 86400 * 30, '/');
        } else {
            setcookie('remember_email', '', time() - 3600, '/');
        }

        if ($u['role'] === 'vendor') redirect('vendor/dashboard.php');
        // only follow "next" if it is a local path
        $next = isset($_GET['next']) ? $_GET['next'] : '';
        if ($next && $next[0] === '/' && substr($next, 0, 2) !== '//') redirect($next);
        redirect('index.php');
    }
    $error = 'Wrong email or password.';
}
$page_title = 'Login';
include 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5">
<div class="card card-body">
  <h4>Login</h4>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <div class="form-check mb-3"><input type="checkbox" name="remember" class="form-check-input" id="rem" <?= $email ? 'checked' : '' ?>><label for="rem" class="form-check-label">Remember my email</label></div>
    <button class="btn btn-primary w-100">Login</button>
  </form>
  <p class="mt-3 mb-0 small">New here? <a href="signup.php">Create an account</a></p>
</div></div></div>
<?php include 'includes/footer.php'; ?>
