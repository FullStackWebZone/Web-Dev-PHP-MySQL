<?php
// generates sitemap.xml dynamically from products + categories
require_once 'db.php';
header('Content-Type: application/xml; charset=utf-8');
$base = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . BASE_URL;
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
echo "<url><loc>{$base}index.php</loc></url>\n";
echo "<url><loc>{$base}contact.php</loc></url>\n";
foreach ($pdo->query("SELECT id FROM categories") as $c) {
    echo "<url><loc>{$base}search.php?category={$c['id']}</loc></url>\n";
}
foreach ($pdo->query("SELECT id, name, created_at FROM products") as $p) {
    echo "<url><loc>" . (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . product_url($p) . "</loc><lastmod>" . date('Y-m-d', strtotime($p['created_at'])) . "</lastmod></url>\n";
}
echo '</urlset>';
