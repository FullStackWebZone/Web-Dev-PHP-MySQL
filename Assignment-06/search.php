<?php
require_once 'db.php';
$page_title = 'Search products';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$cat = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min = isset($_GET['min']) && $_GET['min'] !== '' ? (float)$_GET['min'] : null;
$max = isset($_GET['max']) && $_GET['max'] !== '' ? (float)$_GET['max'] : null;
$rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'new';
$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$per_page = 8;

$where = ["1=1"];
$params = [];
if ($q !== '') { $where[] = "(p.name LIKE ? OR p.description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($cat) { $where[] = "p.category_id = ?"; $params[] = $cat; }
if ($min !== null) { $where[] = "p.price >= ?"; $params[] = $min; }
if ($max !== null) { $where[] = "p.price <= ?"; $params[] = $max; }

$order = 'p.id DESC';
if ($sort == 'price_asc') $order = 'p.price ASC';
if ($sort == 'price_desc') $order = 'p.price DESC';
if ($sort == 'rating') $order = 'avg_r DESC';

$sql = "FROM products p LEFT JOIN reviews r ON r.product_id = p.id WHERE " . implode(' AND ', $where) . " GROUP BY p.id HAVING COALESCE(AVG(r.rating),0) >= $rating";

$cnt = $pdo->prepare("SELECT COUNT(*) FROM (SELECT p.id $sql) t");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = max(1, ceil($total / $per_page));
$offset = ($page - 1) * $per_page;

$st = $pdo->prepare("SELECT p.*, COALESCE(AVG(r.rating),0) AS avg_r $sql ORDER BY $order LIMIT $per_page OFFSET $offset");
$st->execute($params);
$products = $st->fetchAll();
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include 'includes/header.php';
?>
<div class="row">
  <div class="col-md-3 mb-3">
    <form method="get" class="card card-body">
      <h6>Filters</h6>
      <input type="hidden" name="q" value="<?= e($q) ?>">
      <label class="form-label small mb-0">Category</label>
      <select name="category" class="form-select form-select-sm mb-2">
        <option value="0">All</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <label class="form-label small mb-0">Price (INR)</label>
      <div class="d-flex gap-1 mb-2">
        <input type="number" name="min" class="form-control form-control-sm" placeholder="Min" value="<?= $min !== null ? e($min) : '' ?>">
        <input type="number" name="max" class="form-control form-control-sm" placeholder="Max" value="<?= $max !== null ? e($max) : '' ?>">
      </div>
      <label class="form-label small mb-0">Minimum rating</label>
      <select name="rating" class="form-select form-select-sm mb-2">
        <option value="0">Any</option>
        <?php for ($i = 4; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $rating == $i ? 'selected' : '' ?>><?= $i ?> stars &amp; up</option><?php endfor; ?>
      </select>
      <label class="form-label small mb-0">Sort by</label>
      <select name="sort" class="form-select form-select-sm mb-3">
        <option value="new" <?= $sort == 'new' ? 'selected' : '' ?>>Newest</option>
        <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Rating</option>
      </select>
      <button class="btn btn-primary btn-sm">Apply</button>
      <a href="search.php" class="btn btn-link btn-sm">Clear</a>
    </form>
  </div>
  <div class="col-md-9">
    <p class="text-muted"><?= $total ?> product(s) found<?= $q !== '' ? ' for "' . e($q) . '"' : '' ?></p>
    <?php if (!$products): ?>
      <div class="alert alert-warning">No products matched. Try changing the filters.</div>
    <?php endif; ?>
    <div class="row"><?php foreach ($products as $p) product_card($p); ?></div>

    <?php if ($pages > 1): ?>
    <nav><ul class="pagination">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
    <?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
