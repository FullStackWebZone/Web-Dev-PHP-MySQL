<?php
// includes/header.php - top of every customer page
// switch currency / language from the navbar dropdowns
if (isset($_GET['currency'])) { $_SESSION['currency'] = preg_replace('/[^A-Z]/', '', strtoupper($_GET['currency'])); }
if (isset($_GET['lang'])) { $_SESSION['lang'] = $_GET['lang'] === 'hi' ? 'hi' : 'en'; }

$page_title = isset($page_title) ? $page_title . ' | ' . setting('site_name') : setting('meta_title');
$page_desc = isset($page_desc) ? $page_desc : setting('meta_description');
$cats_nav = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$currencies = $pdo->query("SELECT code FROM currencies")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= isset($_SESSION['lang']) ? e($_SESSION['lang']) : 'en' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?></title>
  <meta name="description" content="<?= e($page_desc) ?>">
  <meta name="keywords" content="<?= e(setting('meta_keywords')) ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
  <style>:root { --theme: <?= e(setting('theme_color', '#0d6efd')) ?>; }</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-nav">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php"><?= e(setting('site_name')) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <form class="d-flex mx-lg-3 flex-grow-1" action="<?= BASE_URL ?>search.php" method="get">
        <input class="form-control me-2" type="search" name="q" placeholder="<?= t('search') ?>" value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>">
        <button class="btn btn-light" type="submit">Go</button>
      </form>
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= e(current_currency()['code']) ?></a>
          <ul class="dropdown-menu">
            <?php foreach ($currencies as $c): ?>
              <li><a class="dropdown-item" href="?<?= e(http_build_query(array_merge($_GET, ['currency' => $c['code']]))) ?>"><?= e($c['code']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="?<?= e(http_build_query(array_merge($_GET, ['lang' => (isset($_SESSION['lang']) && $_SESSION['lang'] == 'hi') ? 'en' : 'hi']))) ?>"><?= (isset($_SESSION['lang']) && $_SESSION['lang'] == 'hi') ? 'English' : 'हिन्दी' ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>cart.php"><?= t('cart') ?> <span class="badge bg-warning text-dark"><?= cart_count() ?></span></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>contact.php"><?= t('contact') ?></a></li>
        <?php if (is_logged_in()): ?>
          <?php if ($_SESSION['role'] === 'vendor'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>vendor/dashboard.php">Vendor panel</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>profile.php"><?= t('profile') ?> (<?= e(explode(' ', $_SESSION['user_name'])[0]) ?>)</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>logout.php"><?= t('logout') ?></a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>login.php"><?= t('login') ?></a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>signup.php"><?= t('signup') ?></a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="cat-bar">
  <div class="container d-flex gap-3 overflow-auto">
    <?php foreach ($cats_nav as $c): ?>
      <a href="<?= BASE_URL ?>search.php?category=<?= $c['id'] ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
</div>
<main class="container py-4">
<?php show_flash(); ?>
