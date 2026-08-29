<?php
/**
 * Super Admin Dashboard - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Super Admin Dashboard - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Handle Approval Decisions (Doctor & Hospital Approval Workflows)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $action = $_POST['action'];
        
        // Doctor Approvals
        if ($action === 'approve_doctor' && isset($_POST['doctor_id'])) {
            $docId = intval($_POST['doctor_id']);
            try {
                $stmt = $db->prepare("UPDATE doctors SET status = 'approved' WHERE id = ?");
                $stmt->execute([$docId]);
                logAudit($_SESSION['user_id'], 'approve_doctor', 'Approved Doctor ID: ' . $docId);
                $success = "Doctor account approved successfully.";
            } catch (Exception $e) {
                $error = "Approval update failed: " . $e->getMessage();
            }
        } elseif ($action === 'reject_doctor' && isset($_POST['doctor_id'])) {
            $docId = intval($_POST['doctor_id']);
            try {
                $stmt = $db->prepare("UPDATE doctors SET status = 'rejected' WHERE id = ?");
                $stmt->execute([$docId]);
                logAudit($_SESSION['user_id'], 'reject_doctor', 'Rejected Doctor ID: ' . $docId);
                $success = "Doctor account status set to rejected.";
            } catch (Exception $e) {
                $error = "Rejection update failed: " . $e->getMessage();
            }
        }
        
        // Hospital Approvals
        elseif ($action === 'approve_hospital' && isset($_POST['hospital_id'])) {
            $hospId = intval($_POST['hospital_id']);
            try {
                $stmt = $db->prepare("UPDATE hospitals SET status = 'approved' WHERE id = ?");
                $stmt->execute([$hospId]);
                logAudit($_SESSION['user_id'], 'approve_hospital', 'Approved Hospital ID: ' . $hospId);
                $success = "Hospital branch approved successfully.";
            } catch (Exception $e) {
                $error = "Hospital approval failed: " . $e->getMessage();
            }
        } elseif ($action === 'reject_hospital' && isset($_POST['hospital_id'])) {
            $hospId = intval($_POST['hospital_id']);
            try {
                $stmt = $db->prepare("UPDATE hospitals SET status = 'rejected' WHERE id = ?");
                $stmt->execute([$hospId]);
                logAudit($_SESSION['user_id'], 'reject_hospital', 'Rejected Hospital ID: ' . $hospId);
                $success = "Hospital status set to rejected.";
            } catch (Exception $e) {
                $error = "Hospital rejection failed: " . $e->getMessage();
            }
        }
    }
}

try {
    // 1. Metric: Total Hospitals
    $hospitalsCount = $db->query("SELECT COUNT(*) AS total FROM hospitals WHERE status = 'approved'")->fetch()['total'] ?? 0;
    
    // 2. Metric: Total Doctors
    $doctorsCount = $db->query("SELECT COUNT(*) AS total FROM doctors WHERE status = 'approved'")->fetch()['total'] ?? 0;
    
    // 3. Metric: Total Patients
    $patientsCount = $db->query("SELECT COUNT(*) AS total FROM patients")->fetch()['total'] ?? 0;
    
    // 4. Metric: Daily Appointments (Today)
    $appointmentsToday = $db->query("SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = CURDATE()")->fetch()['total'] ?? 0;
    
    // 5. Metric: Monthly Revenue
    $revenueThisMonth = $db->query("
        SELECT SUM(amount) AS total 
        FROM payments 
        WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())
    ")->fetch()['total'] ?? 0.00;

    // Fetch Pending Doctors Approvals Queue
    $pendingDoctors = $db->query("
        SELECT d.id, d.first_name, d.last_name, d.specialization, d.phone, u.email
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        WHERE d.status = 'pending'
        ORDER BY d.created_at ASC
    ")->fetchAll();

    // Fetch Pending Hospitals Approvals Queue
    $pendingHospitals = $db->query("
        SELECT id, name, code, phone, email, village_town_city
        FROM hospitals
        WHERE status = 'pending'
        ORDER BY created_at ASC
    ")->fetchAll();

    // Fetch recent 5 appointments system-wide
    $recentAppointments = $db->query("
        SELECT a.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last, h.name AS hosp_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        LEFT JOIN hospitals h ON d.hospital_id = h.id
        ORDER BY a.created_at DESC
        LIMIT 5
    ")->fetchAll();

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
                <h2 class="fw-bold mb-1 text-primary">Super Admin Control Center</h2>
                <p class="text-secondary mb-0">Manage multi-hospital networks, review approvals, and track enterprise metrics.</p>
            </div>
            <div>
                <a href="analytics.php" class="btn btn-primary text-white"><i class="fas fa-chart-line me-2"></i>Analytics Charts</a>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2" role="alert">
                <small><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></small>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2" role="alert">
                <small><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?></small>
            </div>
        <?php endif; ?>

        <!-- Super Admin Metrics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center border-start border-4 border-success">
                    <span class="text-secondary small d-block mb-1">Approved Hospitals</span>
                    <h3 class="fw-bold mb-0 text-success"><i class="fas fa-hospital me-2"></i><?php echo $hospitalsCount; ?></h3>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center border-start border-4 border-primary">
                    <span class="text-secondary small d-block mb-1">Active Doctors</span>
                    <h3 class="fw-bold mb-0 text-primary"><i class="fas fa-user-md me-2"></i><?php echo $doctorsCount; ?></h3>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center border-start border-4 border-info">
                    <span class="text-secondary small d-block mb-1">Total Patients</span>
                    <h3 class="fw-bold mb-0 text-info"><i class="fas fa-user-injured me-2"></i><?php echo $patientsCount; ?></h3>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-sm-6">
                <div class="card p-3 border-0 shadow-sm text-center border-start border-4 border-warning">
                    <span class="text-secondary small d-block mb-1">Today's Appointments</span>
                    <h3 class="fw-bold mb-0 text-warning"><i class="fas fa-calendar-day me-2"></i><?php echo $appointmentsToday; ?></h3>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-sm-12">
                <div class="card p-3 border-0 shadow-sm text-center border-start border-4 border-success">
                    <span class="text-secondary small d-block mb-1">Monthly Revenue (INR)</span>
                    <h3 class="fw-bold mb-0 text-success"><i class="fas fa-hand-holding-usd me-2"></i>₹<?php echo number_format($revenueThisMonth, 2); ?></h3>
                </div>
            </div>
        </div>

        <!-- Approvals Queues Row -->
        <div class="row g-4 mb-4">
            <!-- Doctor Approvals -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-user-check me-2"></i>Doctor Registrations Queue</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Doctor</th>
                                    <th>Specialty</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendingDoctors)): ?>
                                    <tr>
                                        <td colspan="3" class="text-muted text-center py-3">No pending doctor approvals.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pendingDoctors as $doc): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold">Dr. <?php echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($doc['email']); ?></small>
                                            </td>
                                            <td><span class="badge bg-primary-subtle text-primary"><?php echo htmlspecialchars($doc['specialization']); ?></span></td>
                                            <td class="text-end">
                                                <form action="dashboard.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="doctor_id" value="<?php echo $doc['id']; ?>">
                                                    <button type="submit" name="action" value="approve_doctor" class="btn btn-sm btn-success text-white me-1" title="Approve"><i class="fas fa-check"></i></button>
                                                    <button type="submit" name="action" value="reject_doctor" class="btn btn-sm btn-danger" title="Reject"><i class="fas fa-times"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Hospital Approvals -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-hospital-symbol me-2"></i>Hospital Branches Queue</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Hospital Branch</th>
                                    <th>Code</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendingHospitals)): ?>
                                    <tr>
                                        <td colspan="3" class="text-muted text-center py-3">No pending hospital approvals.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pendingHospitals as $hosp): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($hosp['name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($hosp['village_town_city']); ?></small>
                                            </td>
                                            <td><code><?php echo htmlspecialchars($hosp['code']); ?></code></td>
                                            <td class="text-end">
                                                <form action="dashboard.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="hospital_id" value="<?php echo $hosp['id']; ?>">
                                                    <button type="submit" name="action" value="approve_hospital" class="btn btn-sm btn-success text-white me-1" title="Approve"><i class="fas fa-check"></i></button>
                                                    <button type="submit" name="action" value="reject_hospital" class="btn btn-sm btn-danger" title="Reject"><i class="fas fa-times"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Appointments Logs -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-clock me-2"></i>Recent System Appointments</h5>
                    <?php if (count($recentAppointments) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAppointments as $app): ?>
                                        <tr>
                                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($app['pat_first'] . ' ' . $app['pat_last']); ?></td>
                                            <td>
                                                <div>Dr. <?php echo htmlspecialchars($app['doc_first'] . ' ' . $app['doc_last']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($app['hosp_name'] ?? 'No Hospital'); ?></small>
                                            </td>
                                            <td>
                                                <div class="text-dark small fw-semibold"><?php echo $app['appointment_date']; ?></div>
                                                <small class="text-muted"><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></small>
                                            </td>
                                            <td>
                                                <?php 
                                                $statusClass = 'bg-secondary';
                                                if ($app['status'] === 'confirmed') $statusClass = 'bg-success';
                                                if ($app['status'] === 'pending') $statusClass = 'bg-warning text-dark';
                                                if ($app['status'] === 'completed') $statusClass = 'bg-primary';
                                                if ($app['status'] === 'cancelled') $statusClass = 'bg-danger';
                                                if ($app['status'] === 'rescheduled') $statusClass = 'bg-info text-dark';
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?> text-capitalize"><?php echo htmlspecialchars($app['status']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center py-4">No appointment files located.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Action Links -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-cogs me-2"></i>System Tasks</h5>
                    <div class="d-flex flex-column gap-3">
                        <a href="hospitals.php" class="btn btn-outline-primary text-start py-2"><i class="fas fa-hospital me-2"></i>Manage Hospital Registry</a>
                        <a href="doctors.php" class="btn btn-outline-primary text-start py-2"><i class="fas fa-user-md me-2"></i>Manage Doctor Accounts</a>
                        <a href="patients.php" class="btn btn-outline-primary text-start py-2"><i class="fas fa-user-injured me-2"></i>Manage Patient Profiles</a>
                        <a href="excel-import.php" class="btn btn-outline-success text-start py-2"><i class="fas fa-file-import me-2"></i>Excel Bulk Import / Export</a>
                        <a href="reports.php" class="btn btn-outline-success text-start py-2"><i class="fas fa-file-invoice-dollar me-2"></i>System Revenue Reports</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
