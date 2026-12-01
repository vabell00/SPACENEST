<?php
session_start();
require_once __DIR__ . '/includes/auth.php';

// Token mentah hanya dipakai untuk pencocokan hash; tidak pernah dicatat di log.
$invitePrefill = '';
if (isset($_GET['invite']) && is_string($_GET['invite'])) {
    $invitePrefill = trim($_GET['invite']);
} elseif (isset($_POST['invite_code']) && is_string($_POST['invite_code'])) {
    $invitePrefill = trim($_POST['invite_code']);
}

$isAdminSession = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin';

if (!$isAdminSession && $invitePrefill === '') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config/database.php';

if (!$isAdminSession) {
    try {
        $accessHash = hash('sha256', trim($invitePrefill));
        $accessStmt = $pdo->prepare(
            'SELECT id FROM admin_invites
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()'
        );
        $accessStmt->execute([$accessHash]);
        if (!$accessStmt->fetchColumn()) {
            http_response_code(403);
            exit;
        }
    } catch (Throwable $e) {
        http_response_code(403);
        exit;
    }

    $_SESSION['admin_invite_access'] = true;
}

$error = '';
$success = '';
$nameValue = '';
$emailValue = '';

// CSRF wajib untuk form registrasi admin, termasuk akses via kode undangan.
$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !spacenest_csrf_verify($csrfToken)) {
    $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $name       = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $email      = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password   = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; // Sengaja tidak di-trim
    $inviteCode = is_string($_POST['invite_code'] ?? null) ? trim($_POST['invite_code']) : '';
    $role       = 'admin'; // Diatur otomatis sebagai admin FTST
    $prodi      = null;    // Admin fakultas tidak terikat prodi spesifik

    $nameValue  = $name;
    $emailValue = $email;

    $passwordLength = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);

    if ($name === '' || $email === '' || $inviteCode === '') {
        $error = 'Semua kolom wajib diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif ($passwordLength < 8) {
        $error = 'Kata sandi wajib diisi dan minimal 8 karakter!';
    } else {
        $tokenHash = hash('sha256', trim($inviteCode));

        try {
            $pdo->beginTransaction();

            $emailStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? FOR UPDATE');
            $emailStmt->execute([$email]);

            if ($emailStmt->fetchColumn()) {
                $pdo->rollBack();
                $error = 'Email sudah terdaftar! Silakan gunakan email lain.';
            } else {
                $inviteStmt = $pdo->prepare(
                    'SELECT id FROM admin_invites
                     WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                     FOR UPDATE'
                );
                $inviteStmt->execute([$tokenHash]);
                $inviteId = $inviteStmt->fetchColumn();

                if (!$inviteId) {
                    $pdo->rollBack();
                    $error = 'Kode undangan tidak valid, sudah terpakai, atau sudah kedaluwarsa.';
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, prodi) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$name, $email, $hashedPassword, $role, $prodi]);

                    $usedStmt = $pdo->prepare('UPDATE admin_invites SET used_at = NOW() WHERE id = ?');
                    $usedStmt->execute([$inviteId]);

                    $pdo->commit();
                    unset($_SESSION['admin_invite_access']);
                    $success = 'Pendaftaran Admin FTST berhasil! Silakan masuk.';
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SPACENEST admin registration database error: ' . $e->getCode());
            $error = 'Terjadi kesalahan saat mendaftar akun admin. Silakan coba lagi.';
        }
    }
}

// Kode mentah tidak ditampilkan ulang setelah submit, hanya di-prefill saat halaman dibuka via GET.
$inviteValue = ($_SERVER['REQUEST_METHOD'] === 'POST') ? '' : $invitePrefill;

include __DIR__ . '/includes/header.php';
?>

<div class="mx-auto w-full max-w-[1280px] space-y-6">
<div class="max-w-md mx-auto">
    <div class="glass-panel p-8 rounded-3xl shadow-xl border border-white/60">
        <div class="flex items-center gap-2 mb-2">
            <span class="px-3 py-1 bg-amber-600 text-white text-[10px] font-bold rounded-full uppercase tracking-wider">Registrasi Khusus</span>
            <span class="text-xs text-stone-500 font-semibold">Pihak Fakultas / Admin</span>
        </div>
        <h1 class="text-2xl font-bold text-stone-900 mb-1">Daftar Akun Admin FTST</h1>
        <p class="text-xs text-stone-500 mb-6">Buat akun pengelola untuk verifikasi dan pemantauan fasilitas. Kode undangan berlaku sekali pakai.</p>

        <?php if ($error): ?>
            <div class="p-3 mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2" role="alert">
                <i class="fa-solid fa-circle-exclamation text-sm shrink-0"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="p-3 mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2" role="status">
                <i class="fa-solid fa-circle-check text-sm shrink-0"></i>
                <span><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    <a href="login.php" class="underline font-bold ml-1 text-emerald-800">Masuk sekarang</a>
                </span>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <?= spacenest_csrf_input() ?>
            <div>
                <label for="admin-name" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Nama Lengkap & Gelar *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-user text-xs"></i></span>
                    <input id="admin-name" type="text" name="name" required autocomplete="name" value="<?= htmlspecialchars($nameValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="Dr. Ir. Admin Fakultas, M.T." class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                </div>
            </div>

            <div>
                <label for="admin-email" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Email Resmi Fakultas *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-envelope text-xs"></i></span>
                    <input id="admin-email" type="email" name="email" required autocomplete="email" value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="admin.ftst@unisma.ac.id" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                </div>
            </div>

            <div>
                <label for="admin-invite" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Kode Undangan Admin *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-key text-xs"></i></span>
                    <input id="admin-invite" type="text" name="invite_code" required autocomplete="off" spellcheck="false" value="<?= htmlspecialchars($inviteValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tempel kode undangan dari admin" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium font-mono tracking-wide text-stone-800 placeholder:font-sans placeholder:tracking-normal placeholder:text-stone-400 transition">
                </div>
                <p class="mt-1 text-[11px] text-stone-500">Kode diberikan oleh admin dan hanya dapat digunakan sekali.</p>
            </div>

            <div>
                <label for="admin-password" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Kata Sandi * <span class="font-medium normal-case tracking-normal text-stone-500">(minimal 8 karakter)</span></label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-lock text-xs"></i></span>
                    <input id="admin-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition shadow-lg hover:shadow-amber-900/20 flex items-center justify-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-500">
                <span>Daftar Sebagai Admin FTST</span><i class="fa-solid fa-arrow-right text-[10px]"></i>
            </button>
        </form>

        <?php if ($isAdminSession): ?>
            <div class="mt-6 pt-4 border-t border-stone-100 flex flex-wrap gap-x-4 gap-y-2 justify-between items-center text-xs text-stone-500">
                <a href="admin_invite_generate.php" class="hover:underline hover:text-amber-700">&larr; Kembali ke Kode Undangan</a>
                <a href="admin_dashboard.php" class="text-amber-700 font-semibold hover:underline">Panel Admin &rarr;</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
