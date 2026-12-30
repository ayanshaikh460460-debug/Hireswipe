<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validate.php';
$page_title = 'Sign up';
$errors = [];
$setupProblem = store_problem();

if ($me = current_user()) { header('Location: ' . home_for_user((int)$me['id'])); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // A1: valid email, valid phone, password not empty, confirm must match
    if ($err = check_email($email)) $errors['email'] = $err;
    elseif (store_find('users', fn($r) => strcasecmp($r['email'], $email) === 0)) $errors['email'] = 'That email is already registered.';

    if ($err = check_phone($phone)) $errors['phone'] = $err;
    if ($err = check_password($password)) $errors['password'] = $err;

    if ($password !== '') {
        if ($confirm === '') $errors['confirm_password'] = 'Confirm your password.';
        elseif ($password !== $confirm) $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $userId = store_insert('users', [
            'email' => $email,
            'phone' => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'phone_verified' => false,
        ]);
        if ($userId === 0) {
            $errors['form'] = 'Could not create the account. Please make the data folder writable and try again.';
        } else {
            sign_in_user(['id' => $userId, 'email' => $email]);
            header('Location: verify-phone.php');   // A6: verify the phone, then role selection
            exit;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth">
  <aside class="auth-art">
    <h2>Join in a minute ✨</h2>
    <p>One account, whether you hire or get hired.</p>
    <ul><li>🚀 Quick, friendly sign-up</li><li>🎯 Matches that make sense</li><li>🔒 Your details stay yours</li></ul>
  </aside>
  <div class="card">
  <?php if ($setupProblem): ?><div class="alert error"><?= e($setupProblem) ?></div><?php endif; ?>
  <h1>Sign up</h1>
  <p class="sub">Create your HireSwipe account.</p>

  <?php if ($errors): ?><div class="alert error"><?= e($errors['form'] ?? 'Please fix the highlighted fields.') ?></div><?php endif; ?>

  <form method="post" novalidate>
    <div class="field<?= has_error($errors, 'email') ?>">
      <label>Email</label>
      <input type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="255" autofocus>
      <?= field_error($errors, 'email') ?>
    </div>
    <div class="field<?= has_error($errors, 'phone') ?>">
      <label>Phone number</label>
      <input type="tel" name="phone" placeholder="+91 90000 00000" value="<?= e(old('phone')) ?>" required maxlength="20">
      <?= field_error($errors, 'phone') ?>
    </div>
    <div class="field<?= has_error($errors, 'password') ?>">
      <label>Password</label>
      <input type="password" name="password" required maxlength="72">
      <?= field_error($errors, 'password') ?>
    </div>
    <div class="field<?= has_error($errors, 'confirm_password') ?>">
      <label>Confirm password</label>
      <input type="password" name="confirm_password" required maxlength="72">
      <?= field_error($errors, 'confirm_password') ?>
    </div>
    <button class="btn btn-gold btn-block" type="submit">Sign up</button>
  </form>

  <div class="or-divider"><span>or</span></div>
  <a href="google-login.php" class="btn btn-google btn-block"><span class="g-icon">G</span>Sign up with Google</a>
  <a href="facebook-login.php" class="btn btn-google btn-block" style="margin-top:10px"><span class="f-icon">f</span>Sign up with Facebook</a>

  <div class="or-divider"><span>have an account?</span></div>

  <a href="login.php" class="btn btn-outline btn-block">Sign in</a>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
