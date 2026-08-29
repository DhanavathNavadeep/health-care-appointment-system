<?php
/**
 * Patient Prescriptions View Page
 */
$pageTitle = "My Prescriptions - Deep Healthcare";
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

// Fetch all prescriptions for this patient
$stmt = $db->prepare("
    SELECT pr.*, d.first_name AS doc_first, d.last_name AS doc_last, d.specialization, a.appointment_date
    FROM prescriptions pr
    JOIN doctors d ON pr.doctor_id = d.id
    JOIN appointments a ON pr.appointment_id = a.id
    WHERE pr.patient_id = ?
    ORDER BY pr.created_at DESC
");
$stmt->execute([$patientId]);
$prescriptions = $stmt->fetchAll();
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Prescriptions</h2>
                <p class="text-secondary mb-0">Download prescription logs issued by clinical specialists.</p>
            </div>
        </div>

        <?php if (count($prescriptions) > 0): ?>
            <div class="row g-4">
                <?php foreach ($prescriptions as $p): ?>
                    <div class="col-md-6 col-12">
                        <div class="card border-0 shadow-sm p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="fw-bold mb-1 text-primary"><?php echo htmlspecialchars($p['medicine_name']); ?></h5>
                                    <small class="text-secondary">By Dr. <?php echo htmlspecialchars($p['doc_first'] . ' ' . $p['doc_last']); ?> (<?php echo htmlspecialchars($p['specialization']); ?>)</small>
                                </div>
                                <span class="badge bg-light text-dark border"><i class="far fa-calendar-check me-1"></i><?php echo date('Y-m-d', strtotime($p['appointment_date'])); ?></span>
                            </div>
                            
                            <hr class="my-2">
                            
                            <div class="row g-2 text-secondary mb-3 small">
                                <div class="col-6"><strong>Dosage:</strong> <?php echo htmlspecialchars($p['dosage']); ?></div>
                                <div class="col-6"><strong>Frequency:</strong> <?php echo htmlspecialchars($p['frequency']); ?></div>
                                <div class="col-6"><strong>Duration:</strong> <?php echo htmlspecialchars($p['duration']); ?></div>
                            </div>

                            <?php if (!empty($p['instructions'])): ?>
                                <div class="bg-light p-2 rounded mb-3 small text-muted">
                                    <strong>Instructions:</strong> <?php echo htmlspecialchars($p['instructions']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-auto pt-3">
                                <a href="<?php echo SITE_URL; ?>/reports/export-pdf.php?type=prescription&id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm w-100" target="_blank">
                                    <i class="fas fa-file-pdf me-2"></i>Download Prescription PDF
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <i class="fas fa-prescription-bottle-medical fs-1 mb-3 text-secondary opacity-50"></i>
                <p class="text-muted mb-0">No active prescription files discovered.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
