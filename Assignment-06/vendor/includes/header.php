<?php
// vendor/includes/header.php - every vendor page includes this (it also checks login)
$vendor = require_vendor();
$cur = basename($_SERVER['PHP_SELF']);
$menu = ['dashboard.php' => 'Dashboard', 'products.php' => 'My products', 'orders.php' => 'Orders', 'questions.php' => 'Customer questions'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($title) ? e($title) : 'Vendor' ?> - Vendor panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f1f3f6; }
    .sidebar { min-height: 100vh; background: #1b4332; }
    .sidebar a { color: #d8f3dc; text-decoration: none; display: block; padding: 9px 16px; }
    .sidebar a:hover, .sidebar a.active { background: #2d6a4f; color: #fff; }
  </style>
</head>
<body>
<div class="container-fluid"><div class="row">
  <div class="col-md-2 sidebar p-0">
    <div class="p-3 text-white fw-bold"><?= e($vendor['name']) ?><br><small class="fw-normal">Vendor panel</small></div>
    <?php foreach ($menu as $f => $l): ?><a href="<?= $f ?>" class="<?= $cur == $f ? 'active' : '' ?>"><?= $l ?></a><?php endforeach; ?>
    <a href="<?= BASE_URL ?>index.php">View store</a>
    <a href="<?= BASE_URL ?>logout.php">Logout</a>
  </div>
  <div class="col-md-10 p-4">
    <?php show_flash(); ?>
    <?php if ($vendor['status'] != 'approved'): ?>
      <div class="alert alert-warning">Your vendor account is <strong><?= e($vendor['status']) ?></strong>. You can add products after the admin approves it.</div>
    <?php endif; ?>
