<?php
/**
 * Patient Appointment Token & QR Code View - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Appointment QR Token - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('patient');

require_once __DIR__ . '/../database/connection.php';
$db = getDBConnection();

$appointmentId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

try {
    // Fetch Appointment Details (joining patient, doctor, and hospital/clinic)
    $stmt = $db->prepare("
        SELECT a.*, d.first_name AS doc_first, d.last_name AS doc_last, d.specialization, h.name AS hosp_name, h.address AS hosp_addr
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        LEFT JOIN hospitals h ON d.hospital_id = h.id
        WHERE a.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$appointmentId, $_SESSION['user_id']]);
    $app = $stmt->fetch();
    
    if (!$app) {
        $error = "Appointment not found or access denied.";
    } else {
        // Fallback token number if not set previously
        if (empty($app['token_number'])) {
            $tokenNumber = sprintf("TK-%03d", rand(100, 999));
            $qrToken = bin2hex(random_bytes(16));
            $stmt = $db->prepare("UPDATE appointments SET token_number = ?, qr_token = ? WHERE id = ?");
            $stmt->execute([$tokenNumber, $qrToken, $appointmentId]);
            $app['token_number'] = $tokenNumber;
            $app['qr_token'] = $qrToken;
        }
    }
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Appointment Token</h2>
                <p class="text-secondary mb-0">Present this QR code or token number at the hospital reception desk for check-in.</p>
            </div>
            <a href="appointments.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left me-2"></i>My Appointments</a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php else: ?>
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5 col-xl-4">
                    <!-- Glassmorphism Token Card -->
                    <div class="card border-0 shadow-lg p-4 text-center rounded-4" style="background: white;">
                        <div class="mb-3 text-secondary small text-uppercase fw-bold letter-spacing-1">Consultation Token</div>
                        
                        <!-- Token Display -->
                        <h1 class="fw-bold text-success mb-2" style="font-size: 2.8rem;"><?php echo htmlspecialchars($app['token_number']); ?></h1>
                        <span class="badge bg-success-subtle text-success px-3 py-1 rounded-pill mb-4 text-capitalize"><i class="fas fa-dot-circle me-1"></i><?php echo htmlspecialchars($app['status']); ?></span>
                        
                        <!-- QR Code Canvas Container -->
                        <div class="d-flex justify-content-center mb-4 p-3 bg-light rounded-3" style="max-width: 240px; margin: 0 auto;">
                            <canvas id="qr-code-canvas"></canvas>
                        </div>
                        
                        <!-- Details list -->
                        <div class="text-start border-top pt-4">
                            <div class="mb-3">
                                <small class="text-muted d-block">Specialist Doctor</small>
                                <span class="fw-bold text-primary"><i class="fas fa-user-md me-1 text-muted"></i>Dr. <?php echo htmlspecialchars($app['doc_first'] . ' ' . $app['doc_last']); ?></span>
                                <small class="d-block text-secondary"><?php echo htmlspecialchars($app['specialization']); ?></small>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block">Hospital / Branch Location</small>
                                <span class="fw-bold text-dark"><i class="fas fa-hospital me-1 text-muted"></i><?php echo htmlspecialchars($app['hosp_name'] ?: 'Tech Hospital Branch'); ?></span>
                                <small class="d-block text-secondary" style="font-size: 11px;"><?php echo htmlspecialchars($app['hosp_addr'] ?: 'Clinic district'); ?></small>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <small class="text-muted d-block">Preferred Date</small>
                                    <span class="fw-semibold text-dark"><i class="far fa-calendar-alt me-1 text-muted"></i><?php echo htmlspecialchars($app['appointment_date']); ?></span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Time Slot</small>
                                    <span class="fw-semibold text-dark"><i class="far fa-clock me-1 text-muted"></i><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Print / Download buttons -->
                        <div class="d-grid gap-2 mt-4 border-top pt-3">
                            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-2"></i>Print Token Sheet</button>
                            <small class="text-muted small" style="font-size: 10px;">Please arrive 15 minutes before your slot.</small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- QRious library script CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        <?php if (empty($error) && !empty($app['qr_token'])): ?>
        // Generate QR code onto canvas
        var qr = new QRious({
            element: document.getElementById('qr-code-canvas'),
            value: '<?php echo htmlspecialchars($app['qr_token']); ?>',
            size: 200,
            background: 'white',
            foreground: '#0d8a72',
            level: 'H'
        });
        <?php endif; ?>
    });
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
