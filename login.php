<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/seed.php';
require_once __DIR__ . '/includes/validate.php';
seed_demo_accounts();
$page_title = 'Sign in';
$errors = [];
$setupProblem = store_problem();

// A3: already signed in -> straight to home
if ($me = current_user()) { header('Location: ' . home_for_user((int)$me['id'])); exit; }

// message left by Google sign-in (A7)
if (!empty($_SESSION['flash_error'])) { $errors['form'] = $_SESSION['flash_error']; unset($_SESSION['flash_error']); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') $errors['email'] = 'Enter a valid email.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
    if ($password === '') $errors['password'] = 'Enter your password.';

    if (!$errors) {
        $u = store_find('users', fn($r) => strcasecmp($r['email'], $email) === 0);
        if ($u && !empty($u['password_hash']) && password_verify($password, $u['password_hash'])) {
            sign_in_user($u);
            header('Location: ' . home_for_user((int)$u['id']));   // A4
            exit;
        }
        $errors['form'] = 'Wrong email or password. Please check your details and try again.';
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="auth-shell"><section class="auth-panel">
  <div class="auth-content">
  <?php if ($setupProblem): ?><div class="alert error"><?= e($setupProblem) ?></div><?php endif; ?>
  <div class="auth-heading"><span class="eyebrow">Account access</span><h1>Sign in to <span>HireSwipe.</span></h1><p>Use the email address on your account.</p></div>

  <?php if (isset($errors['form'])): ?><div class="alert error"><?= e($errors['form']) ?></div><?php endif; ?>

  <form method="post" novalidate>
    <div class="field<?= has_error($errors, 'email') ?>">
      <label>Email</label>
      <input type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="255" autofocus>
      <?= field_error($errors, 'email') ?>
    </div>
    <div class="field<?= has_error($errors, 'password') ?>">
      <label>Password</label>
      <input type="password" name="password" required>
      <?= field_error($errors, 'password') ?>
    </div>
    <button class="btn btn-gold btn-block" type="submit">Sign in</button>
  </form>

  <div class="or-divider"><span>or</span></div>
  <a href="google-login.php" class="btn btn-google btn-block"><span class="g-icon">G</span>Continue with Google</a>
  <a href="facebook-login.php" class="btn btn-google btn-block" style="margin-top:10px"><span class="f-icon">f</span>Continue with Facebook</a>

  <div class="demo-hint">
    <strong>Trying it out?</strong> Use one of these to sign in without registering:
    <div class="demo-row"><span>Employer</span><code>demo.employer@foremploye.com</code> · <code>demo1234</code></div>
    <div class="demo-row"><span>Employee</span><code>demo.employee@foremploye.com</code> · <code>demo1234</code></div>
    <div class="demo-row"><span>Both</span><code>demo.both@foremploye.com</code> · <code>demo1234</code></div>
  </div>

  <div class="or-divider"><span>new here?</span></div>

  <a href="register.php" class="btn btn-outline btn-block">Sign up</a>
</div>
  <aside class="visual-panel">
    <div class="visual-copy"><span class="visual-tag">Hiring and job search</span><h2>Swipe to your <em>next match.</em></h2><p>Show interest, get matched and meet on a video call.</p></div>
    <ul class="preview-points"><li>Browse open jobs one card at a time</li><li>Track invitations and applications</li><li>Manage your job postings</li></ul>
  </aside>
</section></main>

<?php include __DIR__ . '/includes/footer.php'; ?>
