<?php
/**
 * Patient Profile Modification Page - Deep Technologies Healthcare Solutions
 */
$pageTitle = "My Profile - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('patient');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Fetch Patient Info
try {
    $stmt = $db->prepare("
        SELECT p.*, u.email, pl.colony, pl.area, pl.village_town_city, pl.mandal, pl.district, pl.state, pl.pincode
        FROM patients p 
        JOIN users u ON p.user_id = u.id 
        LEFT JOIN patient_locations pl ON pl.patient_id = p.id
        WHERE p.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        die("Patient profile not found.");
    }
} catch (Exception $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $altPhone = trim($_POST['alt_phone'] ?? '');
        $emergencyContact = trim($_POST['emergency_contact'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $bloodGroup = $_POST['blood_group'] ?? '';
        $email = trim($_POST['email'] ?? '');
        
        $colony = trim($_POST['colony'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $villageTownCity = trim($_POST['village_town_city'] ?? '');
        $mandal = trim($_POST['mandal'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        
        $profilePicPath = $patient['profile_pic'];

        if (empty($firstName) || empty($lastName) || empty($phone) || empty($dob) || empty($gender) || empty($bloodGroup) || empty($email) || empty($address)) {
            $error = "All fields except geodata location are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            // Handle Profile Image Upload
            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
                $fileName = $_FILES['profile_pic']['name'];
                $fileSize = $_FILES['profile_pic']['size'];
                
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                
                if (!in_array($fileExtension, $allowedExtensions)) {
                    $error = "Only JPG, JPEG, and PNG images are allowed.";
                } elseif ($fileSize > 2 * 1024 * 1024) {
                    $error = "Profile picture size must be less than 2MB.";
                } else {
                    $mimeType = '';
                    if (function_exists('mime_content_type')) {
                        $mimeType = mime_content_type($fileTmpPath);
                    } else {
                        $imgInfo = getimagesize($fileTmpPath);
                        $mimeType = $imgInfo['mime'] ?? '';
                    }
                    
                    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                    if (!in_array($mimeType, $allowedMimeTypes)) {
                        $error = "The uploaded file is not a valid image.";
                    } else {
                        $uploadDir = __DIR__ . '/../uploads/';
                        $newFileName = 'patient_' . $_SESSION['user_id'] . '_' . time() . '.' . $fileExtension;
                        $destPath = $uploadDir . $newFileName;
                        
                        if (move_uploaded_file($fileTmpPath, $destPath)) {
                            if (!empty($patient['profile_pic']) && file_exists(__DIR__ . '/../' . $patient['profile_pic'])) {
                                @unlink(__DIR__ . '/../' . $patient['profile_pic']);
                            }
                            $profilePicPath = 'uploads/' . $newFileName;
                        } else {
                            $error = "Failed to store uploaded profile image.";
                        }
                    }
                }
            }
            
            if (empty($error)) {
                try {
                    $db->beginTransaction();
                    
                    // 1. Update users table email
                    $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
                    $stmt->execute([$email, $_SESSION['user_id']]);
                    $_SESSION['email'] = $email;

                    // 2. Update patients table
                    $stmt = $db->prepare("
                        UPDATE patients 
                        SET first_name = ?, last_name = ?, phone = ?, alt_phone = ?, dob = ?, gender = ?, address = ?, blood_group = ?, emergency_contact = ?, profile_pic = ?
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$firstName, $lastName, $phone, $altPhone, $dob, $gender, $address, $bloodGroup, $emergencyContact, $profilePicPath, $_SESSION['user_id']]);

                    // 3. Update patient_locations table
                    $stmt = $db->prepare("SELECT id FROM patient_locations WHERE patient_id = ?");
                    $stmt->execute([$patient['id']]);
                    if ($stmt->fetch()) {
                        $stmt = $db->prepare("
                            UPDATE patient_locations 
                            SET colony = ?, area = ?, village_town_city = ?, mandal = ?, district = ?, state = ?, pincode = ?
                            WHERE patient_id = ?
                        ");
                        $stmt->execute([$colony, $area, $villageTownCity, $mandal, $district, $state, $pincode, $patient['id']]);
                    } else {
                        $stmt = $db->prepare("
                            INSERT INTO patient_locations (patient_id, colony, area, village_town_city, mandal, district, state, pincode)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$patient['id'], $colony, $area, $villageTownCity, $mandal, $district, $state, $pincode]);
                    }

                    $db->commit();
                    logAudit($_SESSION['user_id'], 'update_profile', 'Updated patient profile and geodata');
                    $success = "Profile details updated successfully!";
                    
                    // Reload patient data
                    $stmt = $db->prepare("
                        SELECT p.*, u.email, pl.colony, pl.area, pl.village_town_city, pl.mandal, pl.district, pl.state, pl.pincode
                        FROM patients p 
                        JOIN users u ON p.user_id = u.id 
                        LEFT JOIN patient_locations pl ON pl.patient_id = p.id
                        WHERE p.user_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $patient = $stmt->fetch();
                    
                } catch (Exception $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $error = "Failed to update profile: " . $e->getMessage();
                }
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
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Manage Profile</h2>
                <p class="text-secondary mb-0">Modify demographic details, emergency contacts, and residential locations.</p>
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

        <div class="card border-0 shadow-sm p-4 p-md-5">
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-id-card me-2"></i>Personal Details</h5>
                
                <!-- Profile Image Row -->
                <div class="row align-items-center mb-4">
                    <div class="col-auto">
                        <div class="profile-pic-container bg-light border d-flex align-items-center justify-content-center rounded-circle" style="width: 100px; height: 100px; overflow: hidden;">
                            <?php if (!empty($patient['profile_pic']) && file_exists(__DIR__ . '/../' . $patient['profile_pic'])): ?>
                                <img src="<?php echo SITE_URL . '/' . htmlspecialchars($patient['profile_pic']); ?>" alt="Profile Picture" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-user-circle text-secondary fs-1" style="font-size: 100px;"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col">
                        <label for="profile_pic" class="form-label fw-semibold text-primary">Upload Profile Image</label>
                        <input type="file" class="form-control" id="profile_pic" name="profile_pic" accept=".jpg,.jpeg,.png">
                        <div class="form-text small text-secondary">JPEG or PNG, maximum 2MB.</div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($patient['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($patient['last_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($patient['email'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Mobile Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($patient['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="alt_phone" class="form-label">Alternate Mobile Number</label>
                        <input type="tel" class="form-control" id="alt_phone" name="alt_phone" value="<?php echo htmlspecialchars($patient['alt_phone'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="emergency_contact" class="form-label">Emergency Contact Name/Relation</label>
                        <input type="text" class="form-control" id="emergency_contact" name="emergency_contact" value="<?php echo htmlspecialchars($patient['emergency_contact'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="dob" class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" id="dob" name="dob" value="<?php echo htmlspecialchars($patient['dob'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="gender" class="form-label">Gender</label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="male" <?php echo ($patient['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($patient['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($patient['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="blood_group" class="form-label">Blood Group</label>
                        <select class="form-select" id="blood_group" name="blood_group" required>
                            <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg): ?>
                                <option value="<?php echo $bg; ?>" <?php echo ($patient['blood_group'] ?? '') === $bg ? 'selected' : ''; ?>><?php echo $bg; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-map-marked-alt me-2"></i>Residential Location & Address</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="colony" class="form-label">Colony</label>
                        <input type="text" class="form-control" id="colony" name="colony" value="<?php echo htmlspecialchars($patient['colony'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="area" class="form-label">Area</label>
                        <input type="text" class="form-control" id="area" name="area" value="<?php echo htmlspecialchars($patient['area'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="village_town_city" class="form-label">Village/Town/City</label>
                        <input type="text" class="form-control" id="village_town_city" name="village_town_city" value="<?php echo htmlspecialchars($patient['village_town_city'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="mandal" class="form-label">Mandal</label>
                        <input type="text" class="form-control" id="mandal" name="mandal" value="<?php echo htmlspecialchars($patient['mandal'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="district" class="form-label">District</label>
                        <input type="text" class="form-control" id="district" name="district" value="<?php echo htmlspecialchars($patient['district'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="state" class="form-label">State</label>
                        <input type="text" class="form-control" id="state" name="state" value="<?php echo htmlspecialchars($patient['state'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="pincode" class="form-label">Pincode</label>
                        <input type="text" class="form-control" id="pincode" name="pincode" value="<?php echo htmlspecialchars($patient['pincode'] ?? ''); ?>">
                    </div>
                    <div class="col-md-8">
                        <label for="address" class="form-label">Full Address</label>
                        <input type="text" class="form-control" id="address" name="address" value="<?php echo htmlspecialchars($patient['address'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary text-white px-4"><i class="fas fa-save me-2"></i>Save Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
