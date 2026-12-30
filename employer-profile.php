<?php
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validate.php';
require_role('employer');
$user = current_user();
$page_title = 'Company profile';

$employer = ensure_employer((int)$user['id']);
$errors = [];
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company  = trim($_POST['company'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $industry = trim($_POST['industry'] ?? '');

    if ($err = check_text($company, 'Company name', 2, 200)) $errors['company'] = $err;
    if ($err = check_text($location, 'Location', 2, 200, false)) $errors['location'] = $err;
    if ($err = check_text($industry, 'Industry', 2, 100, false)) $errors['industry'] = $err;
    if ($err = check_upload('logo', ['jpg', 'jpeg', 'png', 'webp'], 2 * 1048576, true)) $errors['logo'] = $err;

    if (!$errors) {
        $fields = ['company' => $company, 'location' => $location, 'industry' => $industry];

        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $filename = 'u' . $user['id'] . '_logo_' . time() . '.' . $ext;
            if (!is_dir(__DIR__ . '/uploads')) @mkdir(__DIR__ . '/uploads', 0755, true);
            if (@move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/uploads/' . $filename)) {
                $fields['logo'] = 'uploads/' . $filename;
                $fields['logo_name'] = basename($_FILES['logo']['name']);
            } else {
                $errors['logo'] = 'Could not save the file. Check that the uploads folder is writable.';
            }
        }

        if (!$errors) {
            if (store_update('employers', (int)$employer['id'], $fields)) {
                $_SESSION['flash_ok'] = 'Company profile saved.';
                header('Location: employer-home.php');
                exit;
            } else {
                $errors['form'] = 'Could not save. Please make the data folder writable and try again.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="dash">
  <div class="wrap">
    <div class="profile-header">
      <img class="avatar" src="<?= !empty($employer['logo']) ? e($employer['logo']) : 'https://placehold.co/96x96/2A3250/98A2C3?text=%20' ?>" alt="">
      <div>
        <h1 style="margin-bottom:2px;"><?= e($employer['company'] ?: 'Your company') ?></h1>
        <p class="sub" style="margin:0;"><?= e($employer['industry'] ?: 'Add your industry below') ?></p>
      </div>
    </div>

    <?php if ($message): ?><div class="alert success" style="margin-top:28px;"><?= e($message) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert error" style="margin-top:28px;"><?= e($errors['form'] ?? 'Please fix the highlighted fields.') ?></div><?php endif; ?>

    <div class="card wide" style="margin-left:0;">
      <h2>Company details</h2>
      <p class="sub">This is what job seekers see on your listings.</p>

      <form method="post" enctype="multipart/form-data" novalidate>
        <div class="field<?= has_error($errors, 'company') ?>">
          <label>Company name</label>
          <input type="text" name="company" required maxlength="200" value="<?= e(old('company', $employer['company'] ?? '')) ?>">
          <?= field_error($errors, 'company') ?>
        </div>
        <div class="field-row">
          <div class="field<?= has_error($errors, 'location') ?>">
            <label>Location</label>
            <input type="text" name="location" maxlength="200" placeholder="e.g. Ahmedabad, Gujarat" value="<?= e(old('location', $employer['location'] ?? '')) ?>">
            <?= field_error($errors, 'location') ?>
          </div>
          <div class="field<?= has_error($errors, 'industry') ?>">
            <label>Industry</label>
            <input type="text" name="industry" maxlength="100" placeholder="e.g. Manufacturing" value="<?= e(old('industry', $employer['industry'] ?? '')) ?>">
            <?= field_error($errors, 'industry') ?>
          </div>
        </div>
        <div class="field<?= has_error($errors, 'logo') ?>">
          <label>Company logo</label>
          <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">
          <?php if (isset($errors['logo'])): ?>
            <?= field_error($errors, 'logo') ?>
          <?php else: ?>
            <div class="hint">JPG, PNG or WEBP, up to 2 MB.<?= !empty($employer['logo_name']) ? ' Current file: ' . e($employer['logo_name']) : '' ?></div>
          <?php endif; ?>
        </div>
        <button class="btn btn-gold" type="submit">Save company profile</button>
      </form>
    </div>

    <div class="foot-link" style="text-align:left;"><a href="employer-dashboard.php">Go to dashboard →</a></div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
