<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id  = (int) $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] ?? '') === 'admin';

// Migrasi auth ringan agar NPM pelapor bisa ditampilkan di daftar admin.
$npmReady = true;
try {
    spacenest_ensure_auth_schema($pdo);
} catch (Throwable $e) {
    $npmReady = false;
    error_log('SPACENEST auth schema migration failed: ' . $e->getMessage());
}

$statuses = ['Dikirim', 'Diverifikasi', 'Diproses', 'Selesai'];
$statusFilter = $_GET['status'] ?? '';
if (!is_string($statusFilter) || !in_array($statusFilter, $statuses, true)) {
    $statusFilter = '';
}
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$where = [];
$params = [];

if (!$is_admin) {
    $where[] = 'r.user_id = ?';
    $params[] = $user_id;
}
if ($statusFilter !== '') {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(r.facility_name LIKE ? OR r.location LIKE ? OR r.status LIKE ? OR r.category LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

$npmSelect = $npmReady ? ', u.npm AS reporter_npm, u.user_type AS reporter_user_type' : '';
$sql = 'SELECT r.*, u.name AS reporter_name' . $npmSelect . ' FROM reports r JOIN users u ON r.user_id = u.id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY r.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$statusChip = [
    'Dikirim'      => 'bg-stone-200 text-stone-700',
    'Diverifikasi' => 'bg-sky-100 text-sky-800',
    'Diproses'     => 'bg-indigo-100 text-indigo-800',
    'Selesai'      => 'bg-emerald-100 text-emerald-800',
];
$prioDot = ['Rendah' => 'bg-emerald-500', 'Sedang' => 'bg-amber-500', 'Tinggi' => 'bg-rose-500'];

include __DIR__ . '/includes/header.php';
?>

<div class="<?= $is_admin ? 'mx-auto w-full max-w-[1280px] space-y-6' : 'content-shell space-y-6' ?>">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Daftar laporan</p>
            <h1 class="mt-2 text-3xl md:text-4xl font-extrabold">Semua Laporan</h1>
            <p class="mt-2 text-stone-600">Cari, filter, dan buka detail laporan beserta riwayat statusnya.</p>
        </div>
        <a href="dashboard.php" title="Kembali ke Dashboard" class="self-start md:self-auto inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white px-5 py-3 text-xs font-bold text-stone-700 transition hover:bg-stone-100">
            <i class="fa-solid fa-chart-pie"></i> Kembali ke Dashboard
        </a>
    </div>

    <section class="glass-panel w-full p-7 rounded-3xl">
        <form method="GET" action="laporan_daftar.php" class="flex flex-wrap items-center gap-3">
            <?php if ($search !== ''): ?>
                <input type="hidden" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <label for="status-filter" class="text-xs font-bold text-stone-700">Filter status</label>
            <select id="status-filter" name="status" onchange="this.form.submit()"
                    class="rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-stone-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">Semua status</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= $status ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= $status ?></option>
                <?php endforeach; ?>
            </select>
            <span class="ml-auto text-xs font-semibold text-stone-500" role="status"><?= count($reports) ?> laporan ditampilkan</span>
        </form>
        <p class="mt-3 text-[11px] text-stone-500">Gunakan kolom pencarian di header untuk mencari fasilitas, lokasi, kategori, atau status.</p>
    </section>

    <section class="glass-panel w-full p-7 rounded-3xl">
        <?php if (!$reports): ?>
            <div class="rounded-2xl bg-white/60 p-8 text-center text-sm text-stone-600">
                <?php if ($is_admin): ?>
                    Belum ada laporan yang cocok dengan filter ini.
                <?php else: ?>
                    Belum ada laporan. <a href="laporan_buat.php" class="font-bold underline">Buat laporan pertama</a> untuk mulai memantau fasilitas.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div id="list" class="w-full space-y-3">
                <?php foreach ($reports as $n => $r): ?>
                    <a href="laporan_detail.php?id=<?= $r['id'] ?>"
                       data-q="<?= htmlspecialchars(strtolower($r['facility_name'] . ' ' . $r['location'] . ' ' . $r['status'] . ' ' . $r['category']), ENT_QUOTES, 'UTF-8') ?>"
                       class="item <?= $n >= 4 ? 'extra hidden' : '' ?> block rounded-2xl bg-white/75 hover:bg-white p-4 pl-5 transition">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-mono text-stone-500">SPT-<?= str_pad($r['id'], 3, '0', STR_PAD_LEFT) ?></span>
                            <span class="px-3 py-1 rounded-full font-bold <?= $statusChip[$r['status']] ?? 'bg-stone-100 text-stone-700' ?>"><?= htmlspecialchars($r['status']) ?></span>
                            <span class="ml-auto flex items-center gap-1.5 text-stone-500"><span class="w-2 h-2 rounded-full <?= $prioDot[$r['priority']] ?? 'bg-stone-400' ?>"></span>Prioritas <?= htmlspecialchars($r['priority']) ?></span>
                        </div>
                        <div class="mt-1.5 font-bold text-lg tight"><?= htmlspecialchars($r['facility_name']) ?></div>
                        <div class="flex flex-wrap items-center gap-2 text-stone-600 text-sm">
                            <i class="fa-solid fa-location-dot text-rose-600"></i><?= htmlspecialchars($r['location']) ?>
                            <?php if ($is_admin): ?>
                                <span class="ml-auto text-xs text-stone-500">
                                    Oleh <?= htmlspecialchars($r['reporter_name']) ?><?php if (!empty($r['reporter_npm'])): ?>
                                        <span class="font-mono text-stone-400">&middot; <?= htmlspecialchars(spacenest_identity_short_label((string) ($r['reporter_user_type'] ?? 'mahasiswa')), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars((string) $r['reporter_npm'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <span class="ml-auto text-xs font-semibold text-emerald-800">Lihat detail <i class="fa-solid fa-arrow-up-right-from-square"></i></span>
                        </div>
                    </a>
                <?php endforeach; ?>
                <p id="none" class="hidden text-center text-sm text-stone-500 py-6">Tidak ada laporan yang cocok dengan pencarian.</p>
            </div>
            <?php if (count($reports) > 4): ?>
                <button type="button" id="toggleAll" aria-expanded="false" aria-controls="list" class="mt-5 text-emerald-800 font-bold text-sm hover:underline">
                    Lihat Semua <i class="fa-solid fa-arrow-right ml-1"></i>
                </button>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<script>
(function () {
    var items = document.querySelectorAll('.item'),
        none = document.getElementById('none'),
        button = document.getElementById('toggleAll'),
        q = document.getElementById('q'),
        expanded = false;

    function render() {
        var term = (q && q.value || '').trim().toLowerCase(), shown = 0;
        items.forEach(function (item) {
            var match = !term || item.dataset.q.indexOf(term) > -1;
            var hide = !match || (!term && !expanded && item.classList.contains('extra'));
            item.classList.toggle('hidden', hide);
            if (!hide) { shown++; }
        });
        if (none) { none.classList.toggle('hidden', shown > 0 || !items.length); }
    }

    if (button) {
        button.addEventListener('click', function () {
            expanded = !expanded;
            button.setAttribute('aria-expanded', String(expanded));
            button.firstChild.nodeValue = expanded ? 'Tutup ' : 'Lihat Semua ';
            render();
        });
    }
    if (q) { q.addEventListener('input', render); }
    render();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
