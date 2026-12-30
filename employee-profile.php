<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validate.php';
require_role('employee');
$user = current_user();
$page_title = 'My profile';

$employee = store_find('employees', fn($e) => (int)$e['user_id'] === (int)$user['id']);
$errors = [];
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name   = trim($_POST['full_name'] ?? '');
    $age         = trim($_POST['age'] ?? '');
    $nationality = trim($_POST['nationality'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $qualif      = trim($_POST['qualification'] ?? '');
    $experience  = trim($_POST['experience'] ?? '');
    $expected    = trim($_POST['expected_salary'] ?? '');
    $type        = trim($_POST['employment_type'] ?? '');
    $industries  = trim($_POST['industries'] ?? '');

    if ($err = check_text($full_name, 'Full name', 2, 200)) $errors['full_name'] = $err;
    if ($age !== '' && (!ctype_digit($age) || (int)$age < 18 || (int)$age > 70)) $errors['age'] = 'Enter a valid age between 18 and 70.';
    if ($err = check_text($nationality, 'Nationality', 2, 100, false)) $errors['nationality'] = $err;
    if ($err = check_text($location, 'Location', 2, 200, false)) $errors['location'] = $err;
    if ($err = check_text($qualif, 'Qualification', 2, 200, false)) $errors['qualification'] = $err;
    if ($err = check_text($experience, 'Experience', 1, 50, false)) $errors['experience'] = $err;
    if ($err = check_text($expected, 'Expected salary', 1, 100, false)) $errors['expected_salary'] = $err;
    if ($err = check_choice($type, EMPLOYMENT_TYPES, 'employment type')) $errors['employment_type'] = $err;
    if ($err = check_text($industries, 'Industries', 2, 500, false)) $errors['industries'] = $err;
    if ($err = check_upload('picture', ['jpg', 'jpeg', 'png', 'webp'], 2 * 1048576, true)) $errors['picture'] = $err;
    if ($err = check_upload('cv', ['pdf', 'doc', 'docx'], 5 * 1048576)) $errors['cv'] = $err;

    if (!$errors) {
        $fields = [
            'full_name' => $full_name,
            'age' => $age !== '' ? (int)$age : null,
            'location' => $location,
            'nationality' => $nationality,
            'qualification' => $qualif,
            'experience' => $experience,
            'expected_salary' => $expected,
            'employment_type' => $type,
            'industries' => $industries,
        ];

        foreach (['picture', 'cv'] as $field) {
            if (!empty($_FILES[$field]['name']) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
                $filename = 'u' . $user['id'] . '_' . $field . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . '/uploads/' . $filename)) {
                    $fields[$field] = 'uploads/' . $filename;
                } else {
                    $errors[$field] = 'Could not save the file. Check that the uploads folder is writable.';
                }
            }
        }

        if (!$errors) {
            store_update('employees', $employee['id'], $fields);
            $_SESSION['flash_ok'] = 'Profile saved.';
            header('Location: employee-home.php');
            exit;
        }
    }
}

$jobs = store_read('jobs');
$employers = store_read('employers');
$applications = store_filter('applications', fn($a) => (int)$a['employee_id'] === $employee['id']);
usort($applications, fn($a, $b) => strtotime($b['applied_at']) <=> strtotime($a['applied_at']));

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap">
    <div class="profile-header">
      <img class="avatar" src="<?= !empty($employee['picture']) ? e($employee['picture']) : 'https://placehold.co/96x96/2A3250/98A2C3?text=%20' ?>" alt="">
      <div>
        <h1 style="margin-bottom:2px;"><?= e($employee['full_name'] ?: 'Your name') ?></h1>
        <p class="sub" style="margin:0;"><?= e($employee['qualification'] ?: 'Add your qualification below') ?></p>
      </div>
    </div>

    <?php if ($message): ?><div class="alert success" style="margin-top:28px;"><?= e($message) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert error" style="margin-top:28px;">Please fix the highlighted fields.</div><?php endif; ?>

    <div class="card wide" style="margin-left:0;">
      <h2>Your details</h2>
      <p class="sub">This is what employers see when you apply.</p>

      <form method="post" enctype="multipart/form-data" novalidate>
        <div class="field<?= has_error($errors, 'full_name') ?>">
          <label>Full name</label>
          <input type="text" name="full_name" required maxlength="200" value="<?= e(old('full_name', $employee['full_name'] ?? '')) ?>">
          <?= field_error($errors, 'full_name') ?>
        </div>
        <div class="field-row">
          <div class="field<?= has_error($errors, 'age') ?>">
            <label>Age</label>
            <input type="number" name="age" min="18" max="70" value="<?= e(old('age', $employee['age'] ?? '')) ?>">
            <?= field_error($errors, 'age') ?>
          </div>
          <div class="field<?= has_error($errors, 'nationality') ?>">
            <label>Nationality</label>
            <input type="text" name="nationality" maxlength="100" value="<?= e(old('nationality', $employee['nationality'] ?? '')) ?>">
            <?= field_error($errors, 'nationality') ?>
          </div>
        </div>
        <div class="field-row">
          <div class="field<?= has_error($errors, 'location') ?>">
            <label>Location</label>
            <input type="text" name="location" maxlength="200" value="<?= e(old('location', $employee['location'] ?? '')) ?>">
            <?= field_error($errors, 'location') ?>
          </div>
          <div class="field<?= has_error($errors, 'qualification') ?>">
            <label>Qualification</label>
            <input type="text" name="qualification" maxlength="200" value="<?= e(old('qualification', $employee['qualification'] ?? '')) ?>">
            <?= field_error($errors, 'qualification') ?>
          </div>
        </div>
        <div class="field-row">
          <div class="field<?= has_error($errors, 'experience') ?>">
            <label>Experience</label>
            <input type="text" name="experience" maxlength="50" placeholder="e.g. 3 years" value="<?= e(old('experience', $employee['experience'] ?? '')) ?>">
            <?= field_error($errors, 'experience') ?>
          </div>
          <div class="field<?= has_error($errors, 'expected_salary') ?>">
            <label>Expected salary</label>
            <input type="text" name="expected_salary" maxlength="100" value="<?= e(old('expected_salary', $employee['expected_salary'] ?? '')) ?>">
            <?= field_error($errors, 'expected_salary') ?>
          </div>
        </div>
        <div class="field-row">
          <div class="field<?= has_error($errors, 'employment_type') ?>">
            <label>Preferred employment type</label>
            <?php $selType = old('employment_type', $employee['employment_type'] ?? ''); ?>
            <select name="employment_type">
              <option value="">Select</option>
              <?php foreach (EMPLOYMENT_TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= $selType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'employment_type') ?>
          </div>
          <div class="field<?= has_error($errors, 'industries') ?>">
            <label>Preferred industries</label>
            <input type="text" name="industries" maxlength="500" placeholder="e.g. Finance, Retail" value="<?= e(old('industries', $employee['industries'] ?? '')) ?>">
            <?= field_error($errors, 'industries') ?>
          </div>
        </div>
        <div class="field-row">
          <div class="field<?= has_error($errors, 'picture') ?>">
            <label>Profile picture</label>
            <input type="file" name="picture" accept=".jpg,.jpeg,.png,.webp">
            <?= isset($errors['picture']) ? field_error($errors, 'picture') : '<div class="hint">JPG, PNG or WEBP, up to 2 MB.</div>' ?>
          </div>
          <div class="field<?= has_error($errors, 'cv') ?>">
            <label>CV</label>
            <input type="file" name="cv" accept=".pdf,.doc,.docx">
            <?php if (isset($errors['cv'])): ?>
              <?= field_error($errors, 'cv') ?>
            <?php else: ?>
              <div class="hint">PDF, DOC or DOCX, up to 5 MB.<?= !empty($employee['cv']) ? ' <a href="' . e($employee['cv']) . '">Current CV on file</a>' : '' ?></div>
            <?php endif; ?>
          </div>
        </div>
        <button class="btn btn-gold" type="submit">Save profile</button>
      </form>
    </div>

    <h2 style="margin-top:48px;">Your applications</h2>
    <?php if (empty($applications)): ?>
      <div class="empty"><p>You haven't applied to anything yet. <a href="index.php">Browse open positions</a>.</p></div>
    <?php else: ?>
      <table class="table-list">
        <thead><tr><th>Position</th><th>Company</th><th>Applied</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($applications as $a):
          $job = current(array_filter($jobs, fn($j) => (int)$j['id'] === (int)$a['job_id'])) ?: null;
          $emp = $job ? current(array_filter($employers, fn($e) => (int)$e['id'] === (int)$job['employer_id'])) : null;
        ?>
          <tr>
            <td><a href="job.php?id=<?= (int)$a['job_id'] ?>"><?= e($job['position'] ?? 'Listing removed') ?></a></td>
            <td><?= e($emp['company'] ?? '—') ?></td>
            <td><?= date('d M Y', strtotime($a['applied_at'])) ?></td>
            <td><span class="status-pill"><?= e($a['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
