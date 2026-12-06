<?php
use App\Config\IPSRS;

$tgl = static fn($v): string => !empty($v) ? tgl($v) : '-';
$menit = static fn($v): string => $v === null || $v === '' ? '-' : number_format((int) $v, 0, ',', '.') . ' mnt';
$lokasi = lokasi_label($series['unit'] ?? null, $series['ruangan'] ?? null);
$isi = static fn($v): string => trim((string) $v) !== '' ? (string) $v : '-';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kartu Riwayat <?= esc($series['nomor_aset'] ?? '') ?> — RSUD Kota Yogyakarta</title>
  <style>
    body { font-family: Arial, sans-serif; color: #111827; margin: 24px auto; max-width: 1000px; padding: 0 16px; font-size: 10pt; }
    h1 { font-size: 15pt; margin: 0; }
    h2 { font-size: 11pt; margin: 22px 0 6px; padding-bottom: 4px; border-bottom: 2px solid #b91c1c; }
    .sub { color: #4b5563; margin: 2px 0 14px; }
    .actions { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 16px; }
    .actions a, .actions button { padding: 8px 14px; cursor: pointer; border: 1px solid #d1d5db; background: #fff; border-radius: 6px; color: #111827; text-decoration: none; font-size: 10pt; }
    .actions button { background: #b91c1c; border-color: #b91c1c; color: #fff; }
    .identitas { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px 16px; }
    .identitas div span { display: block; color: #6b7280; font-size: 8pt; text-transform: uppercase; letter-spacing: .04em; }
    .ringkas { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-top: 12px; }
    .ringkas div { border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px; }
    .ringkas b { display: block; font-size: 14pt; }
    .ringkas span { color: #6b7280; font-size: 8pt; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
    th { background: #f3f4f6; font-size: 9pt; }
    .kosong { color: #6b7280; font-style: italic; }
    .catatan { color: #6b7280; font-size: 8.5pt; margin-top: 4px; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; }
    @media print { .actions { display: none; } body { margin: 0; max-width: none; } @page { size: A4; margin: 1.2cm; } }
    @media (max-width: 640px) { .identitas { grid-template-columns: repeat(2, 1fr); } .ringkas { grid-template-columns: repeat(2, 1fr); } }
  </style>
</head>
<body>
  <div class="actions">
    <a href="/ipsrs/aset/series/<?= esc($series['id'], 'url') ?>">&larr; Kembali ke detail unit</a>
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>

  <h1>KARTU RIWAYAT ASET</h1>
  <p class="sub">RSUD Kota Yogyakarta · Dicetak <?= esc($dicetak) ?></p>

  <div class="identitas">
    <div><span>Nomor Inventaris</span><?= esc($isi($series['nomor_aset'] ?? '')) ?></div>
    <div><span>Nama Aset</span><?= esc($isi($aset['nama'] ?? '')) ?></div>
    <div><span>Kategori</span><?= esc($isi($aset['kategori'] ?? '')) ?></div>
    <div><span>Unit Pengelola</span><?= esc(IPSRS::labelPengelola($aset['unit_pengelola'] ?? null)) ?></div>
    <div><span>Merk / Model</span><?= esc(trim(($series['merk'] ?? '') . ' ' . ($series['model'] ?? '')) ?: '-') ?></div>
    <div><span>No. Seri</span><?= esc($isi($series['no_seri'] ?? '')) ?></div>
    <div><span>Tahun Perolehan</span><?= esc($isi($series['tahun_perolehan'] ?? '')) ?></div>
    <div><span>Lokasi Saat Ini</span><?= esc($lokasi) ?></div>
    <div><span>Kondisi</span><?= esc($isi($series['kondisi'] ?? '')) ?></div>
    <div><span>Status</span><?= esc($isi($series['status'] ?? '')) ?></div>
  </div>

  <div class="ringkas">
    <div><b><?= $ringkasan['lk'] ?></b><span>Laporan kerusakan (<?= $ringkasan['lk_aktif'] ?> belum selesai)</span></div>
    <div><b><?= $menit($ringkasan['total_down_time']) ?></b><span>Total waktu henti</span></div>
    <div><b><?= $ringkasan['preventif'] ?></b><span>Pemeliharaan preventif</span></div>
    <div><b><?= $tgl($ringkasan['preventif_terakhir']) ?></b><span>Preventif terakhir</span></div>
    <div><b><?= $ringkasan['suku_cadang'] ?></b><span>Suku cadang terpakai (buah)</span></div>
  </div>

  <h2>Riwayat Perbaikan</h2>
  <?php if (empty($lk)): ?><p class="kosong">Belum ada laporan kerusakan yang tercatat untuk unit ini.</p><?php else: ?>
  <table>
    <thead><tr><th style="width:12%">Tanggal</th><th style="width:14%">No. Order</th><th>Keluhan</th><th>Tindakan</th><th style="width:12%">Teknisi</th><th style="width:10%">Status</th><th style="width:8%">Respon</th><th style="width:9%">Henti</th></tr></thead>
    <tbody>
      <?php foreach ($lk as $l): ?>
      <tr>
        <td><?= $tgl($l['tanggal'] ?? null) ?></td><td><?= esc($l['no_order'] ?? '-') ?></td>
        <td><?= esc($l['keluhan'] ?? '-') ?></td><td><?= esc(($l['tindakan'] ?? '') !== '' ? $l['tindakan'] : '-') ?></td>
        <td><?= esc(($l['teknisi'] ?? '') !== '' ? $l['teknisi'] : '-') ?></td><td><?= esc($l['status'] ?? '-') ?></td>
        <td><?= $menit($l['response_time'] ?? null) ?></td><td><?= $menit($l['down_time'] ?? null) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Suku Cadang dan Vendor</h2>
  <?php if (empty($sukuCadang) && empty($vendor)): ?><p class="kosong">Belum ada suku cadang atau vendor yang tercatat.</p><?php else: ?>
  <table>
    <thead><tr><th style="width:16%">No. Order</th><th style="width:12%">Jenis</th><th>Barang / Vendor</th><th style="width:14%">Jumlah</th><th>Keterangan</th></tr></thead>
    <tbody>
      <?php foreach ($sukuCadang as $sc): ?>
      <tr><td><?= esc($noOrder[$sc['id_lk']] ?? '-') ?></td><td>Suku cadang (<?= esc($sc['sumber'] ?? 'Gudang') ?>)</td><td><?= esc($sc['nama_barang'] ?? '-') ?></td><td><?= (int) ($sc['jumlah'] ?? 0) ?> <?= esc($sc['satuan'] ?? '') ?></td><td><?= esc($sc['keterangan'] ?? '-') ?></td></tr>
      <?php endforeach; ?>
      <?php foreach ($vendor as $v): ?>
      <tr><td><?= esc($noOrder[$v['id_lk']] ?? '-') ?></td><td>Vendor</td><td><?= esc($v['nama_vendor'] ?? '-') ?></td><td>Kirim <?= $tgl($v['tanggal_kirim'] ?? null) ?><br>Kembali <?= $tgl($v['tanggal_kembali'] ?? null) ?></td><td><?= esc($v['keterangan'] ?? '-') ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Pemeliharaan Preventif</h2>
  <?php if (empty($lkp)): ?><p class="kosong">Belum ada Lembar Kerja Preventif yang tercatat untuk unit ini.</p><?php else: ?>
  <table>
    <thead><tr><th style="width:12%">Tanggal</th><th style="width:16%">No. LKP</th><th style="width:14%">Teknisi</th><th style="width:14%">Hasil</th><th>Catatan</th></tr></thead>
    <tbody>
      <?php foreach ($lkp as $p): ?>
      <tr><td><?= $tgl($p['tanggal_pemeriksaan'] ?? null) ?></td><td><?= esc($p['no_order'] ?? '-') ?></td><td><?= esc($p['teknisi'] ?? '-') ?></td><td><?= esc($p['hasil_pemeriksaan'] ?? '-') ?></td><td><?= esc(($p['catatan'] ?? '') !== '' ? $p['catatan'] : '-') ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <p class="catatan">Hanya LKP yang tercatat dengan unit ini yang ditampilkan. LKP lama yang tidak terhubung ke unit tidak dicocokkan berdasarkan nama.</p>

  <h2>Perpindahan, Peminjaman, dan Kanibalisasi</h2>
  <?php if (empty($mutasi) && empty($pinjam) && empty($kanibal)): ?><p class="kosong">Belum ada perpindahan, peminjaman, atau kanibalisasi.</p><?php else: ?>
  <table>
    <thead><tr><th style="width:12%">Tanggal</th><th style="width:14%">Kegiatan</th><th>Keterangan</th><th style="width:16%">Petugas</th></tr></thead>
    <tbody>
      <?php foreach ($kejadian as $k): ?>
      <tr><td><?= $tgl($k['tanggal']) ?></td><td><?= esc($k['jenis']) ?></td><td><?= esc($k['keterangan']) ?></td><td><?= esc($k['petugas']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <?php if (!empty($penghapusan)): ?>
  <h2>Penghapusan</h2>
  <p>Dihapuskan dengan Berita Acara <?= esc($penghapusan['no_ba'] ?? '-') ?> tanggal <?= $tgl($penghapusan['tgl_ba'] ?? null) ?>. Tindak lanjut: <?= esc($penghapusan['tindak_lanjut'] ?? '-') ?>.</p>
  <?php endif; ?>
</body>
</html>
