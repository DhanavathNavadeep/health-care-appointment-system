<?php
/**
 * About Deep Technologies - Professional Profile
 */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/database/config.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?php echo BRAND_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg top-navbar px-4 py-3 shadow-sm bg-white">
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

    <div class="container my-5 py-2">
        <!-- 1. Corporate Overview -->
        <div class="card border-0 shadow-sm p-4 p-md-5 mb-4">
            <div class="text-center mb-5">
                <img src="<?php echo BRAND_LOGO_URL; ?>" alt="Large Brand Logo" class="brand-logo-img mb-4" style="height: 120px; width: 120px; object-fit: contain; border-radius: 20px;">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill mb-2 d-block mx-auto" style="max-width: fit-content;">Platform Profile</span>
                <h1 class="fw-bold text-dark mt-2"><?php echo BRAND_NAME; ?></h1>
                <p class="text-secondary col-lg-9 mx-auto lead mt-3">
                    <?php echo BRAND_NAME; ?> is a secure healthcare management platform developed and powered by <?php echo COMPANY_NAME; ?>.
                </p>
                <p class="text-secondary col-lg-9 mx-auto small">
                    <?php echo COMPANY_NAME; ?> is an innovative technology company focused on developing modern digital solutions in Healthcare, Education, Artificial Intelligence, Career Development, and Enterprise Software Systems.
                </p>
            </div>
            
            <div class="row g-4 mb-2 justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="p-4 bg-light rounded border h-100 text-center">
                        <div class="fs-1 text-success mb-3"><i class="fas fa-bullseye"></i></div>
                        <h4 class="fw-bold text-dark mb-2">Our Mission</h4>
                        <p class="text-secondary small mb-0">To build secure, scalable, and intelligent digital platforms that improve people's lives through technology.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-5">
                    <div class="p-4 bg-light rounded border h-100 text-center">
                        <div class="fs-1 text-primary mb-3"><i class="fas fa-eye"></i></div>
                        <h4 class="fw-bold text-dark mb-2">Our Vision</h4>
                        <p class="text-secondary small mb-0">To become a trusted global technology brand delivering innovative software solutions.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Services Portfolio -->
        <div class="card border-0 shadow-sm p-4 p-md-5 mb-4">
            <h3 class="fw-bold text-primary mb-4 text-center"><i class="fas fa-cubes me-2"></i>Services & Expertise</h3>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-primary mb-2"><i class="fas fa-clinic-medical"></i></div>
                        <h6 class="fw-bold text-dark mb-2">Healthcare Systems</h6>
                        <p class="text-secondary tiny mb-0">Automating clinical appointments, secure verification, and electronic signatures.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-success mb-2"><i class="fas fa-hospital-user"></i></div>
                        <h6 class="fw-bold text-dark mb-2">Hospital Platforms</h6>
                        <p class="text-secondary tiny mb-0">Live queue dashboards, attendance tracking, and WebRTC virtual rooms.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-info mb-2"><i class="fas fa-graduation-cap"></i></div>
                        <h6 class="fw-bold text-dark mb-2">EdTech Solutions</h6>
                        <p class="text-secondary tiny mb-0">Intelligent learning platforms, student management, and career tools.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-danger mb-2"><i class="fas fa-brain"></i></div>
                        <h6 class="fw-bold text-dark mb-2">AI-Powered Apps</h6>
                        <p class="text-secondary tiny mb-0">Machine learning, semantic search models, and automated helpers.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-warning mb-2"><i class="fas fa-laptop-code"></i></div>
                        <h6 class="fw-bold text-dark mb-2">Web Development</h6>
                        <p class="text-secondary tiny mb-0">Scalable full-stack websites, Bootstrap UIs, and robust architectures.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-secondary mb-2"><i class="fas fa-mobile-alt"></i></div>
                        <h6 class="fw-bold text-dark mb-2">Mobile App Dev</h6>
                        <p class="text-secondary tiny mb-0">Native and cross-platform mobile solutions with interactive widgets.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-dark mb-2"><i class="fas fa-cloud"></i></div>
                        <h6 class="fw-bold text-dark mb-2">Cloud Solutions</h6>
                        <p class="text-secondary tiny mb-0">Secure cloud database structures and deployment environments.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 border rounded bg-white text-center h-100 shadow-2xs">
                        <div class="fs-3 text-primary mb-2"><i class="fas fa-server"></i></div>
                        <h6 class="fw-bold text-dark mb-2">Enterprise Software</h6>
                        <p class="text-secondary tiny mb-0">Audit logging, CSRF/XSS sanitization, and administrative management.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Founder Section -->
        <div class="card border-0 shadow-sm p-4 p-md-5 mb-4">
            <h3 class="fw-bold text-primary mb-4"><i class="fas fa-user-tie me-2"></i>Executive Leadership</h3>
            <div class="row g-4 align-items-center">
                <div class="col-md-4 text-center">
                    <img src="uploads/founder_avatar.png" alt="Founder Navadeep Dhanavath" class="img-fluid rounded-circle border shadow-sm mb-3" style="max-width: 220px; object-fit: cover;">
                    <h5 class="fw-bold text-dark mb-1">Navadeep Dhanavath</h5>
                    <span class="text-muted small fw-semibold">Founder & CTO - Deep Technologies</span>
                </div>
                <div class="col-md-8">
                    <div class="bg-light p-4 rounded border">
                        <h6 class="fw-bold text-primary mb-2"><i class="fas fa-user-astronaut me-2"></i>Founder Biography</h6>
                        <p class="text-secondary small">Navadeep Dhanavath is an engineering pioneer and startup architect specializing in healthcare software automation, high-performance database design, and cryptographically secure document processing infrastructures. Under his visionary guidance, Deep Technologies builds next-generation platforms helping patients, doctors, and enterprises coordinate seamlessly.</p>
                        <hr>
                        <h6 class="fw-bold text-primary mb-2"><i class="fas fa-quote-left me-1"></i>Founder Message</h6>
                        <p class="text-secondary small mb-0 fst-italic">"Our focus is to empower clinical ecosystems by eliminating manual overhead and delivering absolute data integrity to clinicians and patients worldwide."</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- 4. Contact Information -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h4 class="fw-bold text-primary mb-4"><i class="fas fa-info-circle me-2"></i>Contact Details</h4>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-secondary small fw-bold">Company Name</td>
                                    <td class="text-dark small">Deep Technologies</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary small fw-bold">Official URL</td>
                                    <td class="text-dark small"><a href="https://www.deeptechnologies.com" target="_blank" class="text-decoration-none text-primary fw-semibold">https://www.deeptechnologies.com</a></td>
                                </tr>
                                <tr>
                                    <td class="text-secondary small fw-bold">Support Email</td>
                                    <td class="text-dark small"><a href="mailto:support@deeptechnologies.com" class="text-decoration-none text-primary fw-semibold">support@deeptechnologies.com</a></td>
                                </tr>
                                <tr>
                                    <td class="text-secondary small fw-bold">Contact Number</td>
                                    <td class="text-dark small">+91 40 5550 1900</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary small fw-bold">Corporate HQ</td>
                                    <td class="text-dark small">Tech District, Madhapur, Hyderabad, Telangana, 500081, India</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 5. Security Statement -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="fw-bold text-primary mb-0"><i class="fas fa-shield-alt me-2"></i>Security Statement</h4>
                        <span class="badge bg-success px-3 py-1 rounded-pill small">Compliance Secure</span>
                    </div>
                    <p class="text-secondary small mb-3">This platform is protected using modern cybersecurity standards to safeguard clinic and patient diagnostic datasets:</p>
                    
                    <div class="row g-2 text-dark small fw-semibold">
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>SSL Security Ready</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>Secure Authentication</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>Google OAuth Login</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>Password Encryption</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>CSRF Protection</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>XSS Sanitization</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>SQL Injection Prevention</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>Role-Based Access (RBAC)</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>Audit Logging System</div>
                        <div class="col-md-6"><i class="fas fa-check-circle text-success me-2"></i>Secure AES-256 Storage</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-4 bg-dark text-white-50 text-center border-top mt-5">
        <div class="container">
            <div class="mb-2">
                <a href="<?php echo SITE_URL; ?>/about-us.php" class="text-secondary mx-2 small text-decoration-none">About Us</a> | 
                <a href="<?php echo SITE_URL; ?>/services.php" class="text-secondary mx-2 small text-decoration-none">Services</a> | 
                <a href="<?php echo SITE_URL; ?>/contact-us.php" class="text-secondary mx-2 small text-decoration-none">Contact Us</a> | 
                <a href="<?php echo SITE_URL; ?>/privacy-policy.php" class="text-secondary mx-2 small text-decoration-none">Privacy Policy</a> | 
                <a href="<?php echo SITE_URL; ?>/terms.php" class="text-secondary mx-2 small text-decoration-none">Terms of Service</a>
            </div>
            <div class="text-muted small mb-1">&copy; 2026 Deep Technologies. All Rights Reserved.</div>
            <div class="text-muted small">Powered by <strong>Deep Technologies</strong> | Founder: <strong>Navadeep Dhanavath</strong></div>
        </div>
    </footer>
</body>
</html>
