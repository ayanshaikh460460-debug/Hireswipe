<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_role('employer');
$user = current_user();
$page_title = 'My jobs';

$employer = ensure_employer((int)$user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['delete_job'])) {
    $del = (int)$_POST['delete_job'];
    $own = store_find('jobs', fn($j) => (int)$j['id'] === $del && (int)$j['employer_id'] === (int)$employer['id']);
    if ($own) store_update('jobs', $del, ['status' => 'deleted']);
    header('Location: employer-dashboard.php');
    exit;
}

$jobs = store_filter('jobs', fn($j) => (int)$j['employer_id'] === $employer['id'] && ($j['status'] ?? 'open') !== 'deleted');
usort($jobs, fn($a, $b) => strtotime($b['posted_at'] ?? '') <=> strtotime($a['posted_at'] ?? ''));

$applications = store_read('applications');
foreach ($jobs as &$j) {
    $j['applicant_count'] = count(array_filter($applications, fn($a) => (int)$a['job_id'] === (int)$j['id']));
}
unset($j);

$openCount = count(array_filter($jobs, fn($j) => ($j['status'] ?? 'open') === 'open'));
$totalApplicants = array_sum(array_column($jobs, 'applicant_count'));

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap">
    <div class="dash-head">
      <div>
        <h1><?= htmlspecialchars($employer['company'] ?: 'Your company') ?></h1>
        <p class="sub" style="margin:0;">Your postings and who has applied.</p>
      </div>
      <a href="post-job.php" class="btn btn-gold">Post a job</a>
    </div>

    <div class="stat-row">
      <div class="stat"><div class="n"><?= count($jobs) ?></div><div class="l">Total postings</div></div>
      <div class="stat"><div class="n"><?= $openCount ?></div><div class="l">Open now</div></div>
      <div class="stat"><div class="n"><?= $totalApplicants ?></div><div class="l">Applicants</div></div>
    </div>

    <?php if (empty($jobs)): ?>
      <div class="empty"><p>No jobs posted yet. <a href="post-job.php">Post your first one</a>.</p></div>
    <?php else: ?>
      <table class="table-list">
        <thead><tr><th>Position</th><th>Location</th><th>Type</th><th>Applicants</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($jobs as $j): ?>
          <tr>
            <td><a href="job.php?id=<?= $j['id'] ?>"><?= htmlspecialchars($j['position'] ?? '') ?></a></td>
            <td><?= htmlspecialchars(($j['location'] ?? '') ?: '—') ?></td>
            <td><?= htmlspecialchars(($j['employment_type'] ?? '') ?: '—') ?></td>
            <td><?= (int)$j['applicant_count'] ?></td>
            <td><span class="status-pill <?= ($j['status'] ?? 'open') === 'open' ? 'open' : '' ?>"><?= htmlspecialchars($j['status'] ?? 'open') ?></span></td>
            <td><form method="post" onsubmit="return confirm('Delete this job?')"><input type="hidden" name="delete_job" value="<?= (int)$j['id'] ?>"><button class="link-btn" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
