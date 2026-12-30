<?php
// A6: phone verification with a one-time password (OTP).
// Phase 1 = test OTP shown on screen / written to the log. Real SMS comes later:
// replace the body of otp_send() with a call to your SMS provider.
require_once __DIR__ . '/store.php';

const OTP_TTL = 600;            // code is valid for 10 minutes
const OTP_MAX_TRIES = 5;
const OTP_RESEND_SECONDS = 30;

function otp_send(string $phone, string $otp): void {
    error_log("ForEmploye TEST OTP for $phone: $otp");
}

function otp_issue(int $uid, string $phone): void {
    $otp = (string)random_int(100000, 999999);
    store_update('users', $uid, [
        'phone' => $phone, 'phone_verified' => false,
        'phone_otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
        'phone_otp_expires' => time() + OTP_TTL, 'phone_otp_tries' => 0, 'phone_otp_sent_at' => time(),
    ]);
    otp_send($phone, $otp);
    if (OTP_TEST_MODE) $_SESSION['test_otp'] = $otp;
}

function otp_clear(int $uid): void {
    store_update('users', $uid, ['phone_verified' => false, 'phone_otp_hash' => null, 'phone_otp_expires' => null, 'phone_otp_tries' => 0]);
    unset($_SESSION['test_otp']);
}

// Returns null when the code is right, otherwise a friendly message.
function otp_check(int $uid, string $code): ?string {
    if (strlen($code) !== 6) return 'Enter a valid 6-digit code.';
    $row = store_find('users', fn($r) => (int)$r['id'] === $uid);
    if (!$row || empty($row['phone_otp_hash'])) return 'Send a new code first.';
    if (time() > (int)($row['phone_otp_expires'] ?? 0)) return 'That code has expired. Send a new one.';
    $tries = (int)($row['phone_otp_tries'] ?? 0);
    if ($tries >= OTP_MAX_TRIES) return 'Too many wrong tries. Send a new code.';
    if (!password_verify($code, $row['phone_otp_hash'])) {
        store_update('users', $uid, ['phone_otp_tries' => $tries + 1]);
        return 'That code is not correct. Try again.';
    }
    store_update('users', $uid, ['phone_verified' => true, 'phone_otp_hash' => null, 'phone_otp_expires' => null, 'phone_otp_tries' => 0]);
    unset($_SESSION['test_otp']);
    return null;
}
