<?php
// Job seeker Apply tab: Invited (6.8 H3) and Applied.
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/interviews.php';
require_role('employee');
$user = current_user();
$uid = (int)$user['id'];
$page_title = 'Apply';
$employee = store_find('employees', fn($e) => (int)$e['user_id'] === $uid);
$eid = (int)($employee['id'] ?? 0);

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// H5: accept or decline an invitation (only while it is pending)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'respond') {
    $iid = (int)($_POST['invite_id'] ?? 0);
    $resp = $_POST['response'] ?? '';
    $inv = store_find('invites', fn($i) => (int)$i['id'] === $iid && (int)$i['employee_id'] === $eid);
    if ($inv && in_array($resp, ['accepted', 'declined'], true) && (($inv['status'] ?? 'pending') === 'pending' || ($inv['status'] ?? '') === 'invited')) {
        store_update('invites', $iid, ['status' => $resp, 'responded_at' => date('c')]);
        $job = store_find('jobs', fn($j) => (int)$j['id'] === (int)$inv['job_id']);
        if (!empty($inv['employer_user_id'])) notify((int)$inv['employer_user_id'], ($employee['full_name'] ?? 'A candidate') . ' ' . $resp . ' your invitation for ' . ($job['position'] ?? 'a job') . '.', 'employer-search.php?tab=invited', 'postjob', 'Invitation ' . $resp);
        $made = $resp === 'accepted' && interview_create((int)$inv['job_id'], $eid, 'invitation');   // I1 (b)
        $_SESSION['flash_ok'] = $resp === 'accepted' ? 'Invitation accepted.' . ($made ? ' An interview was added to your Interview tab.' : '') : 'Invitation declined.';
    }
    header('Location: employee-apply.php?tab=invited');
    exit;
}

$tabs = ['invited' => 'Invited', 'applied' => 'Applied'];
$tab = $_GET['tab'] ?? 'invited';
if (!isset($tabs[$tab])) $tab = 'invited';

$employers = [];
foreach (store_read('employers') as $e) { $employers[(int)$e['id']] = $e; }
$jobs = [];
foreach (store_read('jobs') as $j) { if (($j['status'] ?? 'open') !== 'deleted') $jobs[(int)$j['id']] = $j; }

$appliedIds = [];
$applications = store_filter('applications', fn($a) => (int)$a['employee_id'] === $eid && isset($jobs[(int)$a['job_id']]));
usort($applications, fn($a, $b) => strtotime($b['applied_at'] ?? '') <=> strtotime($a['applied_at'] ?? ''));
foreach ($applications as $a) { $appliedIds[(int)$a['job_id']] = true; }

$invites = store_filter('invites', fn($i) => (int)$i['employee_id'] === $eid && isset($jobs[(int)$i['job_id']]));
usort($invites, fn($a, $b) => strtotime($b['at'] ?? '') <=> strtotime($a['at'] ?? ''));

$counts = ['invited' => count($invites), 'applied' => count($applications)];

function company_of(array $job, array $employers): string {
    return ($job['company'] ?? '') !== '' ? $job['company'] : ($employers[(int)$job['employer_id']]['company'] ?? 'Company');
}
function job_link_card(array $job, int $i, array $employers, string $tag, string $foot = ''): string {
    $co = company_of($job, $employers);
    return '<div class="job-card">'
        . '<a class="job-top" href="job.php?id=' . (int)$job['id'] . '" style="text-decoration:none;color:inherit"><span class="avatar-sm c' . ($i % 4) . '">' . h(mb_strtoupper(mb_substr(trim($co), 0, 1))) . '</span><div><div class="position">' . h($job['position'] ?? '') . '</div><div class="company">' . h($co) . '</div></div></a>'
        . '<div class="meta"><span>📍 ' . h(($job['location'] ?? '') ?: 'Location not set') . '</span></div>'
        . '<div class="tags"><span class="tag type">' . h(($job['employment_type'] ?? '') ?: 'Not specified') . '</span>' . $tag . '</div>'
        . '<div class="salary">' . h(($job['salary'] ?? '') ?: 'Salary not listed') . '</div>' . $foot . '</div>';
}
function invite_status(array $v): string { $s = $v['status'] ?? 'pending'; return in_array($s, ['pending', 'accepted', 'declined'], true) ? $s : 'pending'; }

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap">
    <div class="dash-head">
      <div>
        <h1>Apply</h1>
        <p class="sub" style="margin:0;">Jobs employers invited you to, and the ones you applied for.</p>
      </div>
    </div>

    <div class="cat-tabs" role="tablist">
      <?php foreach ($tabs as $key => $label): ?>
        <a class="cat-btn<?= $tab === $key ? ' active' : '' ?>" role="tab" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>" href="employee-apply.php?tab=<?= $key ?>"><?= h($label) ?><span class="cat-count"><?= (int)$counts[$key] ?></span></a>
      <?php endforeach; ?>
    </div>

    <?php if ($tab === 'invited'): ?>
      <?php if (!$invites): ?>
        <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;">No employer has invited you yet.</p></div>
      <?php else: ?>
        <div class="job-grid"><?php foreach ($invites as $i => $v) {
            $st = invite_status($v);
            $foot = '<div class="card-actions"><span class="status-pill ' . $st . '">' . h(ucfirst($st)) . '</span>';
            if ($st === 'pending') {
                foreach (['accepted' => ['Accept', 'btn-gold'], 'declined' => ['Decline', 'btn-outline btn-danger']] as $resp => [$label, $cls]) {
                    $foot .= '<form method="post"><input type="hidden" name="action" value="respond"><input type="hidden" name="invite_id" value="' . (int)$v['id'] . '"><input type="hidden" name="response" value="' . $resp . '"><button class="btn ' . $cls . ' btn-sm" type="submit">' . $label . '</button></form>';
                }
            }
            $foot .= '</div>';
            echo job_link_card($jobs[(int)$v['job_id']], $i, $employers, isset($appliedIds[(int)$v['job_id']]) ? '<span class="tag">Applied</span>' : '', $foot);
        } ?></div>
      <?php endif; ?>
    <?php else: ?>
      <?php if (!$applications): ?>
        <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;">You have not applied to anything yet.</p></div>
      <?php else: ?>
        <div class="job-grid"><?php foreach ($applications as $i => $a) echo job_link_card($jobs[(int)$a['job_id']], $i, $employers, '<span class="tag">Applied</span>' . (!empty($a['employer_interest']) ? '<span class="tag type">Employer interested</span>' : '')); ?></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
