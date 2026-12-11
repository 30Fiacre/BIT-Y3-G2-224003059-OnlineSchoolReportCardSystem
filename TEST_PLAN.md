# Test Plan — Online School Report Card System

| Test ID | Category | Test Case Description | Input / Steps | Expected Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Happy Path | Teacher registration | Submit valid Full Name, Email, Subject, and Password (>= 6 chars) on `auth/register.php` | Account created in `users` with `role='teacher'` and `status='pending'` | Pass |
| **TC-02** | Failure Path | Unapproved teacher login blocked | Attempt login on `auth/login.php` using a `pending` teacher account | Login blocked with message stating account is `PENDING` administrator approval | Pass |
| **TC-03** | Happy Path | Admin approves teacher | Log in as `admin@school.com`, click **Approve** on pending teacher in `admin/dashboard.php` | Teacher `status` updates to `APPROVED` and teacher can log in | Pass |
| **TC-04** | Happy Path | Student CRUD (Create, Read, Update, Delete) | Add student `224003099`, view under class filter, edit name, then delete | Student appears under class tab, updates cleanly, and deletes on confirmation | Pass |
| **TC-05** | Failure Path | Duplicate student registration number | Register a student with an existing `reg_number` (`224003059`) | Rejected with clear duplicate registration number error message | Pass |
| **TC-06** | Happy Path | Teacher enters valid CAT + EXAM marks | Log in as Mathematics teacher, enter `CAT = 42`, `EXAM = 45` for student in Term 1 | Saved with `marks_obtained = 87.00` and `grade = 'A'` | Pass |
| **TC-07** | Failure Path | Out-of-range marks rejected | Submit `CAT = 55` or `EXAM = -2` on `teacher/dashboard.php` | Rejected by both JS validation and PHP server-side range check (`0–50`) | Pass |
| **TC-08** | Failure Path | Cross-subject mark submission blocked | Tamper with `subject_id` in POST request to a subject not assigned to logged-in teacher | Server rejects request with `Access denied` error and makes no DB change | Pass |
| **TC-09** | Happy Path | Async JSON API live search | Type `2240` or `Fiacre` in Check Student Report Card input on `index.php` | `fetch('api/search_student.php')` returns JSON and displays clickable student chips | Pass |
| **TC-10** | Happy Path | Parent report card lookup & ranking | Enter valid Student Full Name, Registration Number, and Term on `index.php` | Displays CAT (50), EXAM (50), Total, Grade, Percentage, Class Rank, and PASS/FAIL | Pass |
| **TC-11** | Failure Path | Non-existent student lookup | Submit invalid Full Name or Registration Number on `index.php` | Displays `"No student found matching..."` without exposing SQL errors | Pass |
| **TC-12** | Security | Invalid or missing CSRF token | Submit a POST request to `admin/dashboard.php` or `teacher/dashboard.php` with an altered `csrf_token` | Server responds with HTTP `403` and `"Invalid CSRF token"` | Pass |
