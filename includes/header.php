<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set('Asia/Jakarta');

$page   = basename($_SERVER['SCRIPT_NAME']);
$logged  = isset($_SESSION['user_id']);
$isAdmin = $logged && ($_SESSION['role'] ?? '') === 'admin';
$uname   = $logged ? $_SESSION['name'] : '';

$navActive    = 'bg-[#1c1917] text-white';
$navIdle      = 'text-stone-800 hover:bg-stone-100';
$isAdminArea  = in_array($page, ['admin_dashboard.php', 'admin_invite_generate.php', 'admin_register.php'], true);
$isReportArea = in_array($page, ['laporan_daftar.php', 'laporan_detail.php'], true);

$initials = '';
foreach (array_slice(preg_split('/\s+/', trim($uname)), 0, 2) as $w) {
    if (preg_match('/^./u', $w, $m)) { $initials .= function_exists('mb_strtoupper') ? mb_strtoupper($m[0]) : strtoupper($m[0]); }
}
if ($initials === '') { $initials = 'SN'; }

// Avatar navbar: cek session dulu (langsung setelah unggah), lalu DB sebagai sumber utama.
// Area admin sengaja tidak diubah: tetap memakai inisial seperti sebelumnya.
$navAvatar = '';
$navAvatarVersion = 0;
if ($logged && !$isAdmin) {
    $avatarCandidates = [];
    if (isset($_SESSION['avatar']) && is_string($_SESSION['avatar'])) {
        $avatarCandidates[] = $_SESSION['avatar'];
    }
    try {
        require_once __DIR__ . '/../config/database.php';
        $avatarStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
        $avatarStmt->execute([(int) $_SESSION['user_id']]);
        $storedAvatar = $avatarStmt->fetchColumn();
        if (is_string($storedAvatar) && $storedAvatar !== '') {
            $avatarCandidates[] = $storedAvatar;
        }
    } catch (Throwable $e) {
        error_log('SPACENEST navbar avatar lookup failed: ' . $e->getMessage());
    }

    // Terima nama file polos maupun nilai lama berisi path uploads/avatars/.
    foreach ($avatarCandidates as $rawAvatar) {
        $value = trim((string) $rawAvatar);
        if ($value === '') { continue; }
        $name = basename(str_replace('\\', '/', $value));
        if ($name === '' || preg_match('/[^A-Za-z0-9._-]/', $name)) { continue; }

        $path = __DIR__ . '/../uploads/avatars/' . $name;
        if (is_file($path) && @getimagesize($path) !== false) {
            $navAvatar = $name;
            $navAvatarVersion = (int) @filemtime($path);
            break;
        }
    }
}

$rail = [
    ['dashboard.php',        'fa-chart-pie',     'Dashboard',       $page === 'dashboard.php'],
    ['laporan_daftar.php',   'fa-list-check',    'Daftar laporan',  $isReportArea],
];
if (!$isAdmin) {
    $rail[] = ['laporan_buat.php', 'fa-plus', 'Buat laporan', $page === 'laporan_buat.php'];
    $rail[] = ['panduan_laporan.php', 'fa-book-open', 'Panduan laporan', $page === 'panduan_laporan.php'];
    $rail[] = ['profil.php', 'fa-user', 'Profil saya', $page === 'profil.php'];
}
if ($isAdmin) { $rail[] = ['admin_dashboard.php', 'fa-screwdriver-wrench', 'Panel admin', $isAdminArea]; }
?>
<!DOCTYPE html>
<html lang="id" data-page="<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/theme.php'; ?>
    <title>SPACENEST — Monitoring Fasilitas FTST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --ink:#1c1917; --mint:#2fbf8f; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink); min-height: 100vh;
            background: #ffffff;
            margin: 0;
        }
        h1, h2, .tight { letter-spacing: -0.04em; }

        /* Header fixed di atas */
        .site-header {
            position: fixed; top: 0; left: 0; right: 0; z-index: 50; background: #ffffff;
        }

        /* Sidebar fixed murni di luar flex flow */
        .site-sidebar {
            position: fixed; left: 1.5rem; top: 6rem; z-index: 40;
            display: flex; flex-direction: column; align-items: stretch; gap: .4rem;
            width: 13rem; padding: 1rem .75rem; background: rgba(250,250,249, .96);
            backdrop-filter: blur(8px);
            border-radius: 1.5rem; border: 1px solid rgba(28,25,23,.1);
            box-shadow: 0 16px 36px -24px rgba(28,25,23,.4);
        }

        /* Wrapper konten utama diberi jarak kiri yang aman dari sidebar */
        .main-content-wrapper {
            margin-top: 4.5rem;
            margin-left: 15rem;
            margin-right: 0;
            padding-bottom: 3rem;
        }
        /* Halaman tanpa sidebar (mis. undangan admin) tetap memakai <main> yang sama. */
        .main-content-wrapper.main-content-full { margin-left: 1.5rem; }

        .pill { background: rgba(245,245,245, .8); border: 1px solid rgba(0,0,0,.1); box-shadow: 0 4px 12px -4px rgba(0,0,0,.05); }
        .stage { background: transparent; min-height: 70vh; }
        /* Konten pelapor memenuhi area <main>; tanpa batas lebar yang menyisakan ruang kosong. */
        .content-shell { width: 100%; max-width: none; }

        /* Panel & kartu */
        .glass-panel { background: rgba(245,245,245, .8); border-radius: 2rem; box-shadow: 0 4px 20px -4px rgba(0,0,0,.05); }
        .stat-green  { background: linear-gradient(150deg, #34c496 0%, #159a70 100%); color: #fff; box-shadow: 0 10px 25px -10px rgba(16,150,110,.5); }

        /* Tombol rail */
        .rail-btn {
            display: flex; align-items: center; gap: .8rem; width: 100%; min-height: 2.85rem;
            padding: .65rem .85rem; border-radius: 1rem; font-size: .9rem; color: #44403c;
            background: transparent; border: 1px solid transparent;
            transition: transform .15s, background .15s, color .15s, box-shadow .15s;
        }
        .rail-btn i { width: 1.15rem; flex: none; text-align: center; }
        .rail-btn:hover { transform: translateX(2px); background: rgba(28,25,23,.06); }
        .rail-btn.on { color: #fff; background: var(--ink); border-color: var(--ink); box-shadow: 0 8px 18px -12px rgba(28,25,23,.8); }
        .rail-btn.on:hover { background: #292524; }
        .rail-label { overflow: hidden; font-size: .75rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .sidebar-divider { height: 1px; margin: .55rem .5rem; background: rgba(28,25,23,.1); }
        .sidebar-brand { padding: .65rem .85rem .25rem; color: #78716c; font-size: .65rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        :focus-visible { outline: 3px solid #10b981; outline-offset: 2px; }

        @media (max-width: 767px) {
            .site-header { position: relative; }
            .site-sidebar { position: relative; left: auto; top: auto; width: 100% !important; flex-direction: row !important; align-items: center; overflow-x: auto; padding: .6rem !important; border-radius: 1.25rem; margin-bottom: 1rem; }
            .main-content-wrapper,
            .main-content-wrapper.main-content-full { margin-top: 0; margin-left: 1rem; margin-right: 1rem; }
            .rail-btn, .rail-btn.on { width: auto; min-height: 2.7rem; flex: none; padding: .55rem .75rem; }
            .sidebar-divider, .sidebar-brand { display: none; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; scroll-behavior: auto !important; } }
    </style>
</head>
<body class="p-3 md:p-6">

    <!-- Bilah atas (Fixed) -->
    <header class="site-header flex items-center justify-between gap-2 px-4 md:px-8 py-3 border-b border-stone-100">
        <div class="flex items-center gap-3 min-w-0 shrink-0">
            <div class="relative h-11 w-11 shrink-0 overflow-hidden rounded-full border border-stone-200 bg-stone-100">
                <?php if ($navAvatar !== ''): ?>
                    <img src="uploads/avatars/<?= htmlspecialchars($navAvatar, ENT_QUOTES, 'UTF-8') ?>?v=<?= $navAvatarVersion ?>" alt="Foto profil <?= htmlspecialchars($uname, ENT_QUOTES, 'UTF-8') ?>"
                         class="block h-full w-full rounded-full object-cover object-center"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
                    <div class="grid h-full w-full place-items-center rounded-full bg-[#1c1917] text-sm font-extrabold text-white" style="display:none;" aria-hidden="true"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
                <?php else: ?>
                    <div class="grid h-full w-full place-items-center rounded-full bg-[#1c1917] text-sm font-extrabold text-white"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>
            <div class="leading-tight min-w-0 hidden sm:block">
                <?php if ($logged): ?>
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-stone-600 flex items-center gap-1.5">Welcome back <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span></div>
                    <div class="font-bold text-base tight truncate">Hi, <?= htmlspecialchars($uname) ?></div>
                <?php else: ?>
                    <div class="font-extrabold text-base tight">SPACENEST</div>
                    <div class="text-[11px] text-stone-600">Monitoring Fasilitas FTST</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($logged): ?>
        <!-- Form pencarian -->
        <form action="laporan_daftar.php" method="get" class="pill rounded-full flex items-center gap-2 px-4 py-1.5 flex-1 max-w-md mx-2" role="search">
            <input id="q" name="q" value="<?= is_string($_GET['q'] ?? null) ? htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8') : '' ?>" type="search" autocomplete="off"
                   placeholder="Cari laporan..." aria-label="Cari laporan"
                   class="flex-1 bg-transparent text-xs md:text-sm py-1.5 outline-none placeholder:text-stone-500 min-w-0">
            <?php if ($page === 'laporan_daftar.php' && is_string($_GET['status'] ?? null) && $_GET['status'] !== ''): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($_GET['status'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <button type="button" id="mic" aria-label="Cari dengan suara" class="w-8 h-8 rounded-full bg-[#1c1917] text-white grid place-items-center text-xs shrink-0"><i class="fa-solid fa-microphone"></i></button>
        </form>

        <nav class="pill rounded-full p-1 flex items-center gap-1 text-xs md:text-sm font-bold shrink-0" aria-label="Akun dan halaman">
            <a href="dashboard.php" title="Dashboard laporan" class="px-3 py-2 rounded-full flex items-center gap-1.5 <?= $page === 'dashboard.php' ? $navActive : $navIdle ?>">
                <i class="fa-solid fa-chart-pie"></i><span class="hidden xl:inline">Dashboard</span>
            </a>
            <a href="laporan_daftar.php" title="Daftar laporan" class="px-3 py-2 rounded-full flex items-center gap-1.5 <?= $isReportArea ? $navActive : $navIdle ?>">
                <i class="fa-solid fa-list-check"></i><span class="hidden xl:inline">Daftar laporan</span>
            </a>
            <?php if (!$isAdmin): ?>
            <a href="laporan_buat.php" title="Buat laporan" class="px-3 py-2 rounded-full flex items-center gap-1.5 <?= $page === 'laporan_buat.php' ? $navActive : $navIdle ?>">
                <i class="fa-solid fa-plus"></i><span class="hidden xl:inline">Buat laporan</span>
            </a>
            <a href="panduan_laporan.php" title="Panduan laporan" class="px-3 py-2 rounded-full flex items-center gap-1.5 <?= $page === 'panduan_laporan.php' ? $navActive : $navIdle ?>">
                <i class="fa-solid fa-book-open"></i><span class="hidden xl:inline">Panduan</span>
            </a>
            <a href="profil.php" title="Profil saya" class="px-3 py-2 rounded-full flex items-center gap-1.5 <?= $page === 'profil.php' ? $navActive : $navIdle ?>">
                <i class="fa-solid fa-user"></i><span class="hidden xl:inline">Profil</span>
            </a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
            <a href="admin_dashboard.php" title="Panel admin" class="px-3 py-2 rounded-full flex items-center gap-1.5 <?= $isAdminArea ? $navActive : $navIdle ?>">
                <i class="fa-solid fa-shield-halved"></i><span class="hidden xl:inline">Admin FTST</span>
            </a>
            <?php endif; ?>
            <a href="logout.php" title="Akhiri sesi" class="px-3 py-2 rounded-full text-rose-700 hover:bg-rose-50" aria-label="Keluar"><i class="fa-solid fa-right-from-bracket"></i><span class="hidden xl:inline">Keluar</span></a>
        </nav>
        <?php else: ?>
        <nav class="pill rounded-full p-1.5 flex items-center gap-1 text-sm font-bold">
            <a href="login.php" class="px-5 py-2.5 rounded-full <?= $page === 'login.php' ? $navActive : $navIdle ?>">Masuk</a>
            <a href="register.php" class="px-5 py-2.5 rounded-full <?= $page === 'register.php' ? $navActive : $navIdle ?>">Daftar</a>
        </nav>
        <?php endif; ?>
    </header>

    <?php if ($logged): ?>
    <aside class="site-sidebar border border-stone-200" aria-label="Navigasi utama">
        <span class="sidebar-brand">Menu SPACENEST</span>
        <?php foreach ($rail as [$href, $icon, $label, $on]): ?>
            <a href="<?= $href ?>" title="<?= $label ?>" aria-label="<?= $label ?>" <?= $on ? 'aria-current="page"' : '' ?> class="rail-btn <?= $on ? 'on' : '' ?>"><i class="fa-solid <?= $icon ?>"></i><span class="rail-label"><?= htmlspecialchars($label) ?></span></a>
        <?php endforeach; ?>
        <div class="sidebar-divider"></div>
        <span class="sidebar-brand">Fakultas Teknik &amp; Sains Terapan</span>
    </aside>
    <?php endif; ?>

    <!-- Pembungkus Konten Utama: satu <main> untuk seluruh halaman dashboard/admin -->
    <div class="main-content-wrapper<?= $logged ? '' : ' main-content-full' ?>">
        <main class="stage min-w-0 w-full max-w-none">