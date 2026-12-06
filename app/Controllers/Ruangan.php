<?php

namespace App\Controllers;

use App\Models\MasterLokasiModel;

/** Data master ruangan (tabel master_lokasi). Khusus Admin, diatur di AuthFilter. */
class Ruangan extends BaseController
{
    private MasterLokasiModel $model;

    public function __construct()
    {
        $this->model = new MasterLokasiModel();
    }

    public function index(): string
    {
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $hanyaMirip = $this->request->getGet('mirip') === '1';
        $ruangan = $this->model->getAllWithUnitCount();

        // Tandai data yang hanya berbeda spasi, titik, atau huruf besar, misalnya "Dahlia" dan "D A H L I A".
        $kelompok = array_count_values(array_map([MasterLokasiModel::class, 'kunciMirip'], $ruangan));
        foreach ($ruangan as &$r) {
            $r['mirip'] = $kelompok[MasterLokasiModel::kunciMirip($r)] > 1;
        }
        unset($r);
        $jumlahMirip = count(array_filter($ruangan, fn($r) => $r['mirip']));

        if ($search !== '') {
            $ruangan = array_filter($ruangan, fn($r) => stripos(
                implode(' ', [$r['gedung'], $r['lantai'] ?? '', $r['nama_ruangan'], $r['nama_unit']]), $search
            ) !== false);
        }
        if ($hanyaMirip) {
            $ruangan = array_filter($ruangan, fn($r) => $r['mirip']);
        }

        return $this->render('pages/ruangan/index', [
            'ruangan'     => array_values($ruangan),
            'search'      => $search,
            'hanyaMirip'  => $hanyaMirip,
            'jumlahMirip' => $jumlahMirip,
        ]);
    }

    public function tambah()
    {
        $data = $this->dataValid();
        if (!is_array($data)) {
            return $data;
        }
        try {
            $this->model->create($data);
        } catch (\Throwable $e) {
            log_message('error', '[Ruangan::tambah] ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan ruangan: ' . $this->friendlyError($e));
        }
        return redirect()->to('/ipsrs/ruangan')->with('success', 'Ruangan "' . $data['nama_ruangan'] . '" berhasil ditambahkan dan sudah bisa dipilih pada form unit aset dan mutasi.');
    }

    public function edit(string $id)
    {
        if (!$this->model->find($id)) {
            return redirect()->to('/ipsrs/ruangan')->with('error', 'Ruangan tidak ditemukan.');
        }
        $data = $this->dataValid($id);
        if (!is_array($data)) {
            return $data;
        }
        try {
            $this->model->update($id, $data);
        } catch (\Throwable $e) {
            log_message('error', '[Ruangan::edit] ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui ruangan: ' . $this->friendlyError($e));
        }
        return redirect()->to('/ipsrs/ruangan')->with('success', 'Ruangan diperbarui. Riwayat mutasi lama tetap memakai nama sebelumnya.');
    }

    public function delete(string $id)
    {
        $ruangan = $this->model->find($id);
        if (!$ruangan) {
            return redirect()->to('/ipsrs/ruangan')->with('error', 'Ruangan tidak ditemukan.');
        }
        $dipakai = $this->model->jumlahUnit($id);
        if ($dipakai > 0) {
            return redirect()->to('/ipsrs/ruangan')->with('error', "Ruangan tidak dapat dihapus karena masih menjadi lokasi {$dipakai} unit aset. Pindahkan unitnya lewat Mutasi Aset terlebih dahulu.");
        }
        try {
            $this->model->delete($id);
        } catch (\Throwable $e) {
            log_message('error', '[Ruangan::delete] ' . $e->getMessage());
            return redirect()->to('/ipsrs/ruangan')->with('error', 'Gagal menghapus ruangan: ' . $this->friendlyError($e));
        }
        return redirect()->to('/ipsrs/ruangan')->with('success', 'Ruangan berhasil dihapus.');
    }

    /** @return array<string, string|null>|\CodeIgniter\HTTP\ResponseInterface */
    private function dataValid(?string $idSendiri = null)
    {
        $v = $this->validateOrFail([
            'gedung'       => 'required|max_length[100]',
            'lantai'       => 'permit_empty|max_length[20]',
            'nama_ruangan' => 'required|max_length[100]',
            'nama_unit'    => 'required|max_length[100]',
        ], 'Lengkapi gedung, nama ruangan, dan unit.');
        if ($v !== true) {
            return $v;
        }
        $post = $this->whitelist(['gedung', 'lantai', 'nama_ruangan', 'nama_unit']);
        $data = [
            'gedung'       => trim((string) $post['gedung']),
            'lantai'       => trim((string) ($post['lantai'] ?? '')) ?: null,
            'nama_ruangan' => trim((string) $post['nama_ruangan']),
            'nama_unit'    => trim((string) $post['nama_unit']),
        ];
        $sama = $this->model->cariMirip($data, $idSendiri);
        if ($sama !== null) {
            return redirect()->back()->withInput()->with('error', 'Ruangan ini sudah ada: '
                . implode(' / ', array_filter([$sama['gedung'], $sama['lantai'], $sama['nama_ruangan'], $sama['nama_unit']]))
                . '. Gunakan data yang sudah ada agar tidak tercatat dua kali.');
        }
        return $data;
    }
}
