<?php

namespace App\Models;

class AsetSeriesModel extends BaseModel
{
    protected string $table = 'aset_series';

    public function getAllWithParent(): array
    {
        return $this->qb($this->table)
            ->select('aset_series.*, ml.gedung, ml.lantai, ml.nama_ruangan as ruangan, ml.nama_unit as unit, ml.nama_ruangan as lokasi, aset.nama, aset.jenis, aset.kategori, aset.unit_pengelola')
            ->join('aset', 'aset.id = aset_series.id_aset')
            ->join('master_lokasi ml', 'ml.id = aset_series.id_lokasi', 'left')
            ->orderBy('aset.nama', 'ASC')
            ->orderBy('aset_series.nomor_aset', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @return array<string, string|null> id unit => kode pengelola dari katalognya */
    public function pengelolaPerUnit(): array
    {
        $rows = $this->qb($this->table)
            ->select('aset_series.id, aset.unit_pengelola')
            ->join('aset', 'aset.id = aset_series.id_aset')
            ->get()
            ->getResultArray();
        return array_column($rows, 'unit_pengelola', 'id');
    }

    public function getByParent(string $idAset): array
    {
        return $this->qb($this->table)
            ->select('aset_series.*, ml.gedung, ml.lantai, ml.nama_ruangan as ruangan, ml.nama_unit as unit, ml.nama_ruangan as lokasi')
            ->join('master_lokasi ml', 'ml.id = aset_series.id_lokasi', 'left')
            ->where('id_aset', $idAset)
            ->orderBy('nomor_aset', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getById(string $id): ?array
    {
        $res = $this->qb($this->table)
            ->select('aset_series.*, ml.gedung, ml.lantai, ml.nama_ruangan as ruangan, ml.nama_unit as unit, ml.nama_ruangan as lokasi, aset.nama as nama_aset')
            ->join('aset', 'aset.id = aset_series.id_aset', 'left')
            ->join('master_lokasi ml', 'ml.id = aset_series.id_lokasi', 'left')
            ->where('aset_series.id', $id)
            ->get()
            ->getRowArray();
        return $res ?: null;
    }
}

