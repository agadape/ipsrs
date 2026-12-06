<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Data Ruangan (khusus Admin) dan Kartu Riwayat unit aset.
 *
 * @internal
 */
final class RuanganDanKartuHttpTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    private const KOLOM = [
        'pengguna'               => 'id TEXT PRIMARY KEY, email TEXT, nama_lengkap TEXT, role TEXT, unit TEXT, aktif INTEGER',
        'master_lokasi'          => 'id TEXT PRIMARY KEY, gedung TEXT, lantai TEXT, nama_ruangan TEXT, nama_unit TEXT, created_at TEXT',
        'aset'                   => 'id TEXT PRIMARY KEY, nama TEXT, jenis TEXT, kategori TEXT, unit_pengelola TEXT',
        'aset_series'            => 'id TEXT PRIMARY KEY, id_aset TEXT, id_lokasi TEXT, nomor_aset TEXT, no_seri TEXT, merk TEXT, model TEXT, tahun_perolehan TEXT, kondisi TEXT, status TEXT',
        'laporan_kerusakan'      => 'id TEXT PRIMARY KEY, no_order TEXT, tanggal TEXT, keluhan TEXT, tindakan TEXT, teknisi TEXT, status TEXT, response_time INTEGER, down_time INTEGER, id_aset_series TEXT',
        'detail_suku_cadang_lk'  => 'id TEXT PRIMARY KEY, id_lk TEXT, sumber TEXT, nama_barang TEXT, jumlah INTEGER, satuan TEXT, keterangan TEXT',
        'detail_vendor_lk'       => 'id TEXT PRIMARY KEY, id_lk TEXT, nama_vendor TEXT, tanggal_kirim TEXT, tanggal_kembali TEXT, keterangan TEXT',
        'lembar_kerja_preventif' => 'id TEXT PRIMARY KEY, no_order TEXT, id_aset_series TEXT, tanggal_pemeriksaan TEXT, teknisi TEXT, hasil_pemeriksaan TEXT, catatan TEXT',
        'riwayat_lokasi_aset'    => 'id TEXT PRIMARY KEY, id_aset_series TEXT, lokasi_asal TEXT, lokasi_tujuan TEXT, tanggal TEXT, alasan TEXT, petugas TEXT, catatan TEXT',
        'peminjaman_aset'        => 'id TEXT PRIMARY KEY, id_aset_series TEXT, nama_peminjam TEXT, unit_peminjam TEXT, tgl_pinjam TEXT, tgl_kembali_aktual TEXT, status TEXT, created_at TEXT',
        'riwayat_kanibal'        => 'id TEXT PRIMARY KEY, no_order_lk TEXT, id_series_donor TEXT, id_series_penerima TEXT, nama_komponen TEXT, tanggal TEXT, petugas TEXT, created_at TEXT',
        'penghapusan_aset'       => 'id TEXT PRIMARY KEY, id_aset_series TEXT, no_ba TEXT, tgl_ba TEXT, tindak_lanjut TEXT',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $p = $this->db->getPrefix();
        foreach (self::KOLOM as $t => $kolom) {
            $this->db->query("DROP TABLE IF EXISTS {$p}{$t}");
            $this->db->query("CREATE TABLE {$p}{$t} ({$kolom})");
        }
        $this->db->table('pengguna')->insertBatch([
            ['id' => 'admin-1', 'email' => 'a@t', 'nama_lengkap' => 'Admin', 'role' => 'Admin', 'unit' => 'IPSRS', 'aktif' => 1],
            ['id' => 'tech-1', 'email' => 't@t', 'nama_lengkap' => 'Teknisi', 'role' => 'Teknisi', 'unit' => 'IPSRS', 'aktif' => 1],
        ]);
        $this->db->table('master_lokasi')->insertBatch([
            ['id' => 'lok-isi', 'gedung' => 'Utama', 'lantai' => null, 'nama_ruangan' => 'Dahlia', 'nama_unit' => 'Dahlia'],
            ['id' => 'lok-kosong', 'gedung' => 'Utama', 'lantai' => '2', 'nama_ruangan' => 'Gudang Lama', 'nama_unit' => 'IPSRS'],
        ]);
        $this->db->table('aset')->insert(['id' => 'a-ac', 'nama' => 'AC Split', 'jenis' => 'Sarana', 'kategori' => 'Elektronik', 'unit_pengelola' => 'IPSRS']);
        foreach (['u-1', 'u-2'] as $id) {
            $this->db->table('aset_series')->insert(['id' => $id, 'id_aset' => 'a-ac', 'id_lokasi' => 'lok-isi', 'nomor_aset' => 'INV-' . $id, 'kondisi' => 'Baik', 'status' => 'Tersedia']);
        }
        $this->db->table('laporan_kerusakan')->insertBatch([
            ['id' => 'lk-1', 'no_order' => 'LK-SATU', 'tanggal' => '2026-10-01', 'keluhan' => 'AC-SATU bocor', 'tindakan' => 'Ganti selang', 'teknisi' => 'Teknisi', 'status' => 'Selesai', 'response_time' => 10, 'down_time' => 90, 'id_aset_series' => 'u-1'],
            ['id' => 'lk-2', 'no_order' => 'LK-DUA', 'tanggal' => '2026-11-01', 'keluhan' => 'AC-SATU berisik', 'tindakan' => null, 'teknisi' => 'Teknisi', 'status' => 'Survei', 'response_time' => 5, 'down_time' => null, 'id_aset_series' => 'u-1'],
            ['id' => 'lk-lain', 'no_order' => 'LK-LAIN', 'tanggal' => '2026-11-02', 'keluhan' => 'UNIT-LAIN mati', 'tindakan' => null, 'teknisi' => null, 'status' => 'Laporan Masuk', 'response_time' => null, 'down_time' => 30, 'id_aset_series' => 'u-2'],
        ]);
        $this->db->table('detail_suku_cadang_lk')->insertBatch([
            ['id' => 'sc-1', 'id_lk' => 'lk-1', 'sumber' => 'Gudang', 'nama_barang' => 'Selang Drain', 'jumlah' => 2, 'satuan' => 'pcs'],
            ['id' => 'sc-lain', 'id_lk' => 'lk-lain', 'sumber' => 'Gudang', 'nama_barang' => 'BARANG-UNIT-LAIN', 'jumlah' => 5, 'satuan' => 'pcs'],
        ]);
        $this->db->table('lembar_kerja_preventif')->insertBatch([
            ['id' => 'p-1', 'no_order' => 'LKP-1', 'id_aset_series' => 'u-1', 'tanggal_pemeriksaan' => '2026-09-10', 'teknisi' => 'Teknisi', 'hasil_pemeriksaan' => 'Baik', 'catatan' => 'Filter bersih'],
            ['id' => 'p-tanpa-unit', 'no_order' => 'LKP-LAMA', 'id_aset_series' => null, 'tanggal_pemeriksaan' => '2026-08-01', 'teknisi' => 'Teknisi', 'hasil_pemeriksaan' => 'Baik', 'catatan' => 'LKP-TANPA-UNIT'],
        ]);
        $this->db->table('riwayat_lokasi_aset')->insert(['id' => 'm-1', 'id_aset_series' => 'u-1', 'lokasi_asal' => 'Kenanga', 'lokasi_tujuan' => 'Dahlia', 'tanggal' => '2026-08-15', 'alasan' => 'Pindah Ruangan', 'petugas' => 'Admin']);
        $this->db->table('peminjaman_aset')->insert(['id' => 'pj-1', 'id_aset_series' => 'u-1', 'nama_peminjam' => 'NAMA-PEMINJAM', 'unit_peminjam' => 'IGD', 'tgl_pinjam' => '2026-07-01', 'tgl_kembali_aktual' => '2026-07-05', 'status' => 'Selesai']);
    }

    protected function tearDown(): void
    {
        foreach (array_keys(self::KOLOM) as $t) {
            $this->db->query('DROP TABLE IF EXISTS ' . $this->db->getPrefix() . $t);
        }
        parent::tearDown();
    }

    private function sebagai(string $user)
    {
        return $this->withSession(['user_id' => $user]);
    }

    private function kirim(string $url, array $data, string $user = 'admin-1')
    {
        return $this->sebagai($user)->post($url, $data + [config('Security')->tokenName => service('security')->getHash()]);
    }

    private function jumlahRuangan(): int
    {
        return $this->db->table('master_lokasi')->countAllResults();
    }

    public function testAdminSeesRoomsWithTheirUnitCount(): void
    {
        $body = (string) $this->sebagai('admin-1')->get('ipsrs/ruangan')->response()->getBody();

        $this->assertStringContainsString('Gudang Lama', $body);
        $this->assertMatchesRegularExpression('/Dahlia.*?font-mono[^>]*>2</s', $body);
    }

    public function testAdminCanAddARoomThatIsThenSelectable(): void
    {
        $this->kirim('ipsrs/ruangan/tambah', ['gedung' => 'Utama', 'lantai' => '3', 'nama_ruangan' => 'Ruang Perawat', 'nama_unit' => 'Cempaka']);

        $this->assertSame(3, $this->jumlahRuangan());
        $this->assertSame('3', $this->db->table('master_lokasi')->where('nama_ruangan', 'Ruang Perawat')->get()->getRow('lantai'));
    }

    public function testDuplicateRoomIsRejectedEvenWithDifferentSpacing(): void
    {
        $this->kirim('ipsrs/ruangan/tambah', ['gedung' => 'utama', 'lantai' => '', 'nama_ruangan' => 'D A H L I A', 'nama_unit' => 'dahlia']);
        $this->kirim('ipsrs/ruangan/tambah', ['gedung' => 'Utama', 'lantai' => '', 'nama_ruangan' => '', 'nama_unit' => 'Kosong']);

        $this->assertSame(2, $this->jumlahRuangan());
    }

    public function testRoomInUseCannotBeDeletedButAnEmptyOneCan(): void
    {
        $this->kirim('ipsrs/ruangan/lok-isi/delete', []);
        $this->kirim('ipsrs/ruangan/lok-kosong/delete', []);

        $this->assertSame(['lok-isi'], array_column($this->db->table('master_lokasi')->get()->getResultArray(), 'id'));
    }

    public function testEditKeepsUnitsInPlace(): void
    {
        $this->kirim('ipsrs/ruangan/lok-isi/edit', ['gedung' => 'Utama', 'lantai' => '1', 'nama_ruangan' => 'Dahlia Baru', 'nama_unit' => 'Dahlia']);

        $this->assertSame('Dahlia Baru', $this->db->table('master_lokasi')->where('id', 'lok-isi')->get()->getRow('nama_ruangan'));
        $this->assertSame(2, $this->db->table('aset_series')->where('id_lokasi', 'lok-isi')->countAllResults());
    }

    public function testTechnicianCannotManageRooms(): void
    {
        $this->sebagai('tech-1')->get('ipsrs/ruangan')->assertRedirectTo('/ipsrs');
        $this->kirim('ipsrs/ruangan/tambah', ['gedung' => 'Utama', 'nama_ruangan' => 'Teknisi', 'nama_unit' => 'Teknisi'], 'tech-1')->assertRedirectTo('/ipsrs');
        $this->kirim('ipsrs/ruangan/lok-kosong/delete', [], 'tech-1')->assertRedirectTo('/ipsrs');

        $this->assertSame(2, $this->jumlahRuangan());
    }

    public function testCardShowsOnlyThisUnitsHistory(): void
    {
        $body = (string) $this->sebagai('admin-1')->get('ipsrs/aset/series/u-1/kartu')->response()->getBody();

        foreach (['LK-SATU', 'LK-DUA', 'Ganti selang', 'Selang Drain', 'LKP-1', 'Kenanga', 'IPSRS / Rumah Tangga', 'NAMA-PEMINJAM'] as $ada) {
            $this->assertStringContainsString($ada, $body);
        }
        foreach (['LK-LAIN', 'BARANG-UNIT-LAIN', 'LKP-TANPA-UNIT'] as $tidak) {
            $this->assertStringNotContainsString($tidak, $body);
        }
    }

    public function testCardSummaryIsCountedFromTheUnitData(): void
    {
        $body = (string) $this->sebagai('admin-1')->get('ipsrs/aset/series/u-1/kartu')->response()->getBody();

        $this->assertStringContainsString('<b>2</b><span>Laporan kerusakan (1 belum selesai)', $body);
        $this->assertStringContainsString('<b>90 mnt</b><span>Total waktu henti', $body);
        $this->assertStringContainsString('<b>2</b><span>Suku cadang terpakai', $body);
    }

    public function testUnitWithoutHistoryStillHasACard(): void
    {
        $this->db->table('laporan_kerusakan')->where('id_aset_series', 'u-2')->delete();
        $r = $this->sebagai('admin-1')->get('ipsrs/aset/series/u-2/kartu');

        $r->assertOK();
        $this->assertStringContainsString('Belum ada laporan kerusakan', (string) $r->response()->getBody());
        $this->assertStringContainsString('<b>-</b><span>Total waktu henti', (string) $r->response()->getBody());
    }

    public function testTechnicianCanReadTheCardWithoutBorrowerNames(): void
    {
        $r = $this->sebagai('tech-1')->get('ipsrs/aset/series/u-1/kartu');

        $r->assertOK();
        $this->assertStringContainsString('LK-SATU', (string) $r->response()->getBody());
        $this->assertStringNotContainsString('NAMA-PEMINJAM', (string) $r->response()->getBody());
    }

    public function testCardNeedsLogin(): void
    {
        $this->get('ipsrs/aset/series/u-1/kartu')->assertRedirectTo('/login');
    }
}
