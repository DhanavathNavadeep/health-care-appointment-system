<?php
/**
 * Identity & Document Verification Portal - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Identity Verification - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check: both patient and doctor roles allowed
requireRole(['patient', 'doctor']);

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

// AES-256-CBC Encryption helpers
function encryptAadhaar($aadhaar) {
    $key = hash('sha256', 'DeepTechSecretKey2026!#$@');
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($aadhaar, 'aes-256-cbc', $key, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

try {
    // Check if verification record exists
    $stmt = $db->prepare("SELECT * FROM patient_verifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    $verification = $stmt->fetch();
    
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// POST Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $aadhaar = trim($_POST['aadhaar'] ?? '');
        $license = trim($_POST['license'] ?? '');
        
        // Validation
        if (empty($aadhaar)) {
            $error = "Aadhaar / National ID number is required.";
        } elseif (!preg_match('/^[0-9]{12}$/', $aadhaar)) {
            $error = "Aadhaar number must be a 12-digit numeric code.";
        } elseif ($role === 'doctor' && empty($license)) {
            $error = "Medical registration license number is required for doctor accounts.";
        } elseif (!isset($_FILES['identity_doc']) || $_FILES['identity_doc']['error'] !== UPLOAD_ERR_OK) {
            $error = "Please upload a valid identity proof document.";
        } else {
            // Process file upload
            $file = $_FILES['identity_doc'];
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
            $fileType = $file['type'];
            
            if (!in_array($fileType, $allowedTypes)) {
                $error = "Invalid file type. Only PDF and JPG/JPEG/PNG images are allowed.";
            } else {
                // Ensure directory exists
                $uploadDir = __DIR__ . '/../uploads/verifications/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newFileName = 'UID_' . $userId . '_' . time() . '.' . $extension;
                $targetPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $relativeDocPath = 'uploads/verifications/' . $newFileName;
                    $encryptedAadhaar = encryptAadhaar($aadhaar);
                    
                    try {
                        $db->beginTransaction();
                        
                        // Insert or Update verification
                        if ($verification) {
                            $stmt = $db->prepare("
                                UPDATE patient_verifications 
                                SET aadhaar_encrypted = ?, document_path = ?, license_number = ?, status = 'pending', verified_by = NULL, verified_at = NULL 
                                WHERE id = ?
                            ");
                            $stmt->execute([$encryptedAadhaar, $relativeDocPath, $license ?: null, $verification['id']]);
                        } else {
                            $stmt = $db->prepare("
                                INSERT INTO patient_verifications (user_id, aadhaar_encrypted, document_path, license_number, status) 
                                VALUES (?, ?, ?, ?, 'pending')
                            ");
                            $stmt->execute([$userId, $encryptedAadhaar, $relativeDocPath, $license ?: null]);
                        }
                        
                        // Update doctor status if applicable
                        if ($role === 'doctor') {
                            $stmt = $db->prepare("UPDATE doctors SET license_number = ?, verification_status = 'pending' WHERE user_id = ?");
                            $stmt->execute([$license, $userId]);
                        }
                        
                        $db->commit();
                        logAudit($userId, 'identity_verification_submit', "User uploaded identity proof for verification");
                        $success = "Identity documents submitted successfully! Our administrators will review them shortly.";
                        
                        // Reload verification state
                        $stmt = $db->prepare("SELECT * FROM patient_verifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
                        $stmt->execute([$userId]);
                        $verification = $stmt->fetch();
                        
                    } catch (Exception $e) {
                        $db->rollBack();
                        $error = "Transaction failed: " . $e->getMessage();
                    }
                } else {
                    $error = "Failed to save uploaded document on server.";
                }
            }
        }
    }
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
                <h2 class="fw-bold mb-1 text-primary">Identity Verification Portal</h2>
                <p class="text-secondary mb-0">Verify your government credentials to unlock secure virtual health consultations.</p>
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

        <div class="row g-4">
            <!-- Left Info Panel -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm p-4 h-100 bg-light">
                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-shield-alt me-2"></i>Security & Compliance</h5>
                    <p class="text-dark small">To comply with healthcare regulations and ensure secure online prescriptions, all virtual consultants and patients must undergo mandatory identity checks.</p>
                    
                    <div class="mb-3 d-flex align-items-start">
                        <div class="fs-4 text-success me-3"><i class="fas fa-user-shield"></i></div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">AES-256 Encryption</h6>
                            <small class="text-secondary">Your Aadhaar/ID data is encrypted using military-grade security before it is stored on our servers.</small>
                        </div>
                    </div>
                    <div class="mb-3 d-flex align-items-start">
                        <div class="fs-4 text-success me-3"><i class="fas fa-eye-slash"></i></div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Restricted Access</h6>
                            <small class="text-secondary">Only authorized compliance administrators can securely review and authenticate your submitted documents.</small>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-3 bg-white border rounded">
                        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-info-circle text-primary me-2"></i>Required Checklist</h6>
                        <ul class="text-secondary small ps-3 mb-0">
                            <li>12-digit numeric Aadhaar/ID number</li>
                            <li>Clear photograph or scan of the physical card</li>
                            <?php if ($role === 'doctor'): ?>
                                <li>State or National Medical Registration License Number</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Right Form Panel -->
            <div class="col-md-7">
                <?php if ($verification && $verification['status'] === 'verified'): ?>
                    <div class="card border-0 shadow-sm p-5 text-center bg-white h-100">
                        <div class="text-success mb-4"><i class="fas fa-check-circle fa-4x animate__animated animate__bounceIn"></i></div>
                        <h3 class="fw-bold text-dark">Account Verified</h3>
                        <p class="text-secondary">Congratulations! Your identity document has been verified. A green badge has been added to your profile.</p>
                        <div class="mt-3 p-3 bg-light border rounded text-start d-inline-block mx-auto" style="min-width: 300px;">
                            <div class="text-dark small"><strong>Status:</strong> <span class="badge bg-success">Verified</span></div>
                            <div class="text-dark small mt-1"><strong>Verified At:</strong> <?php echo date('Y-m-d g:i A', strtotime($verification['verified_at'])); ?></div>
                        </div>
                    </div>
                <?php elseif ($verification && $verification['status'] === 'pending'): ?>
                    <div class="card border-0 shadow-sm p-5 text-center bg-white h-100">
                        <div class="text-warning mb-4"><i class="fas fa-hourglass-half fa-4x animate__animated animate__pulse animate__infinite"></i></div>
                        <h3 class="fw-bold text-dark">Verification In Progress</h3>
                        <p class="text-secondary">Your documents have been received and are currently being audited by our verification managers.</p>
                        <p class="small text-muted">This process typically takes 12-24 business hours. We will notify you once complete.</p>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm p-4 bg-white h-100">
                        <h5 class="fw-bold text-primary mb-4"><i class="fas fa-id-card me-2"></i>Submit Identity Form</h5>
                        
                        <?php if ($verification && $verification['status'] === 'rejected'): ?>
                            <div class="alert alert-warning mb-4">
                                <i class="fas fa-exclamation-triangle me-2"></i><strong>Previous Request Rejected:</strong> Your last submission was rejected. Please re-check your coordinates, uploads, and submit again.
                            </div>
                        <?php endif; ?>

                        <form action="verification.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
                            <div class="mb-3">
                                <label for="aadhaar" class="form-label fw-semibold text-secondary">Aadhaar Number (12 Digits)</label>
                                <input type="text" class="form-control form-control-lg text-dark" id="aadhaar" name="aadhaar" placeholder="123456789012" pattern="[0-9]{12}" minlength="12" maxlength="12" required>
                                <div class="form-text text-muted">We do not share your private identity number. It is stored inside AES-256 encryption columns.</div>
                            </div>

                            <?php if ($role === 'doctor'): ?>
                                <div class="mb-3">
                                    <label for="license" class="form-label fw-semibold text-secondary">Medical License Number</label>
                                    <input type="text" class="form-control form-control-lg text-dark" id="license" name="license" placeholder="REG-1002934-IND" required>
                                </div>
                            <?php endif; ?>

                            <div class="mb-4">
                                <label for="identity_doc" class="form-label fw-semibold text-secondary">Upload Identity Card (PDF, JPG, PNG)</label>
                                <input class="form-control" type="file" id="identity_doc" name="identity_doc" accept=".pdf, .jpg, .jpeg, .png" required>
                                <div class="form-text text-muted">Please provide a scan of your card. Max file size: 5MB.</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary text-white btn-lg"><i class="fas fa-upload me-2"></i>Submit for Review</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
