<?php
/**
 * Patient Appointment Booking and Calendar View
 */
$pageTitle = "Book Appointment - Deep Healthcare";
$loadCalendar = true;
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('patient');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../notifications/sms.php';
require_once __DIR__ . '/../notifications/email.php';

$db = getDBConnection();

// Fetch patient ID
$stmt = $db->prepare("SELECT id, first_name, last_name FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();
$patientId = $patient['id'];

$error = '';
$success = '';

// Handle Booking Form Submission via Postback or AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "Security validation failed. Please try again.";
    } else {
        $clinicId = $_POST['clinic_id'] ?? '';
        $doctorId = $_POST['doctor_id'] ?? '';
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        if (empty($clinicId) || empty($doctorId) || empty($appointmentDate) || empty($appointmentTime) || empty($reason)) {
            $error = "All booking fields are required.";
        } else {
            try {
                // Fetch doctor availability parameters
                $stmt = $db->prepare("SELECT available_days, available_from, available_to, first_name, last_name FROM doctors WHERE id = ?");
                $stmt->execute([$doctorId]);
                $avail = $stmt->fetch();
                
                $selectedDay = date('l', strtotime($appointmentDate));
                $workDays = explode(',', $avail['available_days'] ?? '');
                
                if (!in_array($selectedDay, $workDays)) {
                    $error = "Dr. " . $avail['first_name'] . " " . $avail['last_name'] . " is not available on " . $selectedDay . ". Working days: " . implode(', ', $workDays);
                } elseif ($appointmentTime < $avail['available_from'] || $appointmentTime > $avail['available_to']) {
                    $error = "Dr. " . $avail['first_name'] . " " . $avail['last_name'] . " is only available between " . date('g:i A', strtotime($avail['available_from'])) . " and " . date('g:i A', strtotime($avail['available_to'])) . ".";
                } else {
                    // Check if appointment slot is already taken by this doctor
                    $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'");
                    $stmt->execute([$doctorId, $appointmentDate, $appointmentTime]);
                    
                    if ($stmt->fetch()) {
                        $error = "This appointment slot is already reserved. Please select another time.";
                    } else {
                        // Create appointment with unique QR code token and smart queue token
                        $qrToken = bin2hex(random_bytes(16));
                        $tokenNumber = sprintf("TK-%03d", rand(100, 999));

                        $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, clinic_id, appointment_date, appointment_time, status, reason, qr_token, token_number) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?)");
                        $stmt->execute([$patientId, $doctorId, $clinicId, $appointmentDate, $appointmentTime, $reason, $qrToken, $tokenNumber]);
                        $appointmentId = $db->lastInsertId();
                        
                        // Insert into qr_codes table
                        $stmt = $db->prepare("INSERT INTO qr_codes (appointment_id, qr_token) VALUES (?, ?)");
                        $stmt->execute([$appointmentId, $qrToken]);
                        
                        // Insert into appointment_tokens table
                        $stmt = $db->prepare("INSERT INTO appointment_tokens (appointment_id, token_number, status) VALUES (?, ?, 'waiting')");
                        $stmt->execute([$appointmentId, $tokenNumber]);
                    
                        // Add Payment record for appointment (e.g. $150.00 co-pay pending)
                        $stmt = $db->prepare("INSERT INTO payments (appointment_id, patient_id, amount, payment_date, payment_method, status) VALUES (?, ?, 150.00, CURDATE(), 'card', 'pending')");
                        $stmt->execute([$appointmentId, $patientId]);

                    // Fetch doctor & clinic name for notifications
                    $stmt = $db->prepare("SELECT first_name, last_name FROM doctors WHERE id = ?");
                    $stmt->execute([$doctorId]);
                    $doc = $stmt->fetch();

                    $stmt = $db->prepare("SELECT name FROM clinics WHERE id = ?");
                    $stmt->execute([$clinicId]);
                    $clin = $stmt->fetch();

                    $doctorName = "Dr. " . $doc['first_name'] . " " . $doc['last_name'];
                    $clinicName = $clin['name'];

                    // Notify Patient
                    $notificationMsg = "Appointment request registered with " . $doctorName . " at " . $clinicName . " on " . $appointmentDate . " at " . $appointmentTime . ". Status is currently pending.";
                    
                    // Store Log in database
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, recipient, message, status, sent_at) VALUES (?, 'email', ?, ?, 'sent', NOW())");
                    $stmt->execute([$_SESSION['user_id'], $_SESSION['email'] ?? 'patient@healthcare.com', $notificationMsg]);

                    // Send Notifications (Simulated or Real)
                    sendSMS($patient['phone'] ?? '555-1111', $notificationMsg);
                    sendEmail($_SESSION['email'] ?? 'patient@healthcare.com', "Appointment Booked - Deep Healthcare", $notificationMsg);

                    // Send WhatsApp simulated notification
                    require_once __DIR__ . '/../notifications/whatsapp.php';
                    sendWhatsApp($patient['phone'] ?? '555-1111', $notificationMsg);

                    $success = "Appointment successfully requested! You can review details on your appointments list.";
                }
            }
        } catch (Exception $e) {
                $error = "Booking execution failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch Clinics List
$clinics = $db->query("SELECT * FROM clinics ORDER BY name ASC")->fetchAll();

// API endpoint for dynamic doctor filtering
if (isset($_GET['action']) && $_GET['action'] === 'get_doctors') {
    $clinicId = $_GET['clinic_id'] ?? 0;
    $stmt = $db->prepare("SELECT id, first_name, last_name, specialization FROM doctors WHERE clinic_id = ?");
    $stmt->execute([$clinicId]);
    echo json_encode($stmt->fetchAll());
    exit();
}

// API endpoint for retrieving doctor details (auto-select on search redirect)
if (isset($_GET['action']) && $_GET['action'] === 'get_doctor_details') {
    $docId = $_GET['doctor_id'] ?? 0;
    $stmt = $db->prepare("SELECT id, clinic_id FROM doctors WHERE id = ?");
    $stmt->execute([$docId]);
    echo json_encode($stmt->fetch());
    exit();
}

// API endpoint for fetching patient events (for FullCalendar)
if (isset($_GET['action']) && $_GET['action'] === 'get_appointments') {
    $stmt = $db->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.status, d.first_name, d.last_name, a.reason
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        WHERE a.patient_id = ? AND a.status != 'cancelled'
    ");
    $stmt->execute([$patientId]);
    $appointments = $stmt->fetchAll();
    
    $events = [];
    foreach ($appointments as $app) {
        $color = '#dd6b20'; // pending: orange
        if ($app['status'] === 'confirmed') $color = '#0d8a72'; // confirmed: teal
        if ($app['status'] === 'completed') $color = '#38a169'; // completed: green
        
        $events[] = [
            'id' => $app['id'],
            'title' => "Dr. " . $app['first_name'] . " - " . $app['status'],
            'start' => $app['appointment_date'] . 'T' . $app['appointment_time'],
            'description' => $app['reason'],
            'color' => $color
        ];
    }
    echo json_encode($events);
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
                <h2 class="fw-bold mb-1 text-primary">Schedule Appointment</h2>
                <p class="text-secondary mb-0">Use the form or check the calendar to schedule a session.</p>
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

        <div class="row g-4">
            <!-- Left Panel: Book Form -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-file-medical me-2"></i>Appointment Request Form</h5>
                    
                    <form action="appointment-calendar.php" method="POST" id="bookingForm">
                        <input type="hidden" name="action" value="book">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <div class="mb-3">
                            <label for="clinic_id" class="form-label">Select Clinic Branch</label>
                            <select class="form-select" id="clinic_id" name="clinic_id" required>
                                <option value="">Choose Clinic...</option>
                                <?php foreach ($clinics as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="doctor_id" class="form-label">Select Doctor Specialized</label>
                            <select class="form-select" id="doctor_id" name="doctor_id" required disabled>
                                <option value="">Select Clinic first...</option>
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="appointment_date" class="form-label">Preferred Date</label>
                                <input type="date" class="form-control" id="appointment_date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="appointment_time" class="form-label">Preferred Time Slot</label>
                                <select class="form-select" id="appointment_time" name="appointment_time" required>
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

                        <div class="mb-4">
                            <label for="reason" class="form-label">Reason for Visit</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Describe symptoms or purpose..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 text-white"><i class="fas fa-check-circle me-2"></i>Submit Booking Request</button>
                    </form>
                </div>
            </div>

            <!-- Right Panel: FullCalendar -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-calendar-alt me-2"></i>My Appointments Calendar</h5>
                    <div id="patientCalendar" style="min-height: 480px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Header / Footer handles jQuery/Bootstrap. Let's write script in template -->
<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // Dynamic Doctor Filtering based on Clinic Selection
    $('#clinic_id').on('change', function() {
        const clinicId = $(this).val();
        const docSelect = $('#doctor_id');
        
        if (!clinicId) {
            docSelect.html('<option value="">Select Clinic first...</option>').attr('disabled', true);
            return;
        }
        
        $.ajax({
            url: 'appointment-calendar.php',
            type: 'GET',
            data: { action: 'get_doctors', clinic_id: clinicId },
            dataType: 'json',
            success: function(data) {
                docSelect.html('<option value="">Choose Doctor...</option>');
                $.each(data, function(index, doctor) {
                    docSelect.append(`<option value="${doctor.id}">Dr. ${doctor.first_name} ${doctor.last_name} (${doctor.specialization})</option>`);
                });
                docSelect.attr('disabled', false);
            },
            error: function() {
                alert("Failed to retrieve doctors list.");
            }
    });

    // Auto-select doctor from URL query parameters (if redirected from search)
    const urlParams = new URLSearchParams(window.location.search);
    const preselectedDocId = urlParams.get('doctor_id');
    if (preselectedDocId) {
        $.ajax({
            url: 'appointment-calendar.php',
            type: 'GET',
            data: { action: 'get_doctor_details', doctor_id: preselectedDocId },
            dataType: 'json',
            success: function(doctor) {
                if (doctor && doctor.clinic_id) {
                    $('#clinic_id').val(doctor.clinic_id).trigger('change');
                    setTimeout(function() {
                        $('#doctor_id').val(preselectedDocId);
                    }, 500);
                }
            }
        });
    }

    // Initialize FullCalendar
    const calendarEl = document.getElementById('patientCalendar');
    if (calendarEl) {
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek'
            },
            events: 'appointment-calendar.php?action=get_appointments',
            eventClick: function(info) {
                alert(`Appointment Info:\n${info.event.title}\nDetails: ${info.event.extendedProps.description}`);
            }
        });
        calendar.render();
    }
});
</script>
