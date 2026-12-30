<?php
require_once __DIR__ . '/oauth-config.php';

function google_configured(): bool {
    return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

function google_redirect_uri(): string {
    if (GOOGLE_REDIRECT_URI !== '') return GOOGLE_REDIRECT_URI;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/google-callback.php';
}

// Small HTTP helper: returns decoded JSON array, or null on failure.
function http_json(string $url, ?array $post = null, ?string $bearer = null): ?array {
    $headers = $bearer ? ['Authorization: Bearer ' . $bearer] : [];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $headers]);
        if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
        $body = curl_exec($ch);
        curl_close($ch);
    } else {
        $opts = ['http' => ['method' => $post !== null ? 'POST' : 'GET', 'timeout' => 15, 'ignore_errors' => true,
            'header' => implode("\r\n", array_merge($headers, $post !== null ? ['Content-Type: application/x-www-form-urlencoded'] : [])),
            'content' => $post !== null ? http_build_query($post) : '']];
        $body = @file_get_contents($url, false, stream_context_create($opts));
    }
    $data = $body ? json_decode($body, true) : null;
    return is_array($data) ? $data : null;
}

function facebook_configured(): bool {
    return FACEBOOK_APP_ID !== '' && FACEBOOK_APP_SECRET !== '';
}

function facebook_redirect_uri(): string {
    if (FACEBOOK_REDIRECT_URI !== '') return FACEBOOK_REDIRECT_URI;
    return str_replace('google-callback.php', 'facebook-callback.php', google_redirect_uri());
}
