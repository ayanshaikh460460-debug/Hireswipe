<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/store.php';

// A3: stay signed in until sign out (cookie lasts 30 days, not just until the browser closes)
if (session_status() === PHP_SESSION_NONE) {
    // Some setups have an unwritable default session folder, which makes sign-in silently fail. Use a local one then.
    $parts = explode(';', (string)session_save_path());
    $dir = trim((string)end($parts)) !== '' ? trim((string)end($parts)) : sys_get_temp_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        $local = DATA_DIR . 'sessions';
        if (!is_dir($local)) @mkdir($local, 0755, true);
        if (is_writable($local)) session_save_path($local);
    }
    $lifetime = 60 * 60 * 24 * 30;
    ini_set('session.gc_maxlifetime', (string)$lifetime);
    session_set_cookie_params([
        'lifetime' => $lifetime, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// CSRF protection: every POST form gets a secret token, and the server checks it.
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch'   // another website cannot send this header
    && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('This page has expired. Go back, reload it and try again.');
}
ob_start(fn($html) => preg_replace('/<form\b[^>]*\bmethod="post"[^>]*>/i',
    '$0<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">', $html));

function current_user() {
    return $_SESSION['user'] ?? null;
}

function sign_in_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'email' => $u['email']];
    seed_notifications((int)$u['id']);
}

// Does this user have a job seeker ('employee') or employer profile?
function has_profile(int $userId, string $type): bool {
    $table = $type === 'employer' ? 'employers' : 'employees';
    return store_find($table, fn($r) => (int)($r['user_id'] ?? 0) === $userId) !== null;
}

// A4: where to send a user after sign in
//   only job seeker profile -> job seeker Home
//   only employer profile   -> employer Home
//   both                    -> employer Home
//   none                    -> role selection screen
function home_for_user(int $userId): string {
    if (has_profile($userId, 'employer')) return 'employer-home.php';
    if (has_profile($userId, 'employee')) return 'employee-home.php';
    return 'choose-role.php';
}

function require_role($role) {
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    if (!has_profile((int)$u['id'], $role)) { header('Location: ' . home_for_user((int)$u['id'])); exit; }
}

// A3: sign out ends the session completely
function logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'] ?? false, $p['httponly'] ?? true);
    }
    session_destroy();
}

function e_home(int $userId): string { return htmlspecialchars(home_for_user($userId)); }
