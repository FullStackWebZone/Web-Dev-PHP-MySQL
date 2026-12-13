<?php
require_once '../db.php';
require_admin();
$title = 'Messages';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    check_csrf();
    $pdo->prepare("DELETE FROM feedback WHERE id = ?")->execute([(int)$_POST['id']]);
    redirect('messages.php');
}
$msgs = $pdo->query("SELECT * FROM feedback ORDER BY id DESC")->fetchAll();
$subs = $pdo->query("SELECT * FROM newsletter ORDER BY id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Contact messages</h3>
<?php if (!$msgs) echo '<p class="text-muted">No messages yet.</p>'; ?>
<?php foreach ($msgs as $m): ?>
  <div class="card mb-2"><div class="card-body py-2">
    <strong><?= e($m['name']) ?></strong> &lt;<?= e($m['email']) ?>&gt; <small class="text-muted"><?= date('d M Y h:i A', strtotime($m['created_at'])) ?></small>
    <form method="post" class="float-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger">Delete</button></form>
    <p class="mb-0"><?= nl2br(e($m['message'])) ?></p>
  </div></div>
<?php endforeach; ?>

<h5 class="mt-4">Newsletter subscribers (<?= count($subs) ?>)</h5>
<p class="small"><?= $subs ? e(implode(', ', array_column($subs, 'email'))) : 'No subscribers yet.' ?></p>
<?php include 'includes/footer.php'; ?>
