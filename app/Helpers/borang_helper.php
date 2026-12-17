<?php

/**
 * Pembantu medan borang portal pemohon.
 *
 * Gaya seragam, tanda wajib, nilai old() selepas ralat dan mesej ralat (session 'errors').
 * Semua medan dimatikan (disabled) apabila borang_kunci(true) — cth. permohonan telah dihantar.
 *
 * Pilihan ($o) yang disokong:
 *   wajib (bool), petunjuk (string), pemegang (placeholder), lebar (kelas grid, cth. 'sm:col-span-2'),
 *   attrs (array atribut tambahan), pilihan (array nilai => label, untuk pilih/radio),
 *   awalan / akhiran (teks kecil dalam medan, cth. 'RM' / '%'), baris (textarea), id.
 */

if (! function_exists('borang_kunci')) {
    /** Tetapkan / baca keadaan kunci borang bagi permintaan semasa. */
    function borang_kunci(?bool $kunci = null): bool
    {
        static $k = false;
        if ($kunci !== null) {
            $k = $kunci;
        }

        return $k;
    }
}

if (! function_exists('borang_ralat')) {
    function borang_ralat(string $nama): ?string
    {
        $e = session('errors');

        return is_array($e) && isset($e[$nama]) ? (string) $e[$nama] : null;
    }
}

if (! function_exists('borang_nilai')) {
    /** Nilai old() diutamakan (selepas ralat pengesahan), jika tidak nilai asal. */
    function borang_nilai(string $nama, mixed $asal = ''): string
    {
        $lama = old($nama, null, false); // pemanggil membuat esc() sendiri

        return $lama !== null ? (string) $lama : trim((string) ($asal ?? ''));
    }
}

if (! function_exists('borang_attrs')) {
    function borang_attrs(array $attrs): string
    {
        $html = '';
        foreach ($attrs as $k => $v) {
            if ($v === false || $v === null) {
                continue;
            }
            $html .= $v === true ? ' ' . esc($k, 'attr') : ' ' . esc($k, 'attr') . '="' . esc((string) $v, 'attr') . '"';
        }

        return $html;
    }
}

if (! function_exists('borang_label')) {
    function borang_label(string $id, string $label, bool $wajib, string $tag = 'label'): string
    {
        $for = $tag === 'label' ? ' for="' . esc($id, 'attr') . '"' : '';

        return '<' . $tag . $for . ' class="mb-1.5 block text-sm font-medium text-slate-700">' . esc($label)
            . ($wajib ? ' <span class="text-rose-500" aria-hidden="true">*</span>' : '') . '</' . $tag . '>';
    }
}

if (! function_exists('borang_bawah')) {
    /** Mesej ralat atau petunjuk di bawah medan. */
    function borang_bawah(string $id, ?string $ralat, ?string $petunjuk): string
    {
        if ($ralat !== null) {
            return '<p id="' . esc($id, 'attr') . '-ralat" class="mt-1.5 flex items-start gap-1 text-xs font-medium text-rose-600">'
                . '<svg class="mt-px size-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>'
                . esc($ralat) . '</p>';
        }
        if ($petunjuk !== null && $petunjuk !== '') {
            return '<p id="' . esc($id, 'attr') . '-petunjuk" class="mt-1.5 text-xs text-slate-500">' . esc($petunjuk) . '</p>';
        }

        return '';
    }
}

if (! function_exists('medan')) {
    /**
     * Medan input/textarea/select.
     *
     * @param string $jenis text|email|tel|date|wang|peratus|textarea|pilih
     */
    function medan(string $jenis, string $nama, string $label, mixed $asal = '', array $o = []): string
    {
        $id       = $o['id'] ?? 'f-' . $nama;
        $wajib    = (bool) ($o['wajib'] ?? false);
        $ralat    = borang_ralat($nama);
        $nilai    = borang_nilai($nama, $asal);
        $kunci    = borang_kunci();
        $cincin   = $ralat !== null ? 'ring-rose-300 focus:ring-rose-500' : 'ring-slate-200 focus:ring-sky-500';
        $awalan   = $o['awalan'] ?? ($jenis === 'wang' ? 'RM' : null);
        $akhiran  = $o['akhiran'] ?? ($jenis === 'peratus' ? '%' : null);
        $describe = $ralat !== null ? $id . '-ralat' : (! empty($o['petunjuk']) ? $id . '-petunjuk' : null);

        $attrs = ($o['attrs'] ?? []) + [
            'id'               => $id,
            'name'             => $nama,
            'required'         => $wajib && ! $kunci,
            'disabled'         => $kunci,
            'placeholder'      => $o['pemegang'] ?? null,
            'aria-invalid'     => $ralat !== null ? 'true' : null,
            'aria-describedby' => $describe,
        ];
        $kelas = 'medan ' . $cincin . ($awalan ? ' pl-11!' : '') . ($akhiran ? ' pr-10!' : '');

        if ($jenis === 'textarea') {
            $html = '<textarea' . borang_attrs($attrs + ['rows' => $o['baris'] ?? 3, 'class' => $kelas . ' resize-y leading-relaxed']) . '>' . esc($nilai) . '</textarea>';
        } elseif ($jenis === 'pilih') {
            $pilihan = '<option value="">' . esc($o['pemegang'] ?? '— Sila pilih —') . '</option>';
            foreach ($o['pilihan'] ?? [] as $v => $p) {
                $extra = '';
                if (is_array($p)) {
                    $extra = borang_attrs($p['attrs'] ?? []);
                    $p     = $p['label'];
                }
                $pilihan .= '<option value="' . esc((string) $v, 'attr') . '"' . ((string) $v === $nilai ? ' selected' : '') . $extra . '>' . esc($p) . '</option>';
            }
            unset($attrs['placeholder']);
            $html = '<div class="relative"><select' . borang_attrs($attrs + ['class' => $kelas . ' appearance-none pr-10']) . '>' . $pilihan . '</select>'
                . '<svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg></div>';
        } else {
            $type = match ($jenis) {
                'wang', 'peratus' => 'text',
                default           => $jenis,
            };
            if (in_array($jenis, ['wang', 'peratus'], true)) {
                $attrs += ['inputmode' => 'decimal'];
            }
            $html = '<input' . borang_attrs($attrs + ['type' => $type, 'value' => $nilai, 'class' => $kelas]) . '>';
            if ($awalan || $akhiran) {
                $html = '<div class="relative">'
                    . ($awalan ? '<span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-xs font-semibold text-slate-400">' . esc($awalan) . '</span>' : '')
                    . $html
                    . ($akhiran ? '<span class="pointer-events-none absolute inset-y-0 right-0 grid w-10 place-items-center text-xs font-semibold text-slate-400">' . esc($akhiran) . '</span>' : '')
                    . '</div>';
            }
        }

        return '<div class="' . esc($o['lebar'] ?? '', 'attr') . '"' . borang_attrs($o['bungkus'] ?? []) . '>'
            . borang_label($id, $label, $wajib) . $html . borang_bawah($id, $ralat, $o['petunjuk'] ?? null) . '</div>';
    }
}

if (! function_exists('medan_radio')) {
    /** Pilihan berbentuk butang (segmented), cth. Ya / Tidak. */
    function medan_radio(string $nama, string $label, array $pilihan, mixed $asal = '', array $o = []): string
    {
        $id    = $o['id'] ?? 'f-' . $nama;
        $wajib = (bool) ($o['wajib'] ?? false);
        $ralat = borang_ralat($nama);
        $nilai = borang_nilai($nama, $asal);
        $kunci = borang_kunci();

        $html = '<div class="flex flex-wrap gap-2" role="radiogroup" aria-labelledby="' . esc($id, 'attr') . '-label"' . ($ralat !== null ? ' aria-describedby="' . esc($id, 'attr') . '-ralat"' : '') . '>';
        foreach ($pilihan as $v => $p) {
            $html .= '<label class="pilihan-butang">'
                . '<input' . borang_attrs([
                    'type'     => 'radio',
                    'name'     => $nama,
                    'value'    => (string) $v,
                    'checked'  => (string) $v === $nilai,
                    'required' => $wajib && ! $kunci,
                    'disabled' => $kunci,
                    'class'    => 'sr-only',
                ] + ($o['attrs'] ?? [])) . '>'
                . '<span class="size-3.5 shrink-0 rounded-full border-2 border-slate-300 bg-white" aria-hidden="true"></span>'
                . esc($p) . '</label>';
        }
        $html .= '</div>';

        return '<div class="' . esc($o['lebar'] ?? '', 'attr') . '"' . borang_attrs($o['bungkus'] ?? []) . '>'
            . str_replace('<span class="mb-1.5', '<span id="' . esc($id, 'attr') . '-label" class="mb-1.5', borang_label($id, $label, $wajib, 'span'))
            . $html . borang_bawah($id, $ralat, $o['petunjuk'] ?? null) . '</div>';
    }
}

if (! function_exists('dialog_buka')) {
    /**
     * Pembuka dialog borang (tambah / kemas kini rekod). Ditutup dengan dialog_tutup().
     * Medan tersembunyi "id" diisi oleh JavaScript apabila mengemas kini.
     */
    function dialog_buka(string $id, string $tajukTambah, string $tajukKemaskini, string $tindakan, string $keterangan = ''): string
    {
        $idLama = session('buka_dialog') === $id ? (string) old('id') : '';

        return '<dialog id="' . esc($id, 'attr') . '" class="dialog-borang" aria-labelledby="' . esc($id, 'attr') . '-tajuk">'
            . '<form method="post" action="' . esc($tindakan, 'attr') . '" novalidate data-simpan="Simpan rekod ini?">'
            . csrf_field()
            . '<input type="hidden" name="id" value="' . esc($idLama, 'attr') . '" data-id-rekod>'
            . '<div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">'
            . '<div><h2 id="' . esc($id, 'attr') . '-tajuk" class="text-base font-bold text-slate-900">'
            . '<span data-tajuk-tambah' . ($idLama !== '' ? ' hidden' : '') . '>' . esc($tajukTambah) . '</span>'
            . '<span data-tajuk-kemaskini' . ($idLama === '' ? ' hidden' : '') . '>' . esc($tajukKemaskini) . '</span></h2>'
            . ($keterangan !== '' ? '<p class="mt-0.5 text-xs text-slate-500">' . esc($keterangan) . '</p>' : '')
            . '</div>'
            . '<button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">'
            . '<svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>'
            . '</button></div>'
            . '<div class="grid gap-4 p-6 sm:grid-cols-2">';
    }
}

if (! function_exists('dialog_tutup')) {
    function dialog_tutup(string $butang = 'Simpan'): string
    {
        return '</div><div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">'
            . '<button type="button" data-tutup-dialog class="btn-lembut">Batal</button>'
            . '<button type="submit" class="btn-gelap">' . esc($butang) . '</button>'
            . '</div></form></dialog>';
    }
}

if (! function_exists('butang_padam')) {
    /** Borang kecil padam rekod dengan pengesahan. */
    function butang_padam(string $tindakan, string $nama): string
    {
        return '<form method="post" action="' . esc($tindakan, 'attr') . '" data-sahkan="Padam rekod ini?" data-sahkan-teks="' . esc($nama, 'attr') . ' akan dipadam daripada permohonan." data-sahkan-butang="Ya, padam" data-memuat="Sedang memadam…">'
            . csrf_field()
            . '<button type="submit" class="grid size-8 cursor-pointer place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" aria-label="Padam ' . esc($nama, 'attr') . '" title="Padam">'
            . '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>'
            . '</button></form>';
    }
}

if (! function_exists('butang_ubah')) {
    /** Butang buka dialog kemas kini, dengan data rekod (JSON) untuk mengisi borang. */
    function butang_ubah(string $dialog, array $isi, string $nama): string
    {
        return '<button type="button" data-buka-dialog="' . esc($dialog, 'attr') . '" data-isi="' . esc((string) json_encode($isi, JSON_UNESCAPED_UNICODE), 'attr') . '"'
            . ' class="grid size-8 cursor-pointer place-items-center rounded-lg text-slate-400 transition hover:bg-sky-50 hover:text-sky-600" aria-label="Kemas kini ' . esc($nama, 'attr') . '" title="Kemas kini">'
            . '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.2 5.2l3.6 3.6M4 20l1-4.4L16.6 4a1.8 1.8 0 0 1 2.5 0l.9.9a1.8 1.8 0 0 1 0 2.5L8.4 19 4 20Z"/></svg>'
            . '</button>';
    }
}
