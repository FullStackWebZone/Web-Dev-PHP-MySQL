<?php
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$st = $pdo->prepare("SELECT p.*, c.name AS cat_name, v.name AS vendor_name
                     FROM products p
                     LEFT JOIN categories c ON c.id = p.category_id
                     LEFT JOIN vendors v ON v.id = p.vendor_id
                     WHERE p.id = ?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    die('Product not found. <a href="' . BASE_URL . 'index.php">Go home</a>');
}

// ---- handle review / question forms ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    require_login();
    if (isset($_POST['add_review'])) {
        $rating = (int)$_POST['rating'];
        $comment = trim($_POST['comment']);
        if ($rating < 1 || $rating > 5) {
            flash('danger', 'Please choose a rating between 1 and 5.');
        } else {
            // one review per user per product - update if it already exists
            $chk = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
            $chk->execute([$id, $_SESSION['user_id']]);
            if ($chk->fetch()) {
                $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE product_id = ? AND user_id = ?")
                    ->execute([$rating, $comment, $id, $_SESSION['user_id']]);
            } else {
                $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?,?,?,?)")
                    ->execute([$id, $_SESSION['user_id'], $rating, $comment]);
            }
            flash('success', 'Thanks for your review!');
        }
    }
    if (isset($_POST['add_question'])) {
        $q = trim($_POST['question']);
        if ($q !== '') {
            $pdo->prepare("INSERT INTO product_questions (product_id, user_id, question) VALUES (?,?,?)")
                ->execute([$id, $_SESSION['user_id'], $q]);
            flash('success', 'Your question was posted. The vendor will answer soon.');
        }
    }
    redirect(BASE_URL . "product.php?id=$id");
}

add_recent($id);
$page_title = $p['name'];
$page_desc = substr(strip_tags($p['description']), 0, 150);

// variations grouped by attribute: ['Size' => [rows], 'Color' => [rows]]
$vs = $pdo->prepare("SELECT * FROM product_variations WHERE product_id = ? ORDER BY attribute, id");
$vs->execute([$id]);
$variations = [];
foreach ($vs->fetchAll() as $v) {
    $variations[$v['attribute']][] = $v;
}

$rs = $pdo->prepare("SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC");
$rs->execute([$id]);
$reviews = $rs->fetchAll();
$rating = avg_rating($id);

$qs = $pdo->prepare("SELECT q.*, u.name FROM product_questions q JOIN users u ON u.id = q.user_id WHERE q.product_id = ? ORDER BY q.created_at DESC");
$qs->execute([$id]);
$questions = $qs->fetchAll();

$rel = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
$rel->execute([$p['category_id'], $id]);
$related = $rel->fetchAll();

include 'includes/header.php';
?>
<div class="row">
  <div class="col-md-5 mb-3">
    <img src="<?= product_image($p['image']) ?>" class="main-img rounded border" alt="<?= e($p['name']) ?>">
  </div>
  <div class="col-md-7">
    <h3><?= e($p['name']) ?></h3>
    <p class="mb-1"><?= stars($rating['a']) ?> <span class="text-muted">(<?= $rating['c'] ?> reviews)</span></p>
    <p class="small text-muted">Category: <?= e($p['cat_name']) ?> | Sold by: <?= e($p['vendor_name'] ? $p['vendor_name'] : 'Bazaarly') ?></p>
    <h3 class="text-primary"><?= money($p['price']) ?></h3>
    <p><?= nl2br(e($p['description'])) ?></p>

    <?php if ($p['stock'] > 0): ?>
      <p class="text-success mb-2">In stock (<?= $p['stock'] ?> left)</p>
      <form action="<?= BASE_URL ?>cart.php" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
        <?php foreach ($variations as $attr => $opts): ?>
          <div class="mb-2">
            <label class="form-label mb-0"><?= e($attr) ?></label>
            <select name="var[<?= e($attr) ?>]" class="form-select w-auto" required>
              <option value="">Choose <?= e($attr) ?></option>
              <?php foreach ($opts as $o): ?>
                <option value="<?= e($o['value']) ?>" <?= $o['stock'] < 1 ? 'disabled' : '' ?>>
                  <?= e($o['value']) ?><?= $o['stock'] < 1 ? ' (out of stock)' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endforeach; ?>
        <div class="mb-3">
          <label class="form-label mb-0">Quantity</label>
          <input type="number" name="qty" value="1" min="1" max="<?= $p['stock'] ?>" class="form-control w-auto">
        </div>
        <button class="btn btn-primary"><?= t('add_to_cart') ?></button>
        <?php if (is_logged_in()): ?>
          <a href="<?= BASE_URL ?>wishlist.php?id=<?= $p['id'] ?>" class="btn btn-outline-danger"><?= in_wishlist($p['id']) ? '♥ Remove from wishlist' : '♡ Add to wishlist' ?></a>
        <?php endif; ?>
      </form>
    <?php else: ?>
      <p class="text-danger fw-bold">Out of stock</p>
    <?php endif; ?>
  </div>
</div>

<hr class="my-4">
<div class="row">
  <div class="col-md-6">
    <h5>Customer reviews</h5>
    <?php if (!$reviews) echo '<p class="text-muted">No reviews yet. Be the first!</p>'; ?>
    <?php foreach ($reviews as $r): ?>
      <div class="border-bottom py-2">
        <strong><?= e($r['name']) ?></strong> <?= stars($r['rating']) ?>
        <small class="text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></small>
        <p class="mb-0"><?= e($r['comment']) ?></p>
      </div>
    <?php endforeach; ?>

    <?php if (is_logged_in()): ?>
      <form method="post" class="mt-3">
        <?= csrf_field() ?>
        <h6>Write a review</h6>
        <select name="rating" class="form-select w-auto mb-2" required>
          <option value="">Rating</option>
          <?php for ($i = 5; $i >= 1; $i--) echo "<option value='$i'>$i star" . ($i > 1 ? 's' : '') . "</option>"; ?>
        </select>
        <textarea name="comment" class="form-control mb-2" rows="3" placeholder="Share your experience"></textarea>
        <button name="add_review" class="btn btn-sm btn-primary">Submit review</button>
      </form>
    <?php else: ?>
      <p class="mt-3"><a href="<?= BASE_URL ?>login.php?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>">Login</a> to write a review.</p>
    <?php endif; ?>
  </div>

  <div class="col-md-6">
    <h5>Questions &amp; answers</h5>
    <?php if (!$questions) echo '<p class="text-muted">No questions yet.</p>'; ?>
    <?php foreach ($questions as $q): ?>
      <div class="border-bottom py-2">
        <strong>Q:</strong> <?= e($q['question']) ?> <small class="text-muted">- <?= e($q['name']) ?></small><br>
        <?php if ($q['answer']): ?><strong>A:</strong> <?= e($q['answer']) ?><?php else: ?><small class="text-muted">Waiting for vendor's answer</small><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (is_logged_in()): ?>
      <form method="post" class="mt-3">
        <?= csrf_field() ?>
        <textarea name="question" class="form-control mb-2" rows="2" placeholder="Ask something about this product" required></textarea>
        <button name="add_question" class="btn btn-sm btn-outline-primary">Ask question</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($related): ?>
  <h5 class="mt-4">You may also like</h5>
  <div class="row"><?php foreach ($related as $r) product_card($r); ?></div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
