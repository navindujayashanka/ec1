<?php
// Behavior-Based Recommendations API ("Picked For You" Load More)

require_once __DIR__ . '/../includes/auth.php';

$pdo = db();
$offset = max(0, (int)($_GET['offset'] ?? 0));
$limit = max(1, min(12, (int)($_GET['limit'] ?? 6)));

$user = current_user();
$userId = $user['id'] ?? null;
$token = guest_token();

// Find preferred categories from user_activity
if ($userId) {
    $catStmt = $pdo->prepare(
        "SELECT category_id, COUNT(*) AS score
         FROM user_activity
         WHERE user_id = ? AND category_id IS NOT NULL
         GROUP BY category_id
         ORDER BY score DESC
         LIMIT 3"
    );
    $catStmt->execute([$userId]);
} else {
    $catStmt = $pdo->prepare(
        "SELECT category_id, COUNT(*) AS score
         FROM user_activity
         WHERE session_token = ? AND category_id IS NOT NULL
         GROUP BY category_id
         ORDER BY score DESC
         LIMIT 3"
    );
    $catStmt->execute([$token]);
}
$favCats = array_map('intval', $catStmt->fetchAll(PDO::FETCH_COLUMN));

$scoreSql = '(p.is_featured * 15) + (p.is_flash_sale * 10) + (p.rating_avg * 6) + (p.sold_count / 10)';
if (!empty($favCats)) {
    $catIds = implode(',', $favCats);
    $scoreSql = "(CASE WHEN p.category_id IN ({$catIds}) THEN 35 ELSE 0 END) + {$scoreSql}";
}

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, u.store_name, u.name AS seller_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE p.status = 'active'
     ORDER BY {$scoreSql} DESC, p.views_count DESC
     LIMIT :lim OFFSET :off"
);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$total = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$wishSet = wishlist_ids();

ob_start();
foreach ($products as $p) {
    include __DIR__ . '/../includes/product_card.php';
}
$html = ob_get_clean();

json_response([
    'ok'       => true,
    'html'     => $html,
    'count'    => count($products),
    'has_more' => ($offset + count($products)) < $total,
]);
