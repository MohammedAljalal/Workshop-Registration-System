<?php
// includes/admin_sidebar.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

function adminNavActive(string $segment): string {
    global $currentFile, $currentDir;
    return ($currentDir === $segment || ($segment === 'dashboard' && $currentFile === 'dashboard.php')) ? 'active' : '';
}
function adminFileActive(string $file): string {
    global $currentFile;
    return $currentFile === $file ? 'active' : '';
}
?>
<!-- Admin Sidebar -->
<nav id="adminSidebar" class="sidebar">
  <div class="sidebar-brand">
    <a href="<?= BASE_URL ?>/admin/dashboard.php" class="d-flex align-items-center gap-2 text-decoration-none">
      <div class="brand-icon">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <div class="brand-text">
        <span class="brand-name">WorkshopMS</span>
        <span class="brand-role">Admin Panel</span>
      </div>
    </a>
  </div>

  <div class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link <?= adminFileActive('dashboard.php') ?>" href="<?= BASE_URL ?>/admin/dashboard.php">
          <i class="bi bi-grid-1x2-fill"></i>
          <span>Dashboard</span>
        </a>
      </li>
    </ul>

    <div class="nav-section-label">Management</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link <?= adminNavActive('workshops') ?>" href="<?= BASE_URL ?>/admin/workshops/index.php">
          <i class="bi bi-calendar-event-fill"></i>
          <span>Workshops</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= adminNavActive('registrations') ?>" href="<?= BASE_URL ?>/admin/registrations/index.php">
          <i class="bi bi-person-check-fill"></i>
          <span>Registrations</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= adminNavActive('attendance') ?>" href="<?= BASE_URL ?>/admin/attendance/index.php">
          <i class="bi bi-clipboard-check-fill"></i>
          <span>Attendance</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= adminNavActive('students') ?>" href="<?= BASE_URL ?>/admin/students/index.php">
          <i class="bi bi-people-fill"></i>
          <span>Students</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= adminNavActive('activity_logs') ?>" href="<?= BASE_URL ?>/admin/activity_logs/index.php">
          <i class="bi bi-shield-check"></i>
          <span>Activity Logs</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= adminNavActive('notifications') ?>" href="<?= BASE_URL ?>/admin/notifications/index.php">
          <i class="bi bi-envelope-paper"></i>
          <span>Email Logs</span>
        </a>
      </li>
    </ul>

    <div class="nav-section-label">Account</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link text-danger" href="<?= BASE_URL ?>/auth/logout.php">
          <i class="bi bi-box-arrow-right"></i>
          <span>Logout</span>
        </a>
      </li>
    </ul>
  </div>
</nav>
