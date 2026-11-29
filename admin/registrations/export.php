<?php
// Export registrations to CSV
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$db = getDB();

logActivity('EXPORT_REGISTRATIONS_CSV', 'Exported registration list to CSV');

$stmt = $db->query(
    "SELECT r.id, r.status, r.registered_at,
            u.full_name, u.email,
            w.title AS workshop_title, w.workshop_date,
            COALESCE(a.attendance_status, 'not_marked') AS attendance_status
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN workshops w ON w.id = r.workshop_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     ORDER BY r.registered_at DESC"
);
$rows = $stmt->fetchAll();

$filename = 'registrations_export_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['Reg ID', 'Student Name', 'Student Email', 'Workshop Title', 'Workshop Date', 'Registration Date', 'Status', 'Attendance']);

foreach ($rows as $r) {
    fputcsv($output, [
        $r['id'],
        $r['full_name'],
        $r['email'],
        $r['workshop_title'],
        $r['workshop_date'],
        $r['registered_at'],
        ucfirst($r['status']),
        ucfirst($r['attendance_status'])
    ]);
}

fclose($output);
exit;
