<?php
// Full Shopping Cart Page

require_once __DIR__ . '/../includes/auth.php';

$pdo = db();
$user = current_user();
$userId = $user['id'] ?? null;
$token = guest_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $action = $_POST['action'] ?? '';
    $cartId = (int)($_POST['cart_id'] ?? 0);
    if ($action === 'update') {
        $qty = max(0, min(50, (int)($_POST['quantity'] ?? 1)));
        if ($qty === 0) {
            $sql = $userId ? 'DELETE FROM cart_items WHERE id = ? AND user_id = ?' : 'DELETE FROM cart_items WHERE id = ? AND session_token = ? AND user_id IS NULL';
            $pdo->prepare($sql)->execute([$cartId, $userId ?: $token]);
        } else {
            $sql = $userId ? 'UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?' : 'UPDATE cart_items SET quantity = ? WHERE id = ? AND session_token = ? AND user_id IS NULL';
            $pdo->prepare($sql)->execute([$qty, $cartId, $userId ?: $token]);
        }
    } elseif ($action === 'remove') {
        $sql = $userId ? 'DELETE FROM cart_items WHERE id = ? AND user_id = ?' : 'DELETE FROM cart_items WHERE id = ? AND session_token = ? AND user_id IS NULL';
        $pdo->prepare($sql)->execute([$cartId, $userId ?: $token]);
    }
    redirect('customer/cart.php');
}

if ($userId) {
    $stmt = $pdo->prepare(
        "SELECT ci.id, ci.product_id, ci.quantity, p.title, p.price, p.stock,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM cart_items ci JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = ? ORDER BY ci.id DESC"
    );
    $stmt->execute([$userId]);
} else {
    $stmt = $pdo->prepare(
        "SELECT ci.id, ci.product_id, ci.quantity, p.title, p.price, p.stock,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM cart_items ci JOIN products p ON p.id = ci.product_id
         WHERE ci.session_token = ? AND ci.user_id IS NULL ORDER BY ci.id DESC"
    );
    $stmt->execute([$token]);
}
$items = $stmt->fetchAll();

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float)$it['price'] * (int)$it['quantity'];
}
$shipping = $subtotal >= FREE_SHIPPING_THRESHOLD || $subtotal === 0.0 ? 0.0 : SHIPPING_STANDARD_FEE;

$pageTitle = 'Shopping Cart — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding:32px 20px 60px;">
  <h1 class="section-title" style="margin-bottom:22px;"><i class="fa-solid fa-cart-shopping" style="color:var(--accent-cyan);"></i> Shopping Cart</h1>

  <?php if (empty($items)): ?>
    <div class="card" style="text-align:center;padding:64px 20px;">
      <i class="fa-solid fa-bag-shopping" style="font-size:3rem;color:var(--text-subtle);margin-bottom:14px;"></i>
      <h2>Your cart is empty</h2>
      <p style="color:var(--text-muted);">Explore our flash deals and AI-curated recommendations.</p>
      <a href="<?= e(url('index.php')) ?>" class="btn btn-primary btn-lg">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="card table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Price</th>
              <th>Qty</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:12px;">
                    <img src="<?= e(product_image_url($it['primary_image'])) ?>" alt="" style="width:60px;height:60px;border-radius:10px;object-fit:cover;">
                    <a href="<?= e(url('product.php?id=' . $it['product_id'])) ?>" style="font-weight:700;"><?= e($it['title']) ?></a>
                  </div>
                </td>
                <td><?= money($it['price']) ?></td>
                <td>
                  <form method="post" style="display:inline-flex;align-items:center;gap:6px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="cart_id" value="<?= (int)$it['id'] ?>">
                    <input type="number" name="quantity" min="1" max="<?= max(1, (int)$it['stock']) ?>" value="<?= (int)$it['quantity'] ?>" class="form-control" style="width:70px;padding:6px 8px;">
                    <button type="submit" class="btn btn-outline btn-sm">Set</button>
                  </form>
                </td>
                <td style="font-weight:700;color:var(--accent-cyan);"><?= money($it['price'] * $it['quantity']) ?></td>
                <td>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="cart_id" value="<?= (int)$it['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="card">
        <h3 style="margin-top:0;">Order Summary</h3>
        <div style="display:flex;justify-content:space-between;margin-bottom:10px;color:var(--text-muted);">
          <span>Subtotal</span><span><?= money($subtotal) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:10px;color:var(--text-muted);">
          <span>Estimated Shipping</span><span><?= $shipping == 0 ? '<strong style="color:#34d399;">FREE</strong>' : money($shipping) ?></span>
        </div>
        <hr style="border-color:var(--border);margin:14px 0;">
        <div style="display:flex;justify-content:space-between;font-size:1.25rem;font-weight:800;margin-bottom:18px;">
          <span>Total</span><span style="color:var(--accent-cyan);"><?= money($subtotal + $shipping) ?></span>
        </div>
        <a href="<?= e(url('customer/checkout.php')) ?>" class="btn btn-primary btn-block btn-lg btn-ripple">
          Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
        </a>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-ghost btn-block btn-sm" style="margin-top:8px;">Continue Shopping</a>
      </div>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
