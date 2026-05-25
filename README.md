Quiz Platform

A complete online quiz practice platform built with PHP, MySQL, Bootstrap 5, and jQuery.

Features

- User Authentication: Register/Login with CSRF protection, password hashing, role-based access
- Student Dashboard: View stats, recent attempts with scores, take tests, track progress
- Admin Panel: Manage tests (CRUD), score student attempts, view all students, platform analytics
- Test System: Timed tests with countdown timer, live word counter, auto-submit
- Account Expiry: 3-month trial with cron job for expiry notifications
- Responsive Design: Mobile-friendly with Bootstrap 5

 Installation

1. Clone the repository to your web server
2. Copy `.env.example` to `.env` and configure database credentials
3. Import `database.sql` into MySQL
4. Ensure PHP 8.2+ with mysqli extension
5. Set up cron job: `0 0  /usr/bin/php /path/to/quiz_platform/cron/check_expiry.php`

 Default Credentials

- Admin: admin@quizplatform.com / Password@123

Run the server
bash
# PHP built-in server (development only)
php -S localhost:8000

# Then open: http://localhost:8000
```
Or place the folder inside `htdocs/` (XAMPP) and visit `http://localhost/quiz\_platform/`

 Cron Job Setup
The expiry checker is a CLI-only script (cannot run from browser).
Run manually
bash
 php cron/check_expiry.php

Schedule with crontab (Linux/macOS)
bash
crontab -e

# Add this line — runs daily at midnight:
0 0 \* \* \* /usr/bin/php /var/www/quiz\_platform/cron/check\_expiry.php


File Structure


quiz_platform/
├── config/
│   ├── database.php
│   └── env_loader.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── helpers.php
│   └── auth_guard.php
├── admin/
│   ├── dashboard.php
│   ├── tests.php
│   ├── scores.php
│   └── students.php
├── student/
│   └── dashboard.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── cron/
│   └── check_expiry.php
├── index.php
├── register.php
├── login.php
├── logout.php
├── test_list.php
├── take_test.php
├── test_result.php
├── database.sql
├── .env.example
└── README.md

 Technologies

- PHP 8.1+
- MySQL 8.0+
- Bootstrap 5.3
- jQuery 3.7
- Bootstrap Icons

Security Features
Feature	Implementation
Password hashing	`password\_hash()` with `PASSWORD\_BCRYPT`, cost=12
Password verification	`password\_verify()` — never plain-text compare
SQL injection prevention	100% prepared statements (`mysqli\_prepare + bind\_param`)
CSRF protection	Token generated with `random\_bytes(32)`, validated on every POST
XSS prevention	`htmlspecialchars()` via `e()` helper on ALL output
Session fixation	`session\_regenerate\_id(true)` on login
Credential storage	`.env` file — never hardcoded in PHP
Role-based access	`checkRole('admin')` guard on all admin pages
Generic error messages	Login never reveals if email exists
Account expiry	Checked on login + auto-flagged by cron
CLI guard	Cron script returns 403 if accessed via browser

Testing Checklist
Register a new student account
 Try registering with the same email (should fail)
 Try logging in with wrong password (generic error)
 Log in as student → redirected to student dashboard
 Log in as admin → redirected to admin dashboard
 Take a test → submit → see result
 Try accessing `admin/dashboard.php` as a student (should redirect)
 Try accessing `cron/check\_expiry.php` from browser (should return 403)
 Run `php cron/check\_expiry.php` from terminal (should print summary)
 Check `cron/logs/expiry\_YYYY-MM-DD.log` was created


