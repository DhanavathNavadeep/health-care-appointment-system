<?php
/**
 * Doctor Appointments Manager
 */
$pageTitle = "Manage Appointments - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('doctor');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../notifications/sms.php';
require_once __DIR__ . '/../notifications/email.php';

$db = getDBConnection();
$error = '';
$success = '';

// Fetch Doctor ID
$stmt = $db->prepare("SELECT id, first_name, last_name FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();
$doctorId = $doctor['id'];
$doctorName = "Dr. " . $doctor['first_name'] . " " . $doctor['last_name'];

// Handle Actions (Confirm, Complete, Cancel, Reschedule)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $appointmentId = $_POST['appointment_id'] ?? 0;
        
        // Fetch appointment & patient email/phone for notification
        $stmt = $db->prepare("
            SELECT a.*, p.phone, p.first_name, p.last_name, u.email, u.id AS patient_user_id
            FROM appointments a 
            JOIN patients p ON a.patient_id = p.id
            JOIN users u ON p.user_id = u.id
            WHERE a.id = ? AND a.doctor_id = ?
        ");
        $stmt->execute([$appointmentId, $doctorId]);
        $app = $stmt->fetch();
        
        if (!$app) {
            $error = "Appointment not found or unauthorized.";
        } else {
            $patientPhone = $app['phone'];
            $patientEmail = $app['email'];
            $patientUserId = $app['patient_user_id'];
            $patientFullName = $app['first_name'] . " " . $app['last_name'];
            $action = $_POST['action'];
            
            try {
                if ($action === 'confirm') {
                    $stmt = $db->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?");
                    $stmt->execute([$appointmentId]);
                    
                    $msg = "Dear " . $patientFullName . ", your appointment with " . $doctorName . " on " . $app['appointment_date'] . " has been CONFIRMED.";
                    
                    // Log notification
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                    $stmt->execute([$patientUserId, $patientEmail, $msg]);
                    
                    sendSMS($patientPhone, $msg);
                    sendEmail($patientEmail, "Appointment Confirmed - Deep Healthcare", $msg);
                    
                    $success = "Appointment confirmed successfully.";
                    
                } elseif ($action === 'complete') {
                    $stmt = $db->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
                    $stmt->execute([$appointmentId]);
                    
                    // Automatically update payment to completed if it was card/cash pending
                    $stmt = $db->prepare("UPDATE payments SET status = 'completed' WHERE appointment_id = ? AND status = 'pending'");
                    $stmt->execute([$appointmentId]);
                    
                    $msg = "Dear " . $patientFullName . ", your clinical visit with " . $doctorName . " has been completed. Check your prescriptions on the portal.";
                    
                    // Log notification
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                    $stmt->execute([$patientUserId, $patientEmail, $msg]);
                    
                    sendSMS($patientPhone, $msg);
                    sendEmail($patientEmail, "Visit Completed - Deep Healthcare", $msg);
                    
                    $success = "Appointment marked as completed.";
                    
                } elseif ($action === 'cancel') {
                    $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
                    $stmt->execute([$appointmentId]);

                    // Refund payment if completed
                    $stmt = $db->prepare("UPDATE payments SET status = 'refunded' WHERE appointment_id = ? AND status = 'completed'");
                    $stmt->execute([$appointmentId]);
                    
                    $msg = "Dear " . $patientFullName . ", your appointment with " . $doctorName . " on " . $app['appointment_date'] . " has been CANCELLED by the doctor.";
                    
                    // Log notification
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                    $stmt->execute([$patientUserId, $patientEmail, $msg]);
                    
                    sendSMS($patientPhone, $msg);
                    sendEmail($patientEmail, "Appointment Cancelled - Deep Healthcare", $msg);
                    
                    $success = "Appointment marked as cancelled.";
                    
                } elseif ($action === 'reschedule') {
                    $newDate = $_POST['reschedule_date'] ?? '';
                    $newTime = $_POST['reschedule_time'] ?? '';
                    
                    if (empty($newDate) || empty($newTime)) {
                        $error = "Date and time are required for rescheduling.";
                    } else {
                        // Check availability
                        $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled' AND id != ?");
                        $stmt->execute([$doctorId, $newDate, $newTime, $appointmentId]);
                        
                        if ($stmt->fetch()) {
                            $error = "This time slot is already reserved.";
                        } else {
                            $stmt = $db->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, status = 'rescheduled' WHERE id = ?");
                            $stmt->execute([$newDate, $newTime, $appointmentId]);
                            
                            $msg = "Dear " . $patientFullName . ", your appointment with " . $doctorName . " has been rescheduled to " . $newDate . " at " . $newTime . ".";
                            
                            // Log notification
                            $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                            $stmt->execute([$patientUserId, $patientEmail, $msg]);
                            
                            sendSMS($patientPhone, $msg);
                            sendEmail($patientEmail, "Appointment Rescheduled - Deep Healthcare", $msg);
                            
                            $success = "Appointment rescheduled successfully.";
                        }
                    }
                }
            } catch (Exception $e) {
                $error = "Error executing action: " . $e->getMessage();
            }
        }
    }
}

// Search & Filter setup
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$limit = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Base queries
$sql = "
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN clinics c ON a.clinic_id = c.id
    LEFT JOIN payments pay ON a.id = pay.appointment_id
    WHERE a.doctor_id = :doctor_id
";
$params = [':doctor_id' => $doctorId];

if (!empty($search)) {
    $sql .= " AND (p.first_name LIKE :search OR p.last_name LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($statusFilter)) {
    $sql .= " AND a.status = :status";
    $params[':status'] = $statusFilter;
}

// Get total count
$countStmt = $db->prepare("SELECT COUNT(*) AS total " . $sql);
$countStmt->execute($params);
$totalCount = $countStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalCount / $limit);

// Fetch Doctor's Appointments (paginated)
$stmt = $db->prepare("
    SELECT a.*, p.first_name, p.last_name, p.dob, p.gender, c.name AS clinic_name, pay.amount, pay.status AS pay_status
    " . $sql . "
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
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
                <h2 class="fw-bold mb-1 text-primary">Manage Appointments</h2>
                <p class="text-secondary mb-0">Confirm pending consultations, reschedule, or finalize visits.</p>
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
            <form action="appointments.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-5 col-sm-6">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-secondary border-end-0"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search by patient name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <select class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $statusFilter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="rescheduled" <?php echo $statusFilter === 'rescheduled' ? 'selected' : ''; ?>>Rescheduled</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-12 d-grid">
                    <button type="submit" class="btn btn-primary text-white">Filter Appointments</button>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm p-4">
            <?php if (count($appointments) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Details</th>
                                <th>Clinic</th>
                                <th>Scheduled Date & Time</th>
                                <th>Status</th>
                                <th>Reason</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $a): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($a['first_name'] . ' ' . $a['last_name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="small text-dark text-capitalize"><?php echo htmlspecialchars($a['gender']); ?></span><br>
                                        <small class="text-muted">DOB: <?php echo htmlspecialchars($a['dob']); ?></small>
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
                                    <td><small class="text-muted"><?php echo htmlspecialchars($a['reason']); ?></small></td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <?php if ($a['status'] === 'pending'): ?>
                                                <form action="appointments.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="confirm">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $a['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success text-white" title="Confirm"><i class="fas fa-check"></i></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (in_array($a['status'], ['pending', 'confirmed', 'rescheduled'])): ?>
                                                <button class="btn btn-sm btn-outline-primary reschedule-btn" 
                                                        data-id="<?php echo $a['id']; ?>"
                                                        data-date="<?php echo $a['appointment_date']; ?>"
                                                        data-time="<?php echo $a['appointment_time']; ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#rescheduleModal" 
                                                        title="Reschedule">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                
                                                <form action="appointments.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="complete">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $a['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-primary text-white" title="Mark Completed"><i class="fas fa-check-double"></i></button>
                                                </form>

                                                <form action="appointments.php" method="POST" class="d-inline" onsubmit="return confirm('Cancel this appointment?');">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $a['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel"><i class="fas fa-times"></i></button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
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
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="far fa-calendar-times fs-1 mb-3 text-secondary opacity-50"></i>
                    <p class="mb-0">You have no appointment records scheduled.</p>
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
