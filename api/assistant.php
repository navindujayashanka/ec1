<?php
// Smart Shopping Assistant API

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';

$pdo = db();
ensure_extended_schema($pdo);
$message = trim($_POST['message'] ?? $_GET['message'] ?? '');
if ($message === '') {
    json_response(['ok' => false, 'error' => 'Please enter a message.'], 400);
}

$lower = strtolower($message);
$orderData = null;
$ordersList = [];
$offersList = [];
$actions = [];
$products = [];
$localReply = '';

// 0. Intent: Order Selector / Delayed Order / Refund / Warranty / Seasonal Offers
if (str_contains($lower, 'select my order') || str_contains($lower, 'my orders')) {
    $u = current_user();
    if ($u) {
        $st = $pdo->prepare('SELECT id, order_number, tracking_number, status, total_amount FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 5');
        $st->execute([$u['id']]);
        $ordersList = $st->fetchAll();
    } else {
        $ordersList = $pdo->query('SELECT id, order_number, tracking_number, status, total_amount FROM orders ORDER BY id DESC LIMIT 3')->fetchAll();
    }
    foreach ($ordersList as &$ol) {
        $ol['status_label'] = get_status_meta($ol['status'])['label'];
    }
    $localReply = !empty($ordersList)
        ? "Here are your recent orders. Tap any order below to inspect its live tracking timeline, report a delay, or open a refund/warranty claim:"
        : "You don't have any orders yet. Check out our Flash Deals to place your first order!";
    json_response(['ok' => true, 'reply' => $localReply, 'orders_list' => $ordersList, 'powered_by' => 'NovaMart Order Assistant']);
}

if (str_contains($lower, 'delay') || str_contains($lower, 'late')) {
    $localReply = "I'm sorry your order feels delayed! Here's what I can do right now:\n1. Open the live rider timeline to check the latest hub timestamp.\n2. Submit a priority delay/refund inquiry with full tracking.";
    $actions = [
        ['label' => '📦 Check Live Tracking', 'url' => 'track.php?t=TRK-2026-NV101'],
        ['label' => '💸 Report Delay / Refund', 'url' => 'customer/claims.php?type=refund'],
    ];
    json_response(['ok' => true, 'reply' => $localReply, 'actions' => $actions, 'powered_by' => 'NovaMart Support AI']);
}

if (str_contains($lower, 'refund') || str_contains($lower, 'return')) {
    $localReply = "Need a refund or return? You can submit a Refund Request directly in our Claims Portal and watch every step live (Submitted → Under Review → Approved → Processing → Completed).";
    $actions = [
        ['label' => '💸 Open Refund Request', 'url' => 'customer/claims.php?type=refund'],
        ['label' => '📦 View My Orders', 'url' => 'customer/dashboard.php?tab=orders'],
    ];
    json_response(['ok' => true, 'reply' => $localReply, 'actions' => $actions, 'powered_by' => 'NovaMart Support AI']);
}

if (str_contains($lower, 'warranty') || str_contains($lower, 'repair') || str_contains($lower, 'defect')) {
    $localReply = "Our Warranty Protection covers eligible electronics & gear! File a Warranty Claim below with optional photo evidence and track it on a live 5-step timeline.";
    $actions = [
        ['label' => '🛡️ Start Warranty Claim', 'url' => 'customer/claims.php?type=warranty'],
    ];
    json_response(['ok' => true, 'reply' => $localReply, 'actions' => $actions, 'powered_by' => 'NovaMart Support AI']);
}

if (str_contains($lower, 'christmas') || str_contains($lower, 'holiday') || str_contains($lower, 'offer')) {
    $offersList = $pdo->query('SELECT title, discount_text, coupon_code, link_url FROM offers WHERE is_active = 1 ORDER BY id DESC LIMIT 4')->fetchAll();
    $localReply = !empty($offersList)
        ? "Check out our live seasonal & promotional offers running right now!"
        : "There are no active seasonal banners right now, but Flash Deals are live!";
    json_response(['ok' => true, 'reply' => $localReply, 'offers' => $offersList, 'powered_by' => 'NovaMart Deals AI']);
}

// 1. Intent: Track Order (detect TRK-XXXX pattern)
if (preg_match('/(TRK-\d{4}-[A-Z0-9]+)/i', $message, $m)) {
    $trk = strtoupper($m[1]);
    $oStmt = $pdo->prepare('SELECT order_number, tracking_number, status, total_amount, city, updated_at FROM orders WHERE tracking_number = ? LIMIT 1');
    $oStmt->execute([$trk]);
    $ord = $oStmt->fetch();
    if ($ord) {
        $meta = get_status_meta($ord['status']);
        $ord['status_label'] = $meta['label'];
        $orderData = $ord;
        $localReply = "I found your order {$trk}! Current status is **{$meta['label']}** (Last updated: " . date('M d, h:i A', strtotime($ord['updated_at'])) . "). Tap the card below for the full timeline.";
    } else {
        $localReply = "I couldn't find an order with tracking number {$trk}. Please double-check the code or try TRK-2026-NV101 as a demo.";
    }
} elseif (str_contains($lower, 'track') || str_contains($lower, 'my order')) {
    $user = current_user();
    if ($user) {
        $oStmt = $pdo->prepare('SELECT order_number, tracking_number, status, total_amount, city, updated_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $oStmt->execute([$user['id']]);
        $ord = $oStmt->fetch();
        if ($ord) {
            $meta = get_status_meta($ord['status']);
            $ord['status_label'] = $meta['label'];
            $orderData = $ord;
            $localReply = "Your latest order {$ord['tracking_number']} is currently {$meta['label']}. Tap below to inspect the live timeline!";
        }
    }
    if (!$orderData) {
        $localReply = "Please share your tracking number (for example: TRK-2026-NV101) and I'll pull up its live status right away!";
    }
}

// 2. Intent: Price filter + product search
$maxPrice = null;
if (preg_match('/under\s*([0-9]+)\s*(k)?/i', $lower, $pm)) {
    $maxPrice = (float)$pm[1] * (!empty($pm[2]) ? 1000 : 1);
} elseif (preg_match('/<\s*([0-9]+)\s*(k)?/i', $lower, $pm)) {
    $maxPrice = (float)$pm[1] * (!empty($pm[2]) ? 1000 : 1);
}

$keywordMap = [
    'phone' => 'phone', 'mobile' => 'phone', 'smartphone' => 'phone',
    'earbud' => 'earbuds', 'audio' => 'earbuds', 'headset' => 'headset',
    'keyboard' => 'keyboard', 'mouse' => 'mouse', 'gaming' => 'gaming',
    'watch' => 'watch', 'smartwatch' => 'smartwatch', 'jacket' => 'jacket',
    'shoe' => 'sneakers', 'sneaker' => 'sneakers', 'lamp' => 'lamp',
    'coffee' => 'coffee', 'serum' => 'serum', 'perfume' => 'perfume',
    'power bank' => 'power', 'powerbank' => 'power', 'tablet' => 'tablet',
];

$matchedKeyword = null;
foreach ($keywordMap as $needle => $target) {
    if (str_contains($lower, $needle)) {
        $matchedKeyword = $target;
        break;
    }
}

if (!$orderData) {
    $where = ["p.status = 'active'"];
    $params = [];

    if (str_contains($lower, 'flash') || str_contains($lower, 'sale') || str_contains($lower, 'deal')) {
        $where[] = 'p.is_flash_sale = 1';
    }
    if ($maxPrice !== null && $maxPrice > 0) {
        $where[] = 'p.price <= ?';
        $params[] = $maxPrice;
    }
    if ($matchedKeyword !== null) {
        $like = '%' . $matchedKeyword . '%';
        $where[] = '(p.title LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = "SELECT p.id, p.title, p.price, p.compare_price, p.stock, p.is_flash_sale, c.name AS category_name,
                   (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
            FROM products p
            JOIN categories c ON c.id = p.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.is_flash_sale DESC, p.rating_avg DESC, p.sold_count DESC
            LIMIT 4";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    foreach ($products as &$p) {
        $p['image_url'] = product_image_url($p['primary_image'] ?? null);
    }

    if (empty($localReply)) {
        if (!empty($products)) {
            $localReply = $maxPrice
                ? "Here are top-rated picks under " . money($maxPrice) . " from our live catalog:"
                : "Here are the best matches I found in NovaMart right now:";
        } else {
            $localReply = "I couldn't find an exact match for that filter. Try asking for 'flash deals', 'phone under 50000', or 'gaming keyboard'!";
        }
    }
}

// 3. Optional Gemini AI natural language polish (fast timeout, safe fallback)
$poweredBy = 'NovaMart Smart Engine';
$finalReply = $localReply;

if (function_exists('curl_init') && defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '' && !$orderData) {
    $catalogSummary = [];
    foreach ($products as $p) {
        $catalogSummary[] = "{$p['title']} ({$p['category_name']}) - " . money($p['price']);
    }
    $contextText = !empty($catalogSummary)
        ? "Matching live store products:\n- " . implode("\n- ", $catalogSummary)
        : "No exact products matched.";

    $prompt = "You are Nova AI, a friendly concise shopping assistant for NovaMart (an online marketplace). "
            . "Answer the customer in 2 short sentences using ONLY the catalog data below when referencing items. "
            . "Customer message: {$message}\n{$contextText}";

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL)
              . ':generateContent?key=' . rawurlencode(GEMINI_API_KEY);

    $payload = json_encode([
        'contents' => [
            ['parts' => [['text' => $prompt]]],
        ],
    ]);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp && $httpCode === 200) {
        $decoded = json_decode($resp, true);
        $aiText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (is_string($aiText) && trim($aiText) !== '') {
            $finalReply = trim($aiText);
            $poweredBy = 'Nova AI';
        }
    }
}

json_response([
    'ok'         => true,
    'reply'      => $finalReply,
    'products'   => $products,
    'order'      => $orderData,
    'powered_by' => $poweredBy,
]);
