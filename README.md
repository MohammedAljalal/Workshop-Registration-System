# Workshop Registration System
### Advanced Web Technology (CIT1303) – Final PHP Project (Project 4)
**University of Tabuk | College of Computers & Information Technology | Department of Computer Science**

---

## 📌 Project Overview

The **Workshop Registration System** is a full-stack web application developed with **PHP 8+**, **MySQL (InnoDB)**, and **Bootstrap 5**. Designed specifically for academic institutions, it provides a centralized platform for managing workshop sessions, processing real-time student registrations with strict capacity boundaries, and tracking student attendance.

The system features two dedicated interfaces with strict server-side role-based access control:
1. **Administrative Control Panel (`/admin/*`):** Workshop CRUD management, live enrollment metrics, centralized registration management, and an interactive attendance marking and statistical tracking module.
2. **Student Portal (`/student/*`):** Visual workshop discovery, real-time seat availability calculation, one-click registration, cancellation with automatic seat release, personal registration history, and profile management.

---

## 🚀 Key Functional Features (Assignment Compliance)

### 1. Workshop Management (Admin)
- **Full CRUD:** Create, Read, Update, and Delete workshops.
- **Detailed Attributes:** Workshop ID, title, description, scheduled date, start time, end time, venue/location, and maximum capacity.
- **Validation Rules:** Title/description/location required; valid date; positive integer capacity; end time strictly later than start time.
- **Protection Rules:** Cannot reduce capacity below the number of currently registered students.

### 2. Workshop Registration (Student)
- **Live Seat Calculation:** Computes `available_seats = capacity - registered_count` dynamically.
- **Capacity Enforcement:** Blocks registration if workshop is full (`active_registrations >= capacity`).
- **Concurrency Protection:** Database row-locking (`SELECT ... FOR UPDATE`) prevents race-condition overbooking.
- **No Duplicate Active Registrations:** Enforced via composite unique database constraint (`user_id, workshop_id, status`).
- **Self-Cancellation:** Students can cancel their own registrations before session start time, releasing the seat immediately.
- **Personal Log:** Complete personal registration history showing status and attendance records.

### 3. Registration Management (Admin)
- **Roster Directory:** Centralized view of all registrations institution-wide.
- **Search & Filtering:** Search by student name/email; filter by workshop or status (`registered`, `cancelled`).
- **Individual Record View:** Dedicated detail page (`/admin/registrations/view.php`) displaying student, workshop, and attendance details.
- **Administrative Override:** Administrative cancellation capability with automatic seat release.

### 4. Attendance Tracking (Admin)
- **Session Attendance Roster:** View all actively registered participants for any workshop.
- **Status Marking:** Record each participant as **Present**, **Absent**, or **Not Marked**.
- **Batch Actions:** Quick buttons to mark all participants Present or Absent with one click.
- **Analytics & Metrics:** Real-time attendance percentage computation and visual progress bars.
- **Single Record Guarantee:** Database unique constraint on `registration_id` prevents duplicate attendance records.

---

## 🛠️ Technology Stack

| Tier | Technologies Used |
|---|---|
| **Backend** | PHP 8.0+ (Pure Native PHP, No Heavy Frameworks) |
| **Database** | MySQL / MariaDB (InnoDB Storage Engine, Foreign Keys, ACID Transactions) |
| **Database Driver** | PHP PDO with 100% Prepared Statements |
| **Frontend** | HTML5, CSS3, JavaScript (ES6+), Bootstrap 5.3, Bootstrap Icons |
| **Typography** | Inter Font via Google Fonts |
| **Server** | Apache HTTP Server with `.htaccess` security hardening |

---

## 📂 Project Directory Structure

```
workshop-registration-system/
│
├── config/
│   ├── database.php                     # PDO singleton database connection
│   └── app.php                          # App constants, environment settings & base URL
│
├── includes/
│   ├── auth.php                         # Session management & role-based route guards
│   ├── functions.php                    # Escaping, date/time formatters, badges, pagination
│   ├── validation.php                   # Server-side validation rules (workshops, auth, profile)
│   ├── csrf.php                         # Anti-CSRF token generation and validation
│   ├── header.php                       # Common HTML <head> and layout start
│   ├── footer.php                       # Common layout closing and scripts
│   ├── admin_sidebar.php                # Administrator navigation sidebar
│   ├── student_sidebar.php              # Student navigation sidebar
│   └── flash_messages.php               # Bootstrap flash message alerts
│
├── admin/
│   ├── dashboard.php                    # Admin dashboard with real-time statistics
│   ├── workshops/
│   │   ├── index.php                    # Workshop listing with search & filters
│   │   ├── create.php                   # Workshop creation form
│   │   ├── edit.php                     # Workshop editing form
│   │   ├── view.php                     # Workshop detail & participant roster
│   │   └── delete.php                   # Safe deletion handler with confirmation
│   ├── registrations/
│   │   ├── index.php                    # Centralized registrations directory
│   │   └── view.php                     # Individual registration detail view
│   ├── attendance/
│   │   ├── index.php                    # Workshop selection for attendance
│   │   └── manage.php                   # Interactive attendance sheet & batch marking
│   └── students/
│       └── index.php                    # Registered students directory
│
├── student/
│   ├── dashboard.php                    # Student home dashboard & quick overview
│   ├── workshops.php                    # Workshop catalog with visual status badges
│   ├── workshop_details.php             # Full workshop details & registration actions
│   ├── my_registrations.php             # Student registration ledger & cancellation
│   ├── register.php                     # Dedicated registration action endpoint
│   ├── cancel_registration.php          # Dedicated cancellation action endpoint
│   └── profile.php                      # Student profile management & password update
│
├── auth/
│   ├── login.php                        # Secure authentication endpoint
│   ├── register.php                     # Student self-registration form
│   └── logout.php                       # Secure session destruction
│
├── assets/
│   ├── css/
│   │   ├── style.css                    # Core university theme (Deep Navy #1a2f4e)
│   │   ├── admin.css                    # Admin-specific UI styles
│   │   └── student.css                  # Student-specific UI styles
│   └── js/
│       ├── main.js                      # Mobile sidebar toggle, confirm dialogs, live filters
│       └── validation.js                # Client-side validation & password strength
│
├── database/
│   └── workshop_registration_system.sql # Complete DDL schema & verified demonstration seed data
│
├── docs/
│   ├── SRS.md                           # Software Requirements Specification
│   ├── DATABASE_DESIGN.md               # Data dictionary, ERD diagram & normalization
│   ├── TEST_CASES.md                    # 24 mandatory test scenarios with results
│   ├── REQUIREMENTS_TRACEABILITY.md     # Matrix mapping PDF requirements to source code
│   └── DEPLOYMENT.md                    # XAMPP & cPanel web hosting deployment guide
│
├── index.php                            # Entry-point router based on user role
├── README.md                            # Main project documentation (this file)
└── .htaccess                            # Apache security and directory protection
```

---

## ⚡ Quick Setup & Installation Guide

### 1. Place Files in XAMPP
Copy the project folder to `C:\xampp\htdocs\workshop-registration-system`.

### 2. Import Database
1. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
2. Create a database named `workshop_registration_system` with collation `utf8mb4_unicode_ci`.
3. Import the file:
   `database/workshop_registration_system.sql`

### 3. Check Configuration
Verify settings in `config/database.php` (default port `3306`, user `root`, empty password) and `config/app.php` (`BASE_URL` = `http://localhost/workshop-registration-system`).

### 4. Access Platform
Navigate to: **`http://localhost/workshop-registration-system`**

---

## 🔑 Demonstration User Accounts

All seed passwords are verified BCRYPT hashes:

| Role | Email Address | Password | Description |
|---|---|---|---|
| **Administrator** | `admin@workshop.local` | `Admin@1234` | Full access to Dashboard, Workshops, Registrations, Attendance, and Students. |
| **Student 1** | `ahmed@student.local` | `Student@1234` | Registered in multiple workshops; has attended sessions. |
| **Student 2** | `sara@student.local` | `Student@1234` | Demonstrates active and cancelled registrations. |
| **Student 3** | `moh@student.local` | `Student@1234` | Registered student for testing. |
| **Student 4** | `noura@student.local` | `Student@1234` | Registered student for testing. |
| **Student 5** | `khalid@student.local` | `Student@1234` | Available for fresh live registration demonstrations during presentation. |

---

## 🔒 Security Implementations

1. **SQL Injection Defense:** All queries with dynamic input use PDO prepared statements with parameter binding.
2. **Cross-Site Scripting (XSS) Defense:** All dynamic values rendered in HTML pass through `e()` (`htmlspecialchars` with `ENT_QUOTES`).
3. **Cross-Site Request Forgery (CSRF) Defense:** Cryptographically random CSRF tokens validated on all POST forms.
4. **Session Fixation Defense:** `session_regenerate_id(true)` executed upon login; `httponly` cookies enabled.
5. **Horizontal & Vertical Access Control:** Server-side verification guards (`requireAdmin()`, `requireStudent()`, ownership verification) protect every action.
6. **Safe Password Storage:** Native `PASSWORD_BCRYPT` with cost factor 12.

---

## 📋 University Presentation & Discussion Checklist (15 Minutes)

Use this structured walkthrough for the presentation discussion (Wednesday 02 December 2026):

1. **Introduction & System Overview (2 mins):** Explain project goals, user roles, and technology choices.
2. **Database Architecture & ERD (3 mins):** Present the 4 relational tables, InnoDB foreign keys, and unique constraints.
3. **Administrator Demonstration (4 mins):**
   - Create a new workshop with start/end time validation.
   - Filter and view workshops.
   - Show how editing capacity enforces existing enrollment limits.
   - Access Attendance Tracking, use batch marking ("Mark All Present"), and view attendance percentage updates.
4. **Student Portal Demonstration (4 mins):**
   - Log in as student `khalid@student.local`.
   - Browse workshops; demonstrate dynamic seat availability indicators.
   - Attempt to register for the full workshop (shows capacity restriction).
   - Register for an available workshop (seats decrement immediately).
   - Cancel a registration (seat is immediately released).
   - Show updated registration history and attendance badges.
5. **Security & Code Quality (2 mins):** Show PDO prepared statements, CSRF validation, password hashing, and answer questions.
