<?php
session_start();
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$step = 'verify';
$npmValue = '';
$prodiValue = '';
$userTypeValue = 'mahasiswa';

// Sesi reset hanya berlaku 10 menit dan tidak pernah menyimpan token di URL.
$reset = $_SESSION['password_reset'] ?? null;
if (!is_array($reset) || empty($reset['user_id']) || empty($reset['expires_at']) || (int) $reset['expires_at'] < time()) {
    unset($_SESSION['password_reset']);
    $reset = null;
}

if (isset($_GET['cancel'])) {
    unset($_SESSION['password_reset']);
    header('Location: lupa_password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!spacenest_csrf_verify($csrfToken)) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        try {
            require_once __DIR__ . '/config/database.php';
            spacenest_ensure_auth_schema($pdo);

            if ($action === 'verify') {
                $npm = trim((string) ($_POST['npm'] ?? ''));
                $userType = spacenest_normalize_user_type((string) ($_POST['user_type'] ?? 'mahasiswa'));
                $prodi = trim((string) ($_POST['prodi'] ?? ''));
                $accessCode = (string) ($_POST['access_code'] ?? '');
                $npmValue = $npm;
                $prodiValue = $prodi;
                $userTypeValue = $userType;

                $identityLabel = spacenest_identity_short_label($userType);
                $rateIdentifier = $userType . '|' . ($npm !== '' ? $npm : 'unknown');
                $rate = spacenest_auth_rate_status($pdo, 'password_reset', $rateIdentifier);

                if ($rate['blocked']) {
                    $error = spacenest_auth_cooldown_message((int) $rate['retry_after']);
                } elseif (!spacenest_user_type_is_valid($userType)
                    || !spacenest_identity_is_valid($userType, $npm)
                    || !spacenest_prodi_is_valid($prodi)
                    || !spacenest_access_code_matches($prodi, $accessCode, $userType)) {
                    spacenest_auth_record_failure($pdo, 'password_reset', $rateIdentifier);
                    $error = 'Data verifikasi tidak cocok. Periksa ' . $identityLabel . ', program studi, dan kode akses.';
                } else {
                    $stmt = $pdo->prepare(
                        "SELECT id FROM users
                         WHERE npm = ? AND prodi = ? AND user_type = ? AND role = 'pelapor'
                         LIMIT 1"
                    );
                    $stmt->execute([$npm, $prodi, $userType]);
                    $userId = $stmt->fetchColumn();

                    if (!$userId) {
                        // Pesan sama untuk identitas tidak terdaftar maupun prodi yang tidak cocok.
                        spacenest_auth_record_failure($pdo, 'password_reset', $rateIdentifier);
                        $error = 'Data verifikasi tidak cocok. Periksa ' . $identityLabel . ', program studi, dan kode akses.';
                    } else {
                        spacenest_auth_clear_failures($pdo, 'password_reset', $rateIdentifier);
                        session_regenerate_id(true);
                        $_SESSION['password_reset'] = [
                            'user_id'    => (int) $userId,
                            'npm'        => $npm,
                            'user_type'  => $userType,
                            'expires_at' => time() + SPACENEST_PASSWORD_RESET_TTL,
                        ];
                        $reset = $_SESSION['password_reset'];
                        spacenest_csrf_rotate();
                        $step = 'reset';
                        $success = 'Identitas terverifikasi. Silakan buat kata sandi baru.';
                    }
                }

                if ($error !== '') {
                    $after = spacenest_auth_rate_status($pdo, 'password_reset', $rateIdentifier);
                    if ($after['blocked']) {
                        $error .= ' ' . spacenest_auth_cooldown_message((int) $after['retry_after']);
                    }
                }
            } elseif ($action === 'reset') {
                if (!$reset) {
                    $error = 'Sesi reset tidak valid atau sudah kedaluwarsa. Ulangi verifikasi identitas.';
                } else {
                    $password = (string) ($_POST['password'] ?? '');
                    $confirm = (string) ($_POST['password_confirm'] ?? '');
                    $passwordError = spacenest_password_error($password, 'Kata sandi baru');

                    if ($passwordError !== '') {
                        $error = $passwordError;
                    } elseif ($password !== $confirm) {
                        $error = 'Konfirmasi kata sandi baru tidak sama.';
                    } else {
                        $stmt = $pdo->prepare(
                            "UPDATE users SET password = ? WHERE id = ? AND role = 'pelapor' AND user_type = ?"
                        );
                        $stmt->execute([
                            password_hash($password, PASSWORD_DEFAULT),
                            (int) $reset['user_id'],
                            (string) ($reset['user_type'] ?? 'mahasiswa'),
                        ]);

                        if ($stmt->rowCount() < 1) {
                            unset($_SESSION['password_reset']);
                            $reset = null;
                            $error = 'Sesi reset tidak valid. Ulangi verifikasi identitas.';
                        } else {
                            // Password sudah diganti lewat verifikasi identitas; bersihkan
                            // sisa kegagalan login agar pengguna bisa langsung masuk kembali.
                            spacenest_auth_clear_failures($pdo, 'login', (string) $reset['npm']);
                            unset($_SESSION['password_reset']);
                            $reset = null;
                            spacenest_csrf_rotate();
                            session_regenerate_id(true);
                            $step = 'done';
                            $success = 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.';
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            error_log('SPACENEST password reset database error: ' . $e->getMessage());
            $error = 'Layanan database sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.';
        }
    }
}

if ($step !== 'done') {
    if ($reset) {
        $step = 'reset';
        $npmValue = (string) ($reset['npm'] ?? $npmValue);
        $userTypeValue = (string) ($reset['user_type'] ?? $userTypeValue);
    } else {
        $step = 'verify';
    }
}

$escapedError = htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
$escapedSuccess = htmlspecialchars($success, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id" data-page="lupa_password.php">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/includes/theme.php'; ?>
    <title>Lupa Kata Sandi - SPACENEST FTST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 44 44' fill='none'%3E%3Ccircle cx='22' cy='22' r='22' fill='%231c1917'/%3E%3Cpath d='M9.5 22a12.5 12.5 0 0 0 25 0' stroke='white' stroke-width='3' stroke-linecap='round'/%3E%3Ccircle cx='22' cy='17.5' r='4.6' fill='%232fbf8f'/%3E%3C/svg%3E">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; color: #1c1917; background: #fafaf9; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-x-hidden">
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-[#2fbf8f]/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-stone-400/10 rounded-full blur-3xl pointer-events-none"></div>

    <main class="relative z-10 w-full max-w-lg rounded-3xl border border-stone-200 bg-white/90 p-6 shadow-[0_24px_70px_-28px_rgba(28,25,23,.3)] backdrop-blur-xl sm:p-8" aria-labelledby="reset-title">
        <a href="index.php" class="inline-flex items-center gap-3 mb-5 rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]" aria-label="SPACENEST">
            <svg class="h-10 w-10 shrink-0" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                <circle cx="22" cy="22" r="22" fill="#1c1917"/>
                <path d="M9.5 22a12.5 12.5 0 0 0 25 0" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                <path d="M15 22.5a7 7 0 0 0 14 0" stroke="#fff" stroke-opacity=".4" stroke-width="2.4" stroke-linecap="round"/>
                <circle cx="22" cy="17.5" r="4.6" fill="#2fbf8f"/>
            </svg>
            <span class="text-sm font-extrabold tracking-tight text-[#1c1917]">SPACENEST <span class="text-stone-500">FTST</span></span>
        </a>

        <div class="mb-5">
            <p class="text-[11px] font-bold uppercase tracking-[.16em] text-emerald-700">Pemulihan akun pelapor</p>
            <h1 id="reset-title" class="mt-1 text-2xl font-extrabold tracking-tight">Lupa Kata Sandi</h1>
            <p class="mt-1 text-xs leading-relaxed text-stone-500">Verifikasi identitas dengan NPM/NIDN, peran pendaftar, program studi, dan kode akses. Tidak perlu email.</p>
        </div>

        <?php if ($step !== 'done'): ?>
        <ol class="mb-5 flex items-center gap-2 text-[11px] font-bold" aria-label="Langkah pemulihan kata sandi">
            <li class="flex items-center gap-2 <?= $step === 'verify' ? 'text-stone-900' : 'text-emerald-700' ?>">
                <span class="grid h-6 w-6 place-items-center rounded-full <?= $step === 'verify' ? 'bg-[#1c1917] text-white' : 'bg-emerald-100 text-emerald-800' ?>">1</span>
                Verifikasi
            </li>
            <li class="h-px flex-1 bg-stone-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2 <?= $step === 'reset' ? 'text-stone-900' : 'text-stone-400' ?>">
                <span class="grid h-6 w-6 place-items-center rounded-full <?= $step === 'reset' ? 'bg-[#1c1917] text-white' : 'bg-stone-100 text-stone-500' ?>">2</span>
                Kata sandi baru
            </li>
        </ol>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-4 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-700" role="alert">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                <span><?= $escapedError ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-700" role="status">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0"></i>
                <span><?= $escapedSuccess ?></span>
            </div>
        <?php endif; ?>

        <?php if ($step === 'verify'): ?>
            <form method="POST" action="lupa_password.php" class="space-y-4">
                <?= spacenest_csrf_input() ?>
                <input type="hidden" name="action" value="verify">
                <div>
                    <label for="reset-user-type" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-stone-700">Peran Pendaftar *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400"><i class="fa-solid fa-users text-xs"></i></span>
                        <select id="reset-user-type" name="user_type" required class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-3.5 text-xs font-medium text-stone-800 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2fbf8f]">
                            <?php foreach (spacenest_user_types() as $typeValue => $typeLabel): ?>
                                <option value="<?= htmlspecialchars($typeValue, ENT_QUOTES, 'UTF-8') ?>" <?= $userTypeValue === $typeValue ? 'selected' : '' ?>><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="reset-npm" id="reset-npm-label" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-stone-700"><?= htmlspecialchars(spacenest_identity_label($userTypeValue), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400"><i class="fa-solid fa-id-card text-xs"></i></span>
                        <input id="reset-npm" type="text" name="npm" required inputmode="numeric" pattern="\d{14}" maxlength="14" autocomplete="username" value="<?= htmlspecialchars($npmValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="NPM 14 digit" aria-describedby="reset-npm-hint" class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-3.5 text-xs font-medium text-stone-800 placeholder:text-stone-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2fbf8f]">
                    </div>
                    <p id="reset-npm-hint" class="mt-1 text-[10px] leading-relaxed text-stone-500">NPM mahasiswa wajib tepat 14 digit angka.</p>
                </div>
                <div>
                    <label for="reset-prodi" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-stone-700">Program Studi *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400"><i class="fa-solid fa-graduation-cap text-xs"></i></span>
                        <select id="reset-prodi" name="prodi" required class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-3.5 text-xs font-medium text-stone-800 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2fbf8f]">
                            <option value="" disabled <?= $prodiValue === '' ? 'selected' : '' ?>>Pilih Program Studi</option>
                            <?php foreach (spacenest_prodi_catalog() as $prodiLabel => $prodiCode): ?>
                                <option value="<?= htmlspecialchars($prodiLabel, ENT_QUOTES, 'UTF-8') ?>" <?= $prodiValue === $prodiLabel ? 'selected' : '' ?>><?= htmlspecialchars($prodiLabel, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="reset-access-code" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-stone-700">Kode Akses Prodi *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400"><i class="fa-solid fa-key text-xs"></i></span>
                        <input id="reset-access-code" type="text" name="access_code" required autocomplete="off" spellcheck="false" autocapitalize="characters" maxlength="20" placeholder="Masukkan kode akses prodi" aria-describedby="reset-access-code-hint" class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-3.5 font-mono text-xs font-medium tracking-wide text-stone-800 placeholder:font-sans placeholder:tracking-normal placeholder:text-stone-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2fbf8f]">
                    </div>
                    <p id="reset-access-code-hint" class="mt-1 text-[10px] leading-relaxed text-stone-500">Kode akses prodi untuk Mahasiswa, contoh S1INF.</p>
                </div>
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#1c1917] py-3 text-xs font-bold text-white shadow-lg transition hover:bg-stone-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]">
                    <span>Verifikasi Identitas</span><i class="fa-solid fa-arrow-right text-[10px]"></i>
                </button>
            </form>
        <?php elseif ($step === 'reset'): ?>
            <div class="mb-4 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-xs text-stone-600">
                <?= htmlspecialchars(spacenest_identity_short_label($userTypeValue), ENT_QUOTES, 'UTF-8') ?> terverifikasi: <strong class="font-mono text-stone-900"><?= htmlspecialchars($npmValue, ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="ml-1 text-stone-400">(berlaku 10 menit)</span>
            </div>
            <form method="POST" action="lupa_password.php" class="space-y-4">
                <?= spacenest_csrf_input() ?>
                <input type="hidden" name="action" value="reset">
                <div>
                    <label for="reset-password" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-stone-700">Kata Sandi Baru *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400"><i class="fa-solid fa-lock text-xs"></i></span>
                        <input id="reset-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Kata sandi baru" aria-describedby="reset-password-hint" class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-10 text-xs font-medium text-stone-800 placeholder:text-stone-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2fbf8f]">
                        <button type="button" data-toggle-password="reset-password" aria-controls="reset-password" aria-label="Tampilkan kata sandi" aria-pressed="false" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-stone-400 hover:text-stone-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f] rounded-r-xl">
                            <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p id="reset-password-hint" class="mt-1 text-[10px] leading-relaxed text-stone-500">Minimal 8 karakter, serta memuat huruf kapital, huruf kecil, angka, dan simbol.</p>
                </div>
                <div>
                    <label for="reset-password-confirm" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-stone-700">Konfirmasi Kata Sandi Baru *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400"><i class="fa-solid fa-lock text-xs"></i></span>
                        <input id="reset-password-confirm" type="password" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-10 text-xs font-medium text-stone-800 placeholder:text-stone-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2fbf8f]">
                        <button type="button" data-toggle-password="reset-password-confirm" aria-controls="reset-password-confirm" aria-label="Tampilkan kata sandi" aria-pressed="false" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-stone-400 hover:text-stone-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f] rounded-r-xl">
                            <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#1c1917] py-3 text-xs font-bold text-white shadow-lg transition hover:bg-stone-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]">
                    <span>Simpan Kata Sandi Baru</span><i class="fa-solid fa-check text-[10px]"></i>
                </button>
            </form>
            <div class="mt-4 text-center">
                <a href="lupa_password.php?cancel=1" class="text-[11px] font-bold text-stone-500 hover:text-rose-700 hover:underline">Batalkan proses reset</a>
            </div>
        <?php else: ?>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-center">
                <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-xl text-emerald-800"><i class="fa-solid fa-circle-check"></i></span>
                <h2 class="mt-3 text-lg font-extrabold text-emerald-900">Kata sandi diperbarui</h2>
                <p class="mt-1 text-xs leading-relaxed text-emerald-800">Gunakan NPM/NIDN dan kata sandi baru Anda untuk masuk kembali.</p>
                <a href="login.php" class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-[#1c1917] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-stone-800">
                    <i class="fa-solid fa-arrow-right-to-bracket text-[10px]"></i> Masuk sekarang
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-6 border-t border-stone-100 pt-4 text-center text-xs text-stone-500">
            <a href="login.php" class="font-bold text-emerald-800 hover:underline">&larr; Kembali ke halaman masuk</a>
        </div>
    </main>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                if (!input) {
                    return;
                }
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                const icon = button.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye', !show);
                    icon.classList.toggle('fa-eye-slash', show);
                }
            });
        });

        const resetUserType = document.getElementById('reset-user-type');
        const resetIdentity = document.getElementById('reset-npm');
        const resetIdentityLabel = document.getElementById('reset-npm-label');
        const resetIdentityHint = document.getElementById('reset-npm-hint');
        const resetAccessHint = document.getElementById('reset-access-code-hint');

        function syncResetIdentity() {
            if (!resetUserType || !resetIdentity) {
                return;
            }
            const isDosen = resetUserType.value === 'dosen';
            resetIdentityLabel.textContent = (isDosen ? 'NIDN / Nomor Induk Dosen' : 'NPM') + ' *';
            resetIdentity.setAttribute('pattern', isDosen ? '\\d{8,20}' : '\\d{14}');
            resetIdentity.setAttribute('maxlength', isDosen ? '20' : '14');
            resetIdentity.setAttribute('placeholder', isDosen ? 'NIDN / nomor induk dosen' : 'NPM 14 digit');
            resetIdentityHint.textContent = isDosen
                ? 'NIDN/nomor induk dosen berupa angka 8–20 digit.'
                : 'NPM mahasiswa wajib tepat 14 digit angka.';
            resetAccessHint.textContent = isDosen
                ? 'Kode akses Dosen = kode prodi diikuti DOSEN, contoh S1INFDOSEN.'
                : 'Kode akses prodi untuk Mahasiswa, contoh S1INF.';
        }

        if (resetUserType) {
            resetUserType.addEventListener('change', syncResetIdentity);
            syncResetIdentity();
        }
    </script>
</body>
</html>
