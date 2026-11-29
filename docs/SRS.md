# Software Requirements Specification (SRS)
## Workshop Registration System
**Course:** Advanced Web Technology (CIT1303) – Final Project  
**System Type:** Relational Web Application (PHP 8+, MySQL InnoDB, HTML5/CSS3/JS, Bootstrap 5)  
**Academic Year:** 2026/2027  

---

## 1. Introduction

### 1.1 Purpose
This Software Requirements Specification (SRS) document details the functional, non-functional, security, and architectural specifications for the **Workshop Registration System**. It serves as the definitive reference for development, database engineering, quality assurance, deployment, and academic evaluation for course CIT1303 (Advanced Web Technology).

### 1.2 Document Conventions
- **MUST / SHALL:** Mandatory requirement. Failure to satisfy invalidates project compliance.
- **SHOULD:** Highly recommended requirement.
- **MAY:** Optional or enhancement feature.

### 1.3 Intended Audience
- Course Instructors and Academic Evaluators.
- System Architects and Full-Stack Developers.
- Quality Assurance and Testing Engineers.
- System Administrators and Database Administrators.

### 1.4 Project Scope
The Workshop Registration System is a secure, role-based university portal engineered to streamline the end-to-end lifecycle of extracurricular and academic workshops. Students can explore upcoming workshops, evaluate seat availability, register in real-time, cancel registrations when necessary, and review their personal participation and attendance records. Faculty and academic administrators can author workshops, schedule sessions, monitor live enrollments, enforce capacity boundaries, manage student registrations, and record attendance with automated statistical tracking.

---

## 2. Overall Description

### 2.1 System Architecture
The application adheres to a clean, modular Model-View-Controller inspired architecture built natively with PHP 8+ and PDO:
- **Presentation Tier:** HTML5, CSS3, modern Bootstrap 5 responsive layout, and vanilla JavaScript for non-blocking client-side validation and responsive interactions.
- **Application Logic Tier:** Pure PHP 8+ with centralized authentication guards, CSRF middleware, validation modules, flash notifications, and prepared SQL abstractions.
- **Data Persistence Tier:** MySQL relational database utilizing the InnoDB storage engine, foreign key constraints with cascading updates, composite unique indexes, and ACID transaction isolation.

```mermaid
flowchart TD
    Client["Student & Admin Web Browsers (Desktop & Mobile)"] --> |HTTP / HTTPS| WebServer["Apache HTTP Server (.htaccess Routing & Security)"]
    WebServer --> Presentation["Frontend Templates (Bootstrap 5, Responsive UI, Vanilla JS)"]
    Presentation --> Logic["Application Core (Auth, Authorization Guards, CSRF, Validation)"]
    Logic --> Storage["Database Layer (PDO Prepared Statements, Transactions)"]
    Storage --> DB[("MySQL / MariaDB (InnoDB Storage Engine)")]
```

### 2.2 User Personas & Actors

| Actor | Description | Access Scope |
|---|---|---|
| **Visitor / Guest** | An unauthenticated student or visitor browsing the university domain. | Public login (`/auth/login.php`) and registration (`/auth/register.php`) pages only. |
| **Student** | An enrolled university student authenticated with student credentials. | Dedicated Student Portal (`/student/*`), browsing available workshops, viewing capacity, registering, cancelling own registrations, and managing profile. |
| **Administrator** | A designated university administrator or department coordinator. | Dedicated Administrative Control Panel (`/admin/*`), full workshop CRUD, participant directory, registration lifecycle management, and attendance marking. |

### 2.3 General Constraints
1. **Language & Engine:** PHP 8+ backend without reliance on heavy frameworks (Laravel/Symfony), ensuring clear explainability during university code discussions.
2. **Database:** MySQL / MariaDB using the InnoDB storage engine with referential integrity.
3. **No External Storage:** No browser `localStorage`, Firebase, or mock endpoints as database substitutes.
4. **Security Hardening:** No raw SQL concatenation; 100% prepared statements via PDO; SHA-256 / BCRYPT password hashing; CSRF tokens on every state-changing form; XSS output escaping.

---

## 3. Specific Functional Requirements

### 3.1 Feature 1: Workshop Management (Administrator)
- **FR-1.1 [Create Workshop]:** The administrator shall be able to create new workshops with title, rich description, valid date, start time, end time, physical/virtual location, and positive participant capacity.
- **FR-1.2 [View Workshops]:** The administrator shall be able to view all workshops in a paginated, filterable table showing real-time enrollment and capacity ratios.
- **FR-1.3 [Edit Workshop]:** The administrator shall be able to modify workshop metadata. The system shall enforce that capacity cannot be reduced below the number of currently registered students.
- **FR-1.4 [Delete Workshop]:** The administrator shall be able to safely delete workshops. Referential constraints will cascade deletions cleanly to registrations and attendance records.
- **FR-1.5 [Search & Filter]:** The system shall allow live filtering of workshops by title keyword, venue, and status (Upcoming, Past, All).
- **FR-1.6 [Scheduling Validation]:** The system shall prevent workshops where `end_time` is earlier than or equal to `start_time`, or where capacity is non-positive.

### 3.2 Feature 2: Workshop Registration (Student)
- **FR-2.1 [Browse Available Workshops]:** Students shall browse workshops formatted as interactive cards with status indicators (Available, Almost Full, Full, Concluded).
- **FR-2.2 [Live Seat Calculation]:** The system shall compute and display `available_seats = capacity - active_registrations` accurately on all student views.
- **FR-2.3 [Self-Registration]:** Eligible students shall be able to register for open workshops with one click.
- **FR-2.4 [Capacity & Concurrency Protection]:** The system shall prevent registration if the workshop is fully booked (`active_registrations >= capacity`). Database transactions (`SELECT ... FOR UPDATE`) shall guarantee zero overbooking during concurrent student submissions.
- **FR-2.5 [Prevent Duplicate Registration]:** The system shall block a student from holding multiple active registrations for the exact same workshop.
- **FR-2.6 [Prevent Past Registration]:** The system shall block registration attempts for workshops that have already started or concluded.
- **FR-2.7 [Registration Cancellation]:** Students can cancel their active registration prior to workshop start time. The system shall immediately return the reserved seat to the available seat pool.
- **FR-2.8 [Registration History]:** Students shall view their complete personal registration log including active, cancelled, and attended statuses.

### 3.3 Feature 3: Registration Management (Administrator)
- **FR-3.1 [Global Registration Roster]:** Administrators shall access a centralized directory of all student registrations across the entire institution.
- **FR-3.2 [Search & Filter]:** Administrators shall filter registrations by student name, student email, target workshop, and registration status (`registered`, `cancelled`).
- **FR-3.3 [Registration Inspection]:** Administrators can inspect individual registration records (`/admin/registrations/view.php`) showing student info, workshop schedule, and attendance records.
- **FR-3.4 [Administrative Cancellation]:** Administrators can cancel any registration for operational reasons; the system automatically updates seat counts.

### 3.4 Feature 4: Attendance Tracking (Administrator)
- **FR-4.1 [Workshop Attendance Roster]:** Administrators can select any workshop with active registrations to view its attendance sheet.
- **FR-4.2 [Attendance Status Marking]:** Administrators can mark each participant as `Present`, `Absent`, or `Not Marked`.
- **FR-4.3 [Batch Marking Controls]:** The interface provides quick-action buttons to "Mark All Present" or "Mark All Absent" to expedite large sessions.
- **FR-4.4 [Update Attendance]:** Administrators can update previously recorded attendance records without creating duplicate rows (enforced via database unique constraint `uq_attendance_registration`).
- **FR-4.5 [Attendance Statistics & Metrics]:** The system dynamically calculates attendance percentages (`present / (present + absent) * 100`) and displays analytical capacity bars.
- **FR-4.6 [Eligibility Rule]:** Only active registrations are eligible for attendance recording; cancelled participants are excluded from active sheets.

### 3.5 Feature 5: Authentication, Authorization & Account Management
- **FR-5.1 [Student Self-Registration]:** Visitors can create student accounts with name, unique email address, and strong password (min 8 chars).
- **FR-5.2 [Secure Login]:** Users authenticate using verified email and password credentials.
- **FR-5.3 [Session Regeneration]:** The system executes `session_regenerate_id(true)` upon successful login to thwart session fixation attacks.
- **FR-5.4 [Role-Based Access Control]:** Server-side guards (`requireAdmin()`, `requireStudent()`) protect all endpoints; students attempting to load admin routes receive HTTP 403 / redirect.
- **FR-5.5 [Profile Management]:** Students can update their personal display name and securely change their account password after validating their current password.

---

## 4. Non-Functional Requirements

### 4.1 Security Requirements
- **SQL Injection Prevention:** All SQL queries involving dynamic parameters use PDO prepared statements with bound parameters.
- **Cross-Site Scripting (XSS) Prevention:** All output rendered to the browser passes through `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` via the helper function `e()`.
- **Cross-Site Request Forgery (CSRF) Prevention:** Cryptographically secure CSRF tokens generated via `random_bytes(32)` are embedded in all state-changing forms and validated server-side.
- **Session Security:** Session cookies configured with `httponly=1`, `use_strict_mode=1`, and cookie lifetimes.
- **Credential Storage:** All passwords stored using PHP's native `PASSWORD_BCRYPT` with cost factor 12.

### 4.2 Usability & UI/UX Design Requirements
- Professional university visual identity based on Deep Navy Blue (`#1a2f4e`), Muted Blue (`#3a6ea8`), Soft Off-White (`#f4f5f7`), and clear semantic badges.
- Clean typography utilizing the modern Inter sans-serif typeface.
- Seamless responsiveness across desktop monitors, laptops, tablets, and smartphones.
- Informative empty-state displays and explicit confirmation dialogs (`data-confirm`) for destructive actions.
- Dismissible flash notification alerts for system feedback.

### 4.3 Reliability & Database Integrity
- InnoDB relational engine with full Foreign Key constraints (`ON DELETE CASCADE`, `ON UPDATE CASCADE`).
- Composite unique key (`user_id`, `workshop_id`, `status`) prevents duplicate active registrations.
- Database transactions wrap critical seat reservation workflows to maintain zero race conditions.
