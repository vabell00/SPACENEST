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
        <code id="invite-token" class="block p-2.5 rounded-lg bg-white border border-emerald-300 text-xs break-all select-all"><?= esc($generatedToken) ?></code>
        <div class="mt-2 flex flex-col sm:flex-row gap-2">
            <button type="button" id="copy-token" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">
                <i class="fa-solid fa-copy"></i><span>Salin Kode</span>
            </button>
            <a href="<?= esc($registrationLink) ?>" target="_blank" rel="noopener"
               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-emerald-300 bg-white text-emerald-900 text-xs font-semibold hover:bg-emerald-50 transition">
                <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Buka Form Daftar</span>
            </a>
        </div>
        <p class="text-xs font-semibold mt-4 mb-1">Link pendaftaran khusus:</p>
        <div class="flex flex-col sm:flex-row gap-2">
            <input id="register-link" type="text" readonly value="<?= esc($registrationLink) ?>" class="min-w-0 flex-1 px-3 py-2.5 rounded-lg bg-white border border-emerald-300 text-xs text-emerald-900 font-mono select-all focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <button type="button" id="copy-link" class="shrink-0 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">
                <i class="fa-solid fa-link"></i><span>Salin Link</span>
            </button>
        </div>
        <p class="text-[11px] text-emerald-700 mt-2">Berlaku sampai: <strong><?= esc($generatedExp) ?></strong>. Kode dan link hanya ditampilkan sekali.</p>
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
<?= $this->section('script') ?>
<script>
(function () {
    var tokenEl = document.getElementById('invite-token');
    var copyTokenBtn = document.getElementById('copy-token');
    var linkEl = document.getElementById('register-link');
    var copyLinkBtn = document.getElementById('copy-link');

    function copyText(text, btn, successLabel) {
        var span = btn.querySelector('span');
        var original = span ? span.textContent : '';
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                if (span) { span.textContent = successLabel; }
                setTimeout(function () { if (span) { span.textContent = original; } }, 1600);
            }).catch(function () {
                fallback(text, btn, successLabel);
            });
        } else {
            fallback(text, btn, successLabel);
        }
    }

    function fallback(text, btn, successLabel) {
        var span = btn.querySelector('span');
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); if (span) { span.textContent = successLabel; } } catch (e) { if (span) { span.textContent = 'Salin manual'; } }
        document.body.removeChild(ta);
        setTimeout(function () { if (span) { span.textContent = original; } }, 1600);
    }

    if (copyTokenBtn && tokenEl) {
        copyTokenBtn.addEventListener('click', function () { copyText(tokenEl.textContent.trim(), copyTokenBtn, 'Tersalin'); });
    }
    if (copyLinkBtn && linkEl) {
        copyLinkBtn.addEventListener('click', function () { copyText(linkEl.value, copyLinkBtn, 'Tersalin'); });
    }
})();
</script>
<?= $this->endSection() ?>