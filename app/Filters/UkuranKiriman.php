<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Kiriman yang melebihi post_max_size sampai ke aplikasi dalam keadaan kosong, sehingga CSRF
 * menolaknya dengan halaman error. Filter ini berjalan sebelum CSRF dan mengembalikan pelapor
 * ke formulir dengan pesan yang dapat dipahami.
 */
class UkuranKiriman implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) !== 'POST') {
            return null;
        }
        $panjang = (int) ($request->getHeaderLine('Content-Length') ?: $request->getServer('CONTENT_LENGTH'));
        $batas = ini_parse_quantity((string) ini_get('post_max_size'));
        if ($batas > 0 && $panjang > $batas) {
            return redirect()->to('/lapor')->with('error', 'Ukuran foto terlalu besar untuk dikirim sekaligus. Kirim ulang laporan dengan foto yang lebih sedikit atau lebih kecil.');
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
