<?php
// Email and system notification helper

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Save notification in database and try sending email
function sendWorkshopNotification(int $userId, string $toEmail, string $subject, string $message, string $type = 'GENERAL'): bool
{
    $db = getDB();
    $status = 'sent';

    // Record notification in database
    try {
        $stmt = $db->prepare(
            "INSERT INTO notifications (user_id, type, recipient_email, subject, message, status, sent_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([$userId, $type, $toEmail, $subject, $message, $status]);
    } catch (Exception $e) {
        error_log('Notification storage error: ' . $e->getMessage());
    }

    // Try mail delivery if mail server is configured
    $headers = "From: " . APP_NAME . " <noreply@workshop.local>\r\n" .
               "Reply-To: noreply@workshop.local\r\n" .
               "X-Mailer: PHP/" . phpversion() . "\r\n" .
               "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail($toEmail, $subject, $message, $headers);

    return true;
}

// Send confirmation after student registers
function notifyRegistrationConfirmed(int $userId, string $email, string $fullName, array $workshop): bool
{
    $subject = "Registration Confirmed: " . $workshop['title'];
    $message = "Dear " . $fullName . ",\n\n" .
               "Your registration for the following workshop has been successfully confirmed:\n\n" .
               "Workshop: " . $workshop['title'] . "\n" .
               "Date: " . $workshop['workshop_date'] . "\n" .
               "Time: " . $workshop['start_time'] . " - " . $workshop['end_time'] . "\n" .
               "Venue: " . $workshop['location'] . "\n\n" .
               "You can view your admission ticket and download your calendar reminder from your dashboard:\n" .
               BASE_URL . "/student/my_registrations.php\n\n" .
               "Please arrive at the venue at least 10 minutes before the scheduled time.\n\n" .
               "Best regards,\n" .
               APP_NAME . " Team\nUniversity of Tabuk";

    return sendWorkshopNotification($userId, $email, $subject, $message, 'REGISTRATION_CONFIRMED');
}

// Send confirmation when student joins waitlist
function notifyWaitlistJoined(int $userId, string $email, string $fullName, array $workshop): bool
{
    $subject = "Waiting List Confirmation: " . $workshop['title'];
    $message = "Dear " . $fullName . ",\n\n" .
               "You have been placed on the waiting list for:\n\n" .
               "Workshop: " . $workshop['title'] . "\n" .
               "Date: " . $workshop['workshop_date'] . "\n" .
               "Time: " . $workshop['start_time'] . " - " . $workshop['end_time'] . "\n\n" .
               "If an enrolled participant cancels their seat, the system will automatically confirm your registration and notify you immediately.\n\n" .
               "Best regards,\n" .
               APP_NAME . " Team\nUniversity of Tabuk";

    return sendWorkshopNotification($userId, $email, $subject, $message, 'WAITLIST_JOINED');
}

// Send notification when waitlisted student gets a confirmed seat
function notifyWaitlistPromoted(int $userId, string $email, string $fullName, array $workshop): bool
{
    $subject = "Great News! Your Seat is Confirmed: " . $workshop['title'];
    $message = "Dear " . $fullName . ",\n\n" .
               "A seat became available, and your waiting list reservation has been automatically promoted to CONFIRMED registration!\n\n" .
               "Workshop: " . $workshop['title'] . "\n" .
               "Date: " . $workshop['workshop_date'] . "\n" .
               "Time: " . $workshop['start_time'] . " - " . $workshop['end_time'] . "\n" .
               "Venue: " . $workshop['location'] . "\n\n" .
               "You can access your admission QR pass here:\n" .
               BASE_URL . "/student/my_registrations.php\n\n" .
               "Best regards,\n" .
               APP_NAME . " Team\nUniversity of Tabuk";

    return sendWorkshopNotification($userId, $email, $subject, $message, 'WAITLIST_PROMOTED');
}

// Send cancellation notice
function notifyRegistrationCancelled(int $userId, string $email, string $fullName, array $workshop): bool
{
    $subject = "Registration Cancelled: " . $workshop['title'];
    $message = "Dear " . $fullName . ",\n\n" .
               "Your registration for the following workshop has been cancelled:\n\n" .
               "Workshop: " . $workshop['title'] . "\n" .
               "Date: " . $workshop['workshop_date'] . "\n\n" .
               "Your seat has been released. You may browse other available sessions anytime.\n\n" .
               "Best regards,\n" .
               APP_NAME . " Team\nUniversity of Tabuk";

    return sendWorkshopNotification($userId, $email, $subject, $message, 'REGISTRATION_CANCELLED');
}
