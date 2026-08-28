/**
 * Library Management System - Core JavaScript
 * Handles: Collapsible Sidebar, Client-side Form Validation, Image Previews
 */

document.addEventListener('DOMContentLoaded', function () {
    // --------------------------------------------------------------------------
    // Sidebar State & Toggle Logic
    // --------------------------------------------------------------------------
    const sidebarToggleBtns = document.querySelectorAll('.toggle-sidebar-btn');
    const sidebarBackdrop = document.querySelector('.sidebar-backdrop');

    // Restore desktop sidebar collapsed state
    if (window.innerWidth >= 992) {
        const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
        if (isCollapsed) {
            document.body.classList.add('sidebar-collapsed');
        }
    }

    sidebarToggleBtns.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (window.innerWidth >= 992) {
                // Desktop toggle
                document.body.classList.toggle('sidebar-collapsed');
                const isCollapsed = document.body.classList.contains('sidebar-collapsed');
                localStorage.setItem('sidebar_collapsed', isCollapsed);
            } else {
                // Mobile toggle
                document.body.classList.toggle('sidebar-mobile-open');
            }
        });
    });

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-mobile-open');
        });
    }

    // --------------------------------------------------------------------------
    // Bootstrap Client-side Form Validation
    // --------------------------------------------------------------------------
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // Password confirmation check if applicable
            const password = form.querySelector('input[name="password"], input[name="new_password"]');
            const confirmPassword = form.querySelector('input[name="confirm_password"]');

            if (password && confirmPassword) {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        }, false);
    });

    // Real-time password match listener
    const confirmPassInput = document.querySelector('input[name="confirm_password"]');
    if (confirmPassInput) {
        confirmPassInput.addEventListener('input', function () {
            const form = this.closest('form');
            const password = form.querySelector('input[name="password"], input[name="new_password"]');
            if (password && this.value !== password.value) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    }

    // --------------------------------------------------------------------------
    // Avatar Live Preview
    // --------------------------------------------------------------------------
    const avatarInput = document.getElementById('avatar-input');
    const avatarPreview = document.getElementById('avatar-preview-img');
    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                // Check size (2MB = 2097152 bytes)
                if (file.size > 2 * 1024 * 1024) {
                    alert('File size exceeds 2MB limit. Please choose a smaller image.');
                    this.value = '';
                    return;
                }

                // Check allowed types
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('Invalid file format. Please upload JPG, PNG, or WebP image.');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    avatarPreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // --------------------------------------------------------------------------
    // Auto-dismiss Alerts after 6 seconds (optional graceful cleanup)
    // --------------------------------------------------------------------------
    const autoDismissAlerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    autoDismissAlerts.forEach(function (alertEl) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 7000);
    });
});
