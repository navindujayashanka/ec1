<?php
// Customer Registration (Email/Password + Firebase Google Sign-In)

require_once __DIR__ . '/../includes/auth.php';

if ($u = current_user()) {
    redirect(role_dashboard_path($u['role']));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Invalid security token.';
    } else {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $pass  = (string)($_POST['password'] ?? '');

        if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $error = 'Please enter a valid name, email, and password (min 6 characters).';
        } else {
            $pdo = db();
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $error = 'An account with this email already exists.';
            } else {
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $ins = $pdo->prepare('INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, "customer", "active")');
                $ins->execute([$name, $email, $phone ?: null, $hash]);
                $uid = (int)$pdo->lastInsertId();

                add_notification($uid, 'Welcome to NovaMart!', 'Use coupon WELCOME15 for 15% off your first purchase!', 'deal', 'index.php#flash-deals');

                $fetch = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $fetch->execute([$uid]);
                login_user($fetch->fetch());
                flash('success', 'Account created! Welcome to NovaMart 🎉');
                redirect('customer/dashboard.php');
            }
        }
    }
}

$pageTitle = 'Create Account — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-wrap">
  <div class="auth-card anim-fade-up">
    <div style="text-align:center;margin-bottom:22px;">
      <span class="brand-mark" style="margin:0 auto 12px;width:50px;height:50px;font-size:1.3rem;">
        <i class="fa-solid fa-user-plus"></i>
      </span>
      <h1 style="margin:0 0 6px;font-size:1.6rem;">Create Account</h1>
      <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Get instant access to Flash Deals, AI picks &amp; live tracking.</p>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <button type="button" class="google-btn" id="googleSignUpBtn">
      <svg width="20" height="20" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>
      <span>Sign up with Google</span>
    </button>

    <div class="divider-text">OR REGISTER WITH EMAIL</div>

    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="text" name="phone" class="form-control" placeholder="03XX-XXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Password (min 6 chars)</label>
        <input type="password" name="password" class="form-control" minlength="6" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg btn-ripple">Create Account</button>
    </form>

    <p style="text-align:center;color:var(--text-muted);font-size:0.88rem;margin:18px 0 0;">
      Already have an account? <a href="<?= e(url('customer/login.php')) ?>" style="color:var(--accent-cyan);font-weight:700;">Sign In</a>
    </p>
  </div>
</main>

<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js"></script>
<script>
  (function () {
    const firebaseConfig = <?= json_encode(FIREBASE_CONFIG, JSON_UNESCAPED_SLASHES) ?>;
    if (!firebase.apps.length) firebase.initializeApp(firebaseConfig);
    const provider = new firebase.auth.GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });
    document.getElementById('googleSignUpBtn')?.addEventListener('click', async () => {
      try {
        const result = await firebase.auth().signInWithPopup(provider);
        const user = result.user;
        const idToken = await user.getIdToken();
        const res = await fetch(NM.api('google_login.php'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            idToken, uid: user.uid, email: user.email, displayName: user.displayName, photoURL: user.photoURL,
          }),
        });
        const data = await res.json();
        if (data.ok) window.location.href = data.redirect;
        else showToast(data.error || 'Google signup failed', 'error');
      } catch (err) {
        showToast(err.message || 'Sign-up cancelled.', 'warning');
      }
    });
  })();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
