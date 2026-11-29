<?php
// Export attendance to CSV
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$db         = getDB();
$workshopId = (int)($_GET['workshop_id'] ?? 0);

if ($workshopId < 1) {
    redirect(BASE_URL . '/admin/attendance/index.php');
}

$wsStmt = $db->prepare('SELECT id, title, workshop_date, location FROM workshops WHERE id = ?');
$wsStmt->execute([$workshopId]);
$ws = $wsStmt->fetch();

if (!$ws) {
    redirect(BASE_URL . '/admin/attendance/index.php');
}

logActivity('EXPORT_ATTENDANCE_CSV', 'Exported attendance for workshop: ' . $ws['title']);

$stmt = $db->prepare(
    "SELECT r.id AS reg_id, u.full_name, u.email,
            COALESCE(a.attendance_status, 'not_marked') AS attendance_status,
            a.attendance_date, a.updated_at AS att_updated
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE r.workshop_id = ? AND r.status = 'registered'
     ORDER BY u.full_name ASC"
);
$stmt->execute([$workshopId]);
$rows = $stmt->fetchAll();

$filename = 'attendance_workshop_' . $workshopId . '_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['Workshop:', $ws['title'], 'Date:', $ws['workshop_date'], 'Location:', $ws['location']]);
fputcsv($output, []); // blank row
fputcsv($output, ['#', 'Registration ID', 'Student Name', 'Student Email', 'Attendance Status', 'Attendance Date', 'Last Updated']);

foreach ($rows as $i => $r) {
    fputcsv($output, [
        $i + 1,
        $r['reg_id'],
        $r['full_name'],
        $r['email'],
        ucfirst($r['attendance_status']),
        $r['attendance_date'] ?? 'N/A',
        $r['att_updated'] ?? 'N/A'
    ]);
}

fclose($output);
exit;
