<?php
/**
 * Patient Dashboard Page
 */
$pageTitle = "Patient Dashboard - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access check: only patient role allowed
requireRole('patient');

require_once __DIR__ . '/../database/connection.php';

try {
    $db = getDBConnection();
    
    // Fetch patient info
    $stmt = $db->prepare("SELECT * FROM patients WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        die("Patient profile not found. Please contact the administrator.");
    }
    
    $patientId = $patient['id'];
    
    // Next confirmed appointment
    $stmt = $db->prepare("
        SELECT a.*, d.first_name AS doc_first, d.last_name AS doc_last, c.name AS clinic_name
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        JOIN clinics c ON a.clinic_id = c.id
        WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status IN ('pending', 'confirmed')
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 1
    ");
    $stmt->execute([$patientId]);
    $nextAppointment = $stmt->fetch();
    
    // Total medical records count
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM medical_records WHERE patient_id = ?");
    $stmt->execute([$patientId]);
    $recordsCount = $stmt->fetch()['total'] ?? 0;
    
    // Total prescriptions count
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM prescriptions WHERE patient_id = ?");
    $stmt->execute([$patientId]);
    $prescriptionsCount = $stmt->fetch()['total'] ?? 0;
    
    // Recent prescription details
    $stmt = $db->prepare("
        SELECT p.*, d.first_name AS doc_first, d.last_name AS doc_last
        FROM prescriptions p
        JOIN doctors d ON p.doctor_id = d.id
        WHERE p.patient_id = ?
        ORDER BY p.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$patientId]);
    $recentPrescription = $stmt->fetch();
    
    // Recent payment summary
    $stmt = $db->prepare("SELECT SUM(amount) AS paid FROM payments WHERE patient_id = ? AND status = 'completed'");
    $stmt->execute([$patientId]);
    $totalPaid = $stmt->fetch()['paid'] ?? 0.00;
    
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <!-- Welcome Heading -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Hello, <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h2>
                <p class="text-secondary mb-0">Welcome back to your Health Portal. Here is your overview.</p>
            </div>
            <div>
                <span class="badge bg-secondary p-2 rounded text-uppercase">Blood Group: <?php echo htmlspecialchars($patient['blood_group']); ?></span>
            </div>
        </div>
        
        <!-- Metrics Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <span class="text-secondary small d-block mb-1">Checkups History</span>
                    <h3 class="fw-bold mb-0 text-success"><i class="fas fa-notes-medical me-2"></i><?php echo $recordsCount; ?></h3>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <span class="text-secondary small d-block mb-1">Total Prescriptions</span>
                    <h3 class="fw-bold mb-0 text-primary"><i class="fas fa-prescription-bottle-medical me-2"></i><?php echo $prescriptionsCount; ?></h3>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <span class="text-secondary small d-block mb-1">Amount Paid</span>
                    <h3 class="fw-bold mb-0 text-info"><i class="fas fa-receipt me-2"></i>$<?php echo number_format($totalPaid, 2); ?></h3>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <a href="appointment-calendar.php" class="btn btn-primary h-100 w-100 d-flex flex-column justify-content-center align-items-center gap-1 text-white py-2">
                        <i class="fas fa-calendar-plus fs-4"></i>
                        <span class="small fw-semibold">Book Appointment</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Side: Next Appointment -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100 p-4">
                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-calendar-alt me-2"></i>Upcoming Appointment</h5>
                    <?php if ($nextAppointment): ?>
                        <div class="p-3 bg-light rounded border-start border-4 border-success mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold text-dark">Dr. <?php echo htmlspecialchars($nextAppointment['doc_first'] . ' ' . $nextAppointment['doc_last']); ?></span>
                                <span class="badge bg-warning text-dark text-capitalize"><?php echo htmlspecialchars($nextAppointment['status']); ?></span>
                            </div>
                            <p class="mb-1 text-secondary"><i class="far fa-calendar-alt me-2"></i><?php echo date('l, M j, Y', strtotime($nextAppointment['appointment_date'])); ?></p>
                            <p class="mb-2 text-secondary"><i class="far fa-clock me-2"></i><?php echo date('g:i A', strtotime($nextAppointment['appointment_time'])); ?></p>
                            <p class="mb-0 text-secondary"><i class="fas fa-clinic-medical me-2"></i><?php echo htmlspecialchars($nextAppointment['clinic_name']); ?></p>
                        </div>
                        <p class="small text-muted"><i class="fas fa-info-circle me-1"></i>Reason: <?php echo htmlspecialchars($nextAppointment['reason']); ?></p>
                        <div class="mt-4">
                            <a href="appointments.php" class="btn btn-outline-primary btn-sm">Manage Appointments</a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="far fa-calendar-times fs-1 mb-3 text-secondary opacity-50"></i>
                            <p class="mb-0">No upcoming appointments scheduled.</p>
                            <a href="appointment-calendar.php" class="btn btn-sm btn-primary text-white mt-3">Book One Now</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Recent Prescription -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100 p-4">
                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-prescription me-2"></i>Recent Prescription</h5>
                    <?php if ($recentPrescription): ?>
                        <div class="p-3 bg-light rounded border-start border-4 border-primary mb-3">
                            <h6 class="fw-bold text-dark"><?php echo htmlspecialchars($recentPrescription['medicine_name']); ?></h6>
                            <p class="small text-muted mb-2">Prescribed by Dr. <?php echo htmlspecialchars($recentPrescription['doc_first'] . ' ' . $recentPrescription['doc_last']); ?></p>
                            <hr class="my-2">
                            <div class="row g-2 text-secondary small">
                                <div class="col-6"><strong>Dosage:</strong> <?php echo htmlspecialchars($recentPrescription['dosage']); ?></div>
                                <div class="col-6"><strong>Frequency:</strong> <?php echo htmlspecialchars($recentPrescription['frequency']); ?></div>
                                <div class="col-6"><strong>Duration:</strong> <?php echo htmlspecialchars($recentPrescription['duration']); ?></div>
                            </div>
                        </div>
                        <?php if (!empty($recentPrescription['instructions'])): ?>
                            <p class="small text-muted mb-3"><strong>Instructions:</strong> <?php echo htmlspecialchars($recentPrescription['instructions']); ?></p>
                        <?php endif; ?>
                        <div class="mt-auto">
                            <a href="prescriptions.php" class="btn btn-outline-primary btn-sm">View All Prescriptions</a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-prescription-bottle fs-1 mb-3 text-secondary opacity-50"></i>
                            <p class="mb-0">No prescriptions found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
