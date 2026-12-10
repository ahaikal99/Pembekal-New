<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Jadual rujukan (drop_*) untuk senarai pilihan borang.
 */
class RujukanModel extends Model
{
    protected $table      = 'drop_kategori';
    protected $returnType = 'array';

    /** @return list<array{id:int, nama:string, kod:string}> */
    public function kategori(): array
    {
        return array_map(static fn (array $r): array => [
            'id'   => (int) $r['dkid'],
            'nama' => (string) $r['Kategori'],
            'kod'  => (string) $r['Kod'],
        ], $this->db->table('drop_kategori')->orderBy('dkid')->get()->getResultArray());
    }

    /** @return list<array{id:int, nama:string, kod:string, regex:string, mesej:string}> */
    public function jenisPendaftaran(): array
    {
        return array_map(static fn (array $r): array => [
            'id'    => (int) $r['dnpid'],
            'nama'  => (string) $r['JenisNoPendaftaran'],
            'kod'   => (string) $r['Kod'],
            'regex' => (string) $r['Regex'],
            'mesej' => (string) $r['Reason'],
        ], $this->db->table('drop_jenisnopendaftaran')->orderBy('dnpid')->get()->getResultArray());
    }
}
