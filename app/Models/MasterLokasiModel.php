<?php

namespace App\Models;

class MasterLokasiModel extends BaseModel
{
    protected string $table = 'master_lokasi';

    /** Semua ruangan beserta jumlah unit aset yang berada di sana. */
    public function getAllWithUnitCount(): array
    {
        return $this->qb($this->table)
            ->select('master_lokasi.*')
            ->selectCount('aset_series.id', 'jumlah_unit')
            ->join('aset_series', 'aset_series.id_lokasi = master_lokasi.id', 'left')
            ->groupBy('master_lokasi.id')
            ->orderBy('master_lokasi.nama_ruangan', 'ASC')
            ->orderBy('master_lokasi.nama_unit', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function jumlahUnit(string $id): int
    {
        return $this->qb('aset_series')->where('id_lokasi', $id)->countAllResults();
    }

    /** Kunci pembanding yang mengabaikan huruf besar, spasi, dan tanda baca. */
    public static function kunciMirip(array $r): string
    {
        return implode('|', array_map(
            static fn($v): string => preg_replace('/[^a-z0-9]/', '', strtolower((string) $v)),
            [$r['gedung'] ?? '', $r['lantai'] ?? '', $r['nama_ruangan'] ?? '', $r['nama_unit'] ?? '']
        ));
    }

    /** Ruangan lain yang sama menurut kunciMirip, atau null. */
    public function cariMirip(array $data, ?string $kecualiId = null): ?array
    {
        $kunci = self::kunciMirip($data);
        foreach ($this->getAll() as $r) {
            if ($r['id'] !== $kecualiId && self::kunciMirip($r) === $kunci) {
                return $r;
            }
        }
        return null;
    }
}
