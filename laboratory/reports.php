<?php
/**
 * Laboratory Diagnostic Reports - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Laboratory Reports - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    header("Location: " . SITE_URL . "/login.php");
    exit();
}

require_once __DIR__ . '/../database/connection.php';
$db = getDBConnection();
$error = '';
$success = '';

// Handle Lab Report Upload (Admin & Receptionist only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_SESSION['role'], ['admin', 'receptionist']) && isset($_POST['action']) && $_POST['action'] === 'upload_report') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $bookingId = intval($_POST['booking_id'] ?? 0);
        
        if (empty($_FILES['report_file']['name'])) {
            $error = "Please choose a file to upload.";
        } else {
            try {
                // Ensure upload folder exists
                $uploadDir = __DIR__ . '/../uploads/lab_reports/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileName = time() . '_' . basename($_FILES['report_file']['name']);
                $targetFile = $uploadDir . $fileName;
                $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

                // Restrict types to PDF/Images
                if (!in_array($fileType, ['pdf', 'png', 'jpg', 'jpeg'])) {
                    $error = "Only PDF, JPG, JPEG, and PNG files are allowed.";
                } elseif (move_uploaded_file($_FILES['report_file']['tmp_name'], $targetFile)) {
                    $relativePath = 'uploads/lab_reports/' . $fileName;
                    
                    // Update lab_reports status to completed
                    $stmt = $db->prepare("UPDATE lab_reports SET report_path = ?, status = 'completed', uploaded_at = NOW() WHERE id = ?");
                    $stmt->execute([$relativePath, $bookingId]);
                    
                    $success = "Laboratory report uploaded and status completed successfully!";
                } else {
                    $error = "Failed to upload file. Please check folder permissions.";
                }
            } catch (Exception $e) {
                $error = "Upload failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch list of lab reports based on role
$reports = [];
try {
    if ($_SESSION['role'] === 'patient') {
        // Fetch patient profile
        $stmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $patient = $stmt->fetch();
        $patientId = $patient['id'] ?? 0;
        
        $stmt = $db->prepare("
            SELECT r.*, t.name AS test_name, t.cost, d.first_name AS doc_first, d.last_name AS doc_last
            FROM lab_reports r
            JOIN lab_tests t ON r.test_id = t.id
            LEFT JOIN appointments a ON r.patient_id = a.patient_id AND a.status = 'completed'
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE r.patient_id = ? AND r.status = 'completed'
            GROUP BY r.id
            ORDER BY r.uploaded_at DESC
        ");
        $stmt->execute([$patientId]);
        $reports = $stmt->fetchAll();
    } else {
        // Admins, Doctors, Receptionists see all bookings/reports
        $reports = $db->query("
            SELECT r.*, t.name AS test_name, t.cost, p.first_name, p.last_name, p.phone
            FROM lab_reports r
            JOIN lab_tests t ON r.test_id = t.id
            JOIN patients p ON r.patient_id = p.id
            ORDER BY r.created_at DESC
        ")->fetchAll();
    }
} catch (Exception $e) {
    $error = "Failed to load reports: " . $e->getMessage();
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="mb-4">
            <h2 class="fw-bold mb-1 text-primary">Diagnostic & Laboratory Reports</h2>
            <p class="text-secondary mb-0">View clinical reports and download laboratory findings.</p>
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

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0 py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="fas fa-microscope me-2 text-primary"></i>Laboratory Diagnosis Roster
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
                            <th>Status</th>
                            <th>Release Date</th>
                            <th class="text-end pe-4">Reports / Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="<?php echo $_SESSION['role'] === 'patient' ? 5 : 6; ?>" class="text-center py-5 text-muted">
                                    <i class="fas fa-file-medical fa-3x mb-3 d-block text-muted"></i>
                                    No completed diagnostic reports available yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $r): ?>
                                <tr>
                                    <?php if ($_SESSION['role'] !== 'patient'): ?>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-dark"><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($r['phone']); ?></small>
                                    </td>
                                    <?php endif; ?>
                                    <td class="<?php echo $_SESSION['role'] === 'patient' ? 'ps-4' : ''; ?> fw-semibold text-dark">
                                        <?php echo htmlspecialchars($r['test_name']); ?>
                                    </td>
                                    <td class="fw-bold">$<?php echo number_format($r['cost'], 2); ?></td>
                                    <td>
                                        <?php if ($r['status'] === 'completed'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-check-circle me-1"></i>Released</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="fas fa-clock me-1"></i>Awaiting File</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-secondary">
                                        <?php echo $r['uploaded_at'] ? htmlspecialchars($r['uploaded_at']) : '<em class="text-muted">Pending</em>'; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if ($r['status'] === 'completed'): ?>
                                            <?php if (!empty($r['report_path'])): ?>
                                                <a href="<?php echo SITE_URL . '/' . htmlspecialchars($r['report_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-download me-1"></i>Download Report
                                                </a>
                                            <?php else: ?>
                                                <a href="<?php echo SITE_URL; ?>/reports/export-pdf.php?type=lab_report&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-file-pdf me-1"></i>Generate PDF
                                                </a>
                                            <?php endif; ?>
                                        <?php elseif (in_array($_SESSION['role'], ['admin', 'receptionist'])): ?>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="openUploadModal(<?php echo $r['id']; ?>, '<?php echo htmlspecialchars($r['test_name']); ?>')">
                                                <i class="fas fa-upload me-1"></i>Upload Results
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">In Process</span>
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

<?php if (in_array($_SESSION['role'], ['admin', 'receptionist'])): ?>
<!-- Upload Report Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="uploadModalLabel"><i class="fas fa-upload me-2"></i>Upload Test Results</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="action" value="upload_report">
                    <input type="hidden" name="booking_id" id="upload-booking-id" value="">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Diagnostic Test</label>
                        <input type="text" id="upload-test-name" class="form-control bg-light" readonly>
                    </div>
                    
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Choose Report File (PDF or Image) *</label>
                        <input type="file" name="report_file" class="form-control" accept=".pdf, .png, .jpg, .jpeg" required>
                        <small class="text-muted d-block mt-2">Accepted formats: PDF, PNG, JPG, JPEG (Max 5MB)</small>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 p-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Publish Results</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openUploadModal(bookingId, testName) {
    document.getElementById('upload-booking-id').value = bookingId;
    document.getElementById('upload-test-name').value = testName;
    
    var modal = new bootstrap.Modal(document.getElementById('uploadModal'));
    modal.show();
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
