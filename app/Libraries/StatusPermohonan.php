<?php

namespace App\Libraries;

/**
 * Kod status permohonan / syarikat (maklumat_latar_belakang.status & master_pembekal.status).
 * Satu-satunya sumber kod dalam sistem ini; mesti sepadan dengan jadual `status_permohonan`.
 *
 *   BARU         0 -hantar-> 1 -kaunter-> 2 -penyemak-> 3 (lengkap) | 4 (tidak lengkap)
 *                3 -pelulus-> 5 (lulus) | 4 (tolak);  4 -hantar semula-> 2;  5 -bayar-> 6
 *   AKTIF        6 -dibuka-> 12 -hantar-> 13 -pelulus-> 6 (lulus) | 12 (tolak)
 *   TAMAT        6 -tarikh tamat-> 99
 *   PEMBAHARUAN  99 -bayar-> 7 -hantar-> 8 -kaunter-> 9 -penyemak-> 6 (lengkap; tanpa pelulus) | 10 (tidak lengkap)
 *                10 -hantar semula-> 8;  11 tidak digunakan
 *
 * Nota: sistem lama (Pembekal-main) masih memakai 7 Tamat Tempoh, 8 Ditolak, 9 Dibuka Kemas Kini
 * dan 10 Semakan Kemas Kini.
 */
final class StatusPermohonan
{
    public const DRAF      = 0;
    public const DIHANTAR  = 1;
    public const DITERIMA  = 2;
    public const DISEMAK   = 3;
    public const DIPULANG  = 4;
    public const DILULUSKAN = 5;
    public const AKTIF     = 6;

    public const BAHARU_KEMASKINI  = 7;
    public const BAHARU_DIHANTAR   = 8;
    public const BAHARU_DITERIMA   = 9;
    public const BAHARU_DIPULANG   = 10;
    public const BAHARU_DILULUSKAN = 11;

    public const AKTIF_DIBUKA   = 12;
    public const AKTIF_DIHANTAR = 13;
    public const AKTIF_DISEMAK  = 14;

    public const TAMAT_TEMPOH = 99;

    /** Kemas kini syarikat aktif yang menunggu keputusan pelulus. */
    public const SEMAKAN_KEMASKINI = [self::AKTIF_DIHANTAR, self::AKTIF_DISEMAK];

    /** Pembaharuan yang telah dibayar dan masih dalam proses. */
    public const PEMBAHARUAN = [self::BAHARU_KEMASKINI, self::BAHARU_DIHANTAR, self::BAHARU_DITERIMA, self::BAHARU_DIPULANG];

    /** Dipulangkan kepada pemohon bersama ulasan. */
    public const PERLU_KEMASKINI = [self::DIPULANG, self::BAHARU_DIPULANG];

    /** kod => [label, nada warna] */
    public const SENARAI = [
        self::DRAF              => ['Draf', 'amber'],
        self::DIHANTAR          => ['Telah Dihantar', 'sky'],
        self::DITERIMA          => ['Telah Diterima Kaunter', 'indigo'],
        self::DISEMAK           => ['Telah Disemak', 'violet'],
        self::DIPULANG          => ['Dibuka Untuk Kemaskini', 'orange'],
        self::DILULUSKAN        => ['Telah Diluluskan', 'blue'],
        self::AKTIF             => ['Aktif', 'emerald'],
        self::BAHARU_KEMASKINI  => ['Kemaskini (Pembaharuan)', 'amber'],
        self::BAHARU_DIHANTAR   => ['Telah Dihantar (Pembaharuan)', 'sky'],
        self::BAHARU_DITERIMA   => ['Telah Diterima Kaunter (Pembaharuan)', 'indigo'],
        self::BAHARU_DIPULANG   => ['Dibuka Untuk Kemaskini (Pembaharuan)', 'orange'],
        self::BAHARU_DILULUSKAN => ['Telah Diluluskan (Pembaharuan)', 'blue'],
        self::AKTIF_DIBUKA      => ['Dibuka Untuk Kemaskini (Aktif)', 'amber'],
        self::AKTIF_DIHANTAR    => ['Telah Dihantar (Aktif)', 'sky'],
        self::AKTIF_DISEMAK     => ['Telah Disemak (Aktif)', 'violet'],
        self::TAMAT_TEMPOH      => ['Telah Tamat Tempoh', 'red'],
    ];

    /** Warna carta & titik status (papan pemuka, profil pengguna). */
    public const WARNA = [
        self::DRAF => '#94a3b8', self::DIHANTAR => '#257de0', self::DITERIMA => '#f47230', self::DISEMAK => '#00b894',
        self::DILULUSKAN => '#f2a600', self::AKTIF => '#ee7fac', self::AKTIF_DIBUKA => '#008a17', self::AKTIF_DIHANTAR => '#6a4ce2',
        self::DIPULANG => '#ec4647', self::AKTIF_DISEMAK => '#0e7490', self::TAMAT_TEMPOH => '#64748b',
        self::BAHARU_KEMASKINI => '#a16207', self::BAHARU_DIHANTAR => '#1e40af', self::BAHARU_DITERIMA => '#9a3412',
        self::BAHARU_DIPULANG => '#9f1239', self::BAHARU_DILULUSKAN => '#3f6212',
    ];
}
