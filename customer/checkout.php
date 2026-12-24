<?php
// Complete Checkout Flow

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
require_once __DIR__ . '/../includes/sri_lanka_locations.php';
$user = require_role(['customer', 'seller', 'rider', 'admin'], 'customer/login.php');

$pdo = db();
ensure_extended_schema($pdo);
$slData = sri_lanka_locations();
$stmt = $pdo->prepare(
    "SELECT ci.id, ci.product_id, ci.quantity, p.title, p.price, p.stock, p.seller_id,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
     FROM cart_items ci JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?"
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

if (empty($items)) {
    flash('warning', 'Your cart is empty. Add items before checking out.');
    redirect('index.php');
}

$addrStmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$addrStmt->execute([$user['id']]);
$addresses = $addrStmt->fetchAll();

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float)$it['price'] * (int)$it['quantity'];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $recipient = trim($_POST['recipient_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $street    = trim($_POST['street_address'] ?? '');
        $province  = trim($_POST['province'] ?? '');
        $district  = trim($_POST['district'] ?? '');
        $city      = trim($_POST['city'] ?? '');
        $delivery  = ($_POST['delivery_method'] ?? 'standard') === 'express' ? 'express' : 'standard';
        $payment   = in_array($_POST['payment_method'] ?? '', ['cod', 'card', 'bank'], true) ? $_POST['payment_method'] : 'cod';
        $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $note      = trim($_POST['customer_note'] ?? '');

        if ($recipient === '' || $phone === '' || $street === '' || $city === '') {
            $error = 'Please fill in all shipping address fields.';
        }

        $cardBrand = null;
        $cardLast4 = null;
        $txnRef = null;
        $payStatus = 'pending';
        $proofPath = null;

        if (!$error && $payment === 'card') {
            $cardNum = preg_replace('/\D/', '', $_POST['card_number'] ?? '') ?? '';
            $cardExp = trim($_POST['card_expiry'] ?? '');
            $cardCvv = trim($_POST['card_cvv'] ?? '');
            if (!luhn_check($cardNum) || $cardExp === '' || strlen($cardCvv) < 3) {
                $error = 'Invalid card details. Tip: test card 4242 4242 4242 4242 passes Luhn validation.';
            } else {
                $cardBrand = detect_card_brand($cardNum);
                $cardLast4 = substr($cardNum, -4);
                $txnRef = 'TXN-CARD-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                $payStatus = 'paid';
            }
        }

        if (!$error && $payment === 'bank') {
            $proofPath = handle_image_upload($_FILES['payment_proof'] ?? [], 'payments');
            if (!$proofPath) {
                $error = 'Please upload a valid bank transfer receipt image (JPG, PNG, WEBP, max 5MB).';
            } else {
                $txnRef = 'BANK-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                $payStatus = 'verifying';
            }
        }

        if (!$error) {
            // Re-validate coupon server-side
            $discount = 0.0;
            $appliedCoupon = null;
            if ($couponCode !== '') {
                $cStmt = $pdo->prepare(
                    "SELECT * FROM coupons WHERE code = ? AND is_active = 1
                     AND (expires_at IS NULL OR expires_at > NOW()) AND used_count < max_uses LIMIT 1"
                );
                $cStmt->execute([$couponCode]);
                $c = $cStmt->fetch();
                if ($c && $subtotal >= (float)$c['min_order']) {
                    $appliedCoupon = $c['code'];
                    $discount = $c['discount_type'] === 'percent'
                        ? round($subtotal * ((float)$c['discount_value'] / 100), 2)
                        : min($subtotal, (float)$c['discount_value']);
                    $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')->execute([$c['id']]);
                }
            }

            $shipping = $delivery === 'express'
                ? SHIPPING_EXPRESS_FEE
                : ($subtotal >= FREE_SHIPPING_THRESHOLD ? 0.0 : SHIPPING_STANDARD_FEE);
            $total = max(0, $subtotal - $discount + $shipping);

            $orderNumber = generate_order_number();
            $trackingNumber = generate_tracking_number();
            if (!$txnRef) {
                $txnRef = 'COD-' . substr($trackingNumber, -5);
            }

            try {
                $pdo->beginTransaction();

                $oIns = $pdo->prepare(
                    'INSERT INTO orders
                     (order_number, tracking_number, user_id, recipient_name, phone, shipping_address, province, district, city,
                      delivery_method, payment_method, payment_status, coupon_code, subtotal, discount_amount,
                      shipping_fee, total_amount, status, customer_note)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", ?)'
                );
                $oIns->execute([
                    $orderNumber, $trackingNumber, $user['id'], $recipient, $phone, $street, $province, $district, $city,
                    $delivery, $payment, $payStatus, $appliedCoupon, $subtotal, $discount,
                    $shipping, $total, $note ?: null,
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $oiIns = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, seller_id, title_snapshot, price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stockUpd = $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - ?), sold_count = sold_count + ? WHERE id = ?');

                foreach ($items as $it) {
                    $line = (float)$it['price'] * (int)$it['quantity'];
                    $oiIns->execute([$orderId, $it['product_id'], $it['seller_id'], $it['title'], $it['price'], $it['quantity'], $line]);
                    $stockUpd->execute([$it['quantity'], $it['quantity'], $it['product_id']]);
                    log_activity('purchase', (int)$it['product_id'], null);
                }

                $pIns = $pdo->prepare(
                    'INSERT INTO payments (order_id, user_id, method, amount, transaction_ref, card_brand, card_last4, proof_image, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $pIns->execute([$orderId, $user['id'], $payment, $total, $txnRef, $cardBrand, $cardLast4, $proofPath, $payStatus]);

                log_order_tracking(
                    $orderId,
                    'pending',
                    'NovaMart Online',
                    $payment === 'card' ? 'Order placed & card payment confirmed.' : 'Order placed successfully by customer.',
                    (int)$user['id']
                );

                // Clear cart
                $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$user['id']]);

                // Save new address if user wants
                if (!empty($_POST['save_address'])) {
                    $pdo->prepare(
                        'INSERT INTO addresses (user_id, label, recipient_name, phone, street_address, province, district, city)
                         VALUES (?, "Saved", ?, ?, ?, ?, ?, ?)'
                    )->execute([$user['id'], $recipient, $phone, $street, $province, $district, $city]);
                }

                add_notification($user['id'], 'Order Placed!', "Your order {$orderNumber} ({$trackingNumber}) has been received.", 'success', "customer/track.php?t={$trackingNumber}");

                $pdo->commit();
                flash('success', "Order {$orderNumber} placed successfully! Track it live below.");
                redirect('customer/track.php?t=' . urlencode($trackingNumber));
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Checkout failed: ' . $e->getMessage());
                $error = 'Could not complete order. Please try again.';
            }
        }
    }
}

$defaultAddr = $addresses[0] ?? null;
$pageTitle = 'Checkout — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding:30px 20px 60px;">
  <h1 class="section-title" style="margin-bottom:20px;"><i class="fa-solid fa-lock" style="color:var(--accent-cyan);"></i> Secure Checkout</h1>

  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data" id="checkoutForm" style="display:grid;grid-template-columns:1fr 370px;gap:24px;align-items:start;">
    <?= csrf_field() ?>

    <div style="display:flex;flex-direction:column;gap:20px;">
      <!-- Shipping Address -->
      <div class="card">
        <h3 style="margin-top:0;"><i class="fa-solid fa-location-dot" style="color:var(--accent-cyan);"></i> 1. Shipping Address</h3>
        <?php if (!empty($addresses)): ?>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
            <?php foreach ($addresses as $a): ?>
              <button type="button" class="btn btn-outline btn-sm"
                      onclick="fillAddr('<?= e($a['recipient_name']) ?>','<?= e($a['phone']) ?>','<?= e($a['street_address']) ?>','<?= e($a['province'] ?? 'Western') ?>','<?= e($a['district'] ?? 'Colombo') ?>','<?= e($a['city']) ?>')">
                <i class="fa-solid fa-bookmark"></i> <?= e($a['label']) ?>: <?= e($a['city']) ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Recipient Name</label>
            <input type="text" name="recipient_name" id="addrName" class="form-control" value="<?= e($defaultAddr['recipient_name'] ?? $user['name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="text" name="phone" id="addrPhone" class="form-control" value="<?= e($defaultAddr['phone'] ?? $user['phone'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Street Address</label>
          <input type="text" name="street_address" id="addrStreet" class="form-control" value="<?= e($defaultAddr['street_address'] ?? '') ?>" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Province (All 9)</label>
            <select name="province" id="addrProvince" class="form-control" required></select>
          </div>
          <div class="form-group">
            <label class="form-label">District (All 25)</label>
            <select name="district" id="addrDistrict" class="form-control" required></select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">City / Town</label>
            <select name="city" id="addrCity" class="form-control" required></select>
          </div>
          <div class="form-group">
            <label class="form-label">Delivery Note (optional)</label>
            <input type="text" name="customer_note" class="form-control" placeholder="e.g. Call before delivery">
          </div>
        </div>
        <label style="font-size:0.84rem;color:var(--text-muted);display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="save_address" value="1"> Save this address for future orders
        </label>
      </div>

      <!-- Delivery Speed -->
      <div class="card">
        <h3 style="margin-top:0;"><i class="fa-solid fa-truck-fast" style="color:var(--accent-amber);"></i> 2. Delivery Method</h3>
        <div class="form-row">
          <label class="card" style="cursor:pointer;padding:14px;display:flex;gap:10px;align-items:center;">
            <input type="radio" name="delivery_method" value="standard" checked onchange="recalcTotals()">
            <div>
              <strong>Standard Delivery</strong>
              <div style="font-size:.8rem;color:var(--text-muted);">2–4 days · <?= $subtotal >= FREE_SHIPPING_THRESHOLD ? 'FREE' : money(SHIPPING_STANDARD_FEE) ?></div>
            </div>
          </label>
          <label class="card" style="cursor:pointer;padding:14px;display:flex;gap:10px;align-items:center;">
            <input type="radio" name="delivery_method" value="express" onchange="recalcTotals()">
            <div>
              <strong>Express Priority</strong>
              <div style="font-size:.8rem;color:var(--text-muted);">Same/Next day · <?= money(SHIPPING_EXPRESS_FEE) ?></div>
            </div>
          </label>
        </div>
      </div>

      <!-- Payment Method -->
      <div class="card">
        <h3 style="margin-top:0;"><i class="fa-solid fa-credit-card" style="color:var(--accent-rose);"></i> 3. Payment Method</h3>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">
          <label class="btn btn-outline btn-sm" style="cursor:pointer;">
            <input type="radio" name="payment_method" value="cod" checked onchange="switchPay('cod')"> Cash on Delivery
          </label>
          <label class="btn btn-outline btn-sm" style="cursor:pointer;">
            <input type="radio" name="payment_method" value="card" onchange="switchPay('card')"> Debit / Credit Card
          </label>
          <label class="btn btn-outline btn-sm" style="cursor:pointer;">
            <input type="radio" name="payment_method" value="bank" onchange="switchPay('bank')"> Bank Transfer Slip
          </label>
        </div>

        <div id="payCod" class="alert alert-info" style="margin:0;">
          <i class="fa-solid fa-money-bill-wave"></i> Pay cash directly to our verified delivery rider when your parcel arrives.
        </div>

        <div id="payCard" style="display:none;">
          <div class="virtual-card">
            <div style="display:flex;justify-content:space-between;align-items:center;position:relative;z-index:2;">
              <i class="fa-solid fa-microchip" style="font-size:1.8rem;color:#fbbf24;"></i>
              <strong id="vcBrand" style="letter-spacing:1px;">CARD</strong>
            </div>
            <div id="vcNum" style="font-size:1.3rem;letter-spacing:2.5px;font-family:monospace;position:relative;z-index:2;">•••• •••• •••• ••••</div>
            <div style="display:flex;justify-content:space-between;font-size:0.82rem;position:relative;z-index:2;">
              <span><?= strtoupper(e($user['name'])) ?></span>
              <span id="vcExp">MM/YY</span>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Card Number (Demo: 4242 4242 4242 4242)</label>
            <input type="text" name="card_number" id="cardNumber" class="form-control" maxlength="19" placeholder="4242 4242 4242 4242">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Expiry (MM/YY)</label>
              <input type="text" name="card_expiry" id="cardExpiry" class="form-control" maxlength="5" placeholder="12/29">
            </div>
            <div class="form-group">
              <label class="form-label">CVV</label>
              <input type="text" name="card_cvv" class="form-control" maxlength="4" placeholder="123">
            </div>
          </div>
        </div>

        <div id="payBank" style="display:none;">
          <div class="alert alert-warning">
            Transfer to <strong>NovaMart Pvt Ltd — Meezan Bank</strong><br>
            Account: <code>0214-0105992211</code> · Upload your payment slip below for admin verification.
          </div>
          <input type="file" name="payment_proof" accept="image/*" class="form-control">
        </div>
      </div>
    </div>

    <!-- Order Summary Sidebar -->
    <aside class="card" style="position:sticky;top:94px;">
      <h3 style="margin-top:0;">Order Summary (<?= count($items) ?>)</h3>
      <div style="display:flex;flex-direction:column;gap:10px;max-height:240px;overflow-y:auto;margin-bottom:14px;">
        <?php foreach ($items as $it): ?>
          <div style="display:flex;justify-content:space-between;gap:10px;font-size:0.86rem;">
            <span style="color:var(--text-muted);"><?= (int)$it['quantity'] ?>× <?= e(mb_strimwidth($it['title'], 0, 26, '…')) ?></span>
            <strong><?= money($it['price'] * $it['quantity']) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="display:flex;gap:8px;margin-bottom:14px;">
        <input type="text" name="coupon_code" id="couponInput" class="form-control" placeholder="Coupon (NOVA10 / FLASH500)">
        <button type="button" class="btn btn-outline" id="applyCouponBtn">Apply</button>
      </div>
      <div id="couponMsg" style="font-size:0.8rem;margin-bottom:12px;"></div>

      <div style="display:flex;justify-content:space-between;color:var(--text-muted);margin-bottom:6px;">
        <span>Subtotal</span><span><?= money($subtotal) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;color:#34d399;margin-bottom:6px;">
        <span>Discount</span><span id="discountDisplay">− Rs. 0</span>
      </div>
      <div style="display:flex;justify-content:space-between;color:var(--text-muted);margin-bottom:10px;">
        <span>Shipping</span><span id="shippingDisplay"><?= money($subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_STANDARD_FEE) ?></span>
      </div>
      <hr style="border-color:var(--border);">
      <div style="display:flex;justify-content:space-between;font-size:1.3rem;font-weight:800;margin:14px 0;">
        <span>Total</span><span id="grandTotalDisplay" style="color:var(--accent-cyan);"><?= money($subtotal + ($subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_STANDARD_FEE)) ?></span>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg btn-ripple">
        <i class="fa-solid fa-check-circle"></i> Place Order
      </button>
    </aside>
  </form>
</main>

<script>window.SL_LOCATIONS = <?= json_encode($slData, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(url('assets/js/sl_locations.js')) ?>"></script>
<script>
  const SUBTOTAL = <?= json_encode($subtotal) ?>;
  const FREE_THRESH = <?= json_encode(FREE_SHIPPING_THRESHOLD) ?>;
  const STD_FEE = <?= json_encode(SHIPPING_STANDARD_FEE) ?>;
  const EXP_FEE = <?= json_encode(SHIPPING_EXPRESS_FEE) ?>;
  let currentDiscount = 0;

  const slCheckout = initSLLocations({
    provinceId: 'addrProvince',
    districtId: 'addrDistrict',
    cityId: 'addrCity',
    defaultProvince: <?= json_encode($defaultAddr['province'] ?? 'Western') ?>,
    defaultDistrict: <?= json_encode($defaultAddr['district'] ?? 'Colombo') ?>,
    defaultCity: <?= json_encode($defaultAddr['city'] ?? 'Colombo 03 (Kollupitiya)') ?>,
  });

  function fillAddr(n, p, s, prov, dist, c) {
    document.getElementById('addrName').value = n;
    document.getElementById('addrPhone').value = p;
    document.getElementById('addrStreet').value = s;
    if (slCheckout) slCheckout.setValues(prov, dist, c);
  }

  function switchPay(mode) {
    document.getElementById('payCod').style.display = mode === 'cod' ? 'block' : 'none';
    document.getElementById('payCard').style.display = mode === 'card' ? 'block' : 'none';
    document.getElementById('payBank').style.display = mode === 'bank' ? 'block' : 'none';
  }

  function recalcTotals() {
    const method = document.querySelector('input[name="delivery_method"]:checked')?.value || 'standard';
    const ship = method === 'express' ? EXP_FEE : (SUBTOTAL >= FREE_THRESH ? 0 : STD_FEE);
    const total = Math.max(0, SUBTOTAL - currentDiscount + ship);
    document.getElementById('shippingDisplay').textContent = ship === 0 ? 'FREE' : NM.money(ship);
    document.getElementById('discountDisplay').textContent = '− ' + NM.money(currentDiscount);
    document.getElementById('grandTotalDisplay').textContent = NM.money(total);
  }

  document.getElementById('applyCouponBtn')?.addEventListener('click', async () => {
    const code = document.getElementById('couponInput').value.trim();
    const msg = document.getElementById('couponMsg');
    if (!code) return;
    const res = await fetch(NM.api(`coupon.php?code=${encodeURIComponent(code)}&subtotal=${SUBTOTAL}`));
    const data = await res.json();
    if (data.ok) {
      currentDiscount = data.discount;
      msg.innerHTML = `<span style="color:#34d399;">${NM.esc(data.message)}</span>`;
      showToast(data.message, 'success');
    } else {
      currentDiscount = 0;
      msg.innerHTML = `<span style="color:#f87171;">${NM.esc(data.error)}</span>`;
    }
    recalcTotals();
  });

  document.getElementById('cardNumber')?.addEventListener('input', (e) => {
    let v = e.target.value.replace(/\D/g, '').slice(0, 16);
    e.target.value = v.replace(/(.{4})/g, '$1 ').trim();
    document.getElementById('vcNum').textContent = e.target.value || '•••• •••• •••• ••••';
    const brand = /^4/.test(v) ? 'VISA' : /^5[1-5]/.test(v) ? 'MASTERCARD' : /^3[47]/.test(v) ? 'AMEX' : 'CARD';
    document.getElementById('vcBrand').textContent = brand;
  });

  document.getElementById('cardExpiry')?.addEventListener('input', (e) => {
    let v = e.target.value.replace(/\D/g, '').slice(0, 4);
    if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
    e.target.value = v;
    document.getElementById('vcExp').textContent = v || 'MM/YY';
  });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
