<?php
// Coupon Validation AJAX API

require_once __DIR__ . '/../includes/helpers.php';

$code = strtoupper(trim($_GET['code'] ?? $_POST['code'] ?? ''));
$subtotal = max(0.0, (float)($_GET['subtotal'] ?? $_POST['subtotal'] ?? 0));

if ($code === '') {
    json_response(['ok' => false, 'error' => 'Please enter a coupon code.'], 400);
}

$stmt = db()->prepare(
    "SELECT * FROM coupons
     WHERE code = ? AND is_active = 1
       AND (expires_at IS NULL OR expires_at > NOW())
       AND used_count < max_uses
     LIMIT 1"
);
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    json_response(['ok' => false, 'error' => 'Invalid or expired coupon code.'], 404);
}

if ($subtotal < (float)$coupon['min_order']) {
    json_response([
        'ok'    => false,
        'error' => 'Minimum order of ' . money($coupon['min_order']) . ' required for this coupon.',
    ], 400);
}

$discount = $coupon['discount_type'] === 'percent'
    ? round($subtotal * ((float)$coupon['discount_value'] / 100), 2)
    : min($subtotal, (float)$coupon['discount_value']);

json_response([
    'ok'       => true,
    'code'     => $coupon['code'],
    'type'     => $coupon['discount_type'],
    'value'    => (float)$coupon['discount_value'],
    'discount' => $discount,
    'message'  => "Coupon {$coupon['code']} applied! You save " . money($discount) . '.',
]);
