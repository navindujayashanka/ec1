<?php
// Shopping Cart AJAX API (GET / ADD / UPDATE / REMOVE)

require_once __DIR__ . '/../includes/auth.php';

$pdo = db();
$action = $_REQUEST['action'] ?? 'get';
$user = current_user();
$userId = $user['id'] ?? null;
$token = guest_token();

if ($action === 'get') {
    if ($userId) {
        $stmt = $pdo->prepare(
            "SELECT ci.id, ci.product_id, ci.quantity, p.title, p.price, p.stock,
                    (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.user_id = ?
             ORDER BY ci.id DESC"
        );
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT ci.id, ci.product_id, ci.quantity, p.title, p.price, p.stock,
                    (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.session_token = ? AND ci.user_id IS NULL
             ORDER BY ci.id DESC"
        );
        $stmt->execute([$token]);
    }

    $items = $stmt->fetchAll();
    $subtotal = 0.0;
    $count = 0;
    foreach ($items as &$it) {
        $it['image_url'] = product_image_url($it['primary_image'] ?? null);
        $it['line_total'] = (float)$it['price'] * (int)$it['quantity'];
        $subtotal += $it['line_total'];
        $count += (int)$it['quantity'];
    }

    json_response([
        'ok'       => true,
        'items'    => $items,
        'subtotal' => $subtotal,
        'count'    => $count,
    ]);
}

csrf_require_json();

if ($action === 'add') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, min(50, (int)($_POST['quantity'] ?? 1)));

    $pStmt = $pdo->prepare("SELECT id, title, stock, category_id FROM products WHERE id = ? AND status = 'active' LIMIT 1");
    $pStmt->execute([$productId]);
    $product = $pStmt->fetch();
    if (!$product) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
    }
    if ((int)$product['stock'] <= 0) {
        json_response(['ok' => false, 'error' => 'Sorry, this product is out of stock.'], 400);
    }

    if ($userId) {
        $chk = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
        $chk->execute([$userId, $productId]);
        $existing = $chk->fetch();
        if ($existing) {
            $newQty = min((int)$product['stock'], (int)$existing['quantity'] + $qty);
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
        } else {
            $newQty = min((int)$product['stock'], $qty);
            $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)')->execute([$userId, $productId, $newQty]);
        }
    } else {
        $chk = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE session_token = ? AND user_id IS NULL AND product_id = ? LIMIT 1');
        $chk->execute([$token, $productId]);
        $existing = $chk->fetch();
        if ($existing) {
            $newQty = min((int)$product['stock'], (int)$existing['quantity'] + $qty);
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
        } else {
            $newQty = min((int)$product['stock'], $qty);
            $pdo->prepare('INSERT INTO cart_items (session_token, product_id, quantity) VALUES (?, ?, ?)')->execute([$token, $productId, $newQty]);
        }
    }

    log_activity('cart', $productId, (int)$product['category_id']);

    json_response([
        'ok'      => true,
        'count'   => cart_count(),
        'message' => 'Added "' . mb_strimwidth($product['title'], 0, 32, '...') . '" to cart!',
    ]);
}

if ($action === 'update') {
    $cartId = (int)($_POST['cart_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 1);

    if ($qty <= 0) {
        if ($userId) {
            $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([$cartId, $userId]);
        } else {
            $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND session_token = ? AND user_id IS NULL')->execute([$cartId, $token]);
        }
    } else {
        $qty = min(50, $qty);
        if ($userId) {
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?')->execute([$qty, $cartId, $userId]);
        } else {
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND session_token = ? AND user_id IS NULL')->execute([$qty, $cartId, $token]);
        }
    }

    json_response(['ok' => true, 'count' => cart_count()]);
}

if ($action === 'remove') {
    $cartId = (int)($_POST['cart_id'] ?? 0);
    if ($userId) {
        $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([$cartId, $userId]);
    } else {
        $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND session_token = ? AND user_id IS NULL')->execute([$cartId, $token]);
    }
    json_response(['ok' => true, 'count' => cart_count()]);
}

json_response(['ok' => false, 'error' => 'Invalid cart action.'], 400);
