<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/seed.php';
require_once __DIR__ . '/includes/interviews.php';
require_role('employee');
seed_demo_jobs();
$user = current_user();
$uid = (int)$user['id'];
$page_title = 'Home';

$employee = store_find('employees', fn($e) => (int)$e['user_id'] === $uid);
$employers = [];
foreach (store_read('employers') as $e) { $employers[(int)$e['id']] = $e; }

// D2 / D3: record interest or rejection, then the next card appears
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $jid = (int)($_POST['job_id'] ?? 0);
    $job = store_find('jobs', fn($j) => (int)$j['id'] === $jid);
    $already = store_find('swipes', fn($s) => (int)$s['user_id'] === $uid && (int)$s['job_id'] === $jid);
    if ($job && !$already && in_array($action, ['interested', 'rejected'], true)) {
        store_insert('swipes', ['user_id' => $uid, 'job_id' => $jid, 'action' => $action, 'at' => date('c')]);
        if ($action === 'interested') {
            $co = $employers[(int)$job['employer_id']] ?? [];
            notify($uid, 'You showed interest in ' . $job['position'] . ' at ' . ($co['company'] ?? 'a company') . '.', 'employee-home.php', 'postjob', 'Interest recorded');
            if (!empty($co['user_id'])) notify((int)$co['user_id'], 'A job seeker is interested in ' . $job['position'] . '.', 'employer-dashboard.php', 'postjob', 'New interest in your job');
            if ($employee) interview_try_match($jid, (int)$employee['id']);   // I1 (a)
        }
    }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') { header('Content-Type: application/json'); echo '{"ok":true}'; exit; }
    header('Location: employee-home.php');
    exit;
}

// D4: never show jobs already rejected / interested / applied to, deleted jobs, or your own postings
$seen = [];
foreach (store_filter('swipes', fn($s) => (int)$s['user_id'] === $uid) as $s) { $seen[(int)$s['job_id']] = true; }
foreach (store_filter('applications', fn($a) => (int)$a['employee_id'] === (int)$employee['id']) as $a) { $seen[(int)$a['job_id']] = true; }

$jobs = store_filter('jobs', function ($j) use ($seen, $employers, $uid) {
    if (($j['status'] ?? 'open') !== 'open' || isset($seen[(int)$j['id']])) return false;
    return (int)($employers[(int)$j['employer_id']]['user_id'] ?? 0) !== $uid;
});
usort($jobs, fn($a, $b) => strtotime($b['posted_at'] ?? '') <=> strtotime($a['posted_at'] ?? ''));

$payload = array_map(function ($j) use ($employers) {
    $co = $employers[(int)$j['employer_id']] ?? [];
    return [
        'id' => (int)$j['id'], 'company' => (($j['company'] ?? '') !== '' ? $j['company'] : ($co['company'] ?? 'Company')), 'logo' => $co['logo'] ?? null,
        'industry' => $j['industry'] ?? '', 'jobType' => $j['job_type'] ?? '',
        'position' => $j['position'] ?? '', 'type' => $j['employment_type'] ?? '', 'experience' => $j['experience'] ?? '',
        'salary' => $j['salary'] ?? '', 'description' => $j['job_detail'] ?? '', 'address' => $j['address'] ?? '',
        'workplace' => $j['workplace_type'] ?? '', 'location' => $j['location'] ?? '',
    ];
}, $jobs);
$unread = unread_count($uid);

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap feed">
    <div class="feed-top"><h1>Jobs for you</h1>
      <a class="icon-link" href="notifications.php" aria-label="Notifications"><svg viewBox="0 0 24 24"><path d="M6 9a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9M10 21h4"/></svg><?php if ($unread): ?><span class="bell-count"><?= (int)$unread ?></span><?php endif; ?></a>
    </div>
    <label class="searchbar"><input type="search" id="q" placeholder="Search by industry or location" autocomplete="off"></label>
    <div id="deck"></div>
  </div>
</section>

<script src="js/deck.js"></script>
<script>
Deck.search({
  el: document.getElementById('deck'),
  jobs: <?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
  onDecide: function (job, action) {
    fetch('employee-home.php', {
      method: 'POST',
      headers: {'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=' + action + '&job_id=' + job.id
    }).catch(function () {});
  }
}, document.getElementById('q'), ['industry', 'location']);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
