<?php
/**
 * Admin - Doctors CRUD Manager
 */
$pageTitle = "Manage Doctors - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

// Handle Form Submissions (Create, Update, Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $action = $_POST['action'];
        
        if ($action === 'create') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $clinicId = $_POST['clinic_id'] ?? '';
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $specialization = trim($_POST['specialization'] ?? '');
            $experienceYears = intval($_POST['experience_years'] ?? 0);
            $bio = trim($_POST['bio'] ?? '');

            if (empty($username) || empty($email) || empty($password) || empty($clinicId) || empty($firstName) || empty($lastName) || empty($phone) || empty($specialization)) {
                $error = "All fields except bio are required to register a doctor.";
            } else {
                try {
                    $db->beginTransaction();
                    
                    // Check duplicate username/email
                    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);
                    if ($stmt->fetch()) {
                        $error = "Username or email is already in use.";
                        $db->rollBack();
                    } else {
                        // Create User
                        $hashed = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $db->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, 'doctor', 'active')");
                        $stmt->execute([$username, $email, $hashed]);
                        $userId = $db->lastInsertId();

                        // Create Doctor Profile
                        $stmt = $db->prepare("
                            INSERT INTO doctors (user_id, clinic_id, first_name, last_name, phone, specialization, experience_years, bio) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$userId, $clinicId, $firstName, $lastName, $phone, $specialization, $experienceYears, $bio]);

                        $db->commit();
                        $success = "Doctor registered successfully!";
                    }
                } catch (Exception $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $error = "Registration failed: " . $e->getMessage();
                }
            }
        } elseif ($action === 'update') {
            $doctorId = $_POST['doctor_id'] ?? 0;
            $clinicId = $_POST['clinic_id'] ?? '';
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $specialization = trim($_POST['specialization'] ?? '');
            $experienceYears = intval($_POST['experience_years'] ?? 0);
            $bio = trim($_POST['bio'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($clinicId) || empty($firstName) || empty($lastName) || empty($phone) || empty($specialization) || empty($email)) {
                $error = "All fields except bio are required to update a doctor.";
            } else {
                try {
                    $db->beginTransaction();

                    // Get doctor details
                    $stmt = $db->prepare("SELECT user_id FROM doctors WHERE id = ?");
                    $stmt->execute([$doctorId]);
                    $doc = $stmt->fetch();
                    
                    if (!$doc) {
                        $error = "Doctor not found.";
                        $db->rollBack();
                    } else {
                        // Update users email
                        $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
                        $stmt->execute([$email, $doc['user_id']]);

                        // Update doctor profile
                        $stmt = $db->prepare("
                            UPDATE doctors 
                            SET clinic_id = ?, first_name = ?, last_name = ?, phone = ?, specialization = ?, experience_years = ?, bio = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$clinicId, $firstName, $lastName, $phone, $specialization, $experienceYears, $bio, $doctorId]);

                        $db->commit();
                        $success = "Doctor profile updated successfully!";
                    }
                } catch (Exception $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $error = "Update failed: " . $e->getMessage();
                }
            }
        } elseif ($action === 'toggle_status') {
            $userId = $_POST['user_id'] ?? 0;
            $currentStatus = $_POST['current_status'] ?? 'active';
            $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';
            
            try {
                $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $userId]);
                $success = "Doctor status toggled successfully!";
            } catch (Exception $e) {
                $error = "Failed to toggle status: " . $e->getMessage();
            }
        }
    }
}

// Fetch Clinics list for drop-downs
$clinics = $db->query("SELECT id, name FROM clinics ORDER BY name ASC")->fetchAll();

// Search, Filter & Pagination Setup
$search = trim($_GET['search'] ?? '');
$clinicFilter = trim($_GET['clinic_id'] ?? '');
$limit = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Base queries
$sql = "
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN clinics c ON d.clinic_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (d.first_name LIKE :search OR d.last_name LIKE :search OR d.specialization LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($clinicFilter)) {
    $sql .= " AND d.clinic_id = :clinic_id";
    $params[':clinic_id'] = $clinicFilter;
}

// Get total count
$countStmt = $db->prepare("SELECT COUNT(*) AS total " . $sql);
$countStmt->execute($params);
$totalCount = $countStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalCount / $limit);

// Fetch Doctors list (paginated)
$stmt = $db->prepare("
    SELECT d.*, u.username, u.email, u.status, u.id AS user_id, c.name AS clinic_name
    " . $sql . "
    ORDER BY d.first_name ASC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$doctors = $stmt->fetchAll();
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Doctor Accounts</h2>
                <p class="text-secondary mb-0">Add clinical specialists, assign branches, edit bios, or toggle status.</p>
            </div>
            <div>
                <button class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#registerDoctorModal">
                    <i class="fas fa-user-plus me-2"></i>Register Doctor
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

        <!-- Search and Filter Bar -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form action="doctors.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-5 col-sm-6">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-secondary border-end-0"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search by doctor name or specialty..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <select class="form-select" name="clinic_id">
                        <option value="">All Clinic Branches</option>
                        <?php foreach ($clinics as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $clinicFilter == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-12 d-grid">
                    <button type="submit" class="btn btn-primary text-white">Filter Doctors</button>
                </div>
            </form>
        </div>

        <!-- Doctors Table -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($doctors) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Clinic Branch</th>
                                <th>Phone / Email</th>
                                <th>Experience</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($doctors as $d): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">Dr. <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?></div>
                                        <small class="text-muted">Username: <?php echo htmlspecialchars($d['username']); ?></small>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($d['specialization']); ?></span></td>
                                    <td><?php echo htmlspecialchars($d['clinic_name']); ?></td>
                                    <td>
                                        <div class="small text-dark"><?php echo htmlspecialchars($d['phone']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($d['email']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($d['experience_years']); ?> Years</td>
                                    <td>
                                        <span class="badge <?php echo $d['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?> text-capitalize"><?php echo htmlspecialchars($d['status']); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <button class="btn btn-sm btn-outline-primary edit-doctor-btn" 
                                                    data-id="<?php echo $d['id']; ?>"
                                                    data-first="<?php echo htmlspecialchars($d['first_name']); ?>"
                                                    data-last="<?php echo htmlspecialchars($d['last_name']); ?>"
                                                    data-email="<?php echo htmlspecialchars($d['email']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($d['phone']); ?>"
                                                    data-specialization="<?php echo htmlspecialchars($d['specialization']); ?>"
                                                    data-experience="<?php echo $d['experience_years']; ?>"
                                                    data-clinic="<?php echo $d['clinic_id']; ?>"
                                                    data-bio="<?php echo htmlspecialchars($d['bio']); ?>"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editDoctorModal"
                                                    title="Edit Account">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <form action="doctors.php" method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?php echo $d['user_id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $d['status']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                
                                                <?php if ($d['status'] === 'active'): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Block Account">
                                                        <i class="fas fa-user-slash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account">
                                                        <i class="fas fa-user-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination HTML -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($clinicFilter) ? '&clinic_id=' . urlencode($clinicFilter) : ''; ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($clinicFilter) ? '&clinic_id=' . urlencode($clinicFilter) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($clinicFilter) ? '&clinic_id=' . urlencode($clinicFilter) : ''; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-user-md fs-1 mb-3 text-secondary opacity-50"></i>
                    <p class="mb-0">No doctor accounts discovered.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Register Doctor Modal -->
<div class="modal fade" id="registerDoctorModal" tabindex="-1" aria-labelledby="registerDoctorLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="doctors.php" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title fw-bold" id="registerDoctorLabel"><i class="fas fa-user-plus me-2"></i>Register Clinic Doctor</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-key me-2"></i>Access Details</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-4">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-4">
                            <label for="password" class="form-label">Temporary Password</label>
                            <input type="password" class="form-control" name="password" minlength="6" required>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-id-card me-2"></i>Practice Details</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Contact Phone</label>
                            <input type="tel" class="form-control" name="phone" required>
                        </div>
                        <div class="col-md-6">
                            <label for="clinic_id" class="form-label">Clinic Branch</label>
                            <select class="form-select" name="clinic_id" required>
                                <option value="">Choose...</option>
                                <?php foreach ($clinics as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="specialization" class="form-label">Medical Specialization</label>
                            <input type="text" class="form-control" name="specialization" placeholder="e.g. Cardiology" required>
                        </div>
                        <div class="col-md-6">
                            <label for="experience_years" class="form-label">Years of Experience</label>
                            <input type="number" class="form-control" name="experience_years" min="0" required>
                        </div>
                        <div class="col-12">
                            <label for="bio" class="form-label">Professional Overview (Bio)</label>
                            <textarea class="form-control" name="bio" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary text-white">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Doctor Modal -->
<div class="modal fade" id="editDoctorModal" tabindex="-1" aria-labelledby="editDoctorLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="doctors.php" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="doctor_id" id="edit_doctor_id">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title fw-bold" id="editDoctorLabel"><i class="fas fa-edit me-2"></i>Modify Doctor Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_phone" class="form-label">Contact Phone</label>
                            <input type="tel" class="form-control" name="phone" id="edit_phone" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_clinic_id" class="form-label">Clinic Branch</label>
                            <select class="form-select" name="clinic_id" id="edit_clinic_id" required>
                                <?php foreach ($clinics as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_specialization" class="form-label">Specialization</label>
                            <input type="text" class="form-control" name="specialization" id="edit_specialization" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_experience_years" class="form-label">Years of Experience</label>
                            <input type="number" class="form-control" name="experience_years" id="edit_experience_years" min="0" required>
                        </div>
                        <div class="col-12">
                            <label for="edit_bio" class="form-label">Professional Overview (Bio)</label>
                            <textarea class="form-control" name="bio" id="edit_bio" rows="3"></textarea>
                        </div>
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
    $('.edit-doctor-btn').on('click', function() {
        $('#edit_doctor_id').val($(this).data('id'));
        $('#edit_first_name').val($(this).data('first'));
        $('#edit_last_name').val($(this).data('last'));
        $('#edit_email').val($(this).data('email'));
        $('#edit_phone').val($(this).data('phone'));
        $('#edit_specialization').val($(this).data('specialization'));
        $('#edit_experience_years').val($(this).data('experience'));
        $('#edit_clinic_id').val($(this).data('clinic'));
        $('#edit_bio').val($(this).data('bio'));
    });
});
</script>
