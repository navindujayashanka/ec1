<?php
// Delivery Rider One-Click Status Update API

require_once __DIR__ . '/../includes/auth.php';

$user = current_user();
if (!$user || $user['role'] !== 'rider') {
    json_response(['ok' => false, 'error' => 'Unauthorized rider session.'], 403);
}

csrf_require_json();

$orderId  = (int)($_POST['order_id'] ?? 0);
$newStatus = trim($_POST['status'] ?? '');
$location = trim($_POST['location'] ?? 'In Transit');
$note     = trim($_POST['note'] ?? '');
$codPaid  = !empty($_POST['cod_collected']) ? 1 : 0;

$allowedStatuses = ['picked_up', 'out_for_delivery', 'delivered', 'failed'];
if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
    json_response(['ok' => false, 'error' => 'Invalid order or status transition.'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND rider_id = ? LIMIT 1');
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not assigned to you.'], 404);
}

$proofPath = null;
if (!empty($_FILES['proof_image']['name'])) {
    $proofPath = handle_image_upload($_FILES['proof_image'], 'deliveries');
}

$defaultNotes = [
    'picked_up'        => 'Parcel picked up from warehouse hub by rider ' . $user['name'] . '.',
    'out_for_delivery' => 'Rider is heading to the customer delivery address.',
    'delivered'        => 'Parcel delivered safely to recipient.',
    'failed'           => 'Delivery attempt unsuccessful. Customer unavailable.',
];

$finalNote = $note !== '' ? $note : $defaultNotes[$newStatus];
$paymentStatus = $order['payment_status'];
if ($newStatus === 'delivered' && $order['payment_method'] === 'cod' && $codPaid) {
    $paymentStatus = 'paid';
    $pdo->prepare('UPDATE payments SET status = "paid" WHERE order_id = ?')->execute([$orderId]);
}

$upd = $pdo->prepare(
    'UPDATE orders
     SET status = ?,
         cod_collected = IF(? = 1, 1, cod_collected),
         payment_status = ?,
         delivery_proof = COALESCE(?, delivery_proof)
     WHERE id = ?'
);
$upd->execute([$newStatus, $codPaid, $paymentStatus, $proofPath, $orderId]);

log_order_tracking($orderId, $newStatus, $location ?: 'Delivery Zone', $finalNote, (int)$user['id']);

$meta = get_status_meta($newStatus);
add_notification(
    (int)$order['user_id'],
    'Order ' . $meta['label'],
    "Tracking {$order['tracking_number']}: {$finalNote}",
    $newStatus === 'delivered' ? 'success' : ($newStatus === 'failed' ? 'warning' : 'info'),
    'customer/track.php?t=' . $order['tracking_number']
);

json_response([
    'ok'      => true,
    'status'  => $newStatus,
    'label'   => $meta['label'],
    'badge'   => $meta['badge'],
    'message' => "Updated {$order['tracking_number']} to {$meta['label']}!",
]);
