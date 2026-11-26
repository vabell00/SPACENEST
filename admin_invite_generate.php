<?php
require_once __DIR__ . '/config/database.php';
session_start();

// Gerbang akses: wajib sudah login dan memiliki role 'admin'
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

// Siapkan CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$generatedToken = '';
$generatedExp = '';
$registrationLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Permintaan tidak valid (CSRF token tidak cocok).';
    } else {
        try {
            $rawToken  = bin2hex(random_bytes(32)); // 64 karakter hex acak
            $tokenHash = hash('sha256', $rawToken); // Simpan hash-nya di DB
            $expiresAt = (new DateTime('+15 minutes'))->format('Y-m-d H:i:s');
            $adminId   = (int) $_SESSION['user_id'];

            $stmt = $pdo->prepare(
                'INSERT INTO admin_invites (token_hash, created_by, expires_at) VALUES (?, ?, ?)'
            );

            if ($stmt->execute([$tokenHash, $adminId, $expiresAt])) {
                $generatedToken = $rawToken;
                $generatedExp   = $expiresAt;

                $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
                $scheme  = $isHttps ? 'https' : 'http';
                $host    = preg_replace('/[^A-Za-z0-9.\-\[\]:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
                if ($host === '') {
                    $host = 'localhost';
                }
                $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
                $dir = rtrim($dir, '/');
                if ($dir === '.' || $dir === '' || $dir === '/') {
                    $dir = '';
                }
                $registrationLink = $scheme . '://' . $host . ($dir !== '' ? $dir . '/' : '')
                    . 'admin_register.php?invite=' . rawurlencode($generatedToken);

                // Regenerasi CSRF token setelah submit berhasil
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $error = 'Gagal membuat kode undangan baru.';
            }
        } catch (Throwable $e) {
            error_log('SPACENEST invite generate error: ' . $e->getCode());
            $error = 'Terjadi kesalahan sistem saat membuat kode undangan.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="mx-auto w-full max-w-[1280px] space-y-6">
<div class="max-w-lg mx-auto p-6 rounded-2xl border border-stone-200 bg-white shadow-sm">
    <h1 class="text-xl font-bold text-stone-800 mb-1">Buat Kode Undangan Admin</h1>
    <p class="text-xs text-stone-500 mb-5">
        Kode bersifat sekali pakai dan otomatis kedaluwarsa setelah 15 menit.
    </p>

    <?php if ($error !== ''): ?>
        <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($generatedToken !== ''): ?>
        <?php $escapedLink = htmlspecialchars($registrationLink, ENT_QUOTES, 'UTF-8'); ?>
        <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
            <p class="text-xs font-semibold mb-1">Kode Undangan Berhasil Dibuat (Salin Sekarang):</p>
            <code class="block p-2.5 rounded-lg bg-white border border-emerald-300 text-xs break-all select-all">
                <?= htmlspecialchars($generatedToken, ENT_QUOTES, 'UTF-8') ?>
            </code>

            <p class="text-xs font-semibold mt-4 mb-1">Link pendaftaran khusus:</p>
            <div class="flex flex-col sm:flex-row gap-2">
                <input id="register-link" type="text" readonly value="<?= $escapedLink ?>"
                       class="min-w-0 flex-1 px-3 py-2.5 rounded-lg bg-white border border-emerald-300 text-xs text-emerald-900 font-mono select-all focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <button type="button" id="copy-register-link"
                        class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">
                    <i class="fa-solid fa-copy"></i><span>Salin Link</span>
                </button>
            </div>

            <p class="text-[11px] text-emerald-700 mt-2">
                Berlaku sampai: <strong><?= htmlspecialchars($generatedExp, ENT_QUOTES, 'UTF-8') ?></strong>. Link dan kode hanya bisa dipakai sekali dan tidak ditampilkan ulang setelah halaman di-refresh.
            </p>
        </div>
        <script>
            (function () {
                var button = document.getElementById('copy-register-link');
                var field = document.getElementById('register-link');
                if (!button || !field) { return; }

                button.addEventListener('click', function () {
                    var label = button.querySelector('span');
                    var original = label ? label.textContent : '';

                    field.select();
                    if (field.setSelectionRange) { field.setSelectionRange(0, field.value.length); }

                    var done = function () {
                        if (label) { label.textContent = 'Tersalin'; }
                        window.setTimeout(function () {
                            if (label) { label.textContent = original; }
                        }, 1600);
                    };
                    var fallback = function () {
                        try { document.execCommand('copy'); done(); }
                        catch (e) { if (label) { label.textContent = 'Salin manual'; } }
                    };

                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(field.value).then(done).catch(fallback);
                    } else {
                        fallback();
                    }
                });
            })();
        </script>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <button type="submit"
            class="w-full py-2.5 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition">
            Generate Kode Undangan Baru
        </button>
    </form>

    <div class="mt-5 pt-4 border-t border-stone-100 flex justify-between items-center text-xs text-stone-500">
        <a href="admin_dashboard.php" class="text-amber-700 font-semibold hover:underline">&larr; Kembali ke Panel Admin</a>
        <a href="admin_register.php" class="hover:underline">Buka Form Daftar Admin &rarr;</a>
    </div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>