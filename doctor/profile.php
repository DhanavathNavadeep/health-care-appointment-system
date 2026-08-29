<?php
/**
 * Doctor Profile Settings Page - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Practice Profile - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('doctor');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Fetch Doctor Profile Info
try {
    $stmt = $db->prepare("
        SELECT d.*, u.email, dl.colony, dl.area, dl.village_town_city, dl.mandal, dl.district, dl.state, dl.pincode
        FROM doctors d 
        JOIN users u ON d.user_id = u.id 
        LEFT JOIN doctor_locations dl ON dl.doctor_id = d.id
        WHERE d.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $doctor = $stmt->fetch();
    
    if (!$doctor) {
        die("Doctor profile not found.");
    }
    
    // Fetch Hospitals List
    $hospitals = $db->query("SELECT id, name FROM hospitals WHERE status = 'approved' ORDER BY name ASC")->fetchAll();
    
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
        $specialization = trim($_POST['specialization'] ?? '');
        $qualification = trim($_POST['qualification'] ?? '');
        $registrationNumber = trim($_POST['registration_number'] ?? '');
        $consultationFee = floatval($_POST['consultation_fee'] ?? 150.00);
        $hospitalId = !empty($_POST['hospital_id']) ? intval($_POST['hospital_id']) : null;
        $experienceYears = intval($_POST['experience_years'] ?? 0);
        $bio = trim($_POST['bio'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        $availableDaysArray = $_POST['available_days'] ?? [];
        $availableDays = implode(',', $availableDaysArray);
        $availableFrom = $_POST['available_from'] ?? '09:00:00';
        $availableTo = $_POST['available_to'] ?? '17:00:00';
        
        $colony = trim($_POST['colony'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $villageTownCity = trim($_POST['village_town_city'] ?? '');
        $mandal = trim($_POST['mandal'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        
        $profilePicPath = $doctor['profile_pic'];

        if (empty($firstName) || empty($lastName) || empty($phone) || empty($specialization) || empty($email) || empty($availableDays)) {
            $error = "All fields except bio/geodata are required.";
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
                        $newFileName = 'doctor_' . $_SESSION['user_id'] . '_' . time() . '.' . $fileExtension;
                        $destPath = $uploadDir . $newFileName;
                        
                        if (move_uploaded_file($fileTmpPath, $destPath)) {
                            if (!empty($doctor['profile_pic']) && file_exists(__DIR__ . '/../' . $doctor['profile_pic'])) {
                                @unlink(__DIR__ . '/../' . $doctor['profile_pic']);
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

                    // 2. Update doctors table
                    $stmt = $db->prepare("
                        UPDATE doctors 
                        SET first_name = ?, last_name = ?, phone = ?, specialization = ?, experience_years = ?, bio = ?, profile_pic = ?, available_days = ?, available_from = ?, available_to = ?, qualification = ?, registration_number = ?, consultation_fee = ?, hospital_id = ?
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$firstName, $lastName, $phone, $specialization, $experienceYears, $bio, $profilePicPath, $availableDays, $availableFrom, $availableTo, $qualification, $registrationNumber, $consultationFee, $hospitalId, $_SESSION['user_id']]);

                    // 3. Update doctor_locations table
                    $stmt = $db->prepare("SELECT id FROM doctor_locations WHERE doctor_id = ?");
                    $stmt->execute([$doctor['id']]);
                    if ($stmt->fetch()) {
                        $stmt = $db->prepare("
                            UPDATE doctor_locations 
                            SET colony = ?, area = ?, village_town_city = ?, mandal = ?, district = ?, state = ?, pincode = ?
                            WHERE doctor_id = ?
                        ");
                        $stmt->execute([$colony, $area, $villageTownCity, $mandal, $district, $state, $pincode, $doctor['id']]);
                    } else {
                        $stmt = $db->prepare("
                            INSERT INTO doctor_locations (doctor_id, colony, area, village_town_city, mandal, district, state, pincode)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$doctor['id'], $colony, $area, $villageTownCity, $mandal, $district, $state, $pincode]);
                    }

                    $db->commit();
                    logAudit($_SESSION['user_id'], 'update_doctor_profile', 'Updated doctor credentials and availability');
                    $success = "Practice profile updated successfully!";
                    
                    // Reload data
                    $stmt = $db->prepare("
                        SELECT d.*, u.email, dl.colony, dl.area, dl.village_town_city, dl.mandal, dl.district, dl.state, dl.pincode
                        FROM doctors d 
                        JOIN users u ON d.user_id = u.id 
                        LEFT JOIN doctor_locations dl ON dl.doctor_id = d.id
                        WHERE d.user_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $doctor = $stmt->fetch();
                    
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

$currentAvailableDays = explode(',', $doctor['available_days'] ?? '');
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
?>

<!-- Sidebar -->
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Content -->
<div id="content">
    <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Practice Profile</h2>
                <p class="text-secondary mb-0">Modify professional credentials, available days, consultation fees, and locations.</p>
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
                
                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-user-md me-2"></i>Credentials & Demographics</h5>
                
                <!-- Profile Image Row -->
                <div class="row align-items-center mb-4">
                    <div class="col-auto">
                        <div class="profile-pic-container bg-light border d-flex align-items-center justify-content-center rounded-circle" style="width: 100px; height: 100px; overflow: hidden;">
                            <?php if (!empty($doctor['profile_pic']) && file_exists(__DIR__ . '/../' . $doctor['profile_pic'])): ?>
                                <img src="<?php echo SITE_URL . '/' . htmlspecialchars($doctor['profile_pic']); ?>" alt="Profile Picture" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-user-md text-secondary fs-1" style="font-size: 100px;"></i>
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
                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($doctor['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($doctor['last_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($doctor['email'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Contact Phone</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($doctor['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="qualification" class="form-label">Qualification</label>
                        <input type="text" class="form-control" id="qualification" name="qualification" value="<?php echo htmlspecialchars($doctor['qualification'] ?? ''); ?>" placeholder="e.g. MBBS, MD, DM" required>
                    </div>
                    <div class="col-md-6">
                        <label for="registration_number" class="form-label">Medical Registration Number</label>
                        <input type="text" class="form-control" id="registration_number" name="registration_number" value="<?php echo htmlspecialchars($doctor['registration_number'] ?? ''); ?>" placeholder="e.g. MCI-12345" required>
                    </div>
                    <div class="col-md-4">
                        <label for="specialization" class="form-label">Medical Specialization</label>
                        <input type="text" class="form-control" id="specialization" name="specialization" value="<?php echo htmlspecialchars($doctor['specialization'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="experience_years" class="form-label">Years of Experience</label>
                        <input type="number" class="form-control" id="experience_years" name="experience_years" value="<?php echo intval($doctor['experience_years'] ?? 0); ?>" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label for="consultation_fee" class="form-label">Consultation Fee (INR)</label>
                        <input type="number" class="form-control" id="consultation_fee" name="consultation_fee" value="<?php echo floatval($doctor['consultation_fee'] ?? 150.00); ?>" min="0" step="10" required>
                    </div>
                    <div class="col-md-12">
                        <label for="hospital_id" class="form-label">Assigned Clinic/Hospital Branch</label>
                        <select class="form-select" id="hospital_id" name="hospital_id" required>
                            <option value="">Choose Hospital...</option>
                            <?php foreach ($hospitals as $hosp): ?>
                                <option value="<?php echo $hosp['id']; ?>" <?php echo ($doctor['hospital_id'] ?? '') == $hosp['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($hosp['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="bio" class="form-label">Professional Bio / Overview</label>
                        <textarea class="form-control" id="bio" name="bio" rows="4"><?php echo htmlspecialchars($doctor['bio'] ?? ''); ?></textarea>
                    </div>
                </div>

                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-map-marked-alt me-2"></i>Location Details</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="colony" class="form-label">Colony</label>
                        <input type="text" class="form-control" id="colony" name="colony" value="<?php echo htmlspecialchars($doctor['colony'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="area" class="form-label">Area</label>
                        <input type="text" class="form-control" id="area" name="area" value="<?php echo htmlspecialchars($doctor['area'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="village_town_city" class="form-label">Village/Town/City</label>
                        <input type="text" class="form-control" id="village_town_city" name="village_town_city" value="<?php echo htmlspecialchars($doctor['village_town_city'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="mandal" class="form-label">Mandal</label>
                        <input type="text" class="form-control" id="mandal" name="mandal" value="<?php echo htmlspecialchars($doctor['mandal'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="district" class="form-label">District</label>
                        <input type="text" class="form-control" id="district" name="district" value="<?php echo htmlspecialchars($doctor['district'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="state" class="form-label">State</label>
                        <input type="text" class="form-control" id="state" name="state" value="<?php echo htmlspecialchars($doctor['state'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="pincode" class="form-label">Pincode</label>
                        <input type="text" class="form-control" id="pincode" name="pincode" value="<?php echo htmlspecialchars($doctor['pincode'] ?? ''); ?>">
                    </div>
                </div>

                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-calendar-alt me-2"></i>Availability Management</h5>
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <label class="form-label d-block fw-semibold text-secondary">Working Days</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach ($daysOfWeek as $day): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_days[]" value="<?php echo $day; ?>" id="day_<?php echo $day; ?>" <?php echo in_array($day, $currentAvailableDays) ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-dark" for="day_<?php echo $day; ?>">
                                        <?php echo $day; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="available_from" class="form-label">Shift Start Time</label>
                        <input type="time" class="form-control" id="available_from" name="available_from" value="<?php echo htmlspecialchars($doctor['available_from'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="available_to" class="form-label">Shift End Time</label>
                        <input type="time" class="form-control" id="available_to" name="available_to" value="<?php echo htmlspecialchars($doctor['available_to'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary text-white px-4"><i class="fas fa-save me-2"></i>Save Practice Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
