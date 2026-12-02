<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap'); body{font-family:'Plus Jakarta Sans',sans-serif;} .glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);} </style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $old = $old ?? []; ?>
<div class="max-w-6xl mx-auto px-5 py-8 space-y-6">
  <div class="flex flex-col gap-2">
    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Buat laporan</p>
    <h1 class="text-3xl md:text-4xl font-extrabold text-stone-900">Buat Laporan Fasilitas</h1>
    <p class="text-stone-600">Laporkan kerusakan peralatan lab, komputer, atau fasilitas FTST lainnya.</p>
  </div>

  <div class="max-w-2xl mx-auto">
    <div class="glass-panel p-8 rounded-3xl shadow-xl">
      <?php if (!empty($error)): ?>
        <div class="p-3 mb-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-700 text-xs font-medium"><?= esc($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="<?= esc(site_url('laporan/buat')) ?>" enctype="multipart/form-data" class="space-y-4">
        <?= csrf_field() ?>
        <div>
          <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Fasilitas / Alat *</label>
          <input type="text" name="facility_name" required value="<?= esc((string)($old['facilityName'] ?? '')) ?>" placeholder="Contoh: PC Lab Elektro 04 / AC Workshop Mesin" class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 focus:ring-2 focus:ring-emerald-500 text-xs">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-stone-700 mb-1">Kategori</label>
            <select name="category" class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 text-xs">
              <?php foreach (($categories ?? []) as $c): ?>
                <option value="<?= esc($c) ?>" <?= (($old['category'] ?? '') === $c) ? 'selected' : '' ?>><?= esc($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700 mb-1">Urgensi / Prioritas</label>
            <select name="priority" class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 text-xs">
              <?php foreach (($priorities ?? []) as $p): ?>
                <option value="<?= esc($p) ?>" <?= (($old['priority'] ?? 'Sedang') === $p) ? 'selected' : '' ?>><?= esc($p) ?><?= $p === 'Tinggi' ? ' (Mendesak)' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-stone-700 mb-1">Lokasi Detail *</label>
          <input type="text" name="location" required value="<?= esc((string)($old['location'] ?? '')) ?>" placeholder="Contoh: Gedung B, Lab 1 Elektro, Meja 03" class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 text-xs">
        </div>

        <div>
          <label class="block text-xs font-semibold text-stone-700 mb-1">Deskripsi Kerusakan *</label>
          <textarea name="description" rows="4" required placeholder="Jelaskan detail masalah atau kronologi kerusakan..." class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 text-xs"><?= esc((string)($old['description'] ?? '')) ?></textarea>
        </div>

        <div>
          <label class="block text-xs font-semibold text-stone-700 mb-1" for="foto-laporan">Unggah Foto Kerusakan (opsional)</label>
          <div class="sn-dropzone" data-upload-dropzone>
            <input id="foto-laporan" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only">
            <label for="foto-laporan" class="sn-drop-inner flex cursor-pointer flex-col items-center gap-2 rounded-2xl border border-dashed border-stone-300 bg-white/70 px-5 py-6 text-center" tabindex="0">
              <span class="grid h-10 w-10 place-items-center rounded-full bg-amber-100 text-amber-700"><i class="fa-solid fa-cloud-arrow-up"></i></span>
              <span class="text-xs font-bold text-stone-800">Seret foto ke sini atau klik untuk memilih</span>
              <span class="text-[11px] text-stone-500">JPG, PNG, atau WEBP · maksimal 5 MB · opsional</span>
              <span data-upload-name class="max-w-full truncate text-[11px] font-semibold text-stone-500">Belum ada file dipilih</span>
            </label>
            <img data-upload-preview alt="Pratinjau foto laporan yang dipilih" class="mt-3 hidden h-24 w-24 rounded-2xl border border-stone-200 object-cover object-center">
          </div>
        </div>

        <div class="pt-4 flex justify-end space-x-3">
          <a href="<?= esc(site_url('dashboard')) ?>" class="px-5 py-2.5 rounded-xl bg-white text-stone-700 text-xs font-semibold hover:bg-stone-100 transition">Batal</a>
          <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1c1917] hover:bg-black text-white font-semibold text-xs transition shadow-md">Kirim Laporan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function(){
  document.querySelectorAll('[data-upload-dropzone]').forEach(function(zone){
    var input=zone.querySelector('input[type=file]');
    var nameEl=zone.querySelector('[data-upload-name]');
    var preview=zone.querySelector('[data-upload-preview]');
    if(!input) return;
    function update(){
      var f=input.files&&input.files[0];
      if(nameEl) nameEl.textContent=f?f.name:'Belum ada file dipilih';
      if(preview){
        if(f && /^image\//.test(f.type)){ preview.src=URL.createObjectURL(f); preview.classList.remove('hidden'); }
        else { preview.removeAttribute('src'); preview.classList.add('hidden'); }
      }
    }
    input.addEventListener('change',update);
    zone.addEventListener('dragover',function(e){e.preventDefault(); zone.classList.add('ring-2','ring-emerald-400');});
    zone.addEventListener('dragleave',function(){zone.classList.remove('ring-2','ring-emerald-400');});
    zone.addEventListener('drop',function(e){e.preventDefault(); zone.classList.remove('ring-2','ring-emerald-400'); if(e.dataTransfer.files.length){ input.files=e.dataTransfer.files; update(); }});
  });
})();
</script>
<?= $this->endSection() ?>
