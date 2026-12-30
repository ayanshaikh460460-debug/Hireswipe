<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validate.php';
require_once __DIR__ . '/includes/otp.php';
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$user['id'];
$page_title = 'Verify phone';
$errors = [];
$notice = null;

$load = fn() => store_find('users', fn($r) => (int)$r['id'] === $uid) ?? [];
$row = $load();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'send') {
        $phone = trim($_POST['phone'] ?? '');
        if ($err = check_phone($phone)) {
            $errors['phone'] = $err;
        } elseif (($row['phone'] ?? '') === $phone && time() - (int)($row['phone_otp_sent_at'] ?? 0) < OTP_RESEND_SECONDS) {
            $errors['phone'] = 'Please wait a few seconds, then ask for a new code.';
        } else {
            otp_issue($uid, $phone);
            $notice = 'We sent a 6-digit code to ' . $phone . '.';
        }
    } elseif ($action === 'verify') {
        if ($err = otp_check($uid, preg_replace('/\D/', '', $_POST['code'] ?? ''))) $errors['code'] = $err;
    } elseif ($action === 'change') {
        otp_clear($uid);
    }
    $row = $load();
}

$verified = !empty($row['phone_verified']);
$codeStep = !$verified && !empty($row['phone_otp_hash']) && (int)($row['phone_otp_expires'] ?? 0) > time();

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <?php if ($verified): ?>
    <h1>Phone verified ✓</h1>
    <p class="sub"><?= e($row['phone'] ?? '') ?> is confirmed.</p>
    <a class="btn btn-gold btn-block" href="<?= e(home_for_user($uid)) ?>">Continue</a>
    <form method="post" style="margin-top:14px;">
      <input type="hidden" name="action" value="change">
      <button class="btn btn-outline btn-block" type="submit">Use a different number</button>
    </form>

  <?php elseif ($codeStep): ?>
    <h1>Enter your code</h1>
    <p class="sub"><?= e($notice ?? 'We sent a 6-digit code to ' . ($row['phone'] ?? 'your phone') . '.') ?></p>

    <?php if (OTP_TEST_MODE && !empty($_SESSION['test_otp'])): ?>
      <div class="otp-test">Test mode (no SMS is sent yet). Your code is <strong><?= e($_SESSION['test_otp']) ?></strong></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="action" value="verify">
      <div class="field<?= has_error($errors, 'code') ?>">
        <label>6-digit code</label>
        <input type="text" name="code" class="otp-input" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus>
        <?= field_error($errors, 'code') ?>
      </div>
      <button class="btn btn-gold btn-block" type="submit">Verify</button>
    </form>

    <form method="post" class="otp-links">
      <input type="hidden" name="phone" value="<?= e($row['phone'] ?? '') ?>">
      <button class="link-btn" type="submit" name="action" value="send">Send a new code</button>
      <button class="link-btn" type="submit" name="action" value="change">Change number</button>
    </form>

  <?php else: ?>
    <h1>Verify your phone</h1>
    <p class="sub">Enter your phone number and we will send you a one-time code.</p>

    <form method="post" novalidate>
      <input type="hidden" name="action" value="send">
      <div class="field<?= has_error($errors, 'phone') ?>">
        <label>Phone number</label>
        <input type="tel" name="phone" placeholder="+91 90000 00000" maxlength="20" value="<?= e(old('phone', $row['phone'] ?? '')) ?>" autofocus>
        <?= field_error($errors, 'phone') ?>
      </div>
      <button class="btn btn-gold btn-block" type="submit">Send code</button>
    </form>
    <div class="foot-link"><a href="<?= e(home_for_user($uid)) ?>">Do this later</a></div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
