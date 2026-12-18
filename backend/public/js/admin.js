(function () {
    'use strict';

    var shell = document.getElementById('adminShell');
    var sidebar = document.getElementById('adminSidebar');
    var collapseButton = document.getElementById('sidebarCollapse');
    var mobileToggle = document.getElementById('mobileMenuToggle');
    var overlay = document.getElementById('adminOverlay');

    try {
        if (window.localStorage.getItem('tp-admin-collapsed') === '1') {
            shell.classList.add('is-collapsed');
        }
    } catch (error) {
        console.warn('Le réglage de repli du menu ne peut pas être mémorisé.', error);
    }

    if (collapseButton) {
        collapseButton.addEventListener('click', function () {
            shell.classList.toggle('is-collapsed');
            try {
                window.localStorage.setItem('tp-admin-collapsed', shell.classList.contains('is-collapsed') ? '1' : '0');
            } catch (error) {
                console.warn('Le réglage de repli du menu ne peut pas être mémorisé.', error);
            }
        });
    }

    function closeMobileMenu() {
        shell.classList.remove('is-mobile-open');
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function () {
            shell.classList.toggle('is-mobile-open');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', closeMobileMenu);
    }
    if (sidebar) {
        sidebar.querySelectorAll('.tp-admin-nav-link').forEach(function (link) {
            link.addEventListener('click', closeMobileMenu);
        });
    }

    if (window.bootstrap && window.bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
            new window.bootstrap.Tooltip(element);
        });
    }

    document.querySelectorAll('.tp-admin-toast').forEach(function (toast) {
        window.setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-6px)';
            window.setTimeout(function () {
                toast.remove();
            }, 250);
        }, 5000);
    });

    var search = document.querySelector('.tp-admin-search input');
    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (search) {
                search.focus();
            }
        }
    });

    var pendingForm = null;
    var confirmElement = document.getElementById('confirmActionModal');
    var confirmMessage = document.getElementById('confirmActionMessage');
    var confirmButton = document.getElementById('confirmActionButton');
    if (confirmElement && window.bootstrap && window.bootstrap.Modal && confirmButton) {
        var confirmModal = new window.bootstrap.Modal(confirmElement);
        document.addEventListener('submit', function (event) {
            var form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed === '1') {
                return;
            }
            event.preventDefault();
            pendingForm = form;
            confirmMessage.textContent = form.dataset.confirm;
            confirmModal.show();
        });
        confirmButton.addEventListener('click', function () {
            if (!pendingForm) {
                return;
            }
            pendingForm.dataset.confirmed = '1';
            pendingForm.requestSubmit();
            confirmModal.hide();
            pendingForm = null;
        });
    }
})();
