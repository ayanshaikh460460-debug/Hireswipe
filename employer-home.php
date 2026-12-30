<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/seed.php';
require_once __DIR__ . '/includes/interviews.php';
require_role('employer');
seed_demo_candidates();
$user = current_user();
$uid = (int)$user['id'];
$page_title = 'Home';
$employer = ensure_employer($uid);

// Swipe right = accept, left = reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $eid = (int)($_POST['employee_id'] ?? 0);
    $emp = store_find('employees', fn($e) => (int)$e['id'] === $eid);
    $already = store_find('candidate_swipes', fn($s) => (int)$s['employer_user_id'] === $uid && (int)$s['employee_id'] === $eid);
    if ($emp && !$already && in_array($action, ['accepted', 'rejected'], true)) {
        store_insert('candidate_swipes', ['employer_user_id' => $uid, 'employee_id' => $eid, 'action' => $action, 'at' => date('c')]);
        if ($action === 'accepted') {
            notify($uid, 'You accepted ' . ($emp['full_name'] ?? 'a candidate') . '.', 'employer-home.php', 'profile', 'Candidate accepted');
            if (!empty($emp['user_id'])) notify((int)$emp['user_id'], (($employer['company'] ?? '') !== '' ? $employer['company'] : 'An employer') . ' is interested in your profile.', 'employee-home.php', 'profile', 'An employer is interested');
            interview_match_employer_candidate($uid, (int)$emp['id']);   // I1 (a)
        }
    }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') { header('Content-Type: application/json'); echo '{"ok":true}'; exit; }
    header('Location: employer-home.php');
    exit;
}

// candidates not decided yet (never your own job seeker profile)
$seen = [];
foreach (store_filter('candidate_swipes', fn($s) => (int)$s['employer_user_id'] === $uid) as $s) { $seen[(int)$s['employee_id']] = true; }
$cands = store_filter('employees', fn($e) => trim((string)($e['full_name'] ?? '')) !== '' && (int)($e['user_id'] ?? 0) !== $uid && !isset($seen[(int)$e['id']]));
usort($cands, fn($a, $b) => (int)$b['id'] <=> (int)$a['id']);

$payload = array_map(fn($e) => [
    'id' => (int)$e['id'], 'name' => $e['full_name'], 'photo' => $e['picture'] ?? null,
    'experience' => $e['experience'] ?? '', 'industry' => $e['industries'] ?? '', 'salary' => $e['expected_salary'] ?? '',
    'age' => $e['age'] ?? '', 'location' => $e['location'] ?? '', 'nationality' => $e['nationality'] ?? '',
    'qualification' => $e['qualification'] ?? '', 'type' => $e['employment_type'] ?? '', 'cv' => $e['cv'] ?? null,
], $cands);
$unread = unread_count($uid);

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap feed">
    <div class="feed-top"><h1>Candidates</h1>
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
  inner: Deck.candidateInner,
  onOpen: Deck.candidateDetails,
  stamps: ['ACCEPT', 'REJECT'],
  actions: ['accepted', 'rejected'],
  icons: ['✕', '✓'],
  noun: 'candidate',
  emptyText: 'You have seen every candidate for now. Check back soon.',
  onDecide: function (c, action) {
    fetch('employer-home.php', {
      method: 'POST',
      headers: {'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=' + action + '&employee_id=' + c.id
    }).catch(function () {});
  }
}, document.getElementById('q'), ['industry', 'location']);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
