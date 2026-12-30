<?php
// Copies the old data/*.json records into MySQL. Run once: php database/import-json.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../includes/store.php';
if (store_read('users')) exit("The database already has users, so nothing was imported.\n");
foreach (['users','employees','employers','jobs','applications','swipes','candidate_swipes','invites','interviews','notifications'] as $t) {
    $file = __DIR__ . "/../data/$t.json";
    $rows = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
    $done = 0;
    foreach ($rows as $r) {
        try { _save($t, $r); $done++; }
        catch (PDOException $e) { echo "Skipped $t #{$r['id']}: {$e->getMessage()}\n"; }
    }
    echo "$t: $done of " . count($rows) . " imported\n";
}
