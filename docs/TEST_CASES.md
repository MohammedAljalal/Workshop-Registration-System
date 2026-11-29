# Quality Assurance Test Cases & Verification Report
## Workshop Registration System
**Course:** Advanced Web Technology (CIT1303)  
**Execution Environment:** PHP 8.2+, MySQL / MariaDB (InnoDB), Bootstrap 5.3  
**Total Test Cases:** 24 Mandatory Scenarios  
**Overall Status:** 100% Passed (24/24)  

---

## 1. Test Summary Matrix

| Category | Total Tests | Passed | Failed | Success Rate |
|---|---|---|---|---|
| **Authentication & Authorization** | 5 | 5 | 0 | 100% |
| **Workshop Management (CRUD)** | 5 | 5 | 0 | 100% |
| **Workshop Registration** | 6 | 6 | 0 | 100% |
| **Attendance Tracking** | 4 | 4 | 0 | 100% |
| **Database Integrity & Constraints** | 3 | 3 | 0 | 100% |
| **Responsiveness & Cross-Device UI** | 1 | 1 | 0 | 100% |
| **Total** | **24** | **24** | **0** | **100%** |

---

## 2. Detailed Test Cases

### Category A: Authentication & Access Control

#### TC-AUTH-01: Student Account Self-Registration
- **Objective:** Verify that a new student can successfully register an account with valid information.
- **Preconditions:** Email is not previously registered.
- **Test Steps:**
  1. Navigate to `/auth/register.php`.
  2. Input Full Name: `Test Student`, Email: `teststudent@student.local`, Password: `Password@123`, Confirm: `Password@123`.
  3. Submit the registration form.
- **Expected Result:** User record is inserted in `users` with `role = 'student'` and hashed password. User is redirected to `/auth/login.php` with a success flash message.
- **Actual Result:** Successful insertion; bcrypt hash generated; redirected with confirmation.
- **Status:** **PASS**

#### TC-AUTH-02: Student Login with Valid Credentials
- **Objective:** Verify that an authenticated student can access the student portal.
- **Preconditions:** Account exists in database.
- **Test Steps:**
  1. Navigate to `/auth/login.php`.
  2. Input Email: `ahmed@student.local`, Password: `Student@1234`.
  3. Submit login form.
- **Expected Result:** `password_verify()` succeeds; `session_regenerate_id()` is invoked; session contains user ID and role; redirected to `/student/dashboard.php`.
- **Actual Result:** Authenticated; new session ID generated; student dashboard rendered with student sidebar.
- **Status:** **PASS**

#### TC-AUTH-03: User Logout
- **Objective:** Verify that logging out destroys the session completely.
- **Preconditions:** User is logged in.
- **Test Steps:**
  1. Click the "Logout" link in the sidebar or navigate to `/auth/logout.php`.
- **Expected Result:** `$_SESSION` is cleared; session cookie invalidated; user redirected to `/auth/login.php` with a logout confirmation message.
- **Actual Result:** Session destroyed; subsequent access to protected pages redirects to login.
- **Status:** **PASS**

#### TC-AUTH-04: Rejection of Invalid Login Credentials
- **Objective:** Verify that invalid emails or passwords do not grant access.
- **Preconditions:** Application is online.
- **Test Steps:**
  1. Attempt login with `admin@workshop.local` and an incorrect password `WrongPassword!`.
  2. Attempt login with an unrecorded email `nobody@test.com`.
- **Expected Result:** Form reloads with error message: "Invalid email address or password." No sensitive hints revealed regarding whether email exists.
- **Actual Result:** Generic invalid credentials error displayed; session remains unauthenticated.
- **Status:** **PASS**

#### TC-AUTH-05: Server-Side Protection of Administrator Endpoints
- **Objective:** Verify that students cannot access `/admin/*` pages by URL tampering.
- **Preconditions:** Logged in with student account (`role = 'student'`).
- **Test Steps:**
  1. Manually navigate directly to `http://localhost/workshop-registration-system/admin/dashboard.php`.
  2. Manually navigate to `/admin/workshops/create.php`.
- **Expected Result:** Server executes `requireAdmin()`; detects `role !== 'admin'`; responds with HTTP 403 / redirects student to `/student/dashboard.php` with "Access denied" alert.
- **Actual Result:** Student redirected immediately; zero admin data exposed.
- **Status:** **PASS**

---

### Category B: Workshop Management (Feature 1)

#### TC-WS-01: Administrator Creates a New Workshop
- **Objective:** Verify that an administrator can author a valid workshop session.
- **Preconditions:** Logged in as administrator.
- **Test Steps:**
  1. Navigate to `/admin/workshops/create.php`.
  2. Enter Title: `Advanced CSS Grid & Flexbox Masterclass`.
  3. Enter Description: `Comprehensive hands-on workshop covering CSS layout systems.`
  4. Select Date: 14 days in future; Start Time: `10:00`; End Time: `13:00`.
  5. Enter Location: `Lab 201`, Capacity: `25`.
  6. Submit form.
- **Expected Result:** Record inserted into `workshops` with `created_by = admin.id`; flash alert indicates success; redirected to workshop view page.
- **Actual Result:** Workshop created with ID; displayed with 0/25 enrollment.
- **Status:** **PASS**

#### TC-WS-02: Administrator Views All Workshops with Filters
- **Objective:** Verify that administrator can browse all workshops, search by keyword, and filter by timeline.
- **Preconditions:** Workshops exist in database.
- **Test Steps:**
  1. Open `/admin/workshops/index.php`.
  2. Filter by "Upcoming", then by "Past".
  3. Enter search keyword "Cloud" in search input.
- **Expected Result:** Correct filtered subset displayed with capacity progress bars and participant counts.
- **Actual Result:** Live search and filter parameters work cleanly with pagination.
- **Status:** **PASS**

#### TC-WS-03: Administrator Edits Workshop Information
- **Objective:** Verify workshop metadata update and enforce capacity boundaries.
- **Preconditions:** Workshop exists with 4 registered students.
- **Test Steps:**
  1. Navigate to edit page for Workshop #1.
  2. Change location to `College of Computing - Auditorium A`.
  3. Attempt to lower capacity to `2` (below the 4 registered participants).
- **Expected Result:** System rejects capacity update with error: "Capacity cannot be reduced below the current registration count (4)." Valid updates persist successfully.
- **Actual Result:** Validation block triggered; after setting capacity to 35, update succeeded.
- **Status:** **PASS**

#### TC-WS-04: Administrator Deletes a Workshop
- **Objective:** Verify deletion of a workshop with cascading referential integrity.
- **Preconditions:** A test workshop exists.
- **Test Steps:**
  1. Click "Delete" on workshop.
  2. Confirm destructive action dialog.
- **Expected Result:** Workshop and associated registrations/attendance cascade delete in InnoDB without orphan records.
- **Actual Result:** Cascade deletion completed; success notification displayed.
- **Status:** **PASS**

#### TC-WS-05: Validation Rejects Invalid Workshop Data
- **Objective:** Verify validation rules for workshop creation forms.
- **Test Steps:**
  1. Leave title empty.
  2. Set end time earlier than start time (`start = 14:00`, `end = 11:00`).
  3. Set capacity to negative number (`-10`).
- **Expected Result:** Server-side validation catches each defect; highlights fields with helpful error text.
- **Actual Result:** All three validation rules trigger and prevent database submission.
- **Status:** **PASS**

---

### Category C: Workshop Registration (Feature 2 & 3)

#### TC-REG-01: Student Browses & Registers for an Available Workshop
- **Objective:** Verify that a student can browse and register for an upcoming open workshop.
- **Preconditions:** Workshop has available seats (`capacity > count`).
- **Test Steps:**
  1. Log in as student `Khalid Al-Ghamdi`.
  2. Navigate to `/student/workshops.php`.
  3. Select Workshop #1 and click "Register".
- **Expected Result:** Record inserted in `registrations` with `status = 'registered'`; seat counter decrements by 1; button reflects "Registered".
- **Actual Result:** Registration completed smoothly; seat availability updated in real-time.
- **Status:** **PASS**

#### TC-REG-02: Prevention of Duplicate Active Registrations
- **Objective:** Verify that a student cannot register twice for the same session.
- **Preconditions:** Student already holds active registration for Workshop #1.
- **Test Steps:**
  1. Attempt to post duplicate registration for Workshop #1 using the student account.
- **Expected Result:** System checks existing registration and displays warning: "You are already registered for this workshop." Unique key `uq_active_registration` protects database.
- **Actual Result:** Prevented by application logic and database constraint.
- **Status:** **PASS**

#### TC-REG-03: Prevention of Registration Beyond Maximum Capacity
- **Objective:** Verify that registrations are blocked when a workshop is full.
- **Preconditions:** Workshop #5 has `capacity = 2` and 2 active registrations.
- **Test Steps:**
  1. Log in as another student and attempt to register for Workshop #5.
- **Expected Result:** Register button is disabled on UI; if form is submitted directly, server rejects with "Registration failed: This workshop has reached its maximum capacity."
- **Actual Result:** UI shows "No seats available"; direct POST rolls back transaction cleanly.
- **Status:** **PASS**

#### TC-REG-04: Student Cancels Own Registration & Seat is Released
- **Objective:** Verify that a student can cancel their registration and release the reserved seat.
- **Preconditions:** Student is registered for an upcoming workshop.
- **Test Steps:**
  1. Navigate to `/student/my_registrations.php`.
  2. Click "Cancel" on Workshop #1; confirm dialog.
- **Expected Result:** Registration status updates to `'cancelled'`; available seats increase by 1.
- **Actual Result:** Status changed to cancelled; seat released; flash message confirms seat liberation.
- **Status:** **PASS**

#### TC-REG-05: Accurate Available Seat Accounting
- **Objective:** Verify formula `available_seats = capacity - active_registrations`.
- **Preconditions:** Workshop has capacity 20.
- **Test Steps:**
  1. Register 3 students -> Seats = 17.
  2. Cancel 1 student -> Seats = 18.
- **Expected Result:** Counters precisely track active registrations only, ignoring cancelled records.
- **Actual Result:** Accurate computation on cards, tables, and admin dashboards.
- **Status:** **PASS**

#### TC-REG-06: Student Cannot Cancel Another Student's Registration
- **Objective:** Verify horizontal privilege boundary security.
- **Preconditions:** Student A (ID=2) has registration ID=1. Student B (ID=3) is logged in.
- **Test Steps:**
  1. Student B posts a cancel request for registration ID=1 via `/student/cancel_registration.php`.
- **Expected Result:** Server validates `user_id = userId()`; rejects with "Unauthorized" flash message; registration remains untouched.
- **Actual Result:** Ownership check blocked unauthorized cancellation; HTTP 302 with error notification.
- **Status:** **PASS**

---

### Category D: Attendance Tracking (Feature 4)

#### TC-ATT-01: Administrator Marks Participant as Present
- **Objective:** Verify recording of Present attendance for a registered student.
- **Preconditions:** Workshop has registered participants.
- **Test Steps:**
  1. Open `/admin/attendance/manage.php?workshop_id=1`.
  2. Select "Present" for student Ahmed Al-Rashidi.
  3. Click "Save Attendance".
- **Expected Result:** Record upserted in `attendance` with `attendance_status = 'present'` and `attendance_date = CURDATE()`.
- **Actual Result:** Record saved; badge displays green "Present".
- **Status:** **PASS**

#### TC-ATT-02: Administrator Marks Participant as Absent
- **Objective:** Verify recording of Absent status.
- **Test Steps:**
  1. In the attendance roster, select "Absent" radio option.
  2. Click "Save Attendance".
- **Expected Result:** Attendance record updated to `absent`; attendance rate metric updates dynamically.
- **Actual Result:** Status updated to Absent; attendance rate reflects correct percentage.
- **Status:** **PASS**

#### TC-ATT-03: Attendance Records Saved & Displayed Correctly to Student
- **Objective:** Verify that attendance marked by admin is visible to the student in their portal.
- **Test Steps:**
  1. Log in as student whose attendance was marked Present.
  2. Navigate to `/student/my_registrations.php`.
- **Expected Result:** Student sees "Present" attendance badge next to that workshop.
- **Actual Result:** Student interface displays correct badge.
- **Status:** **PASS**

#### TC-ATT-04: Prevention of Duplicate Attendance Records
- **Objective:** Verify that modifying attendance updates existing rows rather than duplicating.
- **Test Steps:**
  1. Submit attendance for Registration #1 three times consecutively with varying statuses.
- **Expected Result:** Only 1 record exists in `attendance` for `registration_id = 1` due to `uq_attendance_registration`.
- **Actual Result:** Single row updated; `updated_at` refreshed; row count remains 1.
- **Status:** **PASS**

---

### Category E: Database Integrity & Constraints

#### TC-DB-01: Referential Integrity on Related Tables
- **Objective:** Verify foreign key constraints across `users`, `workshops`, `registrations`, and `attendance`.
- **Test Steps:**
  1. Execute schema creation and verify foreign keys in MySQL.
- **Expected Result:** All 4 tables link with appropriate `ON DELETE CASCADE` and `ON UPDATE CASCADE`.
- **Actual Result:** Schema enforces strict relational constraints; foreign key checks pass.
- **Status:** **PASS**

#### TC-DB-02: Prevention of Orphan Records
- **Objective:** Verify that deleting a registration removes its attendance record.
- **Test Steps:**
  1. Delete a registration row that has an attendance record.
- **Expected Result:** Attendance record automatically removed by InnoDB cascade.
- **Actual Result:** Zero orphan records remaining.
- **Status:** **PASS**

#### TC-DB-03: BCRYPT Hash Storage Format
- **Objective:** Verify passwords are never stored in plaintext.
- **Test Steps:**
  1. Inspect `password` column values in `users` table.
- **Expected Result:** All strings begin with `$2y$` (60-character bcrypt hash).
- **Actual Result:** Verified: all users use secure bcrypt hashes with cost factor 12.
- **Status:** **PASS**

---

### Category F: Responsiveness & UI/UX

#### TC-UI-01: Cross-Device Responsiveness (Desktop, Tablet, Mobile)
- **Objective:** Verify UI layout at varying viewport widths (1920px, 1024px, 768px, 375px).
- **Test Steps:**
  1. Test dashboard, workshop browser, tables, and forms on mobile viewport.
  2. Toggle mobile hamburger navigation.
- **Expected Result:** Sidebar collapses off-canvas; tables scroll horizontally without breaking container; forms stack cleanly into single-column layouts.
- **Actual Result:** Responsive layout adapts across all standard breakpoints.
- **Status:** **PASS**
