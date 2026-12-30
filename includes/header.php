<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$current = basename($_SERVER['PHP_SELF']);
$isEmployer = $user && has_profile((int)$user['id'], 'employer');
$isEmployee = $user && has_profile((int)$user['id'], 'employee');
$me = $user ? store_find('users', fn($r) => (int)$r['id'] === (int)$user['id']) : null;
$phoneOk = $me && !empty($me['phone_verified']);
$unread = $user ? unread_count((int)$user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — HireSwipe' : 'HireSwipe' ?></title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/ref.css">
</head>
<body class="<?= $user ? 'app-body' : 'auth-body' ?>">
<?php
$navIcon = fn($d) => '<span class="tab-icon" aria-hidden="true"><svg viewBox="0 0 24 24">' . $d . '</svg></span>';
$navPaths = [
  'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
  'post' => '<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8m-4-4h8"/>',
  'list' => '<path d="M4 4h16v16H4z"/><path d="M8 9h8m-8 4h8m-8 4h5"/>',
  'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
  'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
  'me' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
];
$navTabs = [];
if ($isEmployer) $navTabs = ['employer-home.php' => ['Home','home'], 'post-job.php' => ['Post job','post'], 'employer-dashboard.php' => ['My jobs','list'],
  'employer-search.php' => ['Search','search'], 'interviews.php' => ['Interview','cal'], 'employer-profile.php' => ['Profile','me']];
elseif ($isEmployee) $navTabs = ['employee-home.php' => ['Home','home'], 'employee-apply.php' => ['Apply','list'], 'index.php' => ['Search','search'],
  'interviews.php' => ['Interview','cal'], 'employee-profile.php' => ['Profile','me']];
?>
<header class="topbar<?= $user ? '' : ' auth-topbar' ?>">
  <a class="brand" href="index.php"><span class="brand-mark">H</span>HireSwipe</a>
  <?php if ($navTabs): ?><nav class="tabs" aria-label="Main">
    <?php foreach ($navTabs as $navFile => [$navLabel, $navKey]): ?>
      <a href="<?= $navFile ?>"<?= $current === $navFile ? ' class="is-current" aria-current="page"' : '' ?>><?= $navIcon($navPaths[$navKey]) ?><span><?= $navLabel ?></span></a>
    <?php endforeach; ?>
  </nav><?php endif; ?>
  <div class="top-actions">
    <?php if ($user): ?>
      <?php if ($isEmployer && $isEmployee): ?><a href="employee-apply.php"<?= $current === 'employee-apply.php' ? ' class="is-current"' : '' ?>>Apply</a><a href="employee-profile.php"<?= $current === 'employee-profile.php' ? ' class="is-current"' : '' ?>>Seeker profile</a>
      <?php elseif ($isEmployer || $isEmployee): ?><a href="choose-role.php"<?= $current === 'choose-role.php' ? ' class="is-current"' : '' ?>><?= $isEmployer ? 'Add job seeker profile' : 'Add employer profile' ?></a>
      <?php else: ?><a href="choose-role.php"<?= $current === 'choose-role.php' ? ' class="is-current"' : '' ?>>Finish setup</a><?php endif; ?>
      <a href="notifications.php"<?= $current === 'notifications.php' ? ' class="is-current"' : '' ?>>Notifications<?= $unread ? ' (' . $unread . ')' : '' ?></a>
      <?php if (!$phoneOk): ?><a href="verify-phone.php"<?= $current === 'verify-phone.php' ? ' class="is-current"' : '' ?>>Verify phone</a><?php endif; ?>
      <a href="logout.php"<?= $current === 'logout.php' ? ' class="is-current"' : '' ?>>Sign out</a>
    <?php else: ?>
      <a href="index.php"<?= $current === 'index.php' ? ' class="is-current"' : '' ?>>Find work</a><a href="login.php"<?= $current === 'login.php' ? ' class="is-current"' : '' ?>>Sign in</a><a href="register.php"<?= $current === 'register.php' ? ' class="is-current"' : '' ?>>Get started</a>
    <?php endif; ?>
  </div>
</header>
<?php if (!empty($_SESSION['flash_ok'])): ?><div class="wrap" style="margin-top:18px"><div class="alert success"><?= htmlspecialchars($_SESSION['flash_ok']) ?></div></div><?php unset($_SESSION['flash_ok']); endif; ?>
