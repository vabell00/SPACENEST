<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Migrasi auth ringan agar identitas NPM pelapor bisa ditampilkan.
$npmReady = true;
try {
    spacenest_ensure_auth_schema($pdo);
} catch (Throwable $e) {
    $npmReady = false;
    error_log('SPACENEST auth schema migration failed: ' . $e->getMessage());
}

$id = $_GET['id'] ?? 0;
$npmSelect = $npmReady ? ', u.npm, u.user_type' : '';
$stmt = $pdo->prepare("SELECT r.*, u.name as reporter_name, u.email{$npmSelect} FROM reports r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    header("Location: index.php");
    exit;
}

// Cek hak akses jika bukan admin atau pemilik
if ($_SESSION['role'] !== 'admin' && $report['user_id'] != $_SESSION['user_id']) {
    die("Akses ditolak.");
}

// Email hanya ada pada akun lama/admin; pelapor baru memakai NPM/NIDN.
$reporterMeta = [];
if (!empty($report['email'])) {
    $reporterMeta[] = (string) $report['email'];
}
if (!empty($report['npm'])) {
    $reporterMeta[] = spacenest_identity_short_label((string) ($report['user_type'] ?? 'mahasiswa')) . ' ' . (string) $report['npm'];
}

// Ambil Status Logs (US-10)
$logStmt = $pdo->prepare("SELECT * FROM status_logs WHERE report_id = ? ORDER BY created_at ASC");
$logStmt->execute([$id]);
$logs = $logStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="mx-auto w-full max-w-[1280px] space-y-6">
<div class="max-w-4xl mx-auto space-y-6">
    <a href="laporan_daftar.php" class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-stone-700 shadow-sm transition hover:bg-stone-100">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar laporan
    </a>
    <div class="glass-panel p-8 rounded-3xl shadow-xl">
        <div class="flex justify-between items-start border-b border-stone-200 pb-4 mb-6">
            <div>
                <span class="text-xs font-semibold text-orange-700 tracking-wide uppercase">Detail Laporan #<?= $report['id'] ?></span>
                <h1 class="text-2xl font-bold text-stone-900"><?= htmlspecialchars($report['facility_name']) ?></h1>
                <p class="text-xs text-stone-500 mt-0.5">Pelapor: <?= htmlspecialchars($report['reporter_name'], ENT_QUOTES, 'UTF-8') ?><?php if ($reporterMeta): ?> (<?= htmlspecialchars(implode(' · ', $reporterMeta), ENT_QUOTES, 'UTF-8') ?>)<?php endif; ?></p>
            </div>
            <span class="px-3 py-1 rounded-full font-bold text-xs bg-amber-100 text-amber-800"><?= $report['status'] ?></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs mb-6">
            <div>
                <span class="text-stone-400 block mb-1">Lokasi Facility</span>
                <p class="font-semibold text-stone-800"><?= htmlspecialchars($report['location']) ?></p>
            </div>
            <div>
                <span class="text-stone-400 block mb-1">Kategori & Urgensi</span>
                <p class="font-semibold text-stone-800"><?= $report['category'] ?> — Prioritas <?= $report['priority'] ?></p>
            </div>
            <div class="col-span-full">
                <span class="text-stone-400 block mb-1">Deskripsi Kerusakan</span>
                <p class="text-stone-700 bg-white/60 p-4 rounded-2xl border border-stone-200/50 leading-relaxed"><?= nl2br(htmlspecialchars($report['description'])) ?></p>
            </div>
            <?php if ($report['image']): ?>
                <div class="col-span-full">
                    <span class="text-stone-400 block mb-2">Dokumentasi Foto (US-09)</span>
                    <button type="button" id="photo-trigger" class="group block w-full text-left" aria-haspopup="dialog" aria-controls="photo-lightbox" aria-label="Buka pratinjau foto dokumentasi">
                        <img src="uploads/<?= htmlspecialchars($report['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="Dokumentasi foto <?= htmlspecialchars($report['facility_name'], ENT_QUOTES, 'UTF-8') ?>"
                             class="max-h-64 max-w-full rounded-2xl border border-stone-300 shadow-sm object-cover cursor-zoom-in transition group-hover:border-[#2fbf8f] group-hover:shadow-md">
                        <span class="mt-2 inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-800 group-hover:underline">
                            <i class="fa-solid fa-magnifying-glass-plus"></i> Klik foto untuk pratinjau besar
                        </span>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Timeline Riwayat Status (US-10) -->
        <div class="border-t border-stone-200 pt-6">
            <h3 class="text-sm font-bold text-stone-900 mb-4">Riwayat Perubahan Status (Status Logs)</h3>
            <div class="relative border-l-2 border-[#2fbf8f]/60 ml-4 space-y-6">
                <?php foreach ($logs as $log): ?>
                    <div class="relative pl-6">
                        <div class="absolute -left-[9px] top-1 w-4 h-4 rounded-full bg-[#2fbf8f] border-2 border-white"></div>
                        <div class="font-bold text-xs text-stone-900"><?= $log['status'] ?></div>
                        <div class="text-[11px] text-stone-400 mb-1"><?= date('d M Y, H:i:s', strtotime($log['created_at'])) ?></div>
                        <?php if ($log['notes']): ?>
                            <div class="text-xs text-stone-600 italic bg-stone-100/60 p-2 rounded-lg border border-stone-200/40">"<?= htmlspecialchars($log['notes']) ?>"</div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</div>

<?php if ($report['image']): ?>
<!-- Lightbox Dokumentasi Foto -->
<div id="photo-lightbox" class="fixed inset-0 z-[100] hidden items-center justify-center bg-stone-950/80 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="photo-lightbox-title" aria-hidden="true">
    <div class="flex h-full w-full max-w-6xl flex-col" role="document">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3">
            <div class="min-w-0">
                <p id="photo-lightbox-title" class="text-xs font-bold uppercase tracking-[.16em] text-[#2fbf8f]">Dokumentasi foto</p>
                <p class="truncate text-sm font-semibold text-white/85"><?= htmlspecialchars($report['facility_name'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span id="photo-zoom-label" class="rounded-full bg-white/10 px-3 py-2 text-xs font-bold text-white" aria-live="polite">100%</span>
                <button type="button" id="photo-zoom-out" aria-label="Perkecil foto" title="Perkecil" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#2fbf8f]"><i class="fa-solid fa-minus"></i></button>
                <button type="button" id="photo-zoom-in" aria-label="Perbesar foto" title="Perbesar" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#2fbf8f]"><i class="fa-solid fa-plus"></i></button>
                <button type="button" id="photo-zoom-reset" aria-label="Reset zoom" title="Reset skala" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#2fbf8f]"><i class="fa-solid fa-arrows-rotate"></i></button>
                <button type="button" id="photo-close" aria-label="Tutup pratinjau" title="Tutup (Esc)" class="grid h-10 w-10 place-items-center rounded-full bg-[#1c1917] text-white transition hover:bg-rose-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#2fbf8f]"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>

        <div id="photo-stage" class="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden rounded-3xl border border-white/10 bg-stone-900/60">
            <img id="photo-image" src="" alt="Pratinjau dokumentasi foto" draggable="false" class="max-h-full max-w-full touch-none select-none object-contain">
        </div>
        <p class="pt-3 text-center text-[11px] text-white/60">Scroll untuk zoom &middot; Klik dua kali untuk zoom &middot; Geser foto saat diperbesar &middot; Esc untuk menutup</p>
    </div>
</div>

<script>
(function () {
    var trigger = document.getElementById('photo-trigger'),
        overlay = document.getElementById('photo-lightbox'),
        stage = document.getElementById('photo-stage'),
        image = document.getElementById('photo-image'),
        closeBtn = document.getElementById('photo-close'),
        zoomIn = document.getElementById('photo-zoom-in'),
        zoomOut = document.getElementById('photo-zoom-out'),
        zoomReset = document.getElementById('photo-zoom-reset'),
        zoomLabel = document.getElementById('photo-zoom-label');

    if (!trigger || !overlay || !stage || !image || !closeBtn) { return; }

    var MIN_SCALE = 1, MAX_SCALE = 4, STEP = 0.25;
    var scale = 1, offsetX = 0, offsetY = 0;
    var dragging = false, dragged = false;
    var startX = 0, startY = 0, startOffsetX = 0, startOffsetY = 0;
    var lastTrigger = null, previousOverflow = '';

    function clampOffset() {
        var rect = stage.getBoundingClientRect();
        var maxX = Math.max(0, (image.offsetWidth * scale - rect.width) / 2);
        var maxY = Math.max(0, (image.offsetHeight * scale - rect.height) / 2);
        offsetX = Math.min(maxX, Math.max(-maxX, offsetX));
        offsetY = Math.min(maxY, Math.max(-maxY, offsetY));
    }

    function render() {
        clampOffset();
        image.style.transform = 'translate(' + offsetX + 'px, ' + offsetY + 'px) scale(' + scale + ')';
        image.style.cursor = dragging ? 'grabbing' : (scale > MIN_SCALE ? 'grab' : 'zoom-in');
        if (zoomLabel) { zoomLabel.textContent = Math.round(scale * 100) + '%'; }
        if (zoomIn) { zoomIn.disabled = scale >= MAX_SCALE; }
        if (zoomOut) { zoomOut.disabled = scale <= MIN_SCALE; }
        if (zoomReset) { zoomReset.disabled = scale === MIN_SCALE && offsetX === 0 && offsetY === 0; }
    }

    function setScale(next, clientX, clientY) {
        var target = Math.min(MAX_SCALE, Math.max(MIN_SCALE, next));
        var rect = stage.getBoundingClientRect();
        var px = typeof clientX === 'number' ? clientX - rect.left - rect.width / 2 : 0;
        var py = typeof clientY === 'number' ? clientY - rect.top - rect.height / 2 : 0;
        var imgX = (px - offsetX) / scale;
        var imgY = (py - offsetY) / scale;

        scale = target;
        offsetX = px - imgX * scale;
        offsetY = py - imgY * scale;
        if (scale === MIN_SCALE) { offsetX = 0; offsetY = 0; }
        render();
    }

    function resetZoom() {
        scale = MIN_SCALE;
        offsetX = 0;
        offsetY = 0;
        render();
    }

    function open() {
        if (!overlay.classList.contains('hidden')) { return; }
        var thumb = trigger.querySelector('img');
        lastTrigger = trigger;
        image.src = thumb.src;
        image.alt = thumb.alt || 'Pratinjau dokumentasi foto';
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
        overlay.setAttribute('aria-hidden', 'false');
        resetZoom();
        closeBtn.focus();
    }

    function close() {
        if (overlay.classList.contains('hidden')) { return; }
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = previousOverflow;
        dragging = false;
        dragged = false;
        resetZoom();
        if (lastTrigger) { lastTrigger.focus(); }
    }

    trigger.addEventListener('click', open);
    closeBtn.addEventListener('click', close);
    if (zoomIn) { zoomIn.addEventListener('click', function () { setScale(scale + STEP); }); }
    if (zoomOut) { zoomOut.addEventListener('click', function () { setScale(scale - STEP); }); }
    if (zoomReset) { zoomReset.addEventListener('click', resetZoom); }

    image.addEventListener('load', render);
    image.addEventListener('dblclick', function (e) {
        e.preventDefault();
        setScale(scale > MIN_SCALE ? MIN_SCALE : 2.5, e.clientX, e.clientY);
    });

    stage.addEventListener('wheel', function (e) {
        e.preventDefault();
        var factor = e.deltaY < 0 ? 1.12 : 1 / 1.12;
        setScale(scale * factor, e.clientX, e.clientY);
    }, { passive: false });

    image.addEventListener('pointerdown', function (e) {
        if (scale <= MIN_SCALE) { return; }
        dragging = true;
        dragged = false;
        startX = e.clientX;
        startY = e.clientY;
        startOffsetX = offsetX;
        startOffsetY = offsetY;
        image.setPointerCapture(e.pointerId);
        render();
    });

    image.addEventListener('pointermove', function (e) {
        if (!dragging) { return; }
        var dx = e.clientX - startX, dy = e.clientY - startY;
        if (Math.abs(dx) + Math.abs(dy) > 2) { dragged = true; }
        offsetX = startOffsetX + dx;
        offsetY = startOffsetY + dy;
        render();
    });

    function endDrag(e) {
        if (!dragging) { return; }
        dragging = false;
        if (image.hasPointerCapture && image.hasPointerCapture(e.pointerId)) {
            image.releasePointerCapture(e.pointerId);
        }
        render();
    }
    image.addEventListener('pointerup', endDrag);
    image.addEventListener('pointercancel', endDrag);

    overlay.addEventListener('click', function (e) {
        if (dragged) { dragged = false; return; }
        if (e.target === overlay || e.target === stage) { close(); }
    });

    document.addEventListener('keydown', function (e) {
        if (overlay.classList.contains('hidden')) { return; }
        if (e.key === 'Escape') { close(); }
        else if (e.key === '+' || e.key === '=') { setScale(scale + STEP); }
        else if (e.key === '-') { setScale(scale - STEP); }
        else if (e.key === '0') { resetZoom(); }
    });
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>