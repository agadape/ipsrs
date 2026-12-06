<?php

use App\Libraries\FotoLaporan;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Foto pelapor mengikuti izin LK; label pengelola LK mengikuti katalog asetnya.
 *
 * @internal
 */
final class LkFotoDanPengelolaHttpTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    private const TABLES = ['pengguna', 'laporan_kerusakan', 'lampiran_lk', 'detail_suku_cadang_lk', 'aset', 'aset_series', 'master_lokasi', 'kode_kerusakan', 'barang_persediaan', 'jadwal_preventif', 'lembar_kerja_preventif'];
    private string $key = '';

    protected function setUp(): void
    {
        parent::setUp();
        $p = $this->db->getPrefix();
        $kolom = [
            'pengguna' => 'id TEXT PRIMARY KEY, email TEXT, nama_lengkap TEXT, role TEXT, unit TEXT, aktif INTEGER',
            'laporan_kerusakan' => 'id TEXT PRIMARY KEY, no_order TEXT, tanggal TEXT, jam_laporan TEXT, keluhan TEXT, kode TEXT, pelapor TEXT, unit_pelapor TEXT, lokasi TEXT, id_aset_series TEXT, nama_aset TEXT, teknisi TEXT, status TEXT, response_time INTEGER, down_time INTEGER, tindakan TEXT',
            'lampiran_lk' => 'id TEXT PRIMARY KEY, id_lk TEXT, urutan INTEGER, storage_key TEXT, ukuran INTEGER, created_at TEXT',
            'detail_suku_cadang_lk' => 'id TEXT PRIMARY KEY, id_lk TEXT, id_barang TEXT, sumber TEXT, nama_barang TEXT, jumlah INTEGER',
            'aset' => 'id TEXT PRIMARY KEY, nama TEXT, jenis TEXT, kategori TEXT, unit_pengelola TEXT',
            'aset_series' => 'id TEXT PRIMARY KEY, id_aset TEXT, id_lokasi TEXT, nomor_aset TEXT, status TEXT',
            'master_lokasi' => 'id TEXT PRIMARY KEY, gedung TEXT, lantai TEXT, nama_ruangan TEXT, nama_unit TEXT',
            'kode_kerusakan' => 'id TEXT PRIMARY KEY, kode TEXT, nama TEXT',
            'barang_persediaan' => 'id TEXT PRIMARY KEY, stok_tersedia INTEGER, minimum_stok INTEGER',
            'jadwal_preventif' => 'id TEXT PRIMARY KEY, id_aset TEXT, aset TEXT, lokasi TEXT, tanggal TEXT, status TEXT, teknisi TEXT',
            'lembar_kerja_preventif' => 'id TEXT PRIMARY KEY, id_jadwal TEXT, id_aset_series TEXT, kategori TEXT, tanggal_pemeriksaan TEXT, teknisi TEXT, hasil_pemeriksaan TEXT, catatan TEXT',
        ];
        foreach (self::TABLES as $t) {
            $this->db->query("DROP TABLE IF EXISTS {$p}{$t}");
            $this->db->query("CREATE TABLE {$p}{$t} ({$kolom[$t]})");
        }
        $this->db->table('pengguna')->insertBatch([
            ['id' => 'admin-1', 'email' => 'a@t', 'nama_lengkap' => 'Admin', 'role' => 'Admin', 'unit' => 'IPSRS', 'aktif' => 1],
            ['id' => 'tech-1', 'email' => 't@t', 'nama_lengkap' => 'Teknisi', 'role' => 'Teknisi', 'unit' => 'IPSRS', 'aktif' => 1],
            ['id' => 'tech-2', 'email' => 'u@t', 'nama_lengkap' => 'Teknisi Lain', 'role' => 'Teknisi', 'unit' => 'IPSRS', 'aktif' => 1],
        ]);
        foreach ([['med', 'IPAM'], ['it', 'IT'], ['kosong', null]] as [$id, $unit]) {
            $this->db->table('aset')->insert(['id' => "a-{$id}", 'nama' => "Aset {$id}", 'jenis' => 'Sarana', 'kategori' => 'Umum', 'unit_pengelola' => $unit]);
            $this->db->table('aset_series')->insert(['id' => "u-{$id}", 'id_aset' => "a-{$id}", 'nomor_aset' => "INV-{$id}", 'status' => 'Dipinjam']);
        }
        foreach ([['lk-med', 'u-med'], ['lk-it', 'u-it'], ['lk-kosong', 'u-kosong'], ['lk-tanpa', null]] as [$id, $unit]) {
            $this->db->table('laporan_kerusakan')->insert([
                'id' => $id, 'no_order' => strtoupper("order-{$id}"), 'tanggal' => date('Y-m-d'), 'jam_laporan' => '08:00', 'keluhan' => "Keluhan {$id}",
                'kode' => 'PR', 'pelapor' => 'Perawat', 'unit_pelapor' => 'IGD', 'lokasi' => 'IGD', 'id_aset_series' => $unit, 'teknisi' => 'Teknisi', 'status' => 'Survei',
            ]);
        }
        $this->db->table('lembar_kerja_preventif')->insertBatch([
            ['id' => 'l-1', 'id_jadwal' => null, 'id_aset_series' => 'u-med', 'kategori' => 'K', 'tanggal_pemeriksaan' => date('Y-m-d'), 'teknisi' => 'T', 'hasil_pemeriksaan' => 'Baik', 'catatan' => 'PM-MEDIS'],
            ['id' => 'l-2', 'id_jadwal' => null, 'id_aset_series' => 'u-it', 'kategori' => 'K', 'tanggal_pemeriksaan' => date('Y-m-d'), 'teknisi' => 'T', 'hasil_pemeriksaan' => 'Baik', 'catatan' => 'PM-IT'],
        ]);

        $img = tempnam(sys_get_temp_dir(), 'foto-');
        imagejpeg(imagecreatetruecolor(10, 10), $img);
        $this->key = (new FotoLaporan())->store($img);
        unlink($img);
        $this->db->table('lampiran_lk')->insert(['id' => 'f-1', 'id_lk' => 'lk-med', 'urutan' => 1, 'storage_key' => $this->key, 'ukuran' => 1]);
    }

    protected function tearDown(): void
    {
        (new FotoLaporan())->delete($this->key);
        foreach (self::TABLES as $t) {
            $this->db->query('DROP TABLE IF EXISTS ' . $this->db->getPrefix() . $t);
        }
        parent::tearDown();
    }

    private function body(string $url, string $user = 'admin-1'): string
    {
        return (string) $this->withSession(['user_id' => $user])->get($url)->response()->getBody();
    }

    private function fotoDitolak(string $url, string $user): void
    {
        try {
            $this->withSession(['user_id' => $user])->get($url);
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
            return;
        }
        $this->fail('Foto seharusnya tidak dapat dibuka.');
    }

    public function testAdminAndAssignedTechnicianCanOpenThePhoto(): void
    {
        foreach (['admin-1', 'tech-1'] as $user) {
            $r = $this->withSession(['user_id' => $user])->get('ipsrs/lk/lk-med/foto/f-1');
            $r->assertOK();
            $this->assertStringStartsWith('image/jpeg', $r->response()->getHeaderLine('Content-Type'));
            $this->assertSame('nosniff', $r->response()->getHeaderLine('X-Content-Type-Options'));
            $this->assertStringStartsWith("\xFF\xD8", (string) $r->response()->getBody());
        }
    }

    public function testOtherTechnicianCannotOpenThePhoto(): void
    {
        $this->fotoDitolak('ipsrs/lk/lk-med/foto/f-1', 'tech-2');
    }

    public function testPhotoCannotBeOpenedThroughAnotherReport(): void
    {
        $this->fotoDitolak('ipsrs/lk/lk-it/foto/f-1', 'admin-1');
    }

    public function testVisitorWithoutLoginIsSentToLogin(): void
    {
        $this->get('ipsrs/lk/lk-med/foto/f-1')->assertRedirectTo('/login');
    }

    public function testDeletingTheReportAlsoRemovesItsPhoto(): void
    {
        $this->withSession(['user_id' => 'admin-1'])->post('ipsrs/lk/lk-med/delete', [
            config('Security')->tokenName => service('security')->getHash(),
        ]);

        $this->assertSame(0, $this->db->table('laporan_kerusakan')->where('id', 'lk-med')->countAllResults());
        $this->assertSame(0, $this->db->table('lampiran_lk')->countAllResults());
        $this->assertNull((new FotoLaporan())->resolve($this->key));
    }

    public function testLkListFollowsTheCatalogLabel(): void
    {
        $ipam = $this->body('ipsrs/lk?pengelola=IPAM');
        $this->assertStringContainsString('Keluhan lk-med', $ipam);
        $this->assertStringNotContainsString('Keluhan lk-it', $ipam);
        $this->assertStringNotContainsString('Keluhan lk-tanpa', $ipam);
    }

    public function testReportsWithoutAssetOrLabelAreNotGuessed(): void
    {
        $belum = $this->body('ipsrs/lk?pengelola=BELUM');
        $this->assertStringContainsString('Keluhan lk-kosong', $belum);
        $this->assertStringContainsString('Keluhan lk-tanpa', $belum);
        $this->assertStringNotContainsString('Keluhan lk-med', $belum);
    }

    public function testFilteredReportsAddUpToTheTotal(): void
    {
        $hitung = function (string $query): int {
            preg_match('/(\d+) laporan<\/span>/', $this->body('ipsrs/laporan' . $query), $m);
            return (int) ($m[1] ?? -1);
        };
        $perLabel = array_map(fn($k) => $hitung('?pengelola=' . $k), array_keys(\App\Config\IPSRS::pilihanPengelola()));

        $this->assertSame(4, $hitung(''));
        $this->assertSame(4, array_sum($perLabel));
    }

    public function testPreventiveExportFollowsTheFilterAndNamesIt(): void
    {
        $body = $this->body('ipsrs/laporan/export-print-preventif?pengelola=IPAM');

        $this->assertStringContainsString('PM-MEDIS', $body);
        $this->assertStringNotContainsString('PM-IT', $body);
        $this->assertStringContainsString('Unit Pengelola: IPAM (Medis)', $body);
    }
}
