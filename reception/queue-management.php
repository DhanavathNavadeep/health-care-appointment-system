<?php
/**
 * Queue Management - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Queue Management - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('receptionist');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Handle Token Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF mismatch.";
    } else {
        $tokenId = intval($_POST['token_id'] ?? 0);
        $action = $_POST['action'];

        try {
            if ($action === 'call_token') {
                $stmt = $db->prepare("UPDATE appointment_tokens SET status = 'called', called_at = NOW() WHERE id = ?");
                $stmt->execute([$tokenId]);
                $success = "Token status set to <strong>Called</strong>! Announced on live OPD queue board.";
            } elseif ($action === 'serve_token') {
                $stmt = $db->prepare("UPDATE appointment_tokens SET status = 'serving' WHERE id = ?");
                $stmt->execute([$tokenId]);
                $success = "Token status set to <strong>Serving</strong>! Doctor has initiated consultation.";
            } elseif ($action === 'complete_token') {
                $stmt = $db->prepare("UPDATE appointment_tokens SET status = 'completed' WHERE id = ?");
                $stmt->execute([$tokenId]);
                
                // Get appointment ID to mark appointment completed
                $stmtGetAppt = $db->prepare("SELECT appointment_id FROM appointment_tokens WHERE id = ?");
                $stmtGetAppt->execute([$tokenId]);
                $apptId = $stmtGetAppt->fetch()['appointment_id'] ?? 0;
                
                if ($apptId > 0) {
                    $stmtAppt = $db->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
                    $stmtAppt->execute([$apptId]);
                }
                
                $success = "Token status set to <strong>Completed</strong>! Doctor consultation completed.";
            }
            logAudit($_SESSION['user_id'], 'update_token_queue', "Updated Token ID: {$tokenId} | Action: {$action}");
        } catch (Exception $e) {
            $error = "Failed to update token: " . $e->getMessage();
        }
    }
}

try {
    // Fetch active tokens today
    $stmt = $db->prepare("
        SELECT t.*, p.first_name, p.last_name, d.first_name AS doc_first, d.last_name AS doc_last, d.specialization
        FROM appointment_tokens t
        JOIN appointments a ON t.appointment_id = a.id
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE DATE(t.created_at) = CURDATE() AND t.status != 'completed'
        ORDER BY t.created_at ASC
    ");
    $stmt->execute();
    $activeTokens = $stmt->fetchAll();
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
        <h2 class="fw-bold mb-1 text-primary"><i class="fas fa-list-ol me-2"></i>Queue Management</h2>
        <p class="text-secondary mb-4">Advance active token workflows and notify doctor desks.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2"><small><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></small></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2"><small><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></small></div>
        <?php endif; ?>

        <div class="card p-3 shadow-sm border-0">
            <h5 class="fw-bold text-dark mb-3">Live Waiting Room Roster</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-center">
                        <tr>
                            <th>Token Number</th>
                            <th>Patient Name</th>
                            <th>Doctor Specialist</th>
                            <th>Current Status</th>
                            <th>Action Controls</th>
                        </tr>
                    </thead>
                    <tbody class="text-center">
                        <?php if (!empty($activeTokens)): ?>
                            <?php foreach ($activeTokens as $t): ?>
                                <tr>
                                    <td><span class="badge bg-primary fs-6 font-monospace px-3 py-2"><?php echo htmlspecialchars($t['token_number']); ?></span></td>
                                    <td><strong><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?></strong></td>
                                    <td>Dr. <?php echo htmlspecialchars($t['doc_first'] . ' ' . $t['doc_last'] . ' (' . $t['specialization'] . ')'); ?></td>
                                    <td>
                                        <?php if ($t['status'] === 'waiting'): ?>
                                            <span class="badge bg-secondary px-3 py-2">WAITING</span>
                                        <?php elseif ($t['status'] === 'called'): ?>
                                            <span class="badge bg-warning text-dark px-3 py-2 animate-pulse"><i class="fas fa-bullhorn me-1"></i>CALLED</span>
                                        <?php elseif ($t['status'] === 'serving'): ?>
                                            <span class="badge bg-success px-3 py-2">SERVING</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="token_id" value="<?php echo $t['id']; ?>">
                                            
                                            <?php if ($t['status'] === 'waiting'): ?>
                                                <input type="hidden" name="action" value="call_token">
                                                <button type="submit" class="btn btn-sm btn-warning text-dark"><i class="fas fa-bullhorn me-1"></i>Announce Voice</button>
                                            <?php elseif ($t['status'] === 'called'): ?>
                                                <input type="hidden" name="action" value="serve_token">
                                                <button type="submit" class="btn btn-sm btn-primary text-white"><i class="fas fa-hand-holding-medical me-1"></i>Doctor Serving</button>
                                            <?php elseif ($t['status'] === 'serving'): ?>
                                                <input type="hidden" name="action" value="complete_token">
                                                <button type="submit" class="btn btn-sm btn-danger text-white"><i class="fas fa-check-double me-1"></i>Set Completed</button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted"><i class="fas fa-users-slash fa-2x mb-2 d-block"></i>No patients in lobby waiting room currently.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php include_once __DIR__ . '/../includes/footer.php'; ?>
</div>
</body>
</html>
