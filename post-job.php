<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validate.php';
require_once __DIR__ . '/includes/maps-config.php';
require_role('employer');
$user = current_user();
$uid = (int)$user['id'];
$page_title = 'Post a job';
$employer = ensure_employer($uid);
$errors = [];

// 6.7 / H4: ?id=... edits one of your own jobs instead of posting a new one
$editId = (int)($_GET['id'] ?? 0);
$job = null;
if ($editId > 0) {
    $job = store_find('jobs', fn($j) => (int)$j['id'] === $editId && (int)$j['employer_id'] === (int)$employer['id'] && ($j['status'] ?? 'open') !== 'deleted');
    if (!$job) { $_SESSION['flash_ok'] = 'That job is no longer available.'; header('Location: employer-search.php?tab=job'); exit; }
}
$isEdit = $job !== null;
$page_title = $isEdit ? 'Edit job' : 'Post a job';
$dv = fn(string $k, string $fallback = '') => $isEdit ? (string)($job[$k] ?? $fallback) : $fallback;   // saved value when editing

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['position'] ?? '');       $company = trim($_POST['company'] ?? '');
    $type = trim($_POST['employment_type'] ?? ''); $experience = trim($_POST['experience'] ?? '');
    $salary = trim($_POST['salary'] ?? '');        $address = trim($_POST['address'] ?? '');
    $lat = trim($_POST['lat'] ?? '');              $lng = trim($_POST['lng'] ?? '');
    $jobType = trim($_POST['job_type'] ?? '');     $workplace = trim($_POST['workplace_type'] ?? '');
    $detail = trim($_POST['job_detail'] ?? '');

    if ($err = check_text($title, 'Title', 3, 200)) $errors['position'] = $err;
    if ($err = check_text($company, 'Company name', 2, 200)) $errors['company'] = $err;
    if ($err = check_choice($type, EMPLOYMENT_TYPES, 'employment type', true)) $errors['employment_type'] = $err;
    if ($err = check_text($experience, 'Experience', 1, 50)) $errors['experience'] = $err;
    if ($err = check_text($salary, 'Expected salary', 1, 100)) $errors['salary'] = $err;
    if ($err = check_text($address, 'Address', 3, 300)) $errors['address'] = $err;
    if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) $errors['map'] = 'Pin the place on the map.';
    if ($err = check_choice($jobType, JOB_TYPES, 'job type', true)) $errors['job_type'] = $err;
    if ($err = check_choice($workplace, WORKPLACE_TYPES, 'workplace type', true)) $errors['workplace_type'] = $err;
    if ($err = check_text($detail, 'Job detail', 20, 5000)) $errors['job_detail'] = $err;

    if (!$errors && $isEdit) {
        $ok = store_update('jobs', $editId, [
            'company' => $company, 'position' => $title, 'location' => $address, 'address' => $address, 'lat' => (float)$lat, 'lng' => (float)$lng,
            'employment_type' => $type, 'job_type' => $jobType, 'workplace_type' => $workplace,
            'experience' => $experience, 'salary' => $salary, 'job_detail' => $detail,
        ]);
        if (!$ok) {
            $errors['position'] = 'Could not save. Please make the data folder writable and try again.';
        } else {
            $_SESSION['flash_ok'] = 'Job updated.';
            header('Location: employer-search.php?tab=job');
            exit;
        }
    } elseif (!$errors) {
        $id = store_insert('jobs', [
            'employer_id' => $employer['id'], 'company' => $company, 'position' => $title, 'industry' => $employer['industry'] ?? '',
            'location' => $address, 'address' => $address, 'lat' => (float)$lat, 'lng' => (float)$lng,
            'employment_type' => $type, 'job_type' => $jobType, 'workplace_type' => $workplace,
            'experience' => $experience, 'salary' => $salary, 'job_detail' => $detail, 'status' => 'open', 'posted_at' => date('c'),
        ]);
        if ($id === 0) {
            $errors['position'] = 'Could not save. Please make the data folder writable and try again.';
        } else {
            notify($uid, 'Your job "' . $title . '" is live and visible to job seekers.', 'employer-dashboard.php', 'postjob', 'Job posted');
            $_SESSION['flash_ok'] = 'Your job is published.';
            header('Location: employer-dashboard.php');
            exit;
        }
    }
}

function pj_input(array $errors, string $name, string $label, string $extra = '', ?string $default = null): string {
    return '<div class="field' . has_error($errors, $name) . '"><label>' . e($label) . '</label>'
        . '<input type="text" name="' . $name . '" value="' . e(old($name, $default ?? '')) . '" ' . $extra . '>'
        . '<div class="err-slot" data-for="' . $name . '">' . field_error($errors, $name) . '</div></div>';
}
function pj_select(array $errors, string $name, string $label, array $options, string $default = ''): string {
    $cur = old($name, $default);
    $h = '<div class="field' . has_error($errors, $name) . '"><label>' . e($label) . '</label><select name="' . $name . '"><option value="">Select</option>';
    foreach ($options as $o) $h .= '<option value="' . e($o) . '"' . ($cur === $o ? ' selected' : '') . '>' . e($o) . '</option>';
    return $h . '</select><div class="err-slot" data-for="' . $name . '">' . field_error($errors, $name) . '</div></div>';
}

include __DIR__ . '/includes/header.php';
?>
<?php if (GOOGLE_MAPS_API_KEY === ''): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>

<div class="card wide wizard-card">
  <div class="wiz-top"><span id="wiz-count">Step 1 of 2</span><div class="wiz-bar"><i id="wiz-fill"></i></div></div>

  <form method="post" id="pj" novalidate>
    <section class="wiz-step" data-key="basics">
      <h1><?= $isEdit ? 'Edit job' : 'Post a job' ?></h1>
      <?= pj_input($errors, 'position', 'Title', 'maxlength="200" placeholder="e.g. Senior Accountant"', $dv('position')) ?>
      <?= pj_input($errors, 'company', 'Company name', 'maxlength="200"', $isEdit ? $dv('company', $employer['company'] ?? '') : ($employer['company'] ?? '')) ?>
      <div class="field-row">
        <?= pj_select($errors, 'employment_type', 'Employment type', EMPLOYMENT_TYPES, $dv('employment_type')) ?>
        <?= pj_input($errors, 'experience', 'Experience', 'maxlength="50" placeholder="e.g. 2+ years"', $dv('experience')) ?>
      </div>
      <?= pj_input($errors, 'salary', 'Expected salary', 'maxlength="100" placeholder="e.g. ₹30,000 - ₹45,000 / month"', $dv('salary')) ?>

      <div class="field">
        <label>Location</label>
        <div class="searchbar"><span>🔍</span><input type="text" id="place" placeholder="Search a place" autocomplete="off"></div>
        <button type="button" class="btn btn-outline" id="find" style="margin-top:10px">Search</button>
        <div class="geo-results" id="results"></div>
        <div id="map"></div>
        <input type="hidden" name="lat" value="<?= e(old('lat', $dv('lat'))) ?>"><input type="hidden" name="lng" value="<?= e(old('lng', $dv('lng'))) ?>">
        <p class="hint" id="coords" style="max-width:none;margin-top:8px">Click the map or drag the pin to set the exact place.</p>
        <div class="err-slot" data-for="map"><?= field_error($errors, 'map') ?></div>
      </div>
      <?= pj_input($errors, 'address', 'Address', 'maxlength="300" placeholder="Filled in when you pin the place, you can edit it"', $dv('address')) ?>
      <div class="field-row">
        <?= pj_select($errors, 'job_type', 'Job type', JOB_TYPES, $dv('job_type')) ?>
        <?= pj_select($errors, 'workplace_type', 'Workplace type', WORKPLACE_TYPES, $dv('workplace_type')) ?>
      </div>
    </section>

    <section class="wiz-step" data-key="detail">
      <h1>Describe the job</h1>
      <div class="field<?= has_error($errors, 'job_detail') ?>">
        <label>Job detail</label>
        <textarea name="job_detail" maxlength="5000" placeholder="Responsibilities, requirements, benefits..."><?= e(old('job_detail', $dv('job_detail'))) ?></textarea>
        <div class="err-slot" data-for="job_detail"><?= field_error($errors, 'job_detail') ?></div>
      </div>
    </section>

    <div class="wiz-nav">
      <button type="button" class="btn btn-outline" id="back">Back</button>
      <button type="button" class="btn btn-gold" id="next">Next step</button>
    </div>
  </form>
</div>

<?php if (GOOGLE_MAPS_API_KEY === ''): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<script src="js/locationpicker.js"></script>
<script>
(function () {
  var form = document.getElementById('pj'), steps = [].slice.call(document.querySelectorAll('.wiz-step')), cur = 0;
  function v(n) { return (form.elements[n].value || '').trim(); }
  var types = <?= json_encode(EMPLOYMENT_TYPES) ?>, jobTypes = <?= json_encode(JOB_TYPES) ?>, places = <?= json_encode(WORKPLACE_TYPES) ?>;

  function problems(key) {                        // same wording as the server
    var p = [];
    if (key === 'basics') {
      if (v('position').length < 3) p.push(['position', 'Enter a valid title.']);
      if (v('company').length < 2) p.push(['company', 'Enter a valid company name.']);
      if (types.indexOf(v('employment_type')) < 0) p.push(['employment_type', 'Choose a valid employment type.']);
      if (!v('experience')) p.push(['experience', 'Enter a valid experience.']);
      if (!v('salary')) p.push(['salary', 'Enter a valid expected salary.']);
      if (v('address').length < 3) p.push(['address', 'Enter a valid address.']);
      if (isNaN(parseFloat(v('lat'))) || isNaN(parseFloat(v('lng')))) p.push(['map', 'Pin the place on the map.']);
      if (jobTypes.indexOf(v('job_type')) < 0) p.push(['job_type', 'Choose a valid job type.']);
      if (places.indexOf(v('workplace_type')) < 0) p.push(['workplace_type', 'Choose a valid workplace type.']);
    }
    if (key === 'detail' && v('job_detail').length < 20) p.push(['job_detail', 'Enter a valid job detail, at least 20 characters.']);
    return p;
  }
  function showErrors(step, list) {
    [].forEach.call(step.querySelectorAll('.err-slot'), function (s) { s.innerHTML = ''; if (s.parentNode.classList.contains('field')) s.parentNode.classList.remove('has-error'); });
    list.forEach(function (e) {
      var slot = step.querySelector('.err-slot[data-for="' + e[0] + '"]');
      if (slot) { slot.innerHTML = '<div class="field-error"></div>'; slot.firstChild.textContent = e[1]; if (slot.parentNode.classList.contains('field')) slot.parentNode.classList.add('has-error'); }
    });
    if (list.length) { var first = step.querySelector('.has-error, .field-error'); if (first && first.scrollIntoView) first.scrollIntoView({block: 'center', behavior: 'smooth'}); }
  }
  var picker = LocationPicker({
    mapEl: document.getElementById('map'), searchEl: document.getElementById('place'), findBtn: document.getElementById('find'),
    resultsEl: document.getElementById('results'), addressEl: form.elements.address, latEl: form.elements.lat, lngEl: form.elements.lng,
    coordsEl: document.getElementById('coords'), googleKey: <?= json_encode(GOOGLE_MAPS_API_KEY) ?>,
    onPin: function () { var s = document.querySelector('.err-slot[data-for="map"]'); if (s) s.innerHTML = ''; }
  });
  function show(n) {
    cur = n;
    steps.forEach(function (s, k) { s.classList.toggle('on', k === n); });
    document.getElementById('back').style.visibility = n ? 'visible' : 'hidden';
    document.getElementById('next').textContent = n === steps.length - 1 ? <?= json_encode($isEdit ? 'Save changes' : 'Publish job') ?> : 'Next step';
    document.getElementById('wiz-count').textContent = 'Step ' + (n + 1) + ' of ' + steps.length;
    document.getElementById('wiz-fill').style.width = ((n + 1) / steps.length * 100) + '%';
    if (n === 0) { picker.init(); setTimeout(picker.refresh, 80); }
    window.scrollTo(0, 0);
  }
  function next() {
    var p = problems(steps[cur].dataset.key);
    showErrors(steps[cur], p);
    if (p.length) return;
    if (cur < steps.length - 1) show(cur + 1); else form.submit();
  }
  document.getElementById('next').onclick = next;
  document.getElementById('back').onclick = function () { if (cur) show(cur - 1); };
  form.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA') return;
    e.preventDefault();
    if (e.target.id !== 'place') next();
  });
  var firstErr = steps.findIndex(function (s) { return s.querySelector('.field-error'); });
  show(firstErr >= 0 ? firstErr : 0);
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
