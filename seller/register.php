<?php
// Seller signup page - lets new vendors register a store and start selling
require_once __DIR__ . '/../includes/auth.php';

if (($u = current_user()) && $u['role'] === 'seller') {
    redirect('seller/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Form token expired, please refresh.';
    } else {
        $name      = trim($_POST['name'] ?? '');
        $storeName = trim($_POST['store_name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $phone     = trim($_POST['phone'] ?? '');
        $pass      = (string)($_POST['password'] ?? '');

        if ($name === '' || $storeName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $error = 'Please fill all fields properly (password at least 6 characters).';
        } else {
            $pdo = db();
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);

            if ($chk->fetch()) {
                $error = 'That email is already registered.';
            } else {
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $ins = $pdo->prepare(
                    'INSERT INTO users (name, email, phone, store_name, password, role, status)
                     VALUES (?, ?, ?, ?, ?, "seller", "active")'
                );
                $ins->execute([$name, $email, $phone ?: null, $storeName, $hash]);
                $uid = (int)$pdo->lastInsertId();

                $get = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $get->execute([$uid]);
                login_user($get->fetch());

                flash('success', 'Your seller store is ready!');
                redirect('seller/dashboard.php');
            }
        }
    }
}

$pageTitle = 'Seller Register - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-wrap">
  <div class="auth-card">
    <div style="text-align:center;margin-bottom:20px;">
      <div class="cat-icon" style="margin:0 auto 10px;width:48px;height:48px;background:linear-gradient(135deg,#f59e0b,#ec4899);">
        <i class="fa-solid fa-store"></i>
      </div>
      <h1 style="margin:0 0 6px;font-size:1.45rem;">Open a Seller Store</h1>
      <p style="margin:0;color:var(--text-muted);font-size:.86rem;">Create your vendor account to add products and manage orders.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label">Your Full Name</label>
        <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Store Name</label>
        <input type="text" name="store_name" class="form-control" placeholder="e.g. Kamal Tech Shop" value="<?= e($_POST['store_name'] ?? '') ?>" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" placeholder="07X-XXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password (min 6 chars)</label>
        <input type="password" name="password" class="form-control" minlength="6" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Create Seller Account</button>
    </form>

    <p style="text-align:center;color:var(--text-muted);font-size:.86rem;margin:16px 0 0;">
      Already a seller? <a href="<?= e(url('seller/login.php')) ?>" style="color:var(--accent-cyan);font-weight:600;">Sign in</a>
    </p>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
