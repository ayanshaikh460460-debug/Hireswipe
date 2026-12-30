<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/interviews.php';
$user = current_user();

$id = (int)($_GET['id'] ?? 0);
$job = store_find('jobs', fn($j) => (int)$j['id'] === $id);
if (!$job || ($job['status'] ?? 'open') === 'deleted') { http_response_code(404); die('This job is no longer available.'); }
$employer = store_find('employers', fn($e) => (int)$e['id'] === (int)$job['employer_id']);

$page_title = $job['position'];
$applied = false;
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    if (!$user || !has_profile((int)$user['id'], 'employee')) {
        $message = ['type' => 'error', 'text' => 'Sign in with a job seeker profile to apply.'];
    } else {
        $employee = store_find('employees', fn($e) => (int)$e['user_id'] === (int)$user['id']);
        $existing = store_find('applications', fn($a) => (int)$a['job_id'] === $job['id'] && (int)$a['employee_id'] === $employee['id']);
        if ($existing) {
            $message = ['type' => 'error', 'text' => 'You have already applied to this position.'];
            $applied = true;
        } else {
            store_insert('applications', [
                'job_id' => $job['id'],
                'employee_id' => $employee['id'],
                'status' => 'applied',
                'applied_at' => date('c'),
            ]);
            notify((int)$user['id'], 'You applied to ' . $job['position'] . ' at ' . ($employer['company'] ?? 'a company') . '.', 'employee-profile.php', 'postjob', 'Application sent');
            if ($employer) notify((int)$employer['user_id'], 'New application for ' . $job['position'] . '.', 'employer-dashboard.php', 'postjob', 'New application');
            interview_try_match((int)$job['id'], (int)$employee['id']);   // I1 (a)
            $message = ['type' => 'success', 'text' => 'Application sent. The employer will be in touch.'];
            $applied = true;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="job-detail">
  <div class="wrap">
    <?php if ($message): ?>
      <div class="alert <?= $message['type'] ?>"><?= htmlspecialchars($message['text']) ?></div>
    <?php endif; ?>

    <div class="company-line"><?= htmlspecialchars(($job['company'] ?? '') !== '' ? $job['company'] : ($employer['company'] ?? 'Company')) ?></div>
    <h1><?= htmlspecialchars($job['position']) ?></h1>

    <div class="facts">
      <div class="fact"><div class="label">Location</div><div class="value"><?= htmlspecialchars($job['location'] ?: '—') ?></div></div>
      <div class="fact"><div class="label">Industry</div><div class="value"><?= htmlspecialchars($job['industry'] ?: '—') ?></div></div>
      <div class="fact"><div class="label">Employment type</div><div class="value"><?= htmlspecialchars($job['employment_type'] ?: '—') ?></div></div>
      <div class="fact"><div class="label">Salary</div><div class="value"><?= htmlspecialchars($job['salary'] ?: '—') ?></div></div>
    </div>

    <div class="body-copy"><?= nl2br(htmlspecialchars($job['job_detail'] ?: 'No further detail provided.')) ?></div>

    <form method="post" style="margin-top:36px;">
      <?php if ($applied): ?>
        <button class="btn btn-outline" type="button" disabled>Applied</button>
      <?php else: ?>
        <button class="btn btn-gold" type="submit" name="apply" value="1">Apply for this position</button>
      <?php endif; ?>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
