<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Fail poster notis pengumuman (PNG/JPG).
 *
 * Disimpan di luar public/ (writable/uploads/announcements) dan dihantar oleh pengawal
 * PosterNotis. Nilai poster_path mengikut format sistem lama: "uploads/announcements/<fail>".
 */
final class PosterNotis
{
    public const MAKS_SAIZ    = 5 * 1024 * 1024; // 5MB
    public const MAKS_DIMENSI = 6000;            // piksel
    public const JENIS_SAH    = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
    private const AWALAN      = 'uploads/announcements/';

    /** Laluan penuh fail poster, atau null jika tiada. */
    public static function laluan(?string $posterPath): ?string
    {
        if ($posterPath === null || $posterPath === '') {
            return null;
        }
        $fail = WRITEPATH . self::AWALAN . basename($posterPath);

        return is_file($fail) ? $fail : null;
    }

    /** Mesej ralat, atau null jika sah. */
    public static function sahkan(UploadedFile $f): ?string
    {
        if (in_array($f->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f->getSize() > self::MAKS_SAIZ) {
            return 'Poster melebihi had 5MB.';
        }
        if (! $f->isValid()) {
            return 'Poster gagal dimuat naik. Sila cuba semula.';
        }
        $saiz = @getimagesize($f->getTempName());
        if ($saiz === false || ! isset(self::JENIS_SAH[$saiz['mime']])) {
            return 'Poster mesti fail PNG atau JPG yang sah.';
        }
        if (max($saiz[0], $saiz[1]) > self::MAKS_DIMENSI) {
            return 'Dimensi poster terlalu besar (maksimum ' . self::MAKS_DIMENSI . ' piksel).';
        }

        return null;
    }

    /** Simpan poster yang telah disahkan (imej dijana semula). Pulangkan nilai poster_path. */
    public static function simpan(UploadedFile $f): string
    {
        $folder = WRITEPATH . self::AWALAN;
        if (! is_dir($folder) && ! mkdir($folder, 0750, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder poster notis tidak dapat dicipta.');
        }
        $jenis = (new LampiranAduan())->jenisSebenar($f->getTempName());
        if (! isset(self::JENIS_SAH[$jenis])) {
            throw new RuntimeException('Jenis poster tidak sah.');
        }
        $nama = bin2hex(random_bytes(16)) . '.' . self::JENIS_SAH[$jenis];
        (new LampiranAduan())->janaSemulaImej($f->getTempName(), $jenis, $folder . $nama);

        return self::AWALAN . $nama;
    }

    public static function padam(?string $posterPath): void
    {
        $fail = self::laluan($posterPath);
        if ($fail !== null) {
            @unlink($fail);
        }
    }
}
