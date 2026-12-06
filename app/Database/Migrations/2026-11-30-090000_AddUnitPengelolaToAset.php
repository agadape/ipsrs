<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Label pengelola aset di tingkat katalog. NULL = belum ditentukan. */
class AddUnitPengelolaToAset extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('unit_pengelola', 'aset')) {
            return;
        }
        $this->forge->addColumn('aset', [
            'unit_pengelola' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
    }

    public function down()
    {
        // Sengaja tidak menghapus kolom: rollback tidak boleh menghilangkan label yang sudah diisi.
        // Kolom nullable ini tidak mengganggu versi aplikasi sebelumnya.
    }
}
