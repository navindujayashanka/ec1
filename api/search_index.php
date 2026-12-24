<?php
// Local-in-Browser Search Index API

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/ensure_schema.php';

$pdo = db();
ensure_extended_schema($pdo);

$products = $pdo->query(
    "SELECT p.id, p.title, p.brand, p.tags, p.price, p.compare_price, p.is_flash_sale, p.sold_count,
            c.name AS category_name, c.slug AS category_slug,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.status = 'active'
     ORDER BY p.is_flash_sale DESC, p.sold_count DESC"
)->fetchAll();

foreach ($products as &$p) {
    $p['image_url'] = product_image_url($p['primary_image'] ?? null);
    $p['discount'] = discount_percent($p['price'], $p['compare_price'] ?? 0);
    unset($p['primary_image']);
}

$offers = $pdo->query(
    "SELECT id, title, badge, subtitle, coupon_code, discount_text, link_url, icon
     FROM offers WHERE is_active = 1 ORDER BY id DESC"
)->fetchAll();

$categories = $pdo->query('SELECT name, slug, icon FROM categories ORDER BY name ASC')->fetchAll();

$trending = ['Christmas sale', 'smartphone', 'earbuds', 'gaming keyboard', 'smartwatch', 'sneakers', 'flash deals'];

json_response([
    'ok'         => true,
    'updated_at' => time(),
    'products'   => $products,
    'offers'     => $offers,
    'categories' => $categories,
    'trending'   => $trending,
]);
