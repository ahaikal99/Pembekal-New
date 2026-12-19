<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\CarianModel;
use App\Models\MenuPegawaiModel;
use App\Models\RujukanModel;
use App\Models\SyarikatModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menu "Carian" (ID 9): cari syarikat berdaftar mengikut pendaftaran agensi
 * SSM, KKM, CIDB & SPAN, dengan eksport hasil carian (CSV untuk Excel).
 */
class Carian extends ManagerController
{
    public const MENU        = 9;
    public const PER_HALAMAN = [10, 25, 50, 100];
    private const MODUL_LOG  = 'Carian';

    private function model(): CarianModel
    {
        return model(CarianModel::class);
    }

    /** Pilihan penapis bagi borang & pengesahan nilai. */
    private function pilihan(string $tab): array
    {
        $r = model(RujukanModel::class);
        $p = [
            'kategori' => array_column($r->kategori(), 'nama', 'id'),
            'negeri'   => $r->negeri(),
        ];

        return $p + match ($tab) {
            'kkm'  => ['bidang' => $r->kategoriKkm()],
            'cidb' => ['gred' => $this->model()->pilihanGred(), 'kat' => $r->cidbKategori(), 'khusus' => $r->cidbPengkhususan()],
            'span' => ['kelas' => $this->model()->pilihanKelasSpan()],
            default => [],
        };
    }

    /** Penapis daripada query string, hanya nilai yang sah. @return array<string,string> */
    private function penapis(string $tab, array $pilihan): array
    {
        $g = fn (string $k): string => mb_substr(trim((string) $this->request->getGet($k)), 0, 100);
        $f = [
            'q'        => $g('q'),
            'status'   => isset(CarianModel::STATUS[$g('status')]) ? $g('status') : '',
            'kategori' => isset($pilihan['kategori'][(int) $g('kategori')]) ? (string) (int) $g('kategori') : '',
            'negeri'   => isset($pilihan['negeri'][$g('negeri')]) ? $g('negeri') : '',
        ];

        foreach (['bidang', 'gred', 'kat', 'khusus'] as $k) {
            if (isset($pilihan[$k])) {
                $f[$k] = isset($pilihan[$k][$g($k)]) ? $g($k) : '';
            }
        }
        if ($tab === 'kkm') {
            $f['kod'] = $g('kod');
        }
        if ($tab === 'cidb' && $f['khusus'] !== '' && $f['kat'] !== '' && $pilihan['khusus'][$f['khusus']]['kategori'] !== $f['kat']) {
            $f['khusus'] = '';   // pengkhususan bukan dalam kategori dipilih
        }
        if ($tab === 'span') {
            $f['kelas'] = in_array($g('kelas'), $pilihan['kelas'], true) ? $g('kelas') : '';
        }

        return $f;
    }

    public function index(string $tab = 'ssm'): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(CarianModel::TAB[$tab])) {
            return redirect()->route('manager.carian');
        }

        $pilihan = $this->pilihan($tab);
        $f       = $this->penapis($tab, $pilihan);
        $per     = (int) $this->request->getGet('per');
        $per     = in_array($per, self::PER_HALAMAN, true) ? $per : 25;
        $halaman = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($tab, $f, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($tab, $f, $halaman, $per);
        }

        return view('manager/carian', [
            'title'      => 'Carian',
            'menu'       => 'carian',
            'pegawai'    => $pegawai,
            'tab'        => $tab,
            'statistik'  => $this->model()->statistik(),
            'pilihan'    => $pilihan,
            'penapis'    => $f,
            'senarai'    => $senarai,
            'butiran'    => $this->model()->butiran($tab, array_column($senarai, 'vid'), $f),
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => $per,
            'bolehLihat' => model(MenuPegawaiModel::class)->boleh(SenaraiSyarikat::MENU, (int) $pegawai['role'], (int) $pegawai['id']),
        ]);
    }

    /** Eksport semua hasil carian semasa sebagai CSV (UTF-8 dengan BOM supaya dibuka betul oleh Excel). */
    public function eksport(string $tab): ResponseInterface|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(CarianModel::TAB[$tab])) {
            return redirect()->route('manager.carian');
        }

        $f     = $this->penapis($tab, $this->pilihan($tab));
        $label = CarianModel::TAB[$tab][0];
        $tajuk = ['Bil.', 'Nama Syarikat', 'No. Pendaftaran Syarikat', 'No. Sijil PAIP', 'No. Rujukan', 'Kategori', 'Bandar', 'Negeri', 'Tarikh Mula', 'Tarikh Tamat', 'Status Sijil'];
        $tajuk[] = $tab === 'ssm' ? 'Tarikh Sah SSM' : 'Pendaftaran ' . $label;

        $out = fopen('php://temp', 'w+b');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $tajuk, ',', '"', '');

        $bil = 0;
        $kumpulan = [];
        $tulis = function (array $baris) use ($out, $tab, $f, &$bil): void {
            $butiran = $tab === 'ssm' ? [] : $this->model()->butiran($tab, array_column($baris, 'vid'), $f);
            foreach ($baris as $r) {
                $b = $butiran[(string) $r['vid']] ?? null;
                fputcsv($out, array_map(self::selamatCsv(...), [
                    ++$bil,
                    $r['NamaSyarikat'],
                    trim((string) ($r['NoROCBaru'] ?: $r['NoROC'])),
                    $r['NoSijil'],
                    $r['NoRujukan'],
                    $r['nama_kategori'],
                    $r['nama_bandar'] ?: (preg_match('/^\d+$/', (string) $r['Bandar']) ? '' : $r['Bandar']),
                    $r['nama_negeri'],
                    self::tarikh($r['TarikhMula']),
                    self::tarikh($r['TarikhTamat']),
                    SyarikatModel::sijilSah($r) ? 'Sah' : 'Tamat / tidak sah',
                    $tab === 'ssm' ? self::tarikh($r['ssmValidDate']) : ($b === null ? '' : implode('; ', $b['senarai']) . ($b['jumlah'] > count($b['senarai']) ? '; dan ' . ($b['jumlah'] - count($b['senarai'])) . ' lagi' : '')),
                ]), ',', '"', '');
            }
        };
        foreach ($this->model()->semua($tab, $f) as $r) {
            $kumpulan[] = $r;
            if (count($kumpulan) === 500) {
                $tulis($kumpulan);
                $kumpulan = [];
            }
        }
        $tulis($kumpulan);

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        LogSistem::catat('Eksport Carian ' . $label, self::MODUL_LOG, ['penapis' => array_filter($f), 'bilangan' => $bil], (int) $pegawai['id']);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="Carian_' . $label . '_' . date('Ymd_His') . '.csv"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($csv);
    }

    private static function tarikh(?string $t): string
    {
        return $t !== null && $t > '1000-01-01' ? date('d/m/Y', (int) strtotime($t)) : '';
    }

    /** Elak suntikan formula dalam Excel (nilai bermula dengan = + - @). */
    private static function selamatCsv(mixed $v): string
    {
        $v = trim(preg_replace('/\s+/', ' ', (string) $v));

        return $v !== '' && str_contains('=+-@', $v[0]) && ! is_numeric($v) ? "'" . $v : $v;
    }
}
