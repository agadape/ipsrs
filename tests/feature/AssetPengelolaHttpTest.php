<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Unit Pengelola hanya label dan filter katalog aset.
 *
 * @internal
 */
final class AssetPengelolaHttpTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    private string $prefix = '';

    protected function setUp(): void
    {
        parent::setUp();
        // Query agregat AsetModel::getAll menulis nama tabel mentah seperti di production (tanpa prefix).
        $this->prefix = $this->db->getPrefix();
        $this->db->setPrefix('');
        $p = '';
        foreach (['aset_series', 'aset', 'kategori_aset', 'master_lokasi', 'pengguna'] as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$p}{$table}");
        }
        $this->db->query("CREATE TABLE {$p}pengguna (id TEXT PRIMARY KEY, email TEXT, nama_lengkap TEXT, role TEXT, unit TEXT, aktif INTEGER)");
        $this->db->query("CREATE TABLE {$p}aset (id TEXT PRIMARY KEY, nama TEXT, jenis TEXT, kategori TEXT, unit_pengelola TEXT, keterangan TEXT)");
        $this->db->query("CREATE TABLE {$p}aset_series (id TEXT PRIMARY KEY, id_aset TEXT, id_lokasi TEXT, nomor_aset TEXT, status TEXT)");
        $this->db->query("CREATE TABLE {$p}master_lokasi (id TEXT PRIMARY KEY, gedung TEXT, lantai TEXT, nama_ruangan TEXT, nama_unit TEXT)");
        $this->db->query("CREATE TABLE {$p}kategori_aset (id TEXT PRIMARY KEY, nama_kategori TEXT)");
        $this->db->table('pengguna')->insert(['id' => 'admin-1', 'email' => 'a@test', 'nama_lengkap' => 'Admin', 'role' => 'Admin', 'unit' => 'IPSRS', 'aktif' => 1]);
        foreach ([['a-ips', 'Genset Utama', 'IPSRS'], ['a-it', 'Server Rak', 'IT'], ['a-med', 'Infusion Pump', 'IPAM'], ['a-old', 'Katalog Lama', null]] as [$id, $nama, $unit]) {
            $this->db->table('aset')->insert(['id' => $id, 'nama' => $nama, 'jenis' => 'Sarana', 'kategori' => 'Umum', 'unit_pengelola' => $unit]);
        }
    }

    protected function tearDown(): void
    {
        foreach (['aset_series', 'aset', 'kategori_aset', 'master_lokasi', 'pengguna'] as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$table}");
        }
        $this->db->setPrefix($this->prefix);
        parent::tearDown();
    }

    private function daftar(string $query = ''): string
    {
        return (string) $this->withSession(['user_id' => 'admin-1'])->get('ipsrs/aset' . $query)->response()->getBody();
    }

    private function simpan(string $url, array $data): void
    {
        $this->withSession(['user_id' => 'admin-1'])->post($url, $data + [
            config('Security')->tokenName => service('security')->getHash(),
            'nama' => 'Katalog Uji', 'jenis' => 'Sarana', 'kategori' => 'Umum',
        ]);
    }

    public function testListFiltersByUnitPengelola(): void
    {
        $body = $this->daftar('?pengelola=IPAM');

        self::assertStringContainsString('Infusion Pump', $body);
        self::assertStringNotContainsString('Genset Utama', $body);
        self::assertStringNotContainsString('Server Rak', $body);
        self::assertStringNotContainsString('Katalog Lama', $body);
    }

    public function testUnlabelledCatalogsCanBeListedOnTheirOwn(): void
    {
        $body = $this->daftar('?pengelola=BELUM');

        self::assertStringContainsString('Katalog Lama', $body);
        self::assertStringNotContainsString('Infusion Pump', $body);
    }

    public function testTypingTheLabelFindsItsAssets(): void
    {
        $body = $this->daftar('?q=ipam');

        self::assertStringContainsString('Infusion Pump', $body);
        self::assertStringNotContainsString('Server Rak', $body);
    }

    public function testUnlabelledCatalogStaysVisibleAndIsNotGuessed(): void
    {
        $body = $this->daftar();

        self::assertStringContainsString('Katalog Lama', $body);
        self::assertStringContainsString('Belum ditentukan', $body);
    }

    public function testFilterButtonsKeepTheOtherFilters(): void
    {
        $body = html_entity_decode($this->daftar('?q=Server'));

        self::assertStringContainsString('q=Server&pengelola=IT', $body);
    }

    public function testNewCatalogStoresItsUnitPengelola(): void
    {
        $this->simpan('ipsrs/aset/tambah', ['unit_pengelola' => 'IT']);

        self::assertSame('IT', $this->db->table('aset')->where('nama', 'Katalog Uji')->get()->getRow('unit_pengelola'));
    }

    public function testMissingOrUnknownUnitPengelolaIsRejected(): void
    {
        $this->simpan('ipsrs/aset/tambah', []);
        $this->simpan('ipsrs/aset/tambah', ['unit_pengelola' => 'AKOMODASI']);

        self::assertSame(0, $this->db->table('aset')->where('nama', 'Katalog Uji')->countAllResults());
    }

    public function testEveryUnitFollowsTheLabelOfItsCatalog(): void
    {
        foreach (['u-1', 'u-2'] as $id) {
            $this->db->table('aset_series')->insert(['id' => $id, 'id_aset' => 'a-med', 'nomor_aset' => 'INV-' . $id, 'status' => 'Tersedia']);
        }
        $scan = fn(string $id): string => (string) $this->get('ipsrs/aset/scan/' . $id)->response()->getBody();

        self::assertStringContainsString('IPAM (Medis)', $scan('u-1'));
        self::assertStringContainsString('IPAM (Medis)', $scan('u-2'));

        $this->db->table('aset')->where('id', 'a-med')->update(['unit_pengelola' => 'IPSRS']);

        foreach (['u-1', 'u-2'] as $id) {
            self::assertStringContainsString('IPSRS / Rumah Tangga', $scan($id));
            self::assertStringNotContainsString('IPAM (Medis)', $scan($id));
        }
    }

    public function testExistingCatalogCanBeLabelled(): void
    {
        $this->simpan('ipsrs/aset/a-old/edit', ['unit_pengelola' => 'IPSRS']);

        self::assertSame('IPSRS', $this->db->table('aset')->where('id', 'a-old')->get()->getRow('unit_pengelola'));
    }
}
