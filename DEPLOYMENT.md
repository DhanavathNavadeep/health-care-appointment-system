# Production Deployment Guide
## Deep Technologies Healthcare Solutions

This document details the configuration, deployment, and operation guidelines for shipping the Hospital Management Platform to production servers.

---

## 🛠️ System Prerequisites

Ensure the target hosting environment matches the following specification:

*   **Operating System**: Windows Server 2019+ (with IIS/Apache) or Linux (Ubuntu 22.04 LTS recommended with Apache/Nginx).
*   **Web Server**: Apache Web Server `v2.4+` (with `mod_rewrite` enabled) or Nginx `v1.20+`.
*   **PHP Engine**: PHP `v8.2.0` or newer.
    *   *Required Extensions*: `pdo`, `pdo_mysql`, `openssl`, `gd` (for prescription handling), `curl` (for Twilio SDK), `mbstring`, `zip`, `xml` (for Excel imports).
*   **Database Engine**: MySQL Server `v8.0+` or MariaDB `v10.6+`.

---

## ⚙️ Configuration Setup

### 1. File Uploads Configuration
Ensure your `php.ini` has high enough limits to support secure Aadhaar verification files and signatures uploads:
```ini
upload_max_filesize = 10M
post_max_size = 12M
memory_limit = 256M
```

### 2. Deep Technologies Credentials (`database/config.php`)
Open [database/config.php](file:///c:/Users/NAVADEEP/OneDrive/Desktop/hospital%20dashboard/database/config.php) and adjust parameters for production:

*   Change `SITE_URL` to match your HTTPS public domain name:
    ```php
    define('SITE_URL', 'https://yourdomain.com');
    ```
*   Fill outTwilio SMS credentials (disable simulation mode):
    ```php
    define('TWILIO_SID', 'your_active_sid');
    define('TWILIO_AUTH_TOKEN', 'your_active_token');
    define('TWILIO_FROM_NUMBER', '+1xxxxxxxxxx');
    define('TWILIO_SIMULATE', false); // Set to false to send live SMS alerts
    ```
*   Fill out SMTP credentials for PHPMailer (disable simulation mode):
    ```php
    define('SMTP_HOST', 'smtp.sendgrid.net');
    define('SMTP_PORT', 587);
    define('SMTP_USER', 'apikey');
    define('SMTP_PASS', 'your_smtp_key');
    define('EMAIL_SIMULATE', false); // Set to false to dispatch live prescription PDFs
    ```

---

## 🔒 Security & SSL Configuration

> [!IMPORTANT]
> **Webcam QR Scanning & Location Tracking Check-in**:
> Modern web browsers (Chrome, Safari, Firefox) restrict access to `navigator.mediaDevices` (camera) and `navigator.geolocation` (GPS) if the connection is not served over a secure socket layer (**HTTPS**). You must bind a valid SSL Certificate (Let's Encrypt or Commercial CA) to the domain name for these features to function on mobile devices.

### Apache Virtual Host Config Example:
```apache
<VirtualHost *:443>
    ServerName yourdomain.com
    DocumentRoot "/var/www/html/hospital-dashboard"
    
    SSLEngine on
    SSLCertificateFile "/etc/letsencrypt/live/yourdomain.com/fullchain.pem"
    SSLCertificateKeyFile "/etc/letsencrypt/live/yourdomain.com/privkey.pem"
    
    <Directory "/var/www/html/hospital-dashboard">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

---

## 🚀 Database Initialization

1.  Create a clean database schema named `healthcare_system` in your MySQL database coordinator.
2.  Import the seed dataset from [healthcare.sql](file:///c:/Users/NAVADEEP/OneDrive/Desktop/hospital%20dashboard/database/healthcare.sql).
3.  Let the platform automatically run the advanced migrations upon accessing the website landing page for the first time. The connection handler [database/connection.php](file:///c:/Users/NAVADEEP/OneDrive/Desktop/hospital%20dashboard/database/connection.php) will verify schemas and create the `qr_codes`, `attendance_logs`, `appointment_tokens`, `video_consultations`, and `whatsapp_notifications` tables automatically.

---

## 👨‍💻 Verification Checklist
After deployment, run this validation checklist:
1.  Access `https://yourdomain.com` as a guest, click "About Us" and verify founder details are rendered.
2.  Register a test doctor account, click "Proximity Attendance" and verify GPS retrieves coordinates.
3.  Book a video consultation, join the Jitsi room, and verify WebRTC audio/video connections operate correctly.
4.  Verify PDF exports carry the doctor's canvas signature and the native 2D validation barcode.
