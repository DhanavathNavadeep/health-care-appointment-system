<?php
/**
 * Admin System Analytics & Charts - Deep Technologies Healthcare Solutions
 */
$pageTitle = "System Analytics - Deep Healthcare";
$loadCharts = true;
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';
$db = getDBConnection();

// Populate hospital_analytics table dynamically
try {
    $hospitals = $db->query("SELECT id FROM hospitals")->fetchAll();
    foreach ($hospitals as $h) {
        $hId = $h['id'];
        
        // 1. Total Patients under this hospital
        $stmtPat = $db->prepare("
            SELECT COUNT(DISTINCT a.patient_id) 
            FROM appointments a
            JOIN doctors d ON a.doctor_id = d.id
            WHERE d.hospital_id = ?
        ");
        $stmtPat->execute([$hId]);
        $patCount = $stmtPat->fetchColumn() ?: 0;
        
        // 2. Total Doctors under this hospital
        $stmtDoc = $db->prepare("SELECT COUNT(*) FROM doctors WHERE hospital_id = ?");
        $stmtDoc->execute([$hId]);
        $docCount = $stmtDoc->fetchColumn() ?: 0;
        
        // 3. Total Appointments under this hospital
        $stmtApp = $db->prepare("
            SELECT COUNT(*) 
            FROM appointments a
            JOIN doctors d ON a.doctor_id = d.id
            WHERE d.hospital_id = ?
        ");
        $stmtApp->execute([$hId]);
        $appCount = $stmtApp->fetchColumn() ?: 0;
        
        // 4. Total Revenue under this hospital
        $stmtRev = $db->prepare("
            SELECT SUM(p.amount) 
            FROM payments p
            JOIN appointments a ON p.appointment_id = a.id
            JOIN doctors d ON a.doctor_id = d.id
            WHERE d.hospital_id = ? AND p.status = 'completed'
        ");
        $stmtRev->execute([$hId]);
        $revCount = $stmtRev->fetchColumn() ?: 0.00;
        
        // Sync record for today
        $stmtCheck = $db->prepare("SELECT id FROM hospital_analytics WHERE hospital_id = ? AND log_date = CURDATE()");
        $stmtCheck->execute([$hId]);
        if ($stmtCheck->fetch()) {
            $stmtUpdate = $db->prepare("
                UPDATE hospital_analytics 
                SET total_patients = ?, total_doctors = ?, total_appointments = ?, total_revenue = ? 
                WHERE hospital_id = ? AND log_date = CURDATE()
            ");
            $stmtUpdate->execute([$patCount, $docCount, $appCount, $revCount, $hId]);
        } else {
            $stmtInsert = $db->prepare("
                INSERT INTO hospital_analytics (hospital_id, total_patients, total_doctors, total_appointments, total_revenue, log_date) 
                VALUES (?, ?, ?, ?, ?, CURDATE())
            ");
            $stmtInsert->execute([$hId, $patCount, $docCount, $appCount, $revCount]);
        }
    }
} catch (Exception $ex) {
    // Silent bypass on data sync issues
}

// API Endpoint to fetch JSON dataset for charts
if (isset($_GET['action']) && $_GET['action'] === 'get_chart_data') {
    $data = [];

    // Chart 1: Revenue by month
    $stmt = $db->query("
        SELECT MONTHNAME(payment_date) AS month_name, SUM(amount) AS total 
        FROM payments 
        WHERE status = 'completed'
        GROUP BY MONTH(payment_date)
        ORDER BY MONTH(payment_date) ASC
    ");
    $data['revenue'] = $stmt->fetchAll();

    // Chart 2: Appointments by Status
    $stmt = $db->query("
        SELECT status, COUNT(*) AS count 
        FROM appointments 
        GROUP BY status
    ");
    $data['appointments'] = $stmt->fetchAll();

    // Chart 3: Patient Registration growth
    $stmt = $db->query("
        SELECT MONTHNAME(created_at) AS month_name, COUNT(*) AS count 
        FROM patients 
        GROUP BY MONTH(created_at)
        ORDER BY MONTH(created_at) ASC
    ");
    $data['patients_growth'] = $stmt->fetchAll();

    // Chart 4: Doctor specialty distribution
    $stmt = $db->query("
        SELECT specialization, COUNT(*) AS count 
        FROM doctors 
        GROUP BY specialization
    ");
    $data['doctors_specialization'] = $stmt->fetchAll();

    // Chart 5: Hospital performance metrics
    $stmt = $db->query("
        SELECT h.name AS hospital_name, COUNT(a.id) AS count, IFNULL(SUM(p.amount), 0) AS total_revenue
        FROM hospitals h
        JOIN doctors d ON d.hospital_id = h.id
        JOIN appointments a ON a.doctor_id = d.id
        LEFT JOIN payments p ON p.appointment_id = a.id AND p.status = 'completed'
        GROUP BY h.id
        ORDER BY count DESC
    ");
    $data['hospitals_data'] = $stmt->fetchAll();

    // Chart 6: Top performing doctors (completed appointments & revenue)
    $stmt = $db->query("
        SELECT CONCAT(d.first_name, ' ', d.last_name) AS doctor_name, COUNT(a.id) AS appointment_count, IFNULL(SUM(p.amount), 0) AS total_revenue
        FROM doctors d
        JOIN appointments a ON a.doctor_id = d.id
        LEFT JOIN payments p ON p.appointment_id = a.id AND p.status = 'completed'
        GROUP BY d.id
        ORDER BY appointment_count DESC
        LIMIT 5
    ");
    $data['top_doctors'] = $stmt->fetchAll();

    echo json_encode($data);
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
                <h2 class="fw-bold mb-1 text-primary">System Analytics</h2>
                <p class="text-secondary mb-0">Visual analytical breakdowns of hospital networks, specialties, visits, and revenues.</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-outline-primary px-3"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- 1. Hospital Network Performance Chart -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-hospital me-2"></i>Hospital Network Performance</h5>
                    <div style="height: 320px; position: relative;">
                        <canvas id="hospitalChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- 2. Top Performing Doctors Table -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-award me-2"></i>Top 5 Specialists</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Rank</th>
                                    <th>Doctor</th>
                                    <th class="text-center">Visits</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody id="top-doctors-body">
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-2"></i>Loading data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Revenue Chart -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-hand-holding-usd me-2"></i>Monthly Gross Revenue</h5>
                    <div style="height: 280px; position: relative;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Appointment Status Chart -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-chart-pie me-2"></i>Appointment Allocations</h5>
                    <div style="height: 280px; position: relative;">
                        <canvas id="appointmentStatusChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Patient Growth Chart -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-users me-2"></i>Patient Registrations Growth</h5>
                    <div style="height: 280px; position: relative;">
                        <canvas id="patientGrowthChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Doctor Specialization distribution -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 p-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-stethoscope me-2"></i>Doctor Specialty Distribution</h5>
                    <div style="height: 280px; position: relative;">
                        <canvas id="specializationChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
