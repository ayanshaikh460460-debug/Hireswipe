<?php
// 6.9 I2 / I4: Interview tab for both roles. Interviews are listed under a "Schedule" heading.
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$user['id'];
if (!has_profile($uid, 'employer') && !has_profile($uid, 'employee')) { header('Location: ' . home_for_user($uid)); exit; }
$page_title = 'Interview';

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$employees = []; foreach (store_read('employees') as $e) { $employees[(int)$e['id']] = $e; }
$employers = []; foreach (store_read('employers') as $e) { $employers[(int)$e['id']] = $e; }
$jobs = [];      foreach (store_read('jobs') as $j)      { $jobs[(int)$j['id']] = $j; }

$rows = store_filter('interviews', fn($v) => (int)$v['employer_user_id'] === $uid || (int)$v['employee_user_id'] === $uid);
usort($rows, fn($a, $b) => strtotime($b['at'] ?? '') <=> strtotime($a['at'] ?? ''));

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap" style="max-width:860px;">
    <div class="dash-head">
      <div>
        <h1>Interview</h1>
        <p class="sub" style="margin:0;">Video interviews with the people you matched with.</p>
      </div>
    </div>

    <h2>Schedule</h2>
    <?php if (!$rows): ?>
      <div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto;">An interview appears here when you and the other person both show interest, or when an invitation is accepted.</p></div>
    <?php else: ?>
      <div class="person-list">
        <?php foreach ($rows as $i => $v):
            $job = $jobs[(int)$v['job_id']] ?? [];
            if ((int)$v['employer_user_id'] === $uid) {                    // employer sees the candidate
                $emp = $employees[(int)$v['employee_id']] ?? [];
                $name = $emp['full_name'] ?? 'Candidate'; $img = $emp['picture'] ?? '';
            } else {                                                        // job seeker sees the company
                $co = $employers[(int)($job['employer_id'] ?? 0)] ?? [];
                $name = ($job['company'] ?? '') !== '' ? $job['company'] : ($co['company'] ?? 'Company'); $img = $co['logo'] ?? '';
            }
            $link = (string)($v['link'] ?? '');
            $okLink = strpos($link, 'https://meet.jit.si/') === 0;
        ?>
          <div class="person-row">
            <span class="avatar-sm c<?= $i % 4 ?>"><?php if ($img): ?><img src="<?= h($img) ?>" alt=""><?php else: ?><?= h(mb_strtoupper(mb_substr(trim((string)$name), 0, 1))) ?><?php endif; ?></span>
            <div class="person-info">
              <div class="position"><?= h($name) ?></div>
              <div class="company"><?= h($job['position'] ?? 'Job') ?></div>
            </div>
            <?php if ($okLink): ?><a class="btn btn-gold btn-sm" href="<?= h($link) ?>" target="_blank" rel="noopener noreferrer">Join</a><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
