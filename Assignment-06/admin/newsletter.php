<?php
require_once '../db.php';
require_admin();
$title = 'Newsletter';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['send'])) {
        $subject = trim($_POST['subject']);
        $body = trim($_POST['body']);
        if ($subject === '' || $body === '') {
            flash('danger', 'Subject and message are required.');
        } else {
            $sent = 0;
            foreach ($pdo->query("SELECT email FROM newsletter") as $s) {
                send_mail($s['email'], $subject, $body . "\n\n-- " . setting('site_name') . "\nTo unsubscribe reply with STOP.");
                $sent++;
            }
            flash('success', "Newsletter sent to $sent subscriber(s). (Check mail_log.txt on localhost)");
        }
    }
    if (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM newsletter WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('info', 'Subscriber removed.');
    }
    redirect('newsletter.php');
}
$subs = $pdo->query("SELECT * FROM newsletter ORDER BY id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Newsletter / email marketing</h3>
<div class="row">
  <div class="col-md-6 mb-3">
    <form method="post" class="card card-body">
      <?= csrf_field() ?>
      <h5>Send to all <?= count($subs) ?> subscriber(s)</h5>
      <input type="text" name="subject" class="form-control mb-2" placeholder="Subject (e.g. Winter sale is live!)" required>
      <textarea name="body" rows="7" class="form-control mb-2" placeholder="Write your message..." required></textarea>
      <button name="send" class="btn btn-primary" onclick="return confirm('Send this email to all subscribers?')">Send newsletter</button>
    </form>
  </div>
  <div class="col-md-6">
    <table class="table table-sm table-bordered bg-white">
      <tr><th>Email</th><th>Joined</th><th></th></tr>
      <?php foreach ($subs as $s): ?>
      <tr><td><?= e($s['email']) ?></td><td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
      <?php endforeach; ?>
      <?php if (!$subs) echo '<tr><td colspan="3" class="text-muted">No subscribers yet.</td></tr>'; ?>
    </table>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
