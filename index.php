<?php
require_once __DIR__ . '/includes/store.php';
$page_title = 'Find work';

$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');

$jobs = store_filter('jobs', function ($j) use ($q, $location) {
    if (($j['status'] ?? 'open') !== 'open') return false;
    if ($q !== '' && stripos($j['position'], $q) === false && stripos($j['industry'] ?? '', $q) === false) return false;
    if ($location !== '' && stripos($j['location'] ?? '', $location) === false) return false;
    return true;
});
usort($jobs, fn($a, $b) => strtotime($b['posted_at']) <=> strtotime($a['posted_at']));

$employerById = [];
foreach (store_read('employers') as $e) { $employerById[$e['id']] = $e; }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="wrap">
    <div class="hero-panel">
      <span class="kicker">👋 Hiring, made friendly</span>
      <h1>Your next <em>job</em>, or <em>hire</em>, starts here.</h1>
      <p>Employers post what they need. Job seekers show what they bring. HireSwipe brings you together.</p>

      <form class="search-ledger" method="get" action="index.php">
        <input type="text" name="q" placeholder="Position or industry" value="<?= h($q) ?>">
        <input type="text" class="loc" name="location" placeholder="Location" value="<?= h($location) ?>">
        <button type="submit">Search</button>
      </form>
    </div>
  </div>
</section>

<section class="listing">
  <div class="wrap">
    <div class="listing-head">
      <h2>Open positions</h2>
      <span class="count"><?= count($jobs) ?> listed</span>
    </div>

    <?php if (empty($jobs)): ?>
      <div class="empty"><p style="margin:0 auto;">No positions match that search yet. Try clearing the filters, or check back soon.</p></div>
    <?php else: ?>
      <div class="job-grid">
      <?php foreach ($jobs as $i => $job):
        $emp = $employerById[$job['employer_id']] ?? [];
        $company = ($job['company'] ?? '') !== '' ? $job['company'] : ($emp['company'] ?? 'Company');
        $initial = mb_strtoupper(mb_substr($company !== '' ? $company : '?', 0, 1));
      ?>
        <a class="job-card" href="job.php?id=<?= (int)$job['id'] ?>">
          <div class="job-top">
            <span class="avatar-sm c<?= $i % 4 ?>"><?php if (!empty($emp['logo'])): ?><img src="<?= h($emp['logo']) ?>" alt=""><?php else: ?><?= h($initial) ?><?php endif; ?></span>
            <div>
              <div class="position"><?= h($job['position']) ?></div>
              <div class="company"><?= h($company) ?></div>
            </div>
          </div>
          <div class="meta">
            <span>📍 <?= h($job['location'] ?: 'Location not set') ?></span>
            <span>💼 <?= h($job['industry'] ?: 'General') ?></span>
          </div>
          <?php if (!empty($job['employment_type'])): ?><div class="tags"><span class="tag type"><?= h($job['employment_type']) ?></span></div><?php endif; ?>
          <div class="salary"><?= $job['salary'] ? h($job['salary']) : 'Salary not listed' ?></div>
        </a>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
