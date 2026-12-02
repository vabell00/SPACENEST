<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap'); body{font-family:'Plus Jakarta Sans',sans-serif;} .glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);} </style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="max-w-4xl mx-auto px-5 py-8 space-y-6">
  <div class="flex flex-col gap-2">
    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Administrasi</p>
    <h1 class="text-3xl md:text-4xl font-extrabold text-stone-900">Kode Undangan Admin</h1>
    <p class="text-stone-600">Buat kode undangan sekali pakai untuk pendaftaran admin baru.</p>
  </div>
  <div class="max-w-lg mx-auto p-6 rounded-2xl border border-stone-200 bg-white shadow-sm glass-panel">
    <h1 class="text-xl font-bold text-stone-800 mb-1">Buat Kode Undangan Admin</h1>
    <p class="text-xs text-stone-500 mb-5">Kode bersifat sekali pakai dan otomatis kedaluwarsa setelah 15 menit.</p>

    <?php if (!empty($error)): ?>
      <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($generatedToken)): ?>
      <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
        <p class="text-xs font-semibold mb-1">Kode Undangan Berhasil Dibuat (Salin Sekarang):</p>
        <code class="block p-2.5 rounded-lg bg-white border border-emerald-300 text-xs break-all select-all"><?= esc($generatedToken) ?></code>
        <p class="text-xs font-semibold mt-4 mb-1">Link pendaftaran khusus:</p>
        <input type="text" readonly value="<?= esc($registrationLink) ?>" class="w-full px-3 py-2.5 rounded-lg bg-white border border-emerald-300 text-xs text-emerald-900 font-mono select-all">
        <p class="text-[11px] text-emerald-700 mt-2">Berlaku sampai: <strong><?= esc($generatedExp) ?></strong>. Kode hanya ditampilkan sekali.</p>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= esc(site_url('admin/invite')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-[#1c1917] text-white font-bold px-6 py-3 hover:bg-black transition">
        <i class="fa-solid fa-user-plus text-[#2fbf8f]"></i> Generate Kode Undangan
      </button>
    </form>
  </div>
</div>
<?= $this->endSection() ?>
