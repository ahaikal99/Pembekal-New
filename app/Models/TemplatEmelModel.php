<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Templat emel automatik (menu "Templat Emel", ID 22).
 *
 * Jadual & kunci templat SAMA dengan sistem lama (Pembekal-main, Email_template_model):
 *   portal_email_templates (template_key PK, subject, body_html, is_active, updated_by, updated_at)
 * Placeholder berbentuk {{nama}}. Lihat db_change.txt [9].
 */
class TemplatEmelModel extends Model
{
    protected $table      = 'portal_email_templates';
    protected $primaryKey = 'template_key';
    protected $returnType = 'array';

    /** Placeholder yang disokong dan contoh nilai untuk pratonton. */
    public const PLACEHOLDER = [
        'nama'           => ['Nama penerima', 'AHMAD BIN ALI'],
        'email'          => ['E-mel penerima', 'ahmad@contoh.com.my'],
        'no_permohonan'  => ['No. permohonan', 'PAIP-2026-00123'],
        'catatan'        => ['Catatan pegawai', 'Sila muat naik salinan sijil SSM yang terkini.'],
        'amaun'          => ['Amaun bayaran', '50.00'],
        'pautan_reset'   => ['Pautan set semula kata laluan', 'https://pembekal.paip.com.my/set-semula/contoh'],
        'kod'            => ['Kod pengesahan', '482913'],
        'pautan_bayaran' => ['Pautan pembayaran', 'https://pembekal.paip.com.my/bayaran/contoh'],
    ];

    private const KOD_RESET = '<div style="margin:24px 0;padding:18px;text-align:center;background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px"><div style="font-size:11px;color:#64748b;text-transform:uppercase">Kod Pengesahan</div><div style="font-size:30px;font-weight:800;letter-spacing:8px;color:#0066cc">{{kod}}</div></div><p style="font-size:12px;color:#64748b">Kod dan pautan ini sah selama 30 minit.</p>';

    /**
     * Templat yang dikenali (kunci => label, bila dihantar, placeholder, subjek & kandungan asal).
     *
     * @return array<string, array{label:string, keterangan:string, placeholder:list<string>, subjek:string, kandungan:string}>
     */
    public static function katalog(): array
    {
        return [
            'registered' => [
                'label' => 'Pendaftaran Berjaya', 'keterangan' => 'Dihantar selepas pemohon mendaftar akaun.',
                'placeholder' => ['nama', 'email'],
                'subjek' => 'Pendaftaran akaun berjaya',
                'kandungan' => '<h2>Selamat datang, {{nama}}!</h2><p>Akaun Portal Pembekal anda telah berjaya didaftarkan.</p>',
            ],
            'forgot_password' => [
                'label' => 'Lupa Kata Laluan', 'keterangan' => 'Dihantar apabila pengguna meminta set semula kata laluan.',
                'placeholder' => ['nama', 'email', 'pautan_reset', 'kod'],
                'subjek' => 'Set semula kata laluan',
                'kandungan' => '<h2>Set semula kata laluan</h2><p>Klik pautan berikut untuk menetapkan kata laluan baharu:</p><p><a href="{{pautan_reset}}">Set Semula Kata Laluan</a></p>' . self::KOD_RESET,
            ],
            'application_submitted' => [
                'label' => 'Permohonan Dihantar', 'keterangan' => 'Dihantar selepas pemohon menghantar permohonan.',
                'placeholder' => ['nama', 'email', 'no_permohonan'],
                'subjek' => 'Permohonan telah dihantar',
                'kandungan' => '<h2>Permohonan diterima</h2><p>Permohonan {{no_permohonan}} telah berjaya dihantar.</p>',
            ],
            'application_update_required' => [
                'label' => 'Permohonan Perlu Dikemas Kini', 'keterangan' => 'Dihantar apabila pegawai meminta pemohon membuat pembetulan.',
                'placeholder' => ['nama', 'email', 'no_permohonan', 'catatan'],
                'subjek' => 'Permohonan perlu dikemas kini',
                'kandungan' => '<h2>Tindakan diperlukan</h2><p>Sila kemas kini permohonan {{no_permohonan}}.</p><p>{{catatan}}</p>',
            ],
            'application_approved' => [
                'label' => 'Permohonan Diluluskan', 'keterangan' => 'Dihantar apabila permohonan diluluskan.',
                'placeholder' => ['nama', 'email', 'no_permohonan'],
                'subjek' => 'Permohonan telah diluluskan',
                'kandungan' => '<h2>Tahniah!</h2><p>Permohonan {{no_permohonan}} telah diluluskan.</p>',
            ],
            'payment_required' => [
                'label' => 'Pembayaran Diperlukan', 'keterangan' => 'Dihantar apabila pemohon perlu membuat bayaran yuran.',
                'placeholder' => ['nama', 'email', 'no_permohonan', 'amaun', 'pautan_bayaran'],
                'subjek' => 'Sila buat pembayaran',
                'kandungan' => '<h2>Pembayaran diperlukan</h2><p>Sila buat pembayaran sebanyak RM {{amaun}} bagi permohonan {{no_permohonan}}.</p><p><a href="{{pautan_bayaran}}">Buat Pembayaran</a></p>',
            ],
        ];
    }

    /**
     * Semua templat mengikut susunan katalog. Templat yang belum disimpan menggunakan kandungan asal.
     *
     * @return array<string, array{kunci:string, label:string, keterangan:string, placeholder:list<string>, subjek:string, kandungan:string, aktif:bool, dikemaskini:?string, oleh:?string, asal:bool}>
     */
    public function semua(): array
    {
        $rekod = [];
        foreach ($this->db->table('portal_email_templates t')
            ->select('t.*, u.first_name AS nama_pegawai')
            ->join('users u', 'u.id = t.updated_by', 'left')
            ->get()->getResultArray() as $r) {
            $rekod[(string) $r['template_key']] = $r;
        }

        $hasil = [];
        foreach (self::katalog() as $kunci => $k) {
            $r = $rekod[$kunci] ?? null;
            $hasil[$kunci] = [
                'kunci'       => $kunci,
                'label'       => $k['label'],
                'keterangan'  => $k['keterangan'],
                'placeholder' => $k['placeholder'],
                'subjek'      => $r !== null ? (string) $r['subject'] : $k['subjek'],
                'kandungan'   => $r !== null ? (string) $r['body_html'] : $k['kandungan'],
                'aktif'       => $r === null || (int) $r['is_active'] === 1,
                'dikemaskini' => $r['updated_at'] ?? null,
                'oleh'        => $r['nama_pegawai'] ?? null,
                'asal'        => $r === null || ((string) $r['subject'] === $k['subjek'] && (string) $r['body_html'] === $k['kandungan']),
            ];
        }

        return $hasil;
    }

    public function simpan(string $kunci, string $subjek, string $kandungan, bool $aktif, int $pegawaiId): bool
    {
        if (! isset(self::katalog()[$kunci])) {
            return false;
        }
        $data = ['subject' => $subjek, 'body_html' => $kandungan, 'is_active' => $aktif ? 1 : 0, 'updated_by' => $pegawaiId, 'updated_at' => date('Y-m-d H:i:s')];

        return $this->db->table($this->table)->where('template_key', $kunci)->countAllResults() > 0
            ? $this->db->table($this->table)->where('template_key', $kunci)->update($data)
            : $this->db->table($this->table)->insert(['template_key' => $kunci] + $data);
    }

    /**
     * Placeholder yang digunakan dalam teks tetapi tidak disokong oleh templat.
     *
     * @return list<string>
     */
    public static function placeholderTidakSah(string $kunci, string $teks): array
    {
        preg_match_all('/\{\{\s*([^{}]*?)\s*\}\}/u', $teks, $m);

        return array_values(array_unique(array_diff($m[1], self::katalog()[$kunci]['placeholder'] ?? [])));
    }

    /** Unsur HTML berbahaya dalam kandungan (null jika selamat). */
    public static function htmlTidakSelamat(string $html): ?string
    {
        return match (true) {
            preg_match('/<\s*(script|iframe|object|embed|form|input|button|link|meta|base|style|svg|math)\b/i', $html) === 1 => 'Kandungan tidak boleh mengandungi tag <script>, <iframe>, <form>, <style> atau seumpamanya.',
            preg_match('/\son[a-z]+\s*=/i', $html) === 1                                                               => 'Kandungan tidak boleh mengandungi atribut acara JavaScript (cth. onclick).',
            preg_match('/(java|vb)script\s*:|data\s*:\s*text\/html/i', $html) === 1                                   => 'Pautan javascript: tidak dibenarkan.',
            default                                                                                                    => null,
        };
    }

    /** Gantikan placeholder; nilai di-escape supaya selamat dalam HTML. */
    public static function isi(string $teks, array $nilai, bool $html = true): string
    {
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', static fn (array $m): string => array_key_exists($m[1], $nilai)
            ? ($html ? esc((string) $nilai[$m[1]]) : (string) $nilai[$m[1]])
            : $m[0], $teks);
    }

    /** Contoh nilai placeholder untuk pratonton. */
    public static function contoh(): array
    {
        return array_map(static fn (array $p): string => $p[1], self::PLACEHOLDER);
    }

    /**
     * Templat sedia untuk dihantar: subjek & HTML lengkap (null jika tidak aktif / tidak dikenali).
     *
     * @return array{subjek:string, html:string}|null
     */
    public function jana(string $kunci, array $nilai): ?array
    {
        $t = $this->semua()[$kunci] ?? null;
        if ($t === null || ! $t['aktif']) {
            return null;
        }

        return ['subjek' => self::isi($t['subjek'], $nilai, false), 'html' => self::bungkus(self::isi($t['kandungan'], $nilai))];
    }

    /** Bingkai emel (kepala PAIP & kaki), sama seperti sistem lama. $kandungan mesti HTML yang telah disemak. */
    public static function bungkus(string $kandungan): string
    {
        $logo = base_url('assets/img/logo-paip-mark.png');

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
            . '<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#1f2937">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:32px 12px"><tr><td align="center">'
            . '<table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;background:#fff;border-radius:20px;overflow:hidden;border:1px solid #dbeafe">'
            . '<tr><td style="padding:24px 32px;background:#004b9a;background:linear-gradient(135deg,#004b9a,#0076c8);color:#fff">'
            . '<table role="presentation" width="100%"><tr><td width="72"><img src="' . esc($logo, 'attr') . '" width="58" alt="PAIP" style="display:block;background:#fff;border-radius:10px;padding:5px"></td>'
            . '<td><div style="font-size:20px;font-weight:800">SISTEM PEMBEKAL</div><div style="font-size:11px;opacity:.85;letter-spacing:.08em;margin-top:5px">PENGURUSAN AIR PAHANG BERHAD</div></td></tr></table></td></tr>'
            . '<tr><td style="padding:34px 32px;font-size:14px;line-height:1.7">' . $kandungan . '</td></tr>'
            . '<tr><td style="padding:20px 32px;background:#f8fafc;border-top:1px solid #e5e7eb;color:#64748b;font-size:11px;line-height:1.6">Emel ini dijana secara automatik oleh Sistem Pembekal PAIP. Sila jangan balas emel ini.<br>&copy; ' . date('Y') . ' Pengurusan Air Pahang Berhad.</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}
