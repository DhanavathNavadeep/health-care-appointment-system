<?php
/**
 * Super Admin - Hospital Management CRUD
 */
$pageTitle = "Hospital Management - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Pagination settings
$limit = 5;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Search & Filter parameters
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $hospitalId = intval($_GET['id']);
    try {
        $db->beginTransaction();
        
        // Remove references in doctors
        $stmt = $db->prepare("UPDATE doctors SET hospital_id = NULL WHERE hospital_id = ?");
        $stmt->execute([$hospitalId]);
        
        // Remove hospital
        $stmt = $db->prepare("DELETE FROM hospitals WHERE id = ?");
        $stmt->execute([$hospitalId]);
        
        $db->commit();
        logAudit($_SESSION['user_id'], 'delete_hospital', 'Deleted hospital ID: ' . $hospitalId);
        $success = "Hospital deleted successfully.";
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $error = "Failed to delete hospital: " . $e->getMessage();
    }
}

// Handle Form Submission (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "Security token validation failed.";
    } else {
        $action = $_POST['action'] ?? '';
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $colony = trim($_POST['colony'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $villageTownCity = trim($_POST['village_town_city'] ?? '');
        $mandal = trim($_POST['mandal'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $departments = trim($_POST['departments'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        
        if (empty($name) || empty($code) || empty($address) || empty($phone) || empty($email)) {
            $error = "Name, Code, Address, Phone, and Email are required fields.";
        } else {
            try {
                if ($action === 'add') {
                    // Check duplicate code
                    $stmt = $db->prepare("SELECT id FROM hospitals WHERE code = ?");
                    $stmt->execute([$code]);
                    if ($stmt->fetch()) {
                        $error = "A hospital with this code already exists.";
                    } else {
                        $stmt = $db->prepare("
                            INSERT INTO hospitals (name, code, address, colony, area, village_town_city, mandal, district, state, pincode, phone, email, website, departments, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $code, $address, $colony, $area, $villageTownCity, $mandal, $district, $state, $pincode, $phone, $email, $website, $departments, $status]);
                        
                        logAudit($_SESSION['user_id'], 'add_hospital', 'Added new hospital: ' . $name);
                        $success = "Hospital added successfully!";
                    }
                } elseif ($action === 'edit' && $id > 0) {
                    // Check duplicate code
                    $stmt = $db->prepare("SELECT id FROM hospitals WHERE code = ? AND id != ?");
                    $stmt->execute([$code, $id]);
                    if ($stmt->fetch()) {
                        $error = "A hospital with this code already exists.";
                    } else {
                        $stmt = $db->prepare("
                            UPDATE hospitals 
                            SET name = ?, code = ?, address = ?, colony = ?, area = ?, village_town_city = ?, mandal = ?, district = ?, state = ?, pincode = ?, phone = ?, email = ?, website = ?, departments = ?, status = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$name, $code, $address, $colony, $area, $villageTownCity, $mandal, $district, $state, $pincode, $phone, $email, $website, $departments, $status, $id]);
                        
                        logAudit($_SESSION['user_id'], 'edit_hospital', 'Updated hospital details: ' . $name);
                        $success = "Hospital details updated successfully!";
                    }
                }
            } catch (Exception $e) {
                $error = "Database operation failed: " . $e->getMessage();
            }
        }
    }
}

// Build Search and Filter Queries
$queryStr = "SELECT * FROM hospitals WHERE 1=1";
$countStr = "SELECT COUNT(*) FROM hospitals WHERE 1=1";
$params = [];

if (!empty($search)) {
    $searchCond = " AND (name LIKE ? OR code LIKE ? OR district LIKE ? OR village_town_city LIKE ?)";
    $queryStr .= $searchCond;
    $countStr .= $searchCond;
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($statusFilter)) {
    $queryStr .= " AND status = ?";
    $countStr .= " AND status = ?";
    $params[] = $statusFilter;
}

// Get total for pagination
try {
    $stmt = $db->prepare($countStr);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);
    if ($totalPages < 1) $totalPages = 1;
    
    // Fetch records
    $queryStr .= " ORDER BY name ASC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($queryStr);
    $stmt->execute($params);
    $hospitalsList = $stmt->fetchAll();
} catch (Exception $e) {
    die("Data loading error: " . $e->getMessage());
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Hospital Management</h2>
                <p class="text-secondary mb-0">Register and manage multi-hospital directories and approval states.</p>
            </div>
            <button class="btn btn-primary text-white px-4" data-bs-toggle="modal" data-bs-target="#hospitalModal" onclick="openAddModal()">
                <i class="fas fa-plus-circle me-2"></i>Register Hospital
            </button>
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

        <!-- Search Bar Card -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form action="hospitals.php" method="GET" class="row g-2 align-items-center">
                <div class="col-md-6 col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted border-end-0"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search by name, code, district, city..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-4 col-lg-3">
                    <select class="form-select" name="status">
                        <option value="">All Approval States</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                        <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                </div>
            </form>
        </div>

        <!-- Hospitals List Table -->
        <div class="card border-0 shadow-sm p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Hospital Details</th>
                            <th>Code</th>
                            <th>Contact Info</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hospitalsList)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No hospitals found matching filters.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($hospitalsList as $hosp): ?>
                                <tr>
                                    <td>
                                        <h6 class="fw-bold mb-1 text-primary"><?php echo htmlspecialchars($hosp['name']); ?></h6>
                                        <span class="badge bg-secondary-subtle text-dark small" style="font-size: 10px;"><?php echo htmlspecialchars($hosp['departments'] ?: 'No Depts'); ?></span>
                                    </td>
                                    <td><code class="fw-bold"><?php echo htmlspecialchars($hosp['code']); ?></code></td>
                                    <td>
                                        <div class="small"><i class="fas fa-phone text-muted me-1"></i><?php echo htmlspecialchars($hosp['phone']); ?></div>
                                        <div class="small"><i class="fas fa-envelope text-muted me-1"></i><?php echo htmlspecialchars($hosp['email']); ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold"><?php echo htmlspecialchars($hosp['village_town_city'] ?: 'N/A'); ?>, <?php echo htmlspecialchars($hosp['state'] ?: 'N/A'); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($hosp['district'] ?: 'N/A'); ?> District - <?php echo htmlspecialchars($hosp['pincode'] ?: 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <?php if ($hosp['status'] === 'approved'): ?>
                                            <span class="badge bg-success-subtle text-success px-3 py-1 rounded-pill"><i class="fas fa-check-circle me-1"></i>Approved</span>
                                        <?php elseif ($hosp['status'] === 'pending'): ?>
                                            <span class="badge bg-warning-subtle text-warning px-3 py-1 rounded-pill"><i class="fas fa-clock me-1"></i>Pending</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger px-3 py-1 rounded-pill"><i class="fas fa-times-circle me-1"></i>Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary me-1" onclick='openEditModal(<?php echo json_encode($hosp); ?>)' title="Edit Hospital"><i class="fas fa-edit"></i></button>
                                        <a href="hospitals.php?action=delete&id=<?php echo $hosp['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this hospital? All doctor associations will be unlinked.')" title="Delete Hospital"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <nav class="d-flex justify-content-between align-items-center mt-4">
                <small class="text-muted">Showing page <?php echo $page; ?> of <?php echo $totalPages; ?> pages.</small>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="hospitals.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $statusFilter; ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="hospitals.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $statusFilter; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="hospitals.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $statusFilter; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="modal fade" id="hospitalModal" tabindex="-1" aria-labelledby="hospitalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="hospitals.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" id="modal-action" value="add">
                <input type="hidden" name="id" id="modal-id" value="0">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="hospitalModalLabel"><i class="fas fa-clinic-medical me-2"></i>Register New Hospital</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="modal-name" class="form-label">Hospital Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="modal-name" required>
                        </div>
                        <div class="col-md-4">
                            <label for="modal-code" class="form-label">Hospital Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="code" id="modal-code" placeholder="e.g. DEEP-HOSP-02" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="modal-phone" class="form-label">Contact Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone" id="modal-phone" required>
                        </div>
                        <div class="col-md-6">
                            <label for="modal-email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" id="modal-email" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="modal-website" class="form-label">Website</label>
                            <input type="url" class="form-control" name="website" id="modal-website" placeholder="https://">
                        </div>
                        <div class="col-md-6">
                            <label for="modal-status" class="form-label">Approval Status</label>
                            <select class="form-select" name="status" id="modal-status">
                                <option value="approved">Approved</option>
                                <option value="pending">Pending Approval</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="modal-departments" class="form-label">Departments (Comma-separated)</label>
                            <input type="text" class="form-control" name="departments" id="modal-departments" placeholder="Cardiology, Pediatrics, Neurology, Dermatology">
                        </div>

                        <h6 class="fw-bold text-primary mt-4 border-bottom pb-2"><i class="fas fa-map-marker-alt me-1"></i>Location & Address</h6>
                        
                        <div class="col-md-4">
                            <label for="modal-colony" class="form-label">Colony</label>
                            <input type="text" class="form-control" name="colony" id="modal-colony">
                        </div>
                        <div class="col-md-4">
                            <label for="modal-area" class="form-label">Area</label>
                            <input type="text" class="form-control" name="area" id="modal-area">
                        </div>
                        <div class="col-md-4">
                            <label for="modal-city" class="form-label">Village/Town/City</label>
                            <input type="text" class="form-control" name="village_town_city" id="modal-city">
                        </div>
                        <div class="col-md-4">
                            <label for="modal-mandal" class="form-label">Mandal</label>
                            <input type="text" class="form-control" name="mandal" id="modal-mandal">
                        </div>
                        <div class="col-md-4">
                            <label for="modal-district" class="form-label">District</label>
                            <input type="text" class="form-control" name="district" id="modal-district">
                        </div>
                        <div class="col-md-4">
                            <label for="modal-state" class="form-label">State</label>
                            <input type="text" class="form-control" name="state" id="modal-state">
                        </div>
                        <div class="col-md-4">
                            <label for="modal-pincode" class="form-label">Pincode</label>
                            <input type="text" class="form-control" name="pincode" id="modal-pincode">
                        </div>
                        <div class="col-md-8">
                            <label for="modal-address" class="form-label">Full Address <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="address" id="modal-address" required>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer border-0 p-3 bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary text-white"><i class="fas fa-save me-1"></i>Save Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Controller Javascript -->
<script>
    function openAddModal() {
        $('#hospitalModalLabel').html('<i class="fas fa-clinic-medical me-2"></i>Register New Hospital');
        $('#modal-action').val('add');
        $('#modal-id').val('0');
        $('#hospitalModal input:not([type="hidden"]), #hospitalModal select').val('');
        $('#modal-status').val('approved');
    }

    function openEditModal(hospital) {
        $('#hospitalModalLabel').html('<i class="fas fa-edit me-2"></i>Edit Hospital: ' + hospital.name);
        $('#modal-action').val('edit');
        $('#modal-id').val(hospital.id);
        
        $('#modal-name').val(hospital.name);
        $('#modal-code').val(hospital.code);
        $('#modal-phone').val(hospital.phone);
        $('#modal-email').val(hospital.email);
        $('#modal-website').val(hospital.website);
        $('#modal-status').val(hospital.status);
        $('#modal-departments').val(hospital.departments);
        
        $('#modal-colony').val(hospital.colony);
        $('#modal-area').val(hospital.area);
        $('#modal-city').val(hospital.village_town_city);
        $('#modal-mandal').val(hospital.mandal);
        $('#modal-district').val(hospital.district);
        $('#modal-state').val(hospital.state);
        $('#modal-pincode').val(hospital.pincode);
        $('#modal-address').val(hospital.address);
        
        $('#hospitalModal').modal('show');
    }
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
