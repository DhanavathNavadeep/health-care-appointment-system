<?php
/**
 * Admin Security & System Settings
 */
$pageTitle = "System Settings - Deep Healthcare";
require_once __DIR__ . '/../includes/header.php';

// Access Check
requireRole('admin');

require_once __DIR__ . '/../database/connection.php';

$db = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrfToken)) {
        $error = "CSRF Token mismatch.";
    } else {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
            $error = "All password fields are required to update credentials.";
        } elseif ($newPass !== $confirmPass) {
            $error = "New passwords do not match.";
        } elseif (strlen($newPass) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            try {
                // Fetch admin password
                $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();

                if ($user && password_verify($currentPass, $user['password'])) {
                    $newHashed = password_hash($newPass, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$newHashed, $_SESSION['user_id']]);
                    $success = "Admin password updated successfully!";
                } else {
                    $error = "Current password is incorrect.";
                }
            } catch (Exception $e) {
                $error = "Failed to update settings: " . $e->getMessage();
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
                <h2 class="fw-bold mb-1 text-primary">System Settings</h2>
                <p class="text-secondary mb-0">Manage security settings, API connections, and database config details.</p>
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

        <div class="row g-4">
            <!-- Password Security Form -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-lock me-2"></i>Change Admin Password</h5>
                    <form action="settings.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Admin Password</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" minlength="6" required>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" minlength="6" required>
                        </div>

                        <button type="submit" class="btn btn-primary text-white"><i class="fas fa-save me-2"></i>Update Password</button>
                    </form>
                </div>
            </div>

            <!-- Configuration Status Logs -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-server me-2"></i>Environment Parameters</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Parameter</th>
                                    <th>Current Configuration Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Database Connection Status</td>
                                    <td><span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Connected</span></td>
                                </tr>
                                <tr>
                                    <td>Database Host</td>
                                    <td><code><?php echo DB_HOST; ?></code></td>
                                </tr>
                                <tr>
                                    <td>Database Schema Name</td>
                                    <td><code><?php echo DB_NAME; ?></code></td>
                                </tr>
                                <tr>
                                    <td>Twilio API Delivery</td>
                                    <td>
                                        <?php if (TWILIO_SIMULATE): ?>
                                            <span class="badge bg-warning text-dark"><i class="fas fa-vial me-1"></i>Simulation Mode</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fas fa-plane-departure me-1"></i>Live Send</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>SMTP Email Transporter</td>
                                    <td>
                                        <?php if (EMAIL_SIMULATE): ?>
                                            <span class="badge bg-warning text-dark"><i class="fas fa-vial me-1"></i>Simulation Mode</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fas fa-plane-departure me-1"></i>Live Send</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Session Life Span</td>
                                    <td><code><?php echo SESSION_LIFETIME; ?> Seconds</code></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
