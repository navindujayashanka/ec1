<?php
// Secret staff login page (support & operations team)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
ensure_extended_schema(db());

if (($u = current_user()) && in_array($u['role'], ['staff', 'admin'], true)) {
    redirect('staff/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role IN ('staff','admin') LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password']) && $user['status'] === 'active') {
        login_user($user);
        flash('success', 'Welcome back to Staff Desk!');
        redirect('staff/dashboard.php');
    } else {
        $error = 'Wrong email or password for staff login.';
    }
}

$pageTitle = 'Staff Login - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<main class="auth-wrap">
  <div class="auth-card">
    <div style="text-align:center;margin-bottom:20px;">
      <div class="cat-icon" style="margin:0 auto 12px;width:52px;height:52px;background:linear-gradient(135deg,#6366f1,#06b6d4);">
        <i class="fa-solid fa-headset"></i>
      </div>
      <h1 style="margin:0 0 6px;font-size:1.5rem;">Staff Portal</h1>
      <p style="margin:0;color:var(--text-muted);font-size:.86rem;">Hidden team login for orders, claims &amp; offers</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Staff Email</label>
        <input type="email" name="email" class="form-control" placeholder="staff@novamart.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In as Staff</button>
    </form>

    <div style="margin-top:14px;padding:10px;border-radius:10px;background:var(--surface-2);font-size:.78rem;color:var(--text-muted);text-align:center;">
      Demo Staff: <code>staff@novamart.com</code> / <code>password</code>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
