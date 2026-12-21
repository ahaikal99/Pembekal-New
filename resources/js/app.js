/**
 * Sistem Pendaftaran Pembekal - skrip halaman awam
 * Bergantung kepada SweetAlert2 (window.Swal), dimuatkan sebelum fail ini.
 */
(() => {
    'use strict';

    /* ---------- SweetAlert2: tema Sistem Pendaftaran Pembekal ---------- */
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

    /* ---------- Butang salin: data-salin="<pemilih elemen sumber>" ---------- */
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-salin]');
        if (!btn) return;
        const sumber = document.querySelector(btn.dataset.salin);
        if (!sumber) return;
        const target = btn.closest('dialog[open]') || 'body'; // jika tidak, mesej terlindung di belakang dialog
        try {
            await navigator.clipboard.writeText(sumber.innerText);
            Toast().fire({ target, icon: 'success', title: btn.dataset.salinMesej || 'Disalin.' });
        } catch {
            Toast().fire({ target, icon: 'error', title: 'Gagal menyalin. Sila salin secara manual.' });
        }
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
        simbol: (v) => /[^A-Za-z0-9]/.test(v),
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

    /* ---------- Carian langsung (form[data-carian-langsung]) ----------
     * Menaip (selepas jeda) atau menukar pilihan memuat semula kawasan [data-kemas-langsung]
     * (mengikut id) tanpa memuat semula halaman; URL dikemas kini supaya boleh dikongsi / dimuat semula. */
    document.querySelectorAll('form[data-carian-langsung]').forEach((borang) => {
        let pemasa;
        let pengawal;
        const muat = async () => {
            const url = new URL(borang.action, location.href);
            url.search = new URLSearchParams(new FormData(borang)).toString();
            pengawal?.abort();
            pengawal = new AbortController();
            const kawasan = document.querySelectorAll('[data-kemas-langsung][id]');
            kawasan.forEach((k) => k.setAttribute('aria-busy', 'true'));
            try {
                const res = await fetch(url, { signal: pengawal.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok || res.redirected) {
                    location.href = url;
                    return;
                }
                const dok = new DOMParser().parseFromString(await res.text(), 'text/html');
                kawasan.forEach((k) => {
                    const baru = dok.getElementById(k.id);
                    if (baru) k.replaceWith(baru);
                });
                history.replaceState(null, '', url);
            } catch (e) {
                if (e.name !== 'AbortError') location.href = url;
            } finally {
                document.querySelectorAll('[data-kemas-langsung][aria-busy]').forEach((k) => k.removeAttribute('aria-busy'));
            }
        };
        borang.addEventListener('input', (e) => {
            if (e.target.matches('input[type="search"], input[type="text"]')) {
                clearTimeout(pemasa);
                pemasa = setTimeout(muat, 350);
            }
        });
        borang.addEventListener('change', (e) => {
            if (e.target.matches('select')) {
                clearTimeout(pemasa);
                muat();
            }
        });
        borang.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(pemasa);
            muat();
        });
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

    /* ---------- Senarai pilihan bertapis (cth. kod bidang KKM) ----------
       select[data-tapis-senarai="id"] memilih kumpulan (data-induk), input[data-cari-senarai="id"] menapis teks (data-teks). */
    const kemasSenarai = (id) => {
        const senarai = document.getElementById(id);
        if (!senarai) return;
        const kumpulan = document.querySelector(`[data-tapis-senarai="${id}"]`)?.value || '';
        const cari = (document.querySelector(`[data-cari-senarai="${id}"]`)?.value || '').trim().toLowerCase();
        // data-kunci: id select (cth. gred) yang menentukan item mana "telah ditambah" (data-sedia-ada="id,id")
        const kunci = senarai.dataset.kunci ? document.getElementById(senarai.dataset.kunci)?.value || '' : null;
        let nampak = 0;
        senarai.querySelectorAll('[data-induk]').forEach((item) => {
            if (kunci !== null) {
                const ada = kunci !== '' && (item.dataset.sediaAda || '').split(',').includes(kunci);
                const kotak = item.querySelector('input[type=checkbox]');
                if (kotak && kotak.disabled !== ada) {
                    kotak.disabled = ada;
                    kotak.checked = ada;
                }
                item.querySelector('[data-lencana-ada]')?.toggleAttribute('hidden', !ada);
            }
            const padan = kumpulan !== '' && item.dataset.induk === kumpulan && (cari === '' || item.dataset.teks.includes(cari));
            item.hidden = !padan;
            if (padan) nampak++;
        });
        senarai.querySelector('[data-senarai-kosong="kategori"]')?.toggleAttribute('hidden', kumpulan !== '');
        senarai.querySelector('[data-senarai-kosong="carian"]')?.toggleAttribute('hidden', kumpulan === '' || nampak > 0);

        const dipilih = senarai.querySelectorAll('input[type=checkbox]:checked:not(:disabled)').length;
        const kiraan = document.querySelector(`[data-kiraan-pilihan="${id}"]`);
        if (kiraan) {
            kiraan.textContent = `${dipilih} ${kiraan.dataset.unit || 'dipilih'}`;
            kiraan.hidden = dipilih === 0;
        }
    };
    document.querySelectorAll('[data-tapis-senarai], [data-cari-senarai], [data-kunci-senarai]').forEach((el) => {
        const id = el.dataset.tapisSenarai || el.dataset.cariSenarai || el.dataset.kunciSenarai;
        el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', () => kemasSenarai(id));
        kemasSenarai(id);
    });
    document.querySelectorAll('[data-wajib-pilih]').forEach((senarai) => {
        senarai.addEventListener('change', () => kemasSenarai(senarai.id));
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

    /* ---------- Wajib bersyarat (data-wajib-jika="nama=nilai") ---------- */
    const kemasWajib = (borang) => {
        borang.querySelectorAll('[data-wajib-jika]').forEach((el) => {
            const [nama, nilai] = el.dataset.wajibJika.split('=');
            const medan = borang.elements.namedItem(nama);
            const semasa = medan instanceof RadioNodeList ? medan.value : medan?.value;
            el.required = semasa === nilai;
            const label = el.id ? borang.querySelector(`label[for="${CSS.escape(el.id)}"]`) : null;
            const bintang = label?.querySelector('[data-bintang-wajib]');
            if (label && el.required && !bintang) {
                label.insertAdjacentHTML('beforeend', ' <span class="text-rose-500" aria-hidden="true" data-bintang-wajib>*</span>');
            } else if (!el.required) {
                bintang?.remove();
            }
        });
    };
    document.querySelectorAll('form').forEach((borang) => {
        if (!borang.querySelector('[data-wajib-jika]')) return;
        kemasWajib(borang);
        borang.addEventListener('change', () => kemasWajib(borang));
    });

    /* ---------- Templat emel: sisip placeholder & pratonton langsung ---------- */
    document.querySelectorAll('[data-sisip]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const medan = document.getElementById(btn.dataset.sisipSasaran);
            if (!medan) return;
            medan.focus();
            medan.setRangeText(btn.dataset.sisip, medan.selectionStart, medan.selectionEnd, 'end');
            medan.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
    document.querySelectorAll('iframe[data-pratonton-emel]').forEach((iframe) => {
        const sumber = document.getElementById(iframe.dataset.sumber);
        const borang = iframe.closest('form');
        const subjek = borang?.querySelector('[data-subjek-emel]');
        const papSubjek = borang?.querySelector('[data-pratonton-subjek]');
        const contoh = JSON.parse(iframe.dataset.contoh || '{}');
        const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const isi = (teks, html) => teks.replace(/\{\{\s*([a-z_]+)\s*\}\}/g, (asal, k) => (k in contoh ? (html ? esc(contoh[k]) : contoh[k]) : asal));
        let pemasa;
        const kemas = () => {
            clearTimeout(pemasa);
            pemasa = setTimeout(() => {
                iframe.srcdoc = iframe.dataset.bingkai.replace('{{KANDUNGAN}}', () => isi(sumber.value, true));
                if (subjek && papSubjek) papSubjek.textContent = isi(subjek.value.replace(/\s+/g, ' ').trim(), false);
            }, 250);
        };
        sumber?.addEventListener('input', kemas);
        subjek?.addEventListener('input', kemas);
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
            borang.querySelectorAll('[data-wajib-pilih]').forEach((f) => kemasSenarai(f.id));
            const adaId = borang.querySelector('[data-id-rekod]')?.value !== '';
            dialog.querySelectorAll('[data-tajuk-tambah]').forEach((t) => { t.hidden = kemaskini || adaId; });
            dialog.querySelectorAll('[data-tajuk-kemaskini]').forEach((t) => { t.hidden = !(kemaskini || adaId); });
            // Medan kunci (cth. kod negeri) tidak boleh diubah semasa kemas kini
            borang.querySelectorAll('[data-kunci-kemaskini]').forEach((m) => { m.readOnly = kemaskini || adaId; });
        }
        dialog.showModal();
        dialog.querySelector('input:not([type=hidden]), select, textarea')?.focus();
    };
    document.addEventListener('click', (e) => {
        const buka = e.target.closest('[data-buka-dialog]');
        if (buka) {
            const dialog = document.getElementById(buka.dataset.bukaDialog);
            // data-perlu-tanda: kekalkan baris yang telah ditanda (borang tidak dikosongkan)
            if (dialog) bukaDialog(dialog, buka.dataset.isi ? JSON.parse(buka.dataset.isi) : (buka.dataset.perluTanda ? undefined : null));
            return;
        }
        if (e.target.closest('[data-tutup-dialog]')) e.target.closest('dialog')?.close();
    });
    document.querySelectorAll('dialog.dialog-borang').forEach((d) => {
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); }); // klik latar
    });

    /* ================================================================
       Amaran borang melalui popup
       ================================================================ */
    const escHtml = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // item: teks, atau { label, mesej } (label = nama medan)
    const senaraiHtml = (item) => '<ul class="mt-3 space-y-2 text-left">'
        + item.map((t) => {
            const isi = typeof t === 'string'
                ? escHtml(t)
                : (t.label ? `<span class="block font-semibold text-slate-700">${escHtml(t.label)}</span>` : '') + escHtml(t.mesej);
            return `<li class="flex gap-2"><span class="mt-[7px] size-1.5 shrink-0 rounded-full bg-amber-400"></span><span>${isi}</span></li>`;
        }).join('')
        + '</ul>';
    // Popup di dalam <dialog> yang terbuka (jika tidak, ia terlindung di belakang dialog)
    const sasaranPopup = (el) => el?.closest?.('dialog[open]') || 'body';
    const fokus = (el) => {
        if (!el) return;
        if (!el.matches('input, select, textarea, button, a')) el = el.querySelector('input:not([type=hidden]):not(:disabled), select, textarea') || el;
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        el.focus({ preventScroll: true });
    };

    /* ---------- Butang yang memerlukan baris ditanda (data-perlu-tanda="id borang") ---------- */
    document.querySelectorAll('[data-perlu-tanda]').forEach((butang) => {
        const borang = document.getElementById(butang.dataset.perluTanda);
        const kira = () => {
            const n = [...borang.elements].filter((el) => el.type === 'checkbox' && el.checked).length;
            butang.disabled = n === 0;
            butang.querySelector('[data-bil-tanda]').textContent = n > 0 ? ` (${n})` : '';
        };
        document.addEventListener('change', (e) => { if (e.target.form === borang) kira(); });
        // Borang lain (dalam dialog, atau borang butang itu sendiri): salin baris yang ditanda sebagai medan tersembunyi
        butang.addEventListener('click', () => {
            const salinan = (document.getElementById(butang.dataset.bukaDialog) ?? butang.form)?.querySelector('[data-salinan-tanda]');
            salinan?.replaceChildren(...[...borang.elements].filter((el) => el.type === 'checkbox' && el.checked).map((el) => {
                const i = document.createElement('input');
                Object.assign(i, { type: 'hidden', name: el.name, value: el.value });
                return i;
            }));
        });
        window.addEventListener('pageshow', kira);
        kira();
    });

    /* ---------- Cari & pilih akaun pemohon (input[data-cari-pengguna="url"]) ---------- */
    document.querySelectorAll('[data-cari-pengguna]').forEach((input) => {
        const borang = input.form;
        const hasil = borang.querySelector('[data-hasil-pengguna]');
        const hantar = borang.querySelector('[data-hantar-pengguna]');
        const mesej = (t) => { hasil.innerHTML = `<p class="py-6 text-center text-xs text-slate-500">${escHtml(t)}</p>`; };
        let pemasa;
        let pengawal;
        const cari = async () => {
            const q = input.value.trim();
            pengawal?.abort();
            hantar.disabled = true;
            if (q === '') return mesej('Taip untuk mencari akaun pemohon yang aktif.');
            pengawal = new AbortController();
            try {
                const res = await fetch(`${input.dataset.cariPengguna}?q=${encodeURIComponent(q)}`, { signal: pengawal.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok || res.redirected) throw new Error();
                const senarai = await res.json();
                if (senarai.length === 0) return mesej('Tiada akaun pemohon aktif ditemui.');
                hasil.innerHTML = senarai.map((u) => `<label class="flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2.5 ring-1 ring-slate-200 ring-inset hover:bg-slate-50 has-checked:bg-sky-50 has-checked:ring-sky-500">
                    <input type="radio" name="loid" value="${Number(u.id)}" class="size-4 accent-sky-600">
                    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold text-slate-900">${escHtml(u.nama || '—')}</span><span class="block truncate text-xs text-slate-500">${escHtml(u.emel)}</span></span>
                    <span class="text-xs text-slate-500 tabular-nums">ID ${Number(u.id)}</span></label>`).join('');
            } catch (e) {
                if (e.name !== 'AbortError') mesej('Carian gagal. Sila muat semula halaman dan cuba lagi.');
            }
        };
        input.addEventListener('input', () => { clearTimeout(pemasa); hantar.disabled = true; pemasa = setTimeout(cari, 350); });
        input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(pemasa); cari(); } });
        hasil.addEventListener('change', () => { hantar.disabled = !hasil.querySelector('input:checked'); });
    });

    /* ---------- Ruangan wajib yang masih kosong ---------- */
    const labelMedan = (el) => {
        const bersih = (t) => (t || '').replace(/\*/g, '').replace(/\s+/g, ' ').trim();
        if (el.dataset?.wajibPilih) return el.dataset.wajibPilih;
        if (el.type === 'checkbox' && el.closest('[data-wajib-pilih]')) return el.closest('[data-wajib-pilih]').dataset.wajibPilih;
        const idLabel = el.closest('[role=radiogroup]')?.getAttribute('aria-labelledby');
        if (idLabel) return bersih(document.getElementById(idLabel)?.textContent);
        if (el.id) {
            const label = document.querySelector(`label[for="${CSS.escape(el.id)}"]`);
            if (label) return bersih(label.textContent);
        }
        if (el.type === 'file') return 'Fail sijil';
        return bersih(el.closest('label')?.textContent) || el.name;
    };
    const ruanganKosong = (borang) => {
        const kosong = [];
        const radioDisemak = new Set();
        [...borang.elements].forEach((el) => {
            if (!el.required || el.disabled || el.closest('[hidden]')) return;
            let berisi;
            if (el.type === 'radio') {
                if (radioDisemak.has(el.name)) return;
                radioDisemak.add(el.name);
                berisi = [...borang.elements].some((r) => r.type === 'radio' && r.name === el.name && r.checked);
            } else if (el.type === 'checkbox') {
                berisi = el.checked;
            } else if (el.type === 'file') {
                berisi = el.files.length > 0;
            } else {
                berisi = el.value.trim() !== '';
            }
            if (!berisi) kosong.push(el);
        });
        borang.querySelectorAll('[data-wajib-pilih]').forEach((kump) => {
            if (!kump.closest('[hidden]') && !kump.querySelector('input:checked:not(:disabled)')) kosong.push(kump);
        });
        return kosong;
    };

    /** Tempoh minimum popup loading selepas pengesahan (ms). */
    const MASA_MEMUAT = 4000;

    /* ---------- Kumpulan menu sidebar pegawai (buka / tutup) ---------- */
    document.querySelectorAll('[data-kumpulan-menu] > button[aria-controls]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const senarai = document.getElementById(btn.getAttribute('aria-controls'));
            const buka = btn.getAttribute('aria-expanded') !== 'true';
            btn.setAttribute('aria-expanded', String(buka));
            if (senarai) senarai.hidden = !buka;
        });
    });

    /* ---------- Tetapan Menu: suis akses, kumpulan, pilih semua, tetapan khas ---------- */
    document.querySelectorAll('form[data-akses-menu]').forEach((borang) => {
        const suis = [...borang.querySelectorAll('input[data-menu-id]')];
        const bolehUbah = () => suis.filter((c) => !c.hasAttribute('data-dikunci'));
        const khas = borang.querySelector('[data-suis-khas]');
        const senarai = borang.querySelector('[data-senarai-menu]');
        const bilangan = borang.querySelector('[data-bilangan-menu]');
        const butangSemua = borang.querySelectorAll('[data-pilih-semua]');
        const kumpulan = [...borang.querySelectorAll('[data-kumpulan-akses]')];

        const kemaskini = () => {
            if (bilangan) bilangan.textContent = suis.filter((c) => c.checked).length;
            kumpulan.forEach((k) => {
                const anak = [...k.querySelectorAll('input[data-menu-id]')];
                const n = anak.filter((c) => c.checked).length;
                const induk = k.querySelector('[data-induk]');
                induk.checked = n === anak.length;
                induk.indeterminate = n > 0 && n < anak.length;
                induk.disabled = anak.every((c) => c.disabled);
                k.querySelector('[data-kiraan-kumpulan]').textContent = `${n}/${anak.length}`;
            });
        };
        const tukar = () => borang.dispatchEvent(new Event('change', { bubbles: true }));

        kumpulan.forEach((k) => {
            k.querySelector('[data-induk]').addEventListener('change', (e) => {
                k.querySelectorAll('input[data-menu-id]').forEach((c) => { if (!c.disabled) c.checked = e.target.checked; });
                kemaskini();
            });
        });
        butangSemua.forEach((b) => b.addEventListener('click', () => {
            bolehUbah().forEach((c) => { if (!c.disabled) c.checked = b.dataset.pilihSemua === '1'; });
            kemaskini();
            tukar();
        }));
        suis.forEach((c) => c.addEventListener('change', kemaskini));

        // Tetapan khas dimatikan: paparkan akses peranan (baca sahaja)
        if (khas) {
            const aksesPeranan = JSON.parse(khas.dataset.aksesPeranan || '[]').map(Number);
            const simpanan = new Map(suis.map((c) => [c, c.checked]));
            const guna = () => {
                const hidup = khas.checked;
                bolehUbah().forEach((c) => {
                    c.disabled = !hidup;
                    c.checked = hidup ? simpanan.get(c) : aksesPeranan.includes(Number(c.dataset.menuId));
                });
                butangSemua.forEach((b) => { b.disabled = !hidup; b.classList.toggle('opacity-50', !hidup); });
                senarai?.classList.toggle('opacity-60', !hidup);
                kemaskini();
            };
            // Ingat pilihan semasa tetapan khas hidup supaya tidak hilang bila suis ditogol
            suis.forEach((c) => c.addEventListener('change', () => { if (khas.checked) simpanan.set(c, c.checked); }));
            // Tanpa tetapan khas sedia ada, pilihan awal = akses peranan (titik mula yang munasabah)
            khas.addEventListener('change', guna);
            guna();
        }
        kemaskini();
    });

    /* ---------- Perubahan belum disimpan (form[data-pantau-ubah]) ---------- */
    let menghantar = false;
    const kotor = new Set();
    document.querySelectorAll('form[data-pantau-ubah]').forEach((borang) => {
        borang.addEventListener('input', () => kotor.add(borang));
        borang.addEventListener('change', () => kotor.add(borang));
    });

    // Fasa capture: berjalan sebelum pengesahan data-sahkan & pengendali lain
    document.addEventListener('submit', async (e) => {
        const borang = e.target;
        if (!(borang instanceof HTMLFormElement)) return;

        // 1. Ruangan wajib
        const kosong = ruanganKosong(borang);
        if (kosong.length > 0) {
            e.preventDefault();
            e.stopImmediatePropagation();
            const nama = [...new Set(kosong.map(labelMedan))];
            await Alert.fire({
                icon: 'warning',
                title: 'Sila lengkapkan ruangan wajib',
                html: senaraiHtml(nama.slice(0, 8)) + (nama.length > 8 ? `<p class="mt-2 text-xs">dan ${nama.length - 8} ruangan lagi.</p>` : ''),
                confirmButtonText: 'Baik, saya lengkapkan',
                target: sasaranPopup(borang),
            });
            fokus(kosong[0]);
            return;
        }

        // 2. Borang lain di halaman ini mempunyai perubahan yang belum disimpan
        const lain = [...kotor].filter((f) => f !== borang);
        if (lain.length > 0 && !menghantar) {
            e.preventDefault();
            e.stopImmediatePropagation();
            const { isConfirmed } = await Alert.fire({
                icon: 'warning',
                title: 'Perubahan belum disimpan',
                text: 'Maklumat yang telah anda ubah pada halaman ini belum disimpan dan akan hilang jika anda teruskan.',
                showCancelButton: true,
                confirmButtonText: 'Teruskan',
                cancelButtonText: 'Kembali',
                target: sasaranPopup(borang),
            });
            if (isConfirmed) {
                lain.forEach((f) => kotor.delete(f));
                borang.requestSubmit(e.submitter ?? undefined);
            }
            return;
        }

        // 3. Popup pengesahan (data-simpan / data-sahkan) -> popup loading -> hantar
        const soalan = borang.dataset.simpan || borang.dataset.sahkan;
        if (soalan && borang.dataset.disahkan !== '1') {
            e.preventDefault();
            e.stopImmediatePropagation();
            const simpan = borang.dataset.simpan !== undefined;
            const { isConfirmed } = await Alert.fire({
                icon: 'question',
                title: soalan,
                text: borang.dataset.sahkanTeks || (simpan ? 'Pastikan maklumat yang diisi adalah tepat sebelum disimpan.' : ''),
                showCancelButton: true,
                confirmButtonText: borang.dataset.sahkanButang || (simpan ? 'Ya, simpan' : 'Ya, teruskan'),
                target: sasaranPopup(borang),
            });
            if (!isConfirmed) return;

            Alert.fire({
                title: borang.dataset.memuat || (simpan ? 'Sedang menyimpan…' : 'Sedang diproses…'),
                text: 'Sila tunggu sebentar.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                showCloseButton: false,
                target: sasaranPopup(borang),
                didOpen: () => Swal.showLoading(),
            });
            // Halaman seterusnya memaparkan popup berjaya / gagal berdasarkan tanda ini
            if (simpan) {
                sessionStorage.setItem('paip-simpan', JSON.stringify({
                    berjaya: borang.dataset.tajukBerjaya || 'Berjaya disimpan',
                    gagal: borang.dataset.tajukGagal || 'Gagal disimpan',
                }));
            }
            borang.dataset.disahkan = '1';
            menghantar = true;
            // Popup loading dipaparkan sekurang-kurangnya MASA_MEMUAT sebelum borang dihantar
            const penghantar = e.submitter ?? undefined;
            setTimeout(() => borang.requestSubmit(penghantar), MASA_MEMUAT);
            return;
        }

        if (kotor.has(borang)) menghantar = true;
    }, true);

    // Kembali melalui butang "Back" (bfcache): tutup popup loading yang tertinggal
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            Swal.close();
            document.querySelectorAll('form[data-disahkan]').forEach((f) => { delete f.dataset.disahkan; });
            menghantar = false;
        }
    });

    // Pautan dalam sistem semasa ada perubahan belum disimpan
    document.addEventListener('click', async (e) => {
        const a = e.target.closest('a[href]');
        if (!a || kotor.size === 0 || menghantar || e.defaultPrevented) return;
        if (a.target === '_blank' || a.hasAttribute('download') || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
        if ((a.getAttribute('href') || '').startsWith('#')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;

        e.preventDefault();
        const { isConfirmed } = await Alert.fire({
            icon: 'warning',
            title: 'Perubahan belum disimpan',
            text: 'Maklumat yang telah anda ubah belum disimpan. Tinggalkan halaman ini tanpa menyimpan?',
            showCancelButton: true,
            confirmButtonText: 'Tinggalkan halaman',
            cancelButtonText: 'Kekal di halaman',
        });
        if (isConfirmed) {
            kotor.clear();
            location.href = a.href;
        }
    });

    // Tutup tab / muat semula: hanya amaran pelayar yang dibenarkan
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
            const panel = d.closest('[data-dokumen]')?.querySelector('[data-panel-ganti]');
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

    /* ---------- Notis pengumuman ----------
       data-notis="id-versi" : kunci berubah apabila notis dikemas kini, jadi notis baharu dipaparkan semula.
       Notis dalam halaman yang ditutup diingati (localStorage); popup dipaparkan sekali setiap sesi pelayar
       kecuali popup yang ditanda sentiasa dipaparkan (data-notis-sentiasa). */
    const ingatan = (stor, kunci, tetapkan) => {
        try {
            if (tetapkan) stor().setItem(kunci, '1');
            return stor().getItem(kunci) === '1';
        } catch { return false; } // storan disekat oleh pelayar
    };
    document.querySelectorAll('[data-notis-tutup]').forEach((btn) => {
        const notis = btn.closest('[data-notis]');
        const bekas = notis.closest('[data-senarai-notis]');
        const kunci = `paip-notis-${notis.dataset.notis}`;
        const buang = () => {
            notis.remove();
            if (bekas && !bekas.querySelector('[data-notis]')) bekas.remove();
        };
        if (ingatan(() => localStorage, kunci)) { buang(); return; }
        btn.addEventListener('click', () => { ingatan(() => localStorage, kunci, true); buang(); });
    });
    const paparNotisPopup = async () => {
        for (const d of document.querySelectorAll('dialog[data-notis-popup]')) {
            const kunci = `paip-notis-${d.dataset.notisPopup}`;
            const sentiasa = d.hasAttribute('data-notis-sentiasa');
            if (!sentiasa && ingatan(() => sessionStorage, kunci)) continue;
            await new Promise((selesai) => {
                d.addEventListener('close', selesai, { once: true });
                d.showModal();
            });
            if (!sentiasa) ingatan(() => sessionStorage, kunci, true);
        }
    };

    /* ---------- Mesej flash dari server ----------
       Ralat pengesahan borang, ralat & amaran -> popup; berjaya & makluman -> toast */
    // { nama medan: mesej } -> [{ label, mesej }] (label diambil daripada borang jika medan wujud)
    const ralatBorang = Object.entries(JSON.parse(document.querySelector('[data-ralat-borang]')?.dataset.ralatBorang || '{}'))
        .map(([nama, mesej]) => {
            const el = document.querySelector(`[name="${CSS.escape(nama)}"], [name="${CSS.escape(nama)}[]"]`);
            const label = el ? labelMedan(el) : '';
            return { label: label && !mesej.toLowerCase().includes(label.toLowerCase()) ? label : '', mesej };
        });
    const dialogAuto = document.getElementById(document.querySelector('[data-buka-dialog-auto]')?.dataset.bukaDialogAuto || '');
    // Tanda daripada halaman sebelumnya: borang telah dihantar melalui butang simpan
    let tajukSimpan = null; // { berjaya, gagal } jika halaman ini hasil daripada butang simpan
    try { tajukSimpan = JSON.parse(sessionStorage.getItem('paip-simpan') || 'null'); } catch { tajukSimpan = null; }
    sessionStorage.removeItem('paip-simpan');
    const selepasSimpan = tajukSimpan !== null;

    const popupFlash = [];
    const toastFlash = [];
    document.querySelectorAll('[data-flash]').forEach((el) => {
        const jenis = el.dataset.flash;
        const mesej = el.dataset.message;
        if (jenis === 'success') {
            popupFlash.push({ icon: 'success', title: selepasSimpan ? tajukSimpan.berjaya : 'Berjaya', text: mesej, timer: 2500, timerProgressBar: true });
        } else if (jenis === 'error') {
            popupFlash.push({ icon: 'error', title: selepasSimpan ? tajukSimpan.gagal : 'Tidak berjaya', text: mesej });
        } else if (jenis === 'warning') {
            popupFlash.push({ icon: 'warning', title: 'Perhatian', text: mesej });
        } else {
            toastFlash.push({ icon: jenis, title: mesej });
        }
    });
    (async () => {
        if (ralatBorang.length > 0) {
            await Alert.fire({
                icon: selepasSimpan ? 'error' : 'warning',
                title: selepasSimpan ? tajukSimpan.gagal : (ralatBorang.length === 1 ? 'Sila semak semula' : `Terdapat ${ralatBorang.length} perkara yang perlu dibetulkan`),
                html: (selepasSimpan ? `<p>Terdapat ${ralatBorang.length} perkara yang perlu dibetulkan:</p>` : '') + senaraiHtml(ralatBorang),
                confirmButtonText: 'Baik, saya betulkan',
            });
        }
        for (const p of popupFlash) await Alert.fire(p);
        toastFlash.forEach((t) => Toast().fire(t));
        await paparNotisPopup();

        // Selepas popup ditutup: buka semula dialog yang gagal disimpan & fokus ke medan pertama yang salah
        if (dialogAuto) bukaDialog(dialogAuto, undefined);
        fokus((dialogAuto || document).querySelector('[aria-invalid="true"]'));
    })();
})();

/* ---------- Senarai semak dokumen: "Tandakan semua Ya", "Ikut pemohon" & kemajuan langsung ---------- */
(() => {
    const tetapkan = (borang, pilih) => {
        borang.querySelectorAll('input[type="radio"][name^="semakan["]').forEach((r) => {
            const nilai = pilih(r);
            if (nilai !== null && r.value === nilai) r.checked = true;
        });
        borang.dispatchEvent(new Event('change', { bubbles: true }));
    };

    document.addEventListener('click', (e) => {
        const semua = e.target.closest('[data-tanda-semua]');
        const ikut = e.target.closest('[data-tanda-pemohon]');
        const borang = (semua || ikut)?.closest('form');
        if (!borang) return;
        if (semua) tetapkan(borang, () => semua.dataset.tandaSemua);
        // Ikut jawapan pemohon (hanya bagi dokumen yang dijawab pemohon)
        if (ikut) tetapkan(borang, (r) => r.closest('[data-item-semak]')?.dataset.pemohon || null);
    });

    // Kemajuan langsung (borang [data-semak-kaunter])
    const kemas = (borang) => {
        let ya = 0, tidak = 0, beza = 0;
        const item = borang.querySelectorAll('[data-item-semak]');
        item.forEach((li) => {
            const pilih = li.querySelector('input[type="radio"]:checked');
            const v = pilih ? pilih.value : '';
            li.dataset.jawapan = v === '1' ? 'ya' : v === '0' ? 'tidak' : '';
            if (v !== '') {
                li.removeAttribute('data-ralat-semak');
                li.querySelector('[data-ralat-teks]')?.remove();
            }
            if (v === '1') ya++;
            if (v === '0') tidak++;
            const berbeza = v !== '' && ['0', '1'].includes(li.dataset.pemohon) && v !== li.dataset.pemohon;
            if (berbeza) beza++;
            const tanda = li.querySelector('[data-beza]');
            if (tanda) tanda.hidden = !berbeza;
        });
        borang.querySelectorAll('[data-bahagian-semak]').forEach((b) => {
            const ditandaBhg = b.querySelectorAll('[data-item-semak] input[type="radio"]:checked').length;
            const jumlahBhg = b.querySelectorAll('[data-item-semak]').length || 1;
            b.querySelectorAll('[data-kiraan-bahagian]').forEach((k) => { k.textContent = ditandaBhg; });
            const barBhg = b.querySelector('[data-bar-bahagian]');
            if (barBhg) barBhg.style.width = `${(ditandaBhg / jumlahBhg) * 100}%`;
            b.toggleAttribute('data-lengkap', ditandaBhg === jumlahBhg);
        });
        const jumlah = item.length, ditanda = ya + tidak;
        const set = (sel, teks) => borang.querySelectorAll(sel).forEach((el) => { el.textContent = teks; });
        set('[data-kiraan-ya]', ya);
        set('[data-kiraan-tidak]', tidak);
        set('[data-kiraan-belum]', jumlah - ditanda);
        set('[data-kiraan-ditanda]', ditanda);
        document.querySelectorAll('[data-kiraan-tab-semak]').forEach((el) => { el.textContent = ditanda; });
        set('[data-kiraan-beza]', beza);
        borang.querySelectorAll('[data-ringkasan-beza]').forEach((el) => { el.hidden = beza === 0; });
        borang.toggleAttribute('data-siap', jumlah > 0 && ditanda === jumlah);
        // Sah Terima hanya dibenarkan bila semua dokumen telah ditanda
        borang.querySelectorAll('[data-perlu-siap]').forEach((b) => {
            b.disabled = ditanda !== jumlah;
            b.title = b.disabled ? 'Tandakan semua dokumen terlebih dahulu' : '';
        });
        borang.querySelectorAll('[data-mesej-belum]').forEach((el) => { el.hidden = ditanda === jumlah; });
        borang.querySelectorAll('[data-mesej-siap]').forEach((el) => { el.hidden = ditanda !== jumlah; });
        const bar = borang.querySelector('[data-bar-semak]');
        if (bar && jumlah > 0) {
            bar.setAttribute('aria-valuenow', ditanda);
            const cincin = bar.querySelector('[data-cincin]');
            if (cincin) cincin.setAttribute('stroke-dashoffset', (Number(cincin.dataset.cincin) * (1 - ditanda / jumlah)).toFixed(2));
            const barYa = bar.querySelector('[data-bar-ya]');
            const barTidak = bar.querySelector('[data-bar-tidak]');
            if (barYa) barYa.style.width = `${(ya / jumlah) * 100}%`;
            if (barTidak) barTidak.style.width = `${(tidak / jumlah) * 100}%`;
        }
    };
    document.querySelectorAll('form[data-semak-kaunter]').forEach((borang) => {
        borang.addEventListener('change', () => kemas(borang));
        kemas(borang);
    });

    document.querySelector('[data-ralat-semak]')?.scrollIntoView({ block: 'center' });
})();

/* ---------- Tab halaman (semakan permohonan): #hash, Sebelumnya/Seterusnya, kekunci anak panah ---------- */
(() => {
    const kumpulan = document.querySelector('[data-tab-kumpulan]');
    if (!kumpulan) return;
    const tabs = [...kumpulan.querySelectorAll('[role="tab"][data-tab]')];
    const panel = (k) => document.getElementById(`panel-${k}`);
    const mula = document.getElementById('mula-tab');

    const aktifkan = (kunci, sasaran = null) => {
        if (!panel(kunci)) return;
        tabs.forEach((t) => {
            const ya = t.dataset.tab === kunci;
            t.setAttribute('aria-selected', ya ? 'true' : 'false');
            t.tabIndex = ya ? 0 : -1;
            panel(t.dataset.tab).hidden = !ya;
        });
        tabs.find((t) => t.dataset.tab === kunci)?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        if (sasaran) {
            sasaran.scrollIntoView({ block: 'start' });
        } else if (mula && mula.getBoundingClientRect().top < 0) {
            mula.scrollIntoView({ block: 'start', behavior: 'smooth' });
        }
    };
    const pergi = (kunci) => {
        aktifkan(kunci);
        history.replaceState(null, '', `#${kunci}`);
    };
    const dariHash = () => {
        const id = decodeURIComponent(location.hash.slice(1));
        if (!id) return null;
        if (panel(id)) return { kunci: id, el: null };
        const el = document.getElementById(id);
        const p = el?.closest('[data-tab-panel]');
        return p ? { kunci: p.dataset.tabPanel, el } : null;
    };

    tabs.forEach((t) => t.addEventListener('click', () => pergi(t.dataset.tab)));
    kumpulan.addEventListener('keydown', (e) => {
        const i = tabs.indexOf(document.activeElement);
        if (i < 0) return;
        const baru = { ArrowRight: i + 1, ArrowDown: i + 1, ArrowLeft: i - 1, ArrowUp: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (baru === undefined) return;
        e.preventDefault();
        const t = tabs[(baru + tabs.length) % tabs.length];
        pergi(t.dataset.tab);
        t.focus();
    });
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-tab-pergi]');
        if (b) pergi(b.dataset.tabPergi);
    });
    // Tatal ke sasaran #hash kecuali ia bahagian pertama panel (cukup tunjuk tab dari atas)
    const tatalKe = (h) => (h.el && h.el !== panel(h.kunci).querySelector('section') ? h.el : null);
    window.addEventListener('hashchange', () => {
        const h = dariHash();
        if (h) aktifkan(h.kunci, tatalKe(h));
    });

    // Awal: ralat senarai semak > #hash > tab lalai pelayan
    const ralat = document.querySelector('[data-ralat-semak]');
    const h = dariHash();
    if (ralat) {
        aktifkan(ralat.closest('[data-tab-panel]')?.dataset.tabPanel);
        ralat.scrollIntoView({ block: 'center' });
    } else if (h) {
        aktifkan(h.kunci, tatalKe(h));
    }
})();

/* ---------- Penunjuk kemajuan semakan: tanda bahagian "telah disemak" (disimpan dalam pelayar) ---------- */
(() => {
    const kad = document.querySelector('[data-kemajuan-semakan]');
    if (!kad) return;
    const kunci = kad.dataset.kemajuanSemakan;
    const jumlah = Number(kad.dataset.jumlah) || 1;
    const butang = [...document.querySelectorAll('[data-tanda-bahagian]')];
    let tanda;
    try {
        tanda = new Set(JSON.parse(localStorage.getItem(kunci) || '[]'));
    } catch {
        tanda = new Set();
    }
    if (kad.dataset.auto) tanda.add(kad.dataset.auto);

    const kemas = () => {
        butang.forEach((b) => b.setAttribute('aria-pressed', tanda.has(b.dataset.tandaBahagian) ? 'true' : 'false'));
        document.querySelectorAll('[role="tab"][data-tab]').forEach((t) => t.toggleAttribute('data-disemak', tanda.has(t.dataset.tab)));
        const bil = butang.filter((b) => tanda.has(b.dataset.tandaBahagian)).length;
        kad.querySelector('[data-kemajuan-bil]').textContent = bil;
        kad.querySelector('[data-kemajuan-bar]').style.width = `${Math.round((bil / jumlah) * 100)}%`;
        kad.toggleAttribute('data-lengkap', bil >= jumlah);
    };
    butang.forEach((b) =>
        b.addEventListener('click', () => {
            const k = b.dataset.tandaBahagian;
            tanda.has(k) ? tanda.delete(k) : tanda.add(k);
            try {
                localStorage.setItem(kunci, JSON.stringify([...tanda]));
            } catch {
                /* storan tidak tersedia */
            }
            kemas();
        })
    );
    kemas();
})();
