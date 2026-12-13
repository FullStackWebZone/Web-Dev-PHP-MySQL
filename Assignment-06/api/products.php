<?php
// GET  /api/products.php            list (supports ?q= &category= &page=)
// GET  /api/products.php?id=1       one product with variations + rating
// POST /api/products.php            create (vendor token)  {name, price, stock, description, category_id}
// DELETE /api/products.php?id=1     delete own product (vendor token)
require_once 'helpers.php';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $st = $pdo->prepare("SELECT id, vendor_id, name, description, price, stock, image, category_id FROM products WHERE id = ?");
        $st->execute([(int)$_GET['id']]);
        $p = $st->fetch();
        if (!$p) json_out(['error' => 'Product not found'], 404);
        $v = $pdo->prepare("SELECT attribute, value, stock FROM product_variations WHERE product_id = ?");
        $v->execute([$p['id']]);
        $p['variations'] = $v->fetchAll();
        $r = avg_rating($p['id']);
        $p['rating'] = round($r['a'], 1);
        $p['reviews'] = (int)$r['c'];
        json_out($p);
    }
    $where = ['1=1']; $params = [];
    if (!empty($_GET['q'])) { $where[] = 'name LIKE ?'; $params[] = '%' . $_GET['q'] . '%'; }
    if (!empty($_GET['category'])) { $where[] = 'category_id = ?'; $params[] = (int)$_GET['category']; }
    $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
    $off = ($page - 1) * 20;
    $st = $pdo->prepare("SELECT id, name, price, stock, image, category_id FROM products WHERE " . implode(' AND ', $where) . " ORDER BY id DESC LIMIT 20 OFFSET $off");
    $st->execute($params);
    json_out(['page' => $page, 'products' => $st->fetchAll()]);
}

// everything below needs a vendor token
$user = api_user();
if ($user['role'] !== 'vendor') json_out(['error' => 'Only vendors can change products.'], 403);
$vs = $pdo->prepare("SELECT * FROM vendors WHERE user_id = ? AND status = 'approved'");
$vs->execute([$user['id']]);
$vendor = $vs->fetch();
if (!$vendor) json_out(['error' => 'Vendor account is not approved.'], 403);

if ($method === 'POST') {
    $d = json_body();
    $name = isset($d['name']) ? trim($d['name']) : '';
    $price = isset($d['price']) ? (float)$d['price'] : 0;
    if (strlen($name) < 3 || $price <= 0) json_out(['error' => 'name (min 3 chars) and price (> 0) are required.'], 422);
    $pdo->prepare("INSERT INTO products (vendor_id, name, description, price, stock, category_id) VALUES (?,?,?,?,?,?)")
        ->execute([$vendor['id'], $name, isset($d['description']) ? $d['description'] : '', $price, isset($d['stock']) ? (int)$d['stock'] : 0, !empty($d['category_id']) ? (int)$d['category_id'] : null]);
    json_out(['message' => 'Product created', 'id' => $pdo->lastInsertId()], 201);
}

if ($method === 'DELETE') {
    $st = $pdo->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
    try { $st->execute([(int)$_GET['id'], $vendor['id']]); }
    catch (PDOException $e) { json_out(['error' => 'Product is part of orders and cannot be deleted.'], 409); }
    json_out(['message' => $st->rowCount() ? 'Deleted' : 'Nothing deleted (not your product?)']);
}
json_out(['error' => 'Method not allowed'], 405);
