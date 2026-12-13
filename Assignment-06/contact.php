<?php
require_once 'db.php';
$errors = [];
$name = is_logged_in() ? $_SESSION['user_name'] : '';
$email = is_logged_in() ? $_SESSION['user_email'] : '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($message) < 10) $errors[] = 'Message should be at least 10 characters.';

    if (!$errors) {
        $pdo->prepare("INSERT INTO feedback (name, email, message) VALUES (?,?,?)")->execute([$name, $email, $message]);
        // email to the shop owner
        send_mail(setting('contact_email'), "New contact message from $name", "From: $name <$email>\n\n$message");
        flash('success', 'Thank you! We got your message and will reply soon.');
        redirect('contact.php');
    }
}
$page_title = 'Contact us';
include 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-7">
<div class="card card-body">
  <h4>Contact us</h4>
  <p class="text-muted">Questions or feedback? Write to us below or email <?= e(setting('contact_email')) ?>.</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="<?= e($name) ?>" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
    <div class="mb-3"><label class="form-label">Message</label><textarea name="message" rows="5" class="form-control" required><?= e($message) ?></textarea></div>
    <button class="btn btn-primary">Send message</button>
  </form>
</div></div></div>
<?php include 'includes/footer.php'; ?>
