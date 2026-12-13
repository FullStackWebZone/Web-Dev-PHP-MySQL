<?php
require_once '../db.php';
require_admin();
$title = 'Categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name']);
    if (isset($_POST['add']) && $name !== '') {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
        flash('success', 'Category added.');
    }
    if (isset($_POST['update']) && $name !== '') {
        $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$name, (int)$_POST['id']]);
        flash('success', 'Category updated.');
    }
    if (isset($_POST['delete'])) {
        // products keep existing, their category just becomes empty (ON DELETE SET NULL)
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('success', 'Category deleted.');
    }
    redirect('categories.php');
}
$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) AS n FROM categories c ORDER BY c.name")->fetchAll();
include 'includes/header.php';
?>
<h3>Categories</h3>
<form method="post" class="d-flex gap-2 mb-3">
  <?= csrf_field() ?>
  <input type="text" name="name" class="form-control w-auto" placeholder="New category name" required>
  <button name="add" class="btn btn-primary">Add</button>
</form>
<table class="table table-bordered bg-white w-auto">
  <tr><th>ID</th><th>Name</th><th>Products</th><th>Actions</th></tr>
  <?php foreach ($cats as $c): ?>
  <tr>
    <td><?= $c['id'] ?></td>
    <td><input type="text" name="name" form="f<?= $c['id'] ?>" value="<?= e($c['name']) ?>" class="form-control form-control-sm"></td>
    <td><?= $c['n'] ?></td>
    <td>
      <form method="post" id="f<?= $c['id'] ?>" class="d-inline">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
        <button name="update" class="btn btn-sm btn-outline-primary">Save</button>
        <button name="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this category?')">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include 'includes/footer.php'; ?>
