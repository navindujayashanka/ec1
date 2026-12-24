<?php
// Wishlist Toggle AJAX API

require_once __DIR__ . '/../includes/auth.php';

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'auth_required' => true, 'error' => 'Sign in required.'], 401);
}

csrf_require_json();

$productId = (int)($_POST['product_id'] ?? 0);
if ($productId <= 0) {
    json_response(['ok' => false, 'error' => 'Invalid product.'], 400);
}

$pdo = db();
$chk = $pdo->prepare('SELECT id FROM wishlists WHERE user_id = ? AND product_id = ? LIMIT 1');
$chk->execute([$user['id'], $productId]);
$exists = $chk->fetchColumn();

if ($exists) {
    $pdo->prepare('DELETE FROM wishlists WHERE id = ?')->execute([$exists]);
    $saved = false;
} else {
    $pdo->prepare('INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)')->execute([$user['id'], $productId]);
    $pCat = $pdo->prepare('SELECT category_id FROM products WHERE id = ?');
    $pCat->execute([$productId]);
    log_activity('wishlist', $productId, (int)$pCat->fetchColumn());
    $saved = true;
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = ?');
$countStmt->execute([$user['id']]);

json_response([
    'ok'    => true,
    'saved' => $saved,
    'count' => (int)$countStmt->fetchColumn(),
]);
