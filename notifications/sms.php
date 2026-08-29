<?php
/**
 * SMS Notification Dispatcher via Twilio API
 */

require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Twilio\Rest\Client;

/**
 * Send SMS message to recipient number
 * @param string $to
 * @param string $message
 * @return bool
 */
function sendSMS($to, $message) {
    // If simulation mode is active, write to log file
    if (TWILIO_SIMULATE) {
        $logPath = __DIR__ . '/sms_log.txt';
        $logEntry = "[" . date('Y-m-d H:i:s') . "] TO: " . $to . " | MSG: " . $message . PHP_EOL;
        file_put_contents($logPath, $logEntry, FILE_APPEND);
        return true;
    }

    try {
        $client = new Client(TWILIO_SID, TWILIO_AUTH_TOKEN);
        $client->messages->create(
            $to,
            [
                'from' => TWILIO_FROM_NUMBER,
                'body' => $message
            ]
        );
        return true;
    } catch (Exception $e) {
        // Log error and return false
        error_log("Twilio SMS Delivery Failed: " . $e->getMessage());
        return false;
    }
}
