/**
 * Modul Autentikasi, Navbar Publik/Siswa (berlambang Kabupaten Sleman),
 * Sidebar Navy Admin Dinas / Operator Sekolah, Split-Screen Login, & Notifikasi UI.
 */
(() => {
    'use strict';

    const THEME_KEY = 'spmb_sleman_theme';

    const ICONS = {
        moon: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>',
        sun: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>',
        eye: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
        eyeOff: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>',
        building: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>',
        users: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        clipboard: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg>',
        sliders: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>',
        mapPin: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
        globe: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
        megaphone: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4v-9l-4 4H4a1 1 0 0 0-1 1z"/><path d="M14 8.5v7"/><path d="M18 6v12"/></svg>',
        logOut: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        x: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
        shieldCheck: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
        calendar: '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    };

    window.SPMB_ICONS = ICONS;

    function getSavedTheme() {
        try {
            return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light';
        } catch (e) {
            return 'light';
        }
    }

    function themeContent(mode) {
        return mode === 'dark' ? `${ICONS.sun}<span>Terang</span>` : `${ICONS.moon}<span>Gelap</span>`;
    }

    function applyTheme(theme) {
        const mode = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', mode);
        try {
            localStorage.setItem(THEME_KEY, mode);
        } catch (e) {
            // ignore
        }
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.innerHTML = themeContent(mode);
            btn.setAttribute('aria-label', mode === 'dark' ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap');
            btn.setAttribute('title', mode === 'dark' ? 'Mode Terang' : 'Mode Gelap');
        });
    }

    function toggleTheme() {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    }

    function themeButtonHtml() {
        const mode = getSavedTheme();
        return `<button type="button" class="theme-toggle-btn" data-theme-toggle aria-label="${mode === 'dark' ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'}">${themeContent(mode)}</button>`;
    }

    function bindThemeButtons() {
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            if (btn.dataset.themeBound === '1') return;
            btn.dataset.themeBound = '1';
            btn.addEventListener('click', toggleTheme);
        });
    }

    // Terapkan tema sedini mungkin sebelum DOM selesai dirender
    applyTheme(getSavedTheme());

    function resolveUrl(rel) {
        const root = document.body.getAttribute('data-root') || './';
        return root + rel.replace(/^\/+/, '');
    }

    function crestSrc() {
        const root = document.body.getAttribute('data-root') || './';
        return `${root}../assets/logo-sleman.jpg`;
    }

    function doLogout() {
        window.SPMB.clearSession();
        window.SPMB.setFlash('info', 'Anda telah keluar dari sistem PPDB Online.');
        window.location.href = resolveUrl('index.html');
    }

    /* ---------------- Inline Dismissible UI Notification ---------------- */
    function notify(type, message, targetId = 'flash-container', opts = {}) {
        const box = document.getElementById(targetId) || document.getElementById('flash-container');
        if (!box) return;
        const safeType = ['success', 'danger', 'warning', 'info'].includes(type) ? type : 'info';
        const content = opts.rawHtml ? message : window.SPMB.escapeHtml(message);
        box.innerHTML = `
            <div class="alert alert-${safeType}" role="alert">
                <span>${content}</span>
                <button type="button" class="alert-close-btn" aria-label="Tutup notifikasi">&times;</button>
            </div>
        `;
        const closeBtn = box.querySelector('.alert-close-btn');
        if (closeBtn) closeBtn.addEventListener('click', () => { box.innerHTML = ''; });

        if (opts.scroll !== false) {
            const rect = box.getBoundingClientRect();
            if (rect.top < 0 || rect.top > window.innerHeight * 0.75) {
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    function clearNotice(targetId = 'flash-container') {
        const box = document.getElementById(targetId);
        if (box) box.innerHTML = '';
    }

    window.SPMB_UI = { notify, clear: clearNotice };

    /* ---------------- 1. Top Navbar (Public & Siswa/Orangtua) ---------------- */
    function renderNavbar() {
        const navEl = document.getElementById('app-navbar');
        if (!navEl) return;

        const active = document.body.getAttribute('data-active') || '';
        const user = window.SPMB.getSession();
        const e = window.SPMB.escapeHtml;

        let links = '';
        if (!user) {
            links = `
                <a href="${resolveUrl('index.html')}" class="${active === 'home' ? 'active' : ''}">Beranda</a>
                <a href="${resolveUrl('informasi-sekolah.html')}" class="${active === 'info_sekolah' ? 'active' : ''}">Informasi Sekolah</a>
                <a href="${resolveUrl('index.html#jalur')}">Jalur Pendaftaran</a>
                <a href="${resolveUrl('index.html#jadwal-ppdb')}">Jadwal</a>
                <a href="${resolveUrl('index.html#hasil-seleksi')}">Hasil Seleksi</a>
                <a href="${resolveUrl('login.html')}" class="btn btn-sm btn-primary ${active === 'login' ? 'active' : ''}">Login</a>
            `;
        } else if (user.type === 'pendaftar') {
            links = `
                <a href="${resolveUrl('index.html')}" class="${active === 'home' ? 'active' : ''}">Beranda</a>
                <a href="${resolveUrl('informasi-sekolah.html')}" class="${active === 'info_sekolah' ? 'active' : ''}">Informasi Sekolah</a>
                <a href="${resolveUrl('pendaftar/status-pendaftaran.html')}" class="${active === 'status' ? 'active' : ''}">Status Pendaftaran</a>
                <a href="${resolveUrl('pendaftar/daftar-form.html')}" class="${active === 'daftar' ? 'active' : ''}">Formulir</a>
                <a href="${resolveUrl('pendaftar/unggah-dokumen.html')}" class="${active === 'dokumen' ? 'active' : ''}">Dokumen</a>
                <span class="nav-user">${e(user.nama)}</span>
                <button type="button" class="btn btn-sm btn-ghost" id="btn-logout-global">Keluar</button>
            `;
        } else {
            const panelHref = user.role === 'admin_dinas' ? 'admin/sekolah.html' : 'admin/verifikasi.html';
            links = `
                <a href="${resolveUrl('index.html')}" class="${active === 'home' ? 'active' : ''}">Beranda</a>
                <a href="${resolveUrl('informasi-sekolah.html')}" class="${active === 'info_sekolah' ? 'active' : ''}">Informasi Sekolah</a>
                <a href="${resolveUrl(panelHref)}" class="btn btn-sm btn-primary">Panel ${user.role === 'admin_dinas' ? 'Admin Dinas' : 'Operator'}</a>
                <button type="button" class="btn btn-sm btn-ghost" id="btn-logout-global">Keluar</button>
            `;
        }

        navEl.innerHTML = `
            <div class="container topbar-inner">
                <a href="${resolveUrl('index.html')}" class="brand">
                    <img src="${crestSrc()}" alt="Logo Kabupaten Sleman" class="brand-crest">
                    <span><strong>PPDB Online</strong><small>Kabupaten Sleman</small></span>
                </a>
                <button type="button" class="nav-toggle" id="btn-nav-toggle" aria-label="Buka menu navigasi" aria-expanded="false">&#9776;</button>
                <nav class="nav-links" id="nav-links-panel">${links}${themeButtonHtml()}</nav>
            </div>
        `;
        bindThemeButtons();

        const toggleBtn = document.getElementById('btn-nav-toggle');
        const navPanel = document.getElementById('nav-links-panel');
        if (toggleBtn && navPanel) {
            toggleBtn.addEventListener('click', () => {
                const open = navPanel.classList.toggle('is-open');
                toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggleBtn.innerHTML = open ? '&times;' : '&#9776;';
            });
            navPanel.querySelectorAll('a').forEach((anchor) => {
                anchor.addEventListener('click', () => {
                    navPanel.classList.remove('is-open');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                    toggleBtn.innerHTML = '&#9776;';
                });
            });
        }

        const logoutBtn = document.getElementById('btn-logout-global');
        if (logoutBtn) logoutBtn.addEventListener('click', doLogout);
    }

    /* ---------------- 2. Navy Sidebar (Admin Dinas & Operator Sekolah) ---------------- */
    function setAdminSidebarOpen(open) {
        const sidebarEl = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (sidebarEl) sidebarEl.classList.toggle('is-open', open);
        if (backdrop) backdrop.classList.toggle('is-open', open);
    }

    function renderAdminSidebar() {
        const sidebarEl = document.getElementById('admin-sidebar');
        if (!sidebarEl) return;

        const user = window.SPMB.getSession();
        if (!user || user.type !== 'operator') return;

        const active = document.body.getAttribute('data-active') || '';
        const isAdmin = user.role === 'admin_dinas';
        const e = window.SPMB.escapeHtml;

        const menuItems = isAdmin
            ? [
                  { id: 'sekolah', icon: ICONS.building, label: 'Data Sekolah', href: 'sekolah.html' },
                  { id: 'operator', icon: ICONS.users, label: 'Data Operator', href: 'operator.html' },
                  { id: 'verifikasi', icon: ICONS.clipboard, label: 'Data Pendaftaran', href: 'verifikasi.html' },
                  { id: 'kuota', icon: ICONS.sliders, label: 'Jalur dan Kuota', href: 'kuota.html' },
                  { id: 'seleksi', icon: ICONS.mapPin, label: 'Verifikasi & Kalkulasi', href: 'seleksi.html' },
                  { id: 'jadwal', icon: ICONS.calendar, label: 'Jadwal & Beranda', href: 'jadwal.html' },
              ]
            : [
                  { id: 'sekolah', icon: ICONS.building, label: 'Data Sekolah Saya', href: 'sekolah.html' },
                  { id: 'verifikasi', icon: ICONS.clipboard, label: 'Data Pendaftaran', href: 'verifikasi.html' },
                  { id: 'seleksi', icon: ICONS.shieldCheck, label: 'Verifikasi', href: 'seleksi.html' },
              ];

        sidebarEl.innerHTML = `
            <div class="sidebar-brand-row">
                <a href="${resolveUrl('index.html')}" class="sidebar-brand">
                    <img src="${crestSrc()}" alt="Logo Kabupaten Sleman">
                    <span><strong>PPDB Online</strong><small>Kabupaten Sleman</small></span>
                </a>
                <button type="button" class="sidebar-close-btn" id="btn-sidebar-close" aria-label="Tutup menu sidebar">${ICONS.x}</button>
            </div>
            <div class="sidebar-role-pill">
                <small>${isAdmin ? 'Admin Dinas Pendidikan' : 'Operator Sekolah'}</small>
                <strong>${e(user.nama)}</strong>
                <div style="opacity:.78;font-size:.72rem;">${e(user.nama_sekolah)}</div>
            </div>
            <nav class="sidebar-nav">
                ${menuItems
                    .map(
                        (item) => `
                    <a href="${item.href}" class="sidebar-link ${active === item.id ? 'active' : ''}">
                        ${item.icon}<span>${item.label}</span>
                    </a>`
                    )
                    .join('')}
                <div class="sidebar-sep"></div>
                <button type="button" class="sidebar-link" id="btn-sidebar-logout">${ICONS.logOut}<span>Logout</span></button>
            </nav>
        `;

        const shell = document.querySelector('.dashboard-shell');
        let backdrop = document.getElementById('sidebar-backdrop');
        if (shell && !backdrop) {
            backdrop = document.createElement('div');
            backdrop.id = 'sidebar-backdrop';
            backdrop.className = 'sidebar-backdrop';
            shell.appendChild(backdrop);
        }

        const outBtn = document.getElementById('btn-sidebar-logout');
        if (outBtn) outBtn.addEventListener('click', doLogout);

        const mobileToggle = document.getElementById('btn-mobile-sidebar');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                setAdminSidebarOpen(!sidebarEl.classList.contains('is-open'));
            });
        }

        const closeSidebarBtn = document.getElementById('btn-sidebar-close');
        if (closeSidebarBtn) {
            closeSidebarBtn.addEventListener('click', () => setAdminSidebarOpen(false));
        }

        if (backdrop) {
            backdrop.addEventListener('click', () => setAdminSidebarOpen(false));
        }

        // Tambahkan tombol toggle tema ke header dashboard-topbar secara otomatis
        const dashTopbar = document.querySelector('.dashboard-topbar');
        if (dashTopbar && !dashTopbar.querySelector('[data-theme-toggle]')) {
            const rightWrap = document.createElement('div');
            rightWrap.className = 'btn-group';
            const existingActions = Array.from(dashTopbar.children).slice(1);
            existingActions.forEach((el) => rightWrap.appendChild(el));
            rightWrap.insertAdjacentHTML('beforeend', themeButtonHtml());
            dashTopbar.appendChild(rightWrap);
            bindThemeButtons();
        }
    }

    function initGlobalKeyboardShortcuts() {
        document.addEventListener('keydown', (ev) => {
            if (ev.key !== 'Escape') return;
            document.querySelectorAll('.modal-backdrop.is-open').forEach((m) => m.classList.remove('is-open'));
            setAdminSidebarOpen(false);
        });
    }

    function renderFlash() {
        const box = document.getElementById('flash-container');
        if (!box) return;
        const flash = window.SPMB.consumeFlash();
        if (!flash) return;
        notify(flash.type, flash.message, 'flash-container', { scroll: false });
    }

    function showInlineAlert(elId, type, message) {
        notify(type, message, elId, { scroll: false });
    }

    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.querySelector(btn.getAttribute('data-toggle-pass'));
                if (!input) return;
                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                btn.innerHTML = showing ? ICONS.eyeOff : ICONS.eye;
                btn.setAttribute('aria-label', showing ? 'Sembunyikan password' : 'Tampilkan password');
            });
        });
    }

    function initQuickFill() {
        document.querySelectorAll('[data-fill-target]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const t = document.querySelector(btn.getAttribute('data-fill-target'));
                const p = document.querySelector(btn.getAttribute('data-fill-pass'));
                if (t) {
                    t.value = btn.getAttribute('data-fill-val') || '';
                    t.focus();
                }
                if (p) p.value = btn.getAttribute('data-fill-pass-val') || '';
                clearNotice('form-alert');
            });
        });
    }

    function initUnifiedLogin() {
        const form = document.getElementById('form-unified-login');
        if (!form) return;

        const existingUser = window.SPMB.getSession();
        if (existingUser) {
            const dashPath =
                existingUser.type === 'pendaftar'
                    ? 'pendaftar/status-pendaftaran.html'
                    : existingUser.role === 'admin_dinas'
                        ? 'admin/sekolah.html'
                        : 'admin/verifikasi.html';
            const e = window.SPMB.escapeHtml;
            notify(
                'info',
                `Anda sudah masuk sebagai <strong>${e(existingUser.nama)}</strong>. <a href="${resolveUrl(dashPath)}" class="link">Buka Dashboard Anda &rarr;</a>`,
                'flash-container',
                { rawHtml: true, scroll: false }
            );
        }

        let activeRole = 'pendaftar';
        const roleBtns = document.querySelectorAll('[data-login-role]');
        const idLabel = document.getElementById('login-id-label');
        const idInput = document.getElementById('login_identifier');
        const passInput = document.getElementById('login_password');
        const demoPendaftar = document.getElementById('demo-pendaftar-box');
        const demoOperator = document.getElementById('demo-operator-box');

        function switchRole(role, shouldClear = true) {
            activeRole = role;
            roleBtns.forEach((b) => b.classList.toggle('active', b.getAttribute('data-login-role') === role));
            if (shouldClear) {
                if (idInput) idInput.value = '';
                if (passInput) {
                    passInput.value = '';
                    passInput.type = 'password';
                }
                document.querySelectorAll('[data-toggle-pass="#login_password"]').forEach((btn) => {
                    btn.innerHTML = ICONS.eye;
                    btn.setAttribute('aria-label', 'Tampilkan password');
                });
            }
            if (role === 'pendaftar') {
                idLabel.textContent = 'NIK Pendaftar (16 Digit)';
                idInput.placeholder = 'Contoh: 3404010000000001';
                if (demoPendaftar) demoPendaftar.style.display = 'block';
                if (demoOperator) demoOperator.style.display = 'none';
            } else {
                idLabel.textContent = 'Email Operator / Admin Dinas';
                idInput.placeholder = 'Contoh: admin.ppdb@slemankab.go.id';
                if (demoPendaftar) demoPendaftar.style.display = 'none';
                if (demoOperator) demoOperator.style.display = 'block';
            }
            clearNotice('form-alert');
        }

        roleBtns.forEach((btn) => {
            btn.addEventListener('click', () => switchRole(btn.getAttribute('data-login-role'), true));
        });

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('role') === 'operator') switchRole('operator', false);

        form.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const rawId = idInput.value.trim();
            const pass = form.password.value;

            if (!rawId || !pass) {
                return showInlineAlert('form-alert', 'danger', 'Mohon isi identitas dan kata sandi Anda.');
            }

            // Deteksi otomatis: jika ada @ langsung cek login operator/admin
            const tryOp = activeRole === 'operator' || rawId.includes('@');
            if (tryOp) {
                const res = window.SPMB.loginOperator(rawId, pass);
                if (!res.ok) return showInlineAlert('form-alert', 'danger', res.error);
                window.SPMB.setFlash('success', `Selamat datang, ${res.data.nama_operator}!`);
                window.location.href = resolveUrl(res.data.role === 'admin_dinas' ? 'admin/sekolah.html' : 'admin/verifikasi.html');
                return;
            }

            const nik = rawId.replace(/\D+/g, '');
            const res = window.SPMB.loginPendaftar(nik, pass);
            if (!res.ok) return showInlineAlert('form-alert', 'danger', res.error);
            const reg = window.SPMB.getPendaftaranByNik(nik);
            window.SPMB.setFlash('success', `Selamat datang, ${res.data.nama_lengkap}!`);
            window.location.href = resolveUrl(reg ? 'pendaftar/status-pendaftaran.html' : 'pendaftar/daftar-form.html');
        });
    }

    function initRegisterPage() {
        const form = document.getElementById('form-register-pendaftar');
        if (!form) return;

        form.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const nik = form.nik.value.replace(/\D+/g, '');
            const nomor_kk = form.nomor_kk.value.replace(/\D+/g, '');
            const nama_lengkap = form.nama_lengkap.value.trim();
            const password = form.password.value;
            const confirm = form.password_confirm.value;

            if (nik.length !== 16) return showInlineAlert('form-alert', 'danger', 'NIK harus terdiri dari tepat 16 digit angka.');
            if (nomor_kk.length !== 16) return showInlineAlert('form-alert', 'danger', 'Nomor KK harus terdiri dari tepat 16 digit angka.');
            if (nama_lengkap.length < 3) return showInlineAlert('form-alert', 'danger', 'Nama lengkap minimal 3 karakter.');
            if (password.length < 6) return showInlineAlert('form-alert', 'danger', 'Kata sandi minimal 6 karakter.');
            if (password !== confirm) return showInlineAlert('form-alert', 'danger', 'Konfirmasi kata sandi tidak cocok.');

            const res = window.SPMB.registerPendaftar({ nik, nomor_kk, nama_lengkap, password });
            if (!res.ok) return showInlineAlert('form-alert', 'danger', res.error);

            window.SPMB.setFlash('success', 'Akun pendaftar berhasil dibuat! Silakan lengkapi formulir pilihan sekolah.');
            window.location.href = resolveUrl('pendaftar/daftar-form.html');
        });
    }

    function initLegacyLoginForms() {
        const fp = document.getElementById('form-login-pendaftar');
        if (fp) {
            fp.addEventListener('submit', (ev) => {
                ev.preventDefault();
                const nik = fp.nik.value.replace(/\D+/g, '');
                const res = window.SPMB.loginPendaftar(nik, fp.password.value);
                if (!res.ok) return showInlineAlert('form-alert', 'danger', res.error);
                const reg = window.SPMB.getPendaftaranByNik(nik);
                window.SPMB.setFlash('success', `Selamat datang, ${res.data.nama_lengkap}!`);
                window.location.href = resolveUrl(reg ? 'pendaftar/status-pendaftaran.html' : 'pendaftar/daftar-form.html');
            });
        }

        const fo = document.getElementById('form-login-operator');
        if (fo) {
            fo.addEventListener('submit', (ev) => {
                ev.preventDefault();
                const res = window.SPMB.loginOperator(fo.email.value.trim(), fo.password.value);
                if (!res.ok) return showInlineAlert('form-alert', 'danger', res.error);
                window.SPMB.setFlash('success', `Selamat datang, ${res.data.nama_operator}!`);
                window.location.href = resolveUrl(res.data.role === 'admin_dinas' ? 'admin/sekolah.html' : 'admin/verifikasi.html');
            });
        }
    }

    window.SPMB_AUTH = {
        resolveUrl,
        requirePendaftar() {
            const u = window.SPMB.getSession();
            if (!u || u.type !== 'pendaftar') {
                window.SPMB.setFlash('warning', 'Silakan login sebagai calon siswa / orangtua terlebih dahulu.');
                window.location.href = resolveUrl('login.html');
                return null;
            }
            return u;
        },
        requireOperator() {
            const u = window.SPMB.getSession();
            if (!u || u.type !== 'operator') {
                window.SPMB.setFlash('warning', 'Silakan login sebagai Operator Sekolah atau Admin Dinas.');
                window.location.href = resolveUrl('login.html?role=operator');
                return null;
            }
            return u;
        },
    };

    document.addEventListener('DOMContentLoaded', () => {
        renderNavbar();
        renderAdminSidebar();
        renderFlash();
        initGlobalKeyboardShortcuts();
        initPasswordToggles();
        initQuickFill();
        initUnifiedLogin();
        initRegisterPage();
        initLegacyLoginForms();
    });
})();
