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

<?php include __DIR__ . '/includes/footer.php'; ?>
