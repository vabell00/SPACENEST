<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
body{font-family:'Plus Jakarta Sans',sans-serif;}
.glass-panel{background:rgba(245,245,245,.8);border-radius:1.5rem;backdrop-filter:blur(8px);border:1px solid rgba(28,25,23,.09);}
.stat-green{background:linear-gradient(135deg,#1c1917,#292524);color:#fff;}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$status = $status ?? ['Dikirim'=>0,'Diverifikasi'=>0,'Diproses'=>0,'Selesai'=>0,'total'=>0];
$reports = $reports ?? [];
$dist = $dist ?? ['labels'=>[],'full'=>[],'values'=>[],'colors'=>[],'borders'=>[],'total'=>0];
$category = $category ?? ['labels'=>[],'values'=>[],'colors'=>[],'total'=>0];
$hotspot = $hotspot ?? ['labels'=>[],'values'=>[],'total'=>0];
$prodiRole = $prodiRole ?? ['labels'=>[],'fullLabels'=>[],'student'=>[],'lecturer'=>[],'total'=>0];
$rate = $rate ?? 0;
$updated = $updated ?? '';
$error = $error ?? '';
$statusStyles = [
  'Dikirim' => 'bg-stone-100 text-stone-700',
  'Diverifikasi' => 'bg-sky-100 text-sky-800',
  'Diproses' => 'bg-indigo-100 text-indigo-800',
  'Selesai' => 'bg-emerald-100 text-emerald-800',
];
?>
<div class="max-w-7xl mx-auto px-5 py-8 space-y-6">
  <?php if ($updated === '1'): ?>
    <div class="rounded-2xl bg-emerald-500/90 px-5 py-3 text-sm font-semibold text-white" role="status">Status laporan berhasil diperbarui.</div>
  <?php elseif ($error === 'invalid'): ?>
    <div class="rounded-2xl bg-rose-500/90 px-5 py-3 text-sm font-semibold text-white" role="alert">Status atau ID laporan tidak valid.</div>
  <?php elseif ($error === 'missing'): ?>
    <div class="rounded-2xl bg-rose-500/90 px-5 py-3 text-sm font-semibold text-white" role="alert">Laporan tidak ditemukan.</div>
  <?php endif; ?>

  <div class="flex flex-col gap-2">
    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Ruang pengelola</p>
    <h1 class="text-3xl md:text-4xl font-extrabold text-stone-900">Dashboard Admin FTST</h1>
    <p class="text-stone-600">Pantau laporan, statistik, dan distribusi pelapor. Total <?= (int)$status['total'] ?> laporan.</p>
  </div>

  <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5" aria-label="Statistik laporan">
    <div class="glass-panel p-6">
      <div class="flex items-start justify-between"><span class="text-sm font-bold uppercase tracking-wide text-stone-700">Total Laporan</span><span class="w-11 h-11 rounded-full grid place-items-center bg-emerald-100 text-emerald-700"><i class="fa-solid fa-folder-open"></i></span></div>
      <div class="mt-6 text-5xl font-extrabold text-stone-900"><?= (int)$status['total'] ?></div>
      <div class="mt-3 text-sm font-semibold text-stone-500">Semua laporan masuk</div>
    </div>
    <div class="glass-panel stat-green p-6">
      <div class="flex items-start justify-between"><span class="text-sm font-bold uppercase tracking-wide">Diverifikasi</span><span class="w-11 h-11 rounded-full grid place-items-center bg-white/20 text-white"><i class="fa-solid fa-circle-check"></i></span></div>
      <div class="mt-6 text-5xl font-extrabold"><?= (int)$status['Diverifikasi'] ?></div>
      <div class="mt-3 text-sm font-semibold text-white/80">Siap ditindaklanjuti</div>
    </div>
    <div class="glass-panel p-6">
      <div class="flex items-start justify-between"><span class="text-sm font-bold uppercase tracking-wide text-stone-700">Diproses</span><span class="w-11 h-11 rounded-full grid place-items-center bg-amber-100 text-amber-700"><i class="fa-solid fa-screwdriver-wrench"></i></span></div>
      <div class="mt-6 text-5xl font-extrabold text-stone-900"><?= (int)$status['Diproses'] ?></div>
      <div class="mt-3 text-sm font-semibold text-amber-700">Pengerjaan teknis</div>
    </div>
    <div class="glass-panel p-6">
      <div class="flex items-start justify-between"><span class="text-sm font-bold uppercase tracking-wide text-stone-700">Tingkat Penanganan</span><span class="w-11 h-11 rounded-full grid place-items-center bg-stone-100 text-stone-800"><i class="fa-solid fa-chart-line"></i></span></div>
      <div class="mt-6 text-5xl font-extrabold text-stone-900"><?= (int)$rate ?>%</div>
      <div class="mt-3 text-sm font-semibold text-stone-500"><?= (int)$status['Selesai'] ?> selesai</div>
    </div>
  </section>

  <section class="glass-panel p-6" aria-labelledby="dist-title">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 id="dist-title" class="text-xl font-bold text-stone-900">Distribusi Pelapor</h2>
        <p class="text-sm text-stone-600">Jumlah laporan menurut program studi pelapor. Warna mengikuti prodi FTST.</p>
      </div>
      <span class="rounded-full border border-stone-200 bg-white px-3 py-1.5 text-[11px] font-bold text-stone-600"><?= (int)$dist['total'] ?> laporan</span>
    </div>
    <?php if ((int)$dist['total'] === 0): ?>
      <div class="mt-6 rounded-2xl bg-white/60 px-5 py-12 text-center">
        <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-stone-100 text-stone-500"><i class="fa-solid fa-chart-simple"></i></span>
        <p class="font-bold text-stone-800">Belum ada data untuk ditampilkan</p>
        <p class="mt-1 text-xs text-stone-500">Chart distribusi akan terisi setelah pelapor mengirim laporan.</p>
      </div>
    <?php else: ?>
      <div class="relative mt-6 w-full" style="height:<?= max(300, min(480, count($dist['labels']) * 46 + 70)) ?>px">
        <canvas id="chartDistribusiPelapor" role="img" aria-label="Bar chart distribusi laporan menurut program studi pelapor"></canvas>
      </div>
      <p class="mt-3 text-[11px] text-stone-500"><i class="fa-solid fa-circle-info mr-1 text-emerald-700"></i>Total <?= (int)$dist['total'] ?> laporan dari <?= count($dist['labels']) ?> kelompok pelapor. Arahkan kursor ke batang untuk nama lengkap prodi.</p>
    <?php endif; ?>
  </section>

  <section class="grid grid-cols-1 xl:grid-cols-2 gap-6" aria-label="Statistik tambahan">
    <article class="glass-panel p-6">
      <div class="flex items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-stone-900">Sebaran Kategori Kerusakan</h2><p class="mt-1 text-xs text-stone-500">Perbandingan jumlah laporan per kategori.</p></div><span class="grid h-10 w-10 rounded-full bg-indigo-100 text-indigo-700 place-items-center"><i class="fa-solid fa-chart-pie"></i></span></div>
      <?php if ((int)$category['total'] === 0): ?>
        <div class="mt-5 py-12 text-center text-stone-500 text-sm">Belum ada data kategori.</div>
      <?php else: ?>
        <div class="relative mt-5 h-72"><canvas id="chartKategoriAdmin"></canvas></div>
      <?php endif; ?>
    </article>
    <article class="glass-panel p-6">
      <div class="flex items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-stone-900">Top Hotspot Fasilitas</h2><p class="mt-1 text-xs text-stone-500">Lokasi/fasilitas yang paling sering dilaporkan.</p></div><span class="grid h-10 w-10 rounded-full bg-rose-100 text-rose-700 place-items-center"><i class="fa-solid fa-location-dot"></i></span></div>
      <?php if ((int)$hotspot['total'] === 0): ?>
        <div class="mt-5 py-12 text-center text-stone-500 text-sm">Belum ada data lokasi.</div>
      <?php else: ?>
        <div class="relative mt-5 h-72"><canvas id="chartHotspotAdmin"></canvas></div>
      <?php endif; ?>
    </article>
  </section>

  <section class="glass-panel p-6">
    <div class="flex items-start justify-between gap-3">
      <div><h2 class="text-lg font-bold text-stone-900">Sebaran Program Studi &amp; Peran</h2><p class="mt-1 text-xs text-stone-500">Jumlah laporan per prodi FTST, dibandingkan antara Mahasiswa dan Dosen.</p></div>
      <span class="grid h-10 w-10 rounded-full bg-emerald-100 text-emerald-700 place-items-center"><i class="fa-solid fa-graduation-cap"></i></span>
    </div>
    <?php if ((int)$prodiRole['total'] === 0): ?>
      <div class="mt-5 py-12 text-center text-stone-500 text-sm">Belum ada laporan pelapor.</div>
    <?php else: ?>
      <div class="relative mt-5 h-80"><canvas id="chartProdiAdmin"></canvas></div>
      <p class="mt-3 text-[11px] text-stone-500">Kode prodi mengikuti katalog FTST: S1INF, S1EKTR, D3EKTR, S1MSN, D3MSN, S1SPL, D3KOM, dan S1IND.</p>
    <?php endif; ?>
  </section>

  <section class="glass-panel p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div><h2 class="text-xl font-bold text-stone-900">Semua Laporan</h2><p class="text-sm text-stone-600">Perbarui status untuk mencatat perkembangan penanganan.</p></div>
      <span class="px-4 py-2 rounded-full bg-white text-sm font-bold shadow-sm"><?= count($reports) ?> laporan</span>
    </div>
    <div class="mt-6 overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead><tr class="border-b border-stone-300/60 text-stone-500 font-semibold uppercase"><th class="pb-3 px-2">ID &amp; Pelapor</th><th class="pb-3 px-2">Fasilitas &amp; Lokasi</th><th class="pb-3 px-2">Status</th><th class="pb-3 px-2">Perbarui</th></tr></thead>
        <tbody class="divide-y divide-stone-200/50">
          <?php if (empty($reports)): ?>
            <tr><td colspan="4" class="px-4 py-12 text-center text-stone-500">Belum ada laporan masuk.</td></tr>
          <?php endif; ?>
          <?php foreach ($reports as $r): ?>
            <?php $identityLabel = spacenest_identity_short_label((string)($r['reporter_user_type'] ?? 'mahasiswa')); $reporterNpm = (string)($r['reporter_npm'] ?? ''); ?>
            <tr class="hover:bg-white/40 transition">
              <td class="py-3.5 px-2">
                <div class="font-bold text-stone-900"><a href="<?= esc(site_url('laporan/detail/' . $r['id'])) ?>" class="hover:underline">#<?= (int)$r['id'] ?> - <?= esc((string)$r['reporter_name']) ?></a></div>
                <div class="text-[11px] text-stone-400"><?= esc(date('d M Y', strtotime((string)$r['created_at']))) ?><?php if ($reporterNpm !== ''): ?> <span class="font-mono">&middot; <?= esc($identityLabel) ?> <?= esc($reporterNpm) ?></span><?php endif; ?></div>
              </td>
              <td class="py-3.5 px-2">
                <div class="font-semibold text-stone-800"><?= esc((string)$r['facility_name']) ?></div>
                <div class="text-[11px] text-stone-500"><?= esc((string)$r['location']) ?></div>
              </td>
              <td class="py-3.5 px-2"><span class="px-2.5 py-1 rounded-full font-bold text-[10px] <?= esc($statusStyles[$r['status']] ?? 'bg-stone-100 text-stone-700') ?>"><?= esc((string)$r['status']) ?></span></td>
              <td class="py-3.5 px-2">
                <form method="POST" action="<?= esc(site_url('admin/dashboard/update-status')) ?>" class="flex items-center gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
                  <select name="status" class="px-2 py-1 rounded border border-stone-300 text-xs bg-white">
                    <?php foreach (['Dikirim','Diverifikasi','Diproses','Selesai'] as $opt): ?>
                      <option value="<?= esc($opt) ?>" <?= $r['status']===$opt?'selected':'' ?>><?= esc($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="text" name="notes" placeholder="Catatan..." class="px-2 py-1 rounded border border-stone-300 text-xs bg-white/70 w-28">
                  <button type="submit" class="px-3 py-1 rounded bg-stone-900 text-white font-semibold text-[11px] hover:bg-stone-800 transition">Update</button>
                </form>
              </td>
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

  var dist = <?= json_encode($dist, JSON_UNESCAPED_UNICODE) ?>;
  var cat = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;
  var hot = <?= json_encode($hotspot, JSON_UNESCAPED_UNICODE) ?>;
  var pr = <?= json_encode($prodiRole, JSON_UNESCAPED_UNICODE) ?>;

  // Distribusi Pelapor - proportional horizontal bars
  var dc = document.getElementById('chartDistribusiPelapor');
  if(dc && dist.total > 0){
    var dMax = Math.max.apply(null, dist.values.concat([0]));
    var dStep = Math.max(1, Math.ceil(dMax / 5));
    var dSuggested = dMax + dStep; // ruang agar tidak mentok kanan
    var valueLabels = {id:'valueLabels', afterDatasetsDraw:function(chart){
      var meta = chart.getDatasetMeta(0); if(!meta||!meta.data) return;
      var ctx = chart.ctx; ctx.save(); ctx.fillStyle=snText; ctx.font="700 11px 'Plus Jakarta Sans', sans-serif"; ctx.textAlign='left'; ctx.textBaseline='middle';
      meta.data.forEach(function(bar,i){ var v=Number(dist.values[i])||0; ctx.fillText(String(v), bar.x+8, bar.y); });
      ctx.restore();
    }};
    new Chart(dc,{type:'bar',data:{labels:dist.labels,datasets:[{label:'Jumlah laporan',data:dist.values,backgroundColor:dist.colors,borderColor:dist.borders,borderWidth:1,borderRadius:6,borderSkipped:false,barThickness:'flex',maxBarThickness:22,categoryPercentage:0.72,barPercentage:0.9}]},options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,layout:{padding:{right:36,top:4,left:4,bottom:0}},scales:{x:{beginAtZero:true,suggestedMax:dSuggested,ticks:{precision:0,stepSize:dStep,maxTicksLimit:6,color:snText,font:{size:11}},grid:{color:snGrid,drawTicks:false},border:{display:false}},y:{ticks:{color:snText,font:{size:11,weight:'600'},autoSkip:false,padding:8},grid:{display:false},border:{display:false}}},plugins:{legend:{position:'top',align:'end',labels:{usePointStyle:true,boxWidth:8,boxHeight:8,padding:12,color:snText,font:{size:11,weight:'600'}}},tooltip:{callbacks:{title:function(items){return dist.full[items[0].dataIndex]||items[0].label;},label:function(ctx){var v=Number(ctx.parsed.x)||0; var pct=dist.total>0?Math.round((v/dist.total)*100):0; return ' '+v+' laporan ('+pct+'%)';}}}}},plugins:[valueLabels]});
  }

  var cc = document.getElementById('chartKategoriAdmin');
  if(cc && cat.total>0){
    new Chart(cc,{type:'doughnut',data:{labels:cat.labels,datasets:[{data:cat.values,backgroundColor:cat.colors,borderColor:snSlice,borderWidth:2,hoverOffset:6}]},options:{responsive:true,maintainAspectRatio:false,cutout:'58%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:9,padding:14,font:{size:11}}},tooltip:{callbacks:{label:function(ctx){var t=ctx.dataset.data.reduce(function(a,b){return a+b;},0); var v=Number(ctx.parsed)||0; var pct=t>0?Math.round((v/t)*100):0; return ' '+ctx.label+': '+v+' laporan ('+pct+'%)';}}}}}});
  }

  var hc = document.getElementById('chartHotspotAdmin');
  if(hc && hot.total>0){
    new Chart(hc,{type:'bar',data:{labels:hot.labels,datasets:[{label:'Jumlah laporan',data:hot.values,backgroundColor:'#f43f5e',hoverBackgroundColor:'#e11d48',borderRadius:6,maxBarThickness:22}]},options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,layout:{padding:{right:24}},scales:{x:{beginAtZero:true,ticks:{precision:0,stepSize:1},grid:{color:snGrid}},y:{grid:{display:false},ticks:{font:{size:11},callback:function(value){var l=this.getLabelForValue(value); return l.length>24?l.slice(0,23)+'…':l;}}}},plugins:{legend:{display:false},tooltip:{callbacks:{title:function(items){return hot.labels[items[0].dataIndex]||'';},label:function(ctx){return ' '+ctx.parsed.x+' laporan';}}}}}});
  }

  var pc = document.getElementById('chartProdiAdmin');
  if(pc && pr.total>0){
    new Chart(pc,{type:'bar',data:{labels:pr.labels,datasets:[{label:'Mahasiswa',data:pr.student,backgroundColor:'#2fbf8f',borderRadius:6,stack:'peran'},{label:'Dosen',data:pr.lecturer,backgroundColor:'#0ea5e9',borderRadius:6,stack:'peran'}]},options:{responsive:true,maintainAspectRatio:false,scales:{x:{stacked:true,grid:{display:false}},y:{stacked:true,beginAtZero:true,ticks:{precision:0,stepSize:1},grid:{color:snGrid}}},plugins:{legend:{position:'top',labels:{usePointStyle:true,boxWidth:9,font:{size:11}}},tooltip:{callbacks:{title:function(items){var i=items[0].dataIndex; return pr.fullLabels[i]||items[0].label;}}}}}});
  }
})();
</script>
<?= $this->endSection() ?>
