<?php
// Creates demo accounts the first time the app runs, so sign-in can be tested.
// Safe to call repeatedly: it checks for existing emails first.
require_once __DIR__ . '/store.php';

const DEMO_PASSWORD = 'demo1234';

function seed_demo_candidates(): void {
    if (store_find('employees', fn($e) => !empty($e['seeded']))) return;
    $rows = [
        ['Asha Patel', 27, 'Ahmedabad', 'B.Com', '4 years', 'Finance', '₹40,000', 'Full-time'],
        ['Rohan Mehta', 31, 'Gandhinagar', 'MBA (Operations)', '8 years', 'Logistics', '₹65,000', 'Full-time'],
        ['Priya Shah', 24, 'Surat', 'BBA', '1 year', 'Hospitality', '₹20,000', 'Part-time'],
        ['Imran Qureshi', 29, 'Vadodara', 'B.Des', '5 years', 'Design', '₹45,000', 'Contract'],
        ['Neha Joshi', 22, 'Ahmedabad', 'B.Sc IT', 'Fresher', 'IT', '₹18,000', 'Internship'],
    ];
    foreach ($rows as $i => $r) {
        $uid = store_insert('users', ['email' => 'candidate' . ($i + 1) . '@demo.foremploye.local', 'phone' => '', 'password_hash' => null, 'phone_verified' => true]);
        store_insert('employees', ['user_id' => $uid, 'seeded' => true, 'full_name' => $r[0], 'age' => $r[1], 'location' => $r[2], 'nationality' => 'Indian',
            'qualification' => $r[3], 'experience' => $r[4], 'industries' => $r[5], 'expected_salary' => $r[6], 'employment_type' => $r[7], 'picture' => null, 'cv' => null]);
    }
}

function seed_demo_jobs(): void {
    if (store_read('jobs')) return;
    $rows = [
        ['Patel & Sons Textiles', 'Senior Accountant', 'Finance', 'Ahmedabad', 'Full-time', '₹45,000 - ₹60,000', '3+ years', 'Navrangpura, Ahmedabad', 'On-site', 'Own the books, GST filing and month-end close for a growing textile business.'],
        ['Shreeji Logistics', 'Warehouse Supervisor', 'Logistics', 'Vatva GIDC', 'Full-time', '₹28,000', '2 years', 'Vatva GIDC, Ahmedabad', 'On-site', 'Lead a team of 12, manage inbound and outbound stock and keep dispatch on time.'],
        ['Hotel Kalyan', 'Front Desk Executive', 'Hospitality', 'SG Highway', 'Part-time', '₹18,000', 'Fresher', 'SG Highway, Ahmedabad', 'On-site', 'Welcome guests, handle check-in and check-out and answer phone and email enquiries.'],
        ['BrightPixel Studio', 'Graphic Designer', 'Design', 'Remote', 'Contract', '₹35,000 - ₹50,000', '1+ year', 'Works remotely from anywhere in India', 'Remote', 'Design social posts, brochures and short animations for our clients.'],
    ];
    foreach ($rows as $i => $r) {
        $uid = store_insert('users', ['email' => 'hiring' . ($i + 1) . '@demo.foremploye.local', 'phone' => '', 'password_hash' => null, 'phone_verified' => true]);
        $eid = store_insert('employers', ['user_id' => $uid, 'company' => $r[0], 'logo' => null, 'logo_name' => null, 'location' => $r[3], 'industry' => $r[2]]);
        store_insert('jobs', ['employer_id' => $eid, 'position' => $r[1], 'industry' => $r[2], 'location' => $r[3], 'employment_type' => $r[4],
            'salary' => $r[5], 'experience' => $r[6], 'address' => $r[7], 'workplace_type' => $r[8], 'job_detail' => $r[9],
            'status' => 'open', 'posted_at' => date('c', time() - $i * 3600)]);
    }
}

function seed_demo_accounts(): void {
    $emptyEmployee = ['full_name' => 'Demo Employee', 'age' => 26, 'location' => 'Ahmedabad', 'nationality' => 'Indian',
        'qualification' => 'B.Com', 'experience' => '2 years', 'expected_salary' => '₹25,000', 'employment_type' => 'Full-time',
        'industries' => 'Retail', 'picture' => null, 'cv' => null];
    $emptyEmployer = ['company' => 'Demo Company', 'logo' => null, 'logo_name' => null, 'location' => '', 'industry' => ''];

    // email => [has job seeker profile, has employer profile]
    $demos = [
        'demo.employee@foremploye.com' => [true, false],
        'demo.employer@foremploye.com' => [false, true],
        'demo.both@foremploye.com'     => [true, true],
    ];
    foreach ($demos as $email => [$seeker, $employer]) {
        if (store_find('users', fn($u) => $u['email'] === $email)) continue;
        $userId = store_insert('users', [
            'email' => $email, 'phone' => '+91 90000 00000',
            'password_hash' => password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), 'phone_verified' => true,
        ]);
        if ($seeker)   store_insert('employees', ['user_id' => $userId] + $emptyEmployee);
        if ($employer) store_insert('employers', ['user_id' => $userId] + $emptyEmployer);
    }
    seed_demo_jobs();
    seed_demo_candidates();
}
