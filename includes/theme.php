<?php
/**
 * SPACENEST — lapisan tema global (Dark Mode & Mode Baca).
 *
 * Disertakan di dalam <head> setiap halaman (layout bersama maupun halaman
 * publik) agar preferensi pengguna diterapkan sebelum body dirender, sehingga
 * tidak ada kedipan tema (anti-FOUC). Preferensi disimpan di localStorage dan
 * disalin ke cookie + atribut <html> (data-theme / data-reading).
 *
 * Tidak ada query database atau logika autentikasi di file ini.
 */
if (defined('SPACENEST_THEME_INCLUDED')) {
    return;
}
define('SPACENEST_THEME_INCLUDED', true);
?>
<script>
(function () {
    var root = document.documentElement;
    var theme = '';
    var reading = '';

    function readCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : '';
    }

    try {
        theme = localStorage.getItem('spacenest_theme') || '';
        reading = localStorage.getItem('spacenest_reading') || '';
    } catch (e) {
        /* localStorage bisa diblokir; cookie tetap dipakai sebagai cadangan. */
    }

    if (!theme) { theme = readCookie('spacenest_theme'); }
    if (!reading) { reading = readCookie('spacenest_reading'); }

    if (theme !== 'dark' && theme !== 'light') { theme = 'light'; }
    if (reading !== 'on' && reading !== 'off') { reading = 'off'; }

    root.setAttribute('data-theme', theme);
    root.setAttribute('data-reading', reading);
    root.style.colorScheme = theme === 'dark' ? 'dark' : 'light';

    // Sinkronkan kembali kedua penyimpanan agar nilainya tidak pernah berbeda.
    try {
        localStorage.setItem('spacenest_theme', theme);
        localStorage.setItem('spacenest_reading', reading);
    } catch (e) {}
    try {
        document.cookie = 'spacenest_theme=' + encodeURIComponent(theme) + '; path=/; max-age=31536000; SameSite=Lax';
        document.cookie = 'spacenest_reading=' + encodeURIComponent(reading) + '; path=/; max-age=31536000; SameSite=Lax';
    } catch (e) {}
})();
</script>
<style id="spacenest-theme-css">
/* ============================================================
   DARK MODE
   Palet: latar #0c0a09, permukaan #171513 / #1a1817,
   garis #292524, teks utama #f5f5f4, aksen #2fbf8f.
   ============================================================ */
html[data-theme="dark"] { color-scheme: dark; }
html[data-theme="dark"] body {
    background-color: #0c0a09 !important;
    color: #e7e5e4 !important;
}

/* Kerangka layout */
html[data-theme="dark"] .site-header {
    background: rgba(12, 10, 9, .94) !important;
    border-color: #292524 !important;
    backdrop-filter: blur(14px);
}
html[data-theme="dark"] .site-sidebar {
    background: rgba(22, 20, 18, .97) !important;
    border-color: #292524 !important;
    box-shadow: 0 16px 36px -24px #000 !important;
}
html[data-theme="dark"] .glass-panel {
    background: #171513 !important;
    border-color: #292524 !important;
    box-shadow: 0 1px 0 rgba(255, 255, 255, .03) inset, 0 18px 40px -28px #000 !important;
}
html[data-theme="dark"] .pill {
    background: #1c1917 !important;
    border-color: #292524 !important;
    color: #e7e5e4 !important;
    box-shadow: none !important;
}
html[data-theme="dark"] .rail-btn { color: #d6d3d1 !important; }
html[data-theme="dark"] .rail-btn:hover { background: rgba(255, 255, 255, .07) !important; }
html[data-theme="dark"] .rail-btn.on {
    background: #2fbf8f !important;
    border-color: #2fbf8f !important;
    color: #0c0a09 !important;
    box-shadow: 0 8px 18px -12px rgba(47, 191, 143, .8) !important;
}
html[data-theme="dark"] .rail-btn.on:hover { background: #46d3a4 !important; }
html[data-theme="dark"] .sidebar-divider { background: rgba(255, 255, 255, .1) !important; }
html[data-theme="dark"] .sidebar-brand { color: #78716c !important; }

/* Permukaan terang -> gelap */
html[data-theme="dark"] [class~="bg-white"],
html[data-theme="dark"] [class~="bg-white/90"] { background-color: #1a1817 !important; }
html[data-theme="dark"] [class~="bg-white/75"] { background-color: rgba(26, 24, 23, .95) !important; }
html[data-theme="dark"] [class~="bg-white/70"] { background-color: rgba(23, 21, 19, .92) !important; }
html[data-theme="dark"] [class~="bg-white/60"] { background-color: rgba(23, 21, 19, .88) !important; }
html[data-theme="dark"] [class~="bg-white/10"] { background-color: rgba(255, 255, 255, .12) !important; }
html[data-theme="dark"] [class~="bg-stone-50"] { background-color: #171513 !important; }
html[data-theme="dark"] [class~="bg-stone-100"] { background-color: #1c1917 !important; }
html[data-theme="dark"] [class~="bg-stone-100/60"] { background-color: rgba(28, 25, 23, .75) !important; }
html[data-theme="dark"] [class~="bg-stone-200"] { background-color: #292524 !important; }
html[data-theme="dark"] [class~="bg-[#f5f5f4]"] { background-color: #171513 !important; }
html[data-theme="dark"] [class~="bg-black/5"] { background-color: rgba(255, 255, 255, .06) !important; }
html[data-theme="dark"] [class~="bg-stone-400/10"] { background-color: rgba(168, 162, 158, .1) !important; }

/* Tombol/aksen gelap -> mint agar tetap kontras */
html[data-theme="dark"] [class~="bg-[#1c1917]"] {
    background-color: #2fbf8f !important;
    color: #0c0a09 !important;
}
html[data-theme="dark"] [class~="bg-[#2fbf8f]"] { background-color: #2fbf8f !important; }
html[data-theme="dark"] [class~="bg-[#2fbf8f]/10"] { background-color: rgba(47, 191, 143, .16) !important; }
/* Tombol putih dengan teks gelap tetap terang agar teksnya terbaca. */
html[data-theme="dark"] [class~="bg-white"][class~="text-[#1c1917]"] {
    background-color: #f5f5f4 !important;
    color: #1c1917 !important;
}
/* Kartu CTA besar di landing page tetap gelap, bukan aksen mint. */
html[data-theme="dark"] [class~="bg-[#1c1917]"][class~="rounded-[2rem]"] {
    background-color: #1c1917 !important;
    color: #f5f5f4 !important;
}

/* Tint status */
html[data-theme="dark"] [class~="bg-emerald-50"],
html[data-theme="dark"] [class~="bg-emerald-50/70"],
html[data-theme="dark"] [class~="bg-emerald-100"] { background-color: rgba(16, 185, 129, .16) !important; }
html[data-theme="dark"] [class~="bg-rose-50"],
html[data-theme="dark"] [class~="bg-rose-50/60"],
html[data-theme="dark"] [class~="bg-rose-100"] { background-color: rgba(244, 63, 94, .16) !important; }
html[data-theme="dark"] [class~="bg-sky-100"] { background-color: rgba(14, 165, 233, .18) !important; }
html[data-theme="dark"] [class~="bg-indigo-100"] { background-color: rgba(99, 102, 241, .22) !important; }
html[data-theme="dark"] [class~="bg-amber-100"] { background-color: rgba(245, 158, 11, .18) !important; }

/* Teks */
html[data-theme="dark"] [class~="text-stone-900"],
html[data-theme="dark"] [class~="text-stone-800"] { color: #f5f5f4 !important; }
html[data-theme="dark"] [class~="text-stone-700"] { color: #e7e5e4 !important; }
html[data-theme="dark"] [class~="text-stone-600"],
html[data-theme="dark"] [class~="text-stone-500"] { color: #a8a29e !important; }
html[data-theme="dark"] [class~="text-stone-400"] { color: #8f8a86 !important; }
html[data-theme="dark"] [class~="text-stone-300"] { color: #d6d3d1 !important; }

html[data-theme="dark"] [class~="text-emerald-900"] { color: #a7f3d0 !important; }
html[data-theme="dark"] [class~="text-emerald-800"] { color: #6ee7b7 !important; }
html[data-theme="dark"] [class~="text-emerald-700"] { color: #34d399 !important; }
html[data-theme="dark"] [class~="text-rose-700"] { color: #fda4af !important; }
html[data-theme="dark"] [class~="text-rose-600"] { color: #fb7185 !important; }
html[data-theme="dark"] [class~="text-amber-700"],
html[data-theme="dark"] [class~="text-amber-800"] { color: #fcd34d !important; }
html[data-theme="dark"] [class~="text-orange-700"] { color: #fdba74 !important; }
html[data-theme="dark"] [class~="text-sky-700"],
html[data-theme="dark"] [class~="text-sky-800"] { color: #7dd3fc !important; }
html[data-theme="dark"] [class~="text-indigo-700"],
html[data-theme="dark"] [class~="text-indigo-800"] { color: #a5b4fc !important; }
html[data-theme="dark"] [class~="text-blue-600"] { color: #93c5fd !important; }

/* Garis */
html[data-theme="dark"] [class~="border-stone-100"] { border-color: #262220 !important; }
html[data-theme="dark"] [class~="border-stone-200"],
html[data-theme="dark"] [class~="border-stone-200/40"],
html[data-theme="dark"] [class~="border-stone-200/50"],
html[data-theme="dark"] [class~="border-stone-200/60"],
html[data-theme="dark"] [class~="border-stone-200/70"] { border-color: #292524 !important; }
html[data-theme="dark"] [class~="border-stone-300"],
html[data-theme="dark"] [class~="border-stone-300/60"] { border-color: #3a3633 !important; }
html[data-theme="dark"] [class~="border-stone-400"] { border-color: #57534e !important; }
html[data-theme="dark"] [class~="border-stone-900/10"],
html[data-theme="dark"] [class~="border-stone-900/15"] { border-color: rgba(255, 255, 255, .1) !important; }
html[data-theme="dark"] [class~="border-slate-100"],
html[data-theme="dark"] [class~="border-slate-200"] { border-color: #292524 !important; }
html[data-theme="dark"] [class~="border-emerald-200"],
html[data-theme="dark"] [class~="border-emerald-300"] { border-color: rgba(47, 191, 143, .35) !important; }
html[data-theme="dark"] [class~="border-emerald-500/20"] { border-color: rgba(47, 191, 143, .3) !important; }
html[data-theme="dark"] [class~="border-rose-200"] { border-color: rgba(244, 63, 94, .35) !important; }
html[data-theme="dark"] [class~="border-rose-500/20"] { border-color: rgba(244, 63, 94, .3) !important; }
html[data-theme="dark"] [class~="border-white"] { border-color: #3a3633 !important; }
html[data-theme="dark"] [class~="border-white/10"],
html[data-theme="dark"] [class~="border-white/20"] { border-color: rgba(255, 255, 255, .16) !important; }
html[data-theme="dark"] [class~="border-white/40"],
html[data-theme="dark"] [class~="border-white/60"] { border-color: rgba(255, 255, 255, .35) !important; }

html[data-theme="dark"] [class~="divide-stone-200/50"] > :not([hidden]) ~ :not([hidden]),
html[data-theme="dark"] [class~="divide-stone-200/80"] > :not([hidden]) ~ :not([hidden]) { border-color: #292524 !important; }
html[data-theme="dark"] [class~="divide-x"] > :not([hidden]) ~ :not([hidden]),
html[data-theme="dark"] [class~="divide-y"] > :not([hidden]) ~ :not([hidden]) { border-color: #292524 !important; }

/* Hover pada permukaan terang */
html[data-theme="dark"] [class~="hover:bg-stone-100"]:hover,
html[data-theme="dark"] [class~="hover:bg-stone-50"]:hover { background-color: #292524 !important; }
html[data-theme="dark"] [class~="hover:bg-stone-800"]:hover,
html[data-theme="dark"] [class~="hover:bg-black"]:hover { background-color: #3a3633 !important; }
html[data-theme="dark"] [class~="hover:bg-rose-50"]:hover { background-color: rgba(244, 63, 94, .16) !important; }
html[data-theme="dark"] [class~="hover:bg-stone-900/5"]:hover { background-color: rgba(255, 255, 255, .06) !important; }
html[data-theme="dark"] [class~="hover:text-stone-700"]:hover { color: #f5f5f4 !important; }

/* Form */
html[data-theme="dark"] input[class]:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),
html[data-theme="dark"] select[class],
html[data-theme="dark"] textarea[class] {
    background-color: #171513 !important;
    color: #f5f5f4 !important;
    border-color: #3a3633 !important;
}
html[data-theme="dark"] input::placeholder,
html[data-theme="dark"] textarea::placeholder { color: #78716c !important; }
html[data-theme="dark"] select option { background-color: #171513 !important; color: #f5f5f4 !important; }

/* Komponen khusus halaman publik/landing */
html[data-theme="dark"] .btn-ink { background: #2fbf8f !important; color: #0c0a09 !important; }
html[data-theme="dark"] .btn-ink:hover { background: #46d3a4 !important; box-shadow: 0 12px 24px -12px rgba(47, 191, 143, .7) !important; }
html[data-theme="dark"] .btn-line { border-color: rgba(255, 255, 255, .18) !important; color: #e7e5e4 !important; }
html[data-theme="dark"] .btn-line:hover { background: #1c1917 !important; }
html[data-theme="dark"] .pill[aria-pressed="true"] { background: #2fbf8f !important; border-color: #2fbf8f !important; color: #0c0a09 !important; }
html[data-theme="dark"] .tab { background: #171513 !important; border-color: #292524 !important; }
html[data-theme="dark"] .tab:hover { border-color: #57534e !important; }
html[data-theme="dark"] .tab .d { color: #a8a29e !important; }
html[data-theme="dark"] .tab[aria-selected="true"] { background: #24211e !important; border-color: #2fbf8f !important; color: #f5f5f4 !important; }
html[data-theme="dark"] .tab[aria-selected="true"] .n { background: #2fbf8f !important; color: #0c0a09 !important; }
html[data-theme="dark"] .tab[aria-selected="true"] .d { color: #d6d3d1 !important; }
html[data-theme="dark"] .seg { background: #292524 !important; }
html[data-theme="dark"] .seg[data-s="done"] { background: #a8a29e !important; }
html[data-theme="dark"] .dot { background: #1c1917 !important; border-color: #78716c !important; }
html[data-theme="dark"] #tl li[data-s="done"] .dot { background: #a8a29e !important; border-color: #a8a29e !important; }
html[data-theme="dark"] .note { color: #a8a29e !important; }
html[data-theme="dark"] #tl li[data-s="active"] .note:not(:empty) { background: rgba(255, 255, 255, .06) !important; }
html[data-theme="dark"] .chip.c0 { background: #292524 !important; color: #d6d3d1 !important; }
html[data-theme="dark"] .chip.c1 { background: rgba(14, 165, 233, .18) !important; color: #7dd3fc !important; }
html[data-theme="dark"] .chip.c2 { background: rgba(99, 102, 241, .22) !important; color: #c7d2fe !important; }
html[data-theme="dark"] .chip.c3 { background: rgba(16, 185, 129, .2) !important; color: #6ee7b7 !important; }
html[data-theme="dark"] #tl li[data-s="todo"] .lbl,
html[data-theme="dark"] #tl li[data-s="todo"] .meta { color: #78716c !important; }

/* Halaman autentikasi & lightbox */
html[data-theme="dark"] .auth-overlay { background: #0f0d0c !important; }
html[data-theme="dark"] #photo-lightbox [class~="bg-white/10"] { background-color: rgba(255, 255, 255, .14) !important; }
html[data-theme="dark"] #photo-lightbox [class~="bg-[#1c1917]"] { background-color: #292524 !important; color: #f5f5f4 !important; }

/* ============================================================
   MODE BACA
   Fokus pada kenyamanan membaca teks: jarak baris lega, lebar
   baca terbatas, kontras lembut, dan animasi yang tenang.
   Form, tabel, navigasi, dan chart tidak diubah strukturnya.
   ============================================================ */
html[data-reading="on"] body { font-size: 17px; }
html[data-reading="on"] main p,
html[data-reading="on"] main li,
html[data-reading="on"] main dd,
html[data-reading="on"] main blockquote {
    line-height: 1.9 !important;
    letter-spacing: .002em;
}
html[data-reading="on"] main p { max-width: 72ch; }
html[data-reading="on"] main h1,
html[data-reading="on"] main h2,
html[data-reading="on"] main h3 { line-height: 1.18 !important; }
html[data-reading="on"][data-theme="dark"] main .text-stone-900,
html[data-reading="on"][data-theme="dark"] main .text-stone-800 { color: #e7e5e4 !important; }
html[data-reading="on"][data-theme="dark"] main .text-stone-700,
html[data-reading="on"][data-theme="dark"] main .text-stone-600 { color: #c9c5c1 !important; }
html[data-reading="on"] .rise { animation: none !important; opacity: 1 !important; }
/* Sederhanakan elemen dekoratif murni agar fokus tetap pada teks. */
html[data-reading="on"] [class~="blur-3xl"] { display: none !important; }

/* ============================================================
   MODE BACA — PALET HANGAT (warm paper)
   Hanya aktif saat Mode Baca menyala dan Dark Mode mati. Dengan
   begitu preferensi gelap tetap menang saat keduanya menyala.
   Palet: latar #FBF7F0, permukaan #F4ECE0, border #E3D5C1,
   teks utama #2B241D, teks sekunder #63584B.
   ============================================================ */
html[data-reading="on"][data-theme="light"] body {
    background-color: #FBF7F0 !important;
    color: #2B241D !important;
}

/* Kerangka layout */
html[data-reading="on"][data-theme="light"] .site-header {
    background: rgba(251, 247, 240, .95) !important;
    border-color: #E3D5C1 !important;
}
html[data-reading="on"][data-theme="light"] .site-sidebar {
    background: #F7F0E4 !important;
    border-color: #E3D5C1 !important;
    box-shadow: 0 16px 36px -28px rgba(43, 36, 29, .35) !important;
}
html[data-reading="on"][data-theme="light"] .glass-panel {
    background: #F4ECE0 !important;
    border-color: #E3D5C1 !important;
    box-shadow: 0 1px 0 rgba(255, 255, 255, .65) inset, 0 18px 40px -32px rgba(43, 36, 29, .28) !important;
}
html[data-reading="on"][data-theme="light"] .pill {
    background: #FFFDF9 !important;
    border-color: #E3D5C1 !important;
    color: #2B241D !important;
    box-shadow: none !important;
}
html[data-reading="on"][data-theme="light"] .rail-btn { color: #63584B !important; }
html[data-reading="on"][data-theme="light"] .rail-btn:hover { background: #EADFCF !important; }
html[data-reading="on"][data-theme="light"] .rail-btn.on {
    background: #2B241D !important;
    border-color: #2B241D !important;
    color: #FBF7F0 !important;
    box-shadow: 0 8px 18px -14px rgba(43, 36, 29, .6) !important;
}
html[data-reading="on"][data-theme="light"] .rail-btn.on:hover { background: #3B3228 !important; }
html[data-reading="on"][data-theme="light"] .sidebar-divider { background: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] .sidebar-brand { color: #8A7A66 !important; }

/* Permukaan terang -> kertas hangat */
html[data-reading="on"][data-theme="light"] [class~="bg-white"],
html[data-reading="on"][data-theme="light"] [class~="bg-white/90"] { background-color: #F4ECE0 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-white/75"] { background-color: rgba(244, 236, 224, .96) !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-white/70"] { background-color: rgba(244, 236, 224, .92) !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-white/60"] { background-color: rgba(244, 236, 224, .88) !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-stone-50"] { background-color: #F8F2E8 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-stone-100"],
html[data-reading="on"][data-theme="light"] [class~="bg-stone-100/60"] { background-color: #EFE4D4 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-stone-200"] { background-color: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-[#f5f5f4]"] { background-color: #F4ECE0 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-black/5"] { background-color: rgba(43, 36, 29, .06) !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-stone-400/10"] { background-color: rgba(99, 88, 75, .1) !important; }

/* Tombol/aksen gelap tetap gelap, tetapi bernuansa cokelat hangat */
html[data-reading="on"][data-theme="light"] [class~="bg-[#1c1917]"] {
    background-color: #2B241D !important;
    color: #FBF7F0 !important;
}
html[data-reading="on"][data-theme="light"] [class~="bg-[#2fbf8f]"] { background-color: #2fbf8f !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-[#2fbf8f]/10"] { background-color: rgba(47, 191, 143, .14) !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-white"][class~="text-[#1c1917]"] {
    background-color: #FFFDF9 !important;
    color: #2B241D !important;
}

/* Tint status yang tetap lembut di atas kertas hangat */
html[data-reading="on"][data-theme="light"] [class~="bg-emerald-50"],
html[data-reading="on"][data-theme="light"] [class~="bg-emerald-50/70"],
html[data-reading="on"][data-theme="light"] [class~="bg-emerald-100"] { background-color: #E4EEDF !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-rose-50"],
html[data-reading="on"][data-theme="light"] [class~="bg-rose-50/60"],
html[data-reading="on"][data-theme="light"] [class~="bg-rose-100"] { background-color: #F6E3DD !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-sky-100"] { background-color: #E3EDF1 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-indigo-100"] { background-color: #E6E6F2 !important; }
html[data-reading="on"][data-theme="light"] [class~="bg-amber-100"] { background-color: #F5E9CE !important; }

/* Teks */
html[data-reading="on"][data-theme="light"] [class~="text-stone-900"],
html[data-reading="on"][data-theme="light"] [class~="text-stone-800"] { color: #2B241D !important; }
html[data-reading="on"][data-theme="light"] [class~="text-stone-700"] { color: #443A30 !important; }
html[data-reading="on"][data-theme="light"] [class~="text-stone-600"] { color: #63584B !important; }
html[data-reading="on"][data-theme="light"] [class~="text-stone-500"] { color: #7A6C5B !important; }
html[data-reading="on"][data-theme="light"] [class~="text-stone-400"] { color: #8A7A66 !important; }
html[data-reading="on"][data-theme="light"] [class~="text-stone-300"] { color: #A89A86 !important; }

html[data-reading="on"][data-theme="light"] [class~="text-emerald-900"] { color: #1F3D2E !important; }
html[data-reading="on"][data-theme="light"] [class~="text-emerald-800"] { color: #245C43 !important; }
html[data-reading="on"][data-theme="light"] [class~="text-emerald-700"] { color: #2F6B4F !important; }
html[data-reading="on"][data-theme="light"] [class~="text-rose-700"] { color: #8A3B2E !important; }
html[data-reading="on"][data-theme="light"] [class~="text-rose-600"] { color: #9E4A3B !important; }
html[data-reading="on"][data-theme="light"] [class~="text-amber-700"],
html[data-reading="on"][data-theme="light"] [class~="text-amber-800"] { color: #7A5A16 !important; }
html[data-reading="on"][data-theme="light"] [class~="text-orange-700"] { color: #8A4B1F !important; }
html[data-reading="on"][data-theme="light"] [class~="text-sky-700"],
html[data-reading="on"][data-theme="light"] [class~="text-sky-800"] { color: #2C566B !important; }
html[data-reading="on"][data-theme="light"] [class~="text-indigo-700"],
html[data-reading="on"][data-theme="light"] [class~="text-indigo-800"] { color: #46427A !important; }
html[data-reading="on"][data-theme="light"] [class~="text-blue-600"] { color: #2C566B !important; }

/* Garis */
html[data-reading="on"][data-theme="light"] [class~="border-stone-100"] { border-color: #EDE2D2 !important; }
html[data-reading="on"][data-theme="light"] [class~="border-stone-200"],
html[data-reading="on"][data-theme="light"] [class~="border-stone-200/40"],
html[data-reading="on"][data-theme="light"] [class~="border-stone-200/50"],
html[data-reading="on"][data-theme="light"] [class~="border-stone-200/60"],
html[data-reading="on"][data-theme="light"] [class~="border-stone-200/70"] { border-color: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] [class~="border-stone-300"],
html[data-reading="on"][data-theme="light"] [class~="border-stone-300/60"] { border-color: #D8C7B0 !important; }
html[data-reading="on"][data-theme="light"] [class~="border-stone-400"] { border-color: #C9B69E !important; }
html[data-reading="on"][data-theme="light"] [class~="border-stone-900/10"],
html[data-reading="on"][data-theme="light"] [class~="border-stone-900/15"] { border-color: rgba(43, 36, 29, .12) !important; }
html[data-reading="on"][data-theme="light"] [class~="border-slate-100"],
html[data-reading="on"][data-theme="light"] [class~="border-slate-200"] { border-color: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] [class~="border-emerald-200"],
html[data-reading="on"][data-theme="light"] [class~="border-emerald-300"] { border-color: rgba(47, 107, 79, .35) !important; }
html[data-reading="on"][data-theme="light"] [class~="border-emerald-500/20"] { border-color: rgba(47, 107, 79, .28) !important; }
html[data-reading="on"][data-theme="light"] [class~="border-rose-200"] { border-color: rgba(138, 59, 46, .3) !important; }
html[data-reading="on"][data-theme="light"] [class~="border-rose-500/20"] { border-color: rgba(138, 59, 46, .26) !important; }
html[data-reading="on"][data-theme="light"] [class~="border-white"] { border-color: #E3D5C1 !important; }

html[data-reading="on"][data-theme="light"] [class~="divide-stone-200/50"] > :not([hidden]) ~ :not([hidden]),
html[data-reading="on"][data-theme="light"] [class~="divide-stone-200/80"] > :not([hidden]) ~ :not([hidden]) { border-color: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] [class~="divide-x"] > :not([hidden]) ~ :not([hidden]),
html[data-reading="on"][data-theme="light"] [class~="divide-y"] > :not([hidden]) ~ :not([hidden]) { border-color: #E3D5C1 !important; }

/* Hover */
html[data-reading="on"][data-theme="light"] [class~="hover:bg-stone-100"]:hover,
html[data-reading="on"][data-theme="light"] [class~="hover:bg-stone-50"]:hover { background-color: #EADFCF !important; }
html[data-reading="on"][data-theme="light"] [class~="hover:bg-stone-800"]:hover,
html[data-reading="on"][data-theme="light"] [class~="hover:bg-black"]:hover { background-color: #3B3228 !important; }
html[data-reading="on"][data-theme="light"] [class~="hover:bg-rose-50"]:hover { background-color: #F3DDD7 !important; }
html[data-reading="on"][data-theme="light"] [class~="hover:bg-stone-900/5"]:hover { background-color: rgba(43, 36, 29, .06) !important; }
html[data-reading="on"][data-theme="light"] [class~="hover:text-stone-700"]:hover { color: #2B241D !important; }

/* Form */
html[data-reading="on"][data-theme="light"] input[class]:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),
html[data-reading="on"][data-theme="light"] select[class],
html[data-reading="on"][data-theme="light"] textarea[class] {
    background-color: #FFFDF9 !important;
    color: #2B241D !important;
    border-color: #D8C7B0 !important;
}
html[data-reading="on"][data-theme="light"] input::placeholder,
html[data-reading="on"][data-theme="light"] textarea::placeholder { color: #9A8A76 !important; }
html[data-reading="on"][data-theme="light"] select option { background-color: #FFFDF9 !important; color: #2B241D !important; }

/* Komponen halaman publik/landing */
html[data-reading="on"][data-theme="light"] .btn-ink { background: #2B241D !important; color: #FBF7F0 !important; }
html[data-reading="on"][data-theme="light"] .btn-ink:hover { background: #3B3228 !important; box-shadow: 0 12px 24px -14px rgba(43, 36, 29, .5) !important; }
html[data-reading="on"][data-theme="light"] .btn-line { border-color: #D8C7B0 !important; color: #443A30 !important; }
html[data-reading="on"][data-theme="light"] .btn-line:hover { background: #EFE4D4 !important; }
html[data-reading="on"][data-theme="light"] .pill[aria-pressed="true"] { background: #2B241D !important; border-color: #2B241D !important; color: #FBF7F0 !important; }
html[data-reading="on"][data-theme="light"] .tab { background: #F4ECE0 !important; border-color: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] .tab:hover { border-color: #C9B69E !important; }
html[data-reading="on"][data-theme="light"] .tab .d { color: #63584B !important; }
html[data-reading="on"][data-theme="light"] .tab[aria-selected="true"] { background: #FFFDF9 !important; border-color: #B08968 !important; color: #2B241D !important; }
html[data-reading="on"][data-theme="light"] .tab[aria-selected="true"] .n { background: #2B241D !important; color: #FBF7F0 !important; }
html[data-reading="on"][data-theme="light"] .tab[aria-selected="true"] .d { color: #63584B !important; }
html[data-reading="on"][data-theme="light"] .seg { background: #E3D5C1 !important; }
html[data-reading="on"][data-theme="light"] .seg[data-s="done"] { background: #8A7A66 !important; }
html[data-reading="on"][data-theme="light"] .dot { background: #F4ECE0 !important; border-color: #B6A48E !important; }
html[data-reading="on"][data-theme="light"] #tl li[data-s="done"] .dot { background: #8A7A66 !important; border-color: #8A7A66 !important; }
html[data-reading="on"][data-theme="light"] .note { color: #63584B !important; }
html[data-reading="on"][data-theme="light"] #tl li[data-s="active"] .note:not(:empty) { background: #FFFDF9 !important; }
html[data-reading="on"][data-theme="light"] .chip.c0 { background: #EFE4D4 !important; color: #443A30 !important; }
html[data-reading="on"][data-theme="light"] .chip.c1 { background: #E3EDF1 !important; color: #2C566B !important; }
html[data-reading="on"][data-theme="light"] .chip.c2 { background: #E6E6F2 !important; color: #46427A !important; }
html[data-reading="on"][data-theme="light"] .chip.c3 { background: #E4EEDF !important; color: #2F5D45 !important; }
html[data-reading="on"][data-theme="light"] #tl li[data-s="todo"] .lbl,
html[data-reading="on"][data-theme="light"] #tl li[data-s="todo"] .meta { color: #8A7A66 !important; }

/* Halaman autentikasi: panel dekoratif tetap gelap, tetapi hangat */
html[data-reading="on"][data-theme="light"] .auth-overlay { background: #2B241D !important; }

/* Lightbox foto tetap gelap agar foto dan kontrolnya tidak tenggelam. */
html[data-reading="on"][data-theme="light"] #photo-lightbox [class~="bg-white/10"] { background-color: rgba(255, 255, 255, .14) !important; }
html[data-reading="on"][data-theme="light"] #photo-lightbox [class~="bg-[#1c1917]"] { background-color: #292524 !important; color: #f5f5f4 !important; }

/* Sakelar pengaturan tampilan (hanya dirender di profil.php). */
.sn-switch {
    display: inline-flex;
    align-items: center;
    gap: .6rem;
    padding: .35rem .7rem .35rem .4rem;
    border: 1px solid #d6d3d1;
    border-radius: 9999px;
    background: #fff;
    color: #44403c;
    font-size: .7rem;
    font-weight: 700;
    transition: background .2s, border-color .2s, color .2s;
}
.sn-switch-track {
    position: relative;
    display: inline-block;
    width: 2.5rem;
    height: 1.4rem;
    border-radius: 9999px;
    background: #d6d3d1;
    transition: background .2s;
}
.sn-switch-knob {
    position: absolute;
    top: .2rem;
    left: .2rem;
    width: 1rem;
    height: 1rem;
    border-radius: 9999px;
    background: #fff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
    transition: transform .2s;
}
.sn-switch[aria-checked="true"] {
    border-color: #2fbf8f;
    background: rgba(47, 191, 143, .12);
    color: #065f46;
}
.sn-switch[aria-checked="true"] .sn-switch-track { background: #2fbf8f; }
.sn-switch[aria-checked="true"] .sn-switch-knob { transform: translateX(1.1rem); }
html[data-theme="dark"] .sn-switch {
    border-color: #3a3633;
    background: #1c1917;
    color: #d6d3d1;
}
html[data-theme="dark"] .sn-switch[aria-checked="true"] {
    border-color: #2fbf8f;
    background: rgba(47, 191, 143, .18);
    color: #a7f3d0;
}
html[data-reading="on"][data-theme="light"] .sn-switch {
    border-color: #D8C7B0;
    background: #FFFDF9;
    color: #63584B;
}
html[data-reading="on"][data-theme="light"] .sn-switch[aria-checked="true"] {
    border-color: #8A6F4D;
    background: rgba(138, 111, 77, .14);
    color: #5C4630;
}
html[data-reading="on"][data-theme="light"] .sn-switch[aria-checked="true"] .sn-switch-track { background: #8A6F4D; }
</style>
