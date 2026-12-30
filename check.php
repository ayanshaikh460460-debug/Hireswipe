<?php
// Setup check: open /check.php to see exactly what is wrong if sign in or sign up does not work.
$rows = [];
$add = function ($name, $ok, $detail = '', $warn = false) use (&$rows) { $rows[] = [$name, $ok, $detail, $warn]; };

$add('PHP version 7.4 or newer', version_compare(PHP_VERSION, '7.4.0', '>='), 'You have PHP ' . PHP_VERSION);
$add('json extension', extension_loaded('json'), 'Needed to store data');
$add('session extension', extension_loaded('session'), 'Needed to stay signed in');
$add('mbstring extension', extension_loaded('mbstring'), 'Optional: built-in fallbacks are used when missing', true);
$add('curl or openssl (for Google sign-in)', function_exists('curl_init') || extension_loaded('openssl'), 'Only needed for Google sign-in', true);

$data = __DIR__ . '/data'; $up = __DIR__ . '/uploads';
if (!is_dir($data)) @mkdir($data, 0755, true);
if (!is_dir($up)) @mkdir($up, 0755, true);
$add('"data" folder is writable', is_writable($data), $data);
$add('"uploads" folder is writable', is_writable($up), $up);

$sessionNote = '';
try {
    require_once __DIR__ . '/includes/auth.php';
    $_SESSION['check_views'] = ($_SESSION['check_views'] ?? 0) + 1;
    $sessionNote = 'Views in this session: ' . $_SESSION['check_views'] . ' (reload the page: it should go up)';
    $add('Sessions can be saved', session_status() === PHP_SESSION_ACTIVE, $sessionNote);
    $add('Account storage works', store_problem() === null, store_problem() ?? ('Saving accounts in: ' . DATA_DIR));
} catch (Throwable $t) {
    $add('Site code loads', false, $t->getMessage() . ' in ' . basename($t->getFile()) . ':' . $t->getLine());
}
$allOk = true; foreach ($rows as $r) if (!$r[1] && !$r[3]) $allOk = false;
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup check</title><link rel="stylesheet" href="css/style.css">
<style>td.ok{color:var(--teal);font-weight:700}td.bad{color:var(--danger);font-weight:700}td.warn{color:var(--accent);font-weight:700}</style></head>
<body><div class="wrap" style="padding-top:40px;padding-bottom:40px;max-width:820px;">
<h1>Setup check</h1>
<p><?= $allOk ? 'Everything needed for sign in and sign up looks fine.' : 'Fix the items marked ✗ below, then reload this page.' ?></p>
<table class="table-list"><thead><tr><th>Check</th><th>Result</th><th>Detail</th></tr></thead><tbody>
<?php foreach ($rows as [$name, $ok, $detail, $warn]): ?>
<tr><td><?= htmlspecialchars($name) ?></td>
<td class="<?= $ok ? 'ok' : ($warn ? 'warn' : 'bad') ?>"><?= $ok ? '✓ OK' : ($warn ? '! Missing' : '✗ Problem') ?></td>
<td><?= htmlspecialchars($detail) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<p style="margin-top:20px;"><a class="btn btn-gold" href="login.php">Go to sign in</a></p>
</div></body></html>
