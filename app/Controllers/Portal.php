<?php

namespace App\Controllers;

use App\Models\LKModel;
use App\Models\LampiranLkModel;
use App\Models\AsetSeriesModel;
use App\Config\IPSRS;
use App\Libraries\AsetLifecycle;
use App\Libraries\FotoLaporan;

class Portal extends BaseController
{
    public function lapor()
    {
        $aset = array_values(array_filter(
            (new AsetSeriesModel())->getAllWithParent(),
            static fn(array $row): bool => AsetLifecycle::canReceiveLk($row['status'] ?? null)
        ));

        return view('pages/portal/lapor', [
            'aset' => $aset,
            'aset_id' => $this->request->getGet('aset_id')
        ]);
    }

    public function storeLapor()
    {
        $rules = [
            'pelapor'      => 'required',
            'unit_pelapor' => 'required',
            'keluhan'      => 'required',
            'lokasi'       => 'required',
        ];

        $v = $this->validateOrFail($rules, 'Laporan belum lengkap.');
        if ($v !== true) {
            return $v;
        }

        $kunci = hash('sha256', 'lapor|' . $this->request->getIPAddress());
        if (!service('throttler')->check($kunci, IPSRS::LAPOR_IP_MAX, IPSRS::LAPOR_WINDOW_SECONDS)) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak laporan dikirim dari jaringan ini. Tunggu beberapa menit lalu coba lagi, atau hubungi IPSRS.');
        }

        // Semua foto diperiksa sebelum apa pun disimpan.
        $fotoStorage = new FotoLaporan();
        $unggahan = array_filter(
            $this->request->getFileMultiple('foto') ?? [],
            static fn($file): bool => $file->getError() !== UPLOAD_ERR_NO_FILE
        );
        $fotoError = count($unggahan) > FotoLaporan::MAX_FOTO ? 'Foto maksimal ' . FotoLaporan::MAX_FOTO . ' buah.' : null;
        if (array_sum(array_map(static fn($file): int => (int) $file->getSize(), $unggahan)) > FotoLaporan::MAX_TOTAL_BYTES) {
            $fotoError ??= 'Total ukuran foto maksimal 9 MB.';
        }
        foreach ($unggahan as $file) {
            $fotoError ??= $file->isValid()
                ? $fotoStorage->validate($file->getTempName())
                : 'Foto gagal diunggah atau ukurannya melebihi batas 5 MB.';
        }
        if ($fotoError !== null) {
            return redirect()->back()->withInput()->with('error', $fotoError . ' Laporan belum terkirim; pilih ulang fotonya.');
        }

        $fotoKeys = [];
        try {
            $data = $this->whitelist(['pelapor', 'unit_pelapor', 'keluhan', 'lokasi', 'id_aset_series']);
            $data['tanggal'] = date('Y-m-d');
            $data['jam_laporan'] = date('H:i');
            $data['status'] = IPSRS::STATUS_LK[0];
            $data['kode'] = 'PR';

            $asetModel = new AsetSeriesModel();
            $asset = null;
            if (empty($data['id_aset_series'])) {
                $data['id_aset_series'] = null;
            } else {
                $asset = $asetModel->getById($data['id_aset_series']);
                if (!$asset || !AsetLifecycle::canReceiveLk($asset['status'] ?? null)) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Aset yang dipilih tidak ditemukan atau sudah dihapuskan. Kosongkan pilihan aset bila ragu.');
                }
                $data['nama_aset'] = $asset['nama_aset'];
            }

            foreach ($unggahan as $file) {
                $fotoKeys[] = $fotoStorage->store($file->getTempName());
            }

            $db = \Config\Database::connect();
            $db->transBegin();
            $model = new LKModel();
            $lk = $model->createWithRetry($data, fn() => $model->nextNoOrder(), 'no_order');

            $lampiranModel = new LampiranLkModel();
            foreach ($fotoKeys as $i => $key) {
                $lampiranModel->create([
                    'urutan'      => $i + 1,
                    'id_lk'       => $lk['id'],
                    'storage_key' => $key,
                    'ukuran'      => (int) filesize((string) $fotoStorage->resolve($key)),
                ]);
            }

            // Pelapor publik hanya menandai unit sedang ditangani; lokasi master aset tidak diubah dari teks bebas.
            if ($asset && AsetLifecycle::canSyncFromLk($asset['status'] ?? null)) {
                $asetModel->update($asset['id'], ['status' => IPSRS::LK_TO_ASET_STATUS['Survei']]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Laporan tidak dapat disimpan.');
            }
            $db->transCommit();

            return redirect()->to('/lapor/sukses?order=' . $lk['no_order']);
        } catch (\Throwable $e) {
            if (isset($db) && $db->transDepth > 0) {
                $db->transRollback();
            }
            array_map([$fotoStorage, 'delete'], $fotoKeys);
            log_message('error', '[Portal::storeLapor] ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Laporan gagal disimpan. Silakan coba lagi atau hubungi IPSRS.');
        }
    }

    public function sukses()
    {
        return view('pages/portal/sukses', [
            'order' => $this->request->getGet('order')
        ]);
    }
}
