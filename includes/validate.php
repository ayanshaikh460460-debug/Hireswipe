<?php
// Shared validation helpers. Each check_* returns a friendly message, or null if OK.
// Message style (A5): "Enter a valid email." / "Enter a valid phone number."

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Keep what the user typed after a failed submit
function old(string $key, $default = '') {
    return ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$key])) ? $_POST[$key] : $default;
}

function field_error(array $errors, string $key): string {
    return isset($errors[$key]) ? '<div class="field-error">' . e($errors[$key]) . '</div>' : '';
}

function has_error(array $errors, string $key): string {
    return isset($errors[$key]) ? ' has-error' : '';
}

function check_email(string $email): ?string {
    if ($email === '' || mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Enter a valid email.';
    return null;
}

function check_phone(string $phone): ?string {
    $msg = 'Enter a valid phone number.';
    if ($phone === '' || !preg_match('/^\+?[0-9\s\-]+$/', $phone)) return $msg;
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 10 || strlen($digits) > 15) return $msg;
    return null;
}

// Password only has to be non-empty (bcrypt reads at most 72 bytes)
function check_password(string $pw): ?string {
    if ($pw === '') return 'Enter a password.';
    if (strlen($pw) > 72) return 'Enter a password up to 72 characters.';
    return null;
}

function check_text(string $v, string $label, int $min, int $max, bool $required = true): ?string {
    $name = mb_strtolower($label);
    if ($v === '') return $required ? "Enter a valid $name." : null;
    $len = mb_strlen($v);
    if ($len < $min) return "Enter a valid $name, at least $min characters.";
    if ($len > $max) return "Enter a valid $name, up to $max characters.";
    return null;
}

function check_choice(string $v, array $allowed, string $label, bool $required = false): ?string {
    if ($v === '') return $required ? "Choose a valid $label." : null;
    return in_array($v, $allowed, true) ? null : "Choose a valid $label.";
}

// Optional file upload: checks type, size and (for images) that it really is an image
function check_upload(string $field, array $allowedExt, int $maxBytes, bool $mustBeImage = false): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    $mb = round($maxBytes / 1048576);
    $types = strtoupper(implode(', ', $allowedExt));
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return "Choose a smaller file, up to $mb MB.";
    if ($f['error'] !== UPLOAD_ERR_OK) return 'Upload failed. Please try again.';
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) return "Choose a valid file ($types).";
    if ($f['size'] > $maxBytes) return "Choose a smaller file, up to $mb MB.";
    if ($mustBeImage && @getimagesize($f['tmp_name']) === false) return 'Choose a valid image.';
    return null;
}

const JOB_TYPES = ['Permanent', 'Temporary', 'Seasonal', 'Walk-in'];
const WORKPLACE_TYPES = ['On-site', 'Remote', 'Hybrid'];
const EMPLOYMENT_TYPES = ['Full-time', 'Part-time', 'Contract', 'Internship', 'Freelance'];
