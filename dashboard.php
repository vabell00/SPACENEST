<?php
require_once __DIR__ . '/config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id  = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');

// Query Laporan
if ($is_admin) {
    $stmt = $pdo->query("SELECT r.*, u.name AS reporter_name, u.prodi FROM reports r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
}
$reports = $stmt->fetchAll();

// Statistik
$by = fn($s) => count(array_filter($reports, fn($r) => $r['status'] === $s));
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
            <p class="mt-2 text-stone-600">Halo, <?= htmlspecialchars($_SESSION['name']) ?>. Pantau laporan fasilitas FTST dan perkembangan penanganannya di sini.</p>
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

    <!-- Kartu statistik -->
    <section id="statistik" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 scroll-mt-6">
        <div class="col-span-full">
            <h2 class="text-2xl font-bold">Statistik Laporan</h2>
            <p class="mt-1 text-sm text-stone-600">Statistik jumlah laporan dan progres penanganan.</p>
        </div>
        <?php
        $cards = [
            ['Total Laporan',       'fa-folder-open',        $statTotal,  $delta,   'bg-emerald-100 text-emerald-700', 'Bulan ini',            'text-[#1c1917]', false],
            ['Diverifikasi Admin', 'fa-circle-check',        $statVerif,  'Valid',  'bg-white/25 text-white',          'Siap ditindaklanjuti', 'text-white',     true],
            ['Sedang Diproses',    'fa-screwdriver-wrench', $statProses, 'Aktif',  'bg-amber-100 text-amber-700',     'Pengerjaan teknis',  'text-orange-600', false],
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
                <h2 class="text-xl font-bold"><?= $is_admin ? 'Distribusi Pelapor' : 'Kategori Laporan' ?></h2>
                <p class="text-sm text-stone-600"><?= $is_admin ? 'Jumlah laporan menurut program studi pelapor.' : 'Jumlah laporan menurut kategori fasilitas.' ?></p>
            </div>
            <a href="laporan_daftar.php" class="px-4 py-2 rounded-full bg-white text-sm font-bold shadow-sm hover:bg-stone-50 transition">Lihat daftar &rarr;</a>
        </div>
        <?php if (!$dist): ?>
            <p class="mt-10 text-center text-sm text-stone-500">Belum ada data untuk ditampilkan.</p>
        <?php else: ?>
            <ul class="mt-7 space-y-5">
                <?php $i = 0; foreach ($dist as $name => $n): ?>
                    <li>
                        <div class="flex justify-between text-sm font-semibold mb-1.5"><span><?= htmlspecialchars($name) ?></span><span><?= $n ?></span></div>
                        <div class="h-3.5 rounded-full bg-black/5" role="img" aria-label="<?= htmlspecialchars($name) ?>: <?= $n ?> laporan">
                            <div class="h-full rounded-full" style="width:<?= max(6, round(($n / $distMax) * 100)) ?>%;background:<?= $barColor[$i++ % count($barColor)] ?>"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>