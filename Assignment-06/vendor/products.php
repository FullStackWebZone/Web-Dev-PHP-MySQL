<?php
require_once '../db.php';
require_once '../includes/product_helpers.php';
$title = 'My products';
$vendor = require_vendor();    // runs before any output so redirects work
$vid = $vendor['id'];
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// does this product belong to the logged in vendor?
function owns($pdo, $pid, $vid) {
    $st = $pdo->prepare("SELECT id FROM products WHERE id = ? AND vendor_id = ?");
    $st->execute([$pid, $vid]);
    return (bool)$st->fetch();
}

if (isset($_GET['export'])) {
    $st = $pdo->prepare("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.vendor_id = ?");
    $st->execute([$vid]);
    export_products_csv($st->fetchAll());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($vendor['status'] != 'approved') {
        flash('danger', 'Your account is not approved yet.');
        redirect('products.php');
    }
    if (isset($_POST['save'])) {
        $pid = (int)$_POST['id'];
        if ($pid && !owns($pdo, $pid, $vid)) die('Not allowed.');   // vendors can only edit their own products
        $err = save_product($pid, $vid);
        flash($err ? 'danger' : 'success', $err ? $err : 'Product saved.');
    }
    if (isset($_POST['delete'])) {
        $pid = (int)$_POST['id'];
        if (owns($pdo, $pid, $vid)) {
            try {
                $im = $pdo->prepare("SELECT image FROM products WHERE id = ?");
                $im->execute([$pid]);
                $old_image = $im->fetchColumn();
                $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$pid]);
                remove_unused_image($old_image);
                flash('success', 'Product deleted.');
            } catch (PDOException $ex) {
                flash('danger', 'This product is in existing orders so it cannot be deleted. Set stock to 0 instead.');
            }
        }
    }
    if (isset($_POST['import']) && !empty($_FILES['csv']['tmp_name'])) {
        flash('success', import_products_csv($_FILES['csv']['tmp_name'], $vid) . ' product(s) imported.');
    }
    redirect('products.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ? AND vendor_id = ?");
    $st->execute([(int)$_GET['edit'], $vid]);
    $edit = $st->fetch();
}
$st = $pdo->prepare("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.vendor_id = ? ORDER BY p.id DESC");
$st->execute([$vid]);
$products = $st->fetchAll();

include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>My products</h3>
  <div><a href="?add=1" class="btn btn-success btn-sm">+ Add product</a> <a href="?export=1" class="btn btn-outline-secondary btn-sm">Export CSV</a></div>
</div>
<?php if ($edit || isset($_GET['add'])) product_form($edit, $cats); ?>

<form method="post" enctype="multipart/form-data" class="d-flex gap-2 mb-3 align-items-center">
  <?= csrf_field() ?>
  <label class="small">Import CSV (name, description, price, stock, category):</label>
  <input type="file" name="csv" accept=".csv" class="form-control form-control-sm w-auto">
  <button name="import" class="btn btn-sm btn-outline-success">Import</button>
</form>

<table class="table table-bordered table-sm bg-white align-middle">
  <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
  <?php foreach ($products as $p): ?>
  <tr>
    <td><img src="<?= product_image($p['image']) ?>" width="40"></td>
    <td><?= e($p['name']) ?></td><td><?= e($p['cat_name']) ?></td>
    <td>Rs. <?= number_format($p['price'], 2) ?></td><td><?= $p['stock'] ?></td>
    <td>
      <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this product?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger">Delete</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$products) echo '<tr><td colspan="6" class="text-muted">You have not added any products yet.</td></tr>'; ?>
</table>
<?php include 'includes/footer.php'; ?>
