<?php

namespace App\Libraries;

/**
 * Amaun RM dalam perkataan Bahasa Melayu bagi resit (cth. 50.50 -> "Lima puluh dan sen lima puluh sahaja").
 */
final class AmaunPerkataan
{
    private const ANGKA = ['kosong', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'lapan', 'sembilan'];

    public static function ringgit(float $amaun): string
    {
        $jumlahSen = (int) round($amaun * 100);
        $sen       = $jumlahSen % 100;

        return ucfirst(self::nombor(intdiv($jumlahSen, 100))) . ($sen > 0 ? ' dan sen ' . self::nombor($sen) : '') . ' sahaja';
    }

    private static function nombor(int $n): string
    {
        return match (true) {
            $n < 10        => self::ANGKA[$n],
            $n === 10      => 'sepuluh',
            $n === 11      => 'sebelas',
            $n < 20        => self::ANGKA[$n - 10] . ' belas',
            $n < 100       => self::gabung(self::ANGKA[intdiv($n, 10)] . ' puluh', $n % 10),
            $n < 200       => self::gabung('seratus', $n - 100),
            $n < 1000      => self::gabung(self::ANGKA[intdiv($n, 100)] . ' ratus', $n % 100),
            $n < 2000      => self::gabung('seribu', $n - 1000),
            $n < 1_000_000 => self::gabung(self::nombor(intdiv($n, 1000)) . ' ribu', $n % 1000),
            default        => self::gabung(self::nombor(intdiv($n, 1_000_000)) . ' juta', $n % 1_000_000),
        };
    }

    private static function gabung(string $depan, int $baki): string
    {
        return $baki > 0 ? $depan . ' ' . self::nombor($baki) : $depan;
    }
}
