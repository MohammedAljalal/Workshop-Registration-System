<?php
// verify_certificate.php – Public certificate verification portal
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$code = trim($_GET['code'] ?? '');
$cert = null;

if ($code !== '') {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT c.certificate_code, c.issued_at,
                u.full_name AS student_name,
                w.title AS workshop_title, w.workshop_date, w.location,
                a.attendance_status
         FROM certificates c
         JOIN registrations r ON r.id = c.registration_id
         JOIN users u ON u.id = r.user_id
         JOIN workshops w ON w.id = r.workshop_id
         JOIN attendance a ON a.registration_id = r.id
         WHERE c.certificate_code = ? AND a.attendance_status = 'present'
         LIMIT 1"
    );
    $stmt->execute([$code]);
    $cert = $stmt->fetch();
}

$pageTitle = 'Certificate Verification';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> – <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body style="background:#f4f5f7;">

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">
      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/" class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark">
          <div class="brand-icon" style="width:40px;height:40px;background:#1a2f4e;color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;">
            <i class="bi bi-mortarboard-fill"></i>
          </div>
          <span class="fs-5 fw-bold"><?= APP_NAME ?></span>
        </a>
      </div>

      <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3 text-center">
          <h5 class="mb-0 fw-bold"><i class="bi bi-shield-check text-success me-2"></i>Official Certificate Verification</h5>
        </div>
        <div class="card-body p-4">
          <?php if (!$code): ?>
            <form method="GET" action="" class="mb-3">
              <label for="code" class="form-label fw-semibold">Enter Certificate Verification Code:</label>
              <div class="input-group">
                <input type="text" name="code" id="code" class="form-control" placeholder="e.g. CERT-2026-W6-U2-A89F" required>
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Verify</button>
              </div>
            </form>
          <?php elseif ($cert): ?>
            <div class="text-center mb-4">
              <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle mb-2" style="width:64px;height:64px;">
                <i class="bi bi-check-lg fs-1"></i>
              </div>
              <h4 class="text-success fw-bold mb-1">Authentic Certificate Verified</h4>
              <p class="text-muted-sm">This certificate was officially issued by the University Workshop Registration System.</p>
            </div>

            <div class="table-responsive">
              <table class="table table-bordered mb-0">
                <tbody>
                  <tr>
                    <th class="bg-light" style="width:35%;">Certificate ID</th>
                    <td><code class="fw-bold fs-6"><?= e($cert['certificate_code']) ?></code></td>
                  </tr>
                  <tr>
                    <th class="bg-light">Participant Name</th>
                    <td class="fw-semibold text-primary"><?= e($cert['student_name']) ?></td>
                  </tr>
                  <tr>
                    <th class="bg-light">Workshop Title</th>
                    <td><?= e($cert['workshop_title']) ?></td>
                  </tr>
                  <tr>
                    <th class="bg-light">Completion Date</th>
                    <td><?= formatDate($cert['workshop_date']) ?></td>
                  </tr>
                  <tr>
                    <th class="bg-light">Location / Venue</th>
                    <td><?= e($cert['location']) ?></td>
                  </tr>
                  <tr>
                    <th class="bg-light">Issued Date</th>
                    <td><?= formatDateTime($cert['issued_at']) ?></td>
                  </tr>
                  <tr>
                    <th class="bg-light">Attendance Status</th>
                    <td><span class="badge bg-success">Verified Present</span></td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="text-center mt-4">
              <a href="<?= BASE_URL ?>/verify_certificate.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-repeat me-1"></i>Verify Another Certificate
              </a>
            </div>
          <?php else: ?>
            <div class="text-center py-4">
              <div class="d-inline-flex align-items-center justify-content-center bg-danger text-white rounded-circle mb-3" style="width:64px;height:64px;">
                <i class="bi bi-x-lg fs-1"></i>
              </div>
              <h5 class="text-danger fw-bold">Certificate Not Found</h5>
              <p class="text-muted mb-4">The code <code><?= e($code) ?></code> does not match any verified certificate record.</p>
              <a href="<?= BASE_URL ?>/verify_certificate.php" class="btn btn-primary">Try Again</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
