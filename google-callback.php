<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/oauth.php';

function google_fail(string $msg): void {
    $_SESSION['flash_error'] = $msg;
    header('Location: login.php');
    exit;
}

$state = (string)($_GET['state'] ?? '');
$expected = (string)($_SESSION['google_state'] ?? '');
unset($_SESSION['google_state']);
if (empty($_GET['code']) || $expected === '' || !hash_equals($expected, $state)) {
    google_fail('Google sign-in was cancelled or timed out. Please try again.');
}

$token = http_json('https://oauth2.googleapis.com/token', [
    'code' => $_GET['code'], 'client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => google_redirect_uri(), 'grant_type' => 'authorization_code',
]);
if (empty($token['access_token'])) google_fail('Could not sign in with Google. Please try again.');

$info = http_json('https://openidconnect.googleapis.com/v1/userinfo', null, $token['access_token']);
$email = trim((string)($info['email'] ?? ''));
if ($email === '' || empty($info['email_verified'])) google_fail('Your Google account needs a verified email to sign in.');

$first = trim((string)($info['given_name'] ?? ''));
$last  = trim((string)($info['family_name'] ?? ''));

$u = store_find('users', fn($r) => strcasecmp($r['email'], $email) === 0);
if (!$u) {
    // A7: new Google email -> create the account from email, first name and last name
    $id = store_insert('users', [
        'email' => $email, 'phone' => '', 'password_hash' => null,
        'first_name' => $first, 'last_name' => $last, 'google_id' => (string)($info['sub'] ?? ''),
        'phone_verified' => false,
    ]);
    if ($id === 0) google_fail('Could not create your account. Please make the data folder writable and try again.');
    $u = ['id' => $id, 'email' => $email];
} else {
    $fill = [];
    if (empty($u['google_id']) && !empty($info['sub'])) $fill['google_id'] = (string)$info['sub'];
    if (empty($u['first_name']) && $first !== '') $fill['first_name'] = $first;
    if (empty($u['last_name']) && $last !== '') $fill['last_name'] = $last;
    if ($fill) store_update('users', (int)$u['id'], $fill);
}

sign_in_user($u);
header('Location: ' . home_for_user((int)$u['id']));   // A4
exit;
