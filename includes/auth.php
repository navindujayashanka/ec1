<?php
// Login session and role checks

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    if (empty($_SESSION['user_id'])) {
        $cached = null;
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, phone, role, avatar, store_name, status, google_uid, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
        $cached = null;
        return null;
    }
    $cached = $user;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_role(): ?string
{
    $u = current_user();
    return $u['role'] ?? null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $guestToken = guest_token();

    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['name'];

    // Merge guest cart into authenticated user cart
    merge_guest_cart($guestToken, (int)$user['id']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function merge_guest_cart(string $guestToken, int $userId): void
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, product_id, quantity FROM cart_items WHERE session_token = ? AND user_id IS NULL');
    $stmt->execute([$guestToken]);
    $guestItems = $stmt->fetchAll();

    foreach ($guestItems as $item) {
        $check = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
        $check->execute([$userId, $item['product_id']]);
        $existing = $check->fetch();

        if ($existing) {
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = quantity + ? WHERE id = ?');
            $upd->execute([$item['quantity'], $existing['id']]);
            $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ?');
            $del->execute([$item['id']]);
        } else {
            $upd = $pdo->prepare('UPDATE cart_items SET user_id = ?, session_token = NULL WHERE id = ?');
            $upd->execute([$userId, $item['id']]);
        }
    }
}

function require_role(string|array $roles, string $loginRedirect = 'customer/login.php'): array
{
    $user = current_user();
    $allowed = is_array($roles) ? $roles : [$roles];

    if (!$user || !in_array($user['role'], $allowed, true)) {
        flash('warning', 'Please sign in with an authorized account to continue.');
        redirect($loginRedirect);
    }

    return $user;
}

function role_dashboard_path(string $role): string
{
    return match ($role) {
        'admin'  => 'admin/dashboard.php',
        'staff'  => 'staff/dashboard.php',
        'seller' => 'seller/dashboard.php',
        'rider'  => 'rider/dashboard.php',
        default  => 'customer/dashboard.php',
    };
}
