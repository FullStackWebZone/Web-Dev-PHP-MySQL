</main>
<footer class="site-footer mt-5 py-4">
  <div class="container">
    <div class="row">
      <div class="col-md-5 mb-3">
        <h5><?= e(setting('site_name')) ?></h5>
        <p class="small mb-0"><?= e(setting('site_tagline')) ?></p>
      </div>
      <div class="col-md-3 mb-3">
        <h6>Quick links</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= BASE_URL ?>index.php">Home</a></li>
          <li><a href="<?= BASE_URL ?>search.php">All products</a></li>
          <li><a href="<?= BASE_URL ?>contact.php">Contact us</a></li>
          <li><a href="<?= BASE_URL ?>sitemap.php">Sitemap</a></li>
        </ul>
      </div>
      <div class="col-md-4 mb-3">
        <h6>Newsletter</h6>
        <form action="<?= BASE_URL ?>subscribe.php" method="post" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="email" name="email" class="form-control form-control-sm" placeholder="Your email" required>
          <button class="btn btn-warning btn-sm">Subscribe</button>
        </form>
      </div>
    </div>
    <hr>
    <p class="small text-center mb-0">&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?>. Final project - Web Dev with PHP/MySQL.</p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
