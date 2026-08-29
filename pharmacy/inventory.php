<?php
/**
 * Pharmacy Inventory Management - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Pharmacy Inventory - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check: Admin, Doctor, and Receptionist can view inventory
if (!isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'doctor', 'receptionist'])) {
    header("Location: " . SITE_URL . "/login.php");
    exit();
}

require_once __DIR__ . '/../database/connection.php';
$db = getDBConnection();
$error = '';
$success = '';

// Handle Add/Edit Medicine Action (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'admin') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $action = $_POST['action'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $stockQty = intval($_POST['stock_qty'] ?? 0);
        $expiryDate = $_POST['expiry_date'] ?? '';
        $supplierName = trim($_POST['supplier_name'] ?? '');
        $price = floatval($_POST['price'] ?? 0.0);

        if (empty($name) || empty($expiryDate) || $price <= 0) {
            $error = "Medicine name, expiry date, and valid price are required.";
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $db->prepare("INSERT INTO medicines (name, stock_qty, expiry_date, supplier_name, price) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $stockQty, $expiryDate, $supplierName, $price]);
                    $success = "Medicine successfully added to inventory.";
                } elseif ($action === 'edit') {
                    $id = intval($_POST['id'] ?? 0);
                    $stmt = $db->prepare("UPDATE medicines SET name = ?, stock_qty = ?, expiry_date = ?, supplier_name = ?, price = ? WHERE id = ?");
                    $stmt->execute([$name, $stockQty, $expiryDate, $supplierName, $price, $id]);
                    $success = "Medicine details successfully updated.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all medicines with optional search
$search = trim($_GET['search'] ?? '');
$medicines = [];
try {
    if (!empty($search)) {
        $stmt = $db->prepare("SELECT * FROM medicines WHERE name LIKE ? OR supplier_name LIKE ? ORDER BY name ASC");
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $db->query("SELECT * FROM medicines ORDER BY name ASC");
    }
    $medicines = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Failed to load inventory: " . $e->getMessage();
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
                <h2 class="fw-bold mb-1 text-primary">Pharmacy Inventory</h2>
                <p class="text-secondary mb-0 font-monospace">Powered by Deep Technologies</p>
            </div>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#medicineModal" onclick="openAddModal()">
                    <i class="fas fa-plus me-2"></i>Add Medicine
                </button>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="card border-0 shadow-sm p-3 mb-4">
            <form method="GET" class="row g-2">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search medicines by name or supplier..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                </div>
            </form>
        </div>

        <!-- Inventory List -->
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Medicine Name</th>
                            <th>Stock Qty</th>
                            <th>Expiry Date</th>
                            <th>Supplier</th>
                            <th>Unit Price</th>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <th class="text-end pe-4">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($medicines)): ?>
                            <tr>
                                <td colspan="<?php echo $_SESSION['role'] === 'admin' ? 6 : 5; ?>" class="text-center py-5 text-muted">
                                    <i class="fas fa-prescription-bottle-medical fa-3x mb-3 d-block"></i>
                                    No medicines found in the inventory.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($medicines as $m): 
                                $expiryTS = strtotime($m['expiry_date']);
                                $threeMonthsFromNow = strtotime('+3 months');
                                $isExpiring = $expiryTS <= $threeMonthsFromNow;
                                $isExpired = $expiryTS <= time();
                                
                                $qtyClass = $m['stock_qty'] < 50 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle';
                                $expiryClass = $isExpired ? 'bg-danger text-white' : ($isExpiring ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-secondary');
                            ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-dark"><?php echo htmlspecialchars($m['name']); ?></td>
                                    <td>
                                        <span class="badge px-3 py-2 rounded-pill <?php echo $qtyClass; ?>">
                                            <?php echo $m['stock_qty']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge px-3 py-2 rounded <?php echo $expiryClass; ?>">
                                            <?php echo htmlspecialchars($m['expiry_date']); ?>
                                            <?php if ($isExpired): ?> (Expired) <?php elseif ($isExpiring): ?> (Expiring Soon) <?php endif; ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary"><?php echo htmlspecialchars($m['supplier_name'] ?: 'N/A'); ?></td>
                                    <td class="fw-bold">$<?php echo number_format($m['price'], 2); ?></td>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <td class="text-end pe-4">
                                        <button class="btn btn-sm btn-outline-secondary me-1" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($m)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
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

<?php if ($_SESSION['role'] === 'admin'): ?>
<!-- Medicine Add/Edit Modal -->
<div class="modal fade" id="medicineModal" tabindex="-1" aria-labelledby="medicineModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="medicineModalLabel"><i class="fas fa-prescription-bottle-medical me-2"></i>Add Medicine</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="action" id="modal-action" value="add">
                    <input type="hidden" name="id" id="medicine-id" value="">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Medicine Name *</label>
                        <input type="text" name="name" id="medicine-name" class="form-control" placeholder="e.g. Paracetamol 500mg" required>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Stock Quantity</label>
                            <input type="number" name="stock_qty" id="medicine-stock" class="form-control" min="0" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Unit Price ($) *</label>
                            <input type="number" name="price" id="medicine-price" class="form-control" step="0.01" min="0.01" placeholder="e.g. 5.99" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Expiry Date *</label>
                        <input type="date" name="expiry_date" id="medicine-expiry" class="form-control" required>
                    </div>
                    
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Supplier Name</label>
                        <input type="text" name="supplier_name" id="medicine-supplier" class="form-control" placeholder="e.g. BioPharma Labs">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 p-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="modal-submit-btn">Add Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('medicineModalLabel').innerHTML = '<i class="fas fa-prescription-bottle-medical me-2"></i>Add Medicine';
    document.getElementById('modal-action').value = 'add';
    document.getElementById('medicine-id').value = '';
    document.getElementById('medicine-name').value = '';
    document.getElementById('medicine-stock').value = '0';
    document.getElementById('medicine-price').value = '';
    document.getElementById('medicine-expiry').value = '';
    document.getElementById('medicine-supplier').value = '';
    document.getElementById('modal-submit-btn').textContent = 'Add Stock';
}

function openEditModal(med) {
    document.getElementById('medicineModalLabel').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Medicine';
    document.getElementById('modal-action').value = 'edit';
    document.getElementById('medicine-id').value = med.id;
    document.getElementById('medicine-name').value = med.name;
    document.getElementById('medicine-stock').value = med.stock_qty;
    document.getElementById('medicine-price').value = med.price;
    document.getElementById('medicine-expiry').value = med.expiry_date;
    document.getElementById('medicine-supplier').value = med.supplier_name;
    document.getElementById('modal-submit-btn').textContent = 'Save Changes';
    
    // Show modal programmatically
    var modal = new bootstrap.Modal(document.getElementById('medicineModal'));
    modal.show();
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
