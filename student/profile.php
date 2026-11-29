<?php
// student/profile.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireStudent();

$db  = getDB();
$uid = userId();

$stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch();

$errors   = [];
$formData = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $formData = [
        'full_name'        => trim($_POST['full_name']        ?? ''),
        'current_password' => $_POST['current_password']      ?? '',
        'new_password'     => $_POST['new_password']          ?? '',
        'confirm_password' => $_POST['confirm_password']      ?? '',
    ];

    $errors = validateProfileForm($formData);

    if (empty($errors)) {
        // If changing password, verify current password
        if (!empty($formData['new_password'])) {
            if (!password_verify($formData['current_password'], $user['password'])) {
                $errors[] = 'Current password is incorrect.';
            }
        }
    }

    if (empty($errors)) {
        if (!empty($formData['new_password'])) {
            $newHash = password_hash($formData['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare('UPDATE users SET full_name = ?, password = ? WHERE id = ?')
               ->execute([$formData['full_name'], $newHash, $uid]);
        } else {
            $db->prepare('UPDATE users SET full_name = ? WHERE id = ?')
               ->execute([$formData['full_name'], $uid]);
        }

        // Update session
        $_SESSION['full_name'] = $formData['full_name'];

        setFlash('success', 'Profile updated successfully.');
        redirect(BASE_URL . '/student/profile.php');
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">My Profile</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <h1>My Profile</h1>
          <p class="lead">Manage your account information.</p>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2 align-items-start mb-3">
          <i class="bi bi-x-circle-fill mt-1"></i>
          <div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-lg-4">
          <!-- Profile Card -->
          <div class="card mb-3 text-center">
            <div class="card-body py-4">
              <div class="mb-3" style="width:72px;height:72px;border-radius:50%;background:var(--color-primary);
                   color:#fff;font-size:1.75rem;font-weight:700;display:flex;align-items:center;
                   justify-content:center;margin:0 auto;">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
              </div>
              <h5 class="mb-1" style="font-size:1rem;font-weight:700;"><?= e($user['full_name']) ?></h5>
              <p class="text-muted-sm mb-2"><?= e($user['email']) ?></p>
              <span class="badge" style="background:var(--color-secondary-light);color:var(--color-secondary);font-size:.72rem;">Student</span>
              <div class="mt-3 text-muted-sm">
                Member since <?= formatDate($user['created_at']) ?>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="card">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-person-gear me-2"></i>Edit Profile</h5>
            </div>
            <div class="card-body">
              <form method="POST" action="" class="needs-validation" novalidate>
                <?= csrfField() ?>

                <div class="mb-3">
                  <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                  <input type="text" id="full_name" name="full_name" class="form-control"
                         value="<?= e($formData['full_name']) ?>" required minlength="3">
                </div>

                <div class="mb-3">
                  <label class="form-label">Email Address</label>
                  <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                  <div class="form-text">Email cannot be changed.</div>
                </div>

                <hr class="my-4">
                <h6 class="mb-3" style="font-size:.88rem;font-weight:600;">Change Password <span class="text-muted-sm fw-normal">(optional)</span></h6>

                <div class="mb-3">
                  <label for="current_password" class="form-label">Current Password</label>
                  <input type="password" id="current_password" name="current_password" class="form-control"
                         placeholder="Enter current password">
                </div>

                <div class="row g-3 mb-4">
                  <div class="col-sm-6">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control"
                           placeholder="Minimum 8 characters">
                  </div>
                  <div class="col-sm-6">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                           placeholder="Repeat new password">
                  </div>
                </div>

                <button type="submit" class="btn btn-primary">
                  <i class="bi bi-save me-1"></i>Save Changes
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/validation.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
