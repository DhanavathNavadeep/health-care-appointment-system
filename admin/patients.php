<?php
/**
 * Admin - Manage Patients Profiles & Status
 */
$pageTitle = "Manage Patients - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

// Handle Status Toggle Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $userId = $_POST['user_id'] ?? 0;
        $currentStatus = $_POST['current_status'] ?? 'active';
        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';

        try {
            $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $userId]);
            $success = "User account status updated successfully!";
        } catch (Exception $e) {
            $error = "Failed to update account status: " . $e->getMessage();
        }
    }
}

// Search & Pagination Setup
$search = trim($_GET['search'] ?? '');
$limit = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

try {
    if (!empty($search)) {
        // Count total
        $countStmt = $db->prepare("
            SELECT COUNT(*) AS total
            FROM patients p
            JOIN users u ON p.user_id = u.id
            WHERE p.first_name LIKE ? OR p.last_name LIKE ? OR p.phone LIKE ?
        ");
        $searchTerm = "%$search%";
        $countStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $totalCount = $countStmt->fetch()['total'] ?? 0;
        
        // Select results
        $stmt = $db->prepare("
            SELECT p.*, u.username, u.email, u.status, u.id AS user_id
            FROM patients p
            JOIN users u ON p.user_id = u.id
            WHERE p.first_name LIKE ? OR p.last_name LIKE ? OR p.phone LIKE ?
            ORDER BY p.first_name ASC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $patients = $stmt->fetchAll();
    } else {
        // Count total
        $totalCount = $db->query("SELECT COUNT(*) FROM patients")->fetchColumn();

        // Select results
        $patients = $db->query("
            SELECT p.*, u.username, u.email, u.status, u.id AS user_id
            FROM patients p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.first_name ASC
            LIMIT $limit OFFSET $offset
        ")->fetchAll();
    }
    $totalPages = ceil($totalCount / $limit);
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
                <h2 class="fw-bold mb-1 text-primary">Patient Accounts</h2>
                <p class="text-secondary mb-0">Review diagnostic directories, demographic records, and toggle user logins.</p>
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

        <!-- Search Bar -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form action="patients.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-9 col-sm-8">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-secondary border-end-0"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search by name or phone..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3 col-sm-4 d-grid">
                    <button type="submit" class="btn btn-primary text-white">Apply Filter</button>
                </div>
            </form>
        </div>

        <!-- Patients Data Table -->
        <div class="card border-0 shadow-sm p-4">
            <?php if (count($patients) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Gender / Age</th>
                                <th>Phone</th>
                                <th>Blood Group</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $p): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></div>
                                        <small class="text-muted">Username: <?php echo htmlspecialchars($p['username']); ?></small>
                                    </td>
                                    <td>
                                        <span class="text-capitalize text-dark"><?php echo htmlspecialchars($p['gender']); ?></span>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($p['dob']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['phone']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($p['blood_group']); ?></span></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($p['email']); ?></small></td>
                                    <td>
                                        <span class="badge <?php echo $p['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?> text-capitalize"><?php echo htmlspecialchars($p['status']); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <form action="patients.php" method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $p['user_id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $p['status']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            
                                            <?php if ($p['status'] === 'active'): ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Deactivate Account">
                                                    <i class="fas fa-user-slash me-1"></i> Block
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account">
                                                    <i class="fas fa-user-check me-1"></i> Activate
                                                </button>
                                            <?php endif; ?>
                                        </form>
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
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-users-slash fs-1 mb-3 text-secondary opacity-50"></i>
                    <p class="mb-0">No patient files found in database directories.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
