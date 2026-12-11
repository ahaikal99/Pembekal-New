/**
 * Sistem Pembekal - skrip halaman awam
 * Bergantung kepada SweetAlert2 (window.Swal), dimuatkan sebelum fail ini.
 */
(() => {
    'use strict';

    /* ---------- SweetAlert2: tema Sistem Pembekal ---------- */
    // Butang & elemen digayakan oleh CSS (resources/css/app.css, bahagian "SweetAlert2")
    const Alert = Swal.mixin({
        buttonsStyling: false,
        reverseButtons: true,
        showCloseButton: true,
        closeButtonHtml: '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.3 5.2a.75.75 0 0 0-1.06 1.06L8.94 10l-3.7 3.7a.75.75 0 1 0 1.06 1.06L10 11.06l3.7 3.7a.75.75 0 1 0 1.06-1.06L11.06 10l3.7-3.7a.75.75 0 0 0-1.06-1.06L10 8.94 6.3 5.2Z"/></svg>',
        confirmButtonText: 'Baik',
        cancelButtonText: 'Batal',
        customClass: {
            container: 'paip-swal-latar',
            popup: 'paip-swal',
            icon: 'paip-swal-ikon',
            title: 'paip-swal-tajuk',
            htmlContainer: 'paip-swal-teks',
            actions: 'paip-swal-tindakan',
            confirmButton: 'paip-swal-butang paip-swal-sahkan',
            cancelButton: 'paip-swal-butang paip-swal-batal',
            denyButton: 'paip-swal-butang paip-swal-tolak',
            closeButton: 'paip-swal-tutup',
            input: 'paip-swal-input',
            validationMessage: 'paip-swal-ralat',
        },
    });

    const Toast = () => Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        showCloseButton: true,
        closeButtonHtml: '&times;',
        timer: 4500,
        timerProgressBar: true,
        customClass: {
            container: 'paip-toast-bekas',
            popup: 'paip-toast',
            title: 'paip-toast-tajuk',
            icon: 'paip-toast-ikon',
            closeButton: 'paip-toast-tutup',
            timerProgressBar: 'paip-toast-masa',
        },
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });

    // Untuk kegunaan halaman lain
    window.PaipAlert = Alert;
    window.PaipToast = Toast;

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
        Alert.fire({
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

    /* ---------- Pengira aksara (data-kiraan-untuk="id-medan") ---------- */
    document.querySelectorAll('[data-kiraan-untuk]').forEach((label) => {
        const medan = document.getElementById(label.dataset.kiraanUntuk);
        if (!medan) return;
        const maks = Number(medan.getAttribute('maxlength')) || 0;
        const kemaskini = () => { label.textContent = `${medan.value.length}/${maks}`; };
        medan.addEventListener('input', kemaskini);
        kemaskini();
    });

    /* ---------- Zon lampiran: seret & lepas, pilih fail, tampal screenshot ---------- */
    document.querySelectorAll('[data-zon-lampiran]').forEach((zon) => {
        const input = zon.querySelector('input[type="file"]');
        const zonLepas = zon.querySelector('[data-zon-lepas]');
        const senarai = zon.querySelector('[data-senarai-lampiran]');
        if (!input || !zonLepas || !senarai || typeof DataTransfer === 'undefined') return;

        const maksFail = Number(zon.dataset.maksFail) || 3;
        const maksSaiz = Number(zon.dataset.maksSaiz) || 5 * 1024 * 1024;
        const jenisSah = ['image/png', 'image/jpeg', 'application/pdf'];
        let fail = [];

        const amaran = (mesej) => window.PaipToast?.().fire({ icon: 'warning', title: mesej });
        const saiz = (b) => (b < 1024 * 1024 ? `${Math.max(1, Math.round(b / 1024))} KB` : `${(b / 1024 / 1024).toFixed(1)} MB`);

        const segerak = () => {
            const dt = new DataTransfer();
            fail.forEach((f) => dt.items.add(f));
            input.files = dt.files;
        };

        const papar = () => {
            senarai.querySelectorAll('img[src^="blob:"]').forEach((img) => URL.revokeObjectURL(img.src));
            senarai.replaceChildren();
            fail.forEach((f, i) => {
                const li = document.createElement('li');
                li.className = 'group relative overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200';

                let pratonton;
                if (f.type.startsWith('image/')) {
                    pratonton = document.createElement('img');
                    pratonton.src = URL.createObjectURL(f);
                    pratonton.alt = f.name;
                    pratonton.className = 'aspect-[4/3] w-full bg-slate-50 object-cover';
                } else {
                    pratonton = document.createElement('span');
                    pratonton.className = 'grid aspect-[4/3] w-full place-items-center bg-red-50 text-sm font-bold text-red-500';
                    pratonton.textContent = 'PDF';
                }

                const info = document.createElement('span');
                info.className = 'block border-t border-slate-100 px-3 py-2';
                const nama = document.createElement('span');
                nama.className = 'block truncate text-xs font-medium text-slate-700';
                nama.textContent = f.name;
                const ukuran = document.createElement('span');
                ukuran.className = 'block text-[11px] text-slate-400';
                ukuran.textContent = saiz(f.size);
                info.append(nama, ukuran);

                const buang = document.createElement('button');
                buang.type = 'button';
                buang.className = 'absolute top-2 right-2 grid size-7 place-items-center rounded-full bg-white/90 text-slate-500 shadow ring-1 ring-slate-200 transition hover:bg-red-500 hover:text-white cursor-pointer';
                buang.setAttribute('aria-label', `Buang ${f.name}`);
                buang.innerHTML = '<svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.3 5.2a.75.75 0 0 0-1.06 1.06L8.94 10l-3.7 3.7a.75.75 0 1 0 1.06 1.06L10 11.06l3.7 3.7a.75.75 0 1 0 1.06-1.06L11.06 10l3.7-3.7a.75.75 0 0 0-1.06-1.06L10 8.94 6.3 5.2Z"/></svg>';
                buang.addEventListener('click', () => { fail.splice(i, 1); segerak(); papar(); });

                li.append(pratonton, info, buang);
                senarai.append(li);
            });
        };

        const tambah = (senaraiBaru) => {
            for (const f of senaraiBaru) {
                if (fail.length >= maksFail) { amaran(`Maksimum ${maksFail} lampiran sahaja.`); break; }
                if (!jenisSah.includes(f.type)) { amaran(`"${f.name}" bukan fail PNG, JPG atau PDF.`); continue; }
                if (f.size > maksSaiz) { amaran(`"${f.name}" melebihi had 5MB.`); continue; }
                fail.push(f);
            }
            segerak();
            papar();
        };

        input.addEventListener('change', () => { const baru = [...input.files]; segerak(); tambah(baru); });

        ['dragenter', 'dragover'].forEach((ev) => zonLepas.addEventListener(ev, (e) => { e.preventDefault(); zonLepas.dataset.seret = ''; }));
        ['dragleave', 'drop'].forEach((ev) => zonLepas.addEventListener(ev, (e) => { e.preventDefault(); delete zonLepas.dataset.seret; }));
        zonLepas.addEventListener('drop', (e) => tambah([...(e.dataTransfer?.files || [])]));

        // Tampal screenshot dari papan klip (Ctrl+V / Cmd+V) di mana-mana dalam halaman
        document.addEventListener('paste', (e) => {
            const imej = [...(e.clipboardData?.items || [])]
                .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
                .map((item) => item.getAsFile())
                .filter(Boolean)
                .map((f, i) => new File([f], `screenshot-${new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-')}${i ? '-' + i : ''}.png`, { type: f.type }));
            if (imej.length === 0) return;
            e.preventDefault();
            tambah(imej);
            window.PaipToast?.().fire({ icon: 'success', title: 'Screenshot ditambah sebagai lampiran.' });
        });
    });

    /* ---------- Pengesahan sebelum hantar borang (data-sahkan="Soalan?") ---------- */
    document.querySelectorAll('form[data-sahkan]').forEach((borang) => {
        borang.addEventListener('submit', async (e) => {
            if (borang.dataset.disahkan === '1') return;
            e.preventDefault();
            const { isConfirmed } = await Alert.fire({
                icon: 'question',
                title: borang.dataset.sahkan,
                text: borang.dataset.sahkanTeks || '',
                showCancelButton: true,
                confirmButtonText: borang.dataset.sahkanButang || 'Ya, teruskan',
            });
            if (isConfirmed) {
                borang.dataset.disahkan = '1';
                borang.requestSubmit();
            }
        });
    });

    /* ---------- Huruf besar automatik untuk semua medan teks ----------
       Dikecualikan: e-mel, kata laluan, nombor, fail, URL, tersembunyi,
       dan mana-mana medan bertanda data-tanpa-huruf-besar. */
    const JENIS_HURUF_BESAR = new Set(['text', 'search', 'tel', '']);
    const perluHurufBesar = (el) =>
        el instanceof HTMLElement &&
        !el.readOnly && !el.disabled &&
        !el.closest('[data-tanpa-huruf-besar]') &&
        (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && JENIS_HURUF_BESAR.has((el.getAttribute('type') || '').toLowerCase())));

    const keHurufBesar = (el) => {
        const besar = el.value.toLocaleUpperCase('ms-MY');
        if (besar === el.value) return;
        const { selectionStart: mula, selectionEnd: akhir } = el;
        el.value = besar;
        if (document.activeElement === el) {
            try { el.setSelectionRange(mula, akhir); } catch { /* sesetengah jenis input tiada pemilihan */ }
        }
    };
    // Nilai sedia ada dipaparkan dalam huruf besar sebaik halaman dimuatkan
    document.querySelectorAll('form input, form textarea').forEach((el) => {
        if (perluHurufBesar(el)) keHurufBesar(el);
    });

    document.addEventListener('input', (e) => {
        if (e.isComposing || !perluHurufBesar(e.target)) return;
        keHurufBesar(e.target);
    });
    // Jaminan terakhir semasa hantar (cth. nilai diisi oleh autofill pelayar)
    document.addEventListener('submit', (e) => {
        e.target.querySelectorAll?.('input, textarea').forEach((el) => {
            if (perluHurufBesar(el)) keHurufBesar(el);
        });
    }, true);

    /* ================================================================
       Borang permohonan
       ================================================================ */

    /* ---------- Senarai pilihan bergantung (data-tapis-sasaran="id-select-anak") ----------
       Pilihan anak bertanda data-induk="nilai-induk" hanya dipaparkan bagi induk yang dipilih. */
    const tapis = (induk) => {
        const anak = document.getElementById(induk.dataset.tapisSasaran);
        if (!anak) return;
        anak.querySelectorAll('option[data-induk]').forEach((opt) => {
            const padan = induk.value !== '' && opt.dataset.induk === induk.value;
            opt.hidden = !padan;
            opt.disabled = !padan;
        });
        if (anak.selectedOptions[0]?.disabled) anak.value = '';
    };
    document.querySelectorAll('select[data-tapis-sasaran]').forEach((s) => {
        tapis(s);
        s.addEventListener('change', () => tapis(s));
    });

    /* ---------- Papar bersyarat (data-tunjuk-jika="nama=nilai") ---------- */
    const kemasTunjuk = (borang) => {
        borang.querySelectorAll('[data-tunjuk-jika]').forEach((el) => {
            const [nama, nilai] = el.dataset.tunjukJika.split('=');
            const medan = borang.elements.namedItem(nama);
            const semasa = medan instanceof RadioNodeList ? medan.value : medan?.value;
            el.hidden = semasa !== nilai;
        });
    };
    document.querySelectorAll('form').forEach((borang) => {
        if (!borang.querySelector('[data-tunjuk-jika]')) return;
        kemasTunjuk(borang);
        borang.addEventListener('change', () => kemasTunjuk(borang));
    });

    /* ---------- Salin alamat syarikat ke alamat perniagaan ---------- */
    document.querySelectorAll('[data-salin-alamat]').forEach((kotak) => {
        const borang = kotak.form;
        const sasaran = [...borang.querySelectorAll('[data-salin-dari]')];
        const salin = () => {
            // Negeri disalin & ditapis dahulu (susunan DOM), kemudian bandar ditetapkan semula
            sasaran.forEach((el) => {
                el.value = document.getElementById(el.dataset.salinDari)?.value ?? '';
                if (el.dataset.tapisSasaran) tapis(el);
            });
            sasaran.filter((el) => el.tagName === 'SELECT').forEach((el) => {
                el.value = document.getElementById(el.dataset.salinDari)?.value ?? '';
            });
        };
        // Tandakan jika alamat sudah sama semasa dimuatkan
        kotak.checked = sasaran.length > 0 && sasaran.every((el) => el.value !== '' && el.value === document.getElementById(el.dataset.salinDari)?.value);
        kotak.addEventListener('change', () => { if (kotak.checked) { salin(); borang.dispatchEvent(new Event('input', { bubbles: true })); } });
        borang.addEventListener('input', (e) => { if (kotak.checked && !e.target.dataset.salinDari) salin(); });
        borang.addEventListener('change', (e) => {
            if (kotak.checked && e.target.dataset.salinDari) kotak.checked = false; // diubah sendiri
            else if (kotak.checked) salin();
        });
    });

    /* ---------- Dialog borang (data-buka-dialog="id", data-isi='{"medan":"nilai"}') ---------- */
    const bukaDialog = (dialog, isi) => {
        const borang = dialog.querySelector('form');
        if (borang) {
            const kemaskini = !!isi;
            if (isi) {
                borang.reset();
                Object.entries(isi).forEach(([nama, nilai]) => {
                    const el = borang.elements.namedItem(nama);
                    if (el) el.value = nilai ?? '';
                });
                borang.querySelectorAll('select[data-tapis-sasaran]').forEach((s) => tapis(s));
                Object.entries(isi).forEach(([nama, nilai]) => {
                    const el = borang.elements.namedItem(nama);
                    if (el instanceof HTMLSelectElement) el.value = nilai ?? '';
                });
            } else if (isi === null) {
                borang.reset();
                borang.querySelectorAll('[data-id-rekod]').forEach((i) => { i.value = ''; });
                borang.querySelectorAll('select[data-tapis-sasaran]').forEach((s) => tapis(s));
            }
            const adaId = borang.querySelector('[data-id-rekod]')?.value !== '';
            dialog.querySelectorAll('[data-tajuk-tambah]').forEach((t) => { t.hidden = kemaskini || adaId; });
            dialog.querySelectorAll('[data-tajuk-kemaskini]').forEach((t) => { t.hidden = !(kemaskini || adaId); });
        }
        dialog.showModal();
        dialog.querySelector('input:not([type=hidden]), select, textarea')?.focus();
    };
    document.addEventListener('click', (e) => {
        const buka = e.target.closest('[data-buka-dialog]');
        if (buka) {
            const dialog = document.getElementById(buka.dataset.bukaDialog);
            if (dialog) bukaDialog(dialog, buka.dataset.isi ? JSON.parse(buka.dataset.isi) : null);
            return;
        }
        if (e.target.closest('[data-tutup-dialog]')) e.target.closest('dialog')?.close();
    });
    document.querySelectorAll('dialog.dialog-borang').forEach((d) => {
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); }); // klik latar
    });
    const auto = document.querySelector('[data-buka-dialog-auto]');
    if (auto) {
        const dialog = document.getElementById(auto.dataset.bukaDialogAuto);
        if (dialog) bukaDialog(dialog, undefined); // kekalkan nilai lama selepas ralat
    }

    /* ---------- Amaran perubahan belum disimpan (form[data-pantau-ubah]) ---------- */
    let menghantar = false;
    const kotor = new Set();
    document.querySelectorAll('form[data-pantau-ubah]').forEach((borang) => {
        borang.addEventListener('input', () => kotor.add(borang));
        borang.addEventListener('change', () => kotor.add(borang));
    });
    document.addEventListener('submit', (e) => {
        if (kotor.has(e.target)) menghantar = true;
    });
    window.addEventListener('beforeunload', (e) => {
        if (kotor.size > 0 && !menghantar) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    /* ---------- Nama fail dipilih ---------- */
    document.querySelectorAll('input[type=file][data-pilih-fail]').forEach((input) => {
        input.addEventListener('change', () => {
            const label = input.closest('label')?.querySelector('[data-nama-fail]');
            if (label) label.textContent = input.files[0]?.name || 'Pilih fail sijil';
        });
    });

    /* ---------- "Tiada tarikh tamat" mematikan medan tarikh ---------- */
    document.querySelectorAll('[data-tiada-tarikh]').forEach((kotak) => {
        const tarikh = document.getElementById(kotak.dataset.tiadaTarikh);
        const kemas = () => { if (tarikh) { tarikh.disabled = kotak.checked; if (kotak.checked) tarikh.value = ''; } };
        kotak.addEventListener('change', kemas);
        kemas();
    });

    /* ---------- Panel "Ganti" sijil ---------- */
    document.querySelectorAll('details[data-ganti]').forEach((d) => {
        d.addEventListener('toggle', () => {
            const panel = d.closest('article')?.querySelector('[data-panel-ganti]');
            if (panel) panel.hidden = !d.open;
        });
    });

    /* ---------- Pembilang senarai semak ---------- */
    document.querySelectorAll('[data-kumpulan-semak]').forEach((kump) => {
        const lencana = kump.querySelector('[data-kiraan-semak]');
        const kemas = () => {
            const jumlah = Number(lencana.dataset.jumlah);
            const dijawab = new Set([...kump.querySelectorAll('input[type=radio]:checked')].map((r) => r.name)).size;
            lencana.textContent = `${dijawab}/${jumlah} dijawab`;
            lencana.classList.toggle('bg-emerald-50', dijawab === jumlah);
            lencana.classList.toggle('text-emerald-700', dijawab === jumlah);
            lencana.classList.toggle('bg-slate-100', dijawab !== jumlah);
            lencana.classList.toggle('text-slate-600', dijawab !== jumlah);
        };
        kump.addEventListener('change', kemas);
    });

    /* ---------- Mesej flash dari server ---------- */
    document.querySelectorAll('[data-flash]').forEach((el) => {
        Toast().fire({ icon: el.dataset.flash, title: el.dataset.message });
    });
})();
