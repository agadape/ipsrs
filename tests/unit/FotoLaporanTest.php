<?php

use App\Libraries\FotoLaporan;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class FotoLaporanTest extends CIUnitTestCase
{
    /** @var list<string> */
    private array $files = [];
    /** @var list<string> */
    private array $keys = [];

    protected function tearDown(): void
    {
        array_map([new FotoLaporan(), 'delete'], $this->keys);
        array_map(static fn(string $f) => is_file($f) && unlink($f), $this->files);
        parent::tearDown();
    }

    private function file(string $isi): string
    {
        $this->files[] = $path = (string) tempnam(sys_get_temp_dir(), 'foto-');
        file_put_contents($path, $isi);
        return $path;
    }

    private function gambar(int $w, int $h, string $jenis = 'jpeg'): string
    {
        $img = imagecreatetruecolor($w, $h);
        ob_start();
        $jenis === 'png' ? imagepng($img) : imagejpeg($img);
        return (string) ob_get_clean();
    }

    private function simpan(string $isi): string
    {
        $foto = new FotoLaporan();
        $this->keys[] = $key = $foto->store($this->file($isi));
        return (string) $foto->resolve($key);
    }

    public function testStoresPhotoOutsidePublicRootWithServerGeneratedName(): void
    {
        $path = $this->simpan($this->gambar(40, 30, 'png'));

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.jpg$/', basename($path));
        $this->assertStringStartsWith(rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads', $path);
        $this->assertSame(IMAGETYPE_JPEG, getimagesize($path)[2]);
    }

    public function testLargePhotoIsResized(): void
    {
        [$w, $h] = getimagesize($this->simpan($this->gambar(3200, 1600)));

        $this->assertSame([1600, 800], [$w, $h]);
    }

    public function testMetadataIsRemovedAndOrientationIsApplied(): void
    {
        $tiff = "II*\0" . pack('V', 8) . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, 6, 0) . pack('V', 0) . 'GPS-RAHASIA';
        $app1 = "Exif\0\0" . $tiff;
        $jpeg = $this->gambar(60, 20);
        $path = $this->simpan(substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($jpeg, 2));

        $hasil = (string) file_get_contents($path);
        $this->assertStringNotContainsString('GPS-RAHASIA', $hasil);
        $this->assertStringNotContainsString('Exif', $hasil);
        if (function_exists('exif_read_data')) {
            $this->assertSame([20, 60], array_slice(getimagesize($path), 0, 2));
        }
    }

    public function testRejectsNonImagesRegardlessOfName(): void
    {
        $foto = new FotoLaporan();
        $pesan = 'Foto hanya menerima file JPG atau PNG yang valid.';

        $this->assertSame($pesan, $foto->validate($this->file('<?php echo 1;')));
        $this->assertSame($pesan, $foto->validate($this->file('<svg xmlns="http://www.w3.org/2000/svg"></svg>')));
        $this->assertSame($pesan, $foto->validate($this->file('%PDF-1.4')));
    }

    public function testPayloadAppendedToAnImageIsNotStored(): void
    {
        $path = $this->simpan($this->gambar(20, 20) . '<?php system("id"); ?>');

        $this->assertStringNotContainsString('<?php', (string) file_get_contents($path));
    }

    public function testRejectsOversizedFile(): void
    {
        $this->assertSame(
            'Ukuran setiap foto maksimal 5 MB.',
            (new FotoLaporan())->validate($this->file(str_repeat('a', FotoLaporan::MAX_SIZE_BYTES + 1))),
        );
    }

    public function testRejectsImageWithTooManyPixelsBeforeDecoding(): void
    {
        // Header PNG 20000 x 20000 tanpa data gambar.
        $ihdr = 'IHDR' . pack('NN', 20000, 20000) . "\x08\x02\0\0\0";
        $png = "\x89PNG\r\n\x1a\n" . pack('N', 13) . $ihdr . pack('N', crc32($ihdr));

        $this->assertSame('Resolusi foto terlalu besar. Perkecil foto lalu coba lagi.', (new FotoLaporan())->validate($this->file($png)));
    }

    public function testStorageKeyCannotEscapeItsDirectory(): void
    {
        $foto = new FotoLaporan();

        $this->assertNull($foto->resolve('../../.env'));
        $this->assertNull($foto->resolve('..%2f..%2f.env'));
        $this->assertNull($foto->resolve(str_repeat('a', 32) . '.php'));
    }
}
