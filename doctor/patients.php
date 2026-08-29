<?php
/**
 * Doctor - View Patients & Add Medical Records
 */
$pageTitle = "My Patients - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('doctor');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

// Fetch Doctor ID
$stmt = $db->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();
$doctorId = $doctor['id'];

// Handle Add Medical Record Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_record') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF validation failed.";
    } else {
        $patientId = $_POST['patient_id'] ?? 0;
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $treatment = trim($_POST['treatment'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($patientId) || empty($diagnosis) || empty($treatment)) {
            $error = "Diagnosis and treatment fields are required.";
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO medical_records (patient_id, doctor_id, visit_date, diagnosis, treatment, notes) VALUES (?, ?, CURDATE(), ?, ?, ?)");
                $stmt->execute([$patientId, $doctorId, $diagnosis, $treatment, $notes]);
                $success = "Medical record registered successfully!";
            } catch (Exception $e) {
                $error = "Failed to add medical record: " . $e->getMessage();
            }
        }
    }
}

// Search & Pagination Setup
$search = trim($_GET['search'] ?? '');
$limit = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

if (!empty($search)) {
    // Count query
    $countStmt = $db->prepare("
        SELECT COUNT(DISTINCT p.id) AS total
        FROM patients p
        JOIN appointments a ON p.id = a.patient_id
        WHERE a.doctor_id = ? AND (p.first_name LIKE ? OR p.last_name LIKE ?)
    ");
    $searchTerm = "%$search%";
    $countStmt->execute([$doctorId, $searchTerm, $searchTerm]);
    $totalCount = $countStmt->fetch()['total'] ?? 0;
    
    // Select query
    $stmt = $db->prepare("
        SELECT DISTINCT p.*, u.email 
        FROM patients p
        JOIN users u ON p.user_id = u.id
        JOIN appointments a ON p.id = a.patient_id
        WHERE a.doctor_id = ? AND (p.first_name LIKE ? OR p.last_name LIKE ?)
        ORDER BY p.first_name ASC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$doctorId, $searchTerm, $searchTerm]);
} else {
    // Count query
    $countStmt = $db->prepare("
        SELECT COUNT(DISTINCT p.id) AS total
        FROM patients p
        JOIN appointments a ON p.id = a.patient_id
        WHERE a.doctor_id = ?
    ");
    $countStmt->execute([$doctorId]);
    $totalCount = $countStmt->fetch()['total'] ?? 0;
    
    // Select query
    $stmt = $db->prepare("
        SELECT DISTINCT p.*, u.email 
        FROM patients p
        JOIN users u ON p.user_id = u.id
        JOIN appointments a ON p.id = a.patient_id
        WHERE a.doctor_id = ?
        ORDER BY p.first_name ASC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$doctorId]);
}
$patients = $stmt->fetchAll();
$totalPages = ceil($totalCount / $limit);

// Handle AJAX Request to fetch patient history
if (isset($_GET['action']) && $_GET['action'] === 'get_history') {
    $pId = $_GET['patient_id'] ?? 0;
    
    // Fetch patient info
    $stmt = $db->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$pId]);
    $patientInfo = $stmt->fetch();

    // Fetch medical records
    $stmt = $db->prepare("
        SELECT mr.*, d.first_name AS doc_first, d.last_name AS doc_last 
        FROM medical_records mr 
        JOIN doctors d ON mr.doctor_id = d.id 
        WHERE mr.patient_id = ? 
        ORDER BY mr.visit_date DESC
    ");
    $stmt->execute([$pId]);
    $recordsList = $stmt->fetchAll();

    echo json_encode([
        'patient' => $patientInfo,
        'records' => $recordsList
    ]);
    exit();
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
                <h2 class="fw-bold mb-1 text-primary">Patient Management</h2>
                <p class="text-secondary mb-0">Browse patients, inspect treatment history, and register medical notes.</p>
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

        <!-- Search Bar -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form action="patients.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-9 col-sm-8">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-secondary border-end-0"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search patients by name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3 col-sm-4 d-grid">
                    <button type="submit" class="btn btn-primary text-white">Filter Patients</button>
                </div>
            </form>
        </div>

        <!-- Patients List -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($patients) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Gender / Age (DOB)</th>
                                <th>Phone</th>
                                <th>Blood Group</th>
                                <th>Email</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $p): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="text-capitalize text-dark"><?php echo htmlspecialchars($p['gender']); ?></span>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($p['dob']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['phone']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($p['blood_group']); ?></span></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($p['email']); ?></small></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-primary text-white view-history-btn me-1" 
                                                data-id="<?php echo $p['id']; ?>"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#historyModal"
                                                title="View History">
                                            <i class="fas fa-notes-medical me-1"></i> History
                                        </button>
                                        <button class="btn btn-sm btn-outline-success add-note-btn" 
                                                data-id="<?php echo $p['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?>"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#noteModal"
                                                title="Add Medical Note">
                                            <i class="fas fa-plus"></i> Record
                                        </button>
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
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-users-slash fs-1 mb-3 text-secondary opacity-50"></i>
                    <p class="mb-0">No patient files found in your consultant log.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0 py-3">
                <h5 class="modal-title fw-bold" id="historyModalLabel"><i class="fas fa-history me-2"></i>Medical History Timeline</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" style="max-height: 500px; overflow-y: auto;">
                <div id="patient_info_block" class="mb-4 p-3 bg-light rounded border-start border-4 border-primary"></div>
                <div id="history_timeline_block">
                    <!-- History entries filled by JS -->
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Medical Note Modal -->
<div class="modal fade" id="noteModal" tabindex="-1" aria-labelledby="noteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="patients.php" method="POST">
                <input type="hidden" name="action" value="add_record">
                <input type="hidden" name="patient_id" id="note_patient_id">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="modal-header bg-success text-white border-0 py-3">
                    <h5 class="modal-title fw-bold" id="noteModalLabel"><i class="fas fa-plus me-2"></i>Add Medical Checkup Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Patient Name</label>
                        <input type="text" class="form-control" id="note_patient_name" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="diagnosis" class="form-label">Diagnosis Findings</label>
                        <input type="text" class="form-control" id="diagnosis" name="diagnosis" placeholder="e.g. Acute Gastritis, Type 2 Diabetes" required>
                    </div>
                    <div class="mb-3">
                        <label for="treatment" class="form-label">Treatment Prescribed</label>
                        <textarea class="form-control" id="treatment" name="treatment" rows="3" placeholder="e.g. Prescribed Antacids 20mg twice daily for 2 weeks..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">General Clinical Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="e.g. Advised low spice diet and follow-up in 10 days..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success text-white">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // Populate Patient ID and Name for Add Note Modal
    $('.add-note-btn').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        $('#note_patient_id').val(id);
        $('#note_patient_name').val(name);
    });

    // Retrieve Patient History via AJAX
    $('.view-history-btn').on('click', function() {
        const pId = $(this).data('id');
        const infoBlock = $('#patient_info_block');
        const timelineBlock = $('#history_timeline_block');
        
        infoBlock.html('Loading...');
        timelineBlock.html('');
        
        $.ajax({
            url: 'patients.php',
            type: 'GET',
            data: { action: 'get_history', patient_id: pId },
            dataType: 'json',
            success: function(data) {
                // Render demographic card
                const p = data.patient;
                infoBlock.html(`
                    <div class="row g-2">
                        <div class="col-6"><strong>Patient Name:</strong> ${p.first_name} ${p.last_name}</div>
                        <div class="col-6"><strong>Blood Group:</strong> ${p.blood_group}</div>
                        <div class="col-6"><strong>DOB:</strong> ${p.dob}</div>
                        <div class="col-6"><strong>Gender:</strong> <span class="text-capitalize">${p.gender}</span></div>
                        <div class="col-12"><strong>Address:</strong> ${p.address}</div>
                    </div>
                `);
                
                // Render timeline records
                if (data.records.length > 0) {
                    $.each(data.records, function(index, r) {
                        timelineBlock.append(`
                            <div class="border rounded p-3 mb-3 bg-white shadow-sm">
                                <div class="d-flex justify-content-between mb-2">
                                    <h6 class="fw-bold text-success mb-0">${r.diagnosis}</h6>
                                    <span class="badge bg-secondary">${r.visit_date}</span>
                                </div>
                                <p class="small mb-1 text-dark"><strong>Treatment:</strong> ${r.treatment}</p>
                                ${r.notes ? `<p class="small mb-0 text-muted"><strong>Notes:</strong> ${r.notes}</p>` : ''}
                                <small class="text-muted d-block mt-2">Diagnosed by Dr. ${r.doc_first} ${r.doc_last}</small>
                            </div>
                        `);
                    });
                } else {
                    timelineBlock.html('<p class="text-center text-muted py-4">No diagnostic history records found.</p>');
                }
            },
            error: function() {
                infoBlock.html('<span class="text-danger">Failed to retrieve data.</span>');
            }
        });
    });
});
</script>
