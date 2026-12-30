# HireSwipe

A swipe-based job portal built with PHP and MySQL. Job seekers swipe on jobs, employers swipe on candidates, and matches can meet on a video call.

## Features

- Sign up and sign in, with phone verification (the code is shown on screen; no SMS is sent)
- Separate job seeker and employer profiles, and one account can have both
- Post jobs and search candidates
- Swipe cards, invitations, applications and notifications
- Interview links using Jitsi
- CSRF protection on forms and hashed passwords

## Tech stack

PHP, MySQL (PDO), HTML, CSS and JavaScript. No framework or build step.

## Setup (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org) and start **Apache** and **MySQL**.
2. Download this repository into `C:\xampp\htdocs\HireSwipe`.
3. Open `http://localhost/phpmyadmin` and import `database/schema.sql`. It creates the `hireswipe` database.
4. Set your MySQL username and password in `includes/db-config.php` (XAMPP default: `root` with an empty password).
5. Open `http://localhost/HireSwipe/login.php`.

## Demo accounts

Created automatically on an empty database. Password: `demo1234`

| Role | Email |
|---|---|
| Job seeker | demo.employee@foremploye.com |
| Employer | demo.employer@foremploye.com |
| Both | demo.both@foremploye.com |

## Project structure

| Path | Purpose |
|---|---|
| `includes/` | Database, login and shared page code |
| `database/` | MySQL schema and JSON import script |
| `css/`, `js/` | Styles and swipe cards |
| `uploads/` | Photos, logos and CVs |
| `data/` | PHP session files |
| `prototype.html` | Browser-only demo that needs no PHP or database |

## Notes

- Google and Facebook sign-in need your own keys in `includes/oauth-config.php`.
- Do not commit real passwords, keys or user uploads.
