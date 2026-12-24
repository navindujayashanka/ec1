<?php
// Live Order Tracking AJAX API (used for auto-polling timelines)

require_once __DIR__ . '/../includes/helpers.php';

$tracking = trim($_GET['t'] ?? '');
if ($tracking === '') {
    json_response(['ok' => false, 'error' => 'Tracking number is required.'], 400);
}

$pdo = db();
$stmt = $pdo->prepare(
    "SELECT o.*, u.name AS rider_name, u.phone AS rider_phone, u.vehicle_info AS rider_vehicle
     FROM orders o
     LEFT JOIN users u ON u.id = o.rider_id
     WHERE o.tracking_number = ? OR o.order_number = ?
     LIMIT 1"
);
$stmt->execute([$tracking, $tracking]);
$order = $stmt->fetch();

if (!$order) {
    json_response(['ok' => false, 'error' => 'No order found with that tracking number.'], 404);
}

$logsStmt = $pdo->prepare(
    "SELECT l.status, l.location, l.note, l.created_at, u.name AS actor_name, u.role AS actor_role
     FROM order_tracking_logs l
     LEFT JOIN users u ON u.id = l.updated_by
     WHERE l.order_id = ?
     ORDER BY l.created_at DESC, l.id DESC"
);
$logsStmt->execute([$order['id']]);
$logs = $logsStmt->fetchAll();

$meta = get_status_meta($order['status']);

json_response([
    'ok'    => true,
    'order' => [
        'order_number'    => $order['order_number'],
        'tracking_number' => $order['tracking_number'],
        'status'          => $order['status'],
        'status_label'    => $meta['label'],
        'step'            => $meta['step'],
        'badge'           => $meta['badge'],
        'city'            => $order['city'],
        'total_amount'    => (float)$order['total_amount'],
        'payment_method'  => strtoupper($order['payment_method']),
        'payment_status'  => ucfirst($order['payment_status']),
        'rider_name'      => $order['rider_name'],
        'rider_phone'     => $order['rider_phone'],
        'rider_vehicle'   => $order['rider_vehicle'],
        'updated_at'      => $order['updated_at'],
    ],
    'logs' => $logs,
]);
