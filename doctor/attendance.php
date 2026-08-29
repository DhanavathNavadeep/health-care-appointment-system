<?php
/**
 * Doctor Attendance check-in / check-out panel - Deep Technologies Healthcare Solutions
 */
$pageTitle = "Proximity Check-In - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('doctor');

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

$db = getDBConnection();
$error = '';
$success = '';

// Default Hospital coordinates: Deep Technologies General Hospital (Tech District, Madhapur, Hyderabad)
$hospLat = 17.448294; 
$hospLng = 78.374113;

try {
    // Get Doctor ID
    $stmt = $db->prepare("SELECT id, hospital_id FROM doctors WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $doctor = $stmt->fetch();
    $doctorId = $doctor['id'];
    
    // Check current checked-in status (last record of today with null check_out)
    $stmt = $db->prepare("SELECT * FROM doctor_attendance WHERE doctor_id = ? AND check_out IS NULL ORDER BY check_in DESC LIMIT 1");
    $stmt->execute([$doctorId]);
    $activeAttendance = $stmt->fetch();
    
} catch (Exception $e) {
    die("Data loading error: " . $e->getMessage());
}

// Check-In POST Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token validation failed.";
    } else {
        $action = $_POST['action'];
        $lat = floatval($_POST['lat'] ?? 0.0);
        $lng = floatval($_POST['lng'] ?? 0.0);
        $bypass = isset($_POST['bypass_gps']);
        
        try {
            if ($action === 'checkin') {
                if ($activeAttendance) {
                    $error = "You are already checked in.";
                } else {
                    $gpsVerified = 1;
                    if (!$bypass) {
                        // Validate GPS Proximity (Haversine formula in PHP)
                        $earthRadius = 6371000; // in meters
                        $latFrom = deg2rad($lat);
                        $lonFrom = deg2rad($lng);
                        $latTo = deg2rad($hospLat);
                        $lonTo = deg2rad($hospLng);
                        
                        $latDelta = $latTo - $latFrom;
                        $lonDelta = $lonTo - $lonFrom;
                        
                        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
                            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
                        $distance = $angle * $earthRadius; // in meters
                        
                        if ($distance > 200) {
                            $error = "Check-in failed. You must be within 200 meters of the hospital. (Measured distance: " . round($distance) . " meters).";
                            $gpsVerified = 0;
                        }
                    } else {
                        // MOCKED position
                        $lat = $hospLat;
                        $lng = $hospLng;
                    }
                    
                    if (empty($error)) {
                        $stmt = $db->prepare("INSERT INTO doctor_attendance (doctor_id, check_in, lat, lng, gps_verified) VALUES (?, NOW(), ?, ?, ?)");
                        $stmt->execute([$doctorId, $lat, $lng, $gpsVerified]);

                        // Sync with attendance_logs table
                        $stmtLog = $db->prepare("INSERT INTO attendance_logs (doctor_id, check_in, lat, lng, gps_verified) VALUES (?, NOW(), ?, ?, ?)");
                        $stmtLog->execute([$doctorId, $lat, $lng, $gpsVerified]);
                        
                        logAudit($_SESSION['user_id'], 'doctor_checkin', "Doctor checked in. Lat: {$lat}, Lng: {$lng}, Verified: {$gpsVerified}");
                        $success = "Successfully checked in!";
                        
                        // Reload state
                        $stmt = $db->prepare("SELECT * FROM doctor_attendance WHERE doctor_id = ? AND check_out IS NULL ORDER BY check_in DESC LIMIT 1");
                        $stmt->execute([$doctorId]);
                        $activeAttendance = $stmt->fetch();
                    }
                }
            } elseif ($action === 'checkout') {
                if (!$activeAttendance) {
                    $error = "No active check-in session found to check out.";
                } else {
                    // Update check_out
                    $checkinTime = strtotime($activeAttendance['check_in']);
                    $checkoutTime = time();
                    $diffSeconds = $checkoutTime - $checkinTime;
                    $totalHours = round($diffSeconds / 3600, 2);
                    
                    $stmt = $db->prepare("UPDATE doctor_attendance SET check_out = NOW(), total_hours = ? WHERE id = ?");
                    $stmt->execute([$totalHours, $activeAttendance['id']]);
                    
                    // Sync with attendance_logs table
                    $stmtLog = $db->prepare("UPDATE attendance_logs SET check_out = NOW(), total_hours = ? WHERE doctor_id = ? AND check_out IS NULL");
                    $stmtLog->execute([$totalHours, $doctorId]);
                    
                    logAudit($_SESSION['user_id'], 'doctor_checkout', "Doctor checked out. Total hours worked: {$totalHours}");
                    $success = "Successfully checked out! Logged {$totalHours} hours worked.";
                    
                    $activeAttendance = null; // Clear state
                }
            }
        } catch (Exception $e) {
            $error = "Attendance transaction failed: " . $e->getMessage();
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1 text-primary">Attendance Tracker</h2>
                <p class="text-secondary mb-0">Check-in and check-out of your shift using GPS proximity authentication.</p>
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

        <div class="row g-4 justify-content-center">
            <div class="col-md-8 col-lg-6">
                <!-- Check-in Status Card -->
                <div class="card border-0 shadow-sm p-4 text-center">
                    <h5 class="fw-bold text-secondary mb-4">Attendance Actions</h5>
                    
                    <div class="mb-4">
                        <?php if ($activeAttendance): ?>
                            <div class="display-icon text-success mb-3"><i class="fas fa-sign-in-alt fa-3x"></i></div>
                            <span class="badge bg-success px-3 py-1 rounded-pill mb-2">Checked In</span>
                            <div class="text-dark fw-bold fs-5">Shift Started: <?php echo date('g:i A', strtotime($activeAttendance['check_in'])); ?></div>
                            <small class="text-muted d-block mt-1">Date: <?php echo date('Y-m-d', strtotime($activeAttendance['check_in'])); ?></small>
                        <?php else: ?>
                            <div class="display-icon text-secondary mb-3"><i class="fas fa-door-closed fa-3x"></i></div>
                            <span class="badge bg-secondary px-3 py-1 rounded-pill mb-2">Not Shifted</span>
                            <p class="text-muted">Retrieve your location coordinates and check-in to begin your daily practice session.</p>
                        <?php endif; ?>
                    </div>

                    <form action="attendance.php" method="POST" id="attendanceForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="lat" id="gps-lat" value="0.0">
                        <input type="hidden" name="lng" id="gps-lng" value="0.0">
                        
                        <?php if (!$activeAttendance): ?>
                            <!-- Geolocation Simulation Helpers -->
                            <div class="bg-light p-3 rounded mb-4 text-start border">
                                <h6 class="fw-bold text-primary mb-2"><i class="fas fa-compass me-2"></i>GPS Proximity Parameters</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="bypass_gps" name="bypass_gps" checked>
                                    <label class="form-check-label text-dark fw-semibold" for="bypass_gps">
                                        Bypass Proximity Check <small class="text-muted font-weight-normal">(Simulation Mode)</small>
                                    </label>
                                </div>
                                <div id="coordinates-feedback" class="small text-secondary">
                                    Clicking Check-in will utilize default hospital coordinates.
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="action" value="checkin" class="btn btn-primary text-white btn-lg" onclick="getLocationCoordinates(event)">
                                    <i class="fas fa-sign-in-alt me-2"></i>Check-In Shift
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="d-grid mt-4">
                                <button type="submit" name="action" value="checkout" class="btn btn-danger btn-lg">
                                    <i class="fas fa-sign-out-alt me-2"></i>Check-Out Shift
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Fetch user coordinates using Geolocation API
    function getLocationCoordinates(e) {
        var bypass = document.getElementById('bypass_gps').checked;
        if (bypass) {
            // bypass check, form submit continues directly
            return;
        }

        e.preventDefault();
        var coordFeedback = document.getElementById('coordinates-feedback');
        coordFeedback.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Retrieving GPS coordinates from browser...';

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    document.getElementById('gps-lat').value = position.coords.latitude;
                    document.getElementById('gps-lng').value = position.coords.longitude;
                    coordFeedback.innerHTML = '<span class="text-success"><i class="fas fa-check me-1"></i>Coordinates obtained: ' + position.coords.latitude.toFixed(4) + ', ' + position.coords.longitude.toFixed(4) + '</span>';
                    
                    // Submit form
                    setTimeout(function() {
                        document.getElementById('attendanceForm').submit();
                    }, 500);
                },
                function(error) {
                    coordFeedback.innerHTML = '<span class="text-danger"><i class="fas fa-times me-1"></i>GPS retrieval failed: ' + error.message + '. Try enabling simulation bypass.</span>';
                }
            );
        } else {
            coordFeedback.innerHTML = '<span class="text-danger"><i class="fas fa-times me-1"></i>Geolocation not supported by this browser.</span>';
        }
    }
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
