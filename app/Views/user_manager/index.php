<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
body{font-family:'Plus Jakarta Sans',sans-serif;}
.glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$status = (string) ($status ?? '');
$search = (string) ($search ?? '');
$users = $users ?? [];
$pager = $pager ?? ['page'=>1,'perPage'=>25,'total'=>0,'lastPage'=>1];
$pendingCount = (int) ($pendingCount ?? 0);
$msg = (string) ($msg ?? '');
$error = (string) ($error ?? '');

$msgText = '';
$msgClass = 'bg-emerald-500/90 text-white';
if ($msg !== '') {
    if ($msg === 'approved') { $msgText = 'Akun berhasil disetujui (aktif).'; }
    elseif ($msg === 'rejected') { $msgText = 'Akun ditolak.'; }
    elseif ($msg === 'suspended') { $msgText = 'Akun dibekukan. Sesi aktif akan ditolak.'; $msgClass = 'bg-amber-500/90 text-white'; }
    elseif ($msg === 'reactivated') { $msgText = 'Akun diaktifkan kembali.'; }
    elseif ($msg === 'revoked') { $msgText = 'Sesi akun dicabut. Pengguna harus login ulang.'; $msgClass = 'bg-amber-500/90 text-white'; }
    elseif ($msg === 'error') { $msgText = 'Terjadi kesalahan. Silakan coba lagi.'; $msgClass = 'bg-rose-500/90 text-white'; }
    else { $msgText = $msg; }
}
$errorText = '';
if ($error !== '') {
    $map = [
        'invalid_id' => 'ID pengguna tidak valid.',
        'not_found' => 'Pengguna tidak ditemukan.',
        'admin_protected' => 'Akun admin tidak dapat diubah dari halaman ini.',
    ];
    $errorText = $map[$error] ?? 'Terjadi kesalahan.';
}
?>
<div class="max-w-7xl mx-auto px-5 py-8 space-y-6">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
      <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Ruang pengelola akun</p>
      <h1 class="mt-2 text-3xl md:text-4xl font-extrabold text-stone-900">Kelola Pengguna Pelapor</h1>
      <p class="mt-2 text-stone-600">Tinjau pendaftaran self-register, lalu setujui, tolak, bekukan, atau cabut sesi akun pelapor.</p>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
      <span class="inline-flex items-center gap-2 rounded-full bg-white border border-stone-200 px-4 py-2 text-xs font-bold text-stone-700">
        <span class="w-2 h-2 rounded-full bg-amber-500"></span> <?= $pendingCount ?> menunggu persetujuan
      </span>
    </div>
  </div>

  <?php if ($msgText !== ''): ?>
    <div class="rounded-2xl <?= esc($msgClass) ?> px-5 py-3 text-sm font-semibold" role="status"><?= esc($msgText) ?></div>
  <?php endif; ?>
  <?php if ($errorText !== ''): ?>
    <div class="rounded-2xl bg-rose-500/90 text-white px-5 py-3 text-sm font-semibold" role="alert"><?= esc($errorText) ?></div>
  <?php endif; ?>

  <section class="glass-panel p-5">
    <form method="GET" action="<?= esc(site_url('user-manager')) ?>" class="flex flex-wrap items-end gap-3">
      <div class="min-w-[220px] flex-1">
        <label for="q" class="block text-[11px] font-bold text-stone-700 mb-1.5 uppercase tracking-wider">Cari</label>
        <input id="q" type="search" name="q" value="<?= esc($search) ?>" placeholder="Nama, NPM/NIDN, email, prodi..." class="w-full rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-xs text-stone-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div>
        <label for="status-filter" class="block text-[11px] font-bold text-stone-700 mb-1.5 uppercase tracking-wider">Status</label>
        <select id="status-filter" name="status" class="rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-xs font-semibold text-stone-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="">Semua status</option>
          <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Menunggu (Pending)</option>
          <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
          <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Dibekukan</option>
          <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
        </select>
      </div>
      <div class="flex items-center gap-2">
        <button type="submit" class="rounded-xl bg-[#1c1917] text-white px-4 py-2.5 text-xs font-bold hover:bg-stone-800">Terapkan</button>
        <?php if ($status !== '' || $search !== ''): ?>
          <a href="<?= esc(site_url('user-manager')) ?>" class="rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-xs font-bold text-stone-700 hover:bg-stone-100">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="glass-panel overflow-hidden">
    <div class="p-5 border-b border-stone-200/60 flex items-center justify-between gap-3 flex-wrap">
      <div>
        <h2 class="text-lg font-bold text-stone-900">Daftar Akun</h2>
        <p class="text-xs text-stone-500">Akun baru dari pendaftaran mandiri masuk sebagai <span class="font-semibold text-amber-700">Pending</span> sampai disetujui.</p>
      </div>
      <span class="px-3 py-1.5 rounded-full bg-white border border-stone-200 text-[11px] font-bold text-stone-600"><?= (int) ($pager['total'] ?? 0) ?> pengguna</span>
    </div>

    <?php if (empty($users)): ?>
      <div class="p-10 text-center">
        <div class="mx-auto w-12 h-12 rounded-full bg-stone-100 grid place-items-center text-stone-400 mb-3"><i class="fa-solid fa-users"></i></div>
        <p class="text-sm font-semibold text-stone-700">Tidak ada pengguna yang cocok.</p>
        <p class="text-xs text-stone-500 mt-1">Coba ubah filter atau cari dengan kata kunci lain.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-stone-50/60 border-b border-stone-200/60 text-left text-[11px] font-bold uppercase tracking-[.12em] text-stone-500">
            <tr>
              <th class="p-4">Pengguna</th>
              <th class="p-4">Identitas</th>
              <th class="p-4 hidden md:table-cell">Prodi / Peran</th>
              <th class="p-4">Status</th>
              <th class="p-4 hidden lg:table-cell">Terdaftar</th>
              <th class="p-4">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200/50">
            <?php foreach ($users as $u): ?>
              <?php
                $ustatus = (string) ($u['status'] ?? 'pending');
                $statusClass = match ($ustatus) {
                  'pending'   => 'bg-amber-100 text-amber-800',
                  'active'    => 'bg-emerald-100 text-emerald-800',
                  'suspended' => 'bg-rose-100 text-rose-800',
                  'rejected'  => 'bg-stone-200 text-stone-700',
                  default     => 'bg-stone-100 text-stone-700',
                };
                $statusLabel = match ($ustatus) {
                  'pending' => 'Menunggu', 'active' => 'Aktif', 'suspended' => 'Dibekukan', 'rejected' => 'Ditolak', default => $ustatus,
                };
                $uRole = (string) ($u['role'] ?? 'pelapor');
                $isAdminRow = $uRole === 'admin';
                $uAvatar = !empty($u['avatar']) ? basename((string)$u['avatar']) : '';
              ?>
              <tr class="hover:bg-white/40 transition">
                <td class="p-4">
                  <div class="flex items-center gap-3">
                    <div class="relative h-9 w-9 rounded-full overflow-hidden border border-stone-200 bg-[#1c1917] grid place-items-center shrink-0">
                      <?php if ($uAvatar !== '' && is_file(FCPATH . 'uploads/avatars/' . $uAvatar)): ?>
                        <img src="<?= esc(base_url('uploads/avatars/' . $uAvatar)) ?>" alt="" class="h-full w-full object-cover">
                      <?php else: ?>
                        <span class="text-[11px] font-extrabold text-[#2fbf8f]"><?= esc(strtoupper(mb_substr((string)$u['name'], 0, 1))) ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-stone-900 truncate"><?= esc((string) $u['name']) ?></div>
                      <div class="text-[10px] text-stone-500 font-mono">ID: <?= (int) $u['id'] ?><?= $isAdminRow ? ' · admin' : '' ?></div>
                    </div>
                  </div>
                </td>
                <td class="p-4 text-xs text-stone-600">
                  <?php if (!empty($u['npm'])): ?><div class="font-mono"><?= esc((string)$u['npm']) ?></div><?php endif; ?>
                  <?php if (!empty($u['email'])): ?><div class="truncate max-w-[220px]"><?= esc((string)$u['email']) ?></div><?php endif; ?>
                  <?php if (empty($u['npm']) && empty($u['email'])): ?><span class="text-stone-400">-</span><?php endif; ?>
                </td>
                <td class="p-4 hidden md:table-cell text-xs text-stone-600">
                  <div><?= esc((string) ($u['prodi'] ?? '-')) ?></div>
                  <div class="mt-1 text-[10px] font-bold text-stone-500"><?= esc(spacenest_user_type_label((string)($u['user_type'] ?? 'mahasiswa'))) ?></div>
                </td>
                <td class="p-4">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold <?= $statusClass ?>">
                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span><?= esc($statusLabel) ?>
                  </span>
                </td>
                <td class="p-4 hidden lg:table-cell text-xs text-stone-500"><?= esc(!empty($u['created_at']) ? date('d M Y H:i', strtotime((string)$u['created_at'])) : '-') ?></td>
                <td class="p-4">
                  <?php if ($isAdminRow): ?>
                    <span class="text-[11px] text-stone-400 italic">Dilindungi</span>
                  <?php else: ?>
                    <div class="flex items-center gap-1.5 flex-wrap">
                      <?php $docPath = (string) ($u['verification_doc_path'] ?? ''); ?>
                      <?php if ($docPath !== ''): ?>
                        <a href="<?= esc(site_url('user-manager/verification-doc/' . $u['id'])) ?>" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 text-[11px] font-bold hover:bg-sky-100 inline-flex items-center gap-1.5">
                          <i class="fa-solid fa-file-lines text-[10px]"></i> Cek Dokumen
                        </a>
                      <?php endif; ?>
                      <?php if ($ustatus === 'pending'): ?>
                        <form method="POST" action="<?= esc(site_url('user-manager/approve/' . $u['id'])) ?>" onsubmit="return confirm('Setujui akun ini?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">Setujui</button>
                        </form>
                        <form method="POST" action="<?= esc(site_url('user-manager/reject/' . $u['id'])) ?>" onsubmit="return confirm('Tolak akun ini?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-[11px] font-bold hover:bg-rose-700">Tolak</button>
                        </form>
                      <?php elseif ($ustatus === 'active'): ?>
                        <form method="POST" action="<?= esc(site_url('user-manager/suspend/' . $u['id'])) ?>" onsubmit="return confirm('Bekukan akun ini? Sesi aktif akan dicabut.')">
                          <?= csrf_field() ?>
                          <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 text-white text-[11px] font-bold hover:bg-amber-600">Bekukan</button>
                        </form>
                        <form method="POST" action="<?= esc(site_url('user-manager/revoke/' . $u['id'])) ?>" onsubmit="return confirm('Cabut semua sesi akun ini?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white text-stone-700 text-[11px] font-bold hover:bg-stone-100">Cabut Sesi</button>
                        </form>
                      <?php elseif ($ustatus === 'suspended'): ?>
                        <form method="POST" action="<?= esc(site_url('user-manager/reactivate/' . $u['id'])) ?>" onsubmit="return confirm('Aktifkan kembali akun ini?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">Aktifkan</button>
                        </form>
                      <?php elseif ($ustatus === 'rejected'): ?>
                        <form method="POST" action="<?= esc(site_url('user-manager/reactivate/' . $u['id'])) ?>" onsubmit="return confirm('Aktifkan akun yang sebelumnya ditolak?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white text-stone-700 text-[11px] font-bold hover:bg-stone-100">Aktifkan</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ((int)($pager['lastPage'] ?? 1) > 1): ?>
        <div class="p-4 border-t border-stone-200/60 flex items-center justify-between gap-3 flex-wrap">
          <span class="text-xs text-stone-500">Halaman <?= (int)$pager['page'] ?> / <?= (int)$pager['lastPage'] ?> (<?= (int)$pager['total'] ?> pengguna)</span>
          <div class="flex gap-1.5">
            <?php $baseQ = 'status=' . urlencode($status) . '&q=' . urlencode($search) . '&page='; ?>
            <?php if ((int)$pager['page'] > 1): ?><a href="<?= esc(site_url('user-manager?' . $baseQ . ((int)$pager['page'] - 1))) ?>" class="px-3 py-1.5 rounded-xl border border-stone-200 bg-white text-xs font-bold text-stone-700 hover:bg-stone-100">Sebelumnya</a><?php endif; ?>
            <?php for ($i = max(1, (int)$pager['page'] - 2); $i <= min((int)$pager['lastPage'], (int)$pager['page'] + 2); $i++): ?>
              <a href="<?= esc(site_url('user-manager?' . $baseQ . $i)) ?>" class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-bold <?= $i === (int)$pager['page'] ? 'bg-[#1c1917] text-white' : 'text-stone-700 hover:bg-stone-100' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ((int)$pager['page'] < (int)$pager['lastPage']): ?><a href="<?= esc(site_url('user-manager?' . $baseQ . ((int)$pager['page'] + 1))) ?>" class="px-3 py-1.5 rounded-xl border border-stone-200 bg-white text-xs font-bold text-stone-700 hover:bg-stone-100">Selanjutnya</a><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
<?= $this->endSection() ?>
