<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Foto kerusakan dari pelapor. File fisik berada di writable/uploads/lk. */
class CreateLampiranLk extends Migration
{
    public function up()
    {
        // FK menuntut collation yang sama dengan laporan_kerusakan.id; nilainya berbeda antarlingkungan.
        $induk = $this->db->query(
            "SELECT CHARACTER_SET_NAME cs, COLLATION_NAME co FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan_kerusakan' AND COLUMN_NAME = 'id'"
        )->getRowArray();
        if (!$induk || !preg_match('/^\w+$/', $induk['cs']) || !preg_match('/^\w+$/', $induk['co'])) {
            throw new \RuntimeException('Kolom laporan_kerusakan.id tidak ditemukan.');
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS lampiran_lk (
            id CHAR(36) NOT NULL PRIMARY KEY,
            id_lk CHAR(36) NOT NULL,
            urutan TINYINT UNSIGNED NOT NULL DEFAULT 1,
            storage_key VARCHAR(64) NOT NULL,
            ukuran INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_lampiran_lk_key (storage_key),
            KEY idx_lampiran_lk (id_lk),
            CONSTRAINT fk_lampiran_lk FOREIGN KEY (id_lk) REFERENCES laporan_kerusakan (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET={$induk['cs']} COLLATE={$induk['co']}");
    }

    public function down()
    {
        // Sengaja tidak menghapus tabel: rollback tidak boleh menghilangkan data foto laporan.
    }
}
