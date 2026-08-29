<?php
/**
 * Excel Bulk Import Center - Deep Technologies Healthcare Solutions
 */
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Access Check
requireRole('admin');

$db = getDBConnection();
$error = '';
$success = '';
$importResults = null;

// Helper to sanitize cell values safely
function getCellValue($sheet, $row, $col) {
    $val = $sheet->getCell([$col, $row])->getValue();
    return $val !== null ? trim((string)$val) : '';
}

// 1. DYNAMIC TEMPLATE EXPORTER
if (isset($_GET['action']) && $_GET['action'] === 'template' && isset($_GET['type'])) {
    $type = $_GET['type'];
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $filename = '';
    
    if ($type === 'hospitals') {
        $filename = 'hospitals_template.xlsx';
        $headers = ['Name', 'Code', 'Address', 'Colony', 'Area', 'Village_Town_City', 'Mandal', 'District', 'State', 'Pincode', 'Phone', 'Email', 'Website', 'Departments'];
        $sample = ['Apollo Hospital', 'APOLLO-HYD-01', 'Film Nagar, Jubilee Hills', 'Jubilee Hills', 'Madhapur', 'Hyderabad', 'Serilingampally', 'Rangareddy', 'Telangana', '500033', '555-4040', 'apollo@hospital.com', 'https://apollo.com', 'Cardiology,Neurology,Orthopedics'];
    } elseif ($type === 'doctors') {
        $filename = 'doctors_template.xlsx';
        $headers = ['Username', 'Email', 'Password', 'First_Name', 'Last_Name', 'Phone', 'Specialization', 'Experience_Years', 'Bio', 'Qualification', 'Registration_Number', 'Consultation_Fee', 'Hospital_Code', 'Colony', 'Area', 'Village_Town_City', 'Mandal', 'District', 'State', 'Pincode'];
        $sample = ['dr_charles', 'charles@deeptech.com', 'doctor123', 'Charles', 'Xavier', '555-5050', 'Neurology', '20', 'Senior consultant in neurosurgery', 'MBBS, MD (Neurology)', 'TS-MED-9988', '500.00', 'DEEP-HOSP-01', 'Mind Colony', 'Tech Area', 'Hyderabad', 'Serilingampally', 'Rangareddy', 'Telangana', '500081'];
    } elseif ($type === 'patients') {
        $filename = 'patients_template.xlsx';
        $headers = ['Username', 'Email', 'Password', 'First_Name', 'Last_Name', 'Phone', 'Alt_Phone', 'Emergency_Contact', 'Date_of_Birth_YYYY_MM_DD', 'Gender_male_female_other', 'Blood_Group', 'Address', 'Colony', 'Area', 'Village_Town_City', 'Mandal', 'District', 'State', 'Pincode'];
        $sample = ['logan_wolverine', 'logan@xmen.com', 'patient123', 'Logan', 'Howlett', '555-7070', '555-7071', 'Professor X', '1950-01-01', 'male', 'O-', 'Xavier School, Westchester', 'North Colony', 'Jubilee Area', 'Hyderabad', 'Serilingampally', 'Rangareddy', 'Telangana', '500081'];
    } else {
        die("Invalid template type.");
    }
    
    // Write headers
    foreach ($headers as $colIndex => $header) {
        $sheet->setCellValue([$colIndex + 1, 1], $header);
        $sheet->getStyle([$colIndex + 1, 1])->getFont()->setBold(true);
    }
    // Write sample row
    foreach ($sample as $colIndex => $val) {
        $sheet->setCellValue([$colIndex + 1, 2], $val);
    }
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

// 2. PARSING & IMPORT POST HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF verification failed.";
    } else {
        $importType = $_POST['import_type'] ?? '';
        $file = $_FILES['excel_file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "File upload failed. Please try again.";
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($ext !== 'xlsx') {
                $error = "Only Excel files (.xlsx) are supported.";
            } else {
                try {
                    $spreadsheet = IOFactory::load($file['tmp_name']);
                    $sheet = $spreadsheet->getActiveSheet();
                    $highestRow = $sheet->getHighestRow();
                    $highestColumn = $sheet->getHighestColumn();
                    $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
                    
                    $successCount = 0;
                    $errorDetails = [];
                    
                    $db->beginTransaction();
                    
                    if ($importType === 'hospitals') {
                        // HOSPITAL BULK IMPORT
                        for ($row = 2; $row <= $highestRow; $row++) {
                            $name = getCellValue($sheet, $row, 1);
                            $code = getCellValue($sheet, $row, 2);
                            $address = getCellValue($sheet, $row, 3);
                            $colony = getCellValue($sheet, $row, 4);
                            $area = getCellValue($sheet, $row, 5);
                            $city = getCellValue($sheet, $row, 6);
                            $mandal = getCellValue($sheet, $row, 7);
                            $district = getCellValue($sheet, $row, 8);
                            $state = getCellValue($sheet, $row, 9);
                            $pincode = getCellValue($sheet, $row, 10);
                            $phone = getCellValue($sheet, $row, 11);
                            $email = getCellValue($sheet, $row, 12);
                            $website = getCellValue($sheet, $row, 13);
                            $departments = getCellValue($sheet, $row, 14);
                            
                            $rowErrors = [];
                            if (empty($name)) $rowErrors[] = "Hospital Name is required.";
                            if (empty($code)) $rowErrors[] = "Hospital Code is required.";
                            if (empty($address)) $rowErrors[] = "Address is required.";
                            if (empty($phone)) $rowErrors[] = "Phone is required.";
                            if (empty($email)) {
                                $rowErrors[] = "Email is required.";
                            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $rowErrors[] = "Invalid email format.";
                            }
                            
                            // Check existing hospital code
                            if (!empty($code)) {
                                $stmt = $db->prepare("SELECT id FROM hospitals WHERE code = ?");
                                $stmt->execute([$code]);
                                if ($stmt->fetch()) {
                                    $rowErrors[] = "Hospital code already exists.";
                                }
                            }
                            
                            if (count($rowErrors) > 0) {
                                $errorDetails[] = ['row' => $row, 'identity' => $name ?: 'Row ' . $row, 'messages' => $rowErrors];
                            } else {
                                $stmt = $db->prepare("
                                    INSERT INTO hospitals (name, code, address, colony, area, village_town_city, mandal, district, state, pincode, phone, email, website, departments, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')
                                ");
                                $stmt->execute([$name, $code, $address, $colony, $area, $city, $mandal, $district, $state, $pincode, $phone, $email, $website, $departments]);
                                $successCount++;
                            }
                        }
                    } elseif ($importType === 'doctors') {
                        // DOCTOR BULK IMPORT
                        for ($row = 2; $row <= $highestRow; $row++) {
                            $username = getCellValue($sheet, $row, 1);
                            $email = getCellValue($sheet, $row, 2);
                            $password = getCellValue($sheet, $row, 3);
                            $firstName = getCellValue($sheet, $row, 4);
                            $lastName = getCellValue($sheet, $row, 5);
                            $phone = getCellValue($sheet, $row, 6);
                            $specialization = getCellValue($sheet, $row, 7);
                            $experience = intval(getCellValue($sheet, $row, 8));
                            $bio = getCellValue($sheet, $row, 9);
                            $qualification = getCellValue($sheet, $row, 10);
                            $regNumber = getCellValue($sheet, $row, 11);
                            $fee = floatval(getCellValue($sheet, $row, 12));
                            $hospCode = getCellValue($sheet, $row, 13);
                            
                            $colony = getCellValue($sheet, $row, 14);
                            $area = getCellValue($sheet, $row, 15);
                            $city = getCellValue($sheet, $row, 16);
                            $mandal = getCellValue($sheet, $row, 17);
                            $district = getCellValue($sheet, $row, 18);
                            $state = getCellValue($sheet, $row, 19);
                            $pincode = getCellValue($sheet, $row, 20);
                            
                            $rowErrors = [];
                            if (empty($username)) $rowErrors[] = "Username is required.";
                            if (empty($firstName) || empty($lastName)) $rowErrors[] = "First and Last Names are required.";
                            if (empty($specialization)) $rowErrors[] = "Specialization is required.";
                            if (empty($qualification)) $rowErrors[] = "Qualification is required.";
                            if (empty($regNumber)) $rowErrors[] = "Registration number is required.";
                            if (empty($phone)) $rowErrors[] = "Phone is required.";
                            if (empty($password)) $rowErrors[] = "Password is required.";
                            
                            if (empty($email)) {
                                $rowErrors[] = "Email is required.";
                            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $rowErrors[] = "Invalid email format.";
                            }
                            
                            // Check existing username/email
                            if (!empty($username)) {
                                $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
                                $stmt->execute([$username]);
                                if ($stmt->fetch()) $rowErrors[] = "Username already taken.";
                            }
                            if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                                $stmt->execute([$email]);
                                if ($stmt->fetch()) $rowErrors[] = "Email already registered.";
                            }
                            
                            // Check matching hospital code
                            $hospId = null;
                            if (!empty($hospCode)) {
                                $stmt = $db->prepare("SELECT id FROM hospitals WHERE code = ?");
                                $stmt->execute([$hospCode]);
                                $hosp = $stmt->fetch();
                                if ($hosp) {
                                    $hospId = $hosp['id'];
                                } else {
                                    $rowErrors[] = "Hospital code '{$hospCode}' not found.";
                                }
                            } else {
                                $rowErrors[] = "Hospital code is required.";
                            }
                            
                            if (count($rowErrors) > 0) {
                                $errorDetails[] = ['row' => $row, 'identity' => $username ?: 'Row ' . $row, 'messages' => $rowErrors];
                            } else {
                                // Insert User
                                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                                $stmt = $db->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, 'doctor', 'active')");
                                $stmt->execute([$username, $email, $hashedPassword]);
                                $newUserId = $db->lastInsertId();
                                
                                // Insert Doctor
                                $stmt = $db->prepare("
                                    INSERT INTO doctors (user_id, clinic_id, first_name, last_name, phone, specialization, experience_years, bio, qualification, registration_number, consultation_fee, hospital_id, status)
                                    VALUES (?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')
                                ");
                                $stmt->execute([$newUserId, $firstName, $lastName, $phone, $specialization, $experience, $bio, $qualification, $regNumber, $fee, $hospId]);
                                $newDocId = $db->lastInsertId();
                                
                                // Insert Location
                                $stmt = $db->prepare("
                                    INSERT INTO doctor_locations (doctor_id, colony, area, village_town_city, mandal, district, state, pincode)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([$newDocId, $colony, $area, $city, $mandal, $district, $state, $pincode]);
                                
                                $successCount++;
                            }
                        }
                    } elseif ($importType === 'patients') {
                        // PATIENT BULK IMPORT
                        for ($row = 2; $row <= $highestRow; $row++) {
                            $username = getCellValue($sheet, $row, 1);
                            $email = getCellValue($sheet, $row, 2);
                            $password = getCellValue($sheet, $row, 3);
                            $firstName = getCellValue($sheet, $row, 4);
                            $lastName = getCellValue($sheet, $row, 5);
                            $phone = getCellValue($sheet, $row, 6);
                            $altPhone = getCellValue($sheet, $row, 7);
                            $emergency = getCellValue($sheet, $row, 8);
                            $dob = getCellValue($sheet, $row, 9);
                            $gender = strtolower(getCellValue($sheet, $row, 10));
                            $blood = getCellValue($sheet, $row, 11);
                            $address = getCellValue($sheet, $row, 12);
                            
                            $colony = getCellValue($sheet, $row, 13);
                            $area = getCellValue($sheet, $row, 14);
                            $city = getCellValue($sheet, $row, 15);
                            $mandal = getCellValue($sheet, $row, 16);
                            $district = getCellValue($sheet, $row, 17);
                            $state = getCellValue($sheet, $row, 18);
                            $pincode = getCellValue($sheet, $row, 19);
                            
                            $rowErrors = [];
                            if (empty($username)) $rowErrors[] = "Username is required.";
                            if (empty($firstName) || empty($lastName)) $rowErrors[] = "First and Last Names are required.";
                            if (empty($phone)) $rowErrors[] = "Phone is required.";
                            if (empty($dob) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) $rowErrors[] = "Date of Birth must be in YYYY-MM-DD format.";
                            if (!in_array($gender, ['male', 'female', 'other'])) $rowErrors[] = "Gender must be male, female, or other.";
                            if (empty($blood)) $rowErrors[] = "Blood group is required.";
                            if (empty($address)) $rowErrors[] = "Address is required.";
                            if (empty($password)) $rowErrors[] = "Password is required.";
                            
                            if (empty($email)) {
                                $rowErrors[] = "Email is required.";
                            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $rowErrors[] = "Invalid email format.";
                            }
                            
                            // Check duplicates
                            if (!empty($username)) {
                                $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
                                $stmt->execute([$username]);
                                if ($stmt->fetch()) $rowErrors[] = "Username already taken.";
                            }
                            if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                                $stmt->execute([$email]);
                                if ($stmt->fetch()) $rowErrors[] = "Email already registered.";
                            }
                            
                            if (count($rowErrors) > 0) {
                                $errorDetails[] = ['row' => $row, 'identity' => $username ?: 'Row ' . $row, 'messages' => $rowErrors];
                            } else {
                                // Insert User
                                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                                $stmt = $db->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, 'patient', 'active')");
                                $stmt->execute([$username, $email, $hashedPassword]);
                                $newUserId = $db->lastInsertId();
                                
                                // Insert Patient
                                $stmt = $db->prepare("
                                    INSERT INTO patients (user_id, first_name, last_name, phone, alt_phone, dob, gender, address, blood_group, emergency_contact)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([$newUserId, $firstName, $lastName, $phone, $altPhone, $dob, $gender, $address, $blood, $emergency]);
                                $newPatientId = $db->lastInsertId();
                                
                                // Insert Location
                                $stmt = $db->prepare("
                                    INSERT INTO patient_locations (patient_id, colony, area, village_town_city, mandal, district, state, pincode)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([$newPatientId, $colony, $area, $city, $mandal, $district, $state, $pincode]);
                                
                                $successCount++;
                            }
                        }
                    }
                    
                    $db->commit();
                    
                    // Save Log in excel_import_logs table
                    $errorsCount = count($errorDetails);
                    $jsonErrors = $errorsCount > 0 ? json_encode($errorDetails) : null;
                    
                    $stmt = $db->prepare("INSERT INTO excel_import_logs (filename, import_type, imported_by, records_count, errors_count, error_details) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$file['name'], $importType, $_SESSION['user_id'], $successCount, $errorsCount, $jsonErrors]);
                    
                    logAudit($_SESSION['user_id'], 'excel_import', "Imported {$importType} from {$file['name']}. Success: {$successCount}, Errors: {$errorsCount}");
                    
                    $importResults = [
                        'filename' => $file['name'],
                        'type' => $importType,
                        'success' => $successCount,
                        'failed' => $errorsCount,
                        'errors' => $errorDetails
                    ];
                    
                    $success = "Excel upload completed! Successfully imported {$successCount} records. Failed: {$errorsCount}.";
                } catch (Exception $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $error = "Failed to load/parse spreadsheet: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch Import History Logs
try {
    $historyLogs = $db->query("
        SELECT l.*, u.username 
        FROM excel_import_logs l
        JOIN users u ON l.imported_by = u.id
        ORDER BY l.created_at DESC
        LIMIT 10
    ")->fetchAll();
} catch (Exception $e) {
    $historyLogs = [];
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Excel Bulk Operations</h2>
                <p class="text-secondary mb-0">Upload Excel templates to import thousands of records, or download sample sheets.</p>
            </div>
            <div class="dropdown">
                <button class="btn btn-success text-white px-4 dropdown-toggle" type="button" id="exportMenu" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-file-export me-2"></i>Export to Excel
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="exportMenu">
                    <li><a class="dropdown-item" href="excel-export.php?type=patients"><i class="fas fa-user-injured text-primary me-2"></i>Export Patients</a></li>
                    <li><a class="dropdown-item" href="excel-export.php?type=doctors"><i class="fas fa-user-md text-primary me-2"></i>Export Doctors</a></li>
                    <li><a class="dropdown-item" href="excel-export.php?type=hospitals"><i class="fas fa-hospital text-primary me-2"></i>Export Hospitals</a></li>
                </ul>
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

        <div class="row g-4 mb-4">
            <!-- 1. Drag & Drop Upload Panel -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-cloud-upload-alt me-2"></i>Bulk Import Center</h5>
                    
                    <form action="excel-import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-secondary">Select Import Data Type</label>
                            <select class="form-select border-primary" name="import_type" required>
                                <option value="patients">Patients List (.xlsx)</option>
                                <option value="doctors">Doctors Registry (.xlsx)</option>
                                <option value="hospitals">Hospital Directory (.xlsx)</option>
                            </select>
                        </div>
                        
                        <!-- Drag and Drop Dropzone -->
                        <div class="mb-4">
                            <div id="dropzone" class="border border-2 border-dashed border-primary rounded p-5 text-center bg-light" style="cursor: pointer;">
                                <i class="fas fa-file-excel text-success display-4 mb-3"></i>
                                <h6 class="fw-bold">Drag and Drop your Excel file here</h6>
                                <p class="text-muted small">Supports only standard .xlsx spreadsheet formats.</p>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="$('#excel_file').click()">Browse Files</button>
                                <input type="file" name="excel_file" id="excel_file" class="d-none" accept=".xlsx" required onchange="displaySelectedFilename()">
                            </div>
                            <div id="selected-filename" class="text-success small fw-semibold text-center mt-2 d-none"></div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary text-white btn-lg"><i class="fas fa-upload me-2"></i>Execute Bulk Upload</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 2. Sample Template Downloads Panel -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-file-download me-2"></i>Sample Templates</h5>
                    <p class="text-muted small">Download sample spreadsheet files pre-configured with headers and data types to prevent upload issues.</p>
                    
                    <div class="d-flex flex-column gap-3 mt-2">
                        <a href="excel-import.php?action=template&type=patients" class="btn btn-outline-primary text-start py-3"><i class="fas fa-users text-primary me-2"></i>Download Patients Sample Template</a>
                        <a href="excel-import.php?action=template&type=doctors" class="btn btn-outline-primary text-start py-3"><i class="fas fa-user-md text-primary me-2"></i>Download Doctors Sample Template</a>
                        <a href="excel-import.php?action=template&type=hospitals" class="btn btn-outline-primary text-start py-3"><i class="fas fa-clinic-medical text-primary me-2"></i>Download Hospitals Sample Template</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Interactive Error Reports Panel -->
        <?php if ($importResults !== null && $importResults['failed'] > 0): ?>
            <div class="card border-0 shadow-sm p-4 mb-4 border-start border-4 border-danger">
                <h5 class="fw-bold mb-3 text-danger"><i class="fas fa-bug me-2"></i>Bulk Upload Error Validation Report</h5>
                <p class="text-muted small mb-3">The following rows failed database integrity checks. Other valid rows were successfully imported.</p>
                <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Sheet Row</th>
                                <th>Record Identity</th>
                                <th>Errors Found</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($importResults['errors'] as $err): ?>
                                <tr>
                                    <td><span class="badge bg-danger text-white">Row <?php echo $err['row']; ?></span></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($err['identity']); ?></td>
                                    <td>
                                        <ul class="text-danger small mb-0 ps-3">
                                            <?php foreach ($err['messages'] as $msg): ?>
                                                <li><?php echo htmlspecialchars($msg); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- 4. Bulk Import History Logs -->
        <div class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-history me-2"></i>Upload History Logs</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Import File</th>
                            <th>Data Type</th>
                            <th>Admin Operator</th>
                            <th>Successful Rows</th>
                            <th>Failed Rows</th>
                            <th>Imported At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($historyLogs)): ?>
                            <tr>
                                <td colspan="6" class="text-muted text-center py-3">No bulk upload actions recorded.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($historyLogs as $log): ?>
                                <tr>
                                    <td><i class="fas fa-file-excel text-success me-2"></i><strong><?php echo htmlspecialchars($log['filename']); ?></strong></td>
                                    <td class="text-capitalize"><span class="badge bg-secondary-subtle text-dark"><?php echo htmlspecialchars($log['import_type']); ?></span></td>
                                    <td><?php echo htmlspecialchars($log['username']); ?></td>
                                    <td class="text-success fw-bold">+<?php echo $log['records_count']; ?></td>
                                    <td class="text-danger fw-bold"><?php echo $log['errors_count']; ?></td>
                                    <td><?php echo $log['created_at']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // Selected filename indicator
    function displaySelectedFilename() {
        var file = $('#excel_file')[0].files[0];
        if (file) {
            $('#selected-filename').text('Selected file: ' + file.name).removeClass('d-none');
        }
    }

    // HTML5 Drag and Drop Handlers
    $(document).ready(function() {
        var dropzone = document.getElementById('dropzone');

        dropzone.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropzone.classList.remove('bg-light');
            dropzone.classList.add('bg-secondary-subtle');
        });

        dropzone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            dropzone.classList.remove('bg-secondary-subtle');
            dropzone.classList.add('bg-light');
        });

        dropzone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropzone.classList.remove('bg-secondary-subtle');
            dropzone.classList.add('bg-light');

            var files = e.dataTransfer.files;
            if (files.length > 0) {
                document.getElementById('excel_file').files = files;
                displaySelectedFilename();
            }
        });
    });
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
