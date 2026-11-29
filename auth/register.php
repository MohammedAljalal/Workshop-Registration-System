<?php
// auth/register.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash_messages.php';

startSession();
redirectIfLoggedIn();

$errors    = [];
$formData  = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $formData = [
        'full_name'        => trim($_POST['full_name']        ?? ''),
        'email'            => trim($_POST['email']            ?? ''),
        'password'         => $_POST['password']              ?? '',
        'confirm_password' => $_POST['confirm_password']      ?? '',
    ];

    $errors = validateRegistrationForm($formData);

    if (empty($errors)) {
        $db = getDB();

        // Check email uniqueness
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$formData['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email address already exists.';
        }
    }

    if (empty($errors)) {
        $db = getDB();
        $hashed = password_hash($formData['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $db->prepare(
            'INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$formData['full_name'], $formData['email'], $hashed, 'student']);

        setFlash('success', 'Account created successfully! Please log in.');
        redirect(BASE_URL . '/auth/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account – <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="auth-page">
  <div class="auth-card" style="max-width:480px;">
    <div class="auth-card-header">
      <div class="auth-logo-icon">
        <i class="bi bi-person-plus-fill"></i>
      </div>
      <h2>Create Account</h2>
      <p>Register as a student to browse and join workshops</p>
    </div>

    <div class="auth-card-body">
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2 align-items-start" role="alert">
          <i class="bi bi-x-circle-fill mt-1"></i>
          <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="needs-validation" novalidate>
        <?= csrfField() ?>

        <div class="mb-3">
          <label for="full_name" class="form-label">Full Name</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" id="full_name" name="full_name" class="form-control"
                   value="<?= e($formData['full_name']) ?>" placeholder="Your full name" required minlength="3" autofocus>
          </div>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label">Email Address</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= e($formData['email']) ?>" placeholder="you@example.com" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" id="password" name="password" class="form-control"
                   placeholder="Minimum 8 characters" required minlength="8">
            <button class="btn btn-outline-secondary" type="button" id="togglePw">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <span id="passwordStrength" class="form-text"></span>
        </div>

        <div class="mb-4">
          <label for="confirm_password" class="form-label">Confirm Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                   placeholder="Repeat your password" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
          <i class="bi bi-person-plus me-2"></i>Create Account
        </button>
      </form>

      <hr class="my-3">

      <p class="text-center text-muted-sm mb-0">
        Already have an account?
        <a href="<?= BASE_URL ?>/auth/login.php" class="fw-semibold">Sign in</a>
      </p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/validation.js"></script>
<script>
  document.getElementById('togglePw').addEventListener('click', function () {
    const pw   = document.getElementById('password');
    const icon = this.querySelector('i');
    if (pw.type === 'password') { pw.type = 'text'; icon.className = 'bi bi-eye-slash'; }
    else                        { pw.type = 'password'; icon.className = 'bi bi-eye'; }
  });
</script>
</body>
</html>
