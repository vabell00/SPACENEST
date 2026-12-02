<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

// Migrasi auth ringan agar identitas NPM pelapor bisa ditampilkan dengan aman.
$npmReady = true;
try {
    spacenest_ensure_auth_schema($pdo);
} catch (Throwable $e) {
    $npmReady = false;
    error_log('SPACENEST auth schema migration failed: ' . $e->getMessage());
}

// Update Status Handler (US-06, US-07)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $report_id  = filter_var($_POST['report_id'] ?? null, FILTER_VALIDATE_INT);
    $new_status = $_POST['status'] ?? '';
    $notes      = trim($_POST['notes'] ?? '');
    $statuses   = ['Dikirim', 'Diverifikasi', 'Diproses', 'Selesai'];

    if (!$report_id || !in_array($new_status, $statuses, true)) {
        header("Location: admin_dashboard.php?error=invalid");
        exit;
    }

    try {
        $pdo->beginTransaction();
        $checkStmt = $pdo->prepare("SELECT id FROM reports WHERE id = ? FOR UPDATE");
        $checkStmt->execute([$report_id]);
        if (!$checkStmt->fetchColumn()) {
            $pdo->rollBack();
            header("Location: admin_dashboard.php?error=missing");
            exit;
        }

        $stmt = $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $report_id]);
        $logStmt = $pdo->prepare("INSERT INTO status_logs (report_id, status, notes) VALUES (?, ?, ?)");
        $logStmt->execute([$report_id, $new_status, $notes]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    header("Location: admin_dashboard.php?updated=1");
    exit;
}

// Query Laporan (prepared statement, identitas pelapor opsional menyesuaikan skema).
$npmSelect = $npmReady ? ', u.npm AS reporter_npm, u.user_type AS reporter_user_type' : '';
$reportsStmt = $pdo->prepare(
    "SELECT r.*, u.name AS reporter_name{$npmSelect}
     FROM reports r
     JOIN users u ON r.user_id = u.id
     ORDER BY r.created_at DESC"
);
$reportsStmt->execute();
$reports = $reportsStmt->fetchAll();

// =========================================================================
// Data chart intelijen fasilitas (seluruh agregasi memakai prepared statement)
// =========================================================================

// 1) Sebaran kategori kerusakan.
$categoryStmt = $pdo->prepare(
    "SELECT category, COUNT(*) AS total
     FROM reports
     GROUP BY category
     ORDER BY total DESC, category ASC"
);
$categoryStmt->execute();
$categoryLabels = [];
$categoryValues = [];
$categoryColors = [];
$categoryPalette = [
    'Hardware/Lab'      => '#1c1917',
    'Jaringan/Internet' => '#2fbf8f',
    'Mebel/Ruangan'     => '#e07a10',
    'Lainnya'           => '#3b82f6',
];
foreach ($categoryStmt->fetchAll() as $row) {
    $categoryLabel = (string) $row['category'];
    $categoryLabels[] = $categoryLabel;
    $categoryValues[] = (int) $row['total'];
    $categoryColors[] = $categoryPalette[$categoryLabel] ?? '#78716c';
}
$categoryTotal = array_sum($categoryValues);

// 2) Sebaran laporan per prodi (8 prodi + akun lama) dan peran.
$prodiCatalog = spacenest_prodi_catalog();
$prodiLabels = array_values($prodiCatalog);
$prodiFullLabels = array_keys($prodiCatalog);
$studentSeries = array_fill(0, count($prodiLabels), 0);
$lecturerSeries = array_fill(0, count($prodiLabels), 0);
$prodiIndex = [];
foreach ($prodiFullLabels as $idx => $prodiName) {
    $prodiIndex[$prodiName] = $idx;
}
$legacyIndex = null;

if ($npmReady) {
    $prodiStmt = $pdo->prepare(
        "SELECT u.prodi, u.user_type, COUNT(r.id) AS total
         FROM users u
         JOIN reports r ON r.user_id = u.id
         WHERE u.role = 'pelapor'
         GROUP BY u.prodi, u.user_type"
    );
} else {
    $prodiStmt = $pdo->prepare(
        "SELECT u.prodi, 'mahasiswa' AS user_type, COUNT(r.id) AS total
         FROM users u
         JOIN reports r ON r.user_id = u.id
         WHERE u.role = 'pelapor'
         GROUP BY u.prodi"
    );
}
$prodiStmt->execute();
foreach ($prodiStmt->fetchAll() as $row) {
    $prodiName = (string) ($row['prodi'] ?? '');
    $idx = $prodiIndex[$prodiName] ?? null;
    if ($idx === null) {
        if ($legacyIndex === null) {
            $legacyIndex = count($prodiLabels);
            $prodiLabels[] = 'Akun lama';
            $prodiFullLabels[] = 'Program studi di luar katalog / akun lama';
            $studentSeries[] = 0;
            $lecturerSeries[] = 0;
        }
        $idx = $legacyIndex;
    }
    $prodiTotal = (int) $row['total'];
    if (spacenest_normalize_user_type((string) ($row['user_type'] ?? 'mahasiswa')) === 'dosen') {
        $lecturerSeries[$idx] += $prodiTotal;
    } else {
        $studentSeries[$idx] += $prodiTotal;
    }
}
$prodiGrandTotal = array_sum($studentSeries) + array_sum($lecturerSeries);

// 3) Top hotspot lokasi/fasilitas.
$hotspotStmt = $pdo->prepare(
    "SELECT location, COUNT(*) AS total
     FROM reports
     WHERE location IS NOT NULL AND TRIM(location) <> ''
     GROUP BY location
     ORDER BY total DESC, location ASC
     LIMIT 8"
);
$hotspotStmt->execute();
$hotspotLabels = [];
$hotspotValues = [];
foreach ($hotspotStmt->fetchAll() as $row) {
    $hotspotLabels[] = (string) $row['location'];
    $hotspotValues[] = (int) $row['total'];
}
$hotspotTotal = array_sum($hotspotValues);

$statusStyles = [
    'Dikirim' => 'bg-stone-100 text-stone-700',
    'Diverifikasi' => 'bg-sky-100 text-sky-800',
    'Diproses' => 'bg-indigo-100 text-indigo-800',
    'Selesai' => 'bg-emerald-100 text-emerald-800',
];

include __DIR__ . '/includes/header.php';
?>

<div class="mx-auto w-full max-w-[1280px] space-y-6">
    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <div class="rounded-2xl bg-emerald-500/90 px-5 py-3 text-sm font-semibold text-white" role="status">Status laporan berhasil diperbarui.</div>
    <?php elseif (($_GET['error'] ?? '') === 'invalid'): ?>
        <div class="rounded-2xl bg-rose-500/90 px-5 py-3 text-sm font-semibold text-white" role="alert">Status atau ID laporan tidak valid.</div>
    <?php elseif (($_GET['error'] ?? '') === 'missing'): ?>
        <div class="rounded-2xl bg-rose-500/90 px-5 py-3 text-sm font-semibold text-white" role="alert">Laporan tidak ditemukan.</div>
    <?php endif; ?>

    <!-- Judul -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Ruang pengelola</p>
            <h1 class="mt-2 text-3xl md:text-4xl font-extrabold">Panel Admin FTST</h1>
            <p class="mt-2 text-stone-600">Tinjau setiap laporan, perbarui progres, dan tambahkan catatan penanganan. Total <?= count($reports) ?> laporan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <a href="dashboard.php" title="Buka Dashboard" class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white px-5 py-3 text-xs font-bold text-stone-700 transition hover:bg-stone-100">
                <i class="fa-solid fa-chart-pie"></i> Dashboard
            </a>
            <a href="admin_invite_generate.php" class="inline-flex items-center gap-3 rounded-full bg-[#1c1917] text-white font-bold px-7 py-4 shadow-xl hover:bg-black transition">
                <span class="w-5 h-5 rounded-full bg-[#2fbf8f] text-[#1c1917] grid place-items-center text-[10px]"><i class="fa-solid fa-user-plus"></i></span>Buat Kode Undangan Admin
            </a>
        </div>
    </div>

    <!-- Visualisasi intelijen fasilitas -->
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-2" aria-label="Visualisasi statistik laporan">
        <article class="glass-panel rounded-3xl p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Sebaran Kategori Kerusakan</h2>
                    <p class="mt-1 text-xs text-stone-500">Perbandingan jumlah laporan per kategori masalah.</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-indigo-100 text-indigo-700"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
            <?php if ($categoryTotal === 0): ?>
                <div class="mt-5 flex flex-col items-center justify-center rounded-2xl bg-white/60 px-5 py-12 text-center">
                    <span class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-chart-pie"></i></span>
                    <p class="font-bold text-stone-800">Belum ada data kategori</p>
                    <p class="mt-1 text-xs text-stone-500">Chart akan terisi setelah ada laporan yang masuk.</p>
                </div>
            <?php else: ?>
                <div class="relative mt-5 h-72">
                    <canvas id="chartKategoriAdmin" role="img" aria-label="Doughnut chart sebaran kategori kerusakan"></canvas>
                </div>
            <?php endif; ?>
        </article>

        <article class="glass-panel rounded-3xl p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Top Hotspot Fasilitas</h2>
                    <p class="mt-1 text-xs text-stone-500">Lokasi/fasilitas yang paling sering dilaporkan.</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-rose-100 text-rose-700"><i class="fa-solid fa-location-dot"></i></span>
            </div>
            <?php if ($hotspotTotal === 0): ?>
                <div class="mt-5 flex flex-col items-center justify-center rounded-2xl bg-white/60 px-5 py-12 text-center">
                    <span class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-location-dot"></i></span>
                    <p class="font-bold text-stone-800">Belum ada data lokasi</p>
                    <p class="mt-1 text-xs text-stone-500">Hotspot akan muncul setelah laporan memiliki lokasi.</p>
                </div>
            <?php else: ?>
                <div class="relative mt-5 h-72">
                    <canvas id="chartHotspotAdmin" role="img" aria-label="Horizontal bar chart top hotspot fasilitas"></canvas>
                </div>
            <?php endif; ?>
        </article>

        <article class="glass-panel rounded-3xl p-6 xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Sebaran Program Studi &amp; Peran</h2>
                    <p class="mt-1 text-xs text-stone-500">Jumlah laporan per prodi FTST, dibandingkan antara Mahasiswa dan Dosen.</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700"><i class="fa-solid fa-graduation-cap"></i></span>
            </div>
            <?php if ($prodiGrandTotal === 0): ?>
                <div class="mt-5 flex flex-col items-center justify-center rounded-2xl bg-white/60 px-5 py-12 text-center">
                    <span class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-graduation-cap"></i></span>
                    <p class="font-bold text-stone-800">Belum ada laporan pelapor</p>
                    <p class="mt-1 text-xs text-stone-500">Chart prodi dan peran akan terisi setelah pelapor mengirim laporan.</p>
                </div>
            <?php else: ?>
                <div class="relative mt-5 h-80">
                    <canvas id="chartProdiAdmin" role="img" aria-label="Stacked bar chart sebaran laporan per program studi dan peran"></canvas>
                </div>
                <p class="mt-3 text-[11px] text-stone-500">Kode prodi mengikuti katalog FTST: S1INF, S1EKTR, D3EKTR, S1MSN, D3MSN, S1SPL, D3KOM, dan S1IND.</p>
            <?php endif; ?>
        </article>
    </section>

    <section class="glass-panel p-7">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Semua Laporan</h2>
                <p class="text-sm text-stone-600">Perbarui status untuk mencatat perkembangan penanganan.</p>
            </div>
            <span class="px-4 py-2 rounded-full bg-white text-sm font-bold shadow-sm"><?= count($reports) ?> laporan</span>
        </div>
        <div class="mt-6 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-stone-300/60 text-stone-500 font-semibold uppercase">
                        <th class="pb-3 px-2">ID &amp; Pelapor</th>
                        <th class="pb-3 px-2">Fasilitas &amp; Lokasi</th>
                        <th class="pb-3 px-2">Status Saat Ini</th>
                        <th class="pb-3 px-2">Perbarui Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200/50">
                    <?php if (!$reports): ?>
                        <tr><td colspan="4" class="px-4 py-12 text-center">
                            <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-inbox"></i></span>
                            <p class="font-bold text-stone-800">Belum ada laporan masuk</p>
                            <p class="mt-1 text-stone-500">Laporan baru dari pengguna akan muncul di halaman ini.</p>
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($reports as $r): ?>
                        <?php
                        $reporterNpm = (string) ($r['reporter_npm'] ?? '');
                        $reporterType = (string) ($r['reporter_user_type'] ?? 'mahasiswa');
                        $identityLabel = spacenest_identity_short_label($reporterType);
                        ?>
                        <tr class="hover:bg-white/40 transition">
                            <td class="py-3.5 px-2">
                                <div class="font-bold text-stone-900">#<?= (int) $r['id'] ?> - <?= htmlspecialchars((string) $r['reporter_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[11px] text-stone-400">
                                    <?= date('d M Y', strtotime((string) $r['created_at'])) ?>
                                    <?php if ($reporterNpm !== ''): ?>
                                        <span class="font-mono">&middot; <?= htmlspecialchars($identityLabel, ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($reporterNpm, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="py-3.5 px-2">
                                <div class="font-semibold text-stone-800"><?= htmlspecialchars((string) $r['facility_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[11px] text-stone-500"><?= htmlspecialchars((string) $r['location'], ENT_QUOTES, 'UTF-8') ?></div>
                                <a href="laporan_detail.php?id=<?= (int) $r['id'] ?>" class="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-800 hover:underline">Lihat detail <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                            </td>
                            <td class="py-3.5 px-2">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[10px] <?= $statusStyles[$r['status']] ?? 'bg-stone-100 text-stone-700' ?>"><?= htmlspecialchars((string) $r['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="py-3.5 px-2">
                                <form method="POST" class="flex items-center space-x-2">
                                    <input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
                                    <select name="status" class="px-2 py-1 rounded border border-stone-300 text-xs bg-white">
                                        <option value="Dikirim" <?= $r['status']==='Dikirim'?'selected':'' ?>>Dikirim</option>
                                        <option value="Diverifikasi" <?= $r['status']==='Diverifikasi'?'selected':'' ?>>Diverifikasi</option>
                                        <option value="Diproses" <?= $r['status']==='Diproses'?'selected':'' ?>>Diproses</option>
                                        <option value="Selesai" <?= $r['status']==='Selesai'?'selected':'' ?>>Selesai</option>
                                    </select>
                                    <input type="text" name="notes" placeholder="Catatan..." class="px-2 py-1 rounded border border-stone-300 text-xs bg-white/70 w-32">
                                    <button type="submit" name="update_status" class="px-3 py-1 rounded bg-stone-900 text-white font-semibold text-[11px] hover:bg-stone-800 transition">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php if ($categoryTotal > 0 || $prodiGrandTotal > 0 || $hotspotTotal > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    var categoryCanvas = document.getElementById('chartKategoriAdmin');
    var hotspotCanvas = document.getElementById('chartHotspotAdmin');
    var prodiCanvas = document.getElementById('chartProdiAdmin');

    var snDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var snGrid = snDark ? 'rgba(245,245,244,.14)' : 'rgba(28,25,23,.08)';
    var snSliceBorder = snDark ? '#171513' : '#ffffff';

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = snDark ? '#d6d3d1' : '#57534e';
    Chart.defaults.borderColor = snDark ? 'rgba(245,245,244,.12)' : 'rgba(28,25,23,.1)';

    var categoryLabels = <?= json_encode($categoryLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var categoryValues = <?= json_encode($categoryValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var categoryColors = <?= json_encode($categoryColors, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    if (categoryCanvas) {
        new Chart(categoryCanvas, {
            type: 'doughnut',
            data: {
                labels: categoryLabels,
                datasets: [{
                    data: categoryValues,
                    backgroundColor: categoryColors,
                    borderColor: snSliceBorder,
                    borderWidth: 2,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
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
    }

    var prodiLabels = <?= json_encode($prodiLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var prodiFullLabels = <?= json_encode($prodiFullLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var studentSeries = <?= json_encode($studentSeries, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var lecturerSeries = <?= json_encode($lecturerSeries, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    if (prodiCanvas) {
        new Chart(prodiCanvas, {
            type: 'bar',
            data: {
                labels: prodiLabels,
                datasets: [
                    {
                        label: 'Mahasiswa',
                        data: studentSeries,
                        backgroundColor: '#2fbf8f',
                        borderRadius: 6,
                        stack: 'peran'
                    },
                    {
                        label: 'Dosen',
                        data: lecturerSeries,
                        backgroundColor: '#0ea5e9',
                        borderRadius: 6,
                        stack: 'peran'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { precision: 0, stepSize: 1 },
                        grid: { color: snGrid }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true, boxWidth: 9, font: { size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                var idx = items[0].dataIndex;
                                return prodiFullLabels[idx] || items[0].label;
                            }
                        }
                    }
                }
            }
        });
    }

    var hotspotLabels = <?= json_encode($hotspotLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var hotspotValues = <?= json_encode($hotspotValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    if (hotspotCanvas) {
        new Chart(hotspotCanvas, {
            type: 'bar',
            data: {
                labels: hotspotLabels,
                datasets: [{
                    label: 'Jumlah laporan',
                    data: hotspotValues,
                    backgroundColor: '#f43f5e',
                    hoverBackgroundColor: '#e11d48',
                    borderRadius: 6,
                    maxBarThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0, stepSize: 1 },
                        grid: { color: snGrid }
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 11 },
                            callback: function (value) {
                                var label = this.getLabelForValue(value);
                                return label.length > 24 ? label.slice(0, 23) + '…' : label;
                            }
                        }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                return hotspotLabels[items[0].dataIndex] || '';
                            },
                            label: function (ctx) {
                                return ' ' + ctx.parsed.x + ' laporan';
                            }
                        }
                    }
                }
            }
        });
    }
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
