/**
 * Voltora Academy - Course Hub Mobile Sidebar Toggle
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const toggleButtons = document.querySelectorAll('.dp-lms-sidebar-toggle');

        toggleButtons.forEach(function(button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();

                const targetId = button.getAttribute('aria-controls');
                const sidebar = document.getElementById(targetId);

                if (!sidebar) return;

                const isOpen = sidebar.classList.contains('open');

                sidebar.classList.toggle('open');
                button.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');

                // Overlay (class must match assets/css/frontend.css)
                let overlay = document.querySelector('.dp-lms-sidebar-overlay');
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.className = 'dp-lms-sidebar-overlay';
                    document.body.appendChild(overlay);
                }

                overlay.classList.toggle('open');

                const closeSidebar = function() {
                    sidebar.classList.remove('open');
                    button.setAttribute('aria-expanded', 'false');
                    overlay.classList.remove('open');
                };

                overlay.onclick = closeSidebar;
            });
        });
    });
})();