<?php
// Printable certificate of completion
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$regId = (int)($_GET['id'] ?? 0);
if ($regId < 1) {
    redirect(BASE_URL . '/student/my_registrations.php');
}

$db  = getDB();
$uid = userId();
$isAdmin = userRole() === 'admin';

// Query registration with ownership or admin check
$stmt = $db->prepare(
    "SELECT r.id AS reg_id, r.user_id, r.status,
            u.full_name AS student_name, u.email,
            w.title AS workshop_title, w.workshop_date, w.location,
            a.attendance_status
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN workshops w ON w.id = r.workshop_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE r.id = ? " . ($isAdmin ? "" : "AND r.user_id = $uid") . "
     LIMIT 1"
);
$stmt->execute([$regId]);
$reg = $stmt->fetch();

if (!$reg || $reg['attendance_status'] !== 'present') {
    setFlash('error', 'Certificate unavailable: You must have an official Present attendance record to receive a certificate.');
    redirect(BASE_URL . '/student/my_registrations.php');
}

// Issue or retrieve certificate code
$certCode = getOrCreateCertificate($regId);
$verifyUrl = BASE_URL . '/verify_certificate.php?code=' . urlencode($certCode);
$qrCodeApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=" . urlencode($verifyUrl);

$pageTitle = 'Certificate – ' . $reg['student_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;1,400&display=swap" rel="stylesheet">
  <style>
    body {
      background: #eef1f5;
      font-family: 'Inter', sans-serif;
      margin: 0;
      padding: 20px;
    }
    .cert-container {
      max-width: 900px;
      margin: 20px auto;
      background: #fff;
      border: 12px double #1a2f4e;
      border-radius: 8px;
      padding: 50px 60px;
      position: relative;
      box-shadow: 0 10px 30px rgba(0,0,0,0.12);
      text-align: center;
    }
    .cert-watermark {
      position: absolute;
      top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      font-size: 16rem;
      color: rgba(26,47,78,0.03);
      pointer-events: none;
      z-index: 0;
    }
    .cert-content { position: relative; z-index: 1; }
    .cert-title {
      font-family: 'Cinzel', serif;
      font-size: 2.2rem;
      font-weight: 700;
      letter-spacing: 2px;
      color: #1a2f4e;
      margin-bottom: 5px;
      text-transform: uppercase;
    }
    .cert-subtitle {
      font-size: 0.95rem;
      letter-spacing: 3px;
      text-transform: uppercase;
      color: #6b7280;
      margin-bottom: 25px;
    }
    .cert-recipient {
      font-family: 'Playfair Display', serif;
      font-size: 2.3rem;
      font-weight: 700;
      color: #0f1e34;
      border-bottom: 2px solid #3a6ea8;
      display: inline-block;
      padding: 0 30px 5px;
      margin: 15px 0 20px;
    }
    .cert-body-text {
      font-size: 1rem;
      color: #4b5563;
      max-width: 650px;
      margin: 0 auto 20px;
      line-height: 1.7;
    }
    .cert-workshop-title {
      font-size: 1.35rem;
      font-weight: 700;
      color: #1a2f4e;
      margin-bottom: 15px;
    }
    .cert-footer {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      margin-top: 45px;
      padding-top: 25px;
      border-top: 1px dashed #d1d5db;
    }
    .cert-seal {
      width: 100px;
      height: 100px;
      border: 3px double #3a6ea8;
      border-radius: 50%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #1a2f4e;
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      margin: 0 auto;
    }
    .no-print { margin-bottom: 20px; text-align: center; }
    @media print {
      body { background: #fff; padding: 0; }
      .no-print { display: none !important; }
      .cert-container {
        box-shadow: none;
        border-color: #1a2f4e;
        margin: 0 auto;
        page-break-inside: avoid;
      }
    }
  </style>
</head>
<body>

<div class="no-print">
  <button onclick="window.print()" class="btn btn-primary btn-lg shadow-sm me-2">
    <i class="bi bi-printer-fill me-2"></i>Print Certificate / Save as PDF
  </button>
  <a href="<?= BASE_URL ?>/student/my_registrations.php" class="btn btn-outline-secondary btn-lg shadow-sm">
    <i class="bi bi-arrow-left me-1"></i>Back to My Registrations
  </a>
</div>

<div class="cert-container">
  <div class="cert-watermark"><i class="bi bi-mortarboard"></i></div>
  <div class="cert-content">
    <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
      <i class="bi bi-mortarboard-fill text-primary fs-3"></i>
      <span class="fw-bold tracking-wider fs-6 text-uppercase" style="letter-spacing:1px;color:#1a2f4e;">University of Tabuk · CIT1303</span>
    </div>

    <h1 class="cert-title">Certificate of Completion</h1>
    <div class="cert-subtitle">Official Recognition of Academic Achievement</div>

    <p class="cert-body-text mb-1">This certificate is proudly awarded to:</p>
    <div class="cert-recipient"><?= e($reg['student_name']) ?></div>

    <p class="cert-body-text">
      for successfully attending, participating in, and fulfilling all educational requirements of the interactive university workshop:
    </p>

    <div class="cert-workshop-title">"<?= e($reg['workshop_title']) ?>"</div>

    <p class="text-muted-sm mb-4">
      Conducted at <strong><?= e($reg['location']) ?></strong> on <strong><?= formatDate($reg['workshop_date']) ?></strong>.
    </p>

    <div class="cert-footer">
      <!-- QR Verification -->
      <div class="text-start" style="width:160px;">
        <img src="<?= $qrCodeApiUrl ?>" alt="Verification QR Code" width="100" height="100" style="border:1px solid #e5e7eb;padding:3px;border-radius:4px;">
        <div class="mt-1" style="font-size:0.65rem;color:#6b7280;">Scan QR to verify authenticity</div>
        <code style="font-size:0.65rem;"><?= e($certCode) ?></code>
      </div>

      <!-- University Seal -->
      <div>
        <div class="cert-seal">
          <i class="bi bi-award fs-4 text-primary"></i>
          <span>Official Seal</span>
        </div>
      </div>

      <!-- Signature -->
      <div class="text-end" style="width:180px;">
        <div style="font-family:'Playfair Display',serif;font-style:italic;font-size:1.4rem;color:#1a2f4e;">Dean of Computing</div>
        <div style="border-top:1px solid #1a2f4e;margin-top:5px;padding-top:4px;font-size:0.75rem;font-weight:600;text-transform:uppercase;color:#4b5563;">
          Academic Affairs
        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
