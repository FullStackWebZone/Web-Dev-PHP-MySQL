<?php
// Stripe sends the customer back here - we ask Stripe if the session was really paid
require_once 'db.php';
require_login();

$id = (int)$_GET['order'];
$sid = $_GET['session_id'];

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sid));
curl_setopt($ch, CURLOPT_USERPWD, STRIPE_SECRET_KEY . ':');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$resp = json_decode(curl_exec($ch), true);
curl_close($ch);

if (isset($resp['payment_status']) && $resp['payment_status'] === 'paid') {
    $pdo->prepare("UPDATE orders SET payment_status = 'Paid', payment_ref = ? WHERE id = ? AND user_id = ?")
        ->execute([$sid, $id, $_SESSION['user_id']]);
    send_mail($_SESSION['user_email'], "Payment received for order #$id", "We received your card payment for order #$id. Thank you!");
    redirect("order_success.php?id=$id");
}
flash('danger', 'Payment was not completed.');
redirect('profile.php');
