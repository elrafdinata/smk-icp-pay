/**
 * Interaksi JavaScript umum SMK ICP PAY.
 * Seluruh konfirmasi dan notifikasi memakai SweetAlert2 lokal.
 */
document.addEventListener('DOMContentLoaded', function () {
    var swalAvailable = typeof Swal !== 'undefined';

    function alertIcon(type) {
        var map = { success: 'success', danger: 'error', warning: 'warning', info: 'info', primary: 'info', secondary: 'info' };
        return map[type] || 'info';
    }

    function alertTitle(type) {
        var map = { success: 'Berhasil!', danger: 'Terjadi Kesalahan', warning: 'Perhatian', info: 'Informasi', primary: 'Informasi', secondary: 'Informasi' };
        return map[type] || 'Informasi';
    }

    function showAppAlert(type, message) {
        if (!swalAvailable) {
            window.alert(message);
            return;
        }

        var isLoginPage = document.body.classList.contains('login-page');
        Swal.fire({
            icon: alertIcon(type),
            title: alertTitle(type),
            text: message,
            toast: !isLoginPage,
            position: isLoginPage ? 'center' : 'top-end',
            showConfirmButton: isLoginPage,
            confirmButtonText: 'Mengerti',
            timer: isLoginPage ? undefined : 4200,
            timerProgressBar: !isLoginPage,
            customClass: { popup: 'icp-swal-popup', confirmButton: 'icp-swal-confirm' }
        });
    }

    if (Array.isArray(window.SMK_ICP_ALERTS)) {
        window.SMK_ICP_ALERTS.forEach(function (alert, index) {
            window.setTimeout(function () { showAppAlert(alert.type, alert.message); }, index * 260);
        });
        window.SMK_ICP_ALERTS = [];
    }

    var commandPalette = document.getElementById('commandPalette');
    var commandPaletteToggle = document.getElementById('commandPaletteToggle');
    var commandPaletteInput = document.getElementById('commandPaletteInput');
    var commandLinks = commandPalette ? Array.prototype.slice.call(commandPalette.querySelectorAll('[data-command]')) : [];
    function closeCommandPalette() { if (commandPalette) { commandPalette.classList.remove('is-open'); commandPalette.setAttribute('aria-hidden', 'true'); } }
    function openCommandPalette() { if (commandPalette) { commandPalette.classList.add('is-open'); commandPalette.setAttribute('aria-hidden', 'false'); window.setTimeout(function(){ commandPaletteInput && commandPaletteInput.focus(); }, 20); } }
    if (commandPaletteToggle) { commandPaletteToggle.addEventListener('click', openCommandPalette); }
    if (commandPalette) { commandPalette.addEventListener('click', function(event){ if (event.target === commandPalette) closeCommandPalette(); }); }
    if (commandPaletteInput) { commandPaletteInput.addEventListener('input', function(){ var value=commandPaletteInput.value.toLowerCase(); commandLinks.forEach(function(link){ link.style.display=link.getAttribute('data-command').toLowerCase().indexOf(value)!==-1 ? '' : 'none'; }); }); }

    var deferredInstallPrompt = null;
    var pwaInstallButton = document.getElementById('pwaInstallButton');
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault(); deferredInstallPrompt = event;
        if (pwaInstallButton) { pwaInstallButton.hidden = false; }
    });
    if (pwaInstallButton) { pwaInstallButton.addEventListener('click', function () { if (!deferredInstallPrompt) { showAppAlert('info', 'Aplikasi sudah terpasang atau browser belum mendukung instalasi PWA.'); return; } deferredInstallPrompt.prompt(); deferredInstallPrompt.userChoice.then(function(){deferredInstallPrompt=null;pwaInstallButton.hidden=true;}); }); }

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.getAttribute('data-password-toggle'));
            if (!input) { return; }
            var isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            button.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebarStateKey = 'smkIcpPaySidebarCollapsed';
    try {
        if (localStorage.getItem(sidebarStateKey) === 'true') {
            document.body.classList.add('sidebar-collapsed');
            if (sidebarToggle) { sidebarToggle.setAttribute('title', 'Besarkan sidebar'); }
        }
    } catch (error) {
        // Aplikasi tetap berjalan ketika browser memblokir localStorage.
    }
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            var isCollapsed = document.body.classList.toggle('sidebar-collapsed');
            sidebarToggle.setAttribute('title', isCollapsed ? 'Besarkan sidebar' : 'Kecilkan sidebar');
            try { localStorage.setItem(sidebarStateKey, isCollapsed ? 'true' : 'false'); } catch (error) { /* no-op */ }
        });
    }

    var themeToggle = document.getElementById('themeToggle');
    var themeKey = 'smkIcpPayTheme';

    function applyTheme(theme) {
        var dark = theme === 'dark';
        document.body.classList.toggle('dark-theme', dark);
        if (themeToggle) {
            themeToggle.setAttribute('aria-label', dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            themeToggle.setAttribute('title', dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        }
    }

    function applyAccent(accent) {
        document.body.classList.remove('accent-emerald', 'accent-purple', 'accent-burgundy', 'accent-orange');
        if (accent && accent !== 'blue') { document.body.classList.add('accent-' + accent); }
    }
    try { applyTheme(localStorage.getItem(themeKey) || 'light'); applyAccent(localStorage.getItem('smkIcpPayAccent') || 'blue'); } catch (error) { applyTheme('light'); applyAccent('blue'); }
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var nextTheme = document.body.classList.contains('dark-theme') ? 'light' : 'dark';
            applyTheme(nextTheme);
            try { localStorage.setItem(themeKey, nextTheme); } catch (error) { /* no-op */ }
        });
    }

    /* Utility drawer: opens below the navbar and pushes content down, never overlays page actions. */
    var utilityDrawer = document.getElementById('navbarUtilityDrawer');
    var utilityButtons = document.querySelectorAll('[data-navbar-panel]');
    var utilityPanels = document.querySelectorAll('[data-utility-panel]');

    function closeUtilityDrawer() {
        if (!utilityDrawer) { return; }
        utilityDrawer.classList.remove('is-open');
        utilityDrawer.setAttribute('aria-hidden', 'true');
        utilityPanels.forEach(function (panel) { panel.classList.remove('is-active'); });
        utilityButtons.forEach(function (button) { button.setAttribute('aria-expanded', 'false'); });
    }

    utilityButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var panelName = button.getAttribute('data-navbar-panel');
            var selectedPanel = document.querySelector('[data-utility-panel="' + panelName + '"]');
            if (!utilityDrawer || !selectedPanel) { return; }
            var isSameOpenPanel = utilityDrawer.classList.contains('is-open') && selectedPanel.classList.contains('is-active');
            if (isSameOpenPanel) {
                closeUtilityDrawer();
                return;
            }
            utilityPanels.forEach(function (panel) { panel.classList.toggle('is-active', panel === selectedPanel); });
            utilityButtons.forEach(function (item) { item.setAttribute('aria-expanded', item === button ? 'true' : 'false'); });
            utilityDrawer.classList.add('is-open');
            utilityDrawer.setAttribute('aria-hidden', 'false');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { closeUtilityDrawer(); }
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); openCommandPalette(); }
        if (event.key === 'Escape') { closeCommandPalette(); }
    });

    document.querySelectorAll('[data-coming-soon]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            event.preventDefault();
            var feature = element.getAttribute('data-coming-soon') || 'Fitur ini';
            if (!swalAvailable) {
                window.alert(feature + ' akan tersedia pada tahap pengembangan berikutnya.');
                return;
            }
            Swal.fire({
                icon: 'info',
                title: feature,
                text: 'Fitur ini sedang disiapkan dan akan segera tersedia.',
                confirmButtonText: 'Baik, saya mengerti',
                customClass: { popup: 'icp-swal-popup', confirmButton: 'icp-swal-confirm' }
            });
        });
    });

    var markReadButton = document.getElementById('markNotificationsRead');
    var notificationCount = document.getElementById('notificationCount');
    if (markReadButton) {
        markReadButton.addEventListener('click', function () {
            var endpoint = markReadButton.getAttribute('data-endpoint');
            var csrfToken = markReadButton.getAttribute('data-csrf');
            function updateNotificationUi() {
                document.querySelectorAll('.utility-notification-item').forEach(function (item) {
                    item.classList.remove('is-unread');
                    item.classList.add('is-read');
                });
                if (notificationCount) {
                    notificationCount.textContent = '0';
                    notificationCount.style.display = 'none';
                }
                markReadButton.textContent = 'Semua sudah dibaca';
                markReadButton.disabled = true;
                showAppAlert('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
            }
            if (endpoint && window.fetch) {
                var body = new URLSearchParams();
                body.append('csrf_token', csrfToken || '');
                fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
                    .then(function (response) { return response.json(); })
                    .then(function (data) { if (data.success) { updateNotificationUi(); } else { showAppAlert('danger', 'Notifikasi gagal diperbarui.'); } })
                    .catch(function () { showAppAlert('danger', 'Koneksi gagal saat memperbarui notifikasi.'); });
            } else { updateNotificationUi(); }
        });
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (form.hasAttribute('data-confirm')) return;
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type=submit]');
            if (button) { button.classList.add('is-submitting'); button.disabled = true; }
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === 'true') { return; }
            event.preventDefault();
            var message = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
            if (!swalAvailable) {
                if (window.confirm(message)) { form.dataset.confirmed = 'true'; form.submit(); }
                return;
            }
            Swal.fire({
                icon: 'warning', title: 'Konfirmasi Tindakan', text: message, showCancelButton: true,
                confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal', reverseButtons: true, focusCancel: true,
                customClass: { popup: 'icp-swal-popup', confirmButton: 'icp-swal-danger', cancelButton: 'icp-swal-cancel' }
            }).then(function (result) {
                if (result.isConfirmed) { form.dataset.confirmed = 'true'; form.submit(); }
            });
        });
    });
});
