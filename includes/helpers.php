<?php
// Common helper functions used across the site

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/';
    }
    return APP_BASE_PATH . '/' . $path;
}

function money(float|int|string $amount): string
{
    // Explicitly pass all four number_format args so server locale never affects output
    return 'Rs. ' . number_format((float)$amount, 0, '.', ',');
}

function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function guest_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['guest_token'])) {
        if (!empty($_COOKIE['nm_guest']) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE['nm_guest'])) {
            $_SESSION['guest_token'] = $_COOKIE['nm_guest'];
        } else {
            $token = bin2hex(random_bytes(16));
            $_SESSION['guest_token'] = $token;
            @setcookie('nm_guest', $token, [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
    return $_SESSION['guest_token'];
}

function flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $flashes;
}

function discount_percent(float|int|string $price, float|int|string|null $comparePrice): int
{
    $p = (float)$price;
    $c = (float)($comparePrice ?? 0);
    if ($c <= $p || $c <= 0) {
        return 0;
    }
    return (int)round((($c - $p) / $c) * 100);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . time();
}

function product_image_url(?string $path): string
{
    if (!$path) {
        return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url('assets/uploads/' . ltrim($path, '/'));
}

function generate_tracking_number(): string
{
    $year = date('Y');
    $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    return "TRK-{$year}-{$rand}";
}

function generate_order_number(): string
{
    return 'NM-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

function log_activity(string $eventType, ?int $productId = null, ?int $categoryId = null, ?string $keyword = null): void
{
    try {
        $pdo = db();
        $userId = $_SESSION['user_id'] ?? null;
        $token = guest_token();
        $stmt = $pdo->prepare(
            'INSERT INTO user_activity (user_id, session_token, product_id, category_id, event_type, search_query)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $token,
            $productId,
            $categoryId,
            $eventType,
            $keyword ? mb_substr(trim($keyword), 0, 120) : null,
        ]);
    } catch (Throwable $e) {
        // Never break user flow for analytics logging
        error_log('log_activity error: ' . $e->getMessage());
    }
}

function add_notification(int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $message, $type, $link]);
    } catch (Throwable $e) {
        error_log('add_notification error: ' . $e->getMessage());
    }
}

function log_order_tracking(int $orderId, string $status, string $location, string $note, ?int $updatedBy): void
{
    $stmt = db()->prepare(
        'INSERT INTO order_tracking_logs (order_id, status, location, note, updated_by)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$orderId, $status, $location, $note, $updatedBy]);
}

// Safely validates and stores an uploaded image.

function handle_image_upload(array $file, string $subdir = 'products', int $maxBytes = 5242880): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return null;
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMime = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];
    if (!in_array($mime, $allowedMime, true)) {
        return null;
    }

    $targetDir = UPLOAD_DIR . '/' . trim($subdir, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $filename = $subdir . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return null;
    }

    return trim($subdir, '/') . '/' . $filename;
}

function cart_count(): int
{
    $pdo = db();
    $userId = $_SESSION['user_id'] ?? null;
    if ($userId) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([$userId]);
    } else {
        $token = guest_token();
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE session_token = ? AND user_id IS NULL');
        $stmt->execute([$token]);
    }
    return (int)$stmt->fetchColumn();
}

function wishlist_ids(): array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return [];
    }
    $stmt = db()->prepare('SELECT product_id FROM wishlists WHERE user_id = ?');
    $stmt->execute([$userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function get_status_meta(string $status): array
{
    return match ($status) {
        'pending'          => ['label' => 'Order Placed',        'badge' => 'amber',   'step' => 1],
        'confirmed'        => ['label' => 'Confirmed & Packed',  'badge' => 'cyan',    'step' => 2],
        'packed'           => ['label' => 'Confirmed & Packed',  'badge' => 'cyan',    'step' => 2],
        'picked_up'        => ['label' => 'Picked Up by Rider',  'badge' => 'indigo',  'step' => 3],
        'out_for_delivery' => ['label' => 'Out for Delivery',    'badge' => 'magenta', 'step' => 4],
        'delivered'        => ['label' => 'Delivered',           'badge' => 'green',   'step' => 5],
        'failed'           => ['label' => 'Delivery Failed',     'badge' => 'red',     'step' => 0],
        'cancelled'        => ['label' => 'Cancelled',           'badge' => 'red',     'step' => 0],
        default            => ['label' => ucfirst($status),      'badge' => 'slate',   'step' => 1],
    };
}

function render_stars(float $rating): string
{
    $full = (int)floor($rating);
    $half = ($rating - $full) >= 0.4 ? 1 : 0;
    $empty = max(0, 5 - $full - $half);
    $html = str_repeat('<i class="fa-solid fa-star"></i>', $full);
    if ($half) {
        $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
    }
    $html .= str_repeat('<i class="fa-regular fa-star"></i>', $empty);
    return $html;
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . 'd ago';
    }
    return date('M d, Y', strtotime($datetime));
}

function luhn_check(string $cardNumber): bool
{
    $digits = preg_replace('/\D/', '', $cardNumber) ?? '';
    $len = strlen($digits);
    if ($len < 13 || $len > 19) {
        return false;
    }
    $sum = 0;
    $alt = false;
    for ($i = $len - 1; $i >= 0; $i--) {
        $n = (int)$digits[$i];
        if ($alt) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $sum += $n;
        $alt = !$alt;
    }
    return ($sum % 10) === 0;
}

function detect_card_brand(string $cardNumber): string
{
    $d = preg_replace('/\D/', '', $cardNumber) ?? '';
    if (preg_match('/^4/', $d)) return 'Visa';
    if (preg_match('/^(5[1-5]|2[2-7])/', $d)) return 'Mastercard';
    if (preg_match('/^3[47]/', $d)) return 'Amex';
    if (preg_match('/^6(?:011|5)/', $d)) return 'Discover';
    return 'Card';
}
