<?php
$session = session();
$role = (string) ($role ?? $session->get('role') ?? '');
$page = (string) ($page ?? '');
$loggedIn = !empty($session->get('user_id'));
$name = (string) ($name ?? $session->get('name') ?? 'Pengguna');
$isAdmin = $role === 'admin';
$isUserManager = $role === 'user_manager';

if (! $loggedIn) {
    return;
}

$avatarFile = '';
$rawAvatar = (string) ($session->get('avatar') ?? '');
if ($rawAvatar !== '') {
    $candidate = basename($rawAvatar);
    $avatarPath = FCPATH . 'uploads/avatars/' . $candidate;
    if ($candidate !== '' && is_file($avatarPath)) {
        $avatarFile = $candidate;
    }
}
$initials = '';
foreach (array_slice(preg_split('/\s+/u', trim($name)) ?: [], 0, 2) as $word) {
    if ($word !== '') {
        $initials .= function_exists('mb_strtoupper') ? mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($word, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'SN';
}

$pelaporMenus = [
    ['key' => 'dashboard.php',      'label' => 'Dashboard',     'href' => site_url('dashboard'),      'icon' => 'fa-chart-pie'],
    ['key' => 'laporan_buat.php',   'label' => 'Buat Laporan',  'href' => site_url('laporan/buat'),   'icon' => 'fa-plus'],
    ['key' => 'laporan_daftar.php', 'label' => 'Daftar Laporan','href' => site_url('laporan/daftar'), 'icon' => 'fa-list-check'],
    ['key' => 'panduan_laporan.php','label' => 'Panduan',       'href' => site_url('panduan'),        'icon' => 'fa-book-open'],
    ['key' => 'profil.php',         'label' => 'Profil',        'href' => site_url('profil'),         'icon' => 'fa-user'],
];
$adminMenus = [
    ['key' => 'admin_dashboard.php','label' => 'Dashboard',      'href' => site_url('admin/dashboard'), 'icon' => 'fa-chart-pie'],
    ['key' => 'user_manager_index.php','label' => 'Kelola Pengguna', 'href' => site_url('user-manager'), 'icon' => 'fa-users-gear'],
    ['key' => 'laporan_daftar.php', 'label' => 'Daftar Laporan', 'href' => site_url('laporan/daftar'),  'icon' => 'fa-list-check'],
    ['key' => 'admin_invite.php',   'label' => 'Kode Undangan',  'href' => site_url('admin/invite'),    'icon' => 'fa-user-plus'],
    ['key' => 'home',               'label' => 'Beranda',        'href' => site_url('/'),               'icon' => 'fa-house'],
];
$userManagerMenus = [
    ['key' => 'user_manager_index.php','label' => 'Kelola Pengguna', 'href' => site_url('user-manager'), 'icon' => 'fa-users-gear'],
];
if ($isAdmin) {
    $menus = $adminMenus;
} elseif ($isUserManager) {
    $menus = $userManagerMenus;
} else {
    $menus = $pelaporMenus;
}

// Detail laporan should highlight Daftar Laporan
$activePage = $page;
if ($page === 'laporan_detail.php') {
    $activePage = 'laporan_daftar.php';
}
// User manager page
if ($page === 'user_manager_index.php') {
    $activePage = 'user_manager_index.php';
}
?>
<header class="site-header sticky top-0 z-50 border-b border-stone-200/70 bg-white/90 backdrop-blur-md">
  <div class="max-w-7xl mx-auto px-4 sm:px-5">
    <div class="flex items-center justify-between gap-3 min-h-[64px]">
      <?php
        $brandHref = site_url('dashboard');
        $brandRole = 'Pelapor';
        if ($isAdmin) { $brandHref = site_url('admin/dashboard'); $brandRole = 'Admin'; }
        elseif ($isUserManager) { $brandHref = site_url('user-manager'); $brandRole = 'User Manager'; }
      ?>
      <a href="<?= esc($brandHref) ?>" class="flex items-center gap-2.5 min-w-0 shrink-0" aria-label="SPACENEST">
        <span class="relative h-9 w-9 rounded-full overflow-hidden border border-stone-200 bg-[#1c1917] text-white shrink-0 grid place-items-center">
          <?php if ($avatarFile !== ''): ?>
            <img src="<?= esc(base_url('uploads/avatars/' . $avatarFile)) ?>" alt="Foto profil <?= esc($name) ?>" class="h-full w-full object-cover object-center">
          <?php else: ?>
            <span class="text-[11px] font-extrabold tracking-wide text-[#2fbf8f]"><?= esc($initials) ?></span>
          <?php endif; ?>
        </span>
        <span class="min-w-0">
          <span class="block text-sm font-extrabold tracking-tight text-stone-900 leading-none">SPACENEST</span>
          <span class="hidden sm:block text-[10px] font-semibold text-stone-500 leading-tight truncate">FTST · <?= esc($brandRole) ?></span>
        </span>
      </a>

      <button type="button" id="sn-nav-toggle" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-stone-200 bg-white text-stone-700" aria-expanded="false" aria-controls="sn-nav-menu" aria-label="Buka menu navigasi">
        <i class="fa-solid fa-bars"></i>
      </button>

      <nav id="sn-nav-menu" class="hidden lg:flex lg:items-center lg:gap-1.5 lg:flex-1 lg:justify-end" aria-label="Navigasi utama">
        <div class="flex flex-col lg:flex-row lg:items-center gap-1.5 py-3 lg:py-0">
          <?php foreach ($menus as $m): $active = ($activePage === $m['key']); ?>
            <a href="<?= esc($m['href']) ?>"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-bold transition whitespace-nowrap <?= $active ? 'bg-[#1c1917] text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' ?>"
               <?= $active ? 'aria-current="page"' : '' ?>>
              <i class="fa-solid <?= esc($m['icon']) ?> <?= $active ? 'text-[#2fbf8f]' : 'text-stone-400' ?>"></i>
              <span><?= esc($m['label']) ?></span>
            </a>
          <?php endforeach; ?>
          <div class="hidden lg:block w-px h-6 bg-stone-200 mx-1"></div>
          <a href="<?= esc(site_url('logout')) ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-bold text-rose-700 hover:bg-rose-50 transition whitespace-nowrap">
            <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
          </a>
        </div>
      </nav>
    </div>
    <!-- mobile menu -->
    <div id="sn-nav-mobile" class="lg:hidden hidden border-t border-stone-200/70 pb-3">
      <nav class="flex flex-col gap-1.5 pt-3" aria-label="Navigasi utama mobile">
        <?php foreach ($menus as $m): $active = ($activePage === $m['key']); ?>
          <a href="<?= esc($m['href']) ?>"
             class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition <?= $active ? 'bg-[#1c1917] text-white' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' ?>"
             <?= $active ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid <?= esc($m['icon']) ?> <?= $active ? 'text-[#2fbf8f]' : 'text-stone-400' ?> w-4 text-center"></i>
            <span><?= esc($m['label']) ?></span>
          </a>
        <?php endforeach; ?>
        <a href="<?= esc(site_url('logout')) ?>" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold text-rose-700 hover:bg-rose-50 transition">
          <i class="fa-solid fa-right-from-bracket w-4 text-center"></i><span>Logout</span>
        </a>
      </nav>
    </div>
  </div>
</header>
<script>
(function(){
  var btn=document.getElementById('sn-nav-toggle');
  var menu=document.getElementById('sn-nav-mobile');
  if(!btn||!menu) return;
  btn.addEventListener('click', function(){
    var open = menu.classList.toggle('hidden') === false;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.innerHTML = open ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-bars"></i>';
  });
})();
</script>
