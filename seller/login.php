<?php
// Seller / Vendor Portal Login (Secret Footer Access)

require_once __DIR__ . '/../includes/auth.php';
if (($u = current_user()) && $u['role'] === 'seller') redirect('seller/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role = 'seller' LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password']) && $user['status'] === 'active') {
        login_user($user);
        flash('success', 'Welcome to Seller Center!');
        redirect('seller/dashboard.php');
    } else {
        $error = 'Invalid seller credentials.';
    }
}
$pageTitle = 'Seller Portal — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<main class="auth-wrap">
  <div class="auth-card anim-fade-up">
    <div style="text-align:center;margin-bottom:22px;">
      <div class="cat-icon" style="margin:0 auto 12px;width:54px;height:54px;background:linear-gradient(135deg,#f59e0b,#ec4899);"><i class="fa-solid fa-store"></i></div>
      <h1 style="margin:0 0 6px;font-size:1.55rem;">Seller Center</h1>
      <p style="margin:0;color:var(--text-muted);font-size:.88rem;">Manage inventory, pricing &amp; dispatches.</p>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Seller Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
      <button type="submit" class="btn btn-primary btn-block btn-lg btn-ripple">Sign In as Seller</button>
    </form>
    <div style="margin-top:14px;text-align:center;font-size:.85rem;color:var(--text-muted);">
      New vendor? <a href="<?= e(url('seller/register.php')) ?>" style="color:var(--accent-cyan);font-weight:600;">Register your store</a>
    </div>
    <div style="margin-top:10px;padding:10px;border-radius:10px;background:var(--surface-2);font-size:.78rem;color:var(--text-muted);text-align:center;">
      Demo Seller: <code>seller@novamart.com</code> / <code>password</code>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
