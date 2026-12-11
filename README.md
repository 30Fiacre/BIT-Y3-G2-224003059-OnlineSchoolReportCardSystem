# Online School Report Card System

A web-based academic assessment and report card management system built with **HTML5**, **CSS3**, **Vanilla JavaScript (Fetch/AJAX)**, **PHP 8+ (PDO)**, and **MySQL** for XAMPP.

## Features
- **3NF Relational Database (4 Entities):** `users`, `students`, `subjects`, and `marks` with primary and foreign keys.
- **Role-Based Authentication:** Secure registration and login with `password_hash()`, `password_verify()`, session regeneration, and administrator approval for teachers.
- **Full CRUD Operations:**
  - **Students:** Create, Read, Update, and Delete in `admin/dashboard.php`.
  - **Marks:** Create, Read, Update (`ON DUPLICATE KEY UPDATE`), and Delete in `teacher/dashboard.php`, strictly bound to the teacher's assigned `subject_id` and `teacher_id`.
  - **Subjects & Users:** Create/Read/Delete subjects and approve/reject teacher accounts.
- **JSON Live Search Endpoint (`api/search_student.php`):** Asynchronously suggests matching students via `fetch()` while typing a name or registration number.
- **Security Controls:** PDO prepared statements, `htmlspecialchars()` XSS output encoding, CSRF token verification (`includes/csrf.php`) on all POST requests, and client + server validation.

## Setup Steps (XAMPP)
1. Copy the project folder into `C:\xampp\htdocs\online-report-card-system`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
4. Import `database/schema.sql` to create the database and tables.
5. Import `database/seed.sql` to populate initial subjects, default accounts, sample students, and sample marks.
6. Visit `http://localhost/online-report-card-system/` in your browser.

## Default Database & Login Credentials
- **MySQL Host:** `127.0.0.1`
- **Database Name:** `online_report_card_system`
- **DB User:** `root` (empty password `''` on default XAMPP)
- **Admin Login:** `admin@school.com` / `Admin@123`
- **Sample Approved Teacher Login:** `teacher@school.com` / `Teacher@123` (Assigned Subject: Mathematics)

## Application Routes
- `index.php` — Public portal with Home, Parent Report Card Lookup (with live JSON search), User Guide, and Contact Support.
- `api/search_student.php?q=<query>` — JSON API endpoint returning matching students.
- `auth/register.php` — Teacher registration form (creates `pending` teacher account).
- `auth/login.php` — Role-based staff login (`admin` or `approved` `teacher`).
- `auth/logout.php` — Session termination and redirect to login.
- `admin/dashboard.php` — Admin dashboard for teacher approvals, full student CRUD, and subject management.
- `teacher/dashboard.php` — Teacher dashboard for CAT (50) + EXAM (50) marks CRUD restricted to assigned subject.

## Test Evidence Summary
- Verified all 12 test cases in `TEST_PLAN.md` across authentication, CSRF rejection, cross-subject blocking, student CRUD, live JSON search, and parent report card calculation.

## Video Demo
Watch the walkthrough of the **Online School Report Card System**:
- **Google Drive Demo:** [Watch Video Demo](https://drive.google.com/file/d/1qNXwCgDvS4xKNrFK1WfYXCKz2qhHWB0G/view?usp=sharing)
