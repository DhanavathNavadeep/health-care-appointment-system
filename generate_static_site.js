const fs = require('fs');
const path = require('path');

function initializeAssets() {
    const assetsDir = path.join(__dirname, 'assets');
    const cssDir = path.join(assetsDir, 'css');
    const jsDir = path.join(assetsDir, 'js');

    if (!fs.existsSync(cssDir)) fs.mkdirSync(cssDir, { recursive: true });
    if (!fs.existsSync(jsDir)) fs.mkdirSync(jsDir, { recursive: true });

    const cssFiles = {
        'dashboard.css': '/* External stylesheet for Dashboard Layout components */',
        'admin.css': '/* External stylesheet for Admin management panels and cards */',
        'doctor.css': '/* External stylesheet for Doctor schedules and signature canvases */',
        'patient.css': '/* External stylesheet for Patient timelines and immunization tables */',
        'dark-mode.css': '/* Dark Mode Theme custom color variable mappings */',
        'responsive.css': '/* Responsive device screen overrides */'
    };

    for (let name in cssFiles) {
        const filePath = path.join(cssDir, name);
        if (!fs.existsSync(filePath)) {
            fs.writeFileSync(filePath, cssFiles[name], 'utf8');
        }
    }

    const jsFiles = {
        'dashboard.js': '/* External logic for dashboard calculations and metrics */',
        'calendar.js': '/* Renders interactive Availability & Leave schedules */',
        'notification.js': '/* Mock trigger engine for SMS, Email, and Push alerts */',
        'validation.js': '/* Input form validators and check summaries */'
    };

    for (let name in jsFiles) {
        const filePath = path.join(jsDir, name);
        if (!fs.existsSync(filePath)) {
            fs.writeFileSync(filePath, jsFiles[name], 'utf8');
        }
    }
}

// Automatically prepare and write assets
initializeAssets();

// Helper to write file ensuring parent dirs exist
function writePage(folder, filename, content) {
    const dir = folder ? path.join(__dirname, folder) : __dirname;
    if (!fs.existsSync(dir)){
        fs.mkdirSync(dir, { recursive: true });
    }
    const filePath = path.join(dir, filename);
    fs.writeFileSync(filePath, content, 'utf8');
    console.log(`Successfully generated ${folder ? folder + '/' : ''}${filename}`);
}

// ----------------------------------------------------
// COMMON COMPONENT TEMPLATES
// ----------------------------------------------------

const COMMON_HEAD = (title, level = 0) => {
    const relativePrefix = level === 1 ? '../' : level === 2 ? '../../' : '';
    return `
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Enterprise Multi-Speciality Hospital Management System powered by Deep Technologies.">
    <meta property="og:title" content="${title} | Health Care Appointment System">
    <meta property="og:description" content="Manage appointments, patient history, electronic health records, pharmacy, and billing.">
    <title>${title} | Health Care Appointment System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- CSS Assets -->
    <link rel="stylesheet" href="${relativePrefix}assets/css/style.css">
    <link rel="stylesheet" href="${relativePrefix}assets/css/dashboard.css">
    <link rel="stylesheet" href="${relativePrefix}assets/css/admin.css">
    <link rel="stylesheet" href="${relativePrefix}assets/css/doctor.css">
    <link rel="stylesheet" href="${relativePrefix}assets/css/patient.css">
    <link rel="stylesheet" href="${relativePrefix}assets/css/dark-mode.css">
    <link rel="stylesheet" href="${relativePrefix}assets/css/responsive.css">
    
    <!-- JS Assets -->
    <script src="${relativePrefix}assets/js/db.js"></script>
    <script src="${relativePrefix}assets/js/main.js"></script>
    <script src="${relativePrefix}assets/js/dashboard.js"></script>
    <script src="${relativePrefix}assets/js/calendar.js"></script>
    <script src="${relativePrefix}assets/js/notification.js"></script>
    <script src="${relativePrefix}assets/js/validation.js"></script>
    `;
};

const TOPBAR_HTML = (roleName, level = 0) => {
    const relativePrefix = level === 1 ? '../' : level === 2 ? '../../' : '';
    return `
    <!-- Topbar -->
    <nav class="navbar navbar-expand-lg top-navbar px-4 py-3 bg-white shadow-sm w-100 sticky-top">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <button type="button" id="sidebarCollapse" class="btn btn-outline-primary me-3 d-lg-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="navbar-brand-wrapper d-flex align-items-center">
                    <img src="${relativePrefix}assets/images/logo.png" alt="Logo" class="brand-logo-img me-2" style="height: 36px; width: 36px; object-fit: cover;" onerror="this.src='${relativePrefix}favicon.ico'">
                    <div>
                        <span class="navbar-brand-title d-block fw-bold" style="font-family: 'Plus Jakarta Sans', sans-serif;">Health Care Appointment System</span>
                        <span class="navbar-brand-sub d-block text-muted" style="font-size:0.72rem;">Powered by Deep Technologies</span>
                    </div>
                </div>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <a href="${relativePrefix}chatbot.html" class="btn btn-outline-primary btn-sm rounded-pill px-3 d-none d-md-flex align-items-center gap-1">
                    <i class="fas fa-robot"></i> AI Health Assistant
                </a>
                <a href="${relativePrefix}emergency.html" class="btn btn-danger btn-sm rounded-pill px-3 d-flex align-items-center gap-1 fw-bold">
                    <i class="fas fa-bell"></i> SOS EMERGENCY
                </a>
                <button type="button" class="theme-toggle-btn btn border-0" onclick="toggleTheme()">
                    <i class="fas fa-moon"></i>
                </button>
                
                <div class="dropdown">
                    <button class="btn btn-link position-relative text-secondary p-1" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-bell fs-5"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="padding: 0.25em 0.4em;">1</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow p-2" style="width: 280px;">
                        <li class="dropdown-header fw-bold text-dark border-bottom pb-2 mb-2">Notifications</li>
                        <li>
                            <a class="dropdown-item p-2 rounded" href="#">
                                <div class="small text-secondary">System</div>
                                <div class="fw-semibold text-dark text-truncate">Enterprise version active!</div>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="dropdown">
                    <a class="d-flex align-items-center text-decoration-none dropdown-toggle gap-2 text-dark" href="#" role="button" data-bs-toggle="dropdown">
                        <img id="navbar-user-avatar" src="https://ui-avatars.com/api/?name=User&background=0d6efd&color=fff" alt="User" class="rounded-circle border" style="height: 36px; width: 36px; object-fit: cover;">
                        <div class="d-none d-md-block text-start">
                            <div class="fw-semibold text-truncate" id="navbar-user-name" style="max-width: 120px;">Guest User</div>
                            <div class="small text-secondary text-uppercase" id="navbar-user-role" style="font-size: 0.72rem;">Guest</div>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                        <li><a class="dropdown-item" href="${relativePrefix}${roleName}/profile.html"><i class="fas fa-user-circle me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="${relativePrefix}${roleName}/settings.html"><i class="fas fa-cog me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" onclick="db.logout(); window.location.href='${relativePrefix}login.html'"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    `;
};

const SIDEBAR_HTML = (role, activePage, level = 0) => {
    const relativePrefix = level === 1 ? '../' : level === 2 ? '../../' : '';
    let menu = '';
    
    if (role === 'admin') {
        menu = `
        <li class="${activePage === 'dashboard' ? 'active' : ''}"><a href="${relativePrefix}admin/dashboard.html"><i class="fas fa-columns"></i> Dashboard</a></li>
        <li class="${activePage === 'analytics' ? 'active' : ''}"><a href="${relativePrefix}admin/analytics.html"><i class="fas fa-chart-line"></i> Analytics Charts</a></li>
        <li class="${activePage === 'appointments' ? 'active' : ''}"><a href="${relativePrefix}admin/appointments.html"><i class="fas fa-calendar-alt"></i> Appointments Log</a></li>
        <li class="${activePage === 'doctors' ? 'active' : ''}"><a href="${relativePrefix}admin/doctors.html"><i class="fas fa-user-md"></i> Doctors CRUD</a></li>
        <li class="${activePage === 'patients' ? 'active' : ''}"><a href="${relativePrefix}admin/patients.html"><i class="fas fa-user-injured"></i> Patients CRUD</a></li>
        <li class="${activePage === 'hospitals' ? 'active' : ''}"><a href="${relativePrefix}admin/hospitals.html"><i class="fas fa-hospital"></i> Hospital Management</a></li>
        <li class="${activePage === 'clinics' ? 'active' : ''}"><a href="${relativePrefix}admin/clinics.html"><i class="fas fa-clinic-medical"></i> Clinics / Branches</a></li>
        <li class="${activePage === 'departments' ? 'active' : ''}"><a href="${relativePrefix}admin/departments.html"><i class="fas fa-stethoscope"></i> Departments</a></li>
        <li class="${activePage === 'beds' ? 'active' : ''}"><a href="${relativePrefix}admin/beds.html"><i class="fas fa-bed"></i> Bed Management</a></li>
        <li class="${activePage === 'ot' ? 'active' : ''}"><a href="${relativePrefix}admin/ot.html"><i class="fas fa-syringe"></i> OT Schedules</a></li>
        <li class="${activePage === 'pharmacy' ? 'active' : ''}"><a href="${relativePrefix}admin/pharmacy.html"><i class="fas fa-prescription-bottle-medical"></i> Pharmacy Stock</a></li>
        <li class="${activePage === 'laboratory' ? 'active' : ''}"><a href="${relativePrefix}admin/laboratory.html"><i class="fas fa-flask"></i> Laboratory Tests</a></li>
        <li class="${activePage === 'billing' ? 'active' : ''}"><a href="${relativePrefix}admin/billing.html"><i class="fas fa-file-invoice-dollar"></i> Billing Management</a></li>
        <li class="${activePage === 'payments' ? 'active' : ''}"><a href="${relativePrefix}admin/payments.html"><i class="fas fa-wallet"></i> Payments Log</a></li>
        <li class="${activePage === 'reports' ? 'active' : ''}"><a href="${relativePrefix}admin/reports.html"><i class="fas fa-file-pdf"></i> Reports Centre</a></li>
        <li class="${activePage === 'revenue' ? 'active' : ''}"><a href="${relativePrefix}admin/revenue.html"><i class="fas fa-coins"></i> Revenue Log</a></li>
        <li class="${activePage === 'attendance' ? 'active' : ''}"><a href="${relativePrefix}admin/attendance.html"><i class="fas fa-user-clock"></i> Attendance Audit</a></li>
        <li class="${activePage === 'verification' ? 'active' : ''}"><a href="${relativePrefix}admin/verification.html"><i class="fas fa-shield-alt"></i> Identity Audits</a></li>
        <li class="${activePage === 'audit-logs' ? 'active' : ''}"><a href="${relativePrefix}admin/audit-logs.html"><i class="fas fa-history"></i> Audit Logs History</a></li>
        <li class="${activePage === 'notifications' ? 'active' : ''}"><a href="${relativePrefix}admin/notifications.html"><i class="fas fa-bell"></i> Notifications Log</a></li>
        `;
    } else if (role === 'doctor') {
        menu = `
        <li class="${activePage === 'dashboard' ? 'active' : ''}"><a href="${relativePrefix}doctor/dashboard.html"><i class="fas fa-columns"></i> Dashboard</a></li>
        <li class="${activePage === 'appointments' ? 'active' : ''}"><a href="${relativePrefix}doctor/appointments.html"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li class="${activePage === 'patients' ? 'active' : ''}"><a href="${relativePrefix}doctor/patients.html"><i class="fas fa-user-injured"></i> Patients List</a></li>
        <li class="${activePage === 'prescriptions' ? 'active' : ''}"><a href="${relativePrefix}doctor/prescriptions.html"><i class="fas fa-prescription-bottle-medical"></i> Prescriptions</a></li>
        <li class="${activePage === 'medical-history' ? 'active' : ''}"><a href="${relativePrefix}doctor/medical-history.html"><i class="fas fa-notes-medical"></i> Medical History</a></li>
        <li class="${activePage === 'video-consultation' ? 'active' : ''}"><a href="${relativePrefix}doctor/video-consultation.html"><i class="fas fa-video"></i> Video Consultation</a></li>
        <li class="${activePage === 'attendance' ? 'active' : ''}"><a href="${relativePrefix}doctor/attendance.html"><i class="fas fa-clock"></i> Proximity Attendance</a></li>
        <li class="${activePage === 'leave' ? 'active' : ''}"><a href="${relativePrefix}doctor/leave.html"><i class="fas fa-plane-departure"></i> Leave Request</a></li>
        <li class="${activePage === 'calendar' ? 'active' : ''}"><a href="${relativePrefix}doctor/calendar.html"><i class="fas fa-calendar-alt"></i> Availability Calendar</a></li>
        `;
    } else if (role === 'patient') {
        menu = `
        <li class="${activePage === 'dashboard' ? 'active' : ''}"><a href="${relativePrefix}patient/dashboard.html"><i class="fas fa-columns"></i> Dashboard</a></li>
        <li class="${activePage === 'appointments' ? 'active' : ''}"><a href="${relativePrefix}patient/appointments.html"><i class="fas fa-calendar-check"></i> My Appointments</a></li>
        <li class="${activePage === 'book-appointment' ? 'active' : ''}"><a href="${relativePrefix}patient/book-appointment.html"><i class="fas fa-calendar-plus"></i> Book Appointment</a></li>
        <li class="${activePage === 'family' ? 'active' : ''}"><a href="${relativePrefix}patient/family.html"><i class="fas fa-users"></i> Family Accounts</a></li>
        <li class="${activePage === 'timeline' ? 'active' : ''}"><a href="${relativePrefix}patient/timeline.html"><i class="fas fa-stream"></i> Health Timeline</a></li>
        <li class="${activePage === 'medical-history' ? 'active' : ''}"><a href="${relativePrefix}patient/medical-history.html"><i class="fas fa-notes-medical"></i> Medical History</a></li>
        <li class="${activePage === 'prescriptions' ? 'active' : ''}"><a href="${relativePrefix}patient/prescriptions.html"><i class="fas fa-prescription-bottle-medical"></i> Prescriptions</a></li>
        <li class="${activePage === 'vaccinations' ? 'active' : ''}"><a href="${relativePrefix}patient/vaccinations.html"><i class="fas fa-syringe"></i> Vaccination Records</a></li>
        <li class="${activePage === 'allergies' ? 'active' : ''}"><a href="${relativePrefix}patient/allergies.html"><i class="fas fa-allergies"></i> Allergy Records</a></li>
        <li class="${activePage === 'lab-reports' ? 'active' : ''}"><a href="${relativePrefix}patient/lab-reports.html"><i class="fas fa-flask"></i> Lab Reports</a></li>
        <li class="${activePage === 'payments' ? 'active' : ''}"><a href="${relativePrefix}patient/payments.html"><i class="fas fa-wallet"></i> Payments & Billing</a></li>
        <li class="${activePage === 'insurance' ? 'active' : ''}"><a href="${relativePrefix}patient/insurance.html"><i class="fas fa-id-card"></i> Insurance & Health Card</a></li>
        <li class="${activePage === 'notifications' ? 'active' : ''}"><a href="${relativePrefix}patient/notifications.html"><i class="fas fa-bell"></i> Notifications Log</a></li>
        <li class="${activePage === 'video-consultation' ? 'active' : ''}"><a href="${relativePrefix}patient/video-consultation.html"><i class="fas fa-video"></i> Video Consultation</a></li>
        `;
    } else if (role === 'doctor_admin') {
        menu = `
        <li class="${activePage === 'dashboard' ? 'active' : ''}"><a href="${relativePrefix}doctor-admin/dashboard.html"><i class="fas fa-columns"></i> Dashboard</a></li>
        <li class="${activePage === 'appointments' ? 'active' : ''}"><a href="${relativePrefix}doctor-admin/appointments.html"><i class="fas fa-calendar-check"></i> Manage Appointments</a></li>
        <li class="${activePage === 'prescriptions' ? 'active' : ''}"><a href="${relativePrefix}doctor-admin/prescriptions.html"><i class="fas fa-file-prescription"></i> Digital Rx Prescriptions</a></li>
        <li class="${activePage === 'attendance' ? 'active' : ''}"><a href="${relativePrefix}doctor-admin/attendance.html"><i class="fas fa-clock"></i> Duty Attendance</a></li>
        <li class="${activePage === 'profile' ? 'active' : ''}"><a href="${relativePrefix}doctor-admin/profile.html"><i class="fas fa-user-md"></i> Update Profile</a></li>
        `;
    }

    return `
    <nav id="sidebar" class="bg-dark text-white">
        <div class="sidebar-header d-flex flex-column align-items-center py-4 border-bottom border-secondary text-center">
            <img src="${relativePrefix}assets/images/logo.png" alt="Logo" class="mb-2 brand-logo-img" style="height: 48px; width: 48px; object-fit: cover;" onerror="this.src='${relativePrefix}favicon.ico'">
            <h6 class="mb-0 text-white font-weight-bold" style="font-family: 'Plus Jakarta Sans', sans-serif;">Health Care System</h6>
            <small class="sidebar-logo-sub text-muted" style="font-size:0.7rem;">Powered by Deep Technologies</small>
        </div>
        <ul class="list-unstyled components">
            ${menu}
            <li class="mt-4 border-top border-secondary pt-3">
                <a href="#" onclick="db.logout(); window.location.href='${relativePrefix}login.html'" class="text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </li>
        </ul>
    </nav>
    `;
};

const FOOTER_HTML = () => {
    return `
    <!-- Footer -->
    <footer class="bg-white text-center py-4 mt-auto border-top w-100">
        <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center px-4">
            <p class="text-muted mb-0 small">&copy; 2026 Health Care Appointment System. All Rights Reserved.</p>
            <p class="text-muted mb-0 small mt-2 mt-sm-0">
                Powered by <strong>Deep Technologies</strong> | <span class="badge bg-secondary">Version 1.0 Enterprise</span>
            </p>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    `;
};

const EXPORT_BUTTONS_HTML = (reportTitle = 'Report') => {
    return `
    <div class="d-flex gap-2 flex-wrap mb-3 print-hide">
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i>Print</button>
        <button class="btn btn-sm btn-outline-primary" onclick="alert('Exporting ${reportTitle} as PDF...')"><i class="fas fa-file-pdf me-1"></i>Download PDF</button>
        <button class="btn btn-sm btn-outline-success" onclick="alert('Exporting ${reportTitle} as Excel...')"><i class="fas fa-file-excel me-1"></i>Download Excel</button>
        <button class="btn btn-sm btn-outline-info" onclick="alert('Exporting ${reportTitle} as CSV...')"><i class="fas fa-file-csv me-1"></i>Download CSV</button>
    </div>
    `;
};

const LOADING_ANIMATION = `
<div id="loading-screen" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: var(--bg-primary); z-index: 9999; display: flex; justify-content: center; align-items: center; transition: opacity 0.3s ease;">
    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
        <span class="visually-hidden">Loading...</span>
    </div>
</div>
`;

const BUILD_DASHBOARD_PAGE = (role, title, activePage, level, contentBody, inlineJS = '') => {
    return `<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    ${COMMON_HEAD(title, level)}
    <style>
        @media print {
            .print-hide, #sidebar, .top-navbar, .breadcrumb { display: none !important; }
            #content { width: 100% !important; margin: 0 !important; padding: 0 !important; }
            body { background: white !important; color: black !important; }
        }
    </style>
</head>
<body>
    ${LOADING_ANIMATION}
    <div class="wrapper">
        ${SIDEBAR_HTML(role, activePage, level)}
        
        <div id="content">
            ${TOPBAR_HTML(role, level)}
            
            <div class="container-fluid p-4">
                <nav aria-label="breadcrumb" class="mb-4 print-hide">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="#" class="text-decoration-none">${role.toUpperCase()}</a></li>
                        <li class="breadcrumb-item active" aria-current="page">${title}</li>
                    </ol>
                </nav>
                
                ${contentBody}
            </div>
            
            ${FOOTER_HTML()}
        </div>
    </div>
    
    <script>
        const session = db.requireRole(['${role}'], '${level === 1 ? '../' : level === 2 ? '../../' : ''}login.html');
        if (session) {
            ${inlineJS}
        }
    </script>
</body>
</html>`;
};

const BUILD_PUBLIC_NAV = (activeNav) => {
    return `
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.html">
                <img src="assets/images/logo.png" alt="Logo" class="me-2 brand-logo-img" style="height: 38px; width: 38px; object-fit: cover;" onerror="this.src='favicon.ico'">
                <div>
                    <h5 class="fw-bold mb-0 text-primary">Health Care Appointment System</h5>
                    <small class="text-muted d-block" style="font-size: 0.7rem; font-weight: 500;">Powered by Deep Technologies</small>
                </div>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-2">
                    <li class="nav-item"><a class="nav-link ${activeNav === 'home' ? 'active' : ''}" href="index.html">Home</a></li>
                    <li class="nav-item"><a class="nav-link ${activeNav === 'about' ? 'active' : ''}" href="about.html">About</a></li>
                    <li class="nav-item"><a class="nav-link ${activeNav === 'departments' ? 'active' : ''}" href="departments.html">Departments</a></li>
                    <li class="nav-item"><a class="nav-link ${activeNav === 'doctors' ? 'active' : ''}" href="doctors.html">Doctors</a></li>
                    <li class="nav-item"><a class="nav-link ${activeNav === 'hospitals' ? 'active' : ''}" href="hospitals.html">Hospitals</a></li>
                    <li class="nav-item"><a class="nav-link ${activeNav === 'services' ? 'active' : ''}" href="services.html">Services</a></li>
                    <li class="nav-item"><a class="nav-link ${activeNav === 'contact' ? 'active' : ''}" href="contact.html">Contact</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-outline-primary px-4" href="login.html">Login</a></li>
                    <li class="nav-item"><a class="btn btn-primary px-4 text-white" href="register.html">Sign Up</a></li>
                </ul>
            </div>
        </div>
    </nav>
    `;
};

const BUILD_PUBLIC_PAGE = (title, activeNav, bodyHTML) => {
    return `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD(title, 0)}
</head>
<body>
    ${LOADING_ANIMATION}
    ${BUILD_PUBLIC_NAV(activeNav)}
    <div class="container py-5">
        ${bodyHTML}
    </div>
    ${FOOTER_HTML()}
</body>
</html>`;
};

// ----------------------------------------------------
// PAGE CONTENT DATA STRINGS
// ----------------------------------------------------

const chatbotContent = `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('AI Health Assistant', 0)}
</head>
<body>
    ${LOADING_ANIMATION}
    ${BUILD_PUBLIC_NAV('')}
    
    <div class="container py-5" style="max-width: 800px;">
        <h3 class="fw-bold text-primary mb-4 text-center"><i class="fas fa-robot me-2"></i>AI Symptom Checker & Health Chatbot</h3>
        <div class="card border-0 shadow-sm p-4">
            <div class="chat-box-container p-3 mb-3 border bg-light rounded" id="chat-messages" style="height:320px; overflow-y:auto;">
                <div class="d-flex mb-3 gap-2 align-items-start">
                    <div class="bg-primary text-white rounded-circle p-2 text-center" style="width: 36px; height: 36px;"><i class="fas fa-robot"></i></div>
                    <div class="bg-white border p-3 rounded text-secondary" style="max-width: 80%;">
                        Hello! I am your AI Health Assistant. Please describe your symptoms (e.g. "chest pain" or "child cough and fever") to receive clinical recommendations and appointment booking suggestions.
                    </div>
                </div>
            </div>
            
            <form id="chat-form">
                <div class="input-group">
                    <input type="text" id="chat-input" class="form-control py-3" placeholder="Describe symptoms..." required>
                    <button type="submit" class="btn btn-primary text-white px-4"><i class="fas fa-paper-plane"></i></button>
                </div>
            </form>
        </div>
    </div>
    ${FOOTER_HTML()}
    <script>
        document.getElementById('chat-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const inputEl = document.getElementById('chat-input');
            const messagesEl = document.getElementById('chat-messages');
            const query = inputEl.value.trim().toLowerCase();
            
            messagesEl.innerHTML += \`
            <div class="d-flex mb-3 gap-2 align-items-start justify-content-end">
                <div class="bg-primary-subtle border text-primary p-3 rounded" style="max-width: 80%;">
                    \${inputEl.value}
                </div>
                <div class="bg-primary-subtle text-primary rounded-circle p-2 text-center" style="width: 36px; height: 36px;"><i class="fas fa-user"></i></div>
            </div>\`;
            
            inputEl.value = '';
            
            setTimeout(() => {
                let response = "Based on symptom details, we suggest booking an appointment with General Medicine.";
                let link = "book-appointment.html";
                
                if (query.includes('chest pain')) {
                    response = "<strong>WARNING:</strong> Chest pain can indicate critical acute cardiovascular distress. We recommend booking an emergency consultation with Dr. Sarah Smith (Cardiology) immediately.";
                } else if (query.includes('cough') || query.includes('fever')) {
                    response = "Based on logs (fever/cough), we suggest consulting Dr. Robert Jones (Pediatrics) or general practitioners.";
                }
                
                messagesEl.innerHTML += \`
                <div class="d-flex mb-3 gap-2 align-items-start">
                    <div class="bg-primary text-white rounded-circle p-2 text-center" style="width: 36px; height: 36px;"><i class="fas fa-robot"></i></div>
                    <div class="bg-white border p-3 rounded text-secondary" style="max-width: 80%;">
                        \${response}
                        <div class="mt-2"><a href="\${link}" class="btn btn-sm btn-primary text-white">Book Consult Now</a></div>
                    </div>
                </div>\`;
                
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }, 800);
        });
    </script>
</body>
</html>`;

const emergencyContent = `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('Emergency SOS', 0)}
</head>
<body>
    ${LOADING_ANIMATION}
    ${BUILD_PUBLIC_NAV('')}
    
    <div class="container py-5 text-center" style="max-width: 800px;">
        <button class="sos-btn btn btn-danger rounded-circle text-white fw-bold d-flex flex-column justify-content-center align-items-center mx-auto mb-4" style="width: 180px; height: 180px; font-size: 1.5rem;" id="btn-sos">
            <i class="fas fa-bell fs-2 mb-2"></i>
            SOS DISPATCH
        </button>
        
        <h4 class="fw-bold text-danger mb-4">Clicking SOS Dispatches Immediate Ambulance to Your Location</h4>
        
        <div class="row g-4 text-start">
            <div class="col-md-6">
                <div class="card p-4 border">
                    <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-phone-alt me-2 text-danger"></i>Emergency Contact Directory</h5>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><strong>Emergency SOS:</strong> 108 / 112</li>
                        <li class="mb-2"><strong>Madhapur ICU Desk:</strong> 555-9988</li>
                        <li><strong>Deep Technologies Help:</strong> 555-9000</li>
                    </ul>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card p-4 border">
                    <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-ambulance me-2 text-danger"></i>Active Dispatch Queue</h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Severity</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="emergency-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    ${FOOTER_HTML()}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            window.renderEmergencies = function() {
                const emg = db.get('emergencies');
                const tbody = document.getElementById('emergency-tbody');
                tbody.innerHTML = '';
                emg.forEach(e => {
                    tbody.innerHTML += \`
                    <tr>
                        <td>\${e.patient_name}</td>
                        <td><span class="badge bg-danger text-white">\${e.severity}</span></td>
                        <td class="small text-secondary">\${e.status.replace('_', ' ')}</td>
                    </tr>\`;
                });
            };

            document.getElementById('btn-sos').addEventListener('click', function() {
                const loc = prompt('Please enter your emergency location:');
                if (loc) {
                    db.insert('emergencies', {
                        patient_name: 'SOS Trigger Patient',
                        contact: '555-0000',
                        location: loc,
                        status: 'ambulance_dispatched',
                        severity: 'critical'
                    });
                    alert('Ambulance dispatched! ETA: 8 minutes.');
                    renderEmergencies();
                }
            });

            renderEmergencies();
        });
    </script>
</body>
</html>`;

const adminDashBody = `
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card p-3 border-0 shadow-sm text-center bg-primary-subtle text-primary border-primary-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Active Hospitals</span>
            <h3 class="fw-bold mb-0" id="hosp-count">0</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-0 shadow-sm text-center bg-success-subtle text-success border-success-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Registered Doctors</span>
            <h3 class="fw-bold mb-0" id="doc-count">0</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-0 shadow-sm text-center bg-warning-subtle text-warning border-warning-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">OPD Appointments</span>
            <h3 class="fw-bold mb-0" id="appt-count">0</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-0 shadow-sm text-center bg-danger-subtle text-danger border-danger-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Gross Revenue</span>
            <h3 class="fw-bold mb-0" id="rev-sum">$0.00</h3>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card p-4 border border-secondary">
            <h5 class="fw-bold mb-3"><i class="fas fa-bed me-2 text-danger"></i>Beds & ICU Allocation</h5>
            <p class="text-secondary small">ICU Occupancy: <span id="icu-beds-occup">0</span> beds filled.</p>
            <div class="progress mb-3" style="height: 20px;">
                <div class="progress-bar bg-danger" id="icu-progress" role="progressbar" style="width: 0%">0%</div>
            </div>
            <a href="beds.html" class="btn btn-sm btn-outline-danger">Manage Bed Allocation</a>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-4 border border-secondary">
            <h5 class="fw-bold mb-3"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Active Emergency SOS Calls</h5>
            <p class="text-secondary small">Pending SOS critical triage: <span id="emg-count">0</span> dispatches.</p>
            <a href="audit-logs.html" class="btn btn-sm btn-outline-warning">View Emergency Logs</a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">OPD Scheduling & Patient Registries</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="dash-appt-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminDashJS = `
    const hosp = db.get('hospitals');
    const docs = db.get('doctors');
    const appts = db.get('appointments');
    const pay = db.get('payments');
    const beds = db.get('beds');
    const emg = db.get('emergencies');

    document.getElementById('hosp-count').textContent = hosp.length;
    document.getElementById('doc-count').textContent = docs.length;
    document.getElementById('appt-count').textContent = appts.length;
    
    const revenue = pay.reduce((sum, p) => sum + parseFloat(p.amount), 0);
    document.getElementById('rev-sum').textContent = '$' + revenue.toFixed(2);
    
    const icuTotal = beds.filter(b => b.type === 'ICU');
    const icuOccupied = icuTotal.filter(b => b.status === 'occupied').length;
    document.getElementById('icu-beds-occup').textContent = icuOccupied + ' / ' + icuTotal.length;
    const progressWidth = icuTotal.length > 0 ? (icuOccupied / icuTotal.length) * 100 : 0;
    document.getElementById('icu-progress').style.width = progressWidth + '%';
    document.getElementById('icu-progress').textContent = Math.round(progressWidth) + '%';
    
    document.getElementById('emg-count').textContent = emg.length;

    const tbody = document.getElementById('dash-appt-tbody');
    appts.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold">Patient #\${a.patient_id}</td>
            <td>Dr. Smith</td>
            <td>\${a.appointment_date}</td>
            <td>\${a.appointment_time}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle">\${a.status}</span></td>
        </tr>\`;
    });
`;

const adminAnalyticsBody = `
${EXPORT_BUTTONS_HTML('Revenue and Appointments Charts')}
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 border">
            <h5 class="fw-bold mb-4">Daily Revenue Trends</h5>
            <canvas id="revChart" style="height: 300px;"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 border">
            <h5 class="fw-bold mb-4">OPD Consultations by Specialty</h5>
            <canvas id="apptChart" style="height: 300px;"></canvas>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
`;

const adminAnalyticsJS = `
    const ctx = document.getElementById('revChart');
    if(ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Revenue ($)',
                    data: [1200, 1900, 3000, 500, 2000, 3500, 4200],
                    borderColor: '#0066cc',
                    borderWidth: 3,
                    fill: false
                }]
            }
        });
    }
    const ctxAppt = document.getElementById('apptChart');
    if(ctxAppt) {
        new Chart(ctxAppt, {
            type: 'bar',
            data: {
                labels: ['Cardiology', 'Pediatrics', 'Orthopedics', 'Dermatology'],
                datasets: [{
                    label: 'Appointments',
                    data: [45, 82, 38, 29],
                    backgroundColor: '#10b981'
                }]
            }
        });
    }
`;

const adminApptsBody = `
${EXPORT_BUTTONS_HTML('OPD Appointment Schedules')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">All Hospital Appointments</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Specialty</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="appts-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminApptsJS = `
    const list = db.get('appointments');
    const tbody = document.getElementById('appts-tbody');
    list.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-bold text-dark">Patient #\${a.patient_id}</td>
            <td>Cardiology</td>
            <td>\${a.appointment_date}</td>
            <td>\${a.appointment_time}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">\text-dark \${a.status}</span></td>
        </tr>\`;
    });
`;

const adminDocsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Doctor Management Console</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Doctor ID</th>
                    <th>Name</th>
                    <th>Specialty</th>
                    <th>Contact</th>
                    <th>Fee</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="docs-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminDocsJS = `
    const list = db.get('doctors');
    const tbody = document.getElementById('docs-tbody');
    list.forEach(d => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\${db.getUID('doctors', d.id)}</td>
            <td class="fw-semibold">Dr. \${d.first_name} \${d.last_name}</td>
            <td>\${d.specialization}</td>
            <td>\${d.phone}</td>
            <td class="fw-bold">\$\${parseFloat(d.consultation_fee).toFixed(2)}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle">\${d.status}</span></td>
        </tr>\`;
    });
`;

const adminPatientsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Patient Management Console</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>DOB</th>
                    <th>Blood Group</th>
                </tr>
            </thead>
            <tbody id="patients-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminPatientsJS = `
    const list = db.get('patients');
    const tbody = document.getElementById('patients-tbody');
    list.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\${db.getUID('patients', p.id)}</td>
            <td class="fw-semibold">\${p.first_name} \${p.last_name}</td>
            <td>\${p.phone}</td>
            <td>\${p.dob}</td>
            <td><span class="badge bg-secondary">\text-dark \${p.blood_group}</span></td>
        </tr>\`;
    });
`;

const adminHospBody = `
${EXPORT_BUTTONS_HTML('Hospital Profiles Report')}
<div class="card border-0 shadow-sm p-4 mb-4">
    <h5 class="fw-bold mb-4"><i class="fas fa-plus-circle me-1 text-primary"></i>Register Enterprise Hospital</h5>
    <form id="hospital-create-form" onsubmit="event.preventDefault(); alert('Hospital registered successfully!'); this.reset();">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-bold">Hospital Name</label>
                <input type="text" class="form-control" placeholder="Deep Technologies General Hospital" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Owner Name</label>
                <input type="text" class="form-control" placeholder="Deep Tech Pvt Ltd" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Established Year</label>
                <input type="number" class="form-control" placeholder="2018" required>
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-bold">License Number</label>
                <input type="text" class="form-control" placeholder="LIC-90284" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Registration Number</label>
                <input type="text" class="form-control" placeholder="REG-812739" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Category</label>
                <input type="text" class="form-control" placeholder="Multi-Specialty" required>
            </div>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label small fw-bold">District</label>
                <input type="text" class="form-control" placeholder="Rangareddy" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">State</label>
                <input type="text" class="form-control" placeholder="Telangana" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Latitude</label>
                <input type="text" class="form-control" placeholder="17.4485" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Longitude</label>
                <input type="text" class="form-control" placeholder="78.3741" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary text-white py-2 px-4 fw-bold">Add Hospital Profile</button>
    </form>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Active Hospital profiles</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Hospital ID</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Owner</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="hospitals-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminHospJS = `
    const list = db.get('hospitals');
    const tbody = document.getElementById('hospitals-tbody');
    list.forEach(h => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\${h.code}</td>
            <td class="fw-bold">\${h.name}</td>
            <td>\text-dark \text-dark \${h.type}</td>
            <td>\${h.owner}</td>
            <td class="small text-secondary">\${h.address}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary" onclick="alert('Viewing hospital profile...');"><i class="fas fa-eye"></i></button>
            </td>
        </tr>\`;
    });
`;

const adminClinicsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Clinics & Hospital Branches</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Branch ID</th>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Contact</th>
                    <th>GPS Coordinates</th>
                </tr>
            </thead>
            <tbody id="clinics-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminClinicsJS = `
    const list = db.get('hospital_branches');
    const tbody = document.getElementById('clinics-tbody');
    list.forEach(c => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-bold">BRN-0\${c.id}</td>
            <td class="fw-semibold text-dark">\${c.name}</td>
            <td>\${c.address}</td>
            <td>\${c.phone}</td>
            <td class="small font-monospace text-secondary">\${c.lat}&deg; N, \${c.lng}&deg; E</td>
        </tr>\`;
    });
`;

const adminDeptsBody = `
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 bg-primary text-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-55 small mb-1">Total Departments</h6>
                    <h3 class="fw-bold mb-0" id="stat-total-depts">0</h3>
                </div>
                <div class="fs-1 text-white-50"><i class="fas fa-stethoscope"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 bg-info text-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-55 small mb-1">Clinical Specialties</h6>
                    <h3 class="fw-bold mb-0" id="stat-clinical-depts">0</h3>
                </div>
                <div class="fs-1 text-white-50"><i class="fas fa-heartbeat"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 bg-success text-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-55 small mb-1">Diagnostics</h6>
                    <h3 class="fw-bold mb-0" id="stat-diagnostic-depts">0</h3>
                </div>
                <div class="fs-1 text-white-50"><i class="fas fa-flask"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 bg-warning text-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-55 small mb-1">Support Services</h6>
                    <h3 class="fw-bold mb-0" id="stat-support-depts">0</h3>
                </div>
                <div class="fs-1 text-white-50"><i class="fas fa-hand-holding-medical"></i></div>
            </div>
        </div>
    </div>
</div>

\${EXPORT_BUTTONS_HTML('Departments Report')}

<div class="card border-0 shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h5 class="fw-bold mb-0">Department Management Console</h5>
        <button class="btn btn-primary d-flex align-items-center gap-2 btn-sm px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#addDeptModal">
            <i class="fas fa-plus"></i> Add Department
        </button>
    </div>

    <!-- Search & Filter Controls -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="dept-search-input" class="form-control border-start-0" placeholder="Search departments by name...">
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <select id="dept-filter-type" class="form-select form-select-sm">
                <option value="all">All Domains / Types</option>
                <option value="clinical">Clinical Departments</option>
                <option value="diagnostic">Diagnostic Departments</option>
                <option value="support">Support Departments</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Dept ID</th>
                    <th>Name</th>
                    <th>Domain / Type</th>
                    <th>Description</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="depts-tbody"></tbody>
        </table>
    </div>
    
    <!-- Empty State -->
    <div id="no-depts-message" class="text-center py-5 d-none">
        <i class="fas fa-folder-open text-muted fs-1 mb-3"></i>
        <h6 class="fw-bold">No departments found</h6>
        <p class="text-muted small">Try refining your search keyword or filter domain.</p>
    </div>
</div>

<!-- Add Department Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1" aria-labelledby="addDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold" id="addDeptModalLabel" style="font-size: 1.1rem;"><i class="fas fa-plus-circle me-2"></i>Add Department</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="add-dept-form">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Department Name</label>
                        <input type="text" class="form-control" id="add-dept-name" placeholder="e.g. Cardiology" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Domain / Type</label>
                        <select class="form-select" id="add-dept-type" required>
                            <option value="clinical">Clinical</option>
                            <option value="diagnostic">Diagnostic</option>
                            <option value="support">Support</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Description</label>
                        <textarea class="form-control" id="add-dept-desc" rows="3" placeholder="Provide details about department scope..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">Add Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Department Modal -->
<div class="modal fade" id="editDeptModal" tabindex="-1" aria-labelledby="editDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark py-3">
                <h5 class="modal-title fw-bold" id="editDeptModalLabel" style="font-size: 1.1rem;"><i class="fas fa-edit me-2"></i>Edit Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="edit-dept-form">
                <input type="hidden" id="edit-dept-id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Department Name</label>
                        <input type="text" class="form-control" id="edit-dept-name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Domain / Type</label>
                        <select class="form-select" id="edit-dept-type" required>
                            <option value="clinical">Clinical</option>
                            <option value="diagnostic">Diagnostic</option>
                            <option value="support">Support</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Description</label>
                        <textarea class="form-control" id="edit-dept-desc" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm rounded-pill px-3">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
`;

const adminDeptsJS = `
    function updateStats(list) {
        const total = list.length;
        const clinical = list.filter(d => d.type === 'clinical').length;
        const diagnostic = list.filter(d => d.type === 'diagnostic').length;
        const support = list.filter(d => d.type === 'support').length;

        document.getElementById('stat-total-depts').textContent = total;
        document.getElementById('stat-clinical-depts').textContent = clinical;
        document.getElementById('stat-diagnostic-depts').textContent = diagnostic;
        document.getElementById('stat-support-depts').textContent = support;
    }

    function renderDepts() {
        const list = db.get('departments');
        updateStats(list);

        const tbody = document.getElementById('depts-tbody');
        const emptyState = document.getElementById('no-depts-message');
        const query = document.getElementById('dept-search-input').value.toLowerCase();
        const filterType = document.getElementById('dept-filter-type').value;

        tbody.innerHTML = '';

        const filtered = list.filter(d => {
            const matchesSearch = d.name.toLowerCase().includes(query) || d.description.toLowerCase().includes(query);
            const matchesType = filterType === 'all' || d.type === filterType;
            return matchesSearch && matchesType;
        });

        if (filtered.length === 0) {
            emptyState.classList.remove('d-none');
        } else {
            emptyState.classList.add('d-none');
        }

        filtered.forEach(d => {
            let badgeClass = 'bg-secondary';
            if (d.type === 'clinical') badgeClass = 'bg-primary-subtle text-primary border border-primary-subtle';
            else if (d.type === 'diagnostic') badgeClass = 'bg-success-subtle text-success border border-success-subtle';
            else if (d.type === 'support') badgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';

            tbody.innerHTML += \`
            <tr>
                <td class="font-monospace fw-bold text-secondary">\${db.getUID('departments', d.id)}</td>
                <td class="fw-bold text-dark">\${d.name}</td>
                <td class="text-uppercase small"><span class="badge \${badgeClass}">\${d.type}</span></td>
                <td class="small text-secondary text-wrap" style="max-width: 350px;">\${d.description}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editDept(\${d.id})"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteDept(\${d.id})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>\`;
        });
    }

    document.getElementById('dept-search-input').addEventListener('input', renderDepts);
    document.getElementById('dept-filter-type').addEventListener('change', renderDepts);

    document.getElementById('add-dept-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const name = document.getElementById('add-dept-name').value.trim();
        const type = document.getElementById('add-dept-type').value;
        const description = document.getElementById('add-dept-desc').value.trim();

        if (name && type && description) {
            db.insert('departments', { name, type, description });
            alert('Department added successfully!');
            document.getElementById('add-dept-form').reset();
            
            const modalEl = document.getElementById('addDeptModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.hide();
            
            renderDepts();
        }
    });

    window.editDept = function(id) {
        const list = db.get('departments');
        const dept = list.find(d => d.id === id);
        if (dept) {
            document.getElementById('edit-dept-id').value = dept.id;
            document.getElementById('edit-dept-name').value = dept.name;
            document.getElementById('edit-dept-type').value = dept.type;
            document.getElementById('edit-dept-desc').value = dept.description;

            const modalEl = document.getElementById('editDeptModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    document.getElementById('edit-dept-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('edit-dept-id').value;
        const name = document.getElementById('edit-dept-name').value.trim();
        const type = document.getElementById('edit-dept-type').value;
        const description = document.getElementById('edit-dept-desc').value.trim();

        if (id && name && type && description) {
            db.update('departments', id, { name, type, description });
            alert('Department updated successfully!');
            
            const modalEl = document.getElementById('editDeptModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            
            renderDepts();
        }
    });

    window.deleteDept = function(id) {
        if (confirm('Are you sure you want to delete this department? This action cannot be undone.')) {
            db.delete('departments', id);
            alert('Department deleted successfully!');
            renderDepts();
        }
    };

    renderDepts();
`;

const adminPharmacyBody = `
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card p-4 border border-warning h-100">
            <h5 class="fw-bold text-warning mb-3"><i class="fas fa-barcode me-1"></i>Barcode Scanner Simulator</h5>
            <p class="text-secondary small">Simulate scanning prescription barcodes to dispense medicines.</p>
            <button class="btn btn-outline-warning btn-sm" id="btn-mock-scan"><i class="fas fa-camera me-1"></i>Scan Prescription Barcode</button>
            <div id="mock-scanner-view" class="d-none mt-3 p-3 bg-dark text-white rounded text-center position-relative" style="height:120px; overflow:hidden;">
                <div class="laser-line-pulse" style="position:absolute; left:0; width:100%; height:2px; background:red; animation: scan-laser 2s infinite;"></div>
                <small class="text-white-50"><i class="fas fa-video me-1"></i>Simulated Camera Feed...</small>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-4 border border-danger h-100">
            <h5 class="fw-bold text-danger mb-3"><i class="fas fa-prescription-bottle-medical me-1"></i>Low Stock PO Generator</h5>
            <p class="text-secondary small">Low stock medicines trigger purchase orders dynamically.</p>
            <button class="btn btn-outline-danger btn-sm" onclick="alert('Purchase Order PO-90284 generated and sent to Astra Biotech!');"><i class="fas fa-file-invoice me-1"></i>Generate Purchase Order</button>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Pharmacy Medicine Inventory</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Medicine Name</th>
                    <th>Stock</th>
                    <th>Expiry Date</th>
                    <th>Supplier</th>
                    <th>Price</th>
                    <th>Alerts</th>
                </tr>
            </thead>
            <tbody id="pharm-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminPharmacyJS = `
    const list = db.get('medicines');
    const tbody = document.getElementById('pharm-tbody');
    list.forEach(m => {
        const isLow = m.stock_qty < 50;
        const isExpiredSoon = m.expiry_date.includes('2026-07');
        
        let alertBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle">Normal</span>';
        if (isExpiredSoon) {
            alertBadge = '<span class="badge bg-warning text-dark border border-warning">Expiring Soon</span>';
        } else if (isLow) {
            alertBadge = '<span class="badge bg-danger text-white">Low Stock</span>';
        }
        
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold text-dark">\${m.name}</td>
            <td><span class="badge \${isLow ? 'bg-danger text-white' : 'bg-success-subtle text-success'} px-2 py-1">\${m.stock_qty} Units</span></td>
            <td>\${m.expiry_date}</td>
            <td>\${m.supplier_name}</td>
            <td class="fw-bold">\$\${parseFloat(m.price).toFixed(2)}</td>
            <td>\${alertBadge}</td>
        </tr>\`;
    });

    document.getElementById('btn-mock-scan').addEventListener('click', function() {
        const scanner = document.getElementById('mock-scanner-view');
        scanner.classList.remove('d-none');
        setTimeout(() => {
            scanner.classList.add('d-none');
            alert('Scanned barcode successfully: Rx_178392019482_8122. Medicine: Lisinopril 10mg. Stock dispelled.');
        }, 3000);
    });
`;

const adminLabBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Laboratory tests & Diagnostics</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Test ID</th>
                    <th>Test Name</th>
                    <th>Category</th>
                    <th>Cost</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="lab-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminLabJS = `
    const list = db.get('lab_tests');
    const tbody = document.getElementById('lab-tbody');
    list.forEach(t => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-bold text-secondary">LAB-0\${t.id}</td>
            <td class="fw-bold text-dark">\${t.name}</td>
            <td>Hematology</td>
            <td class="fw-bold text-success">\$\${parseFloat(t.cost).toFixed(2)}</td>
            <td><button class="btn btn-sm btn-outline-primary" onclick="alert('Viewing test settings...');">Configure</button></td>
        </tr>\`;
    });
`;

const adminBillingBody = `
${EXPORT_BUTTONS_HTML('GST Invoices Log')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">GST Billing & Refund Manager</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Invoice ID</th>
                    <th>Patient</th>
                    <th>Net Amount</th>
                    <th>GST (CGST/SGST)</th>
                    <th>Gross Total</th>
                    <th>Status</th>
                    <th>Refund</th>
                </tr>
            </thead>
            <tbody id="billing-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminBillingJS = `
    const list = db.get('payments');
    const tbody = document.getElementById('billing-tbody');
    list.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\${db.getUID('billing', p.id)}</td>
            <td>Patient #\${p.patient_id}</td>
            <td>\$\${parseFloat(p.amount).toFixed(2)}</td>
            <td>\$\${parseFloat(p.cgst).toFixed(2)} / \$\${parseFloat(p.sgst).toFixed(2)}</td>
            <td class="fw-bold text-success">\$\${parseFloat(p.gross).toFixed(2)}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle" id="status-\${p.id}">\${p.status}</span></td>
            <td><button class="btn btn-sm btn-outline-danger" onclick="refundBill(\text-dark \${p.id})"><i class="fas fa-undo"></i> Refund</button></td>
        </tr>\`;
    });

    window.refundBill = function(id) {
        if(confirm('Are you sure you want to refund this invoice?')) {
            db.update('payments', id, { status: 'refunded' });
            document.getElementById('status-' + id).textContent = 'refunded';
            document.getElementById('status-' + id).className = 'badge bg-danger text-white';
            alert('Invoice refunded successfully!');
        }
    };
`;

const adminPaymentsBody = `
${EXPORT_BUTTONS_HTML('Payments Ledger Log')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Payments Log Ledger</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Method</th>
                    <th>Gross Total</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody id="payments-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminPaymentsJS = `
    const list = db.get('payments');
    const tbody = document.getElementById('payments-tbody');
    list.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-semibold">\${p.transaction_id}</td>
            <td>\${p.payment_method}</td>
            <td class="fw-bold text-success">\$\${parseFloat(p.gross).toFixed(2)}</td>
            <td class="small text-secondary">\${p.paid_at}</td>
        </tr>\`;
    });
`;

const adminReportsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Hospital Reports Center</h5>
    <div class="row g-3 mb-4 print-hide">
        <div class="col-md-4">
            <label class="form-label small fw-bold">Choose Report Range</label>
            <select class="form-select" id="report-range">
                <option value="daily">Daily Report</option>
                <option value="weekly">Weekly Report</option>
                <option value="monthly">Monthly Report</option>
                <option value="annual">Annual Report</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-bold">Report Domain</label>
            <select class="form-select" id="report-domain">
                <option value="hospital">Hospital Report</option>
                <option value="dept">Department Report</option>
                <option value="doc">Doctor Performance Report</option>
                <option value="patient">Patient Statistics</option>
                <option value="rev">Revenue Report</option>
                <option value="bed">Bed Occupancy Report</option>
                <option value="pharm">Pharmacy Report</option>
                <option value="lab">Laboratory Report</option>
                <option value="att">Attendance Report</option>
            </select>
        </div>
    </div>
    ${EXPORT_BUTTONS_HTML('Hospital Summary Report')}
</div>
`;

const adminRevenueBody = `
${EXPORT_BUTTONS_HTML('Revenue Ledger Logs')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Revenue Log</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Net Amount</th>
                    <th>CGST</th>
                    <th>SGST</th>
                    <th>Gross Total</th>
                </tr>
            </thead>
            <tbody id="revenue-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminRevenueJS = `
    const list = db.get('payments');
    const tbody = document.getElementById('revenue-tbody');
    list.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\${db.getUID('payments', p.id)}</td>
            <td>\$\${parseFloat(p.amount).toFixed(2)}</td>
            <td>\$\${parseFloat(p.cgst).toFixed(2)}</td>
            <td>\$\${parseFloat(p.sgst).toFixed(2)}</td>
            <td class="fw-bold text-success">\$\${parseFloat(p.gross).toFixed(2)}</td>
        </tr>\`;
    });
`;

const adminAttendanceBody = `
${EXPORT_BUTTONS_HTML('Staff Attendance Log')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Staff & Doctor Proximity Attendance Log</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Doctor ID</th>
                    <th>Check In Time</th>
                    <th>Check Out Time</th>
                    <th>GPS Coordinates</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="attendance-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminAttendanceJS = `
    const list = db.get('doctor_attendance');
    const tbody = document.getElementById('attendance-tbody');
    list.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-bold text-primary">DOC-0\${a.doctor_id}</td>
            <td>\${a.check_in}</td>
            <td>\${a.check_out || 'Active / On-Duty'}</td>
            <td class="font-monospace small text-secondary">\${a.lat}&deg; N, \${a.lng}&deg; E</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">\${a.status}</span></td>
        </tr>\`;
    });
`;

const adminVerificationBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Doctor License & Identity Audits</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Doc Type</th>
                    <th>Doc Number</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="verification-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminVerificationJS = `
    const list = db.get('verification_requests');
    const tbody = document.getElementById('verification-tbody');
    list.forEach(v => {
        tbody.innerHTML += \`
        <tr>
            <td>User #\${v.user_id}</td>
            <td class="text-uppercase fw-semibold">\${v.document_type}</td>
            <td class="font-monospace text-secondary">\${v.document_number}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">\${v.status}</span></td>
            <td><button class="btn btn-sm btn-outline-success" onclick="alert('Document already approved!')"><i class="fas fa-check-circle"></i> Approved</button></td>
        </tr>\`;
    });
`;

const adminNotificationsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Notifications Dispatch Log</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Channel</th>
                    <th>Recipient</th>
                    <th>Message Details</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="notifications-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminNotificationsJS = `
    const list = db.get('notifications');
    const tbody = document.getElementById('notifications-tbody');
    list.forEach(n => {
        tbody.innerHTML += \`
        <tr>
            <td class="text-uppercase fw-bold"><i class="fas fa-envelope me-1 text-primary"></i>\${n.type}</td>
            <td>\${n.recipient}</td>
            <td class="small text-secondary">\${n.message}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle">\${n.status}</span></td>
        </tr>\`;
    });
`;

const adminSettingsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Enterprise System settings</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card p-3 border mb-3">
                <h6 class="fw-bold text-dark"><i class="fas fa-database me-1"></i>Automatic Database Backup</h6>
                <button class="btn btn-primary text-white btn-sm mt-2" onclick="alert('Simulated Database Backup successful! Save file: backup_sql_2026.sql')">Trigger DB Backup</button>
            </div>
            <div class="card p-3 border">
                <h6 class="fw-bold text-dark"><i class="fas fa-wrench me-1"></i>Maintenance Mode</h6>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="maint-mode" onclick="alert('Maintenance mode simulated successfully!')">
                    <label class="form-check-label small" for="maint-mode">Enable Offline Maintenance Screen</label>
                </div>
            </div>
        </div>
    </div>
</div>
`;

const adminProfileBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My Administrator Profile</h5>
    <div class="row align-items-center mb-4">
        <div class="col-auto">
            <img src="https://ui-avatars.com/api/?name=Super+Admin&background=0d6efd&color=fff" class="rounded-circle border" style="width:100px; height:100px;">
        </div>
        <div class="col">
            <h4 class="fw-bold text-dark mb-1">Super Administrator</h4>
            <p class="text-secondary small mb-0">Role: Enterprise Super Admin</p>
        </div>
    </div>
</div>
`;

const adminBedsBody = `
${EXPORT_BUTTONS_HTML('Beds Capacity Report')}
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card p-3 border border-danger text-center">
            <span class="text-secondary small d-block mb-1">ICU Capacity Status</span>
            <h3 class="fw-bold text-danger mb-0" id="icu-status">0 / 0 Occupied</h3>
        </div>
    </div>
</div>
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Ward & ICU Bed Allocations</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Room No</th>
                    <th>Bed Type</th>
                    <th>Status</th>
                    <th>Occupied By</th>
                </tr>
            </thead>
            <tbody id="beds-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminBedsJS = `
    const beds = db.get('beds');
    const icuBeds = beds.filter(b => b.type === 'ICU');
    const occupiedIcu = icuBeds.filter(b => b.status === 'occupied').length;
    document.getElementById('icu-status').textContent = occupiedIcu + ' / ' + icuBeds.length + ' Occupied';

    const tbody = document.getElementById('beds-tbody');
    beds.forEach(b => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold text-dark">\${b.room_number}</td>
            <td>\${b.type}</td>
            <td><span class="badge \${b.status === 'occupied' ? 'bg-danger text-white' : 'bg-success-subtle text-success border border-success-subtle'} px-3 py-1">\${b.status}</span></td>
            <td>\${b.patient_id ? 'Patient #' + b.patient_id : 'None'}</td>
        </tr>\`;
    });
`;

const adminOtBody = `
${EXPORT_BUTTONS_HTML('OT Schedules Report')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Operation Theatre scheduling</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>OT Room</th>
                    <th>Surgeon</th>
                    <th>Patient ID</th>
                    <th>Scheduled Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="ot-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminOtJS = `
    const ot = db.get('ot_schedules');
    const tbody = document.getElementById('ot-tbody');
    ot.forEach(o => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold text-dark">\${o.room}</td>
            <td>Dr. Sarah Smith</td>
            <td>Patient #\${o.patient_id}</td>
            <td>\${o.operation_time}</td>
            <td><span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">\text-dark \${o.status}</span></td>
        </tr>\`;
    });
`;

const adminAuditBody = `
${EXPORT_BUTTONS_HTML('Audit Log History')}
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">System Access & Security Auditing Logs</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                    <th>Device/Agent</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody id="audit-tbody"></tbody>
        </table>
    </div>
</div>
`;

const adminAuditJS = `
    const logs = db.get('audit_logs');
    const tbody = document.getElementById('audit-tbody');
    logs.forEach(l => {
        tbody.innerHTML += \`
        <tr>
            <td>User #\${l.user_id}</td>
            <td class="text-uppercase fw-semibold">\${l.action.replace(/_/g, ' ')}</td>
            <td class="text-secondary small">\${l.details}</td>
            <td>\${l.ip_address}</td>
            <td class="text-truncate" style="max-width:180px;">\text-dark \${l.device}</td>
            <td class="small text-secondary">\${l.created_at}</td>
        </tr>\`;
    });
`;

const doctorDashBody = `
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card p-3 border-0 shadow-sm text-center bg-primary-subtle text-primary border-primary-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Today's Appointments</span>
            <h3 class="fw-bold mb-0">1</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border-0 shadow-sm text-center bg-warning-subtle text-warning border-warning-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Waiting Patients</span>
            <h3 class="fw-bold mb-0">0</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border-0 shadow-sm text-center bg-success-subtle text-success border-success-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Completed Consultations</span>
            <h3 class="fw-bold mb-0">0</h3>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My Patient Consultation Queue</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Token No</th>
                    <th>Patient</th>
                    <th>Consultation Type</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="doc-queue-tbody"></tbody>
        </table>
    </div>
</div>
`;

const doctorDashJS = `
    const appts = db.get('appointments');
    const myAppts = appts.filter(a => a.doctor_id === session.profile_id);
    const tbody = document.getElementById('doc-queue-tbody');
    myAppts.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-bold text-success">\${a.token_number}</td>
            <td class="fw-semibold">Patient #\${a.patient_id}</td>
            <td class="text-uppercase small">\${a.consultation_type}</td>
            <td>\${a.appointment_time}</td>
            <td><span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">\text-dark \${a.status}</span></td>
        </tr>\`;
    });
`;

const doctorApptsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My Booked Appointments</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="doc-appts-tbody"></tbody>
        </table>
    </div>
</div>
`;

const doctorApptsJS = `
    const appts = db.get('appointments');
    const myAppts = appts.filter(a => a.doctor_id === session.profile_id);
    const tbody = document.getElementById('doc-appts-tbody');
    myAppts.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold">Patient #\${a.patient_id}</td>
            <td>\${a.appointment_date}</td>
            <td>\${a.appointment_time}</td>
            <td>
                <button class="btn btn-sm btn-success text-white" onclick="alert('Consultation confirmed.')"><i class="fas fa-check"></i> Approve</button>
                <button class="btn btn-sm btn-outline-danger" onclick="alert('Rescheduling panel placeholder.')">Cancel</button>
            </td>
        </tr>\`;
    });
`;

const doctorPatientsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Patient Registries History</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Gender</th>
                    <th>Contact</th>
                    <th>History</th>
                </tr>
            </thead>
            <tbody id="doc-patients-tbody"></tbody>
        </table>
    </div>
</div>
`;

const doctorPatientsJS = `
    const patients = db.get('patients');
    const tbody = document.getElementById('doc-patients-tbody');
    patients.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold">\text-dark \${p.first_name} \text-dark \${p.last_name}</td>
            <td class="text-uppercase">\${p.gender}</td>
            <td>\${p.phone}</td>
            <td><button class="btn btn-sm btn-outline-primary" onclick="alert('Showing medical histories logs for John Doe.')">View EHR</button></td>
        </tr>\`;
    });
`;

const doctorPresBody = `
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 border h-100">
            <h5 class="fw-bold text-primary mb-3"><i class="fas fa-prescription me-1"></i>Digital Prescription Editor</h5>
            <form id="pres-editor-form">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Select Template Preset</label>
                    <select class="form-select" id="pres-template-sel">
                        <option value="">-- Custom Medicine --</option>
                        <option value="fever">General Fever (Amoxicillin)</option>
                        <option value="cardio">Hypertension Control (Lisinopril)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Medicine Name</label>
                    <input type="text" id="pres-med-name" class="form-control" placeholder="Lisinopril 10mg" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Dosage & Frequency</label>
                    <input type="text" id="pres-med-freq" class="form-control" placeholder="Once daily" required>
                </div>
                
                <h6 class="fw-bold mt-4 mb-2"><i class="fas fa-signature me-1"></i>Digital signature Pad</h6>
                <canvas id="signature-pad" class="bg-light border rounded mb-3" style="width:100%; height:120px;"></canvas>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearSig()"><i class="fas fa-eraser"></i> Clear Pad</button>
                    <button type="submit" class="btn btn-primary btn-sm text-white"><i class="fas fa-file-prescription"></i> Generate Prescription</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card p-4 border h-100 text-center" id="pres-printable-preview">
            <h5 class="fw-bold text-secondary mb-5">Generated Prescription Slip</h5>
            <p class="text-muted">Digital Rx slip preview will generate here.</p>
        </div>
    </div>
</div>
`;

const doctorPresJS = `
    const pad = document.getElementById('signature-pad');
    const ctx = pad.getContext('2d');
    let drawing = false;
    
    pad.addEventListener('mousedown', () => { drawing = true; });
    pad.addEventListener('mouseup', () => { drawing = false; ctx.beginPath(); });
    pad.addEventListener('mousemove', draw);
    
    function draw(e) {
        if(!drawing) return;
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#000';
        
        const rect = pad.getBoundingClientRect();
        ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
    }
    
    window.clearSig = function() {
        ctx.clearRect(0, 0, pad.width, pad.height);
    };

    const tempSel = document.getElementById('pres-template-sel');
    tempSel.addEventListener('change', function() {
        if(this.value === 'fever') {
            document.getElementById('pres-med-name').value = 'Amoxicillin 500mg';
            document.getElementById('pres-med-freq').value = 'Twice daily for 5 days';
        } else if(this.value === 'cardio') {
            document.getElementById('pres-med-name').value = 'Lisinopril 10mg';
            document.getElementById('pres-med-freq').value = 'Once daily for 30 days';
        }
    });

    document.getElementById('pres-editor-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const med = document.getElementById('pres-med-name').value;
        const freq = document.getElementById('pres-med-freq').value;
        
        const preview = document.getElementById('pres-printable-preview');
        preview.innerHTML = \`
        <div class="p-4 border border-secondary text-start text-dark">
            <h5 class="fw-bold text-primary mb-3">DEEP GENERAL HOSPITAL RX SLIP</h5>
            <p class="small mb-1"><strong>Doctor:</strong> Dr. Sarah Smith</p>
            <p class="small mb-1"><strong>Reg MCI No:</strong> MCI-89201</p>
            <hr>
            <p class="fs-5 fw-bold mb-2">Rx:</p>
            <p class="fw-bold mb-1">\${med}</p>
            <p class="text-secondary small mb-4">Frequency: \${freq}</p>
            <div class="text-end">
                <small class="d-block text-muted">Physician Signature</small>
                <div class="border-top border-dark d-inline-block pt-1 px-4 mt-4 fw-bold">SIGNED ELECTRONICALLY</div>
            </div>
            <div class="mt-4 print-hide text-center">
                <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print"></i> Print Rx Slip</button>
            </div>
        </div>\`;
    });
`;

const doctorMedBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">Patient Medical History Log</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Diagnosis</th>
                    <th>Clinical Treatment</th>
                </tr>
            </thead>
            <tbody id="med-tbody"></tbody>
        </table>
    </div>
</div>
`;

const doctorMedJS = `
    const list = db.get('medical_records');
    const tbody = document.getElementById('med-tbody');
    list.forEach(m => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold">Patient #\${m.patient_id}</td>
            <td class="fw-bold text-danger">\${m.diagnosis}</td>
            <td>\${m.treatment}</td>
        </tr>\`;
    });
`;

const doctorVideoBody = `
<div class="card border-0 shadow-sm p-4 text-center">
    <h5 class="fw-bold text-primary mb-4"><i class="fas fa-video me-1"></i>WebRTC Tele-Consultation Frame</h5>
    <div class="bg-dark rounded d-flex flex-column justify-content-center align-items-center" style="height:380px;">
        <i class="fas fa-video-slash fa-3x text-secondary mb-3"></i>
        <h6 class="text-white mb-2">No Active Video Consultation Call</h6>
        <button class="btn btn-primary btn-sm text-white" onclick="alert('Initializing Jitsi meet Webrtc room: room_cardio_101...')">Connect to room_cardio_101</button>
    </div>
</div>
`;

const doctorAttendanceBody = `
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 border text-center h-100">
            <h5 class="fw-bold mb-4"><i class="fas fa-clock me-1 text-success"></i>Duty Attendance Clock</h5>
            <p class="text-secondary small">Proximity GPS clocking system verifies coordinate proximity to Madhapur Head branch.</p>
            <div class="d-flex gap-3 justify-content-center">
                <button class="btn btn-success text-white py-2 px-4 fw-bold" onclick="clockIn()"><i class="fas fa-sign-in-alt"></i> Clock In</button>
                <button class="btn btn-danger text-white py-2 px-4 fw-bold" onclick="alert('Clocked out successfully!')"><i class="fas fa-sign-out-alt"></i> Clock Out</button>
            </div>
            <div id="gps-coords-view" class="mt-4 text-secondary small font-monospace"></div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card p-4 border h-100">
            <h5 class="fw-bold mb-4">My Attendance Registry</h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="att-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
`;

const doctorAttendanceJS = `
    const tbody = document.getElementById('att-tbody');
    tbody.innerHTML = '<tr><td>2026-06-25 08:55:00</td><td><span class="badge bg-success">Verified</span></td></tr>';
    
    window.clockIn = function() {
        const coords = document.getElementById('gps-coords-view');
        coords.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Detecting GPS coordinates...';
        setTimeout(() => {
            coords.textContent = 'Detected coordinates: 17.4485° N, 78.3741° E. Verified at Madhapur OPD branch!';
            db.insert('doctor_attendance', {
                doctor_id: session.profile_id,
                check_in: new Date().toISOString().replace('T', ' ').substring(0, 19),
                check_out: null,
                lat: 17.4485,
                lng: 78.3741,
                status: 'verified'
            });
            alert('Duty checked in and verified!');
        }, 1200);
    };
`;

const docLeaveBody = `
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 border">
            <h5 class="fw-bold mb-4">Request leave / Days Off</h5>
            <form id="leave-form" onsubmit="event.preventDefault(); alert('Leave request submitted!'); this.reset();">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Start Date</label>
                        <input type="date" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">End Date</label>
                        <input type="date" class="form-control" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold">Reason</label>
                    <textarea class="form-control" rows="4" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary text-white w-100">Submit Leave Request</button>
            </form>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card p-4 border h-100">
            <h5 class="fw-bold mb-4">My Leave History</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Dates</th>
                            <th>Reason</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="leave-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
`;

const docLeaveJS = `
    const list = db.get('leaves');
    const myLvs = list.filter(l => l.doctor_id === session.profile_id);
    const tbody = document.getElementById('leave-tbody');
    myLvs.forEach(l => {
        tbody.innerHTML += \`
        <tr>
            <td>\${l.start_date} to \${l.end_date}</td>
            <td>\${l.reason}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">\${l.status}</span></td>
        </tr>\`;
    });
`;

const patientDashBody = `
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card p-4 border border-primary h-100">
            <h5 class="fw-bold text-primary mb-3"><i class="fas fa-calendar-check me-2"></i>My Consultations</h5>
            <p class="text-secondary small" id="pat-dash-appt-status">No active slots confirmed.</p>
            <a href="appointments.html" class="btn btn-sm btn-outline-primary mt-3">View Active Slips</a>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card p-4 border border-success h-100">
            <h5 class="fw-bold text-success mb-3"><i class="fas fa-id-card me-2"></i>Digital Health Card</h5>
            <p class="text-secondary small">Star Health Care policy: INS-90184-22. Coverage limit: $50,000.</p>
            <a href="insurance.html" class="btn btn-sm btn-outline-success mt-3">View Digital Health Card</a>
        </div>
    </div>
</div>
`;

const patientDashJS = `
    const list = db.get('appointments');
    const myAppts = list.filter(a => a.patient_id === session.profile_id);
    if(myAppts.length > 0) {
        document.getElementById('pat-dash-appt-status').textContent = 'Next consult slot confirmed with Dr. Sarah Smith at ' + myAppts[0].appointment_time + '.';
    }
`;

const patientApptsBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My OPD Consultations Slips</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Token</th>
                    <th>QR Code</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="pat-appts-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patientApptsJS = `
    const list = db.get('appointments');
    const myAppts = list.filter(a => a.patient_id === session.profile_id);
    const tbody = document.getElementById('pat-appts-tbody');
    myAppts.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold">Dr. Sarah Smith</td>
            <td>\${a.appointment_date}</td>
            <td>\${a.appointment_time}</td>
            <td class="fw-bold text-success">\${a.token_number}</td>
            <td>
                <span class="badge bg-secondary cursor-pointer" onclick="showQR('\${a.qr_token}')"><i class="fas fa-qrcode"></i> View QR</span>
            </td>
            <td><button class="btn btn-sm btn-outline-primary" onclick="alert('Downloading Slip PDF...')"><i class="fas fa-download"></i> Download Slip</button></td>
        </tr>\`;
    });

    window.showQR = function(token) {
        alert('SIMULATED QR CODE DECRYPTION: ' + token + '\\nHealth Care Appointment System verified.');
    };
`;

const patientBookBody = `
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card p-4 border shadow-sm">
            <h5 class="fw-bold text-primary mb-3">Book OPD slot</h5>
            <form id="pat-booking-form">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Select Specialty</label>
                    <select class="form-select" id="dept-sel" required>
                        <option value="">-- Choose Speciality --</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Choose Doctor</label>
                    <select class="form-select" id="doc-sel" required disabled>
                        <option value="">Choose department first</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Consultation Type</label>
                    <select class="form-select" id="type-sel" required>
                        <option value="clinic">In-Clinic Consultation</option>
                        <option value="video">Online Video Consultation</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100 text-white font-weight-bold py-2">Book Appointment</button>
            </form>
        </div>
    </div>
</div>
`;

const patientBookJS = `
    const depts = db.get('departments').filter(d => d.type === 'clinical');
    const docs = db.get('doctors');
    const dSel = document.getElementById('dept-sel');
    const docSel = document.getElementById('doc-sel');
    
    depts.forEach(d => { dSel.innerHTML += \`<option value="\${d.id}">\${d.name}</option>\`; });
    
    dSel.addEventListener('change', function() {
        const id = parseInt(this.value);
        if(id) {
            const filtered = docs.filter(d => d.department_id === id);
            docSel.innerHTML = '<option value="">-- Choose Doctor --</option>';
            filtered.forEach(f => {
                docSel.innerHTML += \`
                <option value="\${f.id}">Dr. \${f.first_name} \${f.last_name}</option>\`;
            });
            docSel.disabled = false;
        } else {
            docSel.innerHTML = '<option value="">Choose department first</option>';
            docSel.disabled = true;
        }
    });

    document.getElementById('pat-booking-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const docId = parseInt(docSel.value);
        const type = document.getElementById('type-sel').value;
        const newAppt = db.insert('appointments', {
            patient_id: session.profile_id,
            doctor_id: docId,
            appointment_date: new Date().toISOString().split('T')[0],
            appointment_time: '11:30',
            consultation_type: type,
            status: 'confirmed',
            token_number: 'TK-103',
            qr_token: 'qr_pat_slot_token_902848'
        });
        alert('Appointment successfully booked! Token: TK-103');
        window.location.href = 'appointments.html';
    });
`;

const patientHistoryBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My EHR Medical History</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Visit Date</th>
                    <th>Diagnosis</th>
                    <th>Clinical Treatment</th>
                </tr>
            </thead>
            <tbody id="pat-history-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patientHistoryJS = `
    const list = db.get('medical_records');
    const myMed = list.filter(m => m.patient_id === session.profile_id);
    const tbody = document.getElementById('pat-history-tbody');
    myMed.forEach(m => {
        tbody.innerHTML += \`
        <tr>
            <td>\${m.visit_date}</td>
            <td class="fw-bold text-danger">\${m.diagnosis}</td>
            <td>\${m.treatment}</td>
        </tr>\`;
    });
`;

const patientPresBody = `
<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My Electronic Rx prescriptions</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Prescription ID</th>
                    <th>Medicine</th>
                    <th>Dosage</th>
                    <th>Duration</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody id="pat-pres-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patientPresJS = `
    const list = db.get('prescriptions');
    const myPres = list.filter(p => p.patient_id === session.profile_id);
    const tbody = document.getElementById('pat-pres-tbody');
    myPres.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-bold text-primary font-monospace">\${db.getUID('prescriptions', p.id)}</td>
            <td class="fw-bold text-dark">\${p.medicine_name}</td>
            <td>\${p.dosage} - \${p.frequency}</td>
            <td>\${p.duration}</td>
            <td><button class="btn btn-sm btn-outline-primary" onclick="alert('Downloading prescription PDF...')"><i class="fas fa-file-pdf"></i> Download PDF</button></td>
        </tr>\`;
    });
`;

const patientLabBody = `
<div class="card border-0 shadow-sm p-4 mb-4">
    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-robot me-1 text-primary"></i>AI Report Summary Assistant</h5>
    <p class="text-secondary small">Generate natural language diagnosis summarization from lab records.</p>
    <button class="btn btn-primary btn-sm text-white" onclick="summarizeReport()"><i class="fas fa-flask"></i> Run AI Summarizer</button>
    <div id="ai-summary-output" class="mt-3 p-3 bg-light border rounded text-secondary d-none small"></div>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My Lab Diagnostic Reports</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Report ID</th>
                    <th>Test Name</th>
                    <th>Tracking Status</th>
                    <th>QR Code Verification</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody id="pat-lab-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patientLabJS = `
    const list = db.get('lab_reports');
    const myLab = list.filter(l => l.patient_id === session.profile_id);
    const tests = db.get('lab_tests');
    const tbody = document.getElementById('pat-lab-tbody');
    
    myLab.forEach(l => {
        const test = tests.find(t => t.id === l.test_id);
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\text-dark \${db.getUID('lab_reports', l.id)}</td>
            <td class="fw-bold">\${test ? test.name : 'Lab Test'}</td>
            <td>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-check-circle me-1"></i>\${l.status}</span>
            </td>
            <td><i class="fas fa-qrcode me-1 text-dark"></i>\${db.getUID('lab_reports', l.id)}_VERIFIED</td>
            <td><button class="btn btn-sm btn-outline-primary" onclick="alert('Downloading Diagnostic Report PDF...')"><i class="fas fa-download"></i> Download</button></td>
        </tr>\`;
    });

    window.summarizeReport = function() {
        const out = document.getElementById('ai-summary-output');
        out.classList.remove('d-none');
        out.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Analyzing test values...';
        setTimeout(() => {
            out.innerHTML = '<strong>AI Report Summary:</strong> CBC values are normal. Hemoglobin: 14.2 g/dL. Platelets: 250,000 /mcL. White Blood Cells: 6,500 /mcL. Clinically stable and healthy.';
        }, 1200);
    };
`;

const patientPaymentsBody = `
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 border border-success h-100">
            <h5 class="fw-bold text-success mb-3"><i class="fas fa-qrcode me-1"></i>Simulated UPI QR code</h5>
            <p class="text-secondary small">Scan this simulated QR code using Google Pay or PhonePe to settle OPD slot invoice.</p>
            <div class="text-center p-3 bg-light border rounded">
                <i class="fas fa-qrcode fa-5x text-dark mb-2"></i>
                <small class="d-block text-secondary font-monospace">UPI ID: deeptech@upi</small>
            </div>
            <button class="btn btn-success btn-sm text-white mt-3" onclick="alert('Simulated UPI Transaction confirmed!');">Settle Payment</button>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card p-4 border border-primary h-100">
            <h5 class="fw-bold text-primary mb-3"><i class="fas fa-wallet me-1"></i>Razorpay checkout simulator</h5>
            <p class="text-secondary small">Settle invoice via simulated Razorpay secure card portal checkout frame.</p>
            <button class="btn btn-outline-primary btn-sm" onclick="triggerRazorpay()"><i class="fas fa-credit-card me-1"></i>Pay with Razorpay</button>
            <div id="razorpay-frame-view" class="d-none mt-3 p-3 bg-dark text-white rounded text-center" style="height:120px;">
                <i class="fas fa-shield-alt fa-2x text-primary mb-2"></i>
                <small class="d-block text-white-50">Razorpay Secure Connection...</small>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-4">My Billing & payments History</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Invoice ID</th>
                    <th>Net Amount</th>
                    <th>GST CGST/SGST</th>
                    <th>Gross Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="pat-payments-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patientPaymentsJS = `
    const list = db.get('payments');
    const myPay = list.filter(p => p.patient_id === session.profile_id);
    const tbody = document.getElementById('pat-payments-tbody');
    myPay.forEach(p => {
        tbody.innerHTML += \`
        <tr>
            <td class="font-monospace fw-bold text-primary">\${db.getUID('billing', p.id)}</td>
            <td>\$\${parseFloat(p.amount).toFixed(2)}</td>
            <td>\$\${parseFloat(p.cgst).toFixed(2)} / \$\${parseFloat(p.sgst).toFixed(2)}</td>
            <td class="fw-bold text-success">\$\${parseFloat(p.gross).toFixed(2)}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">\${p.status}</span></td>
        </tr>\`;
    });

    window.triggerRazorpay = function() {
        const frame = document.getElementById('razorpay-frame-view');
        frame.classList.remove('d-none');
        setTimeout(() => {
            frame.classList.add('d-none');
            alert('Razorpay Checkout Successful! Transaction ID: Razorpay_TXN_9018482');
        }, 2000);
    };
`;

const patFamilyBody = `
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 border">
            <h5 class="fw-bold mb-4">Add Family Member Account</h5>
            <form id="fam-form" onsubmit="event.preventDefault(); alert('Family member account linked!'); this.reset();">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Member Full Name</label>
                    <input type="text" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Relationship</label>
                    <select class="form-select" required>
                        <option value="Spouse">Spouse</option>
                        <option value="Child">Child</option>
                        <option value="Parent">Parent</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary text-white w-100">Link Member</button>
            </form>
        </div>
    </div>
    
    <div class="col-lg-7">
        <div class="card p-4 border h-100">
            <h5 class="fw-bold mb-4">Linked Family Accounts</h5>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Relationship</th>
                            <th>Age</th>
                        </tr>
                    </thead>
                    <tbody id="fam-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
`;

const patFamilyJS = `
    const list = db.get('family_members');
    const myFam = list.filter(f => f.patient_id === session.profile_id);
    const tbody = document.getElementById('fam-tbody');
    myFam.forEach(f => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold text-dark">\${f.name}</td>
            <td>\${f.relationship}</td>
            <td>34 Years</td>
        </tr>\`;
    });
`;

const patVaccBody = `
<div class="card p-4 border">
    <h5 class="fw-bold mb-4">Vaccination Records</h5>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Vaccine Name</th>
                    <th>Dose Number</th>
                    <th>Date given</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="vacc-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patVaccJS = `
    const list = db.get('vaccinations');
    const myVac = list.filter(v => v.patient_id === session.profile_id);
    const tbody = document.getElementById('vacc-tbody');
    myVac.forEach(v => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold text-dark">\${v.vaccine_name}</td>
            <td>Dose #\${v.dose_number}</td>
            <td>\${v.date_given}</td>
            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-check-double me-1"></i>Verified</span></td>
        </tr>\`;
    });
`;

const patAllergiesBody = `
<div class="card p-4 border">
    <h5 class="fw-bold mb-4">Allergy & Clinical Alert Records</h5>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Allergen Substance</th>
                    <th>Clinical Severity</th>
                    <th>Expected Reaction</th>
                </tr>
            </thead>
            <tbody id="allg-tbody"></tbody>
        </table>
    </div>
</div>
`;

const patAllergiesJS = `
    const list = db.get('allergies');
    const myAllg = list.filter(a => a.patient_id === session.profile_id);
    const tbody = document.getElementById('allg-tbody');
    myAllg.forEach(a => {
        tbody.innerHTML += \`
        <tr>
            <td class="fw-semibold text-danger">\${a.allergen}</td>
            <td><span class="badge bg-danger text-white text-uppercase px-2 py-1">\${a.severity}</span></td>
            <td class="small text-secondary">\${a.reaction}</td>
        </tr>\`;
    });
`;

const patInsBody = `
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 border text-white" style="background: linear-gradient(135deg, #0d6efd 0%, #00b894 100%); border-radius:16px;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold text-white mb-0"><i class="fas fa-hospital-user me-2"></i>Digital Health Card</h5>
                <span class="badge bg-white text-primary">Active</span>
            </div>
            <div class="row align-items-center mb-4">
                <div class="col-4">
                    <img src="https://ui-avatars.com/api/?name=John+Doe&background=fff&color=0d6efd" class="rounded border border-3 border-white" style="width:72px; height:72px;">
                </div>
                <div class="col-8 text-start">
                    <h5 class="fw-bold mb-1" id="hcard-name">John Doe</h5>
                    <small class="d-block mb-1 text-white-50" id="hcard-uid">Patient ID: PAT000001</small>
                    <small class="d-block text-white-50">Deep Healthcare Platform</small>
                </div>
            </div>
            <div class="d-flex justify-content-between border-top border-white-50 pt-3 text-white-50 small">
                <span>Blood Group: <strong class="text-white">O+</strong></span>
                <span>Expiry: <strong class="text-white">Dec 2028</strong></span>
            </div>
        </div>
        <div class="mt-3 text-center print-hide">
            <button class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="fas fa-print me-1"></i>Print Health Card</button>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card p-4 border h-100">
            <h5 class="fw-bold mb-4">Insurance policy Details</h5>
            <div class="mb-3">
                <label class="text-secondary small d-block">Provider Company</label>
                <div class="fw-bold">Star Health Care Ltd</div>
            </div>
            <div class="mb-3">
                <label class="text-secondary small d-block">Policy Number</label>
                <div class="fw-bold font-monospace text-dark">INS-90184-22</div>
            </div>
            <div class="mb-0">
                <label class="text-secondary small d-block">Maximum Coverage Amount</label>
                <div class="fw-bold text-success fs-5">$50,000.00</div>
            </div>
        </div>
    </div>
</div>
`;

const patVideoBody = `
<div class="card border-0 shadow-sm p-4 text-center">
    <h5 class="fw-bold text-primary mb-4"><i class="fas fa-video me-1"></i>WebRTC Tele-Consultation Room</h5>
    <div class="bg-dark rounded d-flex flex-column justify-content-center align-items-center" style="height:380px;">
        <i class="fas fa-video-slash fa-3x text-secondary mb-3"></i>
        <h6 class="text-white mb-2">Connecting to Video Consultation Call...</h6>
        <button class="btn btn-success btn-sm text-white" onclick="alert('Initializing Jitsi meet Webrtc room: room_cardio_101...')"><i class="fas fa-video me-1"></i>Start Video Consultation Call</button>
    </div>
</div>
`;

const docAdminDashBody = `
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card p-3 border text-center bg-primary-subtle text-primary border-primary-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Active slots</span>
            <h3 class="fw-bold mb-0">1</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border text-center bg-success-subtle text-success border-success-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Completed consultations</span>
            <h3 class="fw-bold mb-0">0</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border text-center bg-danger-subtle text-danger border-danger-subtle">
            <span class="small d-block mb-1 text-uppercase fw-bold">Gross Consult Revenue</span>
            <h3 class="fw-bold mb-0">$150.00</h3>
        </div>
    </div>
</div>

<div class="card p-4 border">
    <h5 class="fw-bold mb-4">My Consultations scheduling list</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Token ID</th>
                    <th>Patient ID</th>
                    <th>Type</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-bold text-success">TK-102</td>
                    <td class="fw-semibold">Patient #1</td>
                    <td>In-Clinic</td>
                    <td>10:00</td>
                    <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Confirmed</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
`;

const docAdminApptsBody = `
<div class="card p-4 border">
    <h5 class="fw-bold mb-4">My Scheduled OPD Consultations</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">Patient #1</td>
                    <td>2026-06-25</td>
                    <td>10:00</td>
                    <td>
                        <button class="btn btn-sm btn-success text-white" onclick="alert('Appointment approved successfully')">Approve</button>
                        <button class="btn btn-sm btn-outline-warning" onclick="alert('Appointment rescheduled')">Reschedule</button>
                        <button class="btn btn-sm btn-outline-danger" onclick="alert('Appointment cancelled')">Cancel</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
`;

const docAdminProfileBody = `
<div class="card p-4 border">
    <h5 class="fw-bold mb-4">My Roster Profile</h5>
    <div class="mb-3">
        <label class="text-secondary small d-block">Consultation Fee</label>
        <div class="fw-bold">$150.00</div>
    </div>
    <div class="mb-3">
        <label class="text-secondary small d-block">Available Days</label>
        <div class="fw-bold">Monday, Tuesday, Wednesday, Thursday, Friday</div>
    </div>
    <div class="mb-3">
        <label class="text-secondary small d-block">Room Number</label>
        <div class="fw-bold">RM-304</div>
    </div>
    <div class="mb-0">
        <label class="text-secondary small d-block">Status</label>
        <span class="badge bg-success">Available</span>
    </div>
</div>
`;

// ----------------------------------------------------
// WRITE PAGE EXECUTION TARGETS
// ----------------------------------------------------

writePage('', 'index.html', `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('Home', 0)}
    <style>
        .hero-section {
            background: linear-gradient(135deg, rgba(13,110,253,0.1) 0%, rgba(0,184,148,0.05) 100%);
            padding: 120px 0 80px 0;
        }
    </style>
</head>
<body>
    ${LOADING_ANIMATION}
    ${BUILD_PUBLIC_NAV('home')}
    <header class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill mb-3">🔒 Secure Healthcare Platform</span>
                    <h1 class="display-4 fw-bold mb-3 text-dark">Health Care Appointment System</h1>
                    <h3 class="fw-semibold text-secondary mb-4">Complete Digital Healthcare Management Platform</h3>
                    <p class="lead text-secondary mb-4">Book appointments, connect with doctors, manage hospitals, access medical records, and experience secure digital healthcare—all in one platform.</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="book-appointment.html" class="btn btn-primary btn-lg px-4 text-white">Book Appointment</a>
                        <a href="doctors.html" class="btn btn-outline-primary btn-lg px-4">Find Doctor</a>
                        <a href="emergency.html" class="btn btn-danger btn-lg px-4"><i class="fas fa-ambulance me-1"></i>Emergency Help</a>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0 text-center">
                    <img src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&q=80&w=600" alt="Doctor Portal" class="img-fluid rounded-3 shadow-lg border border-5 border-white" loading="lazy">
                </div>
            </div>
        </div>
    </header>
    ${FOOTER_HTML()}
</body>
</html>`);

writePage('', 'login.html', `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Health Care Appointment System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" rel="stylesheet">
    <script src="assets/js/db.js"></script>

    <style>

body{
    background:linear-gradient(135deg,#0d6efd,#20c997);
    font-family:'Segoe UI',sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-card{
    max-width:450px;
    margin:40px auto;
    background:#fff;
    border-radius:20px;
    box-shadow:0 15px 40px rgba(0,0,0,.15);
    overflow:hidden;
    width: 100%;
}

.logo{
    width:90px;
    height:90px;
    margin:auto;
    display: block;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e2e8f0;
    background-color: #fff;
    padding: 2px;
}

.btn-login{
    background:#0d6efd;
    color:#fff;
    font-weight:bold;
}

.btn-login:hover{
    background:#0b5ed7;
    color:#fff;
}

.google-btn{
    border:1px solid #ddd;
    background:#fff;
}

.footer{
    text-align:center;
    color:#fff;
    font-size:14px;
    margin-top:20px;
}

    </style>

</head>
<body>

<div class="container">

<div class="login-card">

<div class="text-center p-4">

<img src="assets/images/logo.png" class="logo" alt="Logo" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=HC&background=0d6efd&color=fff';">

<h3 class="mt-3">
Health Care Appointment System
</h3>

<p class="text-muted">
Powered by <strong>Deep Technologies</strong>
</p>

</div>

<div class="p-4">

<div id="login-alert" class="alert alert-danger d-none mb-3" role="alert"></div>

<form id="pwd-form" action="dashboard.html" method="POST">

<div class="mb-3">

<label class="form-label">
Email Address
</label>

<div class="input-group">

<span class="input-group-text">

<i class="fa fa-envelope"></i>

</span>

<input
type="text"
id="username"
class="form-control"
placeholder="Enter your email or username"
required>

</div>

</div>

<div class="mb-3">

<label class="form-label">
Password
</label>

<div class="input-group">

<span class="input-group-text">

<i class="fa fa-lock"></i>

</span>

<input
type="password"
id="password"
class="form-control"
placeholder="Enter password"
required>

<button
class="btn btn-outline-secondary"
type="button"
onclick="togglePasswordVisibility()">

<i class="fa fa-eye" id="togglePasswordIcon"></i>

</button>

</div>

</div>

<div class="d-flex justify-content-between mb-3">

<div class="form-check">

<input class="form-check-input" type="checkbox" id="remember-me">

<label class="form-check-label" for="remember-me">

Remember Me

</label>

</div>

<a href="forgot-password.html">

Forgot Password?

</a>

</div>

<div class="d-grid">

<button class="btn btn-login btn-lg" type="submit">

<i class="fa fa-right-to-bracket me-2"></i>

Login

</button>

</div>

<hr>

<div class="d-grid mb-3">

<button type="button" class="btn google-btn" onclick="mockGoogleOAuth()">

<img
src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg"
width="20"
alt="Google logo">

Sign in with Google

</button>

</div>

<div class="text-center">

Don't have an account?

<a href="register.html">

Register Now

</a>

</div>

</form>

</div>

</div>

<div class="footer">

© 2026 Health Care Appointment System

<br>

Powered by <strong>Deep Technologies</strong>

</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function togglePasswordVisibility() {
        const pwdInput = document.getElementById('password');
        const icon = document.getElementById('togglePasswordIcon');
        if (pwdInput.type === 'password') {
            pwdInput.type = 'text';
            icon.className = 'fa fa-eye-slash';
        } else {
            pwdInput.type = 'password';
            icon.className = 'fa fa-eye';
        }
    }

    document.getElementById('pwd-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const identifier = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        
        const res = db.login(identifier, password, false);
        const alertEl = document.getElementById('login-alert');
        
        if (res.success) {
            const pending = sessionStorage.getItem('pending_hce_session');
            if (pending) {
                sessionStorage.setItem('hce_session', pending);
                sessionStorage.removeItem('pending_hce_session');
            }
            window.location.href = 'dashboard.html';
        } else {
            alertEl.textContent = res.message;
            alertEl.classList.remove('d-none');
        }
    });

    function mockGoogleOAuth() {
        const alertEl = document.getElementById('login-alert');
        alertEl.className = 'alert alert-info';
        alertEl.textContent = 'Connecting to Google SSO...';
        alertEl.classList.remove('d-none');
        
        setTimeout(() => {
            const users = db.get('users');
            const user = users.find(u => u.username === 'john_doe');
            if (user) {
                const sessionData = {
                    user_id: user.id,
                    username: user.username,
                    email: user.email,
                    role: user.role,
                    display_name: 'John Doe (Google SSO)',
                    profile_id: 1
                };
                sessionStorage.setItem('hce_session', JSON.stringify(sessionData));
                window.location.href = 'dashboard.html';
            }
        }, 1200);
    }
</script>

</body>
</html>`);

writePage('', 'register.html', `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('Register', 0)}
</head>
<body class="bg-light">
    ${LOADING_ANIMATION}
    ${BUILD_PUBLIC_NAV('')}
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card p-4 border-0 shadow-sm">
                    <h4 class="fw-bold text-center text-primary mb-3">Patient Registration</h4>
                    <form id="reg-form">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">First Name</label>
                                <input type="text" id="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Last Name</label>
                                <input type="text" id="last_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Email Address</label>
                            <input type="email" id="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="tel" id="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Password</label>
                            <input type="password" id="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 text-white fw-bold">Sign Up</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    ${FOOTER_HTML()}
    <script>
        document.getElementById('reg-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const pass = document.getElementById('password').value;
            const newUser = db.insert('users', {
                username: email.split('@')[0],
                email: email,
                password: pass,
                role: 'patient',
                status: 'active'
            });
            db.insert('patients', {
                user_id: newUser.id,
                first_name: document.getElementById('first_name').value,
                last_name: document.getElementById('last_name').value,
                phone: document.getElementById('phone').value,
                dob: '1995-01-01',
                gender: 'male',
                address: 'Registered Address',
                blood_group: 'B+'
            });
            alert('Patient registered! Please log in.');
            window.location.href = 'login.html';
        });
    </script>
</body>
</html>`);

writePage('', 'forgot-password.html', `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('Forgot Password', 0)}
</head>
<body class="bg-light">
    ${LOADING_ANIMATION}
    ${BUILD_PUBLIC_NAV('')}
    <div class="container py-5 text-center">
        <div class="card p-5 border-0 shadow-sm mx-auto" style="max-width: 400px;">
            <h5 class="fw-bold mb-3">Reset Password</h5>
            <input type="email" class="form-control mb-3" placeholder="Enter recovery email">
            <button class="btn btn-primary w-100 text-white" onclick="alert('Recovery email sent'); window.location.href='login.html'">Submit</button>
        </div>
    </div>
    ${FOOTER_HTML()}
</body>
</html>`);

writePage('', 'about.html', BUILD_PUBLIC_PAGE('About Us', 'about', '<h3>About Our Secure Digital Healthcare Platform</h3><p>Health Care Appointment System is an advanced hospital operations portal powered by Deep Technologies, enabling multi-specialty clinical schedules and digital prescription signatures.</p>'));
writePage('', 'contact.html', BUILD_PUBLIC_PAGE('Contact Us', 'contact', '<h3>Contact Core Desk</h3><p>Email: support@deeptech.com | Phone: 555-9000. Headquarters: Inorbit Colony, Madhapur, Hyderabad, India.</p>'));
writePage('', 'services.html', BUILD_PUBLIC_PAGE('Services', 'services', '<h3>Our Specialties & Clinical Services</h3><p>Offering Cardiology consultations, Pediatric immunizations, Orthopedic diagnosis, and high-fidelity laboratory assessments.</p>'));
writePage('', 'departments.html', BUILD_PUBLIC_PAGE('Departments', 'departments', `
    <h3 class="fw-bold mb-4 text-center">Multi-Speciality Hospital Departments</h3>
    <div class="mb-4">
        <select class="form-select w-auto mx-auto" id="dept-filter-select">
            <option value="all">All Departments</option>
            <option value="clinical">Clinical Departments</option>
            <option value="diagnostic">Diagnostic Departments</option>
            <option value="support">Support Departments</option>
        </select>
    </div>
    <div class="row g-4" id="departments-list-wrapper"></div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const depts = db.get('departments');
            const wrapper = document.getElementById('departments-list-wrapper');
            const filter = document.getElementById('dept-filter-select');
            
            function render(type) {
                wrapper.innerHTML = '';
                const filtered = type === 'all' ? depts : depts.filter(d => d.type === type);
                filtered.forEach(d => {
                    wrapper.innerHTML += \`
                    <div class="col-md-6 col-lg-3">
                        <div class="card p-3 h-100 text-center border">
                            <i class="fas fa-stethoscope fa-2x text-primary mb-3"></i>
                            <h6 class="fw-bold mb-2">\${d.name}</h6>
                            <p class="text-secondary small mb-0">\${d.description}</p>
                        </div>
                    </div>\`;
                });
            }
            filter.addEventListener('change', function() { render(this.value); });
            render('all');
        });
    </script>
`));

writePage('', 'doctors.html', BUILD_PUBLIC_PAGE('Doctors', 'doctors', `
    <h3 class="fw-bold mb-4 text-center">Meet Our Medical Specialists</h3>
    <div class="row g-4" id="public-docs-wrapper"></div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const docs = db.get('doctors');
            const wrapper = document.getElementById('public-docs-wrapper');
            docs.forEach(d => {
                const uid = db.getUID('doctors', d.id);
                wrapper.innerHTML += \`
                <div class="col-md-4">
                    <div class="card p-3 h-100 text-center border">
                        <img src="https://ui-avatars.com/api/?name=Dr.+\${d.first_name}+\${d.last_name}&background=0d6efd&color=fff" class="rounded-circle mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h6 class="fw-bold mb-1">Dr. \${d.first_name} \${d.last_name}</h6>
                        <small class="text-muted d-block mb-2">ID: \${uid} | Room: \${d.room_number}</small>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-3">\${d.specialization}</span>
                        <p class="text-secondary small mb-0">Working Days: \text-dark \text-dark \${d.available_days}</p>
                    </div>
                </div>\`;
            });
        });
    </script>
`));

writePage('', 'hospitals.html', BUILD_PUBLIC_PAGE('Hospitals Network', 'hospitals', `
    <h3 class="fw-bold mb-4 text-center">Connected Hospital Network</h3>
    <div class="row g-4" id="public-hosp-wrapper"></div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const hosp = db.get('hospitals');
            const wrapper = document.getElementById('public-hosp-wrapper');
            hosp.forEach(h => {
                wrapper.innerHTML += \`
                <div class="col-md-6">
                    <div class="card p-4 border">
                        <h5 class="fw-bold text-primary mb-2"><i class="fas fa-hospital me-2"></i>\${h.name}</h5>
                        <p class="text-secondary small mb-1"><strong>Owner:</strong> \${h.owner} | <strong>Est. Year:</strong> \${h.established}</p>
                        <p class="text-secondary small mb-1"><strong>License No:</strong> \${h.license} | <strong>Registration No:</strong> \${h.registration_number}</p>
                        <p class="text-secondary small mb-3"><strong>Beds capacity:</strong> \${h.beds_count} | <strong>ICU beds:</strong> \${h.icu_beds_count}</p>
                        <p class="text-secondary small mb-0"><i class="fas fa-map-marker-alt me-1 text-danger"></i>\${h.address}</p>
                    </div>
                </div>\`;
            });
        });
    </script>
`));

writePage('', 'book-appointment.html', BUILD_PUBLIC_PAGE('Book Appointment', '', `
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card p-4 border">
                <h5 class="fw-bold text-primary mb-3"><i class="fas fa-calendar-plus me-1"></i>Book OPD Slot</h5>
                <form id="public-book-form">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Specialty</label>
                        <select class="form-select" id="dept-sel" required>
                            <option value="">-- Select Specialty --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Choose Doctor</label>
                        <select class="form-select" id="doc-sel" required disabled>
                            <option value="">Choose specialty first</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 text-white py-2 font-weight-bold">Reserve Consultation</button>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const depts = db.get('departments').filter(d => d.type === 'clinical');
            const docs = db.get('doctors');
            const dSel = document.getElementById('dept-sel');
            const docSel = document.getElementById('doc-sel');
            
            depts.forEach(d => { dSel.innerHTML += \`<option value="\${d.id}">\${d.name}</option>\`; });
            
            dSel.addEventListener('change', function() {
                const id = parseInt(this.value);
                if(id) {
                    const filtered = docs.filter(d => d.department_id === id);
                    docSel.innerHTML = '<option value="">-- Choose Doctor --</option>';
                    filtered.forEach(f => {
                        docSel.innerHTML += \`<option value="\${f.id}">Dr. \${f.first_name} \${f.last_name}</option>\`;
                    });
                    docSel.disabled = false;
                } else {
                    docSel.innerHTML = '<option value="">Choose specialty first</option>';
                    docSel.disabled = true;
                }
            });
            
            document.getElementById('public-book-form').addEventListener('submit', function(e) {
                e.preventDefault();
                alert('Time slot reserved! Please login to finalize billing and token receipt.');
                window.location.href = 'login.html';
            });
        });
    </script>
`));

writePage('', 'privacy-policy.html', BUILD_PUBLIC_PAGE('Privacy Policy', '', '<h5>Data Privacy Standard</h5><p>All medical files, insurance cover policies, and EHR registries are fully secure.</p>'));
writePage('', 'terms.html', BUILD_PUBLIC_PAGE('Terms of Service', '', '<h5>Terms of Service Agreement</h5><p>Hospital management dashboard usage terms.</p>'));
writePage('', 'faq.html', BUILD_PUBLIC_PAGE('FAQ Support', '', '<h5>Frequently Asked Questions</h5><p>Check user credentials list on login page to access role portals.</p>'));
writePage('', 'careers.html', BUILD_PUBLIC_PAGE('Careers', '', '<h5>Join Our Medical Networks</h5><p>We are recruiting clinical specialists across multiple branches.</p>'));
writePage('', 'news.html', BUILD_PUBLIC_PAGE('News & Updates', '', '<h5>Healthcare News & Service Bulletins</h5><p>Version 1.0 Enterprise Edition features.</p>'));
writePage('', 'blog.html', BUILD_PUBLIC_PAGE('Health Blog', '', '<h5>Clinical Health Blog Posts</h5><p>Preventative diagnostic steps and cardiology guides.</p>'));
writePage('', 'feedback.html', BUILD_PUBLIC_PAGE('Feedback Portal', '', '<h5>Patient Feedback Portal</h5><p>Submit reviews for clinical consults.</p>'));

writePage('', 'ambulance.html', BUILD_PUBLIC_PAGE('Ambulance Services', '', `
    <div class="text-center mb-5">
        <h3 class="fw-bold text-danger"><i class="fas fa-ambulance me-2"></i>Ambulance Dispatch Tracker</h3>
        <p class="text-secondary">Track real-time emergency responder vehicle locations.</p>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4 text-center border">
                <div class="mb-4">
                    <span class="badge bg-danger text-white px-3 py-2"><i class="fas fa-satellite-dish me-1"></i>Live Tracking Active</span>
                </div>
                <div class="progress mb-3" style="height: 25px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" role="progressbar" style="width: 60%">En Route to Location</div>
                </div>
                <h6 class="text-dark fw-bold mb-2">Ambulance Code: AMB-018</h6>
                <small class="text-secondary">Expected Time of Arrival: 6 minutes</small>
            </div>
        </div>
    </div>
`));

writePage('', 'gallery.html', BUILD_PUBLIC_PAGE('Hospital Gallery', '', `
    <h3 class="fw-bold text-center mb-5">Clinical Facilities Showcase</h3>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border p-1">
                <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&q=80&w=400" class="img-fluid rounded" loading="lazy">
                <div class="p-2 text-center"><small class="fw-bold">General Medicine Ward</small></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border p-1">
                <img src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&q=80&w=400" class="img-fluid rounded" loading="lazy">
                <div class="p-2 text-center"><small class="fw-bold">ICU Center Desk</small></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border p-1">
                <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&q=80&w=400" class="img-fluid rounded" loading="lazy">
                <div class="p-2 text-center"><small class="fw-bold">Emergency Ward Admission</small></div>
            </div>
        </div>
    </div>
`));

writePage('', 'support.html', BUILD_PUBLIC_PAGE('Help Desk Support', '', `
    <h3 class="fw-bold text-center mb-4">Customer Help & Technical Support</h3>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4 border shadow-sm">
                <p class="text-secondary text-center mb-4">Submit support tickets directly to the IT Department administration.</p>
                <form onsubmit="event.preventDefault(); alert('Support ticket raised successfully!'); this.reset();">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Ticket Subject</label>
                        <input type="text" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Detailed Issue Description</label>
                        <textarea class="form-control" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 text-white">Create Ticket</button>
                </form>
            </div>
        </div>
    </div>
`));

writePage('', 'testimonials.html', BUILD_PUBLIC_PAGE('Testimonials', '', '<h3>Patient Reviews</h3><p>See our patients reviews on the index landing page.</p>'));
writePage('', 'downloads.html', BUILD_PUBLIC_PAGE('Downloads Center', '', `
    <h3 class="fw-bold text-center mb-5">Roster & Reports Templates Downloads</h3>
    <div class="row g-3">
        <div class="col-md-6 col-lg-3">
            <div class="card p-3 text-center border">
                <i class="fas fa-file-excel fa-2x text-success mb-3"></i>
                <h6 class="fw-bold mb-2">Roster Template</h6>
                <button class="btn btn-sm btn-outline-success" onclick="alert('Downloading Excel template...')">Download Excel</button>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card p-3 text-center border">
                <i class="fas fa-file-pdf fa-2x text-danger mb-3"></i>
                <h6 class="fw-bold mb-2">Hospital Policy</h6>
                <button class="btn btn-sm btn-outline-danger" onclick="alert('Downloading PDF guide...')">Download PDF</button>
            </div>
        </div>
    </div>
`));

writePage('', 'sitemap.html', BUILD_PUBLIC_PAGE('Sitemap', '', `
    <h3 class="fw-bold mb-4">Sitemap Index</h3>
    <ul class="list-unstyled">
        <li><a href="index.html">Home</a></li>
        <li><a href="about.html">About</a></li>
        <li><a href="departments.html">Departments</a></li>
        <li><a href="doctors.html">Doctors</a></li>
        <li><a href="hospitals.html">Hospitals</a></li>
        <li><a href="services.html">Services</a></li>
        <li><a href="contact.html">Contact</a></li>
        <li><a href="careers.html">Careers</a></li>
        <li><a href="news.html">News</a></li>
        <li><a href="blog.html">Blog</a></li>
        <li><a href="feedback.html">Feedback</a></li>
        <li><a href="support.html">Help Desk</a></li>
        <li><a href="testimonials.html">Testimonials</a></li>
        <li><a href="downloads.html">Downloads</a></li>
        <li><a href="chatbot.html">AI Chatbot</a></li>
        <li><a href="emergency.html">Emergency SOS</a></li>
        <li><a href="queue-display.html">Live Queue Display Board</a></li>
    </ul>
`));

writePage('', 'queue-display.html', `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('Live Queue Display Board', 0)}
</head>
<body>
    ${LOADING_ANIMATION}
    <div class="container py-5 text-center">
        <h2>Live Queue Board</h2>
        <div id="serving-container" class="mt-4 p-4 border rounded">Loading serving queue...</div>
    </div>
    ${FOOTER_HTML()}
</body>
</html>`);

writePage('', 'chatbot.html', chatbotContent);
writePage('', 'emergency.html', emergencyContent);

// Write Admin Pages
writePage('admin', 'dashboard.html', BUILD_DASHBOARD_PAGE('admin', 'Super Admin Dashboard', 'dashboard', 1, adminDashBody, adminDashJS));
writePage('admin', 'analytics.html', BUILD_DASHBOARD_PAGE('admin', 'Analytics Charts', 'analytics', 1, adminAnalyticsBody, adminAnalyticsJS));
writePage('admin', 'appointments.html', BUILD_DASHBOARD_PAGE('admin', 'Appointments Log', 'appointments', 1, adminApptsBody, adminApptsJS));
writePage('admin', 'doctors.html', BUILD_DASHBOARD_PAGE('admin', 'Doctors CRUD', 'doctors', 1, adminDocsBody, adminDocsJS));
writePage('admin', 'patients.html', BUILD_DASHBOARD_PAGE('admin', 'Patients CRUD', 'patients', 1, adminPatientsBody, adminPatientsJS));
writePage('admin', 'hospitals.html', BUILD_DASHBOARD_PAGE('admin', 'Hospital Management', 'hospitals', 1, adminHospBody, adminHospJS));
writePage('admin', 'clinics.html', BUILD_DASHBOARD_PAGE('admin', 'Clinics', 'clinics', 1, adminClinicsBody, adminClinicsJS));
writePage('admin', 'departments.html', BUILD_DASHBOARD_PAGE('admin', 'Departments', 'departments', 1, adminDeptsBody, adminDeptsJS));
writePage('admin', 'pharmacy.html', BUILD_DASHBOARD_PAGE('admin', 'Pharmacy Stock', 'pharmacy', 1, adminPharmacyBody, adminPharmacyJS));
writePage('admin', 'laboratory.html', BUILD_DASHBOARD_PAGE('admin', 'Laboratory Tests', 'laboratory', 1, adminLabBody, adminLabJS));
writePage('admin', 'billing.html', BUILD_DASHBOARD_PAGE('admin', 'Billing Management', 'billing', 1, adminBillingBody, adminBillingJS));
writePage('admin', 'payments.html', BUILD_DASHBOARD_PAGE('admin', 'Payments Log', 'payments', 1, adminPaymentsBody, adminPaymentsJS));
writePage('admin', 'reports.html', BUILD_DASHBOARD_PAGE('admin', 'Reports Centre', 'reports', 1, adminReportsBody, ''));
writePage('admin', 'revenue.html', BUILD_DASHBOARD_PAGE('admin', 'Revenue Log', 'revenue', 1, adminRevenueBody, adminRevenueJS));
writePage('admin', 'attendance.html', BUILD_DASHBOARD_PAGE('admin', 'Attendance Audit', 'attendance', 1, adminAttendanceBody, adminAttendanceJS));
writePage('admin', 'verification.html', BUILD_DASHBOARD_PAGE('admin', 'Identity Audits', 'verification', 1, adminVerificationBody, adminVerificationJS));
writePage('admin', 'notifications.html', BUILD_DASHBOARD_PAGE('admin', 'Notifications Log', 'notifications', 1, adminNotificationsBody, adminNotificationsJS));
writePage('admin', 'settings.html', BUILD_DASHBOARD_PAGE('admin', 'Settings', 'settings', 1, adminSettingsBody, ''));
writePage('admin', 'profile.html', BUILD_DASHBOARD_PAGE('admin', 'My Profile', 'profile', 1, adminProfileBody, ''));
writePage('admin', 'beds.html', BUILD_DASHBOARD_PAGE('admin', 'Bed Management', 'beds', 1, adminBedsBody, adminBedsJS));
writePage('admin', 'ot.html', BUILD_DASHBOARD_PAGE('admin', 'OT Schedules', 'ot', 1, adminOtBody, adminOtJS));
writePage('admin', 'audit-logs.html', BUILD_DASHBOARD_PAGE('admin', 'Audit Logs History', 'audit-logs', 1, adminAuditBody, adminAuditJS));

// Write Doctor Pages
writePage('doctor', 'dashboard.html', BUILD_DASHBOARD_PAGE('doctor', 'Dashboard', 'dashboard', 1, doctorDashBody, doctorDashJS));
writePage('doctor', 'appointments.html', BUILD_DASHBOARD_PAGE('doctor', 'Appointments', 'appointments', 1, doctorApptsBody, doctorApptsJS));
writePage('doctor', 'patients.html', BUILD_DASHBOARD_PAGE('doctor', 'Patients List', 'patients', 1, doctorPatientsBody, doctorPatientsJS));
writePage('doctor', 'prescriptions.html', BUILD_DASHBOARD_PAGE('doctor', 'Prescriptions', 'prescriptions', 1, doctorPresBody, doctorPresJS));
writePage('doctor', 'medical-history.html', BUILD_DASHBOARD_PAGE('doctor', 'Medical History', 'medical-history', 1, doctorMedBody, doctorMedJS));
writePage('doctor', 'video-consultation.html', BUILD_DASHBOARD_PAGE('doctor', 'Video Consultation', 'video-consultation', 1, doctorVideoBody, ''));
writePage('doctor', 'attendance.html', BUILD_DASHBOARD_PAGE('doctor', 'Proximity Attendance', 'attendance', 1, doctorAttendanceBody, doctorAttendanceJS));
writePage('doctor', 'profile.html', BUILD_DASHBOARD_PAGE('doctor', 'My Profile', 'profile', 1, '<div class="card p-4 border"><h5>My Roster Profile</h5><p class="text-secondary small">Dr. Sarah Smith | Qualification: MBBS, MD (Cardiology) | Room: RM-304</p></div>', ''));
writePage('doctor', 'settings.html', BUILD_DASHBOARD_PAGE('doctor', 'Settings', 'settings', 1, '<div class="card p-4 border"><h5>Profile Settings</h5><p class="text-secondary small">Enable 2FA login verification triggers.</p></div>', ''));
writePage('doctor', 'leave.html', BUILD_DASHBOARD_PAGE('doctor', 'Leave Request', 'leave', 1, docLeaveBody, docLeaveJS));
writePage('doctor', 'calendar.html', BUILD_DASHBOARD_PAGE('doctor', 'Availability Calendar', 'calendar', 1, `
<div class="card p-4 border">
    <h5>Practice Calendar Grid</h5>
</div>`, ''));

// Write Patient Pages
writePage('patient', 'dashboard.html', BUILD_DASHBOARD_PAGE('patient', 'Dashboard', 'dashboard', 1, patientDashBody, patientDashJS));
writePage('patient', 'appointments.html', BUILD_DASHBOARD_PAGE('patient', 'My Appointments', 'appointments', 1, patientApptsBody, patientApptsJS));
writePage('patient', 'book-appointment.html', BUILD_DASHBOARD_PAGE('patient', 'Book Appointment', 'book-appointment', 1, patientBookBody, patientBookJS));
writePage('patient', 'medical-history.html', BUILD_DASHBOARD_PAGE('patient', 'Medical History', 'medical-history', 1, patientHistoryBody, patientHistoryJS));
writePage('patient', 'prescriptions.html', BUILD_DASHBOARD_PAGE('patient', 'Prescriptions', 'prescriptions', 1, patientPresBody, patientPresJS));
writePage('patient', 'lab-reports.html', BUILD_DASHBOARD_PAGE('patient', 'Lab Reports', 'lab-reports', 1, patientLabBody, patientLabJS));
writePage('patient', 'payments.html', BUILD_DASHBOARD_PAGE('patient', 'Payments & Billing', 'payments', 1, patientPaymentsBody, patientPaymentsJS));
writePage('patient', 'notifications.html', BUILD_DASHBOARD_PAGE('patient', 'Notifications Log', 'notifications', 1, '<div class="card p-4 border"><h5>My Email & SMS Alerts</h5><p class="text-secondary small">Check notifications history log.</p></div>', ''));
writePage('patient', 'profile.html', BUILD_DASHBOARD_PAGE('patient', 'My Profile', 'profile', 1, '<div class="card p-4 border"><h5>Patient Health Profile</h5><p class="text-secondary small">John Doe | DOB: 1990-01-01 | Blood Group: O+</p></div>', ''));
writePage('patient', 'settings.html', BUILD_DASHBOARD_PAGE('patient', 'Settings', 'settings', 1, '<div class="card p-4 border"><h5>Portal settings</h5><p class="text-secondary small">Update user login passwords and security details.</p></div>', ''));
writePage('patient', 'family.html', BUILD_DASHBOARD_PAGE('patient', 'Family Accounts', 'family', 1, patFamilyBody, patFamilyJS));
writePage('patient', 'timeline.html', BUILD_DASHBOARD_PAGE('patient', 'Health Timeline', 'timeline', 1, `
<div class="card p-4 border">
    <h5>Personal Health Timeline</h5>
</div>`, ''));
writePage('patient', 'vaccinations.html', BUILD_DASHBOARD_PAGE('patient', 'Vaccination Records', 'vaccinations', 1, patVaccBody, patVaccJS));
writePage('patient', 'allergies.html', BUILD_DASHBOARD_PAGE('patient', 'Allergy Records', 'allergies', 1, patAllergiesBody, patAllergiesJS));
writePage('patient', 'insurance.html', BUILD_DASHBOARD_PAGE('patient', 'Insurance & Health Card', 'insurance', 1, patInsBody, ''));
writePage('patient', 'video-consultation.html', BUILD_DASHBOARD_PAGE('patient', 'Video Consultation', 'video-consultation', 1, patVideoBody, ''));

// Write Doctor Admin Portal Pages
writePage('doctor-admin', 'login.html', `<!DOCTYPE html>
<html lang="en">
<head>
    ${COMMON_HEAD('Doctor Admin Login', 0)}
    <style>
        body {
            background: linear-gradient(135deg, #0d6efd, #00b894);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }
        .login-card {
            background: #ffffff;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            max-width: 450px;
            width: 100%;
        }
    </style>
</head>
<body>
    ${LOADING_ANIMATION}
    <div class="login-card">
        <div class="text-center mb-4">
            <img src="../assets/images/logo.png" alt="Logo" class="brand-logo-img mb-3" style="height: 54px; width: 54px; object-fit: cover;" onerror="this.src='../favicon.ico'">
            <h4 class="fw-bold text-primary">Doctor Admin Portal</h4>
            <small class="text-muted d-block">Powered by Deep Technologies</small>
        </div>

        <form id="doc-login-form">
            <div class="mb-3">
                <label class="form-label fw-semibold">Doctor Admin Username</label>
                <input type="text" id="username" class="form-control" placeholder="dr_smith" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" id="password" class="form-control" placeholder="password123" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold text-white">Log In</button>
        </form>
    </div>
    <script>
        document.getElementById('doc-login-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const u = document.getElementById('username').value;
            const p = document.getElementById('password').value;
            
            if(u === 'dr_smith' && p === 'password123') {
                const sessionData = {
                    user_id: 2,
                    username: 'dr_smith',
                    email: 'smith@deeptech.com',
                    role: 'doctor_admin',
                    display_name: 'Dr. Sarah Smith',
                    profile_id: 1
                };
                sessionStorage.setItem('hce_session', JSON.stringify(sessionData));
                window.location.href = 'dashboard.html';
            } else {
                alert('Invalid Doctor Admin credentials.');
            }
        });
    </script>
</body>
</html>`);

writePage('doctor-admin', 'dashboard.html', BUILD_DASHBOARD_PAGE('doctor_admin', 'Doctor Admin Dashboard', 'dashboard', 2, docAdminDashBody, ''));
writePage('doctor-admin', 'appointments.html', BUILD_DASHBOARD_PAGE('doctor_admin', 'Manage Appointments', 'appointments', 2, docAdminApptsBody, ''));
writePage('doctor-admin', 'prescriptions.html', BUILD_DASHBOARD_PAGE('doctor_admin', 'Digital Rx Prescriptions', 'prescriptions', 2, doctorPresBody, doctorPresJS));
writePage('doctor-admin', 'attendance.html', BUILD_DASHBOARD_PAGE('doctor_admin', 'Duty Attendance', 'attendance', 2, doctorAttendanceBody, doctorAttendanceJS));
writePage('doctor-admin', 'profile.html', BUILD_DASHBOARD_PAGE('doctor_admin', 'Update Profile', 'profile', 2, docAdminProfileBody, ''));

// Write Errors & XML
writePage('', '404.html', `<!DOCTYPE html>
<html lang="en">
<head>
    <title>Page Not Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex justify-content-center align-items-center" style="height: 100vh;">
    <div class="text-center p-5">
        <h1 class="display-1 fw-bold text-danger">404</h1>
        <h3 class="fw-bold mb-3">Page Not Found</h3>
        <p class="text-secondary mb-4">The page you requested does not exist on the server.</p>
        <a href="index.html" class="btn btn-primary text-white">Go to Home</a>
    </div>
</body>
</html>`);

writePage('', '500.html', `<!DOCTYPE html>
<html lang="en">
<head>
    <title>Internal Server Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex justify-content-center align-items-center" style="height: 100vh;">
    <div class="text-center p-5">
        <h1 class="display-1 fw-bold text-danger">500</h1>
        <h3 class="fw-bold mb-3">Internal Server Error</h3>
        <p class="text-secondary mb-4">A critical error occurred while serving your request.</p>
        <a href="index.html" class="btn btn-primary text-white">Go to Home</a>
    </div>
</body>
</html>`);

writePage('', 'dashboard.html', `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Routing Dashboard | Health Care Appointment System</title>
    <script src="assets/js/db.js"></script>
    <script>
        const session = db.getSession();
        if (!session) {
            window.location.href = 'login.html';
        } else {
            if (session.role === 'admin') window.location.href = 'admin/dashboard.html';
            else if (session.role === 'doctor_admin') window.location.href = 'doctor-admin/dashboard.html';
            else if (session.role === 'doctor') window.location.href = 'doctor/dashboard.html';
            else if (session.role === 'patient') window.location.href = 'patient/dashboard.html';
            else window.location.href = 'index.html';
        }
    </script>
</head>
<body class="bg-light">
    <div style="display:flex; justify-content:center; align-items:center; height:100vh; font-family:sans-serif; color:#666;">
        <div>
            <h3>Redirecting to your dashboard...</h3>
            <p>Please wait a moment.</p>
        </div>
    </div>
</body>
</html>`);

writePage('', 'logout.html', `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Logout | Health Care Appointment System</title>
    <script src="assets/js/db.js"></script>
    <script>
        db.logout();
        setTimeout(function() {
            window.location.href = 'login.html';
        }, 1000);
    </script>
</head>
<body class="bg-light text-center">
    <div style="display:flex; justify-content:center; align-items:center; height:100vh; font-family:sans-serif; color:#666;">
        <div>
            <h3>Logging out...</h3>
            <p>Securing your session and redirecting you to the login screen.</p>
        </div>
    </div>
</body>
</html>`);

fs.writeFileSync(path.join(__dirname, 'robots.txt'), "User-agent: *\nDisallow: /admin/\nDisallow: /doctor/\nDisallow: /patient/\nDisallow: /doctor-admin/\nSitemap: http://localhost/sitemap.xml", 'utf8');
console.log("Successfully generated robots.txt");

fs.writeFileSync(path.join(__dirname, 'sitemap.xml'), `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>http://localhost/index.html</loc></url>
  <url><loc>http://localhost/about.html</loc></url>
  <url><loc>http://localhost/services.html</loc></url>
</urlset>`, 'utf8');
console.log("Successfully generated sitemap.xml");

console.log("HTML generation process complete!");
