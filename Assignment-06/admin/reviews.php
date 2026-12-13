<?php
require_once '../db.php';
require_admin();
$title = 'Reviews';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    check_csrf();
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([(int)$_POST['id']]);
    flash('success', 'Review deleted.');
    redirect('reviews.php');
}
$reviews = $pdo->query("SELECT r.*, p.name AS pname, u.name AS uname FROM reviews r
                        JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.user_id ORDER BY r.id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Product reviews</h3>
<table class="table table-bordered bg-white table-sm align-middle">
  <tr><th>Product</th><th>User</th><th>Rating</th><th>Comment</th><th>Date</th><th></th></tr>
  <?php foreach ($reviews as $r): ?>
  <tr><td><?= e($r['pname']) ?></td><td><?= e($r['uname']) ?></td><td><?= $r['rating'] ?>/5</td><td><?= e($r['comment']) ?></td>
    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
    <td><form method="post" onsubmit="return confirm('Delete this review?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$reviews) echo '<tr><td colspan="6" class="text-muted">No reviews yet.</td></tr>'; ?>
</table>
<?php include 'includes/footer.php'; ?>
