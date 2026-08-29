<?php
/**
 * Patient Appointments List - Reschedule and Cancel
 */
$pageTitle = "My Appointments - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('patient');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../notifications/sms.php';
require_once __DIR__ . '/../notifications/email.php';

$db = getDBConnection();

// Fetch patient info
$stmt = $db->prepare("SELECT id, first_name, last_name, phone FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();
$patientId = $patient['id'];

$error = '';
$success = '';

// Handle Appointment Updates (Cancel / Reschedule)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $appointmentId = $_POST['appointment_id'] ?? 0;
        
        // Confirm ownership
        $stmt = $db->prepare("SELECT a.*, d.first_name AS doc_first, d.last_name AS doc_last FROM appointments a JOIN doctors d ON a.doctor_id = d.id WHERE a.id = ? AND a.patient_id = ?");
        $stmt->execute([$appointmentId, $patientId]);
        $app = $stmt->fetch();
        
        if (!$app) {
            $error = "Appointment details not found or access denied.";
        } else {
            $doctorName = "Dr. " . $app['doc_first'] . " " . $app['doc_last'];
            
            if ($_POST['action'] === 'cancel') {
                $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
                $stmt->execute([$appointmentId]);

                // Update payment if applicable
                $stmt = $db->prepare("UPDATE payments SET status = 'refunded' WHERE appointment_id = ? AND status = 'completed'");
                $stmt->execute([$appointmentId]);

                $msg = "Appointment scheduled with " . $doctorName . " on " . $app['appointment_date'] . " has been cancelled.";
                
                // Log notification
                $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                $stmt->execute([$_SESSION['user_id'], $_SESSION['email'] ?? 'patient@healthcare.com', $msg]);
                
                sendSMS($patient['phone'] ?? '555-1111', $msg);
                sendEmail($_SESSION['email'] ?? 'patient@healthcare.com', "Appointment Cancelled - Deep Healthcare", $msg);
                
                $success = "Appointment successfully cancelled.";
            } elseif ($_POST['action'] === 'reschedule') {
                $newDate = $_POST['reschedule_date'] ?? '';
                $newTime = $_POST['reschedule_time'] ?? '';
                
                if (empty($newDate) || empty($newTime)) {
                    $error = "Please specify a new date and time.";
                } else {
                    // Check slot availability
                    $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled' AND id != ?");
                    $stmt->execute([$app['doctor_id'], $newDate, $newTime, $appointmentId]);
                    
                    if ($stmt->fetch()) {
                        $error = "The selected time slot is already reserved. Please pick another.";
                    } else {
                        $stmt = $db->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, status = 'rescheduled' WHERE id = ?");
                        $stmt->execute([$newDate, $newTime, $appointmentId]);

                        $msg = "Appointment with " . $doctorName . " has been rescheduled to " . $newDate . " at " . $newTime . ".";
                        
                        // Log notification
                        $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                        $stmt->execute([$_SESSION['user_id'], $_SESSION['email'] ?? 'patient@healthcare.com', $msg]);

                        sendSMS($patient['phone'] ?? '555-1111', $msg);
                        sendEmail($_SESSION['email'] ?? 'patient@healthcare.com', "Appointment Rescheduled - Deep Healthcare", $msg);
                        
                        $success = "Appointment successfully rescheduled.";
                    }
                }
            }
        }
    }
}

// Pagination setup
$limit = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Fetch total count
$countStmt = $db->prepare("SELECT COUNT(*) AS total FROM appointments WHERE patient_id = ?");
$countStmt->execute([$patientId]);
$totalCount = $countStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalCount / $limit);

// Fetch all appointments for this patient (paginated)
$stmt = $db->prepare("
    SELECT a.*, d.first_name AS doc_first, d.last_name AS doc_last, c.name AS clinic_name, p.amount, p.status AS pay_status
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN clinics c ON a.clinic_id = c.id
    LEFT JOIN payments p ON a.id = p.appointment_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">My Appointments</h2>
                <p class="text-secondary mb-0">View checkups, cancel requests, or change schedules.</p>
            </div>
            <div>
                <a href="appointment-calendar.php" class="btn btn-primary text-white"><i class="fas fa-calendar-plus me-2"></i>New Appointment</a>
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

        <!-- Appointments Table Card -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($appointments) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Clinic</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Reason</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $a): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">Dr. <?php echo htmlspecialchars($a['doc_first'] . ' ' . $a['doc_last']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($a['clinic_name']); ?></td>
                                    <td>
                                        <div class="text-dark fw-semibold"><?php echo date('Y-m-d', strtotime($a['appointment_date'])); ?></div>
                                        <small class="text-muted"><?php echo date('g:i A', strtotime($a['appointment_time'])); ?></small>
                                    </td>
                                    <td>
                                        <?php 
                                        $statusClass = 'bg-secondary';
                                        if ($a['status'] === 'confirmed') $statusClass = 'bg-success';
                                        if ($a['status'] === 'pending') $statusClass = 'bg-warning text-dark';
                                        if ($a['status'] === 'completed') $statusClass = 'bg-primary';
                                        if ($a['status'] === 'cancelled') $statusClass = 'bg-danger';
                                        if ($a['status'] === 'rescheduled') $statusClass = 'bg-info text-dark';
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?> text-capitalize"><?php echo htmlspecialchars($a['status']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($a['amount']): ?>
                                            <span class="small d-block fw-semibold">$<?php echo number_format($a['amount'], 2); ?></span>
                                            <span class="badge rounded-pill bg-light text-dark border"><?php echo ucfirst($a['pay_status']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted small">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($a['reason']); ?></small></td>
                                    <td class="text-end">
                                        <?php if (in_array($a['status'], ['pending', 'confirmed', 'rescheduled'])): ?>
                                            <a href="appointment-qr.php?id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-success me-1" title="View QR Token"><i class="fas fa-qrcode"></i></a>
                                            
                                            <button class="btn btn-sm btn-outline-primary reschedule-btn me-1" 
                                                    data-id="<?php echo $a['id']; ?>"
                                                    data-date="<?php echo $a['appointment_date']; ?>"
                                                    data-time="<?php echo $a['appointment_time']; ?>"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#rescheduleModal" 
                                                    title="Reschedule">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <form action="appointments.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this appointment?');">
                                                 <input type="hidden" name="action" value="cancel">
                                                 <input type="hidden" name="appointment_id" value="<?php echo $a['id']; ?>">
                                                 <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                 <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel">
                                                     <i class="fas fa-times-circle"></i>
                                                 </button>
                                             </form>
                                        <?php else: ?>
                                            <a href="appointment-qr.php?id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-secondary me-1" title="View QR Token"><i class="fas fa-qrcode"></i></a>
                                        <?php endif; ?>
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
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="far fa-calendar-times fs-1 mb-3 text-secondary opacity-50"></i>
                    <p class="mb-0">You have no appointment records.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reschedule Modal -->
<div class="modal fade" id="rescheduleModal" tabindex="-1" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="appointments.php" method="POST">
                <input type="hidden" name="action" value="reschedule">
                <input type="hidden" name="appointment_id" id="modal_appointment_id">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title fw-bold" id="rescheduleModalLabel"><i class="fas fa-edit me-2"></i>Reschedule Appointment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="reschedule_date" class="form-label">New Appointment Date</label>
                        <input type="date" class="form-control" id="reschedule_date" name="reschedule_date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="reschedule_time" class="form-label">New Time Slot</label>
                        <select class="form-select" id="reschedule_time" name="reschedule_time" required>
                            <option value="">Choose slot...</option>
                            <option value="09:00:00">09:00 AM</option>
                            <option value="09:30:00">09:30 AM</option>
                            <option value="10:00:00">10:00 AM</option>
                            <option value="10:30:00">10:30 AM</option>
                            <option value="11:00:00">11:00 AM</option>
                            <option value="11:30:00">11:30 AM</option>
                            <option value="13:30:00">01:30 PM</option>
                            <option value="14:00:00">02:00 PM</option>
                            <option value="14:30:00">02:30 PM</option>
                            <option value="15:00:00">03:00 PM</option>
                            <option value="15:30:00">03:30 PM</option>
                            <option value="16:00:00">04:00 PM</option>
                        </select>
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
    $('.reschedule-btn').on('click', function() {
        const id = $(this).data('id');
        const date = $(this).data('date');
        const time = $(this).data('time');
        
        $('#modal_appointment_id').val(id);
        $('#reschedule_date').val(date);
        $('#reschedule_time').val(time);
    });
});
</script>
