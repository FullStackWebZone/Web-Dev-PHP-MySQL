<?php
// admin/includes/header.php - layout for all admin pages
$cur = basename($_SERVER['PHP_SELF']);
$menu = [
    'dashboard.php' => 'Dashboard', 'products.php' => 'Products', 'categories.php' => 'Categories',
    'vendors.php' => 'Vendors', 'orders.php' => 'Orders', 'users.php' => 'Users', 'coupons.php' => 'Coupons',
    'banners.php' => 'Banners', 'reviews.php' => 'Reviews', 'newsletter.php' => 'Newsletter', 'reports.php' => 'Reports', 'messages.php' => 'Messages', 'settings.php' => 'Settings'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($title) ? e($title) : 'Admin' ?> - Admin Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f1f3f6; }
    .sidebar { min-height: 100vh; background: #212529; }
    .sidebar a { color: #cfd4da; text-decoration: none; display: block; padding: 9px 16px; }
    .sidebar a:hover, .sidebar a.active { background: #0d6efd; color: #fff; }
    @media print { .sidebar, .no-print { display: none !important; } }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <div class="col-md-2 sidebar p-0 no-print">
      <div class="p-3 text-white fw-bold fs-5">Admin panel</div>
      <?php foreach ($menu as $file => $label): ?>
        <a href="<?= $file ?>" class="<?= $cur == $file ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
      <a href="<?= BASE_URL ?>index.php" target="_blank">View website</a>
      <a href="logout.php">Logout (<?= e($_SESSION['admin_name']) ?>)</a>
    </div>
    <div class="col-md-10 p-4">
      <?php show_flash(); ?>
