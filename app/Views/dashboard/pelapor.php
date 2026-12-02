<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap'); body{font-family:'Plus Jakarta Sans',sans-serif;} .glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);} </style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$status = $status ?? ['Dikirim'=>0,'Diverifikasi'=>0,'Diproses'=>0,'Selesai'=>0,'total'=>0];
$trend = $trend ?? ['labels'=>[], 'values'=>[]];
$latestReports = $latestReports ?? [];
$rate = $rate ?? 0;
$total = (int) ($status['total'] ?? 0);
$statusChip = [
    'Dikirim' => 'bg-stone-200 text-stone-700',
    'Diverifikasi' => 'bg-sky-100 text-sky-800',
    'Diproses' => 'bg-indigo-100 text-indigo-800',
    'Selesai' => 'bg-emerald-100 text-emerald-800',
];
?>
<div class="max-w-6xl mx-auto px-5 py-8 space-y-6">
  <div class="flex flex-col gap-2">
    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Pantau laporan</p>
    <h1 class="text-3xl md:text-4xl font-extrabold text-stone-900">Dashboard Pelapor</h1>
    <p class="text-stone-600">Halo, <?= esc($name ?? 'Pengguna') ?>. Pantau status dan perkembangan laporan fasilitasmu.</p>
  </div>

  <section class="grid grid-cols-2 xl:grid-cols-4 gap-4" aria-label="Ringkasan status laporan">
    <?php
    $cards = [
      ['Dikirim', (int)$status['Dikirim'], 'fa-paper-plane', 'text-stone-700', 'bg-stone-100'],
      ['Diverifikasi', (int)$status['Diverifikasi'], 'fa-circle-check', 'text-sky-700', 'bg-sky-100'],
      ['Diproses', (int)$status['Diproses'], 'fa-screwdriver-wrench', 'text-indigo-700', 'bg-indigo-100'],
      ['Selesai', (int)$status['Selesai'], 'fa-flag-checkered', 'text-emerald-700', 'bg-emerald-100'],
    ];
    foreach ($cards as [$label,$val,$icon,$ic,$bg]): ?>
    <div class="glass-panel p-5">
      <div class="flex items-center justify-between gap-3">
        <span class="text-xs font-bold uppercase tracking-wide text-stone-500"><?= esc($label) ?></span>
        <span class="w-10 h-10 rounded-full grid place-items-center <?= $bg ?> <?= $ic ?>"><i class="fa-solid <?= $icon ?>"></i></span>
      </div>
      <div class="mt-3 text-4xl font-extrabold text-stone-900"><?= $val ?></div>
      <div class="mt-1 text-xs text-stone-500">laporan</div>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="grid grid-cols-1 xl:grid-cols-5 gap-5" aria-label="Visualisasi laporan saya">
    <article class="glass-panel p-6 xl:col-span-2">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-stone-900">Status Laporan Saya</h2>
          <p class="mt-1 text-xs text-stone-500">Komposisi laporanmu menurut status penanganan.</p>
        </div>
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700"><i class="fa-solid fa-chart-pie"></i></span>
      </div>
      <?php if ($total === 0): ?>
        <div class="mt-5 flex flex-col items-center justify-center rounded-2xl bg-white/60 px-5 py-12 text-center">
          <span class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-chart-pie"></i></span>
          <p class="font-bold text-stone-800">Belum ada laporan</p>
          <p class="mt-1 text-xs text-stone-500">Chart status akan terisi setelah kamu mengirim laporan pertama.</p>
        </div>
      <?php else: ?>
        <div class="relative mx-auto mt-4 h-64 w-full max-w-[18rem]"><canvas id="chartStatusPelapor"></canvas></div>
        <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 border-t border-stone-200/60 pt-4 text-[11px] font-bold">
          <?php foreach (['Dikirim','Diverifikasi','Diproses','Selesai'] as $s): ?>
            <span class="inline-flex items-center gap-1.5 text-stone-600"><span class="w-2.5 h-2.5 rounded-full <?= esc($statusChip[$s]) ?>"></span><?= esc($s) ?>: <?= (int)$status[$s] ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </article>

    <article class="glass-panel p-6 xl:col-span-3">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-stone-900">Aktivitas 6 Bulan Terakhir</h2>
          <p class="mt-1 text-xs text-stone-500">Jumlah laporan yang kamu kirim per bulan.</p>
        </div>
        <div class="text-right">
          <div class="text-2xl font-extrabold text-stone-900"><?= $rate ?>%</div>
          <div class="text-[11px] text-stone-500">tingkat selesai</div>
        </div>
      </div>
      <div class="relative mt-5 h-72"><canvas id="chartAktivitasPelapor"></canvas></div>
    </article>
  </section>

  <section class="glass-panel p-6" aria-labelledby="riwayat-title">
    <div class="flex items-center justify-between gap-3">
      <div>
        <h2 id="riwayat-title" class="text-lg font-bold text-stone-900">Laporan Terbaru</h2>
        <p class="mt-1 text-xs text-stone-500">Ringkasan laporan terbaru milikmu.</p>
      </div>
      <a href="<?= esc(site_url('laporan/daftar')) ?>" class="px-3 py-1.5 rounded-full bg-white border border-stone-200 text-xs font-bold text-stone-600 hover:bg-stone-100"><?= $total ?> total · Lihat semua</a>
    </div>
    <div class="mt-4 overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-stone-200 text-stone-500 text-xs uppercase"><th class="py-2 pr-3">Fasilitas</th><th class="py-2 pr-3">Lokasi</th><th class="py-2 pr-3">Status</th><th class="py-2">Tanggal</th></tr></thead>
        <tbody class="divide-y divide-stone-100">
          <?php if (empty($latestReports)): ?>
            <tr><td colspan="4" class="py-10 text-center text-stone-500">Belum ada laporan. Laporan yang kamu kirim akan muncul di sini.</td></tr>
          <?php endif; ?>
          <?php foreach ($latestReports as $r): ?>
            <tr class="hover:bg-white/50">
              <td class="py-3 pr-3 font-semibold text-stone-800"><a href="<?= esc(site_url('laporan/detail/' . $r['id'])) ?>" class="hover:underline"><?= esc((string)$r['facility_name']) ?></a></td>
              <td class="py-3 pr-3 text-stone-600"><?= esc((string)$r['location']) ?></td>
              <td class="py-3 pr-3"><span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= esc($statusChip[$r['status']] ?? 'bg-stone-100 text-stone-700') ?>"><?= esc((string)$r['status']) ?></span></td>
              <td class="py-3 text-stone-500 text-xs"><?= esc(date('d M Y', strtotime((string)$r['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
  if(typeof Chart==='undefined') return;
  var snDark = document.documentElement.getAttribute('data-theme')==='dark';
  var snWarm = !snDark && document.documentElement.getAttribute('data-reading')==='on';
  var snText = snDark ? '#d6d3d1' : (snWarm ? '#63584B' : '#57534e');
  var snGrid = snDark ? 'rgba(245,245,244,.14)' : (snWarm ? 'rgba(99,88,75,.18)' : 'rgba(28,25,23,.08)');
  var snSlice = snDark ? '#171513' : '#ffffff';
  Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
  Chart.defaults.color = snText;
  Chart.defaults.borderColor = snDark ? 'rgba(245,245,244,.12)' : (snWarm ? 'rgba(99,88,75,.16)' : 'rgba(28,25,23,.1)');

  var statusLabels = <?= json_encode(['Dikirim','Diverifikasi','Diproses','Selesai'], JSON_UNESCAPED_UNICODE) ?>;
  var statusValues = <?= json_encode([(int)$status['Dikirim'],(int)$status['Diverifikasi'],(int)$status['Diproses'],(int)$status['Selesai']]) ?>;
  var monthLabels = <?= json_encode($trend['labels'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var monthValues = <?= json_encode($trend['values'] ?? []) ?>;
  var total = statusValues.reduce(function(a,b){return a+b;},0);

  var sc = document.getElementById('chartStatusPelapor');
  if(sc && total>0){
    new Chart(sc,{type:'doughnut',data:{labels:statusLabels,datasets:[{data:statusValues,backgroundColor:['#a8a29e','#0ea5e9','#6366f1','#10b981'],borderColor:snSlice,borderWidth:2,hoverOffset:6}]},options:{responsive:true,maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:9,padding:14,font:{size:11}}},tooltip:{callbacks:{label:function(ctx){var v=Number(ctx.parsed)||0;var pct=total>0?Math.round((v/total)*100):0;return ' '+ctx.label+': '+v+' laporan ('+pct+'%)';}}}}}});
  }

  var ac = document.getElementById('chartAktivitasPelapor');
  if(ac){
    new Chart(ac,{type:'bar',data:{labels:monthLabels,datasets:[{label:'Laporan',data:monthValues,backgroundColor:'#2fbf8f',hoverBackgroundColor:'#159a70',borderRadius:8,maxBarThickness:42}]},options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true,ticks:{precision:0,stepSize:1},grid:{color:snGrid}},x:{grid:{display:false}}},plugins:{legend:{display:false},tooltip:{callbacks:{label:function(ctx){return ' '+ctx.parsed.y+' laporan';}}}}}});
  }
})();
</script>
<?= $this->endSection() ?>
