<?= $this->extend("layouts/main") ?>
<?= $this->section("head") ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>@import url("https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"); body{font-family:"Plus Jakarta Sans",sans-serif;} .glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);} </style>
<?= $this->endSection() ?>
<?= $this->section("content") ?>
<div class="max-w-md mx-auto px-5 py-12">
    <div class="glass-panel p-8 rounded-2xl border border-stone-200 bg-white shadow-sm text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-rose-100 flex items-center justify-center">
            <i class="fa-solid fa-lock text-2xl text-rose-600"></i>
        </div>
        <h1 class="text-xl font-bold text-stone-900 mb-2">Akses Ditolak</h1>
        <p class="text-stone-600 mb-6">
            Halaman ini hanya dapat diakses oleh admin yang sudah login
            <strong>atau</strong> melalui kode undangan admin yang valid dan belum kadaluwarsa.
        </p>

        <div class="space-y-3 text-sm">
            <a href="<?= esc(site_url("login")) ?>" class="inline-flex items-center justify-center gap-2 rounded-full bg-[#1c1917] text-white font-semibold px-6 py-3 hover:bg-black transition">
                <i class="fa-solid fa-right-to-bracket"></i> Kembali ke Login
            </a>
            <a href="<?= esc(site_url("admin/invite")) ?>" class="inline-flex items-center justify-center gap-2 rounded-full border border-stone-300 bg-white text-stone-700 font-semibold px-6 py-3 hover:bg-stone-50 transition"
               style="display:<?= !empty($isAdminSession) ? "inline-flex" : "none" ?>">
                <i class="fa-solid fa-user-plus text-[#2fbf8f]"></i> Buat Kode Undangan Baru
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
