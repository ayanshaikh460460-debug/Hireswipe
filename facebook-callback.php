<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/oauth.php';

function fb_fail(string $msg): void {
    $_SESSION['flash_error'] = $msg;
    header('Location: login.php');
    exit;
}

$state = (string)($_GET['state'] ?? '');
$expected = (string)($_SESSION['facebook_state'] ?? '');
unset($_SESSION['facebook_state']);
if (empty($_GET['code']) || $expected === '' || !hash_equals($expected, $state)) {
    fb_fail('Facebook sign-in was cancelled or timed out. Please try again.');
}

$token = http_json('https://graph.facebook.com/v19.0/oauth/access_token?' . http_build_query([
    'client_id' => FACEBOOK_APP_ID, 'client_secret' => FACEBOOK_APP_SECRET,
    'redirect_uri' => facebook_redirect_uri(), 'code' => $_GET['code'],
]));
if (empty($token['access_token'])) fb_fail('Could not sign in with Facebook. Please try again.');

$info = http_json('https://graph.facebook.com/me?' . http_build_query([
    'fields' => 'id,first_name,last_name,email', 'access_token' => $token['access_token'],
]));
$email = trim((string)($info['email'] ?? ''));
if ($email === '') fb_fail('Facebook did not share an email address. Allow email access, or sign in another way.');

$first = trim((string)($info['first_name'] ?? ''));
$last  = trim((string)($info['last_name'] ?? ''));

$u = store_find('users', fn($r) => strcasecmp($r['email'], $email) === 0);
if (!$u) {
    // new Facebook email -> create the account from email, first name and last name
    $id = store_insert('users', [
        'email' => $email, 'phone' => '', 'password_hash' => null,
        'first_name' => $first, 'last_name' => $last, 'facebook_id' => (string)($info['id'] ?? ''),
        'phone_verified' => false,
    ]);
    if ($id === 0) fb_fail('Could not create your account. Please make the data folder writable and try again.');
    $u = ['id' => $id, 'email' => $email];
} else {
    $fill = [];
    if (empty($u['facebook_id']) && !empty($info['id'])) $fill['facebook_id'] = (string)$info['id'];
    if (empty($u['first_name']) && $first !== '') $fill['first_name'] = $first;
    if (empty($u['last_name']) && $last !== '') $fill['last_name'] = $last;
    if ($fill) store_update('users', (int)$u['id'], $fill);
}

sign_in_user($u);
header('Location: ' . home_for_user((int)$u['id']));   // A4
exit;
