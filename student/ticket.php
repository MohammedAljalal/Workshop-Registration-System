<?php
// Workshop admission pass and QR code
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

$regId = (int)($_GET['id'] ?? 0);
if ($regId < 1) {
    redirect(BASE_URL . '/student/my_registrations.php');
}

$db  = getDB();
$uid = userId();

$stmt = $db->prepare(
    "SELECT r.id AS reg_id, r.status, r.registered_at,
            u.full_name AS student_name, u.email,
            w.id AS workshop_id, w.title AS workshop_title, w.workshop_date, w.start_time, w.end_time, w.location
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN workshops w ON w.id = r.workshop_id
     WHERE r.id = ? AND r.user_id = ?
     LIMIT 1"
);
$stmt->execute([$regId, $uid]);
$ticket = $stmt->fetch();

if (!$ticket || $ticket['status'] !== 'registered') {
    setFlash('error', 'Admission pass unavailable: Active registration required.');
    redirect(BASE_URL . '/student/my_registrations.php');
}

$ticketCode = 'REG-' . $ticket['reg_id'];
$qrCodeUrl  = "https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=" . urlencode($ticketCode);

$pageTitle = 'Admission Ticket – ' . $ticket['workshop_title'];
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Digital Admission Ticket</div>
    </div>

    <div class="page-body">
      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/student/my_registrations.php">My Registrations</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Admission Ticket</span>
          </div>
          <h1>Digital Entry Pass</h1>
          <p class="lead">Present this QR ticket at the workshop entrance for fast attendance check-in.</p>
        </div>
        <a href="<?= BASE_URL ?>/student/my_registrations.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i>Back
        </a>
      </div>

      <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
          <div class="card shadow-sm border-0 overflow-hidden">
            <div class="card-header bg-primary text-white text-center py-3">
              <i class="bi bi-ticket-perforated-fill fs-3 mb-1 d-block"></i>
              <h5 class="mb-0 fw-bold">Workshop Admission Pass</h5>
              <span class="badge bg-light text-primary mt-1">Confirmed Registration</span>
            </div>
            <div class="card-body p-4 text-center">
              <h5 class="fw-bold text-dark mb-1"><?= e($ticket['workshop_title']) ?></h5>
              <p class="text-muted-sm mb-3">
                <i class="bi bi-geo-alt me-1"></i><?= e($ticket['location']) ?>
              </p>

              <div class="p-3 bg-light rounded-3 my-3">
                <div class="row g-2 text-start">
                  <div class="col-6">
                    <span class="text-muted-sm d-block">Attendee:</span>
                    <strong class="text-dark"><?= e($ticket['student_name']) ?></strong>
                  </div>
                  <div class="col-6">
                    <span class="text-muted-sm d-block">Pass ID:</span>
                    <strong class="text-primary font-monospace"><?= e($ticketCode) ?></strong>
                  </div>
                  <div class="col-6 mt-2">
                    <span class="text-muted-sm d-block">Date:</span>
                    <strong><?= formatDate($ticket['workshop_date']) ?></strong>
                  </div>
                  <div class="col-6 mt-2">
                    <span class="text-muted-sm d-block">Time:</span>
                    <strong><?= formatTime($ticket['start_time']) ?></strong>
                  </div>
                </div>
              </div>

              <div class="my-3">
                <img src="<?= $qrCodeUrl ?>" alt="Ticket QR Code" width="160" height="160" class="border p-2 rounded bg-white shadow-sm">
                <div class="text-muted-sm mt-2">
                  <i class="bi bi-qr-code-scan me-1"></i>Show this QR code to the instructor upon arrival.
                </div>
              </div>

              <hr>

              <button onclick="window.print()" class="btn btn-outline-primary w-100">
                <i class="bi bi-printer me-1"></i>Print or Save Pass
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
