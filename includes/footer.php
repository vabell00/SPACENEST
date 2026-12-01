</main>
    </div>
</div>

<footer class="py-6 text-center text-xs text-stone-500">
    &copy; <?= date('Y') ?> SPACENEST — Tim PPL FTST UNISMA 45 Bekasi. All rights reserved.
</footer>

<style>
/* Komponen unggah foto: satu gaya untuk profil dan laporan. */
.sn-dropzone .sn-drop-inner { transition: border-color .15s, background-color .15s, transform .15s, box-shadow .15s; }
.sn-dropzone.is-dragging .sn-drop-inner {
    border-color: #10b981;
    background: rgba(236, 253, 245, .9);
    box-shadow: 0 10px 24px -16px rgba(16, 185, 129, .8);
    transform: translateY(-1px);
}
.sn-dropzone.has-file .sn-drop-inner { border-color: #2fbf8f; background: rgba(236, 253, 245, .55); }
.sn-dropzone:focus-within .sn-drop-inner { border-color: #10b981; }
</style>

<script>
// Drag & drop unggah foto: klik tetap memakai input file, seret-lepas mengisi input yang sama.
(function () {
    var zones = Array.from(document.querySelectorAll('[data-upload-dropzone]'));
    if (!zones.length) return;

    function formatBytes(bytes) {
        if (!bytes && bytes !== 0) return '';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    zones.forEach(function (zone) {
        var input = zone.querySelector('input[type="file"]');
        var nameEl = zone.querySelector('[data-upload-name]');
        var preview = zone.querySelector('[data-upload-preview]');
        if (!input) return;

        var objectUrl = null;
        var dragDepth = 0;

        function showFile(file) {
            if (!file) return;
            zone.classList.add('has-file');
            if (nameEl) nameEl.textContent = file.name + ' · ' + formatBytes(file.size);
            if (!preview) return;

            if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
            if (file.type && file.type.indexOf('image/') === 0) {
                objectUrl = URL.createObjectURL(file);
                preview.src = objectUrl;
                preview.classList.remove('hidden');
            } else {
                preview.removeAttribute('src');
                preview.classList.add('hidden');
            }
        }

        function assignFiles(files) {
            if (!files || !files.length) return;
            try {
                input.files = files;
            } catch (e) {
                try {
                    var transfer = new DataTransfer();
                    Array.from(files).forEach(function (file) { transfer.items.add(file); });
                    input.files = transfer.files;
                } catch (ignored) {
                    // Browser lama: pratinjau tetap tampil, file bisa dipilih ulang via klik.
                }
            }
            showFile(files[0]);
        }

        ['dragenter', 'dragover'].forEach(function (type) {
            zone.addEventListener(type, function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
                if (type === 'dragenter') dragDepth += 1;
                zone.classList.add('is-dragging');
            });
        });

        zone.addEventListener('dragleave', function (event) {
            event.preventDefault();
            dragDepth = Math.max(0, dragDepth - 1);
            if (dragDepth === 0) zone.classList.remove('is-dragging');
        });

        zone.addEventListener('drop', function (event) {
            event.preventDefault();
            event.stopPropagation();
            dragDepth = 0;
            zone.classList.remove('is-dragging');
            if (event.dataTransfer) assignFiles(event.dataTransfer.files);
        });

        input.addEventListener('change', function () {
            showFile(input.files && input.files[0]);
        });

        var trigger = zone.querySelector('.sn-drop-inner');
        if (trigger) {
            trigger.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    input.click();
                }
            });
        }
    });
})();

// Keep the sidebar highlight in sync, including child pages.
(function () {
    var links = Array.from(document.querySelectorAll('.site-sidebar a'));
    if (!links.length) return;

    var parentPage = {
        'laporan_detail.php': 'laporan_daftar.php',
        'admin_invite_generate.php': 'admin_dashboard.php',
        'admin_register.php': 'admin_dashboard.php'
    };

    function updateActiveLink() {
        var current = new URL(window.location.href);
        var currentPage = current.pathname.split('/').pop();
        var activePage = parentPage[currentPage] || currentPage;
        var active = links.find(function (link) {
            var target = new URL(link.href, current);
            return target.pathname.split('/').pop() === activePage;
        });

        links.forEach(function (link) {
            var isActive = link === active;
            link.classList.toggle('on', isActive);
            if (isActive) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    }

    updateActiveLink();
    window.addEventListener('hashchange', updateActiveLink);
})();

// Pencarian suara (hanya tampil bila browser mendukung)
(function () {
    var mic = document.getElementById('mic'), q = document.getElementById('q');
    var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!mic) return;
    if (!SR) { mic.remove(); return; }
    mic.addEventListener('click', function () {
        var r = new SR(); r.lang = 'id-ID';
        r.onresult = function (e) { q.value = e.results[0][0].transcript; q.dispatchEvent(new Event('input')); };
        r.start();
    });
})();
</script>
</body>
</html>