<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/oauth.php';

if (!facebook_configured()) {
    $_SESSION['flash_error'] = 'Facebook sign-in is not set up yet. Add your Facebook app ID and secret in includes/oauth-config.php.';
    header('Location: login.php');
    exit;
}

$_SESSION['facebook_state'] = bin2hex(random_bytes(16));
header('Location: https://www.facebook.com/v19.0/dialog/oauth?' . http_build_query([
    'client_id' => FACEBOOK_APP_ID,
    'redirect_uri' => facebook_redirect_uri(),
    'state' => $_SESSION['facebook_state'],
    'scope' => 'email,public_profile',
]));
exit;
