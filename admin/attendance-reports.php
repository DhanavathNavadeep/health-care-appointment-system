<?php
/**
 * Admin - Doctor Attendance Reports
 * Deep Technologies Healthcare Solutions
 */
$pageTitle = "Doctor Attendance Reports - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

// Filters
$searchDoctor = trim($_GET['doctor'] ?? '');
$filterMonth = trim($_GET['month'] ?? ''); // YYYY-MM format

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

try {
    // Basic queries for KPI cards
    // 1. Checked in today
    $todayCheckedIn = $db->query("
        SELECT COUNT(DISTINCT doctor_id) 
        FROM doctor_attendance 
        WHERE DATE(check_in) = CURDATE() AND check_out IS NULL
    ")->fetchColumn();

    // 2. Total hours logged this month
    $monthHours = $db->query("
        SELECT SUM(total_hours) 
        FROM doctor_attendance 
        WHERE MONTH(check_in) = MONTH(CURDATE()) AND YEAR(check_in) = YEAR(CURDATE())
    ")->fetchColumn() ?: 0.00;

    // 3. GPS check-ins bypassed count
    $bypassedCount = $db->query("
        SELECT COUNT(*) 
        FROM doctor_attendance 
        WHERE gps_verified = 0
    ")->fetchColumn();

    // Build query with filters
    $params = [];
    $whereClauses = [];

    if (!empty($searchDoctor)) {
        $whereClauses[] = "(d.first_name LIKE ? OR d.last_name LIKE ?)";
        $params[] = "%$searchDoctor%";
        $params[] = "%$searchDoctor%";
    }

    if (!empty($filterMonth)) {
        $whereClauses[] = "DATE_FORMAT(a.check_in, '%Y-%m') = ?";
        $params[] = $filterMonth;
    }

    $whereSql = "";
    if (count($whereClauses) > 0) {
        $whereSql = "WHERE " . implode(" AND ", $whereClauses);
    }

    // Total Count for Pagination
    $countSql = "
        SELECT COUNT(*) 
        FROM doctor_attendance a
        JOIN doctors d ON a.doctor_id = d.id
        $whereSql
    ";
    $stmtCount = $db->prepare($countSql);
    $stmtCount->execute($params);
    $totalCount = $stmtCount->fetchColumn();
    $totalPages = ceil($totalCount / $limit);

    // Fetch records
    $recordsSql = "
        SELECT a.*, d.first_name, d.last_name, d.specialization, h.name AS hospital_name
        FROM doctor_attendance a
        JOIN doctors d ON a.doctor_id = d.id
        LEFT JOIN hospitals h ON d.hospital_id = h.id
        $whereSql
        ORDER BY a.check_in DESC
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $db->prepare($recordsSql);
    $stmt->execute($params);
    $attendances = $stmt->fetchAll();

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
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Doctor Attendance Reports</h2>
                <p class="text-secondary mb-0">Monitor doctor working hours, check-in locations, and GPS verification status.</p>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 bg-primary text-white h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50">On Duty Today</h6>
                            <h3 class="fw-bold mb-0"><?php echo htmlspecialchars($todayCheckedIn); ?> Doctors</h3>
                        </div>
                        <div class="fs-1 text-white-50"><i class="fas fa-user-clock"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 bg-success text-white h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50">Hours Worked This Month</h6>
                            <h3 class="fw-bold mb-0"><?php echo number_format($monthHours, 2); ?> hrs</h3>
                        </div>
                        <div class="fs-1 text-white-50"><i class="fas fa-hourglass-half"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 bg-warning text-white h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50">Bypassed GPS Logs</h6>
                            <h3 class="fw-bold mb-0"><?php echo htmlspecialchars($bypassedCount); ?> Logs</h3>
                        </div>
                        <div class="fs-1 text-white-50"><i class="fas fa-map-marker-alt"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Form -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form action="attendance-reports.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <label class="form-label text-dark fw-semibold small">Search Doctor</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-secondary border-end-0"><i class="fas fa-user-md"></i></span>
                        <input type="text" class="form-control border-start-0" name="doctor" placeholder="Doctor name..." value="<?php echo htmlspecialchars($searchDoctor); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-dark fw-semibold small">Filter Month</label>
                    <input type="month" class="form-control" name="month" value="<?php echo htmlspecialchars($filterMonth); ?>">
                </div>
                <div class="col-md-3 d-grid align-self-end">
                    <button type="submit" class="btn btn-primary text-white">Apply Filters</button>
                </div>
            </form>
        </div>

        <!-- Attendance Logs Table -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($attendances) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Hospital</th>
                                <th>Date</th>
                                <th>Check-In</th>
                                <th>Check-Out</th>
                                <th>Total Hours</th>
                                <th>GPS Verification</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendances as $a): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars('Dr. ' . $a['first_name'] . ' ' . $a['last_name']); ?></div>
                                        <small class="text-secondary"><?php echo htmlspecialchars($a['specialization']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($a['hospital_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($a['check_in'])); ?></td>
                                    <td><?php echo date('g:i A', strtotime($a['check_in'])); ?></td>
                                    <td>
                                        <?php echo $a['check_out'] ? date('g:i A', strtotime($a['check_out'])) : '<span class="badge bg-warning text-dark">Active Session</span>'; ?>
                                    </td>
                                    <td>
                                        <?php echo $a['check_out'] ? htmlspecialchars($a['total_hours']) . ' hrs' : '-'; ?>
                                    </td>
                                    <td>
                                        <?php if ($a['gps_verified'] == 1): ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Verified</span>
                                            <div class="small text-muted mt-1"><?php echo htmlspecialchars($a['lat'] . ', ' . $a['lng']); ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-compass me-1"></i> Bypassed</span>
                                            <div class="small text-muted mt-1">Simulated Coordinates</div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo ($page === $i) ? 'active' : ''; ?>">
                                    <a class="page-link" href="attendance-reports.php?doctor=<?php echo urlencode($searchDoctor); ?>&month=<?php echo urlencode($filterMonth); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-5 text-secondary">
                    <i class="fas fa-folder-open fa-3x mb-3 text-muted"></i>
                    <p class="mb-0">No attendance logs found matching filter criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
