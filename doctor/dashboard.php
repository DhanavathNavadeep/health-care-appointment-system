<?php
/**
 * Doctor Dashboard Page
 */
$pageTitle = "Doctor Dashboard - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('doctor');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();

try {
    // Fetch Doctor Info
    $stmt = $db->prepare("SELECT * FROM doctors WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $doctor = $stmt->fetch();
    
    if (!$doctor) {
        die("Doctor profile details not found. Please contact the system administrator.");
    }
    
    $doctorId = $doctor['id'];
    
    // Count today's appointments
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status != 'cancelled'");
    $stmt->execute([$doctorId]);
    $todayCount = $stmt->fetch()['total'] ?? 0;

    // Count pending appointments
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ? AND status = 'pending'");
    $stmt->execute([$doctorId]);
    $pendingCount = $stmt->fetch()['total'] ?? 0;

    // Count unique patients consulted
    $stmt = $db->prepare("SELECT COUNT(DISTINCT patient_id) AS total FROM appointments WHERE doctor_id = ? AND status = 'completed'");
    $stmt->execute([$doctorId]);
    $patientCount = $stmt->fetch()['total'] ?? 0;

    // Today's Appointments List
    $stmt = $db->prepare("
        SELECT a.*, p.first_name, p.last_name, p.dob, p.gender
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status != 'cancelled'
        ORDER BY a.appointment_time ASC
    ");
    $stmt->execute([$doctorId]);
    $todayAppointments = $stmt->fetchAll();

} catch (Exception $e) {
    die("Database Connection Error: " . $e->getMessage());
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
                <h2 class="fw-bold mb-1 text-primary">Welcome, Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h2>
                <p class="text-secondary mb-0">Specialist: <strong><?php echo htmlspecialchars($doctor['specialization']); ?></strong>. View today's schedule below.</p>
            </div>
            <div>
                <span class="badge bg-success p-2 rounded text-uppercase"><i class="fas fa-stethoscope me-1"></i>Active Practice</span>
            </div>
        </div>

        <!-- Metrics Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-4 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <span class="text-secondary small d-block mb-1">Today's Appointments</span>
                    <h3 class="fw-bold mb-0 text-success"><i class="fas fa-calendar-check me-2"></i><?php echo $todayCount; ?></h3>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <span class="text-secondary small d-block mb-1">Pending Approvals</span>
                    <h3 class="fw-bold mb-0 text-warning"><i class="fas fa-clock me-2"></i><?php echo $pendingCount; ?></h3>
                </div>
            </div>
            <div class="col-md-4 col-sm-12">
                <div class="card p-3 border-0 shadow-sm text-center">
                    <span class="text-secondary small d-block mb-1">Patients Diagnosed</span>
                    <h3 class="fw-bold mb-0 text-primary"><i class="fas fa-user-injured me-2"></i><?php echo $patientCount; ?></h3>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Today's Schedule Table -->
            <div class="col-12">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-calendar-day me-2"></i>Today's Appointment Schedule</h5>
                    
                    <?php if (count($todayAppointments) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Gender / DOB</th>
                                        <th>Time Slot</th>
                                        <th>Status</th>
                                        <th>Reason for Visit</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($todayAppointments as $app): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></div>
                                            </td>
                                            <td>
                                                <div class="small text-dark text-capitalize"><?php echo htmlspecialchars($app['gender']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($app['dob']); ?></small>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-primary"><i class="far fa-clock me-1"></i><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></span>
                                            </td>
                                            <td>
                                                <?php 
                                                $statusClass = 'bg-secondary';
                                                if ($app['status'] === 'confirmed') $statusClass = 'bg-success';
                                                if ($app['status'] === 'pending') $statusClass = 'bg-warning text-dark';
                                                if ($app['status'] === 'completed') $statusClass = 'bg-primary';
                                                if ($app['status'] === 'rescheduled') $statusClass = 'bg-info text-dark';
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?> text-capitalize"><?php echo htmlspecialchars($app['status']); ?></span>
                                            </td>
                                            <td><small class="text-muted"><?php echo htmlspecialchars($app['reason']); ?></small></td>
                                            <td class="text-end">
                                                <a href="appointments.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-cog me-1"></i>Manage</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="far fa-calendar-times fs-1 mb-3 text-secondary opacity-50"></i>
                            <p class="mb-0">No appointments scheduled for today.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
