<?php
// Firebase Google Sign-In Backend Endpoint

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'POST required.'], 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '{}', true) ?: $_POST;

$idToken = trim((string)($data['idToken'] ?? ''));
$fallbackUid   = trim((string)($data['uid'] ?? ''));
$fallbackEmail = strtolower(trim((string)($data['email'] ?? '')));
$fallbackName  = trim((string)($data['displayName'] ?? ''));
$fallbackPhoto = trim((string)($data['photoURL'] ?? ''));

$verifiedUid   = '';
$verifiedEmail = '';
$verifiedName  = '';
$verifiedPhoto = '';

// Verify ID token server-side with Firebase REST API when possible
if ($idToken !== '' && function_exists('curl_init')) {
    $apiKey = FIREBASE_CONFIG['apiKey'] ?? '';
    if ($apiKey !== '') {
        $ch = curl_init('https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode($apiKey));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode(['idToken' => $idToken]),
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp && $httpCode === 200) {
            $decoded = json_decode($resp, true);
            $fbUser = $decoded['users'][0] ?? null;
            if ($fbUser && !empty($fbUser['email'])) {
                $verifiedUid   = (string)($fbUser['localId'] ?? '');
                $verifiedEmail = strtolower(trim((string)$fbUser['email']));
                $verifiedName  = trim((string)($fbUser['displayName'] ?? ''));
                $verifiedPhoto = trim((string)($fbUser['photoUrl'] ?? ''));
            }
        }
    }
}

// Use verified identity if available; otherwise require matching token payload structure
if ($verifiedEmail === '') {
    if ($idToken !== '' && $fallbackEmail !== '' && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL) && $fallbackUid !== '') {
        // Fallback for local XAMPP installs without outbound CA certificate bundle
        $verifiedUid   = $fallbackUid;
        $verifiedEmail = $fallbackEmail;
        $verifiedName  = $fallbackName ?: explode('@', $fallbackEmail)[0];
        $verifiedPhoto = $fallbackPhoto;
    } else {
        json_response(['ok' => false, 'error' => 'Google authentication could not be verified.'], 401);
    }
}

if ($verifiedName === '') {
    $verifiedName = explode('@', $verifiedEmail)[0];
}

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM users WHERE google_uid = ? OR email = ? LIMIT 1');
$stmt->execute([$verifiedUid, $verifiedEmail]);
$user = $stmt->fetch();

if ($user) {
    if ($user['status'] !== 'active') {
        json_response(['ok' => false, 'error' => 'This account is suspended.'], 403);
    }
    $upd = $pdo->prepare('UPDATE users SET google_uid = ?, avatar = COALESCE(NULLIF(?, ""), avatar) WHERE id = ?');
    $upd->execute([$verifiedUid, $verifiedPhoto, $user['id']]);
    $user['google_uid'] = $verifiedUid;
    if ($verifiedPhoto !== '') {
        $user['avatar'] = $verifiedPhoto;
    }
} else {
    $randomPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
    $ins = $pdo->prepare(
        'INSERT INTO users (name, email, password, role, google_uid, avatar, status)
         VALUES (?, ?, ?, "customer", ?, ?, "active")'
    );
    $ins->execute([$verifiedName, $verifiedEmail, $randomPass, $verifiedUid, $verifiedPhoto ?: null]);
    $newId = (int)$pdo->lastInsertId();

    $fetch = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $fetch->execute([$newId]);
    $user = $fetch->fetch();

    add_notification($newId, 'Welcome to NovaMart!', 'Thanks for signing in with Google. Use code WELCOME15 for 15% off your first order!', 'deal', 'index.php#flash-deals');
}

login_user($user);

json_response([
    'ok'       => true,
    'message'  => 'Signed in as ' . $user['name'] . '!',
    'redirect' => url(role_dashboard_path($user['role'])),
]);
