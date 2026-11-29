# Web Server Deployment & Configuration Guide
## Workshop Registration System
**Course:** Advanced Web Technology (CIT1303) – Final Project  
**Target Environments:** XAMPP (Local Development) & cPanel / LAMP Shared Web Hosting  

---

## 1. System Prerequisites

Before installation, ensure your target hosting environment satisfies the following baseline specifications:

| Component | Minimum Version | Recommended Version | Notes |
|---|---|---|---|
| **PHP** | 8.0.0 | 8.2+ | Requires PDO, pdo_mysql, session, mbstring, openssl |
| **MySQL / MariaDB** | MySQL 5.7 / MariaDB 10.4 | MySQL 8.0+ / MariaDB 10.6+ | InnoDB storage engine enabled |
| **Web Server** | Apache 2.4+ | Apache 2.4+ | `mod_rewrite` enabled for `.htaccess` rules |
| **Browser** | Modern Evergreen | Chrome, Firefox, Edge, Safari | JavaScript enabled for interactive validation |

---

## 2. Local Installation Guide (XAMPP on Windows/macOS/Linux)

### Step 1: Copy Application to Web Root
1. Download or copy the project folder `workshop-registration-system` into your XAMPP web root directory:
   - **Windows:** `C:\xampp\htdocs\workshop-registration-system`
   - **macOS:** `/Applications/XAMPP/htdocs/workshop-registration-system`
   - **Linux:** `/opt/lampp/htdocs/workshop-registration-system`

### Step 2: Start Apache and MySQL Services
1. Launch the **XAMPP Control Panel**.
2. Start both the **Apache** and **MySQL** modules until both display green status indicators.

### Step 3: Import the Relational Database Schema
#### Option A: Via phpMyAdmin (Graphical Interface)
1. Open your web browser and navigate to `http://localhost/phpmyadmin`.
2. Click **Databases** on the top menu.
3. Enter Database name: `workshop_registration_system` with Collation `utf8mb4_unicode_ci` and click **Create**.
4. Select the newly created database `workshop_registration_system` from the left sidebar.
5. Click the **Import** tab on the top menu.
6. Click **Choose File** and select:  
   `C:\xampp\htdocs\workshop-registration-system\database\workshop_registration_system.sql`
7. Scroll down and click **Import**. Verify that tables (`users`, `workshops`, `registrations`, `attendance`) and seed records are created successfully.

#### Option B: Via Command Line (Terminal / PowerShell)
```powershell
# Open terminal and run:
cd C:\xampp\mysql\bin
.\mysql.exe -u root -p -e "CREATE DATABASE IF NOT EXISTS workshop_registration_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
.\mysql.exe -u root -p workshop_registration_system < "C:\xampp\htdocs\workshop-registration-system\database\workshop_registration_system.sql"
```

### Step 4: Verify Application Configuration
Open `config/database.php` in a code editor and verify database credentials:
```php
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'workshop_registration_system');
define('DB_USER',    'root');
define('DB_PASS',    '');            // Default XAMPP password is empty
define('DB_CHARSET', 'utf8mb4');
```

Open `config/app.php` and verify the base URL:
```php
define('BASE_URL', 'http://localhost/workshop-registration-system');
define('APP_ENV',  'development'); // Switch to 'production' on live hosts
```

### Step 5: Launch the Application
Open your browser and navigate to:  
👉 **`http://localhost/workshop-registration-system`**

The platform will automatically route you to the secure login screen.

---

## 3. Remote Web Host / cPanel Deployment Guide

To satisfy requirement 8 of the assignment ("The application must be uploaded into a web host of your choice"):

### Step 1: Create Database on Hosting Account
1. Log in to your hosting account's **cPanel** (e.g. InfinityFree, Hostinger, 000webhost, Bluehost).
2. Navigate to **MySQL Databases** or **MySQL Database Wizard**.
3. Create a new database (e.g., `u123456_workshops`).
4. Create a database user with a strong password (e.g., `u123456_admin`).
5. Assign the user to the database and grant **ALL PRIVILEGES**.

### Step 2: Import Database Schema via phpMyAdmin
1. In cPanel, click **phpMyAdmin**.
2. Select your newly created database.
3. Click the **Import** tab.
4. Upload `workshop_registration_system.sql` and execute the import.

### Step 3: Upload Files via File Manager or FTP
1. Open cPanel **File Manager** and navigate to your domain's web root: `public_html/` (or a subdirectory like `public_html/workshops/`).
2. Upload the project files or ZIP archive and extract it.

### Step 4: Update Production Configurations
Edit `config/database.php` on the server:
```php
define('DB_HOST',    'localhost'); // Or host provided by your web host
define('DB_PORT',    '3306');
define('DB_NAME',    'u123456_workshops');
define('DB_USER',    'u123456_admin');
define('DB_PASS',    'YourStrongDbPasswordHere');
define('DB_CHARSET', 'utf8mb4');
```

Edit `config/app.php` on the server:
```php
// Use your actual domain or subdomain URL (with HTTPS if SSL is enabled):
define('BASE_URL', 'https://yourdomain.com/workshops');
define('APP_ENV',  'production'); // Suppresses raw errors to users
```

### Step 5: Set Recommended File Permissions
In cPanel File Manager:
- Standard Directories: `755` (`drwxr-xr-x`)
- Standard PHP / CSS / JS Files: `644` (`-rw-r--r--`)
- `.htaccess`: `644`

---

## 4. Default Demonstration Credentials

The seed data provides pre-configured accounts with tested bcrypt passwords ready for the presentation:

| Role | Name | Email Address | Password | Access Area |
|---|---|---|---|---|
| **Administrator** | System Administrator | `admin@workshop.local` | `Admin@1234` | Full Admin Dashboard & All Management Modules |
| **Student 1** | Ahmed Al-Rashidi | `ahmed@student.local` | `Student@1234` | Student Portal (Registered in Workshops 1, 2, 5, 6) |
| **Student 2** | Sara Al-Zahrani | `sara@student.local` | `Student@1234` | Student Portal (Registered in Workshops 1, 3, 5, 6; Cancelled in W2) |
| **Student 3** | Mohammed Al-Otaibi | `moh@student.local` | `Student@1234` | Student Portal (Registered in Workshops 1, 2, 6) |
| **Student 4** | Noura Al-Shehri | `noura@student.local` | `Student@1234` | Student Portal (Registered in Workshops 1, 3, 6) |
| **Student 5** | Khalid Al-Ghamdi | `khalid@student.local` | `Student@1234` | Student Portal (Registered in Workshops 2, 3; Clean slate for new testing) |

---

## 5. Troubleshooting & FAQ

### Issue: "Unable to connect to the database. Please try again later."
- **Cause:** MySQL service is inactive or credentials in `config/database.php` do not match.
- **Solution:** Verify that MySQL is running in XAMPP or cPanel and verify DB_NAME, DB_USER, and DB_PASS.

### Issue: Stylesheet or JavaScript not loading (Broken Layout)
- **Cause:** `BASE_URL` in `config/app.php` does not match the exact URL path in your browser.
- **Solution:** Verify `BASE_URL`. If accessing at `http://localhost/workshop-registration-system/`, ensure `BASE_URL` is set to `'http://localhost/workshop-registration-system'` without trailing slash.

### Issue: 404 Not Found when clicking links
- **Cause:** Apache `mod_rewrite` is disabled.
- **Solution:** Open `httpd.conf` in XAMPP Apache, ensure `LoadModule rewrite_module modules/mod_rewrite.so` is uncommented, and `AllowOverride All` is set for your directory.

### Issue: "Invalid or missing CSRF token"
- **Cause:** Form submission after session expiration or cookie blocking.
- **Solution:** Reload the form page to generate a fresh token; ensure browser accepts session cookies.
