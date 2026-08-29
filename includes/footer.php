        <footer class="footer mt-auto py-4 bg-light border-top w-100 text-center">
            <div class="container-fluid">
                <div class="mb-3">
                    <a href="<?php echo SITE_URL; ?>/about-us.php" class="text-secondary mx-2 small text-decoration-none">About Us</a> | 
                    <a href="<?php echo SITE_URL; ?>/services.php" class="text-secondary mx-2 small text-decoration-none">Services</a> | 
                    <a href="<?php echo SITE_URL; ?>/contact-us.php" class="text-secondary mx-2 small text-decoration-none">Contact Us</a> | 
                    <a href="<?php echo SITE_URL; ?>/privacy-policy.php" class="text-secondary mx-2 small text-decoration-none">Privacy Policy</a> | 
                    <a href="<?php echo SITE_URL; ?>/terms.php" class="text-secondary mx-2 small text-decoration-none">Terms of Service</a>
                </div>
                <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                    <img src="<?php echo BRAND_LOGO_URL; ?>" alt="Logo" class="footer-logo" style="height: 24px; width: 24px; object-fit: contain; border-radius: 4px;">
                    <span class="text-muted small">&copy; 2026 <?php echo BRAND_NAME; ?>. All Rights Reserved.</span>
                </div>
                <div class="text-muted small mb-1">Powered by <strong><?php echo COMPANY_NAME; ?></strong></div>
                <div class="text-muted tiny mb-2" style="font-size: 0.75rem;">Developed and Maintained by <strong><?php echo COMPANY_NAME; ?></strong>. Delivering Secure, Reliable, and Innovative Healthcare Solutions.</div>
                <div class="text-muted tiny" style="font-size: 0.7rem; max-width: 700px; margin: 0 auto; line-height: 1.3;">All content, software, design elements, and system architecture of <?php echo BRAND_NAME; ?> are protected. Unauthorized copying, modification, or redistribution is prohibited.</div>
            </div>
        </footer>
    </div> <!-- End Wrapper -->

    <!-- jQuery 3.7.1 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Chart.js (loaded on dashboard/analytics pages) -->
    <?php if (isset($loadCharts)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/charts.js"></script>
    <?php endif; ?>
    
    <!-- FullCalendar JS (loaded on calendar pages) -->
    <?php if (isset($loadCalendar)): ?>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <?php endif; ?>
    
    <!-- Custom Main JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
