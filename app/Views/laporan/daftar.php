<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap'); body{font-family:'Plus Jakarta Sans',sans-serif;} .glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);} </style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$isAdmin = $isAdmin ?? false;
$reports = $reports ?? [];
$statusFilter = $statusFilter ?? '';
$search = $search ?? '';
$statuses = $statuses ?? ['Dikirim','Diverifikasi','Diproses','Selesai'];
$statusChip = [
    'Dikirim'      => 'bg-stone-200 text-stone-700',
    'Diverifikasi' => 'bg-sky-100 text-sky-800',
    'Diproses'     => 'bg-indigo-100 text-indigo-800',
    'Selesai'      => 'bg-emerald-100 text-emerald-800',
];
$prioDot = ['Rendah' => 'bg-emerald-500', 'Sedang' => 'bg-amber-500', 'Tinggi' => 'bg-rose-500'];
$dashboardUrl = $isAdmin ? site_url('admin/dashboard') : site_url('dashboard');
?>
<div class="<?= $isAdmin ? 'mx-auto w-full max-w-[1280px] px-5 py-8 space-y-6' : 'max-w-6xl mx-auto px-5 py-8 space-y-6' ?>">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
      <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Daftar laporan</p>
      <h1 class="mt-2 text-3xl md:text-4xl font-extrabold text-stone-900">Semua Laporan</h1>
      <p class="mt-2 text-stone-600">Cari, filter, dan buka detail laporan beserta riwayat statusnya.</p>
    </div>
    <?php if (!$isAdmin): ?>
    <div class="flex flex-wrap items-center gap-2">
      <a href="<?= esc(site_url('laporan/buat')) ?>" class="inline-flex items-center gap-2 rounded-full bg-[#1c1917] px-5 py-3 text-xs font-bold text-white hover:bg-black"><i class="fa-solid fa-plus text-[#2fbf8f]"></i>Buat Laporan</a>
    </div>
    <?php endif; ?>
  </div>

  <?php if (($msg ?? '') === 'created'): ?>
    <div class="rounded-2xl bg-emerald-500/90 px-5 py-3 text-sm font-semibold text-white" role="status">Laporan berhasil dikirim. Status awal: Dikirim.</div>
  <?php endif; ?>

  <section class="glass-panel w-full p-7 rounded-3xl">
    <form method="GET" action="<?= esc(site_url('laporan/daftar')) ?>" class="flex flex-wrap items-center gap-3">
      <label for="q" class="text-xs font-bold text-stone-700">Cari</label>
      <input id="q" type="search" name="q" value="<?= esc($search) ?>" placeholder="Fasilitas, lokasi, kategori..." class="rounded-full border border-stone-200 bg-white px-4 py-2 text-xs text-stone-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
      <label for="status-filter" class="text-xs font-bold text-stone-700">Status</label>
      <select id="status-filter" name="status" class="rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-stone-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">Semua status</option>
        <?php foreach ($statuses as $status): ?>
          <option value="<?= esc($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="rounded-full bg-stone-900 text-white px-4 py-2 text-xs font-bold">Terapkan</button>
      <span class="ml-auto text-xs font-semibold text-stone-500" role="status"><?= count($reports) ?> laporan ditampilkan</span>
    </form>
  </section>

  <section class="glass-panel w-full p-7 rounded-3xl">
    <?php if (!$reports): ?>
      <div class="rounded-2xl bg-white/60 p-8 text-center text-sm text-stone-600">
        <?php if ($isAdmin): ?>
          Belum ada laporan yang cocok dengan filter ini.
        <?php else: ?>
          Belum ada laporan. <a href="<?= esc(site_url('laporan/buat')) ?>" class="font-bold underline">Buat laporan pertama</a> untuk mulai memantau fasilitas.
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="w-full space-y-3">
        <?php foreach ($reports as $r): ?>
          <a href="<?= esc(site_url('laporan/detail/' . $r['id'])) ?>" class="block rounded-2xl bg-white/75 hover:bg-white p-4 pl-5 transition">
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <span class="font-mono text-stone-500">SPT-<?= esc(str_pad((string)$r['id'], 3, '0', STR_PAD_LEFT)) ?></span>
              <span class="px-3 py-1 rounded-full font-bold <?= esc($statusChip[$r['status']] ?? 'bg-stone-100 text-stone-700') ?>"><?= esc((string)$r['status']) ?></span>
              <span class="ml-auto flex items-center gap-1.5 text-stone-500"><span class="w-2 h-2 rounded-full <?= esc($prioDot[$r['priority']] ?? 'bg-stone-400') ?>"></span>Prioritas <?= esc((string)$r['priority']) ?></span>
            </div>
            <div class="mt-1.5 font-bold text-lg text-stone-900"><?= esc((string)$r['facility_name']) ?></div>
            <div class="flex flex-wrap items-center gap-2 text-stone-600 text-sm">
              <i class="fa-solid fa-location-dot text-rose-600"></i><?= esc((string)$r['location']) ?>
              <span class="text-stone-400">·</span><span class="text-xs text-stone-500"><?= esc((string)$r['category']) ?></span>
              <?php if ($isAdmin): ?>
                <span class="ml-auto text-xs text-stone-500">Oleh <?= esc((string)$r['reporter_name']) ?><?php if (!empty($r['reporter_npm'])): ?> <span class="font-mono text-stone-400">&middot; <?= esc(spacenest_identity_short_label((string)($r['reporter_user_type'] ?? 'mahasiswa'))) ?> <?= esc((string)$r['reporter_npm']) ?></span><?php endif; ?></span>
              <?php endif; ?>
              <span class="<?= $isAdmin ? '' : 'ml-auto' ?> text-xs font-semibold text-emerald-800">Lihat detail <i class="fa-solid fa-arrow-up-right-from-square"></i></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?= $this->endSection() ?>
