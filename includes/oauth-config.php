<?php
// A7: Google sign-in settings.
// 1. Go to https://console.cloud.google.com/apis/credentials and create an "OAuth client ID" (Web application).
// 2. Add this Authorised redirect URI:  http://localhost:8000/google-callback.php   (use your real site URL when live)
// 3. Paste the Client ID and Client secret below (or set GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET as environment variables).
if (!defined('GOOGLE_CLIENT_ID'))     define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
if (!defined('GOOGLE_CLIENT_SECRET')) define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
// Leave empty to auto-detect from the current address.
if (!defined('GOOGLE_REDIRECT_URI'))  define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: '');

// A8: Facebook sign-in settings.
// 1. Go to https://developers.facebook.com/apps and create an app with the "Facebook Login" product.
// 2. Add this Valid OAuth Redirect URI:  http://localhost:8000/facebook-callback.php   (use your real site URL when live)
// 3. Paste the App ID and App secret below (or set FACEBOOK_APP_ID / FACEBOOK_APP_SECRET as environment variables).
if (!defined('FACEBOOK_APP_ID'))       define('FACEBOOK_APP_ID', getenv('FACEBOOK_APP_ID') ?: '');
if (!defined('FACEBOOK_APP_SECRET'))   define('FACEBOOK_APP_SECRET', getenv('FACEBOOK_APP_SECRET') ?: '');
if (!defined('FACEBOOK_REDIRECT_URI')) define('FACEBOOK_REDIRECT_URI', getenv('FACEBOOK_REDIRECT_URI') ?: '');
