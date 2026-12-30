<?php
// Hide PHP warnings/notices, but keep real (fatal) errors visible so a broken page is never silently blank.
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED & ~E_USER_WARNING & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
ini_set('display_errors', '1');
ini_set('log_errors', '1');

// Phase 1 phone verification: show the one-time code on screen (and in the PHP error log).
// Set to false once a real SMS provider is connected.
const OTP_TEST_MODE = true;

// Fallbacks so the site works even when PHP was installed without the mbstring extension.
if (!function_exists('mb_strlen'))     { function mb_strlen($s, $e = null) { return preg_match_all('/./su', (string)$s) ?: 0; } }
if (!function_exists('mb_substr'))     { function mb_substr($s, $start, $len = null, $e = null) { $c = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY) ?: []; return implode('', array_slice($c, $start, $len)); } }
if (!function_exists('mb_strtolower')) { function mb_strtolower($s, $e = null) { return strtolower((string)$s); } }
if (!function_exists('mb_strtoupper')) { function mb_strtoupper($s, $e = null) { return strtoupper((string)$s); } }
