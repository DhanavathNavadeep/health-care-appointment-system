<?php
/**
 * Services Overview Page - Deep Technologies Healthcare Solutions
 */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/database/config.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - <?php echo BRAND_NAME; ?></title>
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
            <h1 class="fw-bold text-primary mb-3"><i class="fas fa-stethoscope me-2"></i>Our Specialized Services</h1>
            <p class="lead text-secondary mb-5">At Deep Technologies Healthcare Solutions, we offer state-of-the-art medical and technological integrations to maximize administrative safety and patient experience.</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="p-4 border rounded bg-white h-100">
                        <div class="fs-2 text-danger mb-3"><i class="fas fa-heartbeat"></i></div>
                        <h5 class="fw-bold text-dark">Cardiology Care</h5>
                        <p class="text-secondary small">Comprehensive cardiac checkups, ECG testing, blood pressure tracking, and treatment reviews with modern diagnostics.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="p-4 border rounded bg-white h-100">
                        <div class="fs-2 text-primary mb-3"><i class="fas fa-baby"></i></div>
                        <h5 class="fw-bold text-dark">Pediatric Medicine</h5>
                        <p class="text-secondary small">Child developmental checks, immunization management, nutrition plans, and regular clinic checkups in a warm environment.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="p-4 border rounded bg-white h-100">
                        <div class="fs-2 text-success mb-3"><i class="fas fa-video"></i></div>
                        <h5 class="fw-bold text-dark">Virtual Video Consults</h5>
                        <p class="text-secondary small">Consult face-to-face with board-certified physicians using encrypted WebRTC video conference rooms from any device.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="p-4 border rounded bg-white h-100">
                        <div class="fs-2 text-warning mb-3"><i class="fas fa-qrcode"></i></div>
                        <h5 class="fw-bold text-dark">QR Check-In & Queue</h5>
                        <p class="text-secondary small">Instant hospital check-in at reception using unique QR codes generated for every appointment. Track status on live TV queue boards.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="p-4 border rounded bg-white h-100">
                        <div class="fs-2 text-info mb-3"><i class="fas fa-file-prescription"></i></div>
                        <h5 class="fw-bold text-dark">Digital Prescriptions</h5>
                        <p class="text-secondary small">PDF prescription files carrying verified electronic signatures, security verification QR codes, and instant WhatsApp alerts.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="p-4 border rounded bg-white h-100">
                        <div class="fs-2 text-secondary mb-3"><i class="fas fa-shield-alt"></i></div>
                        <h5 class="fw-bold text-dark">Secure Verification</h5>
                        <p class="text-secondary small">Aadhaar and medical license storage encrypted with AES-256-CBC, audited directly by super-administrators.</p>
                    </div>
                </div>
            </div>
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
