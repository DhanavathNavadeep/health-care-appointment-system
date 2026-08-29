<?php
/**
 * Patient Registration - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Patient Registration - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('receptionist');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "Security token mismatch.";
    } else {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? 'male';
        $blood_group = $_POST['blood_group'] ?? 'O+';
        $address = trim($_POST['address'] ?? '');
        
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? 'patient123'; // Default fallback password

        if (empty($first_name) || empty($last_name) || empty($phone) || empty($username) || empty($email)) {
            $error = "All fields marked with an asterisk are required.";
        } else {
            try {
                $db->beginTransaction();

                // 1. Insert into users
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, 'patient', 'active')");
                $stmt->execute([$username, $email, $hashed_password]);
                $userId = $db->lastInsertId();

                // 2. Insert into patients
                $stmt = $db->prepare("INSERT INTO patients (user_id, first_name, last_name, phone, dob, gender, address, blood_group) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $first_name, $last_name, $phone, $dob, $gender, $address, $blood_group]);

                $db->commit();
                logAudit($_SESSION['user_id'], 'register_patient_reception', "Registered Patient: {$first_name} {$last_name} | User ID: {$userId}");

                $success = "Patient account created successfully! Username: <strong>{$username}</strong>";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <h2 class="fw-bold mb-1 text-primary"><i class="fas fa-user-plus me-2"></i>Patient Registration</h2>
        <p class="text-secondary mb-4">Register new patient profiles and record diagnostic baselines.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2"><small><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></small></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2"><small><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></small></div>
        <?php endif; ?>

        <div class="card p-4 shadow-sm border-0 max-width-800">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <h5 class="fw-bold text-primary mb-3">Demographic Details</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small">First Name *</label>
                        <input type="text" name="first_name" class="form-control" placeholder="John" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" placeholder="Doe" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Contact Mobile *</label>
                        <input type="text" name="phone" class="form-control" placeholder="555-1111" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Date of Birth *</label>
                        <input type="date" name="dob" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Gender *</label>
                        <select name="gender" class="form-select">
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Blood Group *</label>
                        <select name="blood_group" class="form-select">
                            <option value="O+">O+</option>
                            <option value="A+">A+</option>
                            <option value="B+">B+</option>
                            <option value="AB+">AB+</option>
                            <option value="O-">O-</option>
                            <option value="A-">A-</option>
                            <option value="B-">B-</option>
                            <option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small">Address *</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Street Address" required></textarea>
                    </div>
                </div>

                <h5 class="fw-bold text-primary mb-3">Portal Credentials</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label small">Portal Username *</label>
                        <input type="text" name="username" class="form-control" placeholder="johndoe_opd" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Portal Email *</label>
                        <input type="email" name="email" class="form-control" placeholder="john@deeptech.com" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Temporary Password (Default)</label>
                        <input type="password" name="password" class="form-control" value="patient123">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary text-white w-100 py-2"><i class="fas fa-save me-1"></i>Save Patient Profile</button>
            </form>
        </div>
    </div>
    <?php include_once __DIR__ . '/../includes/footer.php'; ?>
</div>
</body>
</html>
