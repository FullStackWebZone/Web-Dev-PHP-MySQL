<?php
require_once '../db.php';
require_admin();
require_once '../includes/product_helpers.php';
$title = 'Products';

$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$vendors = $pdo->query("SELECT * FROM vendors WHERE status = 'approved' ORDER BY name")->fetchAll();

// CSV export (GET, so no form token needed)
if (isset($_GET['export'])) {
    $rows = $pdo->query("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id")->fetchAll();
    export_products_csv($rows);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['save'])) {
        $vendor_id = $_POST['vendor_id'] !== '' ? (int)$_POST['vendor_id'] : null;
        $err = save_product((int)$_POST['id'], $vendor_id);
        flash($err ? 'danger' : 'success', $err ? $err : 'Product saved.');
    }
    if (isset($_POST['delete'])) {
        try {
            $im = $pdo->prepare("SELECT image FROM products WHERE id = ?");
            $im->execute([(int)$_POST['id']]);
            $old_image = $im->fetchColumn();
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([(int)$_POST['id']]);
            remove_unused_image($old_image);
            flash('success', 'Product deleted.');
        } catch (PDOException $ex) {
            // order_items still points to this product
            flash('danger', 'Cannot delete - this product is part of existing orders. Set its stock to 0 instead.');
        }
    }
    if (isset($_POST['import']) && !empty($_FILES['csv']['tmp_name'])) {
        $n = import_products_csv($_FILES['csv']['tmp_name'], null);
        flash('success', "$n product(s) imported.");
    }
    redirect('products.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$show_form = $edit || isset($_GET['add']);

$search = isset($_GET['s']) ? trim($_GET['s']) : '';
$st = $pdo->prepare("SELECT p.*, c.name AS cat_name, v.name AS vendor_name FROM products p
                     LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN vendors v ON v.id = p.vendor_id
                     WHERE p.name LIKE ? ORDER BY p.id DESC");
$st->execute(["%$search%"]);
$products = $st->fetchAll();

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3>Products</h3>
  <div>
    <a href="?add=1" class="btn btn-primary btn-sm">+ Add product</a>
    <a href="?export=1" class="btn btn-outline-secondary btn-sm">Export CSV</a>
  </div>
</div>

<?php if ($show_form) product_form($edit, $cats, $vendors); ?>

<form method="post" enctype="multipart/form-data" class="d-flex gap-2 mb-3 align-items-center">
  <?= csrf_field() ?>
  <label class="small">Import CSV (name, description, price, stock, category):</label>
  <input type="file" name="csv" accept=".csv" class="form-control form-control-sm w-auto">
  <button name="import" class="btn btn-sm btn-outline-primary">Import</button>
</form>

<form method="get" class="mb-3 d-flex gap-2"><input type="text" name="s" class="form-control w-auto" placeholder="Search products" value="<?= e($search) ?>"><button class="btn btn-secondary">Search</button></form>

<div class="table-responsive"><table class="table table-sm table-bordered bg-white align-middle">
  <tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Vendor</th><th>Price</th><th>Stock</th><th>Featured</th><th width="140">Actions</th></tr>
  <?php foreach ($products as $p): ?>
  <tr>
    <td><?= $p['id'] ?></td>
    <td><img src="<?= product_image($p['image']) ?>" width="40"></td>
    <td><?= e($p['name']) ?></td>
    <td><?= e($p['cat_name']) ?></td>
    <td><?= e($p['vendor_name'] ? $p['vendor_name'] : 'Bazaarly') ?></td>
    <td>Rs. <?= number_format($p['price'], 2) ?></td>
    <td><?= $p['stock'] ?></td>
    <td><?= $p['is_featured'] ? 'Yes' : '-' ?></td>
    <td>
      <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this product?')">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
        <button name="delete" class="btn btn-sm btn-outline-danger">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include 'includes/footer.php'; ?>
