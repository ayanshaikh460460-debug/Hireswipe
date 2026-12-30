<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$user['id'];
$page_title = 'Choose one';
$me = store_find('users', fn($r) => (int)$r['id'] === $uid) ?? [];
$prefill = trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $choice = $_POST['choice'] ?? '';
    if ($choice === 'employer') {
        header('Location: ' . (has_profile($uid, 'employer') ? 'employer-home.php' : 'employer-setup.php'));
        exit;
    }
    if ($choice === 'employee') {
        if (!has_profile($uid, 'employee')) {
            notify($uid, 'Welcome to HireSwipe! Swipe right on jobs you like.', 'employee-home.php', 'profile', 'Welcome to HireSwipe');
            store_insert('employees', [
                'user_id' => $uid, 'full_name' => $prefill, 'age' => null, 'location' => '', 'nationality' => '',
                'qualification' => '', 'experience' => '', 'expected_salary' => '', 'employment_type' => '',
                'industries' => '', 'picture' => null, 'cv' => null,
            ]);
        }
        header('Location: employee-profile.php'); exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="choice-screen">
  <div class="wrap">
    <div class="choice-head">
      <h1>What brings you here?</h1>
      <p class="sub">Pick one — you can always tell us more after.</p>
    </div>

    <form method="post" class="choice-grid">
      <button type="submit" name="choice" value="employer" class="choice-card">
        <span class="choice-icon">🏢</span>
        <span class="choice-title">Looking for an Employee</span>
        <span class="choice-text">Set up your company and post your first job.</span>
      </button>

      <button type="submit" name="choice" value="employee" class="choice-card">
        <span class="choice-icon">🧑‍💼</span>
        <span class="choice-title">Looking for Work</span>
        <span class="choice-text">Build your profile and swipe through open jobs.</span>
      </button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
