<?php
require_once __DIR__ . '/config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int) $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] ?? '') === 'admin';

// Query Laporan
if ($is_admin) {
    $stmt = $pdo->prepare("SELECT r.*, u.name AS reporter_name, u.prodi FROM reports r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
}
$reports = $stmt->fetchAll();

// Statistik
$by = fn($s) => count(array_filter($reports, fn($r) => $r['status'] === $s));
$statDikirim = $by('Dikirim');
$statTotal   = count($reports);
$statVerif   = $by('Diverifikasi');
$statProses  = $by('Diproses');
$statSelesai = $by('Selesai');
$rate        = $statTotal ? round(($statSelesai / $statTotal) * 100) : 0;

$thisM = count(array_filter($reports, fn($r) => date('Y-m', strtotime($r['created_at'])) === date('Y-m')));
$lastM = count(array_filter($reports, fn($r) => date('Y-m', strtotime($r['created_at'])) === date('Y-m', strtotime('first day of last month'))));

// PERBAIKAN: Menambahkan operator minus (-) yang sebelumnya terpotong
$delta = $lastM > 0 ? sprintf('%+d%%', round((($thisM - $lastM) / $lastM) * 100)) : '+' . $thisM;

// Distribusi masalah: admin = per program studi, pelapor = per kategori
$dist = [];
foreach ($reports as $r) {
    $k = $is_admin ? ($r['prodi'] ?: 'Dosen / Staf') : $r['category'];
    $dist[$k] = ($dist[$k] ?? 0) + 1;
}
arsort($dist);
$distMax = $dist ? max($dist) : 1;

$barColor = ['#1c1917', '#2fbf8f', '#e07a10', '#3b82f6', '#a78bfa'];

$statusChip = [
    'Dikirim'      => 'bg-stone-200 text-stone-700',
    'Diverifikasi' => 'bg-sky-100 text-sky-800',
    'Diproses'     => 'bg-indigo-100 text-indigo-800',
    'Selesai'      => 'bg-emerald-100 text-emerald-800',
];

// Ringkasan strip status pelapor.
$statusStrip = [
    ['label' => 'DIKIRIM',      'value' => $statDikirim, 'hint' => 'Menunggu verifikasi', 'icon' => 'fa-paper-plane',     'filter' => 'Dikirim'],
    ['label' => 'DIVERIFIKASI', 'value' => $statVerif,   'hint' => 'Sudah divalidasi',    'icon' => 'fa-circle-check',    'filter' => 'Diverifikasi'],
    ['label' => 'DIPROSES',     'value' => $statProses,  'hint' => 'Sedang ditangani',    'icon' => 'fa-screwdriver-wrench', 'filter' => 'Diproses'],
    ['label' => 'SELESAI',      'value' => $statSelesai, 'hint' => 'Tuntas ditangani',    'icon' => 'fa-flag-checkered',  'filter' => 'Selesai'],
];

$latestReports = $is_admin ? [] : array_slice($reports, 0, 6);

include __DIR__ . '/includes/header.php';
?>

<div class="mx-auto w-full max-w-[1280px] space-y-6">

    <?php if (($_GET['msg'] ?? '') === 'success'): ?>
        <div class="rounded-2xl bg-emerald-500/90 text-white text-sm font-semibold px-5 py-3" role="status">Laporan terkirim. Admin akan memverifikasinya.</div>
    <?php endif; ?>

    <!-- Judul -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Pantau laporan</p>
            <h1 class="mt-2 text-3xl md:text-4xl font-extrabold">Dashboard Laporan</h1>
            <p class="mt-2 text-stone-600">Halo, <?= htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8') ?>. Pantau laporan fasilitas FTST dan perkembangan penanganannya di sini.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <a href="laporan_daftar.php" class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white px-5 py-3 text-xs font-bold text-stone-700 transition hover:bg-stone-100">
                <i class="fa-solid fa-list-check"></i> Daftar laporan
            </a>
            <a href="<?= $is_admin ? 'admin_dashboard.php' : 'laporan_buat.php' ?>" class="inline-flex items-center gap-3 rounded-full bg-[#1c1917] text-white font-bold px-7 py-4 shadow-xl hover:bg-black transition">
                <span class="w-5 h-5 rounded-full bg-[#2fbf8f] text-[#1c1917] grid place-items-center text-[10px]"><i class="fa-solid <?= $is_admin ? 'fa-screwdriver-wrench' : 'fa-plus' ?>"></i></span><?= $is_admin ? 'Kelola Laporan' : 'Buat Laporan Baru' ?>
            </a>
        </div>
    </div>

    <?php if ($is_admin): ?>
    <!-- Kartu statistik admin -->
    <section id="statistik" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 scroll-mt-6">
        <div class="col-span-full">
            <h2 class="text-2xl font-bold">Statistik Laporan</h2>
            <p class="mt-1 text-sm text-stone-600">Statistik jumlah laporan dan progres penanganan.</p>
        </div>
        <?php
        $cards = [
            ['Total Laporan',      'fa-folder-open',        $statTotal,  $delta,   'bg-emerald-100 text-emerald-700', 'Bulan ini',            'text-[#1c1917]', false],
            ['Diverifikasi Admin', 'fa-circle-check',        $statVerif,  'Valid',  'bg-white/25 text-white',          'Siap ditindaklanjuti', 'text-white',     true],
            ['Sedang Diproses',    'fa-screwdriver-wrench', $statProses, 'Aktif',  'bg-amber-100 text-amber-700',     'Pengerjaan teknis',    'text-orange-600', false],
            ['Tingkat Penanganan', 'fa-chart-line',          $rate . '%', $statSelesai . ' Selesai', 'bg-black/5 text-stone-800', '',       'text-blue-600',   false],
        ];
        foreach ($cards as [$label, $icon, $val, $pill, $pillCls, $cap, $iconCls, $green]): ?>
            <div class="glass-panel <?= $green ? 'stat-green' : '' ?> p-7 min-h-[14rem] flex flex-col">
                <div class="flex items-start justify-between">
                    <span class="text-sm font-bold uppercase tracking-wide <?= $green ? '' : 'text-stone-700' ?>"><?= $label ?></span>
                    <span class="w-12 h-12 rounded-full grid place-items-center <?= $green ? 'bg-white/20' : 'bg-white shadow' ?> <?= $iconCls ?>"><?php if ($icon): ?><i class="fa-solid <?= $icon ?>"></i><?php endif; ?></span>
                </div>
                <div class="mt-auto">
                    <div class="text-5xl font-extrabold tight"><?= $val ?></div>
                    <div class="mt-3 flex items-center gap-2 text-sm font-semibold">
                        <span class="px-3 py-1 rounded-full <?= $pillCls ?>"><?= $pill ?></span>
                        <?php if ($cap): ?><span class="<?= $green ? '' : $iconCls ?>"><?= $cap ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Distribusi masalah -->
    <section class="glass-panel p-7">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Distribusi Pelapor</h2>
                <p class="text-sm text-stone-600">Jumlah laporan menurut program studi pelapor.</p>
            </div>
            <a href="laporan_daftar.php" class="px-4 py-2 rounded-full bg-white text-sm font-bold shadow-sm hover:bg-stone-50 transition">Lihat daftar &rarr;</a>
        </div>
        <?php if (!$dist): ?>
            <p class="mt-10 text-center text-sm text-stone-500">Belum ada data untuk ditampilkan.</p>
        <?php else: ?>
            <ul class="mt-7 space-y-5">
                <?php $i = 0; foreach ($dist as $name => $n): ?>
                    <li>
                        <div class="flex justify-between text-sm font-semibold mb-1.5"><span><?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?></span><span><?= $n ?></span></div>
                        <div class="h-3.5 rounded-full bg-black/5" role="img" aria-label="<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>: <?= $n ?> laporan">
                            <div class="h-full rounded-full" style="width:<?= max(6, round(($n / $distMax) * 100)) ?>%;background:<?= $barColor[$i++ % count($barColor)] ?>"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php else: ?>

    <!-- Strip status yang ramping dan menyatu -->
    <section id="statistik" class="rounded-3xl border border-stone-200/70 bg-white px-6 py-5 shadow-sm scroll-mt-6" aria-label="Ringkasan status laporan saya">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
            <div class="mr-auto min-w-[12rem]">
                <p class="text-[10px] font-bold uppercase tracking-[.16em] text-stone-400">Ringkasan laporan saya</p>
                <p class="mt-1 text-sm font-bold text-stone-900">Pantau posisi setiap laporanmu</p>
            </div>
            <?php foreach ($statusStrip as $item): ?>
                <a href="laporan_daftar.php?status=<?= htmlspecialchars($item['filter'], ENT_QUOTES, 'UTF-8') ?>"
                   class="group flex min-w-[8.5rem] flex-1 items-center gap-3 rounded-2xl bg-stone-50 px-4 py-3 transition hover:bg-stone-100"
                   title="Lihat laporan berstatus <?= htmlspecialchars($item['filter'], ENT_QUOTES, 'UTF-8') ?>">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-stone-700 shadow-sm"><i class="fa-solid <?= $item['icon'] ?> text-xs"></i></span>
                    <span class="min-w-0">
                        <span class="block text-[10px] font-bold uppercase tracking-wide text-stone-500"><?= $item['label'] ?></span>
                        <span class="block text-xl font-extrabold tight text-stone-900"><?= (int) $item['value'] ?></span>
                        <span class="block truncate text-[10px] text-stone-500"><?= $item['hint'] ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
            <div class="flex min-w-[9rem] flex-1 items-center gap-3 rounded-2xl bg-[#1c1917] px-4 py-3 text-white" title="Persentase laporan yang sudah selesai">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/15"><i class="fa-solid fa-chart-line text-xs"></i></span>
                <span class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-stone-300">TINGKAT PENANGANAN</span>
                    <span class="block text-xl font-extrabold tight"><?= $rate ?>%</span>
                    <span class="block truncate text-[10px] text-stone-300"><?= $statSelesai ?> dari <?= $statTotal ?> selesai</span>
                </span>
            </div>
        </div>
    </section>

    <!-- Fokus utama: daftar laporan pelapor -->
    <section id="laporan-terbaru" class="glass-panel p-7 rounded-3xl" aria-labelledby="laporan-terbaru-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="laporan-terbaru-title" class="text-xl font-bold">Laporan Terbaru</h2>
                <p class="text-sm text-stone-600">Enam laporan terakhir yang kamu kirim beserta status penanganannya.</p>
            </div>
            <a href="laporan_daftar.php" class="px-4 py-2 rounded-full bg-white text-sm font-bold shadow-sm hover:bg-stone-50 transition">Lihat semua &rarr;</a>
        </div>

        <form action="laporan_daftar.php" method="get" class="mt-5 flex flex-wrap items-center gap-2" role="search">
            <label for="dash-q" class="sr-only">Cari laporan saya</label>
            <div class="pill flex min-w-0 flex-1 items-center gap-2 rounded-full px-4 py-2">
                <i class="fa-solid fa-magnifying-glass text-xs text-stone-500"></i>
                <input id="dash-q" name="q" type="search" autocomplete="off" placeholder="Cari fasilitas, lokasi, kategori, atau status..."
                       class="min-w-0 flex-1 bg-transparent py-1 text-xs outline-none placeholder:text-stone-500">
            </div>
            <button type="submit" class="rounded-full bg-[#1c1917] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-black">Cari</button>
        </form>

        <?php if (!$latestReports): ?>
            <div class="mt-6 rounded-2xl bg-white/60 p-8 text-center">
                <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-inbox"></i></span>
                <p class="font-bold text-stone-800">Belum ada laporan</p>
                <p class="mt-1 text-sm text-stone-500">Laporan pertamamu akan muncul di sini setelah dikirim.</p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <a href="laporan_buat.php" class="inline-flex items-center gap-1.5 rounded-full bg-[#1c1917] px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-black"><i class="fa-solid fa-plus"></i> Buat laporan pertama</a>
                    <a href="panduan_laporan.php" class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-4 py-2.5 text-[11px] font-bold text-stone-700 transition hover:bg-stone-100"><i class="fa-solid fa-book-open"></i> Panduan laporan</a>
                </div>
            </div>
        <?php else: ?>
            <ul class="mt-6 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($latestReports as $r): ?>
                    <?php
                    $reportStatus = (string) $r['status'];
                    $reportChip   = $statusChip[$reportStatus] ?? 'bg-stone-100 text-stone-700';
                    ?>
                    <li>
                        <a href="laporan_detail.php?id=<?= (int) $r['id'] ?>"
                           class="group flex h-full flex-col rounded-2xl bg-white/75 p-4 pl-5 transition hover:bg-white">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-mono text-stone-500">SPT-<?= str_pad((string) $r['id'], 3, '0', STR_PAD_LEFT) ?></span>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold <?= $reportChip ?>"><?= htmlspecialchars($reportStatus, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="ml-auto text-[10px] text-stone-500"><?= date('d M Y', strtotime((string) $r['created_at'])) ?></span>
                            </div>
                            <p class="mt-2 truncate text-sm font-bold text-stone-900 group-hover:text-emerald-800"><?= htmlspecialchars((string) $r['facility_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-1 flex items-center gap-1.5 text-xs text-stone-600"><i class="fa-solid fa-location-dot text-rose-600"></i><?= htmlspecialchars((string) $r['location'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-1 text-[11px] text-stone-500"><?= htmlspecialchars((string) $r['category'], ENT_QUOTES, 'UTF-8') ?> &middot; Prioritas <?= htmlspecialchars((string) $r['priority'], ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="mt-auto pt-3 text-[11px] font-bold text-emerald-800">Lihat detail <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
