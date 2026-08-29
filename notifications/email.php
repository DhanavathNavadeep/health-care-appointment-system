<?php
/**
 * Email Notification Dispatcher via PHPMailer
 */

require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send Email message
 * @param string $to
 * @param string $subject
 * @param string $body
 * @return bool
 */
function sendEmail($to, $subject, $body) {
    // If simulation mode is active, log email details to text file
    if (EMAIL_SIMULATE) {
        $logPath = __DIR__ . '/email_log.txt';
        $logEntry = "[" . date('Y-m-d H:i:s') . "] TO: " . $to . " | SUBJECT: " . $subject . " | MSG: " . $body . PHP_EOL;
        file_put_contents($logPath, $logEntry, FILE_APPEND);
        return true;
    }

    $mail = new PHPMailer(true);
    try {
        // Server Settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Delivery Failed: " . $mail->ErrorInfo);
        return false;
    }
}
