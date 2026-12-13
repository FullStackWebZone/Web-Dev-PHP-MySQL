<?php
// Step 2: verify the signature Razorpay sends back so nobody can fake a payment
require_once 'db.php';
require_login();

$id = (int)$_POST['order'];
$expected = hash_hmac('sha256', $_POST['razorpay_order_id'] . '|' . $_POST['razorpay_payment_id'], RAZORPAY_KEY_SECRET);

if (hash_equals($expected, $_POST['razorpay_signature'])) {
    $pdo->prepare("UPDATE orders SET payment_status = 'Paid', payment_ref = ? WHERE id = ? AND user_id = ?")
        ->execute([$_POST['razorpay_payment_id'], $id, $_SESSION['user_id']]);
    send_mail($_SESSION['user_email'], "Payment received for order #$id", "We received your Razorpay payment for order #$id. Thank you!");
    redirect("order_success.php?id=$id");
}
flash('danger', 'Payment verification failed.');
redirect('profile.php');
