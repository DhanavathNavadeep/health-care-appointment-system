<?php
/**
 * Patient Medical History Visit Logs
 */
$pageTitle = "Medical History - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('patient');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();

// Fetch patient info
$stmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();
$patientId = $patient['id'];

// Fetch all medical records for this patient
$stmt = $db->prepare("
    SELECT mr.*, d.first_name AS doc_first, d.last_name AS doc_last, d.specialization
    FROM medical_records mr
    JOIN doctors d ON mr.doctor_id = d.id
    WHERE mr.patient_id = ?
    ORDER BY mr.visit_date DESC
");
$stmt->execute([$patientId]);
$records = $stmt->fetchAll();
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Medical History</h2>
                <p class="text-secondary mb-0">Review diagnostic findings, visit checkups, and doctor recommendations.</p>
            </div>
        </div>

        <!-- History Timeline / List -->
        <?php if (count($records) > 0): ?>
            <div class="row g-4">
                <?php foreach ($records as $r): ?>
                    <div class="col-12">
                        <div class="card border-0 shadow-sm p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold mb-1 text-success"><?php echo htmlspecialchars($r['diagnosis']); ?></h5>
                                    <p class="text-secondary small mb-0">Consulted by: <strong>Dr. <?php echo htmlspecialchars($r['doc_first'] . ' ' . $r['doc_last']); ?></strong> (<?php echo htmlspecialchars($r['specialization']); ?>)</p>
                                </div>
                                <span class="badge bg-secondary p-2"><i class="far fa-calendar-alt me-1"></i><?php echo date('F j, Y', strtotime($r['visit_date'])); ?></span>
                            </div>
                            
                            <div class="bg-light p-3 rounded mb-3">
                                <h6 class="fw-bold text-dark mb-2">Prescribed Treatment:</h6>
                                <p class="mb-0 text-secondary"><?php echo nl2br(htmlspecialchars($r['treatment'])); ?></p>
                            </div>
                            
                            <?php if (!empty($r['notes'])): ?>
                                <div>
                                    <h6 class="fw-bold text-dark mb-1">Clinical Notes:</h6>
                                    <p class="mb-0 small text-muted"><?php echo nl2br(htmlspecialchars($r['notes'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <i class="fas fa-notes-medical fs-1 mb-3 text-secondary opacity-50"></i>
                <p class="text-muted mb-0">You do not have any diagnostic history records on file yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
