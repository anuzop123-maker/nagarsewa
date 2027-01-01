
/* =========================================================
   NAGARSEWA - APPLICATION JAVASCRIPT
   ========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    /* 1. SIDEBAR TOGGLE
       ===================================================== */

    const appShell = document.querySelector('.app-shell');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (appShell && sidebarToggle) {

        sidebarToggle.addEventListener('click', function () {

            if (window.innerWidth <= 760) {
                appShell.classList.toggle('mobile-sidebar-open');

                const isOpen = appShell.classList.contains('mobile-sidebar-open');
                sidebarToggle.setAttribute('aria-expanded', String(isOpen));

            } else {
                appShell.classList.toggle('sidebar-collapsed');

                const isExpanded = !appShell.classList.contains('sidebar-collapsed');
                sidebarToggle.setAttribute('aria-expanded', String(isExpanded));
            }
        });

        // Close mobile sidebar after selecting a navigation link.
        document.querySelectorAll('.sidebar-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 760) {
                    appShell.classList.remove('mobile-sidebar-open');
                    sidebarToggle.setAttribute('aria-expanded', 'false');
                }
            });
        });

        // Close mobile sidebar when clicking outside it.
        document.addEventListener('click', function (event) {
            if (
                window.innerWidth <= 760 &&
                appShell.classList.contains('mobile-sidebar-open') &&
                !event.target.closest('.app-sidebar') &&
                !event.target.closest('#sidebarToggle')
            ) {
                appShell.classList.remove('mobile-sidebar-open');
                sidebarToggle.setAttribute('aria-expanded', 'false');
            }
        });

        // Reset mobile menu state when switching to desktop.
        window.addEventListener('resize', function () {
            if (window.innerWidth > 760) {
                appShell.classList.remove('mobile-sidebar-open');
                sidebarToggle.setAttribute('aria-expanded', 'true');
            }
        });
    }


    /* 2. AUTO-DISMISS ALERTS
       ===================================================== */

    document.querySelectorAll('.alert').forEach(function (alert) {

        window.setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';

            window.setTimeout(function () {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 450);

        }, 5000);

    });


    /* 3. CONFIRMATION FOR DANGEROUS ACTIONS
       ===================================================== */

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const message = form.getAttribute('data-confirm');

            if (message && !window.confirm(message)) {
                event.preventDefault();
            }

        });

    });


    /* 4. FILE INPUT NAME DISPLAY
       ===================================================== */

    document.querySelectorAll('input[type="file"]').forEach(function (input) {

        input.addEventListener('change', function () {

            const file = input.files && input.files.length
                ? input.files[0]
                : null;

            if (!file) {
                return;
            }

            const nameDisplay = document.getElementById(
                input.id + 'Name'
            );

            if (nameDisplay) {
                nameDisplay.textContent = file.name;
            }

        });

    });

});
