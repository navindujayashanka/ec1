<?php
// NovaMart Developer Control Panel (developer.php)
// Works with OR without a database connection.

declare(strict_types=1);

// ── Bootstrap: only the vault + helpers (no DB touch yet) ──────────────────
require_once __DIR__ . '/config/db.php';     // defines constants, DEV_* constants
require_once __DIR__ . '/config/dev_vault.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/ensure_schema.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Helpers scoped to this page ────────────────────────────────────────────
function e(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function dev_url(string $path = ''): string {
    $path = ltrim($path, '/');
    return APP_BASE_PATH . ($path === '' ? '/' : '/' . $path);
}

function dev_redirect(string $path): never {
    header('Location: ' . dev_url($path));
    exit;
}

// ── Try DB connection (non-fatal) ──────────────────────────────────────────
$dbConnected = false;
$dbError     = '';
try {
    $pdo = db();
    $dbConnected = true;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

// ── Dev session variables ──────────────────────────────────────────────────
$devError  = '';
$devNotice = '';

// Handle Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['dev_authenticated'], $_SESSION['dev_email']);
    dev_redirect('developer.php');
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'dev_login') {
    if (!csrf_verify()) {
        $devError = 'Security token expired. Refresh and try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        if (dev_verify_login($email, $pass)) {
            session_regenerate_id(true);
            $_SESSION['dev_authenticated'] = true;
            $_SESSION['dev_email'] = strtolower($email);
            dev_redirect('developer.php');
        } else {
            $devError = 'Invalid developer credentials.';
        }
    }
}

$isDev = !empty($_SESSION['dev_authenticated']);

// Handle Developer Actions (authenticated + DB required)
if ($isDev && $_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';

    // ── SQL config save/reset: no live DB needed ──────────────────────────
    if ($act === 'save_sql') {
        $cfg = [
            'host'    => trim((string)($_POST['db_host']    ?? '127.0.0.1')),
            'port'    => trim((string)($_POST['db_port']    ?? '3306')),
            'dbname'  => trim((string)($_POST['db_name']    ?? 'novamart_db')),
            'user'    => trim((string)($_POST['db_user']    ?? 'root')),
            'pass'    => (string)($_POST['db_pass']         ?? ''),
            'charset' => trim((string)($_POST['db_charset'] ?? 'utf8mb4')),
        ];
        // Test the new credentials before saving
        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $cfg['host'], $cfg['port'], $cfg['dbname'], $cfg['charset']);
            new PDO($dsn, $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            if (dev_save_db_override($cfg)) {
                // Re-attempt connection with new creds
                $dbConnected = true;
                $dbError     = '';
                try { $pdo = db(); } catch (Throwable $ex) { /* already saved — will work on reload */ }
                $devNotice = 'SQL connection verified & saved (AES-256-CBC encrypted). Reload the page to apply.';
            } else {
                $devError = 'Could not write encrypted override file. Check folder permissions on config/.';
            }
        } catch (Throwable $ex) {
            $devError = 'Connection test failed: ' . $ex->getMessage();
        }

    } elseif ($act === 'reset_sql') {
        if (is_file(DEV_DB_OVERRIDE_FILE)) {
            @unlink(DEV_DB_OVERRIDE_FILE);
        }
        $devNotice = 'Encrypted SQL override removed. Reverted to config/db.php defaults.';

    // ── All actions below require a live DB ───────────────────────────────
    } elseif (!$dbConnected) {
        $devError = 'This action requires a database connection. Configure your SQL credentials above first.';

    } elseif ($act === 'add_demo_data') {
        try {
            ensure_extended_schema($pdo);

            $offers = [
                ['🎄 Christmas Mega Sale', 'HOLIDAY SPECIAL', 'Save big on electronics, gaming gear, winter jackets & gifts this season!', 'NOVA10', 'UP TO 55% OFF', 'linear-gradient(135deg, #b91c1c 0%, #065f46 100%)', 'fa-sleigh', 'category.php?flash=1'],
                ['🎁 New Year Tech Drop', 'SEASONAL OFFER', 'Smartphones, ANC earbuds & smartwatches with bonus flash vouchers.', 'FLASH500', 'FLAT RS. 500 OFF', 'linear-gradient(135deg, #06b6d4 0%, #6366f1 100%)', 'fa-champagne-glasses', 'category.php?slug=electronics'],
                ['🔥 Weekend Free Express', 'LIMITED TIME', 'Unlock free express doorstep delivery on all orders above Rs. 3,000.', 'WELCOME15', 'EXTRA 15% OFF', 'linear-gradient(135deg, #ec4899 0%, #f59e0b 100%)', 'fa-bolt', 'category.php?slug=fashion'],
                ['🎮 Gamer Winter Carnival', 'BUNDLE DEAL', 'RGB keyboards, 7.1 headsets & ultra-light mice at record-low prices.', 'FLASH500', 'UP TO 40% OFF', 'linear-gradient(135deg, #4f46e5 0%, #ec4899 100%)', 'fa-gamepad', 'category.php?slug=gaming'],
            ];
            $oChk = $pdo->prepare('SELECT COUNT(*) FROM offers WHERE title = ?');
            $oIns = $pdo->prepare('INSERT INTO offers (title, badge, subtitle, coupon_code, discount_text, theme_gradient, icon, link_url, is_active, is_demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)');
            $addedOffers = 0;
            foreach ($offers as $of) {
                $oChk->execute([$of[0]]);
                if ((int)$oChk->fetchColumn() === 0) {
                    $oIns->execute($of);
                    $addedOffers++;
                }
            }

            $sellerId = (int)($pdo->query("SELECT id FROM users WHERE role='seller' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);
            $catId    = (int)($pdo->query("SELECT id FROM categories ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);
            $demoProducts = [
                ['Christmas Gift Box Smart Bundle', 'christmas-gift-box-demo', 'NovaGift', 'christmas,holiday,gift,bundle,offer', 'Limited edition holiday smart bundle with wireless mini speaker, RGB desk strip, and warm ceramic mug.', 4999.00, 8999.00, 22, 'https://images.unsplash.com/photo-1512909006721-3d6018887383?auto=format&fit=crop&w=900&q=80'],
                ['Winter Arctic Thermal Hoodie', 'winter-arctic-hoodie-demo', 'UrbanEdge', 'winter,christmas,hoodie,fashion,warm', 'Heavyweight fleece-lined oversized hoodie crafted for chilly winter nights and festive gifting.', 3799.00, 5999.00, 18, 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=80'],
                ['LED Fairy Curtain Smart Lights (300 LEDs)', 'led-fairy-smart-lights-demo', 'LumiHome', 'christmas,lights,decor,led,room', 'App-controlled warm white & RGB curtain lights with 8 animated festive modes and USB power.', 2199.00, 3899.00, 35, 'https://images.unsplash.com/photo-1543589077-47d81606c1bf?auto=format&fit=crop&w=900&q=80'],
            ];
            $pChk = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
            $pIns = $pdo->prepare('INSERT INTO products (seller_id, category_id, title, slug, brand, tags, description, price, compare_price, stock, sold_count, views_count, rating_avg, rating_count, is_flash_sale, flash_end, is_featured, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 24, 150, 4.90, 18, 1, DATE_ADD(NOW(), INTERVAL 48 HOUR), 1, "active")');
            $imgIns = $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, 1)');
            $addedProds = 0;
            foreach ($demoProducts as $dp) {
                $pChk->execute([$dp[1]]);
                if (!$pChk->fetch()) {
                    $pIns->execute([$sellerId, $catId, $dp[0], $dp[1], $dp[2], $dp[3], $dp[4], $dp[5], $dp[6], $dp[7]]);
                    $imgIns->execute([(int)$pdo->lastInsertId(), $dp[8]]);
                    $addedProds++;
                }
            }

            $addedClaims = 0;
            $firstOrder  = $pdo->query('SELECT id, user_id FROM orders ORDER BY id ASC LIMIT 1')->fetch();
            if ($firstOrder) {
                $cChk = $pdo->prepare('SELECT id FROM after_sales_claims WHERE claim_number = ?');
                $cChk->execute(['CLM-DEMO-R901']);
                if (!$cChk->fetch()) {
                    $pdo->prepare('INSERT INTO after_sales_claims (claim_number, order_id, user_id, type, reason, description, refund_amount, status, resolution_note) VALUES ("CLM-DEMO-R901", ?, ?, "refund", "Delayed Delivery Demo", "Sample delayed order refund request created via Developer Panel.", 550.00, "under_review", "Checking courier hub logs.")')
                        ->execute([$firstOrder['id'], $firstOrder['user_id']]);
                    $cid = (int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO claim_tracking_logs (claim_id, status, note) VALUES (?, "submitted", "Claim submitted via demo seed."), (?, "under_review", "Assigned to customer care specialist.")')
                        ->execute([$cid, $cid]);
                    $addedClaims++;
                }
            }

            $devNotice = "Demo data added! (+{$addedOffers} offers, +{$addedProds} seasonal products, +{$addedClaims} claims)";
        } catch (Throwable $ex) {
            $devError = 'Failed to add demo data: ' . $ex->getMessage();
        }

    } elseif ($act === 'remove_demo_data') {
        try {
            ensure_extended_schema($pdo);
            $dOffers = $pdo->exec('DELETE FROM offers WHERE is_demo = 1');
            $dProds  = $pdo->exec("DELETE FROM products WHERE slug LIKE '%-demo'");
            $dClaims = $pdo->exec("DELETE FROM after_sales_claims WHERE claim_number LIKE 'CLM-DEMO-%'");
            $devNotice = "Demo data removed! (-{$dOffers} demo offers, -{$dProds} demo products, -{$dClaims} demo claims)";
        } catch (Throwable $ex) {
            $devError = 'Failed to remove demo data: ' . $ex->getMessage();
        }

    } elseif ($act === 'clear_all_offers') {
        try {
            ensure_extended_schema($pdo);
            $pdo->exec('DELETE FROM offers');
            $devNotice = 'All promotional offers cleared.';
        } catch (Throwable $ex) {
            $devError = $ex->getMessage();
        }

    } elseif ($act === 'sync_schema') {
        try {
            ensure_extended_schema($pdo);
            $devNotice = 'Extended schema verified (`offers`, `after_sales_claims`, `claim_tracking_logs`).';
        } catch (Throwable $ex) {
            $devError = $ex->getMessage();
        }
    }
}

// ── Collect table stats (only when DB is up) ───────────────────────────────
$tableStats    = [];
$overrideActive = is_file(DEV_DB_OVERRIDE_FILE);
if ($isDev && $dbConnected) {
    try {
        ensure_extended_schema($pdo);
        foreach (['users','categories','products','offers','coupons','orders','payments','after_sales_claims','claim_tracking_logs','reviews','user_activity'] as $tbl) {
            try {
                $tableStats[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
            } catch (Throwable $ex) {
                $tableStats[$tbl] = -1;
            }
        }
    } catch (Throwable $ex) {
        // ignore — DB stats are best-effort
    }
}

// ── Current DB config (use override if present, else defaults) ─────────────
$currentDb = dev_load_db_override() ?: [
    'host'    => DB_HOST,
    'port'    => DB_PORT,
    'dbname'  => DB_NAME,
    'user'    => DB_USER,
    'pass'    => DB_PASS,
    'charset' => DB_CHARSET,
];

$pageTitle = 'Developer Console — ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="<?= e(APP_BASE_PATH) ?>/assets/css/animations.css">
  <link rel="stylesheet" href="<?= e(APP_BASE_PATH) ?>/assets/css/style.css">
  <script>
    (function () {
      try {
        const saved = localStorage.getItem('nm_theme');
        if (saved === 'light' || saved === 'dark') {
          document.documentElement.setAttribute('data-theme', saved);
        }
      } catch (e) {}
    })();
  </script>
</head>
<body>

<main class="container" style="padding:34px 20px 70px;">

<?php if (!$isDev): ?>
  <!-- ── LOGIN FORM ─────────────────────────────────────────────────────── -->
  <div class="auth-wrap" style="min-height:60vh;padding:20px 0;">
    <div class="auth-card anim-fade-up" style="border-color:rgba(6,182,212,.45);">
      <div style="text-align:center;margin-bottom:22px;">
        <div class="cat-icon" style="margin:0 auto 12px;width:58px;height:58px;background:linear-gradient(135deg,#06b6d4,#10b981);">
          <i class="fa-solid fa-terminal"></i>
        </div>
        <span class="pill pill-cyan" style="margin-bottom:8px;"><i class="fa-solid fa-shield-halved"></i> AES-256-CBC VAULT</span>
        <h1 style="margin:6px 0 4px;font-size:1.55rem;">Developer Console</h1>
        <p style="margin:0;color:var(--text-muted);font-size:.86rem;">Encrypted access for database, demo data &amp; system tools.</p>
      </div>

      <?php if ($devError): ?>
        <div class="alert alert-error"><?= e($devError) ?></div>
      <?php endif; ?>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="dev_login">
        <div class="form-group">
          <label class="form-label">Developer Email</label>
          <input type="email" name="email" class="form-control" placeholder="dev@novamart.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Master Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg btn-ripple">
          <i class="fa-solid fa-lock-open"></i> Unlock Vault
        </button>
      </form>
      <div style="margin-top:16px;padding:10px 12px;border-radius:10px;background:var(--surface-2);font-size:0.78rem;color:var(--text-muted);text-align:center;">
        Default Vault: <code>dev@novamart.com</code> / <code>NovaDev@2026</code>
      </div>
    </div>
  </div>

<?php else: ?>
  <!-- ── AUTHENTICATED DASHBOARD ────────────────────────────────────────── -->
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:24px;">
    <div>
      <span class="pill pill-green" style="margin-bottom:6px;"><i class="fa-solid fa-shield-halved"></i> ENCRYPTED SESSION ACTIVE</span>
      <h1 style="margin:0;">Developer Control Console</h1>
      <p style="margin:4px 0 0;color:var(--text-muted);font-size:.9rem;">Signed in as <strong><?= e($_SESSION['dev_email'] ?? '') ?></strong> · Cipher: <code>AES-256-CBC + HMAC-SHA256</code></p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="<?= e(APP_BASE_PATH) ?>/admin/login.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-user-shield"></i> Admin Panel</a>
      <a href="<?= e(APP_BASE_PATH) ?>/staff/login.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-headset"></i> Staff</a>
      <a href="<?= e(APP_BASE_PATH) ?>/seller/login.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-store"></i> Seller</a>
      <a href="<?= e(APP_BASE_PATH) ?>/rider/login.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-motorcycle"></i> Delivery</a>
      <a href="?logout=1" class="btn btn-danger btn-sm"><i class="fa-solid fa-lock"></i> Lock Vault</a>
    </div>
  </div>

  <?php if ($devNotice): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= e($devNotice) ?></div>
  <?php endif; ?>
  <?php if ($devError): ?>
    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($devError) ?></div>
  <?php endif; ?>

  <!-- DB offline banner -->
  <?php if (!$dbConnected): ?>
    <div class="alert" style="background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.4);color:#fbbf24;border-radius:12px;padding:14px 18px;margin-bottom:20px;">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <strong>Database offline.</strong>
      No MySQL connection — table stats and demo-data actions are disabled.
      You can still save your SQL credentials below; they are tested &amp; encrypted before saving.
      <?php if ($dbError): ?>
        <br><small style="opacity:.7;font-size:.78rem;"><?= e($dbError) ?></small>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- Live Table Stats (only shown when connected) -->
  <?php if ($dbConnected && $tableStats): ?>
    <div class="kpi-grid" style="margin-bottom:24px;">
      <?php foreach ($tableStats as $tName => $cnt): ?>
        <div class="kpi-card" style="padding:16px;">
          <div class="kpi-value" style="font-size:1.45rem;color:<?= $cnt >= 0 ? 'var(--accent-cyan)' : '#f87171' ?>;">
            <?= $cnt >= 0 ? $cnt : 'ERR' ?>
          </div>
          <div class="kpi-label"><code><?= e($tName) ?></code></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:22px;">

    <!-- Demo Data Manager -->
    <div class="card">
      <h3 style="margin-top:0;"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--accent-amber);"></i> Demo Data Manager</h3>
      <p style="color:var(--text-muted);font-size:.88rem;">Add or remove holiday offers, seasonal demo products, and sample refund/warranty claims with one click.</p>
      <?php if (!$dbConnected): ?>
        <p style="color:#f87171;font-size:.85rem;"><i class="fa-solid fa-plug-circle-xmark"></i> Requires a live database connection.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;margin-top:16px;">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_demo_data">
            <button type="submit" class="btn btn-primary btn-block btn-ripple"><i class="fa-solid fa-plus-circle"></i> Add Demo Data (Offers, Products &amp; Claims)</button>
          </form>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="sync_schema">
            <button type="submit" class="btn btn-outline btn-block"><i class="fa-solid fa-database"></i> Verify / Create Extended Tables</button>
          </form>
          <form method="post" onsubmit="return confirm('Remove all seeded demo offers, demo products, and demo claims?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove_demo_data">
            <button type="submit" class="btn btn-danger btn-block"><i class="fa-solid fa-trash-can"></i> Remove Demo Data</button>
          </form>
          <form method="post" onsubmit="return confirm('Clear ALL promotional offers from the homepage & search?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear_all_offers">
            <button type="submit" class="btn btn-ghost btn-block btn-sm" style="color:#f87171;">Clear All Promotional Offers</button>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <!-- Encrypted SQL Connection Manager -->
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <h3 style="margin:0;"><i class="fa-solid fa-server" style="color:var(--accent-cyan);"></i> SQL Connection</h3>
        <span class="pill pill-<?= $overrideActive ? 'green' : 'slate' ?>">
          <?= $overrideActive ? 'Override Active' : 'Default Config' ?>
        </span>
      </div>
      <p style="color:var(--text-muted);font-size:.84rem;margin-top:0;">
        Credentials are tested before being stored encrypted in <code>config/db_override.enc</code>.
        Works even when no database is currently connected.
      </p>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_sql">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">DB Host</label>
            <input type="text" name="db_host" class="form-control" value="<?= e($currentDb['host']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">DB Port</label>
            <input type="text" name="db_port" class="form-control" value="<?= e($currentDb['port']) ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Database Name</label>
            <input type="text" name="db_name" class="form-control" value="<?= e($currentDb['dbname']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Charset</label>
            <input type="text" name="db_charset" class="form-control" value="<?= e($currentDb['charset']) ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Username</label>
            <input type="text" name="db_user" class="form-control" value="<?= e($currentDb['user']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Password</label>
            <input type="password" name="db_pass" class="form-control" placeholder="(leave blank to keep current)">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-ripple">
          <i class="fa-solid fa-floppy-disk"></i> Test &amp; Encrypt SQL Config
        </button>
      </form>
      <?php if ($overrideActive): ?>
        <form method="post" style="margin-top:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reset_sql">
          <button type="submit" class="btn btn-outline btn-block btn-sm">Revert to Default config/db.php</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- System Diagnostics -->
  <div class="card" style="margin-top:22px;">
    <h3 style="margin-top:0;"><i class="fa-solid fa-heart-pulse" style="color:#34d399;"></i> System Health</h3>
    <div style="display:flex;gap:12px;flex-wrap:wrap;font-size:.86rem;">
      <span class="pill pill-<?= $dbConnected ? 'green' : 'red' ?>">
        MySQL: <?= $dbConnected ? 'Connected' : 'Offline' ?>
      </span>
      <span class="pill pill-cyan">PHP <?= e(PHP_VERSION) ?></span>
      <span class="pill pill-<?= function_exists('openssl_encrypt') ? 'green' : 'amber' ?>">
        OpenSSL: <?= function_exists('openssl_encrypt') ? 'Enabled' : 'Fallback' ?>
      </span>
      <span class="pill pill-<?= function_exists('curl_init') ? 'green' : 'amber' ?>">
        cURL: <?= function_exists('curl_init') ? 'Enabled' : 'Disabled' ?>
      </span>
      <span class="pill pill-indigo">Base Path: <?= e(APP_BASE_PATH ?: '/') ?></span>
      <span class="pill pill-<?= is_writable(__DIR__ . '/config') ? 'green' : 'red' ?>">
        config/ writable: <?= is_writable(__DIR__ . '/config') ? 'Yes' : 'No' ?>
      </span>
    </div>
  </div>

<?php endif; ?>
</main>

</body>
</html>
