<?= $this->extend("layouts/main") ?>
<?= $this->section("head") ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>@import url("https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"); body{font-family:"Plus Jakarta Sans",sans-serif;} .glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);} </style>
<?= $this->endSection() ?>
<?= $this->section("content") ?>
<div class="mx-auto w-full max-w-[1280px] space-y-6">
<div class="max-w-md mx-auto">
    <div class="glass-panel p-8 rounded-3xl shadow-xl border border-white/60">
        <div class="flex items-center gap-2 mb-2">
            <span class="px-3 py-1 bg-amber-600 text-white text-[10px] font-bold rounded-full uppercase tracking-wider">Registrasi Khusus</span>
            <span class="text-xs text-stone-500 font-semibold">Pihak Fakultas / Admin</span>
        </div>
        <h1 class="text-2xl font-bold text-stone-900 mb-1">Daftar Akun Admin FTST</h1>
        <p class="text-xs text-stone-500 mb-6">Buat akun pengelola untuk verifikasi dan pemantauan fasilitas. Kode undangan berlaku sekali pakai.</p>

        <?php if (!empty($error)): ?>
            <div class="p-3 mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2" role="alert">
                <i class="fa-solid fa-circle-exclamation text-sm shrink-0"></i>
                <span><?= esc($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="p-3 mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2" role="status">
                <i class="fa-solid fa-circle-check text-sm shrink-0"></i>
                <span><?= esc($success) ?>
                    <a href="<?= esc(site_url("login"), 'attr') ?>" class="underline font-bold ml-1 text-emerald-800">Masuk sekarang</a>
                </span>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <?= csrf_field() ?>
            <div>
                <label for="admin-name" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Nama Lengkap & Gelar *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-user text-xs"></i></span>
                    <input id="admin-name" type="text" name="name" required autocomplete="name" value="<?= esc($nameValue, 'attr') ?>" placeholder="Dr. Ir. Admin Fakultas, M.T." class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                </div>
            </div>

            <div>
                <label for="admin-email" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Email Resmi Fakultas *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-envelope text-xs"></i></span>
                    <input id="admin-email" type="email" name="email" required autocomplete="email" value="<?= esc($emailValue, 'attr') ?>" placeholder="admin.ftst@unisma.ac.id" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                </div>
            </div>

            <div>
                <label for="admin-invite" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Kode Undangan Admin *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-key text-xs"></i></span>
                    <input id="admin-invite" type="text" name="invite_code" required autocomplete="off" spellcheck="false" value="<?= esc($inviteValue, 'attr') ?>" placeholder="Tempel kode undangan dari admin" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium font-mono tracking-wide text-stone-800 placeholder:font-sans placeholder:tracking-normal placeholder:text-stone-400 transition">
                </div>
                <p class="mt-1 text-[11px] text-stone-500">Kode diberikan oleh admin dan hanya dapat digunakan sekali.</p>
            </div>

            <div>
                <label for="admin-password" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Kata Sandi * <span class="font-medium normal-case tracking-normal text-stone-500">(minimal 8 karakter)</span></label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-lock text-xs"></i></span>
                    <input id="admin-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition shadow-lg hover:shadow-amber-900/20 flex items-center justify-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-500">
                <span>Daftar Sebagai Admin FTST</span><i class="fa-solid fa-arrow-right text-[10px]"></i>
            </button>
        </form>

        <?php if ($isAdminSession): ?>
            <div class="mt-6 pt-4 border-t border-stone-100 flex flex-wrap gap-x-4 gap-y-2 justify-between items-center text-xs text-stone-500">
                <a href="<?= esc(site_url("admin/invite")) ?>" class="hover:underline hover:text-amber-700">&larr; Kembali ke Kode Undangan</a>
                <a href="<?= esc(site_url("admin/dashboard")) ?>" class="text-amber-700 font-semibold hover:underline">Panel Admin &rarr;</a>
            </div>
        <?php else: ?>
            <div class="mt-6 pt-4 border-t border-stone-100 flex justify-center items-center text-xs text-stone-500">
                <a href="<?= esc(site_url("login")) ?>" class="hover:underline hover:text-amber-700">Kembali ke Login &rarr;</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
<?= $this->endSection() ?>
