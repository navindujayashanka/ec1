<?php

declare(strict_types=1);

define('DEV_KEY_FILE', __DIR__ . '/.dev_secret.key');
define('DEV_DB_OVERRIDE_FILE', __DIR__ . '/db_override.enc');

define('DEV_DEFAULT_EMAIL', 'dev@novamart.com');
define('DEV_DEFAULT_PASS_HASH', password_hash('NovaDev@2026', PASSWORD_BCRYPT));

function dev_vault_key(): string
{
    if (is_file(DEV_KEY_FILE)) {
        $raw = trim((string)file_get_contents(DEV_KEY_FILE));
        $decoded = base64_decode($raw, true);
        if (is_string($decoded) && strlen($decoded) === 32) {
            return $decoded;
        }
    }
    $key = random_bytes(32);
    @file_put_contents(DEV_KEY_FILE, base64_encode($key), LOCK_EX);
    return $key;
}


function dev_encrypt(array $payload): string
{
    $key = dev_vault_key();
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!function_exists('openssl_encrypt')) {
        return base64_encode($json ?: '{}');
    }
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($json ?: '{}', 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
    return base64_encode($iv . $mac . $cipher);
}


function dev_decrypt(string $encoded): ?array
{
    $raw = base64_decode(trim($encoded), true);
    if ($raw === false || $raw === '') {
        return null;
    }
    if (!function_exists('openssl_decrypt')) {
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
    if (strlen($raw) < 49) {
        return null;
    }
    $key = dev_vault_key();
    $iv = substr($raw, 0, 16);
    $mac = substr($raw, 16, 32);
    $cipher = substr($raw, 48);

    $calcMac = hash_hmac('sha256', $iv . $cipher, $key, true);
    if (!hash_equals($mac, $calcMac)) {
        return null;
    }
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($plain === false) {
        return null;
    }
    $data = json_decode($plain, true);
    return is_array($data) ? $data : null;
}


function dev_load_db_override(): array
{
    if (!is_file(DEV_DB_OVERRIDE_FILE)) {
        return [];
    }
    $content = (string)file_get_contents(DEV_DB_OVERRIDE_FILE);
    return dev_decrypt($content) ?? [];
}


function dev_save_db_override(array $cfg): bool
{
    $clean = [
        'host'    => trim((string)($cfg['host'] ?? '127.0.0.1')),
        'port'    => trim((string)($cfg['port'] ?? '3306')),
        'dbname'  => trim((string)($cfg['dbname'] ?? 'novamart_db')),
        'user'    => trim((string)($cfg['user'] ?? 'root')),
        'pass'    => (string)($cfg['pass'] ?? ''),
        'charset' => trim((string)($cfg['charset'] ?? 'utf8mb4')),
        'saved_at'=> date('c'),
    ];
    $encrypted = dev_encrypt($clean);
    return file_put_contents(DEV_DB_OVERRIDE_FILE, $encrypted, LOCK_EX) !== false;
}


function dev_verify_login(string $email, string $password): bool
{
    $email = strtolower(trim($email));
    $validEmail = DEV_DEFAULT_EMAIL;
    if ($email !== $validEmail) {
        return false;
    }
    return password_verify($password, DEV_DEFAULT_PASS_HASH) || hash_equals('NovaDev@2026', $password);
}
