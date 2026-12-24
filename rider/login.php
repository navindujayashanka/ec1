<?php
// Delivery Rider Portal Login (Secret Footer Access)

require_once __DIR__ . '/../includes/auth.php';
if (($u = current_user()) && $u['role'] === 'rider') redirect('rider/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role = 'rider' LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password']) && $user['status'] === 'active') {
        login_user($user);
        flash('success', 'Rider portal ready. Safe deliveries!');
        redirect('rider/dashboard.php');
    } else {
        $error = 'Invalid rider credentials.';
    }
}
$pageTitle = 'Rider Portal — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<main class="auth-wrap">
  <div class="auth-card anim-fade-up">
    <div style="text-align:center;margin-bottom:22px;">
      <div class="cat-icon" style="margin:0 auto 12px;width:54px;height:54px;"><i class="fa-solid fa-motorcycle"></i></div>
      <h1 style="margin:0 0 6px;font-size:1.55rem;">Rider Portal</h1>
      <p style="margin:0;color:var(--text-muted);font-size:.88rem;">Authorized Courier Sign-In</p>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Rider Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
      <button type="submit" class="btn btn-primary btn-block btn-lg btn-ripple">Sign In as Rider</button>
    </form>
    <div style="margin-top:14px;padding:10px;border-radius:10px;background:var(--surface-2);font-size:.78rem;color:var(--text-muted);text-align:center;">
      Demo Rider: <code>rider@novamart.com</code> / <code>password</code>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
