<?php
/**
 * Admin - Manage Identity Verification Requests
 * Deep Technologies Healthcare Solutions
 */
$pageTitle = "Manage Identity Verifications - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Decryption helper
function decryptAadhaar($encryptedData) {
    if (empty($encryptedData)) return 'N/A';
    $key = hash('sha256', 'DeepTechSecretKey2026!#$@');
    $data = base64_decode($encryptedData);
    if (strpos($data, '::') !== false) {
        list($encrypted_data, $iv) = explode('::', $data, 2);
        return openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv);
    }
    return 'Decryption Error';
}

// POST Action Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Verification failed.";
    } else {
        $verifyId = intval($_POST['verification_id'] ?? 0);
        $action = $_POST['action']; // 'approve' or 'reject'
        $newStatus = ($action === 'approve') ? 'verified' : 'rejected';
        
        try {
            // Find verification record and get user details
            $stmt = $db->prepare("SELECT user_id FROM patient_verifications WHERE id = ?");
            $stmt->execute([$verifyId]);
            $verRecord = $stmt->fetch();
            
            if (!$verRecord) {
                $error = "Verification record not found.";
            } else {
                $targetUserId = $verRecord['user_id'];
                
                $db->beginTransaction();
                
                // Update verification status
                $stmt = $db->prepare("
                    UPDATE patient_verifications 
                    SET status = ?, verified_by = ?, verified_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$newStatus, $_SESSION['user_id'], $verifyId]);
                
                // Check if user is a doctor
                $stmt = $db->prepare("SELECT id FROM doctors WHERE user_id = ?");
                $stmt->execute([$targetUserId]);
                $doctor = $stmt->fetch();
                
                if ($doctor) {
                    // Update doctor's verification status
                    $stmt = $db->prepare("UPDATE doctors SET verification_status = ? WHERE user_id = ?");
                    $stmt->execute([$newStatus, $targetUserId]);
                }
                
                $db->commit();
                logAudit($_SESSION['user_id'], 'admin_identity_review', "Admin reviewed verification ID #{$verifyId}. Action: {$action}");
                $success = "Verification request status set to " . ucfirst($newStatus) . " successfully.";
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to process verification action: " . $e->getMessage();
        }
    }
}

// Search and filter params
$filterStatus = $_GET['status'] ?? 'pending';
if (!in_array($filterStatus, ['pending', 'verified', 'rejected'])) {
    $filterStatus = 'pending';
}

try {
    // Select verification records
    $stmt = $db->prepare("
        SELECT pv.*, u.username, u.email, u.role, 
               p.first_name AS pat_fname, p.last_name AS pat_lname,
               d.first_name AS doc_fname, d.last_name AS doc_lname
        FROM patient_verifications pv
        JOIN users u ON pv.user_id = u.id
        LEFT JOIN patients p ON u.id = p.user_id
        LEFT JOIN doctors d ON u.id = d.user_id
        WHERE pv.status = ?
        ORDER BY pv.created_at ASC
    ");
    $stmt->execute([$filterStatus]);
    $verifications = $stmt->fetchAll();
    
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
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Identity Verification Audits</h2>
                <p class="text-secondary mb-0">Inspect secure AES-256 decrypted government IDs and approve licensing rights.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Tabs for status filter -->
        <ul class="nav nav-pills mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo ($filterStatus === 'pending') ? 'active' : ''; ?>" href="verifications.php?status=pending">
                    <i class="fas fa-hourglass-half me-1"></i> Pending Review (<?php echo ($filterStatus === 'pending') ? count($verifications) : '...'; ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($filterStatus === 'verified') ? 'active text-white bg-success' : 'text-success'; ?>" href="verifications.php?status=verified">
                    <i class="fas fa-check-circle me-1"></i> Verified Badges
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($filterStatus === 'rejected') ? 'active text-white bg-danger' : 'text-danger'; ?>" href="verifications.php?status=rejected">
                    <i class="fas fa-times-circle me-1"></i> Rejected Applications
                </a>
            </li>
        </ul>

        <!-- Data Grid -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($verifications) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Role</th>
                                <th>Decrypted Aadhaar/ID</th>
                                <th>Details / License</th>
                                <th>Documents File</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($verifications as $v): 
                                $fullName = '';
                                if ($v['role'] === 'doctor') {
                                    $fullName = 'Dr. ' . $v['doc_fname'] . ' ' . $v['doc_lname'];
                                } else {
                                    $fullName = $v['pat_fname'] . ' ' . $v['pat_lname'];
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($fullName ?: 'Incomplete Profile'); ?></div>
                                        <small class="text-secondary">Username: <?php echo htmlspecialchars($v['username']); ?></small><br>
                                        <small class="text-muted">Email: <?php echo htmlspecialchars($v['email']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo ($v['role'] === 'doctor') ? 'bg-info' : 'bg-primary'; ?> text-white">
                                            <?php echo ucfirst($v['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <code class="text-primary fw-bold fs-6">
                                            <?php echo htmlspecialchars(decryptAadhaar($v['aadhaar_encrypted'])); ?>
                                        </code>
                                    </td>
                                    <td>
                                        <?php if ($v['role'] === 'doctor'): ?>
                                            <div class="small text-dark"><strong>License Key:</strong></div>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($v['license_number'] ?: 'N/A'); ?></span>
                                        <?php else: ?>
                                            <span class="text-secondary small">General Patient ID</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($v['document_path']): ?>
                                            <a href="../<?php echo htmlspecialchars($v['document_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-file-pdf me-1"></i> View Document
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">No File Uploaded</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($v['status'] === 'pending'): ?>
                                            <form action="verifications.php?status=pending" method="POST" class="d-inline-block">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="verification_id" value="<?php echo $v['id']; ?>">
                                                
                                                <button type="submit" name="action" value="approve" class="btn btn-sm btn-success text-white me-1">
                                                    <i class="fas fa-check me-1"></i> Approve
                                                </button>
                                                <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger text-white">
                                                    <i class="fas fa-times me-1"></i> Reject
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-secondary small">Reviewed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-secondary">
                    <i class="fas fa-shield-alt fa-3x mb-3 text-muted"></i>
                    <p class="mb-0">No verification requests found in this queue.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
