<?php
// includes/student_sidebar.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentFile = basename($_SERVER['PHP_SELF']);
function studentNavActive(string $file): string {
    global $currentFile;
    return $currentFile === $file ? 'active' : '';
}
?>
<!-- Student Sidebar -->
<nav id="studentSidebar" class="sidebar sidebar-student">
  <div class="sidebar-brand">
    <a href="<?= BASE_URL ?>/student/dashboard.php" class="d-flex align-items-center gap-2 text-decoration-none">
      <div class="brand-icon brand-icon-student">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <div class="brand-text">
        <span class="brand-name">WorkshopMS</span>
        <span class="brand-role">Student Portal</span>
      </div>
    </a>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar">
      <?= strtoupper(substr(userName(), 0, 1)) ?>
    </div>
    <div class="user-info">
      <span class="user-name"><?= e(userName()) ?></span>
      <span class="user-role-label">Student</span>
    </div>
  </div>

  <div class="sidebar-nav">
    <div class="nav-section-label">Menu</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link <?= studentNavActive('dashboard.php') ?>" href="<?= BASE_URL ?>/student/dashboard.php">
          <i class="bi bi-grid-1x2-fill"></i>
          <span>Dashboard</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= studentNavActive('workshops.php') ?>" href="<?= BASE_URL ?>/student/workshops.php">
          <i class="bi bi-calendar-event-fill"></i>
          <span>Browse Workshops</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= studentNavActive('my_registrations.php') ?>" href="<?= BASE_URL ?>/student/my_registrations.php">
          <i class="bi bi-journal-bookmark-fill"></i>
          <span>My Registrations</span>
        </a>
      </li>
    </ul>

    <div class="nav-section-label">Account</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link <?= studentNavActive('profile.php') ?>" href="<?= BASE_URL ?>/student/profile.php">
          <i class="bi bi-person-fill"></i>
          <span>My Profile</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-danger" href="<?= BASE_URL ?>/auth/logout.php">
          <i class="bi bi-box-arrow-right"></i>
          <span>Logout</span>
        </a>
      </li>
    </ul>
  </div>
</nav>
