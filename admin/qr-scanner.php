<?php
/**
 * Reception QR Check-In Scanner & Queue Manager - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Reception QR Check-In - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// AJAX CHECK-IN HANDLER
if (isset($_GET['action']) && $_GET['action'] === 'checkin') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $qrToken = trim($data['qr_token'] ?? '');
    $tokenNumber = trim($data['token_number'] ?? '');
    
    try {
        // Find appointment by QR token OR token number
        if (!empty($qrToken)) {
            $stmt = $db->prepare("
                SELECT a.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last, d.specialization
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN doctors d ON a.doctor_id = d.id
                WHERE a.qr_token = ? AND a.appointment_date = CURDATE()
            ");
            $stmt->execute([$qrToken]);
        } else {
            $stmt = $db->prepare("
                SELECT a.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last, d.specialization
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN doctors d ON a.doctor_id = d.id
                WHERE a.token_number = ? AND a.appointment_date = CURDATE()
            ");
            $stmt->execute([$tokenNumber]);
        }
        
        $app = $stmt->fetch();
        
        if (!$app) {
            echo json_encode(['success' => false, 'message' => 'No active appointment scheduled for today matches this token.']);
            exit();
        }
        
        // Check if already in queue
        $stmt = $db->prepare("SELECT id, status FROM queues WHERE appointment_id = ?");
        $stmt->execute([$app['id']]);
        $existingQueue = $stmt->fetch();
        
        if ($existingQueue) {
            echo json_encode(['success' => true, 'message' => "Patient already checked in. Queue status: " . strtoupper($existingQueue['status']), 'patient' => $app['pat_first'] . ' ' . $app['pat_last'], 'doctor' => 'Dr. ' . $app['doc_first'] . ' ' . $app['doc_last'], 'token' => $app['token_number']]);
            exit();
        }
        
        $db->beginTransaction();
        
        // 1. Insert into queues table
        $stmt = $db->prepare("INSERT INTO queues (appointment_id, token_number, department, status) VALUES (?, ?, ?, 'waiting')");
        $stmt->execute([$app['id'], $app['token_number'], $app['specialization']]);
        
        // 2. Update appointment status to confirmed (if not already)
        if ($app['status'] === 'pending') {
            $stmt = $db->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?");
            $stmt->execute([$app['id']]);
        }
        
        $db->commit();
        
        logAudit($_SESSION['user_id'], 'queue_checkin', "Patient ID {$app['patient_id']} checked in via QR scan at reception. Assigned token: {$app['token_number']}");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Check-in successful! Patient has been assigned to the digital queue.',
            'patient' => $app['pat_first'] . ' ' . $app['pat_last'],
            'doctor' => 'Dr. ' . $app['doc_first'] . ' ' . $app['doc_last'],
            'token' => $app['token_number']
        ]);
        exit();
        
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit();
    }
}

// Fetch Active Queue List for display (waiting, called, serving)
try {
    $queueList = $db->query("
        SELECT q.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last
        FROM queues q
        JOIN appointments a ON q.appointment_id = a.id
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE q.status != 'completed' AND DATE(q.created_at) = CURDATE()
        ORDER BY q.created_at DESC
    ")->fetchAll();
} catch (Exception $e) {
    $queueList = [];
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
                <h2 class="fw-bold mb-1 text-primary">Reception Check-In Console</h2>
                <p class="text-secondary mb-0">Scan patient appointment QR codes or type token numbers manually to register them in the live queue.</p>
            </div>
            <a href="../queue-display.php" target="_blank" class="btn btn-outline-success"><i class="fas fa-tv me-2"></i>Open Live Queue Board</a>
        </div>

        <div class="row g-4">
            <!-- Left Column: Camera Scanner & Manual Input -->
            <div class="col-lg-5">
                <!-- QR Code Scanner Card -->
                <div class="card border-0 shadow-sm p-4 mb-4">
                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-qrcode me-2"></i>Live Webcam Scanner</h5>
                    
                    <div id="qr-reader-container" class="bg-light rounded p-3 text-center border" style="min-height: 250px;">
                        <div id="qr-reader" style="width: 100%; max-width: 400px; margin: 0 auto;"></div>
                    </div>
                </div>

                <!-- Manual Check-In Card -->
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-keyboard me-2"></i>Manual Check-In</h5>
                    <form id="manualCheckinForm" onsubmit="submitManualCheckin(event)">
                        <div class="mb-3">
                            <label for="token_number" class="form-label fw-semibold text-secondary">Enter Token Number</label>
                            <input type="text" class="form-control border-primary text-center fs-4 fw-bold" id="token_number" placeholder="e.g. TK-101" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" id="btn-manual-checkin" class="btn btn-primary text-white"><i class="fas fa-check-circle me-2"></i>Register Check-In</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Live Checked-In Queue List -->
            <div class="col-lg-7">
                <!-- Feedback Toast/Message Card -->
                <div id="scanner-feedback" class="card border-0 shadow-sm p-4 mb-4 border-start border-4 border-primary d-none">
                    <div class="d-flex align-items-start gap-3">
                        <i class="fas fa-check-circle text-success fs-2" id="feedback-icon"></i>
                        <div>
                            <h6 class="fw-bold mb-1" id="feedback-title">Check-in Registered</h6>
                            <p class="mb-1 text-muted" id="feedback-msg"></p>
                            <div class="small mt-1 text-dark">
                                Patient: <strong id="feedback-patient"></strong> | Specialist: <strong id="feedback-doctor"></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-list-ol me-2"></i>Checked-In Patients (Today)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Token</th>
                                    <th>Patient</th>
                                    <th>Doctor Specialty</th>
                                    <th>Queue Status</th>
                                    <th>Registered At</th>
                                </tr>
                            </thead>
                            <tbody id="queue-list-body">
                                <?php if (empty($queueList)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No patients have checked in yet today.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($queueList as $q): ?>
                                        <tr>
                                            <td><span class="badge bg-success px-3 py-1"><?php echo htmlspecialchars($q['token_number']); ?></span></td>
                                            <td class="fw-bold"><?php echo htmlspecialchars($q['pat_first'] . ' ' . $q['pat_last']); ?></td>
                                            <td>
                                                <div>Dr. <?php echo htmlspecialchars($q['doc_first'] . ' ' . $q['doc_last']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($q['department']); ?></small>
                                            </td>
                                            <td>
                                                <?php 
                                                $qClass = 'bg-secondary';
                                                if ($q['status'] === 'serving') $qClass = 'bg-primary';
                                                if ($q['status'] === 'called') $qClass = 'bg-warning text-dark';
                                                ?>
                                                <span class="badge <?php echo $qClass; ?> text-capitalize"><?php echo htmlspecialchars($q['status']); ?></span>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('g:i A', strtotime($q['created_at'])); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- html5-qrcode scanner SDK from CDN -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
    // HTML5-QRCode Scanner Setup
    var html5QrcodeScanner;
    
    document.addEventListener("DOMContentLoaded", function() {
        if (document.getElementById('qr-reader')) {
            html5QrcodeScanner = new Html5QrcodeScanner(
                "qr-reader", 
                { fps: 10, qrbox: { width: 250, height: 250 } },
                /* verbose= */ false
            );
            html5QrcodeScanner.render(onScanSuccess, onScanFailure);
        }
    });

    function onScanSuccess(decodedText, decodedResult) {
        // Prevent constant scanning loops
        html5QrcodeScanner.clear();
        
        // Execute AJAX check-in
        $.ajax({
            url: 'qr-scanner.php?action=checkin',
            type: 'POST',
            data: JSON.stringify({ qr_token: decodedText }),
            contentType: 'application/json',
            success: function(res) {
                if (res.success) {
                    showFeedback('success', res.message, res.patient, res.doctor, res.token);
                    reloadQueueTable();
                } else {
                    showFeedback('danger', res.message, 'N/A', 'N/A', 'N/A');
                }
                
                // Restart scanner after 3 seconds
                setTimeout(function() {
                    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
                }, 3000);
            },
            error: function() {
                showFeedback('danger', 'AJAX request to server failed.', 'N/A', 'N/A', 'N/A');
                setTimeout(function() {
                    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
                }, 3000);
            }
        });
    }

    function onScanFailure(error) {
        // Fail silently during camera scan search
    }

    // Manual Form Submission
    function submitManualCheckin(e) {
        e.preventDefault();
        var token = $('#token_number').val().trim();
        if (token === '') return;
        
        $('#btn-manual-checkin').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');
        
        $.ajax({
            url: 'qr-scanner.php?action=checkin',
            type: 'POST',
            data: JSON.stringify({ token_number: token }),
            contentType: 'application/json',
            success: function(res) {
                $('#btn-manual-checkin').prop('disabled', false).html('<i class="fas fa-check-circle me-2"></i>Register Check-In');
                $('#token_number').val('');
                if (res.success) {
                    showFeedback('success', res.message, res.patient, res.doctor, res.token);
                    reloadQueueTable();
                } else {
                    showFeedback('danger', res.message, 'N/A', 'N/A', 'N/A');
                }
            },
            error: function() {
                $('#btn-manual-checkin').prop('disabled', false).html('<i class="fas fa-check-circle me-2"></i>Register Check-In');
                showFeedback('danger', 'Manual check-in request failed.', 'N/A', 'N/A', 'N/A');
            }
        });
    }

    function showFeedback(type, message, patient, doctor, token) {
        var card = $('#scanner-feedback');
        var icon = $('#feedback-icon');
        var title = $('#feedback-title');
        
        card.removeClass('d-none border-success border-danger');
        if (type === 'success') {
            card.addClass('border-success');
            icon.removeClass('fa-exclamation-circle text-danger').addClass('fa-check-circle text-success');
            title.text('Check-in Registered: ' + token);
        } else {
            card.addClass('border-danger');
            icon.removeClass('fa-check-circle text-success').addClass('fa-exclamation-circle text-danger');
            title.text('Check-in Failed');
        }
        
        $('#feedback-msg').text(message);
        $('#feedback-patient').text(patient);
        $('#feedback-doctor').text(doctor);
    }

    // Helper to reload queue table dynamically without full refresh
    function reloadQueueTable() {
        $.ajax({
            url: 'qr-scanner.php',
            type: 'GET',
            success: function(html) {
                var newTbody = $(html).find('#queue-list-body').html();
                $('#queue-list-body').html(newTbody);
            }
        });
    }
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
