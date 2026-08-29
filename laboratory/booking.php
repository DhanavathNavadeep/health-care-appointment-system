<?php
/**
 * Laboratory Test Bookings - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Laboratory Bookings - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    header("Location: " . SITE_URL . "/login.php");
    exit();
}

require_once __DIR__ . '/../database/connection.php';
$db = getDBConnection();
$error = '';
$success = '';

// Handle Booking Submission (Patient only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'patient') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $testId = intval($_POST['test_id'] ?? 0);
        
        if ($testId <= 0) {
            $error = "Please select a valid laboratory test.";
        } else {
            try {
                // Fetch Patient ID
                $stmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $patient = $stmt->fetch();
                
                if (!$patient) {
                    $error = "Patient profile not found.";
                } else {
                    $patientId = $patient['id'];
                    
                    // Create pending lab report entry (represents a booking)
                    $stmt = $db->prepare("INSERT INTO lab_reports (patient_id, test_id, report_path, status, created_at) VALUES (?, ?, '', 'pending', NOW())");
                    $stmt->execute([$patientId, $testId]);
                    
                    $success = "Laboratory test booked successfully! Please visit our clinic desk for sample collection.";
                }
            } catch (Exception $e) {
                $error = "Booking failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch lists
$labTests = [];
$bookings = [];

try {
    // 1. Fetch available lab tests
    $labTests = $db->query("SELECT * FROM lab_tests ORDER BY name ASC")->fetchAll();
    
    // 2. Fetch bookings based on role
    if ($_SESSION['role'] === 'patient') {
        // Fetch patient profile
        $stmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $patient = $stmt->fetch();
        $patientId = $patient['id'] ?? 0;
        
        $stmt = $db->prepare("
            SELECT r.*, t.name AS test_name, t.cost
            FROM lab_reports r
            JOIN lab_tests t ON r.test_id = t.id
            WHERE r.patient_id = ?
            ORDER BY r.created_at DESC
        ");
        $stmt->execute([$patientId]);
        $bookings = $stmt->fetchAll();
    } else {
        // Admins, Doctors, Receptionists see all bookings
        $bookings = $db->query("
            SELECT r.*, t.name AS test_name, t.cost, p.first_name, p.last_name, p.phone
            FROM lab_reports r
            JOIN lab_tests t ON r.test_id = t.id
            JOIN patients p ON r.patient_id = p.id
            ORDER BY r.created_at DESC
        ")->fetchAll();
    }
} catch (Exception $e) {
    $error = "Failed to load bookings: " . $e->getMessage();
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Laboratory Bookings</h2>
                <p class="text-secondary mb-0">Book laboratory diagnostics and view check-in records.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php if ($_SESSION['role'] === 'patient'): ?>
            <!-- Booking Form -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-microscope me-2 text-primary"></i>Book New Test</h5>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Select Test Type *</label>
                            <select name="test_id" class="form-select py-2" required>
                                <option value="">-- Choose Diagnostic Test --</option>
                                <?php foreach ($labTests as $t): ?>
                                    <option value="<?php echo $t['id']; ?>">
                                        <?php echo htmlspecialchars($t['name']); ?> - $<?php echo number_format($t['cost'], 2); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-calendar-check me-2"></i>Schedule Lab Test
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- Bookings List -->
            <div class="<?php echo $_SESSION['role'] === 'patient' ? 'col-lg-8' : 'col-12'; ?>">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0 py-3">
                        <h5 class="card-title fw-bold mb-0 text-dark">
                            <i class="fas fa-file-medical-alt me-2 text-primary"></i>Lab Orders & Bookings
                        </h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <?php if ($_SESSION['role'] !== 'patient'): ?>
                                    <th class="ps-4">Patient</th>
                                    <?php endif; ?>
                                    <th class="<?php echo $_SESSION['role'] === 'patient' ? 'ps-4' : ''; ?>">Test Name</th>
                                    <th>Cost</th>
                                    <th>Booked On</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bookings)): ?>
                                    <tr>
                                        <td colspan="<?php echo $_SESSION['role'] === 'patient' ? 4 : 5; ?>" class="text-center py-5 text-muted">
                                            <i class="fas fa-vial fa-3x mb-3 d-block text-muted"></i>
                                            No laboratory bookings recorded.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bookings as $b): ?>
                                        <tr>
                                            <?php if ($_SESSION['role'] !== 'patient'): ?>
                                            <td class="ps-4">
                                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($b['first_name'] . ' ' . $b['last_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($b['phone']); ?></small>
                                            </td>
                                            <?php endif; ?>
                                            <td class="<?php echo $_SESSION['role'] === 'patient' ? 'ps-4' : ''; ?> fw-semibold text-dark">
                                                <?php echo htmlspecialchars($b['test_name']); ?>
                                            </td>
                                            <td class="fw-bold">$<?php echo number_format($b['cost'], 2); ?></td>
                                            <td class="text-secondary"><?php echo htmlspecialchars($b['created_at']); ?></td>
                                            <td>
                                                <?php if ($b['status'] === 'completed'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-check-circle me-1"></i>Completed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="fas fa-clock me-1"></i>Pending Sample</span>
                                                <?php endif; ?>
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
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
