<?php
// shared by admin/products.php and vendor/products.php

// turns the variations textarea ("Size:M:10" per line) into DB rows
function save_variations($product_id, $text) {
    global $pdo;
    $pdo->prepare("DELETE FROM product_variations WHERE product_id = ?")->execute([$product_id]);
    $ins = $pdo->prepare("INSERT INTO product_variations (product_id, attribute, value, stock) VALUES (?,?,?,?)");
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $parts = array_map('trim', explode(':', $line));
        if (count($parts) >= 3 && $parts[0] !== '' && $parts[1] !== '') {
            $ins->execute([$product_id, $parts[0], $parts[1], (int)$parts[2]]);
        }
    }
}

function variations_text($product_id) {
    global $pdo;
    $st = $pdo->prepare("SELECT * FROM product_variations WHERE product_id = ? ORDER BY attribute, id");
    $st->execute([$product_id]);
    $lines = [];
    foreach ($st->fetchAll() as $v) {
        $lines[] = $v['attribute'] . ':' . $v['value'] . ':' . $v['stock'];
    }
    return implode("\n", $lines);
}

// insert or update a product from $_POST. returns error message or '' if ok
function save_product($id, $vendor_id) {
    global $pdo;
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $cat = (int)$_POST['category_id'];
    $featured = isset($_POST['is_featured']) ? 1 : 0;

    if (strlen($name) < 3) return 'Product name must be at least 3 characters.';
    if ($price <= 0) return 'Price must be greater than 0.';
    if ($stock < 0) return 'Stock cannot be negative.';

    $image = upload_image('image');
    if (!empty($GLOBALS['upload_error'])) return $GLOBALS['upload_error'];

    if ($id) {
        if ($image) {
            $old = $pdo->prepare("SELECT image FROM products WHERE id = ?");
            $old->execute([$id]);
            $old_image = $old->fetchColumn();
            $pdo->prepare("UPDATE products SET image = ? WHERE id = ?")->execute([$image, $id]);
            if ($old_image !== $image) remove_unused_image($old_image);
        }
        $pdo->prepare("UPDATE products SET vendor_id = ?, name = ?, description = ?, price = ?, stock = ?, category_id = ?, is_featured = ? WHERE id = ?")
            ->execute([$vendor_id, $name, $desc, $price, $stock, $cat ? $cat : null, $featured, $id]);
    } else {
        $pdo->prepare("INSERT INTO products (vendor_id, name, description, price, stock, image, category_id, is_featured) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$vendor_id, $name, $desc, $price, $stock, $image, $cat ? $cat : null, $featured]);
        $id = $pdo->lastInsertId();
    }
    save_variations($id, $_POST['variations']);
    return '';
}

// CSV export of a list of products (array of rows)
function export_products_csv($rows) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="products_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['name', 'description', 'price', 'stock', 'category']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['name'], $r['description'], $r['price'], $r['stock'], $r['cat_name']]);
    }
    fclose($out);
    exit;
}

// CSV import. columns: name, description, price, stock, category. returns number imported
function import_products_csv($file, $vendor_id) {
    global $pdo;
    $count = 0;
    $h = fopen($file, 'r');
    fgetcsv($h); // skip header row
    while (($row = fgetcsv($h)) !== false) {
        if (count($row) < 5 || trim($row[0]) === '' || (float)$row[2] <= 0) continue;
        // find or create the category by name
        $c = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $c->execute([trim($row[4])]);
        $cid = $c->fetchColumn();
        if (!$cid && trim($row[4]) !== '') {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([trim($row[4])]);
            $cid = $pdo->lastInsertId();
        }
        $pdo->prepare("INSERT INTO products (vendor_id, name, description, price, stock, category_id) VALUES (?,?,?,?,?,?)")
            ->execute([$vendor_id, trim($row[0]), trim($row[1]), (float)$row[2], (int)$row[3], $cid ? $cid : null]);
        $count++;
    }
    fclose($h);
    return $count;
}

// the add/edit form (same for admin and vendor)
function product_form($p, $cats, $vendors = null) {
    $v = $p ? $p : ['id' => 0, 'name' => '', 'description' => '', 'price' => '', 'stock' => '', 'category_id' => '', 'is_featured' => 0, 'vendor_id' => '', 'image' => ''];
    ?>
    <form method="post" enctype="multipart/form-data" class="card card-body mb-4">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $v['id'] ?>">
      <h5><?= $v['id'] ? 'Edit product #' . $v['id'] : 'Add new product' ?></h5>
      <div class="row">
        <div class="col-md-6 mb-2"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="<?= e($v['name']) ?>" required></div>
        <div class="col-md-3 mb-2"><label class="form-label">Price (INR)</label><input type="number" step="0.01" name="price" class="form-control" value="<?= e($v['price']) ?>" required></div>
        <div class="col-md-3 mb-2"><label class="form-label">Stock</label><input type="number" name="stock" class="form-control" value="<?= e($v['stock']) ?>" required></div>
        <div class="col-md-4 mb-2"><label class="form-label">Category</label>
          <select name="category_id" class="form-select"><option value="">-- none --</option>
            <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $v['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select></div>
        <?php if ($vendors !== null): ?>
        <div class="col-md-4 mb-2"><label class="form-label">Vendor</label>
          <select name="vendor_id" class="form-select"><option value="">Bazaarly (own product)</option>
            <?php foreach ($vendors as $vd): ?><option value="<?= $vd['id'] ?>" <?= $v['vendor_id'] == $vd['id'] ? 'selected' : '' ?>><?= e($vd['name']) ?></option><?php endforeach; ?>
          </select></div>
        <?php endif; ?>
        <div class="col-md-4 mb-2"><label class="form-label">Image (JPG/PNG/WebP, max 5MB)</label><input type="file" name="image" class="form-control" accept="image/*">
          <?php if ($v['image']): ?><small class="text-muted">Current: <?= e($v['image']) ?></small><?php endif; ?></div>
        <div class="col-12 mb-2"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"><?= e($v['description']) ?></textarea></div>
        <div class="col-12 mb-2"><label class="form-label">Variations <small class="text-muted">(one per line, format Attribute:Value:Stock - e.g. Size:M:10)</small></label>
          <textarea name="variations" rows="3" class="form-control" placeholder="Size:M:10&#10;Color:Red:5"><?= $v['id'] ? e(variations_text($v['id'])) : '' ?></textarea></div>
        <div class="col-12 mb-2 form-check ms-2"><input type="checkbox" class="form-check-input" name="is_featured" id="feat" <?= $v['is_featured'] ? 'checked' : '' ?>><label for="feat" class="form-check-label">Show in featured products</label></div>
      </div>
      <div><button name="save" class="btn btn-primary">Save product</button> <a href="products.php" class="btn btn-link">Cancel</a></div>
    </form>
    <?php
}
