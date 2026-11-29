# Relational Database Design Specification
## Workshop Registration System
**Course:** Advanced Web Technology (CIT1303)  
**Database Name:** `workshop_registration_system`  
**Storage Engine:** MySQL InnoDB  
**Default Collation:** `utf8mb4_unicode_ci`  

---

## 1. Database Architecture & Rationale

The database is designed according to Third Normal Form (3NF) principles to eliminate data redundancy, enforce referential integrity, and maintain atomic transaction consistency during concurrent workshop registrations.

### 1.1 Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ workshops : "creates (1:N)"
    users ||--o{ registrations : "submits (1:N)"
    workshops ||--o{ registrations : "receives (1:N)"
    registrations ||--o| attendance : "tracks (1:1)"

    users {
        int_unsigned id PK "Auto Increment"
        varchar_150 full_name "Student / Admin Full Name"
        varchar_200 email UK "Unique Email Address"
        varchar_255 password "BCRYPT Hashed Password"
        enum role "admin, student"
        datetime created_at "Registration Timestamp"
        datetime updated_at "Auto-updated Timestamp"
    }

    workshops {
        int_unsigned id PK "Auto Increment"
        varchar_200 title "Workshop Title"
        text description "Detailed Curriculum"
        date workshop_date "Scheduled Date"
        time start_time "Start Time"
        time end_time "Conclusion Time"
        varchar_200 location "Venue / Room"
        smallint_unsigned capacity "Max Seats (> 0)"
        int_unsigned created_by FK "References users(id)"
        datetime created_at "Creation Timestamp"
        datetime updated_at "Auto-updated Timestamp"
    }

    registrations {
        int_unsigned id PK "Auto Increment"
        int_unsigned user_id FK "References users(id)"
        int_unsigned workshop_id FK "References workshops(id)"
        enum status "registered, cancelled"
        datetime registered_at "Registration Timestamp"
        datetime updated_at "Auto-updated Timestamp"
    }

    attendance {
        int_unsigned id PK "Auto Increment"
        int_unsigned registration_id FK_UK "References registrations(id)"
        enum attendance_status "present, absent, not_marked"
        date attendance_date "Date Marked"
        datetime updated_at "Auto-updated Timestamp"
    }
```

---

## 2. Comprehensive Data Dictionary

### 2.1 Table: `users`
Stores credentials, persona roles, and profile information for all system users.

| Column | Type | Nullable | Default | Keys / Attributes | Description |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | No | None | `PRIMARY KEY`, Auto Increment | Unique internal identifier for the user. |
| `full_name` | `VARCHAR(150)` | No | None | None | Student or Administrator's full name. |
| `email` | `VARCHAR(200)` | No | None | `UNIQUE KEY` (`uq_users_email`) | Unique email address used for system login. |
| `password` | `VARCHAR(255)` | No | None | None | Secure `password_hash()` BCRYPT string (cost=12). |
| `role` | `ENUM('admin','student')` | No | `'student'` | `KEY` (`idx_users_role`) | Role-based authorization identifier. |
| `created_at` | `DATETIME` | No | `CURRENT_TIMESTAMP` | None | Account creation timestamp. |
| `updated_at` | `DATETIME` | No | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | None | Timestamp of last profile/password modification. |

---

### 2.2 Table: `workshops`
Stores instructional workshop metadata, scheduling slots, locations, and seating caps.

| Column | Type | Nullable | Default | Keys / Attributes | Description |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | No | None | `PRIMARY KEY`, Auto Increment | Unique workshop identifier. |
| `title` | `VARCHAR(200)` | No | None | None | Descriptive title of the workshop session. |
| `description` | `TEXT` | No | None | None | Detailed workshop synopsis and learning goals. |
| `workshop_date` | `DATE` | No | None | `KEY` (`idx_workshops_date`) | Scheduled date of the workshop. |
| `start_time` | `TIME` | No | None | None | Daily session start time. |
| `end_time` | `TIME` | No | None | None | Daily session conclusion time (`end > start`). |
| `location` | `VARCHAR(200)` | No | None | None | Physical campus hall or virtual conference URL. |
| `capacity` | `SMALLINT UNSIGNED`| No | None | None | Maximum permitted registered students (`> 0`). |
| `created_by` | `INT UNSIGNED` | No | None | `KEY`, `FOREIGN KEY` | Administrator who authored the workshop. |
| `created_at` | `DATETIME` | No | `CURRENT_TIMESTAMP` | None | Workshop authoring timestamp. |
| `updated_at` | `DATETIME` | No | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | None | Timestamp of last metadata edit. |

**Foreign Key Constraints:**
- `fk_workshops_created_by`: `FOREIGN KEY (created_by) REFERENCES users(id) ON UPDATE CASCADE`

---

### 2.3 Table: `registrations`
Maintains the student enrollment ledger and tracks seat reservations and cancellations.

| Column | Type | Nullable | Default | Keys / Attributes | Description |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | No | None | `PRIMARY KEY`, Auto Increment | Unique registration record identifier. |
| `user_id` | `INT UNSIGNED` | No | None | `KEY`, `FOREIGN KEY` | Reference to the registered student in `users`. |
| `workshop_id` | `INT UNSIGNED` | No | None | `KEY`, `FOREIGN KEY` | Reference to the workshop in `workshops`. |
| `status` | `ENUM('registered','cancelled')` | No | `'registered'` | `KEY` (`idx_registrations_status`) | Current state of this registration. |
| `registered_at`| `DATETIME` | No | `CURRENT_TIMESTAMP` | None | Initial timestamp of reservation submission. |
| `updated_at` | `DATETIME` | No | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | None | Timestamp of cancellation or reactivation. |

**Unique Constraints & Composite Indexes:**
- `uq_active_registration`: `UNIQUE KEY (user_id, workshop_id, status)` prevents any student from having multiple identical active registrations for the same workshop simultaneously.

**Foreign Key Constraints:**
- `fk_registrations_user`: `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE`
- `fk_registrations_workshop`: `FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE ON UPDATE CASCADE`

---

### 2.4 Table: `attendance`
Stores the attendance status of actively registered students.

| Column | Type | Nullable | Default | Keys / Attributes | Description |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | No | None | `PRIMARY KEY`, Auto Increment | Unique attendance record identifier. |
| `registration_id`| `INT UNSIGNED`| No | None | `UNIQUE KEY`, `FOREIGN KEY` | Reference to the student's registration record. |
| `attendance_status`| `ENUM('present','absent','not_marked')` | No | `'not_marked'` | `KEY` (`idx_attendance_status`) | Recorded physical attendance status. |
| `attendance_date` | `DATE` | Yes | `NULL` | None | Date attendance was officially taken. |
| `updated_at` | `DATETIME` | No | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | None | Timestamp of last status change. |

**Unique Constraints & Indexes:**
- `uq_attendance_registration`: `UNIQUE KEY (registration_id)` strictly enforces that each registration has at most one attendance record, preventing duplicate records.

**Foreign Key Constraints:**
- `fk_attendance_registration`: `FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE ON UPDATE CASCADE`

---

## 3. Concurrency Control & Seating Integrity

To prevent race conditions where concurrent student submissions exceed workshop capacity:
1. Operations are wrapped in database transactions (`$db->beginTransaction()`).
2. An exclusive row lock is acquired during seat evaluation:
   ```sql
   SELECT COUNT(*) FROM registrations WHERE workshop_id = :ws_id AND status = 'registered' FOR UPDATE;
   ```
3. If `currentCount >= capacity`, the transaction rolls back immediately and rejects the registration.
4. If seats remain, the insert or update executes, and the transaction commits (`$db->commit()`).

---

## 4. Normalization Analysis (3NF Compliance)

1. **First Normal Form (1NF):** Every column contains atomic values; no repeating groups; all tables have defined primary keys.
2. **Second Normal Form (2NF):** Every non-key attribute is fully functionally dependent on the entire primary key.
3. **Third Normal Form (3NF):** No transitive dependencies exist. For example, student details (name, email) are not stored in the `registrations` table; instead, a foreign key `user_id` relates to `users`. Similarly, `capacity` is stored only in `workshops`.
