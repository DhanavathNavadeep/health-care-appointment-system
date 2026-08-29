<?php
/**
 * Shared Role-Based Sidebar Navigation Template
 */
$role = $_SESSION['role'] ?? '';
?>
<!-- Sidebar -->
<nav id="sidebar">
    <div class="sidebar-header py-4 px-3">
        <div class="d-flex align-items-center gap-2">
            <img src="<?php echo BRAND_LOGO_URL; ?>" alt="Logo" class="brand-logo-img" style="height: 42px; width: 42px; object-fit: contain; border-radius: 6px;">
            <div>
                <span class="sidebar-logo-text d-block text-wrap" style="font-size: 0.95rem; line-height: 1.2; font-weight: 700; color: #ffffff;"><?php echo BRAND_NAME; ?></span>
                <span class="sidebar-logo-sub" style="font-size: 0.7rem; color: #94a3b8; display: block; margin-top: 2px;">Powered by <?php echo COMPANY_NAME; ?></span>
            </div>
        </div>
    </div>

    <ul class="list-unstyled components">
        <?php if ($role === 'patient'): ?>
            <!-- Patient Sidebar Navigation -->
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/dashboard.php">
                    <i class="fas fa-columns"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/appointment-calendar.php">
                    <i class="fas fa-calendar-plus"></i> Book Appointment
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor-search.php">
                    <i class="fas fa-search-plus"></i> Search Doctors
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/appointments.php">
                    <i class="fas fa-calendar-check"></i> My Appointments
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/medical-history.php">
                    <i class="fas fa-notes-medical"></i> Medical History
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/prescriptions.php">
                    <i class="fas fa-prescription-bottle-medical"></i> Prescriptions
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/laboratory/booking.php">
                    <i class="fas fa-microscope"></i> Lab Bookings
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/laboratory/reports.php">
                    <i class="fas fa-file-medical-alt"></i> Lab Reports
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/profile.php">
                    <i class="fas fa-user-circle"></i> Profile
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/verification.php">
                    <i class="fas fa-id-card"></i> Verify Identity
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/settings.php">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>

        <?php elseif ($role === 'doctor'): ?>
            <!-- Doctor Sidebar Navigation -->
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/dashboard.php">
                    <i class="fas fa-columns"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/attendance.php">
                    <i class="fas fa-clock"></i> Proximity Attendance
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/appointments.php">
                    <i class="fas fa-calendar-check"></i> Appointments
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/appointment-calendar.php">
                    <i class="fas fa-calendar-alt"></i> Calendar View
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/patients.php">
                    <i class="fas fa-user-injured"></i> Patients List
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/prescriptions.php">
                    <i class="fas fa-prescription-bottle-medical"></i> Prescriptions
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/pharmacy/inventory.php">
                    <i class="fas fa-prescription-bottle-medical"></i> Pharmacy Stocks
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/profile.php">
                    <i class="fas fa-user-md"></i> Practice Profile
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/patient/verification.php">
                    <i class="fas fa-id-card"></i> Verify License
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/doctor/settings.php">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>

        <?php elseif ($role === 'admin'): ?>
            <!-- Admin Sidebar Navigation -->
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/dashboard.php">
                    <i class="fas fa-columns"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/analytics.php">
                    <i class="fas fa-chart-line"></i> Analytics Charts
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/attendance-reports.php">
                    <i class="fas fa-user-clock"></i> Attendance Reports
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/verifications.php">
                    <i class="fas fa-shield-alt"></i> Identity Audits
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/clinics.php">
                    <i class="fas fa-clinic-medical"></i> Clinics
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/hospitals.php">
                    <i class="fas fa-hospital"></i> Hospitals
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/qr-scanner.php">
                    <i class="fas fa-qrcode"></i> Reception Scanner
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/doctors.php">
                    <i class="fas fa-user-md"></i> Doctors CRUD
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/patients.php">
                    <i class="fas fa-user-injured"></i> Patients CRUD
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/appointments.php">
                    <i class="fas fa-calendar-alt"></i> Appointments Log
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/reports.php">
                    <i class="fas fa-file-invoice-dollar"></i> Reports Centre
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/pharmacy/inventory.php">
                    <i class="fas fa-prescription-bottle-medical"></i> Pharmacy Inventory
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/pharmacy/stock-alert.php">
                    <i class="fas fa-exclamation-triangle"></i> Stock Alerts
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/laboratory/booking.php">
                    <i class="fas fa-microscope"></i> Lab Bookings
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/laboratory/reports.php">
                    <i class="fas fa-file-medical-alt"></i> Lab Reports
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/settings.php">
                    <i class="fas fa-cogs"></i> System Settings
                </a>
            </li>
        <?php elseif ($role === 'receptionist'): ?>
            <!-- Receptionist Sidebar Navigation -->
            <li>
                <a href="<?php echo SITE_URL; ?>/reception/dashboard.php">
                    <i class="fas fa-columns"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/reception/registration.php">
                    <i class="fas fa-user-plus"></i> Patient Registration
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/reception/walkin-bookings.php">
                    <i class="fas fa-calendar-plus"></i> Walk-in Bookings
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/reception/queue-management.php">
                    <i class="fas fa-list-ol"></i> Queue Management
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/pharmacy/inventory.php">
                    <i class="fas fa-prescription-bottle-medical"></i> Pharmacy Stocks
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/laboratory/booking.php">
                    <i class="fas fa-microscope"></i> Lab Orders
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/laboratory/reports.php">
                    <i class="fas fa-file-medical-alt"></i> Lab Reports
                </a>
            </li>
        <?php endif; ?>
        
        <!-- Shared Logout Link -->
        <li class="mt-4 border-top border-secondary pt-3">
            <a href="<?php echo SITE_URL; ?>/logout.php" class="text-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</nav>
