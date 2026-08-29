<?php
/**
 * Doctor Appointment Calendar
 */
$pageTitle = "Appointments Calendar - Deep Healthcare";
$loadCalendar = true;
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('doctor');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();

// Fetch Doctor ID
$stmt = $db->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();
$doctorId = $doctor['id'];

// API endpoint for fetching doctor events (for FullCalendar)
if (isset($_GET['action']) && $_GET['action'] === 'get_appointments') {
    $stmt = $db->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.status, p.first_name, p.last_name, a.reason
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        WHERE a.doctor_id = ? AND a.status != 'cancelled'
    ");
    $stmt->execute([$doctorId]);
    $appointments = $stmt->fetchAll();
    
    $events = [];
    foreach ($appointments as $app) {
        $color = '#dd6b20'; // pending: orange
        if ($app['status'] === 'confirmed') $color = '#0d8a72'; // confirmed: teal
        if ($app['status'] === 'completed') $color = '#38a169'; // completed: green
        if ($app['status'] === 'rescheduled') $color = '#3182ce'; // rescheduled: blue
        
        $events[] = [
            'id' => $app['id'],
            'title' => $app['first_name'] . ' ' . $app['last_name'] . " (" . $app['status'] . ")",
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
                <h2 class="fw-bold mb-1 text-primary">Schedule Calendar</h2>
                <p class="text-secondary mb-0">Visual monthly/weekly timeline of scheduled patient visits.</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm p-4">
            <div id="doctorCalendar" style="min-height: 520px;"></div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('doctorCalendar');
    if (calendarEl) {
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: 'appointment-calendar.php?action=get_appointments',
            eventClick: function(info) {
                alert(`Appointment Details:\nPatient: ${info.event.title}\nReason: ${info.event.extendedProps.description}`);
            }
        });
        calendar.render();
    }
});
</script>
