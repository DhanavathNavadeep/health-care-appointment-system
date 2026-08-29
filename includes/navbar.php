<?php
/**
 * Shared Top Navbar Template
 */
$displayName = $_SESSION['username'] ?? 'User';
$userRoleLabel = ucfirst($_SESSION['role'] ?? '');

$profilePic = '';
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    require_once __DIR__ . '/../database/connection.php';
    try {
        $db = getDBConnection();
        if ($_SESSION['role'] === 'patient') {
            $stmt = $db->prepare("SELECT profile_pic FROM patients WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $profilePic = $stmt->fetchColumn();
        } elseif ($_SESSION['role'] === 'doctor') {
            $stmt = $db->prepare("SELECT profile_pic FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $profilePic = $stmt->fetchColumn();
        }
    } catch (Exception $e) {
        // Suppress connection errors
    }
}
?>
<nav class="navbar navbar-expand-lg top-navbar px-4 py-2">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <!-- Sidebar Toggle -->
        <button type="button" id="sidebarCollapse" class="btn btn-outline-primary me-3">
            <i class="fas fa-align-left"></i>
        </button>

        <div class="navbar-brand d-none d-sm-flex align-items-center gap-2">
            <?php echo BRAND_LOGO_HTML; ?>
            <div>
                <span class="navbar-brand-title d-block">
                    <?php 
                    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                        echo BRAND_NAME . ' Administration';
                    } else {
                        echo BRAND_NAME;
                    }
                    ?>
                </span>
                <span class="navbar-brand-sub d-block">Powered by <?php echo COMPANY_NAME; ?></span>
            </div>
        </div>

        <!-- Right Utilities -->
        <div class="d-flex align-items-center gap-3">
            <!-- Theme Toggle -->
            <button id="theme-toggle" class="theme-toggle-btn" title="Toggle Light/Dark Mode" aria-label="Toggle theme">
                <i id="theme-toggle-icon" class="fas fa-moon"></i>
            </button>

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none dropdown-toggle text-primary p-0 d-flex align-items-center gap-2" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="avatar-circle rounded-circle border overflow-hidden d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: var(--accent-color) !important;">
                        <?php if (!empty($profilePic) && file_exists(__DIR__ . '/../' . $profilePic)): ?>
                            <img src="<?php echo SITE_URL . '/' . htmlspecialchars($profilePic); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span class="text-white small fw-bold"><?php echo strtoupper(substr($displayName, 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="d-none d-md-inline-block"><?php echo htmlspecialchars($displayName); ?> (<?php echo $userRoleLabel; ?>)</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userMenu">
                    <?php if ($_SESSION['role'] === 'patient'): ?>
                        <li><a class="dropdown-menu-item dropdown-item" href="<?php echo SITE_URL; ?>/patient/profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                        <li><a class="dropdown-menu-item dropdown-item" href="<?php echo SITE_URL; ?>/patient/settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                    <?php elseif ($_SESSION['role'] === 'doctor'): ?>
                        <li><a class="dropdown-menu-item dropdown-item" href="<?php echo SITE_URL; ?>/doctor/profile.php"><i class="fas fa-user-md me-2"></i>Profile</a></li>
                        <li><a class="dropdown-menu-item dropdown-item" href="<?php echo SITE_URL; ?>/doctor/settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                    <?php elseif ($_SESSION['role'] === 'admin'): ?>
                        <li><a class="dropdown-menu-item dropdown-item" href="<?php echo SITE_URL; ?>/admin/settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-menu-item dropdown-item text-danger" href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
