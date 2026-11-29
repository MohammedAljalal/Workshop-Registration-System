# Requirements Traceability Matrix (RTM)
## Workshop Registration System
**Course:** Advanced Web Technology (CIT1303) – Final Project  
**Document Purpose:** Bidirectional traceability mapping assignment requirements to architectural components, source code files, database schema, and test cases.

---

## 1. Assignment PDF – General Requirements Traceability

| ID | General Requirement (PDF Page 4) | Implementation File(s) | Database Entity | Verification Test Case | Status |
|---|---|---|---|---|---|
| **GR-01** | Developed using PHP, MySQL, HTML, CSS, JavaScript | All `.php`, `.sql`, `.css`, `.js` files in repo | `workshop_registration_system` | TC-DB-01, TC-UI-01 | **SATISFIED** |
| **GR-02** | User authentication (login/logout) & at least 2 roles with different permissions | `auth/login.php`<br>`auth/register.php`<br>`auth/logout.php`<br>`includes/auth.php` | `users.role` (`admin`, `student`) | TC-AUTH-01<br>TC-AUTH-02<br>TC-AUTH-03<br>TC-AUTH-05 | **SATISFIED** |
| **GR-03** | Demonstrate CRUD operations on at least two major functions | **Function 1 (Workshops):** `admin/workshops/*`<br>**Function 2 (Registrations):** `student/workshop_details.php`, `student/cancel_registration.php`, `admin/registrations/*` | `workshops`<br>`registrations`<br>`attendance` | TC-WS-01 to 04<br>TC-REG-01 to 04 | **SATISFIED** |
| **GR-04** | Relational database containing at least three related tables | `database/workshop_registration_system.sql` | 4 related tables (`users`, `workshops`, `registrations`, `attendance`) | TC-DB-01<br>TC-DB-02 | **SATISFIED** |
| **GR-05** | Admin dashboard implemented to manage relevant system information | `admin/dashboard.php`<br>`includes/admin_sidebar.php` | Live dynamic queries on all 4 tables | TC-WS-02, TC-ATT-01 | **SATISFIED** |
| **GR-06** | Appropriate input validation and error handling on all forms | `includes/validation.php`<br>`assets/js/validation.js`<br>`includes/flash_messages.php` | Type constraints, length checks, date/time logic | TC-WS-05, TC-AUTH-04 | **SATISFIED** |
| **GR-07** | Complete functional workflow with friendly-user and responsive interface | `assets/css/style.css`<br>`assets/css/admin.css`<br>`assets/css/student.css`<br>`assets/js/main.js` | Full lifecycle workflows | TC-UI-01, TC-REG-01 | **SATISFIED** |
| **GR-08** | Deployable into a web host / XAMPP environment | `config/database.php`<br>`config/app.php`<br>`.htaccess`<br>`docs/DEPLOYMENT.md` | Standard Apache & MySQL portability | Deployment Verified | **SATISFIED** |

---

## 2. Assignment PDF – Project 4 Specific Requirements Traceability

| ID | Project 4 Requirement (PDF Page 2) | Implementation File(s) | Database Entity | Verification Test Case | Status |
|---|---|---|---|---|---|
| **P4-R1** | **Workshop Management:** Administrators can create, edit, delete workshops (title, description, dates, locations, max participant capacity) | `admin/workshops/create.php`<br>`admin/workshops/edit.php`<br>`admin/workshops/delete.php`<br>`admin/workshops/view.php`<br>`admin/workshops/index.php` | `workshops` table:<br>- `title`<br>- `description`<br>- `workshop_date`<br>- `start_time`<br>- `end_time`<br>- `location`<br>- `capacity` | TC-WS-01<br>TC-WS-02<br>TC-WS-03<br>TC-WS-04<br>TC-WS-05 | **SATISFIED** |
| **P4-R2** | **Workshop Registration:** Students can browse workshops, register for available workshops, and cancel their registrations | `student/workshops.php`<br>`student/workshop_details.php`<br>`student/register.php`<br>`student/cancel_registration.php`<br>`student/my_registrations.php` | `registrations` table:<br>- `user_id`<br>- `workshop_id`<br>- `status` ('registered', 'cancelled') | TC-REG-01<br>TC-REG-04<br>TC-REG-05 | **SATISFIED** |
| **P4-R3** | **Registration Management:** Administrators view participant lists and manage registrations. System prevents duplicate registrations and over-capacity | `admin/registrations/index.php`<br>`admin/registrations/view.php`<br>`admin/workshops/view.php`<br>`student/register.php` (transaction lock) | `registrations.uq_active_registration`<br>`workshops.capacity`<br>InnoDB Row Locks (`FOR UPDATE`) | TC-REG-02<br>TC-REG-03<br>TC-REG-05 | **SATISFIED** |
| **P4-R4** | **Attendance Tracking:** Administrators mark participants as present or absent and view attendance records for each workshop | `admin/attendance/index.php`<br>`admin/attendance/manage.php`<br>`student/my_registrations.php` | `attendance` table:<br>- `registration_id`<br>- `attendance_status`<br>- `attendance_date`<br>- `uq_attendance_registration` | TC-ATT-01<br>TC-ATT-02<br>TC-ATT-03<br>TC-ATT-04 | **SATISFIED** |

---

## 3. Master Prompt Requirements Traceability

| Section | Prompt Requirement | Source Code Component | Status |
|---|---|---|---|
| **Sec 3** | PHP 8+, MySQL, PDO Prepared Statements, Bootstrap 5, Bootstrap Icons | `config/database.php`, `includes/header.php` | **SATISFIED** |
| **Sec 4** | Two user roles (`admin`, `student`), protected routes, session security | `includes/auth.php`, `users.role` | **SATISFIED** |
| **Sec 5** | Time fields (`start_time`, `end_time`), positive capacity, end > start | `includes/validation.php`, `admin/workshops/create.php` | **SATISFIED** |
| **Sec 6** | InnoDB, Foreign keys, unique constraints, non-plaintext password hashing | `database/workshop_registration_system.sql` | **SATISFIED** |
| **Sec 7** | Clean modular architecture, clear folder separation | Root structure, `config/`, `includes/`, `admin/`, `student/`, `auth/` | **SATISFIED** |
| **Sec 8** | Deep Navy theme (`#1a2f4e`), Inter font, responsive layout, no tacky AI styles | `assets/css/style.css`, `assets/css/admin.css`, `assets/css/student.css` | **SATISFIED** |
| **Sec 9** | CSRF tokens, session regeneration, input validation, output escaping | `includes/csrf.php`, `includes/functions.php` (`e()`), `includes/auth.php` | **SATISFIED** |
| **Sec 10** | Clear notifications, friendly errors, zero raw SQL errors exposed | `includes/flash_messages.php`, try-catch blocks | **SATISFIED** |
| **Sec 11** | Quality enhancements: search/filter, badges, empty states, confirm dialogs | Live search JS, capacity progress bars, modal/dialog confirmations | **SATISFIED** |
| **Sec 12** | Required documentation suite: SRS, Database Design, Test Cases, RTM, Deployment, README | `docs/*.md`, `README.md` | **SATISFIED** |
| **Sec 13** | Verification of all 24 mandatory test scenarios | `docs/TEST_CASES.md` | **SATISFIED** |
| **Sec 15** | Strict rules: No fake data, no TODOs, university-explainable code | Code review verified; zero placeholder stubs | **SATISFIED** |
