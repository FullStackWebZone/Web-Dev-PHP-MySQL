<?php
// includes/functions.php - small helper functions used all over the site

// escape output so users can't inject HTML/JS (XSS)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

// ---------- flash messages (shown once after redirect) ----------
function flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show">' . e($f['msg']) .
             '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// ---------- CSRF protection for forms ----------
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf() {
    if (empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        die('Invalid form token. Please go back and try again.');
    }
}

// ---------- settings table ----------
function setting($key, $default = '') {
    global $pdo;
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach ($pdo->query("SELECT skey, svalue FROM settings") as $row) {
            $all[$row['skey']] = $row['svalue'];
        }
    }
    return isset($all[$key]) ? $all[$key] : $default;
}

// ---------- login / roles ----------
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        flash('warning', 'Please login first.');
        redirect(BASE_URL . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function require_vendor() {
    if (!is_logged_in() || $_SESSION['role'] !== 'vendor') {
        redirect(BASE_URL . 'login.php');
    }
    global $pdo;
    $st = $pdo->prepare("SELECT * FROM vendors WHERE user_id = ?");
    $st->execute([$_SESSION['user_id']]);
    $v = $st->fetch();
    if (!$v) { die('Vendor profile not found.'); }
    return $v;
}

function require_admin() {
    if (empty($_SESSION['admin_id'])) {
        redirect(BASE_URL . 'admin/index.php');
    }
}

// ---------- currency + language ----------
function current_currency() {
    global $pdo;
    $code = isset($_SESSION['currency']) ? $_SESSION['currency'] : 'INR';
    $st = $pdo->prepare("SELECT * FROM currencies WHERE code = ?");
    $st->execute([$code]);
    $c = $st->fetch();
    return $c ? $c : ['code' => 'INR', 'symbol' => '₹', 'rate' => 1];
}

// prices are stored in INR; this converts for display only
function money($amount) {
    $c = current_currency();
    return $c['symbol'] . number_format($amount * $c['rate'], 2);
}

function t($key) {
    static $lang = null;
    if ($lang === null) {
        $all = require __DIR__ . '/lang.php';
        $code = isset($_SESSION['lang']) && isset($all[$_SESSION['lang']]) ? $_SESSION['lang'] : 'en';
        $lang = $all[$code];
    }
    return isset($lang[$key]) ? $lang[$key] : $key;
}

// ---------- products ----------
function product_image($img) {
    if ($img && file_exists(__DIR__ . '/../uploads/' . $img)) {
        return BASE_URL . 'uploads/' . $img;
    }
    return BASE_URL . 'assets/img/noimage.svg';
}

function avg_rating($product_id) {
    global $pdo;
    $st = $pdo->prepare("SELECT AVG(rating) AS a, COUNT(*) AS c FROM reviews WHERE product_id = ?");
    $st->execute([$product_id]);
    return $st->fetch();
}

function stars($rating) {
    $r = round($rating);
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $i <= $r ? '★' : '☆';
    }
    return '<span class="text-warning">' . $out . '</span>';
}

function in_wishlist($product_id) {
    global $pdo;
    if (!is_logged_in()) return false;
    $st = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $st->execute([$_SESSION['user_id'], $product_id]);
    return (bool)$st->fetch();
}

// friendly url like /bazaarly/product/3/cotton-t-shirt (handled by .htaccess)
function product_url($p) {
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($p['name'])), '-');
    return BASE_URL . 'product/' . $p['id'] . '/' . $slug;
}

// one product card, used on home, search, wishlist etc.
function product_card($p) {
    $r = avg_rating($p['id']);
    echo '<div class="col-6 col-md-4 col-lg-3 mb-4"><div class="card h-100 product-card">';
    echo '<a href="' . product_url($p) . '"><img src="' . product_image($p['image']) . '" class="card-img-top" alt="' . e($p['name']) . '"></a>';
    echo '<div class="card-body d-flex flex-column">';
    echo '<h6 class="card-title"><a class="text-dark text-decoration-none" href="' . product_url($p) . '">' . e($p['name']) . '</a></h6>';
    echo '<div class="small">' . stars($r['a']) . ' <span class="text-muted">(' . $r['c'] . ')</span></div>';
    echo '<div class="fw-bold mt-1">' . money($p['price']) . '</div>';
    echo '<a href="' . product_url($p) . '" class="btn btn-sm btn-outline-primary mt-auto">' . t('view') . '</a>';
    echo '</div></div></div>';
}

// ---------- uploads ----------
// returns the new file name, or null if nothing was chosen.
// If something went wrong the reason is stored in $GLOBALS['upload_error'].
function upload_image($field) {
    $GLOBALS['upload_error'] = '';
    if (empty($_FILES[$field]['name'])) {
        return null;                      // no file chosen - that's fine
    }
    $f = $_FILES[$field];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $GLOBALS['upload_error'] = 'Image is too big. Maximum allowed is 5MB.';
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $GLOBALS['upload_error'] = 'Image upload failed (error code ' . $f['error'] . ').';
        return null;
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $GLOBALS['upload_error'] = 'Only JPG, PNG, GIF or WebP images are allowed (SVG is not supported).';
        return null;
    }
    if ($f['size'] > 5 * 1024 * 1024) {
        $GLOBALS['upload_error'] = 'Image is too big. Maximum allowed is 5MB.';
        return null;
    }
    if (!@getimagesize($f['tmp_name'])) {
        $GLOBALS['upload_error'] = 'That file is not a valid image.';
        return null;
    }
    $dir = __DIR__ . '/../uploads/';
    if (!is_dir($dir) || !is_writable($dir)) {
        $GLOBALS['upload_error'] = 'The uploads folder is missing or not writable.';
        return null;
    }
    // file name = hash of the image content, so uploading the same picture twice
    // reuses the file that is already in uploads/ instead of saving a copy
    $name = substr(md5_file($f['tmp_name']), 0, 16) . '.' . $ext;
    if (!file_exists($dir . $name)) {
        if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
            $GLOBALS['upload_error'] = 'Could not save the image on the server.';
            return null;
        }
    }
    return $name;
}

// deletes an uploaded image file when no product or banner uses it any more.
// Only touches files created by the upload form (16 hex characters), so the
// sample images that come with the project are never deleted.
function remove_unused_image($img) {
    global $pdo;
    if (!$img || !preg_match('/^[a-f0-9]{16}\.[a-z]+$/', $img)) return;
    $a = $pdo->prepare("SELECT COUNT(*) FROM products WHERE image = ?");
    $a->execute([$img]);
    $b = $pdo->prepare("SELECT COUNT(*) FROM banners WHERE image = ?");
    $b->execute([$img]);
    if ($a->fetchColumn() == 0 && $b->fetchColumn() == 0) {
        @unlink(__DIR__ . '/../uploads/' . $img);
    }
}

// ---------- cart (stored in session) ----------
function cart_items() {
    global $pdo;
    $items = [];
    if (empty($_SESSION['cart'])) return $items;
    foreach ($_SESSION['cart'] as $key => $row) {
        $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $st->execute([$row['product_id']]);
        $p = $st->fetch();
        if (!$p) { unset($_SESSION['cart'][$key]); continue; }
        $items[] = [
            'key' => $key,
            'product' => $p,
            'variation' => $row['variation'],
            'qty' => $row['qty'],
            'subtotal' => $p['price'] * $row['qty']
        ];
    }
    return $items;
}

function cart_total() {
    $t = 0;
    foreach (cart_items() as $i) $t += $i['subtotal'];
    return $t;
}

function cart_count() {
    $n = 0;
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $r) $n += $r['qty'];
    }
    return $n;
}

// checks a coupon code against a cart total. returns [discount, error]
function apply_coupon($code, $total) {
    global $pdo;
    $st = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 1");
    $st->execute([strtoupper(trim($code))]);
    $c = $st->fetch();
    if (!$c) return [0, 'Invalid coupon code.'];
    if ($c['expiry'] < date('Y-m-d')) return [0, 'This coupon has expired.'];
    if ($total < $c['min_order']) return [0, 'Minimum order for this coupon is ' . money($c['min_order'])];
    $d = $c['discount_type'] == 'percent' ? $total * $c['value'] / 100 : $c['value'];
    if ($d > $total) $d = $total;
    return [round($d, 2), ''];
}

// ---------- recently viewed (cookie) ----------
function add_recent($id) {
    $list = isset($_COOKIE['recent']) ? explode(',', $_COOKIE['recent']) : [];
    $list = array_diff($list, [$id]);
    array_unshift($list, $id);
    $list = array_slice($list, 0, 6);
    setcookie('recent', implode(',', $list), time() + 86400 * 30, '/');
}

function get_recent() {
    global $pdo;
    if (empty($_COOKIE['recent'])) return [];
    $ids = array_filter(array_map('intval', explode(',', $_COOKIE['recent'])));
    if (!$ids) return [];
    $in = implode(',', $ids); // safe: all ints
    return $pdo->query("SELECT * FROM products WHERE id IN ($in)")->fetchAll();
}

// ---------- payment gateways ----------
// true while the keys in db.php are still the placeholder text. Then we use the
// built-in demo payment page instead of calling Razorpay/Stripe.
function gateway_demo_mode($gateway) {
    if ($gateway === 'Razorpay') return strpos(RAZORPAY_KEY_ID, 'XXXX') !== false || strpos(RAZORPAY_KEY_SECRET, 'XXXX') !== false;
    return strpos(STRIPE_SECRET_KEY, 'XXXX') !== false;
}

// ---------- email ----------
// uses PHP mail(). On XAMPP this needs sendmail config, so we also log to a file
function send_mail($to, $subject, $body) {
    $headers = "From: " . setting('contact_email', 'noreply@bazaarly.test') . "\r\nContent-Type: text/plain; charset=UTF-8";
    $ok = @mail($to, $subject, $body, $headers);
    @file_put_contents(__DIR__ . '/../mail_log.txt', date('c') . " | TO: $to | $subject\n$body\n\n", FILE_APPEND);
    return $ok;
}
