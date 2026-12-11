<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Fail sijil bagi bahagian Dokumen permohonan.
 *
 * - PDF / PNG / JPEG sahaja, disemak melalui kandungan (finfo), maksimum 10MB.
 * - Imej dijana semula melalui GD (buang metadata & kandungan tersembunyi).
 * - Disimpan di luar public/ dengan nama mengikut sistem lama: {vid}_{jenis}.{ext}
 */
class DokumenPermohonan
{
    public const MAKS_SAIZ = 10 * 1024 * 1024;

    public static function folder(): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'permohonan' . DIRECTORY_SEPARATOR . 'dokumen' . DIRECTORY_SEPARATOR;
    }

    /** Mesej ralat atau null jika fail sah. */
    public function sahkan(?UploadedFile $f): ?string
    {
        if ($f === null || $f->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Sila pilih fail sijil untuk dimuat naik.';
        }
        if (! $f->isValid()) {
            return 'Fail gagal dimuat naik. Sila cuba semula.';
        }
        if ($f->getSize() > self::MAKS_SAIZ) {
            return 'Saiz fail melebihi had 10MB.';
        }
        if (! isset(LampiranAduan::JENIS_SAH[(new LampiranAduan())->jenisSebenar($f->getTempName())])) {
            return 'Hanya fail PDF atau imej (JPG, PNG) yang sah diterima.';
        }

        return null;
    }

    /** Simpan fail yang telah disahkan; pulangkan nama fail. Fail lama jenis yang sama digantikan. */
    public function simpan(UploadedFile $f, int $vid, string $jenis): string
    {
        $folder = self::folder();
        if (! is_dir($folder) && ! mkdir($folder, 0750, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder dokumen permohonan tidak dapat dicipta.');
        }
        if (! is_file($folder . 'index.html')) {
            file_put_contents($folder . 'index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>');
        }

        $aduan     = new LampiranAduan();
        $mime      = $aduan->jenisSebenar($f->getTempName());
        $namaFail  = $vid . '_' . $jenis . '.' . LampiranAduan::JENIS_SAH[$mime];
        $sementara = $folder . $namaFail . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if ($mime === 'application/pdf') {
            $f->move($folder, basename($sementara));
        } else {
            $aduan->janaSemulaImej($f->getTempName(), $mime, $sementara);
        }

        $this->padam($vid, $jenis);
        if (! rename($sementara, $folder . $namaFail)) {
            @unlink($sementara);

            throw new RuntimeException('Fail dokumen tidak dapat disimpan.');
        }
        @chmod($folder . $namaFail, 0640);

        return $namaFail;
    }

    /** Padam semua fail bagi jenis ini (apa jua sambungan). */
    public function padam(int $vid, string $jenis): void
    {
        foreach (array_unique(LampiranAduan::JENIS_SAH) as $ext) {
            @unlink(self::folder() . $vid . '_' . $jenis . '.' . $ext);
        }
    }

    /** Laluan penuh fail jika wujud dan selamat. */
    public function laluan(string $namaFail): ?string
    {
        $laluan = self::folder() . basename($namaFail);

        return is_file($laluan) ? $laluan : null;
    }
}
