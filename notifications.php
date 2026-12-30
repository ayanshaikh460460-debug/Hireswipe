<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$user['id'];
seed_notifications($uid);
$page_title = 'Notifications';

function time_label(string $iso): string {
    $t = strtotime($iso) ?: time(); $d = time() - $t;
    if ($d < 60) return 'Just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    if ($d < 172800) return 'Yesterday, ' . date('g:i A', $t);
    return date('d M, g:i A', $t);
}
$types = ['postjob' => ['💼', 'Post job'], 'interview' => ['📅', 'Interview'], 'profile' => ['👤', 'Profile']];

$items = store_filter('notifications', fn($n) => (int)$n['user_id'] === $uid);
usort($items, fn($a, $b) => strtotime($b['at'] ?? '') <=> strtotime($a['at'] ?? ''));

// opening the list marks everything as read (after remembering what was unread)
$unreadIds = [];
foreach ($items as $n) { if (empty($n['read'])) $unreadIds[(int)$n['id']] = true; }
$all = store_read('notifications');
foreach ($all as &$n) { if ((int)$n['user_id'] === $uid) $n['read'] = true; }
unset($n);
if ($unreadIds) store_write('notifications', $all);

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap" style="max-width:760px;">
    <div class="home-top">
      <h1>Notifications</h1>
      <div class="home-icons"><a class="icon-btn" href="<?= e_home($uid) ?>" title="Back to Home" aria-label="Back to Home">🏠</a></div>
    </div>

    <?php if (!$items): ?>
      <div class="empty"><h2 style="margin-bottom:6px">No notifications yet</h2><p style="margin:0 auto;">When something happens, it will appear here.</p></div>
    <?php else: ?>
      <div class="note-list">
        <?php foreach ($items as $n):
          $type = $types[$n['type'] ?? 'profile'] ?? $types['profile'];
          $title = $n['title'] ?? $type[1];
        ?>
          <div class="note<?= isset($unreadIds[(int)$n['id']]) ? ' unread' : '' ?>">
            <span class="note-ic t-<?= htmlspecialchars($n['type'] ?? 'profile') ?>" title="<?= htmlspecialchars($type[1]) ?>"><?= $type[0] ?></span>
            <div class="note-body">
              <div class="note-title"><?php if (!empty($n['link'])): ?><a href="<?= htmlspecialchars($n['link']) ?>"><?= htmlspecialchars($title) ?></a><?php else: ?><?= htmlspecialchars($title) ?><?php endif; ?></div>
              <div class="note-desc"><?= htmlspecialchars($n['text']) ?></div>
            </div>
            <time><?= htmlspecialchars(time_label($n['at'] ?? 'now')) ?></time>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
