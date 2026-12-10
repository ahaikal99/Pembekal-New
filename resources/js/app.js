/**
 * Sistem Pembekal - skrip halaman awam
 * Bergantung kepada SweetAlert2 (window.Swal), dimuatkan sebelum fail ini.
 */
(() => {
    'use strict';

    const Toast = () => Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
    });

    /* ---------- Header: tukar gaya bila skrol ---------- */
    const header = document.querySelector('[data-header]');
    const onScroll = () => {
        if (!header) return;
        const scrolled = window.scrollY > 24;
        header.classList.toggle('bg-brand-950/90', scrolled);
        header.classList.toggle('backdrop-blur-lg', scrolled);
        header.classList.toggle('shadow-lg', scrolled);
        header.classList.toggle('shadow-black/10', scrolled);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* ---------- Menu mudah alih ---------- */
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.hidden;
            menu.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            header?.classList.toggle('bg-brand-950', open);
        });
        menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }));
    }

    /* ---------- Animasi muncul semasa skrol ---------- */
    const revealEls = document.querySelectorAll('[data-reveal]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if ('IntersectionObserver' in window && !reduceMotion) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach((el) => {
            el.classList.add('reveal');
            io.observe(el);
        });
    }

    /* ---------- Fungsi yang belum tersedia ---------- */
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-swal="coming-soon"]');
        if (!el) return;
        e.preventDefault();
        Swal.fire({
            icon: 'info',
            title: 'Akan dibuka tidak lama lagi',
            text: `${el.dataset.feature || 'Fungsi ini'} sedang dalam pembangunan dan akan dibuka tidak lama lagi.`,
            confirmButtonText: 'Baik',
        });
    });

    /* ---------- Menu dropdown (menu pengguna) ---------- */
    document.querySelectorAll('[data-dropdown]').forEach((wrap) => {
        const btn = wrap.querySelector('[data-dropdown-toggle]');
        const panel = wrap.querySelector('[data-dropdown-menu]');
        if (!btn || !panel) return;
        const items = () => [...panel.querySelectorAll('[role="menuitem"]')];
        const tutup = (fokusButang = false) => {
            panel.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            if (fokusButang) btn.focus();
        };
        const buka = () => {
            panel.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            items()[0]?.focus();
        };
        btn.addEventListener('click', () => (panel.hidden ? buka() : tutup()));
        document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) tutup(); });
        wrap.addEventListener('keydown', (e) => {
            if (panel.hidden) return;
            const senarai = items();
            const idx = senarai.indexOf(document.activeElement);
            if (e.key === 'Escape') { e.preventDefault(); tutup(true); }
            if (e.key === 'ArrowDown') { e.preventDefault(); senarai[(idx + 1) % senarai.length]?.focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); senarai[(idx - 1 + senarai.length) % senarai.length]?.focus(); }
        });
        panel.addEventListener('click', (e) => { if (e.target.closest('[data-swal]')) tutup(); });
    });

    /* ---------- Tunjuk / sembunyi kata laluan ---------- */
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        btn.addEventListener('click', () => {
            const tunjuk = input.type === 'password';
            input.type = tunjuk ? 'text' : 'password';
            btn.setAttribute('aria-label', tunjuk ? 'Sembunyi kata laluan' : 'Tunjuk kata laluan');
            btn.querySelector('[data-eye]')?.classList.toggle('hidden', tunjuk);
            btn.querySelector('[data-eye-off]')?.classList.toggle('hidden', !tunjuk);
        });
    });

    /* ---------- Penunjuk syarat kata laluan ---------- */
    const syarat = {
        length: (v) => v.length >= 8,
        upper: (v) => /[A-Z]/.test(v),
        lower: (v) => /[a-z]/.test(v),
        digit: (v) => /[0-9]/.test(v),
    };
    document.querySelectorAll('[data-password-strength]').forEach((input) => {
        const senarai = document.getElementById(input.dataset.passwordStrength);
        if (!senarai) return;
        const kemaskini = () => {
            senarai.querySelectorAll('[data-rule]').forEach((li) => {
                const lulus = syarat[li.dataset.rule]?.(input.value) ?? false;
                li.classList.toggle('text-emerald-600', lulus);
                li.classList.toggle('text-slate-500', !lulus);
                const titik = li.querySelector('span');
                titik?.classList.toggle('bg-emerald-500', lulus);
                titik?.classList.toggle('bg-slate-300', !lulus);
            });
        };
        input.addEventListener('input', kemaskini);
        kemaskini();
    });

    /* ---------- Petunjuk format ikut pilihan (cth. jenis pendaftaran) ---------- */
    document.querySelectorAll('select[data-petunjuk-sasaran]').forEach((select) => {
        const sasaran = document.getElementById(select.dataset.petunjukSasaran);
        if (!sasaran) return;
        const kemaskini = () => {
            const teks = select.selectedOptions[0]?.dataset.petunjuk || '';
            sasaran.textContent = teks;
            sasaran.hidden = teks === '';
        };
        select.addEventListener('change', kemaskini);
        kemaskini();
    });

    /* ---------- Mesej flash dari server ---------- */
    document.querySelectorAll('[data-flash]').forEach((el) => {
        Toast().fire({ icon: el.dataset.flash, title: el.dataset.message });
    });
})();
