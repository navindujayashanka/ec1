<?php
// Customer Login (Email/Password + Full Firebase Google Sign-In)

require_once __DIR__ . '/../includes/auth.php';

if ($u = current_user()) {
    redirect(role_dashboard_path($u['role']));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');

        $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role = 'customer' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'Your account has been suspended.';
            } else {
                login_user($user);
                flash('success', 'Welcome back, ' . $user['name'] . '!');
                redirect('customer/dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign In — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-wrap">
  <div class="auth-card anim-fade-up">
    <div style="text-align:center;margin-bottom:24px;">
      <span class="brand-mark" style="margin:0 auto 12px;width:50px;height:50px;font-size:1.3rem;">
        <i class="fa-solid fa-bag-shopping"></i>
      </span>
      <h1 style="margin:0 0 6px;font-size:1.65rem;">Welcome Back</h1>
      <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Sign in to track orders, save wishlists &amp; checkout faster.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Firebase Google Sign-In Button -->
    <button type="button" class="google-btn" id="googleSignInBtn">
      <svg width="20" height="20" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>
      <span>Continue with Google</span>
    </button>

    <div class="divider-text">OR SIGN IN WITH EMAIL</div>

    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg btn-ripple">Sign In</button>
    </form>

    <p style="text-align:center;color:var(--text-muted);font-size:0.88rem;margin:20px 0 0;">
      New to NovaMart? <a href="<?= e(url('customer/register.php')) ?>" style="color:var(--accent-cyan);font-weight:700;">Create an account</a>
    </p>
    <div style="margin-top:14px;padding:10px 12px;border-radius:10px;background:var(--surface-2);font-size:0.78rem;color:var(--text-muted);text-align:center;">
      Demo Customer: <code>customer@novamart.com</code> / <code>password</code>
    </div>
  </div>
</main>

<!-- Firebase Compat SDK for Google Sign-In -->
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js"></script>
<script>
  (function () {
    const firebaseConfig = <?= json_encode(FIREBASE_CONFIG, JSON_UNESCAPED_SLASHES) ?>;
    if (!firebase.apps.length) {
      firebase.initializeApp(firebaseConfig);
    }
    const provider = new firebase.auth.GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });
    const btn = document.getElementById('googleSignInBtn');

    btn?.addEventListener('click', async () => {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Connecting to Google...';
      try {
        const result = await firebase.auth().signInWithPopup(provider);
        const user = result.user;
        const idToken = await user.getIdToken();

        const res = await fetch(NM.api('google_login.php'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            idToken,
            uid: user.uid,
            email: user.email,
            displayName: user.displayName,
            photoURL: user.photoURL,
          }),
        });
        const data = await res.json();
        if (data.ok) {
          showToast(data.message || 'Signed in with Google!', 'success');
          setTimeout(() => { window.location.href = data.redirect; }, 500);
        } else {
          showToast(data.error || 'Google login failed.', 'error');
          btn.disabled = false;
          btn.textContent = 'Continue with Google';
        }
      } catch (err) {
        console.error(err);
        showToast(err.message || 'Google popup was closed or blocked.', 'warning');
        btn.disabled = false;
        btn.textContent = 'Continue with Google';
      }
    });
  })();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
