<?php
/**
 * Background Scheduler - Appointment Reminder Processor
 * Checks for appointments scheduled for tomorrow and fires reminders.
 */

// Allow run via CLI or browser
if (php_sapi_name() !== 'cli') {
    echo "<pre>";
}

echo "Starting Appointment Reminder Scheduler..." . PHP_EOL;

require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/email.php';

try {
    $db = getDBConnection();

    // Query appointments scheduled for tomorrow
    $stmt = $db->query("
        SELECT a.id AS app_id, a.appointment_date, a.appointment_time, p.id AS patient_id, p.first_name, p.last_name, p.phone, u.email, u.id AS user_id, d.first_name AS doc_first, d.last_name AS doc_last
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE a.appointment_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND a.status IN ('confirmed', 'rescheduled')
    ");
    $appointments = $stmt->fetchAll();

    echo "Found " . count($appointments) . " appointments scheduled for tomorrow." . PHP_EOL;

    foreach ($appointments as $app) {
        $patientUserId = $app['user_id'];
        $recipientEmail = $app['email'];
        $recipientPhone = $app['phone'];
        $patientName = $app['first_name'] . " " . $app['last_name'];
        $doctorName = "Dr. " . $app['doc_first'] . " " . $app['doc_last'];
        $timeString = date('g:i A', strtotime($app['appointment_time']));

        // Check if reminder was already sent for this appointment today
        $checkStmt = $db->prepare("
            SELECT id FROM notifications 
            WHERE user_id = ? AND message LIKE ? AND created_at >= CURDATE()
        ");
        $likePattern = "%Reminder: Appointment with " . $doctorName . "%";
        $checkStmt->execute([$patientUserId, $likePattern]);
        
        if ($checkStmt->fetch()) {
            echo "Reminder already dispatched for Patient ID: " . $app['patient_id'] . " today. Skipping." . PHP_EOL;
            continue;
        }

        // Dispatch Reminder
        $msg = "Reminder: You have an appointment scheduled with " . $doctorName . " tomorrow at " . $timeString . ". Please arrive 15 minutes early.";
        
        echo "Sending reminder to " . $patientName . " (Phone: " . $recipientPhone . " / Email: " . $recipientEmail . ")..." . PHP_EOL;

        // Log Notification in DB
        $logStmt = $db->prepare("
            INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) 
            VALUES (?, 'email', ?, ?, 'sent', NOW())
        ");
        $logStmt->execute([$patientUserId, $recipientEmail, $msg]);

        // Trigger SMS & Email
        sendSMS($recipientPhone, $msg);
        sendEmail($recipientEmail, "Appointment Reminder - Deep Healthcare", $msg);
    }

    echo "Reminder processing completed successfully." . PHP_EOL;

} catch (Exception $e) {
    echo "Scheduler Error: " . $e->getMessage() . PHP_EOL;
}

if (php_sapi_name() !== 'cli') {
    echo "</pre>";
}
