<?php

namespace App\Models;

class LampiranLkModel extends BaseModel
{
    protected string $table = 'lampiran_lk';

    public function getByLk(string $idLk): array
    {
        return $this->qb($this->table)
            ->where('id_lk', $idLk)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function findForLk(string $id, string $idLk): ?array
    {
        $row = $this->qb($this->table)->where('id', $id)->where('id_lk', $idLk)->get()->getRowArray();
        return $row ?: null;
    }

    public function deleteByLk(string $idLk): void
    {
        $this->qb($this->table)->where('id_lk', $idLk)->delete();
        $this->throwIfError();
    }
}
