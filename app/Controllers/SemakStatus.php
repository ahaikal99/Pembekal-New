<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

/**
 * Semakan status pendaftaran syarikat oleh orang awam (dari landing page).
 */
class SemakStatus extends BaseController
{
    /** Had cubaan semakan bagi setiap alamat IP dalam tempoh seminit. */
    private const HAD_SEMAKAN_SEMINIT = 10;

    public function semak(): RedirectResponse
    {
        $kembali = redirect()->to(url_to('landing') . '#semak-status')->withInput();

        // Had kadar untuk mengelakkan cubaan meneka nombor rujukan secara automatik
        $kunci = 'semak-status-' . md5($this->request->getIPAddress());
        if (service('throttler')->check($kunci, self::HAD_SEMAKAN_SEMINIT, MINUTE) === false) {
            return $kembali->with('semak_ralat', ['Terlalu banyak cubaan semakan. Sila cuba semula selepas seminit.']);
        }

        $peraturan = [
            'no_rujukan' => [
                'label'  => 'No. rujukan pendaftaran',
                'rules'  => 'required|max_length[30]|regex_match[/^[A-Za-z0-9\-\/]+$/]',
                'errors' => [
                    'required'    => 'Sila masukkan no. rujukan pendaftaran.',
                    'max_length'  => 'No. rujukan pendaftaran terlalu panjang.',
                    'regex_match' => 'Format no. rujukan pendaftaran tidak sah.',
                ],
            ],
            'no_ssm' => [
                'label'  => 'No. pendaftaran SSM',
                'rules'  => 'required|max_length[20]|regex_match[/^[A-Za-z0-9\-]+$/]',
                'errors' => [
                    'required'    => 'Sila masukkan no. pendaftaran SSM.',
                    'max_length'  => 'No. pendaftaran SSM terlalu panjang.',
                    'regex_match' => 'Format no. pendaftaran SSM tidak sah.',
                ],
            ],
        ];

        if (! $this->validate($peraturan)) {
            return $kembali->with('semak_ralat', $this->validator->getErrors());
        }

        // TODO: sambungkan kepada jadual pendaftaran syarikat apabila modul pendaftaran siap.
        return $kembali->with('semak_info', 'Fungsi semakan status sedang dalam pembangunan dan akan dibuka tidak lama lagi.');
    }
}
