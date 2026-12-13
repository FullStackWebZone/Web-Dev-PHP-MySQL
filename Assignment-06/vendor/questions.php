<?php
require_once '../db.php';
$title = 'Customer questions';
$vendor = require_vendor();
$vid = $vendor['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $ans = trim($_POST['answer']);
    if ($ans !== '') {
        // the join makes sure the question is about this vendor's product
        $pdo->prepare("UPDATE product_questions q JOIN products p ON p.id = q.product_id SET q.answer = ? WHERE q.id = ? AND p.vendor_id = ?")
            ->execute([$ans, (int)$_POST['id'], $vid]);
        flash('success', 'Answer posted.');
    }
    redirect('questions.php');
}
$st = $pdo->prepare("SELECT q.*, p.name AS pname, u.name AS uname FROM product_questions q JOIN products p ON p.id = q.product_id JOIN users u ON u.id = q.user_id WHERE p.vendor_id = ? ORDER BY q.answer IS NULL DESC, q.id DESC");
$st->execute([$vid]);
$qs = $st->fetchAll();
include 'includes/header.php';
?>
<h3>Customer questions</h3>
<?php if (!$qs) echo '<p class="text-muted">No questions yet.</p>'; ?>
<?php foreach ($qs as $q): ?>
  <div class="card mb-2"><div class="card-body">
    <small class="text-muted"><?= e($q['pname']) ?> - asked by <?= e($q['uname']) ?></small>
    <p class="mb-2"><strong>Q:</strong> <?= e($q['question']) ?></p>
    <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $q['id'] ?>">
      <input type="text" name="answer" class="form-control" value="<?= e($q['answer']) ?>" placeholder="Type your answer" required>
      <button class="btn btn-success"><?= $q['answer'] ? 'Update' : 'Answer' ?></button>
    </form>
  </div></div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>
