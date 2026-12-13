<?php
// creates a Stripe Checkout session and sends the customer to Stripe's hosted page
require_once 'db.php';
require_login();

$id = (int)$_GET['order'];
$st = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_status = 'Unpaid'");
$st->execute([$id, $_SESSION['user_id']]);
$o = $st->fetch();
if (!$o) redirect('profile.php');
if (gateway_demo_mode('Stripe')) redirect("pay_demo.php?order=$id&gateway=Stripe");

$base = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . BASE_URL;
$fields = http_build_query([
    'mode' => 'payment',
    'success_url' => $base . 'stripe_success.php?order=' . $id . '&session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $base . 'profile.php',
    'line_items[0][quantity]' => 1,
    'line_items[0][price_data][currency]' => 'inr',
    'line_items[0][price_data][unit_amount]' => (int)round($o['total_amount'] * 100),
    'line_items[0][price_data][product_data][name]' => 'Order #' . $id,
]);

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt($ch, CURLOPT_USERPWD, STRIPE_SECRET_KEY . ':');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$resp = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($resp['url'])) {
    flash('danger', 'Could not start Stripe payment. Check your test key in db.php.');
    redirect('profile.php');
}
redirect($resp['url']);
