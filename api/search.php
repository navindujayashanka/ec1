<?php
// Smart Auto-Suggest Search API

require_once __DIR__ . '/../includes/helpers.php';

$pdo = db();
$q = trim($_GET['q'] ?? '');

// Fetch top trending search keywords
$trendStmt = $pdo->query(
    "SELECT search_query, COUNT(*) AS cnt
     FROM user_activity
     WHERE event_type = 'search' AND search_query IS NOT NULL AND search_query <> ''
     GROUP BY search_query
     ORDER BY cnt DESC, MAX(created_at) DESC
     LIMIT 6"
);
$trending = $trendStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($trending)) {
    $trending = ['smartphone', 'earbuds', 'keyboard', 'smartwatch', 'sneakers'];
}

$products = [];
if ($q !== '') {
    log_activity('search', null, null, $q);
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare(
        "SELECT p.id, p.title, p.brand, p.price, p.compare_price, c.name AS category_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'active'
           AND (p.title LIKE ? OR p.brand LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)
         ORDER BY p.sold_count DESC, p.views_count DESC
         LIMIT 8"
    );
    $stmt->execute([$like, $like, $like, $like]);
    $products = $stmt->fetchAll();
} else {
    $stmt = $pdo->query(
        "SELECT p.id, p.title, p.brand, p.price, p.compare_price, c.name AS category_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'active'
         ORDER BY p.is_flash_sale DESC, p.sold_count DESC
         LIMIT 5"
    );
    $products = $stmt->fetchAll();
}

foreach ($products as &$p) {
    $p['image_url'] = product_image_url($p['primary_image'] ?? null);
}

json_response([
    'ok'       => true,
    'query'    => $q,
    'trending' => $trending,
    'products' => $products,
]);
