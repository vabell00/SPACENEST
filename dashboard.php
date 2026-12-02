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

// Distribusi pelapor per program studi (admin): agregasi via prepared statement.
$distChartLabels = [];
$distChartFullLabels = [];
$distChartValues = [];
$distChartColors = [];
$distChartBorderColors = [];
$distChartTotal = 0;

// Palet tetap per prodi agar warna konsisten di tema terang, Dark Mode, dan Mode Baca.
// Key memakai nama lengkap (lowercase) sekaligus kode prodi (uppercase).
$distProdiPalette = [
    ['S1INF',  'Teknik Informatika (S1)', '#2fbf8f', '#159a70'],
    ['S1MSN',  'Teknik Mesin (S1)',       '#EF4444', '#B91C1C'],
    ['S1EKTR', 'Teknik Elektro (S1)',     '#2563EB', '#1D4ED8'],
    ['D3KOM',  'Teknik Komputer (D3)',    '#EAB308', '#A16207'],
    ['S1SPL',  'Teknik Sipil (S1)',       '#6B7280', '#4B5563'],
    ['D3EKTR', 'Teknik Elektro (D3)',     '#60A5FA', '#2563EB'],
    ['D3MSN',  'Teknik Mesin (D3)',       '#F87171', '#DC2626'],
    ['S1IND',  'Teknik Industri (S1)',    '#8B5CF6', '#6D28D9'],
];
$distPaletteByKey = [];
foreach ($distProdiPalette as [$prodiCode, $prodiName, $fillColor, $strokeColor]) {
    $distPaletteByKey[$prodiCode] = [$fillColor, $strokeColor];
    $distPaletteByKey[strtolower($prodiName)] = [$fillColor, $strokeColor];
}
// Cadangan untuk nilai prodi lama/tidak dikenal agar tetap mendapat warna yang terbaca.
$distFallbackPalette = [
    ['#78716C', '#57534E'],
    ['#0EA5E9', '#0369A1'],
    ['#EC4899', '#BE185D'],
    ['#F97316', '#C2410C'],
];

if ($is_admin) {
    $distStmt = $pdo->prepare(
        "SELECT COALESCE(NULLIF(TRIM(u.prodi), ''), 'Dosen / Staf') AS prodi,
                COUNT(r.id) AS total
         FROM reports r
         JOIN users u ON u.id = r.user_id
         WHERE u.role = 'pelapor'
         GROUP BY prodi
         ORDER BY total DESC, prodi ASC"
    );
    $distStmt->execute();

    foreach ($distStmt->fetchAll() as $row) {
        $fullLabel = (string) $row['prodi'];
        $shortLabel = preg_replace('/^Teknik\s+/u', '', $fullLabel);
        if ($shortLabel === null || $shortLabel === '') {
            $shortLabel = $fullLabel;
        }
        $colorPair = $distPaletteByKey[strtolower(trim($fullLabel))]
            ?? $distPaletteByKey[strtoupper(trim($fullLabel))]
            ?? $distFallbackPalette[count($distChartColors) % count($distFallbackPalette)];

        $distChartFullLabels[] = $fullLabel;
        $distChartLabels[] = $shortLabel;
        $distChartValues[] = (int) $row['total'];
        $distChartColors[] = $colorPair[0];
        $distChartBorderColors[] = $colorPair[1];
        $distChartTotal += (int) $row['total'];
    }
}

$statusChip = [
    'Dikirim'      => 'bg-stone-200 text-stone-700',
    'Diverifikasi' => 'bg-sky-100 text-sky-800',
    'Diproses'     => 'bg-indigo-100 text-indigo-800',
    'Selesai'      => 'bg-emerald-100 text-emerald-800',
];

// Data chart pelapor: agregasi prepared statement khusus user yang sedang login.
$personalStatus = ['Dikirim' => 0, 'Diverifikasi' => 0, 'Diproses' => 0, 'Selesai' => 0];
$personalChartTotal = 0;
$monthLabels = [];
$monthValues = [];
if (!$is_admin) {
    $statusAggStmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM reports WHERE user_id = ? GROUP BY status');
    $statusAggStmt->execute([$user_id]);
    foreach ($statusAggStmt->fetchAll() as $row) {
        $statusKey = (string) $row['status'];
        if (array_key_exists($statusKey, $personalStatus)) {
            $personalStatus[$statusKey] = (int) $row['total'];
            $personalChartTotal += (int) $row['total'];
        }
    }

    // Tren 6 bulan terakhir (bulan tanpa laporan tetap ditampilkan sebagai 0).
    $chartStart = (new DateTimeImmutable('first day of this month'))->modify('-5 months');
    $trendStmt = $pdo->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
         FROM reports
         WHERE user_id = ? AND created_at >= ?
         GROUP BY ym
         ORDER BY ym"
    );
    $trendStmt->execute([$user_id, $chartStart->format('Y-m-d 00:00:00')]);
    $trendRaw = [];
    foreach ($trendStmt->fetchAll() as $row) {
        $trendRaw[(string) $row['ym']] = (int) $row['total'];
    }
    $shortMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    for ($i = 0; $i < 6; $i++) {
        $month = $chartStart->modify('+' . $i . ' months');
        $monthLabels[] = $shortMonths[(int) $month->format('n')] . ' ' . $month->format('Y');
        $monthValues[] = $trendRaw[$month->format('Y-m')] ?? 0;
    }
}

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
    <section id="statistik" class="!mt-8 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 scroll-mt-6">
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

    <!-- Distribusi pelapor per program studi -->
    <section class="glass-panel p-7" aria-labelledby="distribusi-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="distribusi-title" class="text-xl font-bold">Distribusi Pelapor</h2>
                <p class="text-sm text-stone-600">Jumlah laporan menurut program studi pelapor.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-stone-200 bg-white px-3 py-1.5 text-[11px] font-bold text-stone-600">
                    <?= (int) $distChartTotal ?> laporan
                </span>
                <a href="laporan_daftar.php" class="px-4 py-2 rounded-full bg-white text-sm font-bold shadow-sm hover:bg-stone-50 transition">Lihat daftar &rarr;</a>
            </div>
        </div>
        <?php if ($distChartTotal === 0): ?>
            <div class="mt-8 rounded-2xl bg-white/60 px-5 py-12 text-center">
                <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-chart-simple"></i></span>
                <p class="font-bold text-stone-800">Belum ada data untuk ditampilkan</p>
                <p class="mt-1 text-xs text-stone-500">Chart distribusi akan terisi setelah pelapor mengirim laporan.</p>
            </div>
        <?php else: ?>
            <div class="relative mt-6 w-full" style="height:<?= max(300, min(460, count($distChartLabels) * 42 + 64)) ?>px">
                <canvas id="chartDistribusiPelapor" role="img" aria-label="Bar chart distribusi laporan menurut program studi pelapor"></canvas>
            </div>
            <p class="mt-3 text-[11px] text-stone-500">
                <i class="fa-solid fa-circle-info mr-1 text-emerald-700"></i>
                Total <?= (int) $distChartTotal ?> laporan dari <?= count($distChartLabels) ?> kelompok pelapor. Arahkan kursor ke batang untuk melihat nama lengkap prodi.
            </p>
        <?php endif; ?>
    </section>
    <?php else: ?>

    <!-- Chart statistik pelapor -->
    <section id="statistik" class="grid grid-cols-1 gap-5 xl:grid-cols-5 scroll-mt-6" aria-label="Statistik laporan saya">
        <article class="glass-panel flex flex-col rounded-3xl p-6 xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Status Laporan Saya</h2>
                    <p class="mt-1 text-xs text-stone-500">Komposisi laporanmu menurut status penanganan.</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
            <?php if ($personalChartTotal === 0): ?>
                <div class="mt-5 flex flex-1 flex-col items-center justify-center rounded-2xl bg-white/60 px-5 py-10 text-center">
                    <span class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-chart-pie"></i></span>
                    <p class="font-bold text-stone-800">Belum ada laporan</p>
                    <p class="mt-1 text-xs text-stone-500">Chart status akan terisi setelah kamu mengirim laporan pertama.</p>
                    <a href="laporan_buat.php" class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-[#1c1917] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-black"><i class="fa-solid fa-plus"></i> Buat laporan</a>
                </div>
            <?php else: ?>
                <div class="relative mx-auto mt-4 h-64 w-full max-w-[18rem]">
                    <canvas id="chartStatusPelapor" role="img" aria-label="Doughnut chart status laporan saya"></canvas>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 border-t border-stone-200/60 pt-4 text-[11px] font-bold">
                    <?php foreach (array_keys($personalStatus) as $statusLabel): ?>
                        <a href="laporan_daftar.php?status=<?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>" class="text-stone-600 transition hover:text-emerald-800"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <article class="glass-panel flex flex-col rounded-3xl p-6 xl:col-span-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Aktivitas 6 Bulan Terakhir</h2>
                    <p class="mt-1 text-xs text-stone-500">Jumlah laporan yang kamu kirim per bulan.</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-sky-100 text-sky-700"><i class="fa-solid fa-chart-column"></i></span>
            </div>
            <?php if ($personalChartTotal === 0): ?>
                <div class="mt-5 flex flex-1 flex-col items-center justify-center rounded-2xl bg-white/60 px-5 py-10 text-center">
                    <span class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-chart-column"></i></span>
                    <p class="font-bold text-stone-800">Tren belum tersedia</p>
                    <p class="mt-1 text-xs text-stone-500">Setelah ada laporan, grafik aktivitas bulananmu akan tampil di sini.</p>
                </div>
            <?php else: ?>
                <div class="relative mt-4 h-64 w-full">
                    <canvas id="chartAktivitasPelapor" role="img" aria-label="Bar chart aktivitas laporan saya per bulan"></canvas>
                </div>
                <?php if (array_sum($monthValues) === 0): ?>
                    <p class="mt-3 rounded-xl bg-white/60 px-4 py-2 text-center text-[11px] text-stone-500">Belum ada laporan dalam 6 bulan terakhir.</p>
                <?php endif; ?>
            <?php endif; ?>
        </article>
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

<?php if (!$is_admin && $personalChartTotal > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var statusCanvas = document.getElementById('chartStatusPelapor');
    var activityCanvas = document.getElementById('chartAktivitasPelapor');
    if (!statusCanvas || !activityCanvas || typeof Chart === 'undefined') {
        return;
    }

    var statusLabels = <?= json_encode(array_keys($personalStatus), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var statusValues = <?= json_encode(array_values($personalStatus), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var monthLabels = <?= json_encode($monthLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var monthValues = <?= json_encode($monthValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    var snDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var snGrid = snDark ? 'rgba(245,245,244,.14)' : 'rgba(28,25,23,.08)';
    var snSliceBorder = snDark ? '#171513' : '#ffffff';

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = snDark ? '#d6d3d1' : '#57534e';
    Chart.defaults.borderColor = snDark ? 'rgba(245,245,244,.12)' : 'rgba(28,25,23,.1)';

    new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusValues,
                backgroundColor: ['#a8a29e', '#0ea5e9', '#6366f1', '#10b981'],
                borderColor: snSliceBorder,
                borderWidth: 2,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, boxWidth: 9, padding: 14, font: { size: 11 } }
                },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                            var value = Number(ctx.parsed) || 0;
                            var pct = total > 0 ? Math.round((value / total) * 100) : 0;
                            return ' ' + ctx.label + ': ' + value + ' laporan (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });

    new Chart(activityCanvas, {
        type: 'bar',
        data: {
            labels: monthLabels,
            datasets: [{
                label: 'Laporan',
                data: monthValues,
                backgroundColor: '#2fbf8f',
                hoverBackgroundColor: '#159a70',
                borderRadius: 8,
                maxBarThickness: 40
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, stepSize: 1 },
                    grid: { color: snGrid }
                },
                x: { grid: { display: false } }
            },
            plugins: { legend: { display: false } }
        }
    });
})();
</script>
<?php endif; ?>

<?php if ($is_admin && $distChartTotal > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var distCanvas = document.getElementById('chartDistribusiPelapor');
    if (!distCanvas || typeof Chart === 'undefined') {
        return;
    }

    var distLabels = <?= json_encode($distChartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var distFullLabels = <?= json_encode($distChartFullLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var distValues = <?= json_encode($distChartValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var distTotal = <?= (int) $distChartTotal ?>;
    var distColors = <?= json_encode($distChartColors, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var distBorderColors = <?= json_encode($distChartBorderColors, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    var snDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var snWarm = !snDark && document.documentElement.getAttribute('data-reading') === 'on';
    var snText = snDark ? '#d6d3d1' : (snWarm ? '#63584B' : '#57534e');
    var snGrid = snDark ? 'rgba(245,245,244,.14)' : (snWarm ? 'rgba(99,88,75,.18)' : 'rgba(28,25,23,.08)');

    // Skala X diberi ruang satu langkah di kanan agar batang tertinggi tidak
    // menempel ke tepi area chart. Langkah ikut menyesuaikan nilai terbesar.
    var distMax = Math.max.apply(null, distValues);
    var distStep = Math.max(1, Math.ceil(distMax / 5));
    var distSuggestedMax = distMax + distStep;

    // Label nilai di ujung batang supaya jumlah laporan langsung terbaca.
    var distValueLabels = {
        id: 'distValueLabels',
        afterDatasetsDraw: function (chart) {
            var meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data) {
                return;
            }
            var ctx = chart.ctx;
            ctx.save();
            ctx.fillStyle = snText;
            ctx.font = "700 11px 'Plus Jakarta Sans', sans-serif";
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            meta.data.forEach(function (bar, index) {
                var value = Number(distValues[index]) || 0;
                ctx.fillText(String(value), bar.x + 9, bar.y);
            });
            ctx.restore();
        }
    };

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = snText;
    Chart.defaults.borderColor = snDark ? 'rgba(245,245,244,.12)' : (snWarm ? 'rgba(99,88,75,.16)' : 'rgba(28,25,23,.1)');

    new Chart(distCanvas, {
        type: 'bar',
        data: {
            labels: distLabels,
            datasets: [{
                label: 'Jumlah laporan',
                data: distValues,
                backgroundColor: distColors,
                borderColor: distBorderColors,
                borderWidth: 1,
                hoverBackgroundColor: distColors,
                hoverBorderColor: distBorderColors,
                borderRadius: 6,
                borderSkipped: false,
                barThickness: 'flex',
                maxBarThickness: 20,
                categoryPercentage: 0.68,
                barPercentage: 0.9
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: 34, top: 4, left: 2 } },
            scales: {
                x: {
                    beginAtZero: true,
                    suggestedMax: distSuggestedMax,
                    ticks: {
                        precision: 0,
                        stepSize: distStep,
                        maxTicksLimit: 6,
                        color: snText,
                        font: { size: 11 }
                    },
                    grid: { color: snGrid, drawTicks: false },
                    border: { display: false }
                },
                y: {
                    ticks: {
                        color: snText,
                        font: { size: 11, weight: '600' },
                        autoSkip: false,
                        padding: 8,
                        crossAlign: 'far'
                    },
                    grid: { display: false },
                    border: { display: false }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 12, color: snText, font: { size: 11, weight: '600' } }
                },
                tooltip: {
                    callbacks: {
                        title: function (items) {
                            return distFullLabels[items[0].dataIndex] || items[0].label;
                        },
                        label: function (ctx) {
                            var value = Number(ctx.parsed.x) || 0;
                            var pct = distTotal > 0 ? Math.round((value / distTotal) * 100) : 0;
                            return ' ' + value + ' laporan (' + pct + '%)';
                        }
                    }
                }
            }
        },
        plugins: [distValueLabels]
    });
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
