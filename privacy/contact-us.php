<?php
/**
 * Contact Us Page - Deep Technologies Healthcare Solutions
 */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/database/config.php';

$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = "Thank you for contacting us! Your inquiry has been received. Our support team will get back to you shortly.";
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - <?php echo BRAND_NAME; ?></title>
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
            <h1 class="fw-bold text-primary mb-4"><i class="fas fa-envelope-open-text me-2"></i>Contact Us</h1>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="row g-5">
                <!-- Left Details Panel -->
                <div class="col-md-5">
                    <h5 class="fw-bold text-dark mb-4"><?php echo BRAND_NAME; ?> HQ</h5>
                    <div class="d-flex align-items-start mb-3">
                        <div class="fs-4 text-primary me-3"><i class="fas fa-map-marker-alt"></i></div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Corporate Address</h6>
                            <p class="text-secondary small mb-0">Tech District, Madhapur, Hyderabad, Telangana, 500081, India</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-start mb-3">
                        <div class="fs-4 text-primary me-3"><i class="fas fa-phone"></i></div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Phone Number</h6>
                            <p class="text-secondary small mb-0">+91 40 5550 1900</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-start">
                        <div class="fs-4 text-primary me-3"><i class="fas fa-envelope"></i></div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Email Inquiry</h6>
                            <p class="text-secondary small mb-0">support@deeptechnologies.com</p>
                        </div>
                    </div>
                </div>

                <!-- Right Form Panel -->
                <div class="col-md-7">
                    <h5 class="fw-bold text-dark mb-4">Send an Inquiry</h5>
                    <form action="contact-us.php" method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label text-secondary small">Full Name</label>
                                <input type="text" class="form-control text-dark" id="name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label text-secondary small">Email Address</label>
                                <input type="email" class="form-control text-dark" id="email" required>
                            </div>
                            <div class="col-12">
                                <label for="subject" class="form-label text-secondary small">Subject</label>
                                <input type="text" class="form-control text-dark" id="subject" required>
                            </div>
                            <div class="col-12">
                                <label for="message" class="form-label text-secondary small">Message</label>
                                <textarea class="form-control text-dark" id="message" rows="4" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary text-white"><i class="fas fa-paper-plane me-2"></i>Send Message</button>
                            </div>
                        </div>
                    </form>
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
