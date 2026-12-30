<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validate.php';
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$user['id'];
if (has_profile($uid, 'employer')) { header('Location: employer-home.php'); exit; }   // already set up
$page_title = 'Set up your company';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company  = trim($_POST['company'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $lat      = trim($_POST['lat'] ?? '');
    $lng      = trim($_POST['lng'] ?? '');
    $industry = trim($_POST['industry'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $type     = trim($_POST['employment_type'] ?? '');
    $salary   = trim($_POST['salary'] ?? '');
    $detail   = trim($_POST['job_detail'] ?? '');

    if ($err = check_text($company, 'Company name', 2, 200)) $errors['company'] = $err;
    if ($err = check_text($address, 'Address', 3, 300)) $errors['address'] = $err;
    if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) $errors['map'] = 'Pin the place on the map.';
    if ($err = check_text($industry, 'Industry', 2, 100)) $errors['industry'] = $err;
    if ($err = check_text($position, 'Position', 3, 200)) $errors['position'] = $err;
    if ($err = check_choice($type, EMPLOYMENT_TYPES, 'employment type', true)) $errors['employment_type'] = $err;
    if ($err = check_text($salary, 'Salary', 1, 100, false)) $errors['salary'] = $err;
    if ($err = check_text($detail, 'Job detail', 20, 5000)) $errors['job_detail'] = $err;
    if ($err = check_upload('logo', ['jpg', 'jpeg', 'png', 'webp'], 2 * 1048576, true)) $errors['logo'] = $err;

    if (!$errors) {
        $logo = null; $logoName = null;
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $filename = 'u' . $uid . '_logo_' . time() . '.' . $ext;
            if (!is_dir(__DIR__ . '/uploads')) @mkdir(__DIR__ . '/uploads', 0755, true);
            if (@move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/uploads/' . $filename)) {
                $logo = 'uploads/' . $filename; $logoName = basename($_FILES['logo']['name']);
            } else {
                $errors['logo'] = 'Could not save the file. Check that the uploads folder is writable.';
            }
        }
        if (!$errors) {
            // B3: address text AND latitude/longitude are both saved
            $employerId = store_insert('employers', [
                'user_id' => $uid, 'company' => $company, 'logo' => $logo, 'logo_name' => $logoName,
                'location' => $address, 'address' => $address, 'lat' => (float)$lat, 'lng' => (float)$lng, 'industry' => $industry,
            ]);
            if ($employerId === 0) {
                $errors['company'] = 'Could not save. Please make the data folder writable and try again.';
            } else {
                store_insert('jobs', [
                    'employer_id' => $employerId, 'position' => $position, 'industry' => $industry, 'location' => $address,
                    'address' => $address, 'lat' => (float)$lat, 'lng' => (float)$lng, 'employment_type' => $type, 'salary' => $salary,
                    'job_detail' => $detail, 'experience' => '', 'workplace_type' => 'On-site', 'status' => 'open', 'posted_at' => date('c'),
                ]);
                $_SESSION['flash_ok'] = 'Your company is set up and your first job is live.';
                header('Location: employer-home.php');
                exit;
            }
        }
    }
}

// small helper for one wizard question
function wiz_input(array $errors, string $name, string $label, string $extra = ''): string {
    return '<div class="field' . has_error($errors, $name) . '"><label>' . e($label) . '</label>'
        . '<input type="text" name="' . $name . '" value="' . e(old($name)) . '" ' . $extra . '>'
        . '<div class="err-slot" data-for="' . $name . '">' . field_error($errors, $name) . '</div></div>';
}

include __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="card wide wizard-card">
  <div class="wiz-top"><span id="wiz-count">Step 1 of 8</span><div class="wiz-bar"><i id="wiz-fill"></i></div></div>

  <form method="post" enctype="multipart/form-data" id="wiz" novalidate>
    <section class="wiz-step" data-key="company">
      <h1>What is your company called?</h1>
      <?= wiz_input($errors, 'company', 'Company name', 'maxlength="200" placeholder="e.g. Patel &amp; Sons Textiles" autofocus') ?>
    </section>

    <section class="wiz-step" data-key="location">
      <h1>Where is your company located?</h1>
      <div class="field<?= has_error($errors, 'address') ?>">
        <label>Address</label>
        <input type="text" name="address" maxlength="300" placeholder="Type an address, then press Find on map" value="<?= e(old('address')) ?>">
        <div class="err-slot" data-for="address"><?= field_error($errors, 'address') ?></div>
      </div>
      <button type="button" class="btn btn-outline" id="find">Find on map</button>
      <div class="geo-results" id="results"></div>
      <div id="map"></div>
      <input type="hidden" name="lat" value="<?= e(old('lat')) ?>"><input type="hidden" name="lng" value="<?= e(old('lng')) ?>">
      <p class="hint" id="coords" style="max-width:none;margin-top:8px">Click the map or drag the pin to set the exact place.</p>
      <div class="err-slot" data-for="map"><?= field_error($errors, 'map') ?></div>
    </section>

    <section class="wiz-step" data-key="industry">
      <h1>Which industry are you in?</h1>
      <?= wiz_input($errors, 'industry', 'Industry', 'maxlength="100" placeholder="e.g. Manufacturing"') ?>
    </section>

    <section class="wiz-step" data-key="position">
      <h1>Which position are you hiring for?</h1>
      <?= wiz_input($errors, 'position', 'Position', 'maxlength="200" placeholder="e.g. Senior Accountant"') ?>
    </section>

    <section class="wiz-step" data-key="type">
      <h1>What type of employment is it?</h1>
      <div class="field<?= has_error($errors, 'employment_type') ?>">
        <label>Employment type</label>
        <select name="employment_type">
          <option value="">Select</option>
          <?php foreach (EMPLOYMENT_TYPES as $t): ?><option value="<?= e($t) ?>" <?= old('employment_type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
        <div class="err-slot" data-for="employment_type"><?= field_error($errors, 'employment_type') ?></div>
      </div>
    </section>

    <section class="wiz-step" data-key="salary">
      <h1>What is the salary?</h1>
      <?= wiz_input($errors, 'salary', 'Salary (optional)', 'maxlength="100" placeholder="e.g. ₹30,000 - ₹45,000 / month"') ?>
    </section>

    <section class="wiz-step" data-key="detail">
      <h1>Tell us about the job</h1>
      <div class="field<?= has_error($errors, 'job_detail') ?>">
        <label>Job detail</label>
        <textarea name="job_detail" maxlength="5000" placeholder="Responsibilities, requirements, benefits..."><?= e(old('job_detail')) ?></textarea>
        <div class="err-slot" data-for="job_detail"><?= field_error($errors, 'job_detail') ?></div>
      </div>
    </section>

    <section class="wiz-step" data-key="logo">
      <h1>Add your company logo</h1>
      <div class="field<?= has_error($errors, 'logo') ?>">
        <label>Logo (optional)</label>
        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">
        <div class="hint">JPG, PNG or WEBP, up to 2 MB.</div>
        <div class="err-slot" data-for="logo"><?= field_error($errors, 'logo') ?></div>
      </div>
    </section>

    <div class="wiz-nav">
      <button type="button" class="btn btn-outline" id="back">Back</button>
      <button type="button" class="btn btn-gold" id="next">Next</button>
    </div>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var form = document.getElementById('wiz'), steps = [].slice.call(document.querySelectorAll('.wiz-step')), cur = 0, map = null, marker = null;
  function f(n) { return form.elements[n]; }
  function v(n) { return (f(n).value || '').trim(); }

  function problems(key) {                       // same wording as the server
    var p = [];
    if (key === 'company' && v('company').length < 2) p.push(['company', 'Enter a valid company name.']);
    if (key === 'location') {
      if (v('address').length < 3) p.push(['address', 'Enter a valid address.']);
      if (isNaN(parseFloat(v('lat'))) || isNaN(parseFloat(v('lng')))) p.push(['map', 'Pin the place on the map.']);
    }
    if (key === 'industry' && v('industry').length < 2) p.push(['industry', 'Enter a valid industry.']);
    if (key === 'position' && v('position').length < 3) p.push(['position', 'Enter a valid position.']);
    if (key === 'type' && !v('employment_type')) p.push(['employment_type', 'Choose a valid employment type.']);
    if (key === 'detail' && v('job_detail').length < 20) p.push(['job_detail', 'Enter a valid job detail, at least 20 characters.']);
    return p;
  }
  function showErrors(step, list) {
    [].forEach.call(step.querySelectorAll('.err-slot'), function (s) { s.innerHTML = ''; if (s.parentNode.classList) s.parentNode.classList.remove('has-error'); });
    list.forEach(function (e) {
      var slot = step.querySelector('.err-slot[data-for="' + e[0] + '"]');
      if (slot) { slot.innerHTML = '<div class="field-error"></div>'; slot.firstChild.textContent = e[1]; if (slot.parentNode.classList.contains('field')) slot.parentNode.classList.add('has-error'); }
    });
  }
  function show(n) {
    cur = n;
    steps.forEach(function (s, k) { s.classList.toggle('on', k === n); });
    document.getElementById('back').style.visibility = n ? 'visible' : 'hidden';
    document.getElementById('next').textContent = n === steps.length - 1 ? 'Finish' : 'Next';
    document.getElementById('wiz-count').textContent = 'Step ' + (n + 1) + ' of ' + steps.length;
    document.getElementById('wiz-fill').style.width = ((n + 1) / steps.length * 100) + '%';
    if (steps[n].dataset.key === 'location') { initMap(); setTimeout(function () { map.invalidateSize(); }, 60); }
  }
  function next() {
    var p = problems(steps[cur].dataset.key);
    showErrors(steps[cur], p);
    if (p.length) return;
    if (cur < steps.length - 1) show(cur + 1); else form.submit();
  }
  document.getElementById('next').onclick = next;
  document.getElementById('back').onclick = function () { if (cur) show(cur - 1); };

  // B3: map + address
  function setMarker(la, lo) {
    if (marker) marker.setLatLng([la, lo]);
    else { marker = L.marker([la, lo], {draggable: true}).addTo(map); marker.on('dragend', function () { var q = marker.getLatLng(); pin(q.lat, q.lng, null); }); }
  }
  function pin(la, lo, label) {
    setMarker(la, lo);
    f('lat').value = la.toFixed(6); f('lng').value = lo.toFixed(6);
    document.getElementById('coords').textContent = 'Pinned at ' + la.toFixed(5) + ', ' + lo.toFixed(5);
    var slot = steps[cur].querySelector('.err-slot[data-for="map"]'); if (slot) slot.innerHTML = '';
    if (label) { f('address').value = label; return; }
    fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + la + '&lon=' + lo)
      .then(function (r) { return r.json(); }).then(function (d) { if (d && d.display_name) f('address').value = d.display_name; }).catch(function () {});
  }
  function initMap() {
    if (map) return;
    map = L.map('map').setView([22.9, 78.9], 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'}).addTo(map);
    map.on('click', function (e) { pin(e.latlng.lat, e.latlng.lng, null); });
    var la = parseFloat(v('lat')), lo = parseFloat(v('lng'));
    if (!isNaN(la) && !isNaN(lo)) { setMarker(la, lo); map.setView([la, lo], 15); }
  }
  function find() {
    var q = v('address'), box = document.getElementById('results');
    if (q.length < 3) { showErrors(steps[cur], [['address', 'Enter a valid address.']]); return; }
    box.textContent = 'Searching...';
    fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&q=' + encodeURIComponent(q))
      .then(function (r) { return r.json(); }).then(function (list) {
        box.innerHTML = '';
        if (!list.length) { box.textContent = 'No places found. Try a different address, or click the map.'; return; }
        list.forEach(function (it) {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'chip'; b.textContent = it.display_name;
          b.onclick = function () { var la = parseFloat(it.lat), lo = parseFloat(it.lon); pin(la, lo, it.display_name); map.setView([la, lo], 16); box.innerHTML = ''; };
          box.appendChild(b);
        });
      }).catch(function () { box.textContent = 'Could not search right now. Click the map to pin the place.'; });
  }
  document.getElementById('find').onclick = find;

  form.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA') return;
    e.preventDefault();
    if (e.target.name === 'address') find(); else next();
  });

  var first = steps.findIndex(function (s) { return s.querySelector('.field-error'); });   // server errors: jump to that step
  show(first >= 0 ? first : 0);
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
