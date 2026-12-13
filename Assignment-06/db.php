<?php
// db.php - database connection (included by every page)
// Change these values to match your XAMPP / WAMP setup
$db_host = 'localhost';
$db_name = 'bazaarly';
$db_user = 'root';
$db_pass = '';

// $db_host = 'sql103.infinityfree.com';
// $db_name = 'if0_43684827_bazaarly';
// $db_user = 'if0_43684827';
// $db_pass = 'DFTKOqG8BfKG';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed. Did you import database.sql? (" . $e->getMessage() . ")");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- site config ----
// folder name of the project inside htdocs (used for links)
define('BASE_URL', '/bazaarly/');
// define('BASE_URL', '/');

// payment gateway sandbox keys - put your own test keys here
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXXXXXXXX');
define('STRIPE_SECRET_KEY', 'sk_test_XXXXXXXXXXXXXXXXXXXX');

require_once __DIR__ . '/includes/functions.php';
