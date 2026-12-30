<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/oauth.php';

if (!google_configured()) {
    $_SESSION['flash_error'] = 'Google sign-in is not set up yet. Add your Google client ID and secret in includes/oauth-config.php.';
    header('Location: login.php');
    exit;
}

$_SESSION['google_state'] = bin2hex(random_bytes(16));
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => google_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['google_state'],
    'prompt' => 'select_account',
]));
exit;
