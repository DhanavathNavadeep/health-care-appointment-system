<?php
/**
 * Admin Reports Exporter Panel
 */
$pageTitle = "Reports Centre - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();

// Fetch clinics list
$clinics = $db->query("SELECT id, name FROM clinics ORDER BY name ASC")->fetchAll();

// Fetch doctors list
$doctors = $db->query("SELECT id, first_name, last_name FROM doctors ORDER BY first_name ASC")->fetchAll();
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">System Reports Exporter</h2>
                <p class="text-secondary mb-0">Generate clinical billing summaries, schedules, and analytics in PDF/Excel formats.</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- PDF Export Panel -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0 p-4 h-100 d-flex flex-column">
                    <h5 class="fw-bold mb-3 text-danger"><i class="fas fa-file-pdf me-2"></i>Export PDF Reports</h5>
                    <p class="text-secondary small flex-grow-1">Generate print-ready, professional PDF summaries of clinical bookings, payments, and prescription logs.</p>
                    
                    <form action="<?php echo SITE_URL; ?>/reports/export-pdf.php" method="GET" target="_blank" class="mt-3">
                        <div class="mb-3">
                            <label for="pdf_type" class="form-label">Report Category</label>
                            <select class="form-select" id="pdf_type" name="type" required>
                                <option value="appointments">System Appointment logs</option>
                                <option value="revenue">Gross Income Billing details</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="pdf_clinic" class="form-label">Filter Clinic Branch (Optional)</label>
                            <select class="form-select" id="pdf_clinic" name="clinic_id">
                                <option value="">All Branches...</option>
                                <?php foreach ($clinics as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-danger w-100"><i class="fas fa-file-export me-2"></i>Generate PDF Report</button>
                    </form>
                </div>
            </div>

            <!-- Excel Export Panel -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0 p-4 h-100 d-flex flex-column">
                    <h5 class="fw-bold mb-3 text-success"><i class="fas fa-file-excel me-2"></i>Export Excel Reports</h5>
                    <p class="text-secondary small flex-grow-1">Download raw data summaries, patient logs, and invoice details in Microsoft Excel spreadsheet formats.</p>
                    
                    <form action="<?php echo SITE_URL; ?>/reports/export-excel.php" method="GET" target="_blank" class="mt-3">
                        <div class="mb-3">
                            <label for="excel_type" class="form-label">Report Category</label>
                            <select class="form-select" id="excel_type" name="type" required>
                                <option value="appointments">System Appointment logs</option>
                                <option value="revenue">Gross Income Billing details</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="excel_doctor" class="form-label">Filter Clinic Doctor (Optional)</label>
                            <select class="form-select" id="excel_doctor" name="doctor_id">
                                <option value="">All Doctors...</option>
                                <?php foreach ($doctors as $d): ?>
                                    <option value="<?php echo $d['id']; ?>">Dr. <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100 text-white"><i class="fas fa-file-export me-2"></i>Generate Excel Sheet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
