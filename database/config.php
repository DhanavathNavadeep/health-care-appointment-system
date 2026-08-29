<?php
/**
 * Application Configuration
 */

// Error reporting (enable for debugging, disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'healthcare_system');

// Site URL configuration
define('SITE_URL', 'http://localhost/hospital-dashboard');

// Twilio API configuration (for SMS alerts)
define('TWILIO_SID', 'ACXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX'); // Replace with Twilio SID
define('TWILIO_AUTH_TOKEN', 'your_auth_token_here');      // Replace with Twilio Auth Token
define('TWILIO_FROM_NUMBER', '+1234567890');             // Replace with Twilio number
define('TWILIO_SIMULATE', true);                          // Set to FALSE to send live SMS

// SMTP configuration (for PHPMailer email alerts)
define('SMTP_HOST', 'smtp.mailtrap.io');                   // Replace with SMTP host
define('SMTP_PORT', 2525);                                 // Replace with SMTP port
define('SMTP_USER', 'your_smtp_user_here');               // Replace with SMTP username
define('SMTP_PASS', 'your_smtp_password_here');           // Replace with SMTP password
define('SMTP_FROM_EMAIL', 'no-reply@healthcare.com');
define('SMTP_FROM_NAME', 'Healthcare Clinic System');
define('EMAIL_SIMULATE', true);                           // Set to FALSE to send live emails

// Session lifetime (30 minutes)
define('SESSION_LIFETIME', 1800);

// Enterprise Branding
define('COMPANY_NAME', 'Deep Technologies');
define('BRAND_NAME', 'Health Care Appointment System');
define('BRAND_LOGO_URL', SITE_URL . '/assets/img/logo.jpg');
define('BRAND_LOGO_HTML', '<img src="' . BRAND_LOGO_URL . '" alt="Logo" class="brand-logo-img" style="height: 36px; width: 36px; object-fit: contain; border-radius: 6px; vertical-align: middle;">');

