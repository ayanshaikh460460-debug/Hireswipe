<?php
// MySQL data layer (tables are in database/schema.sql).
require_once __DIR__ . '/config.php';

// Where accounts are saved. Normally the project's "data" folder. If that folder (or its files) cannot be
// written on this computer, fall back to a writable folder in the system temp directory so the site still works.
function _pick_data_dir(): string {
    $primary = __DIR__ . '/../data/';
    if (!is_dir($primary)) @mkdir($primary, 0755, true);
    $ok = is_dir($primary) && is_writable($primary);
    if ($ok) {
        foreach (glob($primary . '*.json') ?: [] as $f) { if (!is_writable($f)) { $ok = false; break; } }
    }
    if ($ok) return $primary;
    $alt = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'foremploye_data_' . md5(__DIR__) . DIRECTORY_SEPARATOR;
    if (!is_dir($alt)) @mkdir($alt, 0777, true);
    return is_writable($alt) ? $alt : $primary;
}
define('DATA_DIR', _pick_data_dir());

require_once __DIR__ . '/db-config.php';

 function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host = 'localhost';
        $port = '3307';
        $database = 'hireswipe';
        $username = 'root';
        $password = '';

        try {
            $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);

        } catch (PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }

    return $pdo;
}

// Table and column names cannot be bound as parameters, so only simple names are allowed.
function _ident(string $n): string {
    if (!preg_match('/^[a-z_]+$/', $n)) throw new InvalidArgumentException('Bad name');
    return "`$n`";
}

function store_read(string $name): array {
    return db()->query('SELECT * FROM ' . _ident($name) . ' ORDER BY id')->fetchAll();
}

function _save(string $name, array $row, bool $upsert = false): int {
    $cols = array_map('_ident', array_keys($row));
    $sql = 'INSERT INTO ' . _ident($name) . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    if ($upsert) $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(',', array_map(fn($c) => "$c=VALUES($c)", $cols));
    $st = db()->prepare($sql);
    $st->execute(array_map(fn($v) => is_bool($v) ? (int)$v : $v, array_values($row)));
    return (int)db()->lastInsertId();
}

function store_write(string $name, array $rows): bool {
    foreach ($rows as $r) _save($name, $r, true);
    return true;
}

function store_insert(string $name, array $row): int {
    unset($row['id']);
    return _save($name, $row);
}

function store_update(string $name, int $id, array $fields): bool {
    if (!$fields) return true;
    $set = implode(',', array_map(fn($c) => _ident($c) . '=?', array_keys($fields)));
    $st = db()->prepare('UPDATE ' . _ident($name) . " SET $set WHERE id=?");
    return $st->execute([...array_map(fn($v) => is_bool($v) ? (int)$v : $v, array_values($fields)), $id]);
}

function store_find(string $name, callable $predicate): ?array {
    foreach (store_read($name) as $r) {
        if ($predicate($r)) return $r;
    }
    return null;
}

function store_filter(string $name, ?callable $predicate = null): array {
    $rows = store_read($name);
    return $predicate ? array_values(array_filter($rows, $predicate)) : $rows;
}

// Always returns a complete employer row; creates an empty one if it is missing.
function ensure_employer(int $userId): array {
    $defaults = ['company' => '', 'logo' => null, 'logo_name' => null, 'location' => '', 'industry' => ''];
    $row = store_find('employers', fn($e) => (int)($e['user_id'] ?? 0) === $userId);
    if (!$row) {
        $id = store_insert('employers', ['user_id' => $userId] + $defaults);
        $row = ['id' => $id, 'user_id' => $userId];
    }
    return array_merge($defaults, $row);
}

// Returns a plain-language problem if the database cannot be used, otherwise null.
function store_problem(): ?string {
    try { db()->query('SELECT 1 FROM users LIMIT 1'); return null; }
    catch (Throwable $e) { return 'Cannot connect to the database. Start MySQL, import database/schema.sql and check includes/db-config.php.'; }
}

// Notifications (shown on the bell and in the notification list)
function notify(int $userId, string $text, ?string $link = null, string $type = 'profile', ?string $title = null): void {
    $titles = ['postjob' => 'Job update', 'interview' => 'Interview', 'profile' => 'Profile update'];
    store_insert('notifications', ['user_id' => $userId, 'type' => $type, 'title' => $title ?? ($titles[$type] ?? 'Update'),
        'text' => $text, 'link' => $link, 'read' => false, 'at' => date('c')]);
}
// Static sample notifications (post job, interview, profile) added once per account.
function seed_notifications(int $userId): void {
    if (store_find('notifications', fn($n) => (int)$n['user_id'] === $userId && !empty($n['seeded']))) return;
    $rows = [
        ['postjob', 'New job posted', 'A new job was posted: Senior Accountant at Patel & Sons Textiles, Ahmedabad.', 'index.php', 2 * 3600],
        ['interview', 'Interview scheduled', 'An interview is booked for Friday at 10:30 AM at Hotel Kalyan, SG Highway.', null, 26 * 3600],
        ['profile', 'Profile viewed', 'Your profile was viewed 5 times this week.', null, 50 * 3600],
    ];
    foreach ($rows as $r) {
        store_insert('notifications', ['user_id' => $userId, 'type' => $r[0], 'title' => $r[1], 'text' => $r[2], 'link' => $r[3],
            'read' => false, 'seeded' => true, 'at' => date('c', time() - $r[4])]);
    }
}
function unread_count(int $userId): int {
    return count(store_filter('notifications', fn($n) => (int)$n['user_id'] === $userId && empty($n['read'])));
}
