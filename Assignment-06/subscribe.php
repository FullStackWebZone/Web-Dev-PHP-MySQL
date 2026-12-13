<?php
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email']);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pdo->prepare("INSERT IGNORE INTO newsletter (email) VALUES (?)")->execute([$email]);
        flash('success', 'Thanks for subscribing!');
    } else {
        flash('danger', 'Invalid email address.');
    }
}
redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php');
