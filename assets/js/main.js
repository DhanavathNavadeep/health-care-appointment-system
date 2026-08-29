/**
 * Health Care Appointment System - Main Frontend Engine
 * Powered by Deep Technologies
 */

document.addEventListener('DOMContentLoaded', function() {
    // 1. Theme Management (Light / Dark Mode)
    const currentTheme = localStorage.getItem('hc_theme') || 'light';
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeToggleIcon(currentTheme);

    window.toggleTheme = function() {
        const activeTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = activeTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('hc_theme', newTheme);
        updateThemeToggleIcon(newTheme);
    };

    function updateThemeToggleIcon(theme) {
        const toggleIcon = document.querySelector('.theme-toggle-btn i');
        if (toggleIcon) {
            if (theme === 'dark') {
                toggleIcon.className = 'fas fa-sun';
            } else {
                toggleIcon.className = 'fas fa-moon';
            }
        }
    }

    // 2. Sidebar Collapse for Dashboards
    window.toggleSidebar = function() {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
            sidebar.classList.toggle('active');
        }
    };

    // 3. Populate Profile and Header details if logged in
    if (window.db) {
        const session = db.getSession();
        if (session) {
            // Populate user name in headers
            const nameEl = document.getElementById('navbar-user-name');
            if (nameEl) nameEl.textContent = session.display_name;
            
            const roleEl = document.getElementById('navbar-user-role');
            if (roleEl) roleEl.textContent = session.role.toUpperCase();

            // Populate user avatars
            const avatarEl = document.getElementById('navbar-user-avatar');
            if (avatarEl) {
                avatarEl.src = session.role === 'doctor' ? '../assets/img/dr_avatar.png' : '../assets/img/user_avatar.png';
                // Handle fallback if img folder or file is not physically present
                avatarEl.onerror = function() {
                    avatarEl.src = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(session.display_name) + '&background=0d6efd&color=fff';
                };
            }
        }
    }

    // 4. Loading screen simulator
    const loadingScreen = document.getElementById('loading-screen');
    if (loadingScreen) {
        setTimeout(function() {
            loadingScreen.style.opacity = '0';
            setTimeout(function() {
                loadingScreen.style.display = 'none';
            }, 300);
        }, 400);
    }

    // 5. Inactivity Logout Simulator (5 minutes)
    let inactivityTimer;
    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(function() {
            if (window.db && db.getSession()) {
                alert('Session expired due to inactivity. You have been logged out.');
                db.logout();
                const isSubdir = window.location.pathname.includes('/admin/') || 
                                 window.location.pathname.includes('/doctor/') || 
                                 window.location.pathname.includes('/patient/') || 
                                 window.location.pathname.includes('/doctor-admin/');
                window.location.href = isSubdir ? '../login.html' : 'login.html';
            }
        }, 300000); // 5 minutes
    }
    
    if (window.db && db.getSession()) {
        window.addEventListener('mousemove', resetInactivityTimer);
        window.addEventListener('keypress', resetInactivityTimer);
        window.addEventListener('click', resetInactivityTimer);
        window.addEventListener('scroll', resetInactivityTimer);
        resetInactivityTimer();
    }
});
