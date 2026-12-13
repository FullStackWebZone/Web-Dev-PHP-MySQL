<?php
require_once '../db.php';
require_admin();
$title = 'Banners';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['add'])) {
        $img = upload_image('image');
        if (!empty($GLOBALS['upload_error'])) {
            flash('danger', $GLOBALS['upload_error']);
            redirect('banners.php');
        }
        $pdo->prepare("INSERT INTO banners (title, subtitle, image, link) VALUES (?,?,?,?)")
            ->execute([trim($_POST['title']), trim($_POST['subtitle']), $img, trim($_POST['link']) ?: 'search.php']);
        flash('success', 'Banner added.');
    }
    if (isset($_POST['toggle'])) {
        $pdo->prepare("UPDATE banners SET is_active = 1 - is_active WHERE id = ?")->execute([(int)$_POST['id']]);
    }
    if (isset($_POST['delete'])) {
        $im = $pdo->prepare("SELECT image FROM banners WHERE id = ?");
        $im->execute([(int)$_POST['id']]);
        $old_image = $im->fetchColumn();
        $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([(int)$_POST['id']]);
        remove_unused_image($old_image);
        flash('success', 'Banner deleted.');
    }
    redirect('banners.php');
}
$banners = $pdo->query("SELECT * FROM banners ORDER BY id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Homepage banners</h3>
<form method="post" enctype="multipart/form-data" class="card card-body mb-4">
  <?= csrf_field() ?>
  <div class="row g-2">
    <div class="col-md-3"><input type="text" name="title" class="form-control" placeholder="Title" required></div>
    <div class="col-md-3"><input type="text" name="subtitle" class="form-control" placeholder="Subtitle"></div>
    <div class="col-md-2"><input type="text" name="link" class="form-control" placeholder="Link (search.php)"></div>
    <div class="col-md-2"><input type="file" name="image" class="form-control" accept="image/*"></div>
    <div class="col-md-2"><button name="add" class="btn btn-primary w-100">Add banner</button></div>
  </div>
</form>
<table class="table table-bordered bg-white align-middle">
  <tr><th>Title</th><th>Subtitle</th><th>Link</th><th>Image</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($banners as $b): ?>
  <tr>
    <td><?= e($b['title']) ?></td><td><?= e($b['subtitle']) ?></td><td><?= e($b['link']) ?></td>
    <td><?php if ($b['image']): ?><img src="<?= product_image($b['image']) ?>" width="60"><?php else: ?>-<?php endif; ?></td>
    <td><?= $b['is_active'] ? 'Visible' : 'Hidden' ?></td>
    <td>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
        <button name="toggle" class="btn btn-sm btn-outline-secondary"><?= $b['is_active'] ? 'Hide' : 'Show' ?></button>
        <button name="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete banner?')">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include 'includes/footer.php'; ?>
