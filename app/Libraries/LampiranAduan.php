<?php

namespace App\Libraries;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Pengendali lampiran aduan (screenshot / dokumen).
 *
 * - Jenis disemak melalui kandungan fail (finfo), bukan sambungan nama fail.
 * - Imej (PNG/JPEG) dijana semula melalui GD: membuang metadata EXIF (cth. lokasi GPS)
 *   dan sebarang kandungan tersembunyi.
 * - Disimpan di luar public/ dengan nama rawak 32 aksara heks (format helpdesk sedia ada).
 */
class LampiranAduan
{
    public const MAKS_FAIL  = 3;
    public const MAKS_SAIZ  = 5 * 1024 * 1024; // 5MB
    public const JENIS_SAH  = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'application/pdf' => 'pdf'];

    /** Folder simpanan lampiran aduan (baharu, berasingan daripada helpdesk lama). */
    public static function folder(): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'aduan' . DIRECTORY_SEPARATOR;
    }

    /**
     * Sahkan senarai fail. Pulangkan mesej ralat atau null jika semua sah.
     *
     * @param list<UploadedFile> $fail
     */
    public function sahkan(array $fail): ?string
    {
        if (count($fail) > self::MAKS_FAIL) {
            return 'Maksimum ' . self::MAKS_FAIL . ' lampiran bagi setiap aduan.';
        }

        foreach ($fail as $f) {
            if (! $f->isValid()) {
                return 'Lampiran "' . $f->getClientName() . '" gagal dimuat naik. Sila cuba semula.';
            }
            if ($f->getSize() > self::MAKS_SAIZ) {
                return 'Lampiran "' . $f->getClientName() . '" melebihi had 5MB.';
            }
            if (! isset(self::JENIS_SAH[$this->jenisSebenar($f->getTempName())])) {
                return 'Lampiran "' . $f->getClientName() . '" bukan fail PNG, JPG atau PDF yang sah.';
            }
        }

        return null;
    }

    /**
     * Simpan fail yang telah disahkan.
     *
     * @param list<UploadedFile> $fail
     *
     * @return list<array{fail:string, nama:string}>
     */
    public function simpan(array $fail): array
    {
        $folder = self::folder();
        if (! is_dir($folder) && ! mkdir($folder, 0750, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder lampiran aduan tidak dapat dicipta.');
        }
        if (! is_file($folder . 'index.html')) {
            file_put_contents($folder . 'index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>');
        }

        $disimpan = [];
        foreach ($fail as $f) {
            $jenis = $this->jenisSebenar($f->getTempName());
            $sambungan = self::JENIS_SAH[$jenis];
            $namaFail = bin2hex(random_bytes(16)) . '.' . $sambungan;
            $sasaran = $folder . $namaFail;

            if ($jenis === 'application/pdf') {
                $f->move($folder, $namaFail);
                @chmod($sasaran, 0640);
            } else {
                $this->janaSemulaImej($f->getTempName(), $jenis, $sasaran);
            }

            $disimpan[] = ['fail' => $namaFail, 'nama' => $this->namaAsalSelamat($f->getClientName(), $sambungan)];
        }

        return $disimpan;
    }

    /** Padam fail (cth. jika simpanan pangkalan data gagal). */
    public function padam(array $disimpan): void
    {
        foreach ($disimpan as $d) {
            @unlink(self::folder() . basename($d['fail']));
        }
    }

    public function jenisSebenar(string $laluan): string
    {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($laluan);
    }

    public function janaSemulaImej(string $sumber, string $jenis, string $sasaran): void
    {
        $imej = $jenis === 'image/png' ? @imagecreatefrompng($sumber) : @imagecreatefromjpeg($sumber);
        if ($imej === false) {
            throw new RuntimeException('Imej tidak dapat dibaca.');
        }

        if ($jenis === 'image/png') {
            imagesavealpha($imej, true);
            $ok = imagepng($imej, $sasaran, 6);
        } else {
            $ok = imagejpeg($imej, $sasaran, 88);
        }
        imagedestroy($imej);

        if (! $ok) {
            throw new RuntimeException('Imej tidak dapat disimpan.');
        }
        @chmod($sasaran, 0640);
    }

    /** Nama asal untuk paparan sahaja: buang aksara berbahaya & pastikan sambungan sepadan dengan jenis sebenar. */
    private function namaAsalSelamat(string $nama, string $sambungan): string
    {
        $asas = pathinfo($nama, PATHINFO_FILENAME);
        $asas = preg_replace('/[^\p{L}\p{N}\s._\-()]/u', '', $asas) ?: 'lampiran';

        return mb_substr(trim($asas), 0, 120) . '.' . $sambungan;
    }

    /** Hantar fail lampiran (baris dengan attachment & attachment_name) secara selamat. */
    public function respons(array $l, ResponseInterface $respons): ResponseInterface
    {
        $laluan = self::folder() . basename((string) $l['attachment']);
        if (! is_file($laluan)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $jenis = $this->jenisSebenar($laluan);
        if (! isset(self::JENIS_SAH[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $respons
            ->setHeader('Content-Type', $jenis)
            ->setHeader('Content-Disposition', 'inline; filename="' . rawurlencode((string) $l['attachment_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox")
            ->setHeader('Cache-Control', 'private, max-age=600')
            ->setBody((string) file_get_contents($laluan));
    }
}
