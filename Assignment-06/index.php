<?php
require_once 'db.php';
$page_title = 'Home';

$banners = $pdo->query("SELECT * FROM banners WHERE is_active = 1 ORDER BY id")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$featured = $pdo->query("SELECT * FROM products WHERE is_featured = 1 AND stock > 0 ORDER BY id DESC LIMIT 8")->fetchAll();
$latest = $pdo->query("SELECT * FROM products ORDER BY created_at DESC, id DESC LIMIT 8")->fetchAll();
$recent = get_recent();

include 'includes/header.php';
?>

<?php if ($banners): ?>
<div id="heroCarousel" class="carousel slide mb-4" data-bs-ride="carousel">
  <div class="carousel-inner rounded">
    <?php foreach ($banners as $i => $b): ?>
      <div class="carousel-item <?= $i == 0 ? 'active' : '' ?>">
        <div class="hero-slide position-relative">
          <?php if ($b['image']): ?><img src="<?= product_image($b['image']) ?>" class="w-100" alt=""><?php endif; ?>
          <div class="hero-text position-absolute top-50 start-0 translate-middle-y p-4 p-md-5">
            <h2><?= e($b['title']) ?></h2>
            <p><?= e($b['subtitle']) ?></p>
            <a href="<?= e($b['link']) ?>" class="btn btn-warning">Shop now</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
  <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
</div>
<?php endif; ?>

<h4 class="mb-3"><?= t('categories') ?></h4>
<div class="row mb-4">
  <?php foreach ($categories as $c): ?>
    <div class="col-6 col-md-3 mb-3"><a class="cat-tile" href="search.php?category=<?= $c['id'] ?>"><?= e($c['name']) ?></a></div>
  <?php endforeach; ?>
</div>

<?php if (setting('show_featured') == '1' && $featured): ?>
  <h4 class="mb-3"><?= t('featured') ?></h4>
  <div class="row"><?php foreach ($featured as $p) product_card($p); ?></div>
<?php endif; ?>

<h4 class="mb-3 mt-3"><?= t('latest') ?></h4>
<div class="row"><?php foreach ($latest as $p) product_card($p); ?></div>

<?php if ($recent): ?>
  <h4 class="mb-3 mt-3">Recently viewed</h4>
  <div class="row"><?php foreach ($recent as $p) product_card($p); ?></div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
