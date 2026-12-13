<?php
// GET  /api/orders.php          -> my orders (token needed)
// POST /api/orders.php          -> place a COD order
//      {"name":"..","phone":"9999999999","address":"...","coupon":"WELCOME10","items":[{"product_id":1,"quantity":2}]}
require_once 'helpers.php';
$user = api_user();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare("SELECT id, total_amount, status, payment_method, payment_status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC");
    $st->execute([$user['id']]);
    $orders = $st->fetchAll();
    foreach ($orders as &$o) {
        $it = $pdo->prepare("SELECT product_id, variation, quantity, price FROM order_items WHERE order_id = ?");
        $it->execute([$o['id']]);
        $o['items'] = $it->fetchAll();
    }
    json_out(['orders' => $orders]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = json_body();
    if (empty($d['items']) || !is_array($d['items'])) json_out(['error' => 'items are required'], 422);
    if (empty($d['name']) || empty($d['address']) || !preg_match('/^[0-9]{10}$/', isset($d['phone']) ? $d['phone'] : '')) {
        json_out(['error' => 'name, address and a 10 digit phone are required'], 422);
    }
    $total = 0; $lines = [];
    foreach ($d['items'] as $i) {
        $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $st->execute([(int)$i['product_id']]);
        $p = $st->fetch();
        $q = (int)$i['quantity'];
        if (!$p || $q < 1 || $q > $p['stock']) json_out(['error' => 'Product ' . (int)$i['product_id'] . ' not found or not enough stock'], 422);
        $lines[] = [$p, $q, isset($i['variation']) ? $i['variation'] : null];
        $total += $p['price'] * $q;
    }
    $discount = 0; $coupon = null;
    if (!empty($d['coupon'])) {
        list($discount, $err) = apply_coupon($d['coupon'], $total);
        if ($err) json_out(['error' => $err], 422);
        $coupon = strtoupper($d['coupon']);
    }
    try {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO orders (user_id, total_amount, discount, coupon_code, payment_method, ship_name, ship_phone, ship_address) VALUES (?,?,?,?, 'COD', ?,?,?)")
            ->execute([$user['id'], $total - $discount, $discount, $coupon, $d['name'], $d['phone'], $d['address']]);
        $oid = $pdo->lastInsertId();
        foreach ($lines as $l) {
            $pdo->prepare("INSERT INTO order_items (order_id, product_id, variation, quantity, price) VALUES (?,?,?,?,?)")->execute([$oid, $l[0]['id'], $l[2], $l[1], $l[0]['price']]);
            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$l[1], $l[0]['id']]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        json_out(['error' => 'Could not place order'], 500);
    }
    json_out(['message' => 'Order placed', 'order_id' => $oid, 'total' => $total - $discount], 201);
}
json_out(['error' => 'Method not allowed'], 405);
