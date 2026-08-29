<?php
/**
 * Admin - Clinics CRUD Manager
 */
$pageTitle = "Manage Clinics - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

// Handle Form Submissions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $action = $_POST['action'];

        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($name) || empty($address) || empty($phone) || empty($email)) {
                $error = "All fields are required to register a clinic branch.";
            } else {
                try {
                    $stmt = $db->prepare("INSERT INTO clinics (name, address, phone, email) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $address, $phone, $email]);
                    $success = "Clinic branch registered successfully!";
                } catch (Exception $e) {
                    $error = "Failed to register clinic: " . $e->getMessage();
                }
            }
        } elseif ($action === 'update') {
            $clinicId = $_POST['clinic_id'] ?? 0;
            $name = trim($_POST['name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($name) || empty($address) || empty($phone) || empty($email)) {
                $error = "All fields are required to update clinic details.";
            } else {
                try {
                    $stmt = $db->prepare("UPDATE clinics SET name = ?, address = ?, phone = ?, email = ? WHERE id = ?");
                    $stmt->execute([$name, $address, $phone, $email, $clinicId]);
                    $success = "Clinic branch details updated successfully!";
                } catch (Exception $e) {
                    $error = "Failed to update clinic details: " . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            $clinicId = $_POST['clinic_id'] ?? 0;
            try {
                $stmt = $db->prepare("DELETE FROM clinics WHERE id = ?");
                $stmt->execute([$clinicId]);
                $success = "Clinic branch removed successfully!";
            } catch (Exception $e) {
                $error = "Failed to delete clinic: " . $e->getMessage();
            }
        }
    }
}

// Fetch all clinics
$clinics = $db->query("SELECT * FROM clinics ORDER BY name ASC")->fetchAll();
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Clinics & Branches</h2>
                <p class="text-secondary mb-0">Register hospital clinics, modify settings, or adjust location parameters.</p>
            </div>
            <div>
                <button class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#registerClinicModal">
                    <i class="fas fa-plus me-2"></i>Register Clinic
                </button>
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

        <!-- Clinics List -->
        <div class="row g-4">
            <?php if (count($clinics) > 0): ?>
                <?php foreach ($clinics as $c): ?>
                    <div class="col-md-6 col-12">
                        <div class="card border-0 shadow-sm p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="fw-bold mb-0 text-success"><i class="fas fa-clinic-medical me-2"></i><?php echo htmlspecialchars($c['name']); ?></h5>
                                <div class="dropdown">
                                    <button class="btn btn-link text-decoration-none dropdown-toggle text-muted p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                        <li>
                                            <button class="dropdown-item edit-clinic-btn" 
                                                    data-id="<?php echo $c['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($c['name']); ?>"
                                                    data-address="<?php echo htmlspecialchars($c['address']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($c['phone']); ?>"
                                                    data-email="<?php echo htmlspecialchars($c['email']); ?>"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editClinicModal">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </button>
                                        </li>
                                        <li>
                                            <form action="clinics.php" method="POST" onsubmit="return confirm('Deleting this clinic will also delete all associated doctor schedules. Proceed?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="clinic_id" value="<?php echo $c['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <p class="text-secondary small mb-3 flex-grow-1"><i class="fas fa-map-marker-alt me-2 text-muted"></i><?php echo htmlspecialchars($c['address']); ?></p>
                            <hr class="my-2">
                            <div class="row g-2 small text-secondary">
                                <div class="col-6"><i class="fas fa-phone-alt me-1 text-muted"></i><?php echo htmlspecialchars($c['phone']); ?></div>
                                <div class="col-6 text-end"><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($c['email']); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm p-5 text-center text-muted">
                        <i class="fas fa-hospital-alt fs-1 mb-3 text-secondary opacity-50"></i>
                        <p class="mb-0">No clinic branches registered in system directories.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Register Clinic Modal -->
<div class="modal fade" id="registerClinicModal" tabindex="-1" aria-labelledby="registerClinicLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="clinics.php" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title fw-bold" id="registerClinicLabel"><i class="fas fa-clinic-medical me-2"></i>Register Clinic Branch</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label">Clinic Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Contact Phone</label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Clinic Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Clinic Address</label>
                        <textarea class="form-control" name="address" rows="3" required></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary text-white">Save Clinic</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Clinic Modal -->
<div class="modal fade" id="editClinicModal" tabindex="-1" aria-labelledby="editClinicLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="clinics.php" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="clinic_id" id="edit_clinic_id">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title fw-bold" id="editClinicLabel"><i class="fas fa-edit me-2"></i>Modify Clinic Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Clinic Name</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone" class="form-label">Contact Phone</label>
                        <input type="tel" class="form-control" name="phone" id="edit_phone" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Clinic Email</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Clinic Address</label>
                        <textarea class="form-control" name="address" id="edit_address" rows="3" required></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary text-white">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('.edit-clinic-btn').on('click', function() {
        $('#edit_clinic_id').val($(this).data('id'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_phone').val($(this).data('phone'));
        $('#edit_email').val($(this).data('email'));
        $('#edit_address').val($(this).data('address'));
    });
});
</script>
