<?php
/**
 * Admin - Revenue Tracking & Billings Logs
 */
$pageTitle = "Revenue & Payments - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

// Search & Filter & Pagination Setup
$search = trim($_GET['search'] ?? '');
$methodFilter = trim($_GET['method'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$limit = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Base queries
$sql = "
    FROM payments p
    JOIN patients pat ON p.patient_id = pat.id
    JOIN appointments a ON p.appointment_id = a.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (pat.first_name LIKE :search OR pat.last_name LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($methodFilter)) {
    $sql .= " AND p.payment_method = :method";
    $params[':method'] = $methodFilter;
}

if (!empty($statusFilter)) {
    $sql .= " AND p.status = :status";
    $params[':status'] = $statusFilter;
}

try {
    // Get total count
    $countStmt = $db->prepare("SELECT COUNT(*) AS total " . $sql);
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch()['total'] ?? 0;
    $totalPages = ceil($totalCount / $limit);

    // Sum completed payments for the filtered set
    $sumSql = "SELECT SUM(p.amount) AS total " . $sql . " AND p.status = 'completed'";
    $sumStmt = $db->prepare($sumSql);
    $sumParams = $params;
    if (isset($sumParams[':status'])) {
        unset($sumParams[':status']);
    }
    
    if (empty($statusFilter) || $statusFilter === 'completed') {
        $sumStmt->execute($sumParams);
        $revenueSum = $sumStmt->fetch()['total'] ?? 0.00;
    } else {
        $revenueSum = 0.00;
    }

    // Fetch payments (paginated)
    $stmt = $db->prepare("
        SELECT p.*, pat.first_name, pat.last_name, a.appointment_date 
        " . $sql . "
        ORDER BY p.payment_date DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
    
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
                <h2 class="fw-bold mb-1 text-primary">Gross Revenue Logs</h2>
                <p class="text-secondary mb-0">Track co-payments, insurance billings, and payment settlements.</p>
            </div>
            <div>
                <a href="reports.php" class="btn btn-primary text-white"><i class="fas fa-file-export me-2"></i>Export Invoice Summaries</a>
            </div>
        </div>

        <!-- Metric card for Revenue -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card p-4 border-0 shadow-sm bg-success text-white">
                    <span class="small d-block mb-1 opacity-75">Filtered Gross Revenue</span>
                    <h2 class="fw-bold mb-0"><i class="fas fa-receipt me-2"></i>$<?php echo number_format($revenueSum, 2); ?></h2>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form action="revenue.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-4 col-sm-6">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-secondary border-end-0"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search by patient name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <select class="form-select" name="method">
                        <option value="">All Methods</option>
                        <option value="cash" <?php echo $methodFilter === 'cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="card" <?php echo $methodFilter === 'card' ? 'selected' : ''; ?>>Card</option>
                        <option value="insurance" <?php echo $methodFilter === 'insurance' ? 'selected' : ''; ?>>Insurance</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <select class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="refunded" <?php echo $statusFilter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6 d-grid">
                    <button type="submit" class="btn btn-primary text-white">Filter Logs</button>
                </div>
            </form>
        </div>

        <!-- Payments Table -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($payments) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Patient Name</th>
                                <th>Consultation Date</th>
                                <th>Billing Date</th>
                                <th>Method</th>
                                <th>Settled Amount</th>
                                <th>Payment Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><code>#<?php echo str_pad($p['id'], 6, '0', STR_PAD_LEFT); ?></code></td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($p['appointment_date']); ?></td>
                                    <td><?php echo htmlspecialchars($p['payment_date']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo ucfirst($p['payment_method']); ?></span></td>
                                    <td class="fw-semibold text-success">$<?php echo number_format($p['amount'], 2); ?></td>
                                    <td>
                                        <?php 
                                        $statusClass = 'bg-secondary';
                                        if ($p['status'] === 'completed') $statusClass = 'bg-success';
                                        if ($p['status'] === 'pending') $statusClass = 'bg-warning text-dark';
                                        if ($p['status'] === 'refunded') $statusClass = 'bg-danger';
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?> text-capitalize"><?php echo htmlspecialchars($p['status']); ?></span>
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
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($methodFilter) ? '&method=' . urlencode($methodFilter) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($methodFilter) ? '&method=' . urlencode($methodFilter) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($methodFilter) ? '&method=' . urlencode($methodFilter) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-muted text-center py-4">No billing logs matches the search filters.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
