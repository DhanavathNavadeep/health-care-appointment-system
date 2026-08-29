<?php
/**
 * Privacy Policy Page - Deep Technologies Healthcare Solutions
 */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/database/config.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - <?php echo BRAND_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg top-navbar px-4 py-3 bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand text-primary fw-bold d-flex align-items-center gap-2" href="index.php">
                <img src="<?php echo BRAND_LOGO_URL; ?>" alt="Logo" class="brand-logo-img" style="height: 32px; width: 32px; object-fit: contain; border-radius: 4px;">
                <span><?php echo BRAND_NAME; ?></span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php" class="btn btn-primary px-4 text-white">Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-primary px-4">Login</a>
                    <a href="register.php" class="btn btn-primary px-4 text-white">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container my-5 py-4">
        <div class="card border-0 shadow-sm p-4 p-md-5">
            <h1 class="fw-bold text-primary mb-4"><i class="fas fa-user-secret me-2"></i>Privacy Policy</h1>
            <p class="lead text-secondary">Your privacy is of critical importance to us. <?php echo BRAND_NAME; ?> enforces strict data security policies to safeguard patient medical data.</p>
            
            <hr class="my-4">
            
            <h5 class="fw-bold text-dark mb-3">1. Data Encryption (AES-256)</h5>
            <p class="text-secondary small">All national identification records (e.g. Aadhaar details) are encrypted with AES-256-CBC cyphers before committing to storage disks. These records are decrypted only when viewed by verified super-administrators during audit reviews.</p>

            <h5 class="fw-bold text-dark mb-3 mt-4">2. Telehealth & WebRTC Transmission</h5>
            <p class="text-secondary small">Our virtual consultation channels utilize WebRTC end-to-end encrypted tunnels. Audio-video streams are run directly between consult peers, and clinic notes are stored securely in local database tables.</p>

            <h5 class="fw-bold text-dark mb-3 mt-4">3. HIPAA & Regulation Compliance</h5>
            <p class="text-secondary small">Patient logs, treatment charts, and prescription logs are strictly confidential. No medical information is disclosed to third-party entities without written patient consent.</p>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-4 bg-dark text-white-50 text-center border-top">
        <div class="container">
            <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                <img src="<?php echo BRAND_LOGO_URL; ?>" alt="Logo" class="footer-logo" style="height: 24px; width: 24px; object-fit: contain; border-radius: 4px;">
                <span class="text-white small">&copy; 2026 <?php echo BRAND_NAME; ?>. All Rights Reserved.</span>
            </div>
            <small class="d-block text-white mb-1">Powered by <?php echo COMPANY_NAME; ?></small>
            <small class="d-block text-white-50 tiny" style="font-size: 0.75rem;">Developed and Maintained by <?php echo COMPANY_NAME; ?>. Delivering Secure, Reliable, and Innovative Healthcare Solutions.</small>
        </div>
    </footer>
</body>
</html>
