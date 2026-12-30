# HireSwipe — PHP UI (no database needed)

## What's here
This version stores everything in plain JSON files instead of a database —
there's nothing to install or configure. It works the moment you point a
PHP server at the folder.

- `data/*.json` — the "tables": `users`, `employers`, `jobs`, `employees`, `applications`. Each starts as an empty array and fills up as people use the site.
- `includes/store.php` — the file-based data layer (`store_read`, `store_insert`, `store_update`, `store_find`, `store_filter`). This replaces PDO/SQL entirely.
- `includes/auth.php`, `header.php`, `footer.php` — shared session and layout code.
- `css/style.css` — the design system (colors, type, components).
- `login.php` — email + password, a Sign in button, and a Sign up button below it.
- `register.php` — email, phone, password, confirm password.
- `choose-role.php` — shown right after signing in or signing up: "Looking for an employee" (employer) or "Looking for an employer" (employee).
- `index.php` — home page with search and the open job listing.
- `job.php` — a job's detail page, with an Apply button for signed-in job seekers.
- `employer-dashboard.php` — an employer's postings, applicant counts, and status.
- `post-job.php` — form to publish a new job.
- `employee-profile.php` — edit profile details, upload a picture and CV, and see applications sent.

## To run it
1. Make sure `data/` and `uploads/` are writable by PHP.
2. From inside this folder, run: `php -S localhost:8000 router.php`
3. Open `http://localhost:8000` in a browser.

That's it — no database server, no credentials to set.

## Notes
- Passwords are hashed with PHP's `password_hash`, never stored in plain text.
- All user input going into HTML is escaped with `htmlspecialchars`.
- JSON-file storage is fine for building and testing the UI, but it isn't built for many people writing at once — if you move to real users, swap `includes/store.php` for a database layer (the earlier SQL schema I gave you maps directly onto these same JSON fields).
- Before going live: add CSRF tokens on forms, and validate upload file size/type more strictly.

## Account rules (A1 to A4)
- **A1 Sign up:** valid email, valid phone, password not empty, confirm must match.
- **A2 Sign in:** wrong details show "Wrong email or password".
- **A3 Stay signed in:** the session cookie lasts 30 days; Sign out ends it and returns to the sign-in page.
- **A4 After sign in:** only a job seeker profile -> job seeker Home (`employee-profile.php`); only an employer profile -> employer Home (`employer-dashboard.php`); both -> employer Home; none -> role selection (`choose-role.php`).
- Demo accounts (password `demo1234`): `demo.employee@`, `demo.employer@` and `demo.both@foremploye.com`.

## A5, A6, A7
- **A5:** every field shows a friendly message such as "Enter a valid email." or "Enter a valid phone number." (all wording lives in `includes/validate.php`).
- **A6 Phone verification** (`verify-phone.php`): enter the phone number, then a 6-digit code. In Phase 1 the code is shown on screen and written to the PHP error log (`OTP_TEST_MODE` in `includes/config.php`). For real SMS, replace the body of `otp_send()` in `includes/otp.php`. Codes last 10 minutes, allow 5 tries, and can be re-sent after 30 seconds.
- **A7 Google sign-in:** add your Client ID and secret in `includes/oauth-config.php` and register the redirect URI `http://localhost:8000/google-callback.php` in Google Cloud Console. A new Google email creates an account automatically with email, first name and last name.
- **A8 Facebook:** see "A8 Facebook sign-in" below.

## If sign in or sign up does not work
Open `http://localhost:8000/check.php`. It lists what is wrong (PHP version, writable `data` and `uploads` folders, sessions) in plain language.
Start the server with `php -S localhost:8000 router.php` so the stored data cannot be downloaded from the browser.

## prototype.html (no PHP needed)
Double-click `prototype.html` to open the working clickable version in your browser: sign in, sign up, phone verification, role selection, setup, both Home screens, notifications and Post job.
Demo accounts (password `demo1234`): `demo.employer@foremploye.com`, `demo.employee@foremploye.com`, `demo.both@foremploye.com`. Data is saved only in your browser.

## Storage location
Accounts are saved in the `data` folder. If that folder is not writable on your computer, the site automatically saves them in a writable folder inside the system temp directory instead. `check.php` shows which folder is in use.

## Job seeker Home (D1 to D8)
`employee-home.php` shows one job card at a time. Drag a card or use the buttons: right = interested, left = not interested. Rejected, interested, applied and deleted jobs never come back. When nothing is left it shows "No data found". Tap a card for full details. The swipe code is in `js/deck.js`.

## A8 Facebook sign-in
Add your App ID and secret in `includes/oauth-config.php` and register the redirect URI `http://localhost:8000/facebook-callback.php` in your Facebook app.

## B1 to B3: employer setup
`choose-role.php` has the two big choices. `employer-setup.php` is the one-question-per-screen wizard (Company name, Location, Industry, Position, Employment type, Salary, Job detail, Company logo) with Next and Back. The Location step has an address box, Find on map, and a map you can click or drag the pin on; address text and latitude/longitude are saved.

## Employer Home (candidate cards)
`employer-home.php` shows one job seeker card at a time (photo, name, experience, industry, expected salary). Swipe right or tap the tick to accept, left or the cross to reject. The old dashboard is now "My jobs" (`employer-dashboard.php`).

## Home search, notifications, Post job
Both Home screens have a search bar (industry or location) and a bell. `notifications.php` lists notifications with a type icon (post job, interview, profile), title, description and time, with three static samples per account. `post-job.php` is two steps: the job basics with a searchable map, then the description. OpenStreetMap is used by default; put a key in `includes/maps-config.php` for Google Maps.

## 6.8 Employer: Search, invite and applicants
- **H1:** the employer **Search** tab (`employer-search.php`, "Search" in the menu) has four category buttons: **People**, **Job**, **Invited**, **Applied**. Each button shows how many items it holds, and the chosen one is highlighted (`?tab=people|job|invited|applied`, People is the default).
  - People: see H2.
  - Job: see H4.
  - Invited: the invitations you sent (see H3).
  - Applied: people who applied to your jobs, with the job they applied for.
  - An empty category shows "No data found".
- **H2 People:** candidates are listed in rows, 8 per page (Previous / Next), with a search box that filters by name (`?tab=people&q=asha&page=2`). Every row has an **Invite** button. With more than one open job the row has a job picker next to the button.
- **H3 Invite:** Invite saves a row in `data/invites.json` (`employer_user_id`, `employee_id`, `job_id`, `at`) and notifies the candidate. It shows in the candidate's new **Apply** tab (`employee-apply.php`) under **Invited**; the other button there is **Applied**. The same person cannot be invited to the same job twice: the picker shows "(invited)" for that job, the button changes to "Invited" when every open job is taken, and the server refuses a repeat. Invitations to a deleted job disappear from both lists.
- **H4 Job:** your own jobs, each with **Edit** and **Delete**. Edit opens `post-job.php?id=...` with the saved values filled in (same two steps, the last button says "Save changes"). Delete asks for confirmation and marks the job deleted, same as My jobs.
- **H5 Invited:** lists the candidates you invited with a status pill: **Pending**, **Accepted** or **Declined**. A new invitation is Pending. The candidate answers with Accept or Decline in Apply -> Invited (only while it is pending), and you get a notification. Older invitations saved as "invited" show as Pending.
- **H6 Applied:** lists candidates who applied to your jobs, with the job title ("Applied: Cashier"). **Show interest** marks the application (`employer_interest` in `data/applications.json`), notifies the applicant, and the button becomes "Interest shown". The applicant sees an "Employer interested" tag in Apply -> Applied.
- **H7 Choose the job:** with more than one open job each People row has a job picker next to Invite; with one open job the row says "for <job title>". Jobs already invited for that person are disabled in the picker.
- **H8 Filters:** People has Industry (type or pick a suggestion), Experience (Fresher, 1 to 2, 3 to 5, 6 or more years) and Location boxes next to the name search. They combine, keep working with paging and invites, and Clear resets everything. Industry and Location match part of the text; Experience reads the first number in the saved text ("4 years" is 4, "Fresher" is 0), so people whose experience has no number never match a band.
- All of this is also in `prototype.html`.

- Header: a user with both profiles now sees one Home button (the employer Home). The job seeker Home is only shown to job-seeker-only accounts.

## 6.9 Interviews
- **I1 Creating an interview:** one interview entry per job + candidate, shared by both people (`data/interviews.json`, helper in `includes/interviews.php`). It is created when:
  - (a) both sides have shown interest in the same job. Job seeker interest = swiped right on the job (employee Home) or applied to it (job page). Employer interest = **Show interest** on the applicant (Search -> Applied) or accepted the candidate on the employer Home. It does not matter which side comes second; whoever completes the pair triggers it.
  - (b) a candidate accepts an invitation (Apply -> Invited -> Accept).
  Both people get an "Interview added" notification. A pair never gets a second interview for the same job.
- **I2 Interview tab** (`interviews.php`, "Interview" in the menu for both roles, one link for accounts with both): lists interviews under a **Schedule** heading, newest first. The employer sees the candidate (photo and name), the job seeker sees the company (logo and name), plus the job title and a **Join** button that opens the video call in a new tab.
- **I3 Video link:** created automatically when the interview is created: a Jitsi Meet room `https://meet.jit.si/HireSwipe-<16 random hex characters>`. Both people use the same link.
- **I4:** with no interviews the tab shows "No data found".
- **I5 (Won't):** no built-in video calling, calendar scheduling or email/SMS reminders. Interviews have no date or time yet.
- All of this is also in `prototype.html`.

## MySQL database (replaces the JSON storage described above)
1. Start Apache and MySQL in XAMPP.
2. phpMyAdmin -> Import -> database/schema.sql
3. Optional, to copy old JSON records: php database/import-json.php
4. Check the login in includes/db-config.php, then run: php -S localhost:8000 router.php
