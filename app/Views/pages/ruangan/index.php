<?php
$total = count($ruangan ?? []);
$inputClass = 'w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-md focus:outline-none focus:ring-1 focus:ring-red-600 shadow-sm transition-colors';
$labelClass = 'block text-xs font-semibold text-slate-600 mb-1.5 uppercase tracking-wider';
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Ruangan</h1>
    <p class="text-sm text-slate-500 mt-1">Daftar lokasi yang dapat dipilih pada form unit aset dan mutasi aset.</p>
  </div>
</div>

<!-- Tambah Ruangan -->
<div class="card p-6 mb-6">
  <h2 class="text-sm font-semibold text-slate-800 mb-5">Tambah Ruangan</h2>
  <form method="POST" action="/ipsrs/ruangan/tambah">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
      <div>
        <label for="t-gedung" class="<?= $labelClass ?>">Gedung <span class="text-red-500">*</span></label>
        <input id="t-gedung" type="text" name="gedung" value="<?= esc(old('gedung') ?? 'Utama') ?>" required maxlength="100" class="<?= $inputClass ?>">
      </div>
      <div>
        <label for="t-lantai" class="<?= $labelClass ?>">Lantai</label>
        <input id="t-lantai" type="text" name="lantai" value="<?= esc(old('lantai') ?? '') ?>" maxlength="20" placeholder="Opsional, misal 2" class="<?= $inputClass ?>">
      </div>
      <div>
        <label for="t-ruangan" class="<?= $labelClass ?>">Nama Ruangan <span class="text-red-500">*</span></label>
        <input id="t-ruangan" type="text" name="nama_ruangan" value="<?= esc(old('nama_ruangan') ?? '') ?>" required maxlength="100" placeholder="Contoh: Ruang Perawat" class="<?= $inputClass ?>">
      </div>
      <div>
        <label for="t-unit" class="<?= $labelClass ?>">Unit / Bangsal <span class="text-red-500">*</span></label>
        <input id="t-unit" type="text" name="nama_unit" value="<?= esc(old('nama_unit') ?? '') ?>" required maxlength="100" placeholder="Contoh: Cempaka" class="<?= $inputClass ?>">
      </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
      <p class="text-xs text-slate-500">Sistem menolak ruangan yang sama, termasuk yang hanya berbeda spasi atau huruf besar.</p>
      <button type="submit" class="px-6 py-2 bg-red-700 hover:bg-red-800 text-white text-sm font-medium rounded-md shadow-sm transition-colors">Simpan Ruangan</button>
    </div>
  </form>
</div>

<!-- Pencarian -->
<div class="card p-4 mb-6">
  <form method="GET" action="/ipsrs/ruangan" class="flex flex-wrap gap-4 items-end">
    <div class="flex-1 min-w-[200px]">
      <label for="cari-ruangan" class="<?= $labelClass ?>">Cari Ruangan</label>
      <input id="cari-ruangan" type="text" name="q" value="<?= esc($search ?? '') ?>" placeholder="Gedung, ruangan, atau unit..." class="<?= $inputClass ?>">
    </div>
    <?php if ($hanyaMirip): ?><input type="hidden" name="mirip" value="1"><?php endif; ?>
    <button type="submit" class="px-5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-md shadow-sm transition-colors">Cari</button>
    <?php if (!empty($search) || $hanyaMirip): ?>
    <a href="/ipsrs/ruangan" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-md transition-colors">Reset</a>
    <?php endif; ?>
  </form>
  <?php if ($jumlahMirip > 0): ?>
  <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3 text-sm">
    <span class="text-amber-800"><?= $jumlahMirip ?> ruangan tampak tercatat lebih dari sekali dengan penulisan berbeda.</span>
    <a href="/ipsrs/ruangan?mirip=1" class="px-3 py-1.5 text-xs font-medium rounded-md <?= $hanyaMirip ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100' ?>">Tampilkan yang mirip</a>
  </div>
  <?php endif; ?>
</div>

<p class="text-sm text-slate-500 mb-4">Menampilkan <span class="font-semibold text-slate-900"><?= $total ?></span> ruangan</p>

<div class="card overflow-hidden">
  <?php if (empty($ruangan)): ?>
  <div class="text-center py-16"><p class="text-sm text-slate-500">Tidak ada ruangan yang cocok.</p></div>
  <?php else: ?>
  <div class="overflow-x-auto p-0">
    <table id="tabel-ruangan" class="w-full text-left text-sm border-collapse">
      <thead class="bg-slate-50 border-b border-slate-200">
        <tr>
          <th class="py-3 px-4 text-xs font-medium text-slate-500 uppercase tracking-wider">Gedung</th>
          <th class="py-3 px-4 text-xs font-medium text-slate-500 uppercase tracking-wider">Lantai</th>
          <th class="py-3 px-4 text-xs font-medium text-slate-500 uppercase tracking-wider">Ruangan</th>
          <th class="py-3 px-4 text-xs font-medium text-slate-500 uppercase tracking-wider">Unit / Bangsal</th>
          <th class="py-3 px-4 text-xs font-medium text-slate-500 uppercase tracking-wider text-right">Unit Aset</th>
          <th class="py-3 px-4"></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($ruangan as $r): ?>
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="px-4 py-3 text-slate-600"><?= esc($r['gedung'] ?? '-') ?></td>
          <td class="px-4 py-3 text-slate-600"><?= esc(($r['lantai'] ?? '') !== '' ? $r['lantai'] : '-') ?></td>
          <td class="px-4 py-3 font-medium text-slate-900">
            <?= esc($r['nama_ruangan'] ?? '-') ?>
            <?php if (!empty($r['mirip'])): ?><span class="ml-1 badge bg-amber-50 text-amber-800 border border-amber-200 text-[10px]">Mirip data lain</span><?php endif; ?>
          </td>
          <td class="px-4 py-3 text-slate-700"><?= esc($r['nama_unit'] ?? '-') ?></td>
          <td class="px-4 py-3 text-right font-mono text-slate-700"><?= (int) ($r['jumlah_unit'] ?? 0) ?></td>
          <td class="px-4 py-3 text-right">
            <button type="button" onclick="editRuangan(this)"
                    data-id="<?= esc($r['id']) ?>" data-gedung="<?= esc($r['gedung'] ?? '') ?>" data-lantai="<?= esc($r['lantai'] ?? '') ?>"
                    data-ruangan="<?= esc($r['nama_ruangan'] ?? '') ?>" data-unit="<?= esc($r['nama_unit'] ?? '') ?>" data-jumlah="<?= (int) ($r['jumlah_unit'] ?? 0) ?>"
                    class="text-xs text-red-700 hover:text-red-900 font-medium px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 transition-colors">Edit</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="edit-judul">
  <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="closeEdit()"></div>
  <div class="relative bg-white rounded-lg shadow-xl border border-slate-200 w-full max-w-lg p-6">
    <h3 id="edit-judul" class="text-base font-bold text-slate-800 mb-1">Edit Ruangan</h3>
    <p class="text-xs text-slate-500 mb-4">Perubahan berlaku untuk semua unit di ruangan ini. Riwayat mutasi lama tetap memakai nama sebelumnya.</p>
    <form id="edit-form" method="POST">
      <?= csrf_field() ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label for="e-gedung" class="<?= $labelClass ?>">Gedung *</label><input id="e-gedung" name="gedung" required maxlength="100" class="<?= $inputClass ?>"></div>
        <div><label for="e-lantai" class="<?= $labelClass ?>">Lantai</label><input id="e-lantai" name="lantai" maxlength="20" class="<?= $inputClass ?>"></div>
        <div><label for="e-ruangan" class="<?= $labelClass ?>">Nama Ruangan *</label><input id="e-ruangan" name="nama_ruangan" required maxlength="100" class="<?= $inputClass ?>"></div>
        <div><label for="e-unit" class="<?= $labelClass ?>">Unit / Bangsal *</label><input id="e-unit" name="nama_unit" required maxlength="100" class="<?= $inputClass ?>"></div>
      </div>
      <p id="edit-dipakai" class="mt-4 text-xs text-slate-500"></p>
      <div class="mt-6 flex items-center justify-between">
        <button type="button" id="tombol-hapus" onclick="hapusRuangan()" class="px-4 py-2 text-sm font-medium text-red-600 hover:text-red-700 hover:bg-red-50 rounded-md transition-colors disabled:text-slate-300 disabled:hover:bg-transparent disabled:cursor-not-allowed">Hapus</button>
        <div class="flex items-center gap-3">
          <button type="button" onclick="closeEdit()" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-800 transition-colors">Batal</button>
          <button type="submit" class="px-5 py-2 bg-red-700 hover:bg-red-800 text-white text-sm font-medium rounded-md shadow-sm transition-colors">Simpan</button>
        </div>
      </div>
    </form>
    <form id="delete-form" method="POST" class="hidden"><?= csrf_field() ?></form>
  </div>
</div>

<script>
  function editRuangan(btn) {
    const d = btn.dataset, jumlah = Number(d.jumlah || 0);
    document.getElementById('edit-form').action = '/ipsrs/ruangan/' + encodeURIComponent(d.id) + '/edit';
    document.getElementById('delete-form').action = '/ipsrs/ruangan/' + encodeURIComponent(d.id) + '/delete';
    document.getElementById('e-gedung').value = d.gedung || '';
    document.getElementById('e-lantai').value = d.lantai || '';
    document.getElementById('e-ruangan').value = d.ruangan || '';
    document.getElementById('e-unit').value = d.unit || '';
    document.getElementById('tombol-hapus').disabled = jumlah > 0;
    document.getElementById('edit-dipakai').textContent = jumlah > 0
      ? 'Ruangan ini dipakai ' + jumlah + ' unit aset, jadi tidak dapat dihapus.'
      : 'Belum ada unit aset di ruangan ini.';
    document.getElementById('edit-modal').classList.remove('hidden');
    document.getElementById('e-gedung').focus();
  }
  function closeEdit() { document.getElementById('edit-modal').classList.add('hidden'); }
  function hapusRuangan() {
    if (confirm('Hapus ruangan ini? Tindakan ini tidak dapat dibatalkan.')) document.getElementById('delete-form').submit();
  }
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEdit(); });
  $(document).ready(function () {
    if ($('#tabel-ruangan').length) {
      $('#tabel-ruangan').DataTable({ language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' }, pageLength: 25, ordering: false, searching: false });
    }
  });
</script>
