<?php
/**
 * WhatsApp Notification Simulator
 * Deep Technologies Healthcare Solutions
 */

require_once __DIR__ . '/../database/config.php';

/**
 * Send simulated WhatsApp alert to recipient
 * @param string $to
 * @param string $message
 * @return bool
 */
function sendWhatsApp($to, $message) {
    // Write notification record directly to simulated log
    $logPath = __DIR__ . '/whatsapp_log.txt';
    $logEntry = "[" . date('Y-m-d H:i:s') . "] [WHATSAPP-DISPATCH] TO: " . $to . " | MESSAGE: " . $message . PHP_EOL;
    
    // Also save notification in DB if connection is active
    try {
        require_once __DIR__ . '/../database/connection.php';
        $db = getDBConnection();
        $stmt = $db->prepare("INSERT INTO whatsapp_notifications (recipient_phone, message, status, sent_at) VALUES (?, ?, 'sent', NOW())");
        $stmt->execute([$to, $message]);
    } catch (Exception $e) {
        // Silently bypass if no database session exists
    }

    return file_put_contents($logPath, $logEntry, FILE_APPEND) !== false;
}
