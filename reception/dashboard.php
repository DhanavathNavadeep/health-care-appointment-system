<?php
/**
 * Receptionist Dashboard - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Receptionist Dashboard - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('receptionist');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Handle Patient Check-in Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkin_patient') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $apptId = intval($_POST['appointment_id']);
        try {
            // Check if token already exists
            $stmt = $db->prepare("SELECT id FROM appointment_tokens WHERE appointment_id = ?");
            $stmt->execute([$apptId]);
            $existingToken = $stmt->fetch();

            if ($existingToken) {
                $error = "Patient has already been checked in for this appointment.";
            } else {
                // Generate new token number
                $tokenNumber = "TKN-" . rand(100, 999);
                
                // Insert into tokens table
                $stmt = $db->prepare("INSERT INTO appointment_tokens (appointment_id, token_number, status) VALUES (?, ?, 'waiting')");
                $stmt->execute([$apptId, $tokenNumber]);

                // Update appointment status to confirmed
                $stmt = $db->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?");
                $stmt->execute([$apptId]);

                logAudit($_SESSION['user_id'], 'checkin_patient', "Checked in appointment ID: {$apptId} | Issued Token: {$tokenNumber}");
                $success = "Patient checked in successfully! Token Issued: <strong>{$tokenNumber}</strong>";
            }
        } catch (Exception $e) {
            $error = "Check-in failed: " . $e->getMessage();
        }
    }
}

try {
    // Metrics
    $totalPatients = $db->query("SELECT COUNT(*) AS total FROM patients")->fetch()['total'] ?? 0;
    $todayAppointments = $db->query("SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = CURDATE()")->fetch()['total'] ?? 0;
    $waitingTokens = $db->query("SELECT COUNT(*) AS total FROM appointment_tokens WHERE status = 'waiting'")->fetch()['total'] ?? 0;

    // Fetch Today's Appointments pending check-in
    $stmt = $db->prepare("
        SELECT a.*, p.first_name, p.last_name, p.phone, d.first_name AS doc_first, d.last_name AS doc_last, c.name AS clinic_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        JOIN clinics c ON a.clinic_id = c.id
        LEFT JOIN appointment_tokens t ON a.id = t.appointment_id
        WHERE a.appointment_date = CURDATE() AND t.id IS NULL AND a.status != 'cancelled'
        ORDER BY a.appointment_time ASC
    ");
    $stmt->execute();
    $appointments = $stmt->fetchAll();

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
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">OPD Receptionist Desk</h2>
                <p class="text-secondary mb-0">Powered by Deep Technologies | Manage walk-ins, register patients, and print tokens.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2"><small><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></small></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2"><small><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></small></div>
        <?php endif; ?>

        <!-- Reception KPIs -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0 text-center">
                    <span class="text-secondary small d-block mb-1">Total Registered Patients</span>
                    <h3 class="fw-bold mb-0 text-primary"><i class="fas fa-users me-2"></i><?php echo $totalPatients; ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0 text-center">
                    <span class="text-secondary small d-block mb-1">Today's Total Schedule</span>
                    <h3 class="fw-bold mb-0 text-success"><i class="fas fa-calendar-alt me-2"></i><?php echo $todayAppointments; ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0 text-center">
                    <span class="text-secondary small d-block mb-1">Currently Waiting in Lobby</span>
                    <h3 class="fw-bold mb-0 text-warning"><i class="fas fa-users-line me-2"></i><?php echo $waitingTokens; ?></h3>
                </div>
            </div>
        </div>

        <!-- Checkin Queue -->
        <div class="card p-3 shadow-sm border-0 mb-4">
            <h5 class="fw-bold text-dark mb-3">Today's Arrivals Pending Check-In</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Contact</th>
                            <th>Doctor Specialist</th>
                            <th>OPD Branch</th>
                            <th>Schedule Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($appointments)): ?>
                            <?php foreach ($appointments as $appt): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($appt['phone']); ?></td>
                                    <td>Dr. <?php echo htmlspecialchars($appt['doc_first'] . ' ' . $appt['doc_last']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['clinic_name']); ?></td>
                                    <td><strong><?php echo htmlspecialchars(date('h:i A', strtotime($appt['appointment_time']))); ?></strong></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="action" value="checkin_patient">
                                            <input type="hidden" name="appointment_id" value="<?php echo $appt['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success text-white"><i class="fas fa-check me-1"></i>Check-In & Token</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-check-circle text-success me-2"></i>All patients check-in complete for today.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php include_once __DIR__ . '/../includes/footer.php'; ?>
</div>
</body>
</html>
