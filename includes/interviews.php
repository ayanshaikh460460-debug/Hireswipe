<?php
// 6.9 Interviews. An interview entry is shared by the employer and the job seeker (one per job + candidate).
// Phase 1 video call: a free Jitsi Meet room URL created automatically. No built-in calling, calendar or reminders (I5).
require_once __DIR__ . '/store.php';

function interview_new_link(): string {
    return 'https://meet.jit.si/HireSwipe-' . bin2hex(random_bytes(8));   // hard-to-guess room name
}

// Creates the interview for both people (once per job + candidate). $source: 'match' or 'invitation'. Returns true if created.
function interview_create(int $jobId, int $employeeId, string $source): bool {
    $job = store_find('jobs', fn($j) => (int)$j['id'] === $jobId);
    $employee = store_find('employees', fn($e) => (int)$e['id'] === $employeeId);
    if (!$job || !$employee) return false;
    $employer = store_find('employers', fn($e) => (int)$e['id'] === (int)$job['employer_id']);
    if (!$employer || empty($employer['user_id']) || empty($employee['user_id'])) return false;
    if (store_find('interviews', fn($v) => (int)$v['job_id'] === $jobId && (int)$v['employee_id'] === $employeeId)) return false;

    $id = store_insert('interviews', [
        'job_id' => $jobId, 'employee_id' => $employeeId,
        'employer_user_id' => (int)$employer['user_id'], 'employee_user_id' => (int)$employee['user_id'],
        'source' => $source, 'link' => interview_new_link(), 'at' => date('c'),
    ]);
    if ($id === 0) return false;

    $company = ($job['company'] ?? '') !== '' ? $job['company'] : (($employer['company'] ?? '') !== '' ? $employer['company'] : 'the employer');
    notify((int)$employee['user_id'], 'Your interview with ' . $company . ' for ' . ($job['position'] ?? 'a job') . ' is ready. Open the Interview tab to join.', 'interviews.php', 'interview', 'Interview added');
    notify((int)$employer['user_id'], 'Your interview with ' . ($employee['full_name'] ?? 'a candidate') . ' for ' . ($job['position'] ?? 'a job') . ' is ready. Open the Interview tab to join.', 'interviews.php', 'interview', 'Interview added');
    return true;
}

// (a) Both sides have shown interest in this job?
//   job seeker: swiped right on the job, or applied to it
//   employer:   showed interest in the application, or accepted the candidate on the employer Home
function interview_try_match(int $jobId, int $employeeId): bool {
    $job = store_find('jobs', fn($j) => (int)$j['id'] === $jobId && ($j['status'] ?? 'open') !== 'deleted');
    $employee = store_find('employees', fn($e) => (int)$e['id'] === $employeeId);
    if (!$job || !$employee) return false;
    $employer = store_find('employers', fn($e) => (int)$e['id'] === (int)$job['employer_id']);
    if (!$employer || empty($employer['user_id']) || empty($employee['user_id'])) return false;
    $erUser = (int)$employer['user_id']; $eeUser = (int)$employee['user_id'];

    $app = store_find('applications', fn($a) => (int)$a['job_id'] === $jobId && (int)$a['employee_id'] === $employeeId);
    $seekerInterested = $app !== null
        || store_find('swipes', fn($s) => (int)$s['user_id'] === $eeUser && (int)$s['job_id'] === $jobId && ($s['action'] ?? '') === 'interested') !== null;
    $employerInterested = ($app !== null && !empty($app['employer_interest']))
        || store_find('candidate_swipes', fn($s) => (int)$s['employer_user_id'] === $erUser && (int)$s['employee_id'] === $employeeId && ($s['action'] ?? '') === 'accepted') !== null;

    return $seekerInterested && $employerInterested && interview_create($jobId, $employeeId, 'match');
}

// After an employer accepts a candidate: check each of that employer's jobs
function interview_match_employer_candidate(int $employerUserId, int $employeeId): void {
    $employer = store_find('employers', fn($e) => (int)($e['user_id'] ?? 0) === $employerUserId);
    if (!$employer) return;
    foreach (store_filter('jobs', fn($j) => (int)$j['employer_id'] === (int)$employer['id'] && ($j['status'] ?? 'open') !== 'deleted') as $j) {
        interview_try_match((int)$j['id'], $employeeId);
    }
}
