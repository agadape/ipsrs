<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Foto kerusakan dari formulir publik. Setiap foto digambar ulang menjadi JPEG baru sehingga
 * EXIF (termasuk koordinat GPS) dan isi tersembunyi tidak ikut tersimpan.
 */
final class FotoLaporan
{
    public const MAX_FOTO = 3;
    public const MAX_SIZE_BYTES = 5 * 1024 * 1024;
    /** Total semua foto dalam satu laporan; di bawah post_max_size server (10 MB). */
    public const MAX_TOTAL_BYTES = 9 * 1024 * 1024;
    public const MAX_SISI = 1600;
    private const MAX_PIXEL = 50_000_000;

    /** Pesan kesalahan, atau null bila file layak diproses. */
    public function validate(string $path): ?string
    {
        $size = is_file($path) ? (int) filesize($path) : 0;
        if ($size === 0) {
            return 'Foto tidak dapat dibaca. Silakan pilih foto kembali.';
        }
        if ($size > self::MAX_SIZE_BYTES) {
            return 'Ukuran setiap foto maksimal 5 MB.';
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $info = @getimagesize($path);
        if (!in_array($mime, ['image/jpeg', 'image/png'], true) || $info === false
            || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return 'Foto hanya menerima file JPG atau PNG yang valid.';
        }
        $pixel = $info[0] * $info[1];
        if ($pixel < 1 || $pixel > self::MAX_PIXEL || !$this->cukupMemori($pixel)) {
            return 'Resolusi foto terlalu besar. Perkecil foto lalu coba lagi.';
        }
        return null;
    }

    /** Simpan ulang sebagai JPEG dan kembalikan storage key. */
    public function store(string $path): string
    {
        $error = $this->validate($path);
        if ($error !== null) {
            throw new RuntimeException($error);
        }
        $jenis = getimagesize($path)[2];
        $asal = $jenis === IMAGETYPE_PNG ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if ($asal === false) {
            throw new RuntimeException('Foto rusak atau tidak lengkap.');
        }

        $w = imagesx($asal);
        $h = imagesy($asal);
        $skala = min(1, self::MAX_SISI / max($w, $h));
        $nw = max(1, (int) round($w * $skala));
        $nh = max(1, (int) round($h * $skala));
        $hasil = imagecreatetruecolor($nw, $nh);
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        imagecopyresampled($hasil, $asal, 0, 0, 0, 0, $nw, $nh, $w, $h);
        unset($asal);
        if ($jenis === IMAGETYPE_JPEG) {
            $hasil = $this->luruskan($hasil, $path);
        }

        $dir = $this->storageDirectory();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder foto tidak dapat dibuat.');
        }
        $key = bin2hex(random_bytes(16)) . '.jpg';
        if (!imagejpeg($hasil, $dir . DIRECTORY_SEPARATOR . $key, 82)) {
            $this->delete($key);
            throw new RuntimeException('Foto tidak dapat disimpan.');
        }
        return $key;
    }

    public function resolve(string $key): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.jpg$/D', $key)) {
            return null;
        }
        $path = $this->storageDirectory() . DIRECTORY_SEPARATOR . $key;
        return is_file($path) ? $path : null;
    }

    public function delete(string $key): void
    {
        $path = $this->resolve($key);
        if ($path !== null && !@unlink($path)) {
            log_message('error', '[FotoLaporan] File foto tidak dapat dihapus: {key}', ['key' => $key]);
        }
    }

    /** Terapkan orientasi EXIF sebelum metadata dibuang, supaya foto HP tidak miring. */
    private function luruskan(\GdImage $img, string $path): \GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $orientasi = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        if (in_array($orientasi, [2, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        } elseif ($orientasi === 4) {
            imageflip($img, IMG_FLIP_VERTICAL);
        }
        $putar = match ($orientasi) {
            3       => 180,
            5, 8    => 90,
            6, 7    => 270,
            default => 0,
        };
        return $putar === 0 ? $img : (imagerotate($img, $putar, 0) ?: $img);
    }

    /** GD memakai sekitar 4 byte per piksel; tolak lebih awal daripada proses mati kehabisan memori. */
    private function cukupMemori(int $pixel): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit <= 0) {
            return true;
        }
        $butuh = $pixel * 5 + self::MAX_SISI * self::MAX_SISI * 10;
        return memory_get_usage(true) + $butuh < $limit;
    }

    private function storageDirectory(): string
    {
        return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'lk';
    }
}
