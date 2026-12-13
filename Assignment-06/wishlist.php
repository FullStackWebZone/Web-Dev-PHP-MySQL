<?php
// toggles a product in the wishlist then goes back
require_once 'db.php';
require_login();
$id = (int)$_GET['id'];
$st = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
$st->execute([$_SESSION['user_id'], $id]);
if ($st->fetch()) {
    $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$_SESSION['user_id'], $id]);
    flash('info', 'Removed from wishlist.');
} else {
    $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?,?)")->execute([$_SESSION['user_id'], $id]);
    flash('success', 'Added to wishlist.');
}
$back = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'profile.php';
redirect($back);
