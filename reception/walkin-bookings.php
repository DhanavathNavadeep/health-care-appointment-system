<?php
/**
 * Walk-in Booking Screen - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Walk-in Bookings - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('receptionist');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "Security verification failed.";
    } else {
        $patientId = intval($_POST['patient_id'] ?? 0);
        $clinicId = intval($_POST['clinic_id'] ?? 0);
        $doctorId = intval($_POST['doctor_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $date = $_POST['appointment_date'] ?? date('Y-m-d');
        $time = $_POST['appointment_time'] ?? date('H:i:s');

        if ($patientId <= 0 || $clinicId <= 0 || $doctorId <= 0 || empty($reason)) {
            $error = "All booking parameters are required.";
        } else {
            try {
                $db->beginTransaction();

                // 1. Create Appointment
                $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, clinic_id, appointment_date, appointment_time, consultation_type, status, reason) VALUES (?, ?, ?, ?, ?, 'clinic', 'confirmed', ?)");
                $stmt->execute([$patientId, $doctorId, $clinicId, $date, $time, $reason]);
                $apptId = $db->lastInsertId();

                // 2. Auto Generate Check-In Token
                $tokenNumber = "TKN-" . rand(100, 999);
                $stmtToken = $db->prepare("INSERT INTO appointment_tokens (appointment_id, token_number, status) VALUES (?, ?, 'waiting')");
                $stmtToken->execute([$apptId, $tokenNumber]);

                $db->commit();
                logAudit($_SESSION['user_id'], 'walkin_booking', "Booked walk-in appointment ID: {$apptId} | Issued Token: {$tokenNumber}");

                $success = "Walk-in appointment reserved! Token Number Issued: <strong>{$tokenNumber}</strong>";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Booking failed: " . $e->getMessage();
            }
        }
    }
}

try {
    // Fetch lists
    $patients = $db->query("SELECT id, first_name, last_name, phone FROM patients ORDER BY first_name ASC")->fetchAll();
    $clinics = $db->query("SELECT id, name FROM clinics")->fetchAll();
    $doctors = $db->query("SELECT id, first_name, last_name, specialization FROM doctors WHERE status = 'approved'")->fetchAll();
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
        <h2 class="fw-bold mb-1 text-primary"><i class="fas fa-calendar-plus me-2"></i>Walk-in Booking</h2>
        <p class="text-secondary mb-4">Book immediate consults and queue token registrations directly.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2"><small><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></small></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2"><small><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></small></div>
        <?php endif; ?>

        <div class="card p-4 shadow-sm border-0 max-width-600">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="mb-3">
                    <label class="form-label small">Select Patient Profile</label>
                    <select name="patient_id" class="form-select" required>
                        <option value="">-- Choose Patient --</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name'] . ' (' . $p['phone'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small">Select OPD Clinic Branch</label>
                    <select name="clinic_id" class="form-select" required>
                        <option value="">-- Choose Clinic --</option>
                        <?php foreach ($clinics as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small">Select Doctor Specialist</label>
                    <select name="doctor_id" class="form-select" required>
                        <option value="">-- Choose Doctor --</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?php echo $d['id']; ?>">Dr. <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name'] . ' (' . $d['specialization'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small">Appointment Date</label>
                        <input type="date" name="appointment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Appointment Time</label>
                        <input type="time" name="appointment_time" class="form-control" value="<?php echo date('H:i'); ?>" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small">Diagnosis Symptoms / Reason</label>
                    <textarea name="reason" class="form-control" rows="2" placeholder="Describe clinical symptoms" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary text-white w-100 py-2"><i class="fas fa-plus-circle me-1"></i>Issue Walk-in Token</button>
            </form>
        </div>
    </div>
    <?php include_once __DIR__ . '/../includes/footer.php'; ?>
</div>
</body>
</html>
