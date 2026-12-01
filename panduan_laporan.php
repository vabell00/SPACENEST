<?php
require_once __DIR__ . '/config/database.php';
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

// Halaman ini khusus pelapor; variabel ini menjaga ekspresi wrapper sama persis
// dengan laporan_daftar.php tanpa mengubah pembatasan akses.
$is_admin = false;

include __DIR__ . '/includes/header.php';
?>

<div class="<?= $is_admin ? 'mx-auto w-full max-w-[1280px] space-y-6' : 'content-shell space-y-6' ?>">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Panduan pelapor</p>
            <h1 class="mt-2 text-3xl md:text-4xl font-extrabold">Panduan Laporan Fasilitas</h1>
            <p class="mt-2 text-stone-600">Ikuti alur singkat ini agar laporanmu jelas, mudah diverifikasi, dan cepat ditindaklanjuti.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <a href="laporan_buat.php" class="inline-flex items-center gap-2 rounded-full bg-[#1c1917] px-5 py-3 text-xs font-bold text-white shadow-xl transition hover:bg-black">
                <span class="w-5 h-5 rounded-full bg-[#2fbf8f] text-[#1c1917] grid place-items-center text-[10px]"><i class="fa-solid fa-plus"></i></span>
                Buat laporan
            </a>
            <a href="laporan_daftar.php" class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white px-5 py-3 text-xs font-bold text-stone-700 transition hover:bg-stone-100">
                <i class="fa-solid fa-list-check"></i> Lihat laporan saya
            </a>
        </div>
    </div>

    <!-- Langkah pembuatan laporan -->
    <section class="glass-panel w-full p-7 rounded-3xl">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200/70 pb-5">
            <div>
                <h2 class="text-xl font-bold">Langkah membuat laporan</h2>
                <p class="mt-1 text-sm text-stone-600">Tiga langkah dari menemukan kendala sampai memantau hasilnya.</p>
            </div>
            <a href="dashboard.php" class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 transition hover:bg-stone-100">
                <i class="fa-solid fa-chart-pie"></i> Kembali ke Dashboard
            </a>
        </div>
        <ol class="mt-6 grid w-full grid-cols-1 gap-4 md:grid-cols-3">
            <li class="rounded-2xl border border-stone-200/70 bg-white/70 p-5">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-emerald-100 text-xs font-extrabold text-emerald-800">1</span>
                <h3 class="mt-4 text-sm font-bold text-stone-900">Cek fasilitas &amp; lokasi</h3>
                <p class="mt-1.5 text-[11px] leading-relaxed text-stone-500">Pastikan nama alat/ruangan, letak tepat, dan kondisi yang terlihat. Amankan foto bila memungkinkan.</p>
            </li>
            <li class="rounded-2xl border border-stone-200/70 bg-white/70 p-5">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-emerald-100 text-xs font-extrabold text-emerald-800">2</span>
                <h3 class="mt-4 text-sm font-bold text-stone-900">Isi form di laporan_buat.php</h3>
                <p class="mt-1.5 text-[11px] leading-relaxed text-stone-500">Pilih kategori dan prioritas, tuliskan lokasi detail serta kronologi, lalu unggah foto kendala.</p>
            </li>
            <li class="rounded-2xl border border-stone-200/70 bg-white/70 p-5">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-emerald-100 text-xs font-extrabold text-emerald-800">3</span>
                <h3 class="mt-4 text-sm font-bold text-stone-900">Pantau progres laporan</h3>
                <p class="mt-1.5 text-[11px] leading-relaxed text-stone-500">Buka daftar laporan atau Dashboard untuk melihat status terbaru dan riwayat penanganannya.</p>
            </li>
        </ol>
        <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-stone-200/70 pt-5 text-xs font-bold">
            <a href="laporan_buat.php" class="inline-flex items-center gap-1.5 text-emerald-800 hover:underline"><i class="fa-solid fa-arrow-right"></i> Isi form laporan</a>
            <a href="laporan_daftar.php" class="inline-flex items-center gap-1.5 text-emerald-800 hover:underline"><i class="fa-solid fa-arrow-right"></i> Buka daftar laporan</a>
            <a href="dashboard.php" class="inline-flex items-center gap-1.5 text-emerald-800 hover:underline"><i class="fa-solid fa-arrow-right"></i> Pantau di Dashboard</a>
        </div>
    </section>

    <!-- Contoh laporan & detail kendala -->
    <section class="glass-panel w-full p-7 rounded-3xl">
        <div>
            <h2 class="text-xl font-bold">Menulis laporan yang jelas</h2>
            <p class="mt-1 text-sm text-stone-600">Bandingkan contoh spesifik dan contoh yang masih kurang lengkap.</p>
        </div>
        <div class="mt-6 grid w-full grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5">
                <p class="text-[10px] font-bold uppercase tracking-[.14em] text-emerald-800">Laporan spesifik</p>
                <p class="mt-3 text-sm font-bold text-stone-900">PC Lab IoT 03 tidak menyala</p>
                <p class="mt-1.5 text-[11px] leading-relaxed text-stone-600">Gedung B, Lab IoT, meja 03. Kabel power sudah terpasang, tombol power tidak merespons, tidak ada bunyi kipas. Foto kondisi terlampir.</p>
            </div>
            <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-5">
                <p class="text-[10px] font-bold uppercase tracking-[.14em] text-rose-700">Kurang lengkap</p>
                <p class="mt-3 text-sm font-bold text-stone-900">Komputer rusak</p>
                <p class="mt-1.5 text-[11px] leading-relaxed text-stone-600">“Labnya bermasalah.” Tidak ada lokasi meja, tidak ada kronologi, dan tidak ada foto pendukung.</p>
            </div>
        </div>
        <div class="mt-6 border-t border-stone-200/70 pt-5">
            <h3 class="text-sm font-bold text-stone-900">Detail per jenis kendala</h3>
            <div class="mt-4 space-y-3">
                <div class="flex flex-wrap items-start gap-3 rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-stone-100 text-stone-600"><i class="fa-solid fa-microchip text-xs"></i></span>
                    <div>
                        <p class="text-sm font-bold text-stone-900">Perangkat / lab</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-stone-500">Sertakan nama alat, nomor meja, gejala, dan apakah perangkat lain di lab ikut terdampak.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-start gap-3 rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-stone-100 text-stone-600"><i class="fa-solid fa-bolt text-xs"></i></span>
                    <div>
                        <p class="text-sm font-bold text-stone-900">Kelistrikan / AC</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-stone-500">Catat lokasi stop kontak atau unit AC, apakah ada bunyi/bau, dan kapan gangguan mulai dirasakan.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-start gap-3 rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-stone-100 text-stone-600"><i class="fa-solid fa-chair text-xs"></i></span>
                    <div>
                        <p class="text-sm font-bold text-stone-900">Perlengkapan ruangan / praktikum</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-stone-500">Sebutkan barang, jumlah, kondisi, dan pengaruhnya terhadap kegiatan praktikum yang terdampak.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Alur status laporan -->
    <section class="glass-panel w-full p-7 rounded-3xl">
        <div>
            <h2 class="text-xl font-bold">Alur status laporan</h2>
            <p class="mt-1 text-sm text-stone-600">Setiap laporan melewati empat status berikut.</p>
        </div>
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-stone-200 text-stone-700">Dikirim</span>
            <i class="fa-solid fa-arrow-right text-[10px] text-stone-400" aria-hidden="true"></i>
            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800">Diverifikasi</span>
            <i class="fa-solid fa-arrow-right text-[10px] text-stone-400" aria-hidden="true"></i>
            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800">Diproses</span>
            <i class="fa-solid fa-arrow-right text-[10px] text-stone-400" aria-hidden="true"></i>
            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Selesai</span>
        </div>
        <p class="mt-4 max-w-3xl text-[11px] leading-relaxed text-stone-500">Laporan masuk sebagai <strong>Dikirim</strong>, diperiksa admin menjadi <strong>Diverifikasi</strong>, dikerjakan tim saat <strong>Diproses</strong>, lalu ditutup pada <strong>Selesai</strong>. Cek perubahan status lewat daftar laporan atau Dashboard.</p>
        <div class="mt-5 border-t border-stone-200/70 pt-4">
            <a href="https://ft.umindonesia.ac.id/?page_id=346" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-800 hover:underline">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat informasi fasilitas resmi FTST UM.ID
            </a>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
