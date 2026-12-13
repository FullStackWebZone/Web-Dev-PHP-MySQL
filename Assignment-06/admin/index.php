<?php
require_once '../db.php';
if (!empty($_SESSION['admin_id'])) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $st = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $st->execute([trim($_POST['username'])]);
    $a = $st->fetch();
    if ($a && password_verify($_POST['password'], $a['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['id'];
        $_SESSION['admin_name'] = $a['username'];
        redirect('dashboard.php');
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark">
<div class="container"><div class="row justify-content-center mt-5"><div class="col-md-4">
  <div class="card card-body">
    <h4 class="mb-3">Admin login</h4>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="text" name="username" class="form-control mb-3" placeholder="Username" required autofocus>
      <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
      <button class="btn btn-primary w-100">Login</button>
    </form>
  </div>
</div></div></div>
</body></html>
