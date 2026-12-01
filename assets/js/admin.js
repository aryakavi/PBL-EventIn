// Interaksi dashboard admin EventIn (JavaScript biasa, tanpa library).

// Toggle sidebar (hamburger) pada tampilan mobile.
(function () {
    var sidebar = document.getElementById('sidebar');
    var toggle = document.querySelector('.navbar-toggle');
    var overlay = document.querySelector('.sidebar-overlay');

    if (!sidebar || !toggle || !overlay) {
        return;
    }

    function setOpen(open) {
        sidebar.classList.toggle('is-open', open);
        overlay.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    }

    toggle.addEventListener('click', function () {
        setOpen(!sidebar.classList.contains('is-open'));
    });

    overlay.addEventListener('click', function () {
        setOpen(false);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            setOpen(false);
        }
    });

    sidebar.querySelectorAll('.menu-item').forEach(function (link) {
        link.addEventListener('click', function () {
            setOpen(false);
        });
    });
})();

// Dropdown menu akun (Edit Profil & Logout)
(function () {
    var btn = document.querySelector('.user-menu-btn');
    var menu = document.querySelector('.user-menu-dropdown');

    if (!btn || !menu) {
        return;
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = menu.hidden;
        menu.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', function () {
        menu.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
    });
})();

// Aktifkan/nonaktifkan admin UKM (halaman Kelola Admin) — visual saja.
(function () {
    var links = document.querySelectorAll('[data-set-admin]');

    if (!links.length) {
        return;
    }

    links.forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            var row = link.closest('[data-admin-row]');
            var badge = row ? row.querySelector('[data-admin-status]') : null;
            var jadiAktif = link.getAttribute('data-set-admin') === '1';

            if (badge) {
                badge.textContent = jadiAktif ? 'Aktif' : 'Nonaktif';
                badge.classList.toggle('badge-success', jadiAktif);
                badge.classList.toggle('badge-danger', !jadiAktif);
            }

            if (row) {
                var linkAktif = row.querySelector('[data-set-admin="1"]');
                var linkNonaktif = row.querySelector('[data-set-admin="0"]');

                if (linkAktif) {
                    linkAktif.className = jadiAktif ? 'actions-detail' : 'actions-verify';
                }
                if (linkNonaktif) {
                    linkNonaktif.className = jadiAktif ? 'actions-verify' : 'actions-detail';
                }
            }
        });
    });
})();
