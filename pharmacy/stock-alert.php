<?php
/**
 * Pharmacy Stock Alerts - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Stock Alerts - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check: Admin and Doctor can view alerts
if (!isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'doctor'])) {
    header("Location: " . SITE_URL . "/login.php");
    exit();
}

require_once __DIR__ . '/../database/connection.php';
$db = getDBConnection();
$error = '';
$alerts = [];

try {
    // Fetch all medicines
    $stmt = $db->query("SELECT * FROM medicines ORDER BY name ASC");
    $allMedicines = $stmt->fetchAll();
    
    // Filter in PHP for database-agnostic compatibility (MySQL / SQLite)
    $threeMonthsLimit = strtotime('+3 months');
    foreach ($allMedicines as $m) {
        $expiryTS = strtotime($m['expiry_date']);
        $isLowStock = $m['stock_qty'] < 50;
        $isExpiringSoon = $expiryTS <= $threeMonthsLimit;
        
        if ($isLowStock || $isExpiringSoon) {
            $m['low_stock'] = $isLowStock;
            $m['expiring_soon'] = $isExpiringSoon;
            $m['expired'] = $expiryTS <= time();
            $alerts[] = $m;
        }
    }
} catch (Exception $e) {
    $error = "Failed to fetch stock alerts: " . $e->getMessage();
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="mb-4">
            <h2 class="fw-bold mb-1 text-danger">Stock & Expiry Alerts</h2>
            <p class="text-secondary mb-0">System scans for items with stock below 50 units or expiring within 3 months.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0 py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="fas fa-bell text-danger me-2"></i>Active Alerts (<?php echo count($alerts); ?>)
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Medicine Name</th>
                            <th>Current Stock</th>
                            <th>Expiry Date</th>
                            <th>Supplier</th>
                            <th>Alert Category</th>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <th class="text-end pe-4">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alerts)): ?>
                            <tr>
                                <td colspan="<?php echo $_SESSION['role'] === 'admin' ? 6 : 5; ?>" class="text-center py-5 text-success">
                                    <i class="fas fa-check-circle fa-3x mb-3 d-block text-success"></i>
                                    All medicine stocks and expiry dates are in good health. No active alerts!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($alerts as $a): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-dark"><?php echo htmlspecialchars($a['name']); ?></td>
                                    <td>
                                        <span class="badge px-3 py-2 rounded-pill <?php echo $a['low_stock'] ? 'bg-danger text-white' : 'bg-light text-secondary'; ?>">
                                            <?php echo $a['stock_qty']; ?> Units
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge px-3 py-2 rounded <?php echo $a['expired'] ? 'bg-danger text-white' : ($a['expiring_soon'] ? 'bg-warning text-dark' : 'bg-light text-secondary'); ?>">
                                            <?php echo htmlspecialchars($a['expiry_date']); ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary"><?php echo htmlspecialchars($a['supplier_name'] ?: 'N/A'); ?></td>
                                    <td>
                                        <?php if ($a['low_stock']): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fas fa-boxes me-1"></i>Low Stock</span>
                                        <?php endif; ?>
                                        <?php if ($a['expired']): ?>
                                            <span class="badge bg-danger text-white px-2 py-1"><i class="fas fa-skull-crossbones me-1"></i>Expired</span>
                                        <?php elseif ($a['expiring_soon']): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="fas fa-hourglass-half me-1"></i>Expiring Soon</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <td class="text-end pe-4">
                                        <a href="<?php echo SITE_URL; ?>/pharmacy/inventory.php?search=<?php echo urlencode($a['name']); ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-plus me-1"></i>Restock
                                        </a>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
