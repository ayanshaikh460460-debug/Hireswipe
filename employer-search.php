<?php
// 6.8 Employer Search tab: People (H2, H3), Job (H4), Invited, Applied (H1).
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/interviews.php';
require_role('employer');
$user = current_user();
$uid = (int)$user['id'];
$page_title = 'Search';
$employer = ensure_employer($uid);

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

const PEOPLE_PER_PAGE = 8;
// H8: experience bands (years, from inclusive to exclusive)
const EXP_BANDS = ['fresher' => ['Fresher', 0, 1], '1-2' => ['1 to 2 years', 1, 3], '3-5' => ['3 to 5 years', 3, 6], '6+' => ['6 or more years', 6, 1000]];
function exp_years(string $s): ?float {
    if (stripos($s, 'fresher') !== false) return 0.0;
    return preg_match('/\d+(\.\d+)?/', $s, $m) ? (float)$m[0] : null;
}
function read_filters(array $src): array {
    $band = (string)($src['experience'] ?? '');
    return ['q' => trim((string)($src['q'] ?? '')), 'industry' => trim((string)($src['industry'] ?? '')),
            'experience' => isset(EXP_BANDS[$band]) ? $band : '', 'location' => trim((string)($src['location'] ?? ''))];
}
$tabs = ['people' => 'People', 'job' => 'Job', 'invited' => 'Invited', 'applied' => 'Applied'];

// ---- Actions (post, then redirect back) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $back = 'employer-search.php';

    if ($action === 'invite') {                                   // H3
        $pg = max(1, (int)($_POST['page'] ?? 1));
        $back .= '?' . http_build_query(['tab' => 'people'] + array_filter(read_filters($_POST), fn($v) => $v !== '') + ['page' => $pg]);
        $eid = (int)($_POST['employee_id'] ?? 0);
        $jid = (int)($_POST['job_id'] ?? 0);
        $emp = store_find('employees', fn($e) => (int)$e['id'] === $eid);
        $job = store_find('jobs', fn($j) => (int)$j['id'] === $jid && (int)$j['employer_id'] === (int)$employer['id'] && ($j['status'] ?? 'open') === 'open');
        if (!$emp || (int)($emp['user_id'] ?? 0) === $uid) {
            $_SESSION['search_err'] = 'That person could not be invited.';
        } elseif (!$job) {
            $_SESSION['search_err'] = 'Choose one of your open jobs to invite for.';
        } elseif (store_find('invites', fn($i) => (int)$i['job_id'] === $jid && (int)$i['employee_id'] === $eid)) {
            $_SESSION['search_err'] = ($emp['full_name'] ?? 'This person') . ' is already invited to ' . $job['position'] . '.';   // H3: no double invite
        } elseif (store_insert('invites', ['employer_user_id' => $uid, 'employee_id' => $eid, 'job_id' => $jid, 'status' => 'pending', 'at' => date('c')]) === 0) {
            $_SESSION['search_err'] = 'Could not save the invitation. Please make the data folder writable and try again.';
        } else {
            $company = ($job['company'] ?? '') !== '' ? $job['company'] : ($employer['company'] ?: 'An employer');
            if (!empty($emp['user_id'])) notify((int)$emp['user_id'], $company . ' invited you to apply for ' . $job['position'] . '.', 'employee-apply.php?tab=invited', 'postjob', 'You are invited');
            notify($uid, 'You invited ' . ($emp['full_name'] ?? 'a candidate') . ' to apply for ' . $job['position'] . '.', 'employer-search.php?tab=invited', 'postjob', 'Invitation sent');
            $_SESSION['flash_ok'] = 'Invitation sent to ' . ($emp['full_name'] ?? 'the candidate') . '.';
        }
    } elseif ($action === 'interest') {                           // H6: show interest in an applicant
        $back .= '?tab=applied';
        $aid = (int)($_POST['application_id'] ?? 0);
        $jobIds = array_map(fn($j) => (int)$j['id'], store_filter('jobs', fn($j) => (int)$j['employer_id'] === (int)$employer['id'] && ($j['status'] ?? 'open') !== 'deleted'));
        $app = store_find('applications', fn($a) => (int)$a['id'] === $aid && in_array((int)$a['job_id'], $jobIds, true));
        if ($app && empty($app['employer_interest'])) {
            store_update('applications', $aid, ['employer_interest' => true, 'interest_at' => date('c')]);
            $emp = store_find('employees', fn($e) => (int)$e['id'] === (int)$app['employee_id']);
            $job = store_find('jobs', fn($j) => (int)$j['id'] === (int)$app['job_id']);
            $company = ($job['company'] ?? '') !== '' ? $job['company'] : ($employer['company'] ?: 'An employer');
            if ($emp && !empty($emp['user_id'])) notify((int)$emp['user_id'], $company . ' is interested in your application for ' . ($job['position'] ?? 'a job') . '.', 'employee-apply.php?tab=applied', 'postjob', 'An employer is interested');
            $made = interview_try_match((int)$app['job_id'], (int)$app['employee_id']);   // I1 (a)
            $_SESSION['flash_ok'] = 'Interest shown to ' . ($emp['full_name'] ?? 'the applicant') . '.' . ($made ? ' An interview was added to your Interview tab.' : '');
        }
    } elseif ($action === 'delete_job') {                         // H4 Delete (6.7)
        $back .= '?tab=job';
        $del = (int)($_POST['job_id'] ?? 0);
        $own = store_find('jobs', fn($j) => (int)$j['id'] === $del && (int)$j['employer_id'] === (int)$employer['id'] && ($j['status'] ?? 'open') !== 'deleted');
        if ($own) { store_update('jobs', $del, ['status' => 'deleted']); $_SESSION['flash_ok'] = 'Job deleted.'; }
    }
    header('Location: ' . $back);
    exit;
}

$tab = $_GET['tab'] ?? 'people';
if (!isset($tabs[$tab])) $tab = 'people';
$searchErr = $_SESSION['search_err'] ?? null; unset($_SESSION['search_err']);

// ---- Data ----
$employees = [];
foreach (store_read('employees') as $e) { $employees[(int)$e['id']] = $e; }

$myJobs = store_filter('jobs', fn($j) => (int)$j['employer_id'] === (int)$employer['id'] && ($j['status'] ?? 'open') !== 'deleted');
usort($myJobs, fn($a, $b) => strtotime($b['posted_at'] ?? '') <=> strtotime($a['posted_at'] ?? ''));
$jobsById = [];
foreach ($myJobs as $j) { $jobsById[(int)$j['id']] = $j; }
$openJobs = array_values(array_filter($myJobs, fn($j) => ($j['status'] ?? 'open') === 'open'));

// Invitations of this employer (ignore deleted jobs)
$invites = store_filter('invites', fn($i) => (int)($i['employer_user_id'] ?? 0) === $uid && isset($jobsById[(int)($i['job_id'] ?? 0)]) && isset($employees[(int)($i['employee_id'] ?? 0)]));
usort($invites, fn($a, $b) => strtotime($b['at'] ?? '') <=> strtotime($a['at'] ?? ''));
$invitedPair = [];
foreach ($invites as $i) { $invitedPair[(int)$i['job_id'] . ':' . (int)$i['employee_id']] = true; }

// Applicants to your jobs
$applied = store_filter('applications', fn($a) => isset($jobsById[(int)$a['job_id']]) && isset($employees[(int)($a['employee_id'] ?? 0)]));
usort($applied, fn($a, $b) => strtotime($b['applied_at'] ?? '') <=> strtotime($a['applied_at'] ?? ''));

// People (H2): search by name, paged
$f = read_filters($_GET);
$q = $f['q'];
$filtered = $f['q'] !== '' || $f['industry'] !== '' || $f['experience'] !== '' || $f['location'] !== '';
$people = array_values(array_filter($employees, function ($e) use ($uid, $f) {
    $name = trim((string)($e['full_name'] ?? ''));
    if ($name === '' || (int)($e['user_id'] ?? 0) === $uid) return false;
    if ($f['q'] !== '' && mb_stripos($name, $f['q']) === false) return false;
    if ($f['industry'] !== '' && mb_stripos((string)($e['industries'] ?? ''), $f['industry']) === false) return false;
    if ($f['location'] !== '' && mb_stripos((string)($e['location'] ?? ''), $f['location']) === false) return false;
    if ($f['experience'] !== '') {
        $y = exp_years((string)($e['experience'] ?? ''));
        [, $lo, $hi] = EXP_BANDS[$f['experience']];
        if ($y === null || $y < $lo || $y >= $hi) return false;
    }
    return true;
}));
// suggestions for the industry and location boxes
$indOpts = []; $locOpts = [];
foreach ($employees as $e) {
    foreach (explode(',', (string)($e['industries'] ?? '')) as $x) { $x = trim($x); if ($x !== '') $indOpts[mb_strtolower($x)] = $x; }
    $l = trim((string)($e['location'] ?? '')); if ($l !== '') $locOpts[mb_strtolower($l)] = $l;
}
sort($indOpts); sort($locOpts);
usort($people, fn($a, $b) => (int)$b['id'] <=> (int)$a['id']);
$totalPeople = count($people);
$pages = max(1, (int)ceil($totalPeople / PEOPLE_PER_PAGE));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$pagePeople = array_slice($people, ($page - 1) * PEOPLE_PER_PAGE, PEOPLE_PER_PAGE);

$counts = ['people' => count(array_filter($employees, fn($e) => trim((string)($e['full_name'] ?? '')) !== '' && (int)($e['user_id'] ?? 0) !== $uid)),
           'job' => count($myJobs), 'invited' => count($invites), 'applied' => count($applied)];

function avatar_html(array $e): string {
    $name = trim((string)($e['full_name'] ?? ''));
    return !empty($e['picture']) ? '<img src="' . h($e['picture']) . '" alt="">' : h($name !== '' ? mb_strtoupper(mb_substr($name, 0, 1)) : '?');
}
function person_card(array $e, int $i, string $extra = '', string $foot = ''): string {
    return '<div class="job-card">'
        . '<div class="job-top"><span class="avatar-sm c' . ($i % 4) . '">' . avatar_html($e) . '</span><div><div class="position">' . h($e['full_name'] ?? '') . '</div><div class="company">' . h($e['qualification'] ?? '') . '</div></div></div>'
        . '<div class="meta"><span>📍 ' . h(($e['location'] ?? '') ?: 'Location not set') . '</span><span>💼 ' . h(($e['industries'] ?? '') ?: 'Industry not given') . '</span></div>'
        . '<div class="tags"><span class="tag type">' . h(($e['experience'] ?? '') ?: 'Experience not given') . '</span>' . $extra . '</div>'
        . '<div class="salary">' . h(($e['expected_salary'] ?? '') ?: 'Salary not given') . '</div>' . $foot . '</div>';
}
function page_url(int $p, array $f): string { return 'employer-search.php?' . http_build_query(['tab' => 'people'] + array_filter($f, fn($v) => $v !== '') + ['page' => $p]); }
function status_of(array $v): string { $s = $v['status'] ?? 'pending'; return in_array($s, ['pending', 'accepted', 'declined'], true) ? $s : 'pending'; }

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap">
    <?php if ($searchErr): ?><div class="alert error"><?= h($searchErr) ?></div><?php endif; ?>
    <div class="dash-head">
      <div>
        <h1>Search</h1>
        <p class="sub" style="margin:0;">Find people, and keep track of invitations and applicants.</p>
      </div>
    </div>

    <div class="cat-tabs" role="tablist">
      <?php foreach ($tabs as $key => $label): ?>
        <a class="cat-btn<?= $tab === $key ? ' active' : '' ?>" role="tab" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>" href="employer-search.php?tab=<?= $key ?>"><?= h($label) ?><span class="cat-count"><?= (int)$counts[$key] ?></span></a>
      <?php endforeach; ?>
    </div>

    <?php if ($tab === 'people'): ?>
      <form method="get" class="people-filter" role="search">
        <input type="hidden" name="tab" value="people">
        <div class="home-bar">
          <label class="searchbar"><span>🔍</span><input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Search by name" autocomplete="off"></label>
          <button class="btn btn-outline" type="submit">Search</button>
          <?php if ($filtered): ?><a class="btn btn-outline" href="employer-search.php?tab=people">Clear</a><?php endif; ?>
        </div>
        <div class="filter-row">
          <label>Industry<input type="text" name="industry" list="dl-ind" value="<?= h($f['industry']) ?>" placeholder="Any" autocomplete="off"></label>
          <label>Experience<select name="experience"><option value="">Any</option><?php foreach (EXP_BANDS as $k => $b): ?><option value="<?= h($k) ?>"<?= $f['experience'] === $k ? ' selected' : '' ?>><?= h($b[0]) ?></option><?php endforeach; ?></select></label>
          <label>Location<input type="text" name="location" list="dl-loc" value="<?= h($f['location']) ?>" placeholder="Any" autocomplete="off"></label>
        </div>
        <datalist id="dl-ind"><?php foreach ($indOpts as $o): ?><option value="<?= h($o) ?>"><?php endforeach; ?></datalist>
        <datalist id="dl-loc"><?php foreach ($locOpts as $o): ?><option value="<?= h($o) ?>"><?php endforeach; ?></datalist>
      </form>

      <?php if (!$pagePeople): ?>
        <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;"><?= $filtered ? 'Nobody matches. Try a different name, or clear the filters.' : 'No job seekers have joined yet.' ?></p></div>
      <?php else: ?>
        <?php if (!$openJobs): ?><div class="alert error">You need an open job before you can invite anyone. <a href="post-job.php">Post a job</a>.</div><?php endif; ?>
        <div class="person-list">
          <?php foreach ($pagePeople as $i => $e):
              $eid = (int)$e['id'];
              $free = array_values(array_filter($openJobs, fn($j) => !isset($invitedPair[(int)$j['id'] . ':' . $eid])));
              $info = array_filter([$e['qualification'] ?? '', $e['location'] ?? '', $e['experience'] ?? '', $e['industries'] ?? '']);
          ?>
            <div class="person-row">
              <span class="avatar-sm c<?= ($i + ($page - 1) * PEOPLE_PER_PAGE) % 4 ?>"><?= avatar_html($e) ?></span>
              <div class="person-info">
                <div class="position"><?= h($e['full_name']) ?></div>
                <div class="company"><?= h(implode(' · ', $info) ?: 'No details yet') ?></div>
              </div>
              <?php if (!$openJobs): ?>
                <button class="btn btn-gold btn-sm" type="button" disabled title="Post a job first">Invite</button>
              <?php elseif (!$free): ?>
                <button class="btn btn-outline btn-sm" type="button" disabled>Invited</button>
              <?php else: ?>
                <form method="post" class="invite-form">
                  <input type="hidden" name="action" value="invite">
                  <input type="hidden" name="employee_id" value="<?= $eid ?>">
                  <input type="hidden" name="q" value="<?= h($f['q']) ?>"><input type="hidden" name="industry" value="<?= h($f['industry']) ?>"><input type="hidden" name="experience" value="<?= h($f['experience']) ?>"><input type="hidden" name="location" value="<?= h($f['location']) ?>"><input type="hidden" name="page" value="<?= $page ?>">
                  <?php if (count($openJobs) > 1): ?>
                    <select name="job_id" aria-label="Job to invite for">
                      <?php foreach ($openJobs as $j): $taken = isset($invitedPair[(int)$j['id'] . ':' . $eid]); ?>
                        <option value="<?= (int)$j['id'] ?>"<?= $taken ? ' disabled' : '' ?><?= (!$taken && (int)$j['id'] === (int)$free[0]['id']) ? ' selected' : '' ?>><?= h($j['position']) ?><?= $taken ? ' (invited)' : '' ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php else: ?>
                    <input type="hidden" name="job_id" value="<?= (int)$free[0]['id'] ?>"><span class="invite-job">for <?= h($free[0]['position']) ?></span>
                  <?php endif; ?>
                  <button class="btn btn-gold btn-sm" type="submit">Invite</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
          <nav class="pager" aria-label="Pages">
            <?php if ($page > 1): ?><a class="cat-btn" href="<?= h(page_url($page - 1, $f)) ?>">‹ Previous</a><?php endif; ?>
            <span class="pager-info">Page <?= $page ?> of <?= $pages ?> · <?= $totalPeople ?> <?= $filtered ? 'matching' : '' ?> people</span>
            <?php if ($page < $pages): ?><a class="cat-btn" href="<?= h(page_url($page + 1, $f)) ?>">Next ›</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>

    <?php elseif ($tab === 'job'): ?>
      <?php if (!$myJobs): ?>
        <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;">You have not posted a job yet. <a href="post-job.php">Post one</a>.</p></div>
      <?php else: ?>
        <div class="job-grid">
          <?php foreach ($myJobs as $i => $j): ?>
            <div class="job-card">
              <a class="job-top" href="job.php?id=<?= (int)$j['id'] ?>" style="text-decoration:none;color:inherit">
                <span class="avatar-sm c<?= $i % 4 ?>"><?= h(mb_strtoupper(mb_substr(trim((string)($j['position'] ?? '?')), 0, 1))) ?></span>
                <div><div class="position"><?= h($j['position'] ?? '') ?></div><div class="company"><?= h(($j['company'] ?? '') !== '' ? $j['company'] : $employer['company']) ?></div></div>
              </a>
              <div class="meta"><span>📍 <?= h(($j['location'] ?? '') ?: 'Location not set') ?></span><span>💼 <?= h(($j['industry'] ?? '') ?: 'General') ?></span></div>
              <div class="tags"><span class="tag type"><?= h(($j['employment_type'] ?? '') ?: 'Not specified') ?></span></div>
              <div class="salary"><?= h(($j['salary'] ?? '') ?: 'Salary not listed') ?></div>
              <div class="card-actions">
                <a class="btn btn-outline btn-sm" href="post-job.php?id=<?= (int)$j['id'] ?>">Edit</a>
                <form method="post" onsubmit="return confirm('Delete this job?')">
                  <input type="hidden" name="action" value="delete_job"><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                  <button class="btn btn-outline btn-sm btn-danger" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php elseif ($tab === 'invited'): ?>
      <?php if (!$invites): ?>
        <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;">You have not invited anyone yet. Use <a href="employer-search.php?tab=people">People</a> to send an invitation.</p></div>
      <?php else: ?>
        <div class="job-grid"><?php foreach ($invites as $i => $v) { $st = status_of($v); echo person_card($employees[(int)$v['employee_id']], $i, '<span class="tag">' . h($jobsById[(int)$v['job_id']]['position']) . '</span>', '<div class="card-actions"><span class="status-pill ' . $st . '">' . h(ucfirst($st)) . '</span></div>'); } ?></div>
      <?php endif; ?>

    <?php else: ?>
      <?php if (!$applied): ?>
        <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;">Nobody has applied to your jobs yet.</p></div>
      <?php else: ?>
        <div class="job-grid"><?php foreach ($applied as $i => $a) {
            $foot = !empty($a['employer_interest'])
                ? '<div class="card-actions"><button class="btn btn-outline btn-sm" type="button" disabled>Interest shown</button></div>'
                : '<form method="post" class="card-actions"><input type="hidden" name="action" value="interest"><input type="hidden" name="application_id" value="' . (int)$a['id'] . '"><button class="btn btn-gold btn-sm" type="submit">Show interest</button></form>';
            echo person_card($employees[(int)$a['employee_id']], $i, '<span class="tag">Applied: ' . h($jobsById[(int)$a['job_id']]['position']) . '</span>', $foot);
        } ?></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
