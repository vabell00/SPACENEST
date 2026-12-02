<?php
session_start();
require_once __DIR__ . '/includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$error = '';
$success = '';

// Nilai form dipertahankan agar pengguna tidak perlu mengetik ulang saat validasi gagal.
$loginIdentifier = '';
$regName = '';
$regNpm = '';
$regProdi = '';
$regUserType = 'mahasiswa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $mode = $action === 'register' ? 'register' : 'login';
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    // CSRF wajib untuk login maupun registrasi.
    if (!spacenest_csrf_verify($csrfToken)) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        try {
            // Koneksi database hanya dibutuhkan saat submit, agar form tetap
            // tampil instan walau server database sedang bermasalah.
            require_once __DIR__ . '/config/database.php';
            spacenest_ensure_auth_schema($pdo);

            if ($mode === 'register') {
                $name       = trim((string) ($_POST['name'] ?? ''));
                $userType   = spacenest_normalize_user_type((string) ($_POST['user_type'] ?? 'mahasiswa'));
                $npm        = trim((string) ($_POST['npm'] ?? ''));
                $prodi      = trim((string) ($_POST['prodi'] ?? ''));
                $accessCode = (string) ($_POST['access_code'] ?? '');
                $password   = (string) ($_POST['register_password'] ?? '');

                $regName = $name;
                $regUserType = $userType;
                $regNpm = $npm;
                $regProdi = $prodi;

                $userTypeValid = spacenest_user_type_is_valid($userType);
                $identityLabel = spacenest_identity_short_label($userType);

                $errors = [];
                if ($name === '') {
                    $errors[] = 'Nama lengkap wajib diisi.';
                } elseif (spacenest_strlen($name) > 100) {
                    $errors[] = 'Nama lengkap maksimal 100 karakter.';
                }
                if (!$userTypeValid) {
                    $errors[] = 'Pilih peran pendaftar Mahasiswa atau Dosen.';
                } elseif (!spacenest_identity_is_valid($userType, $npm)) {
                    $errors[] = $userType === 'dosen'
                        ? 'NIDN/nomor induk dosen wajib berupa angka 8–20 digit.'
                        : 'NPM wajib tepat 14 digit angka.';
                }
                if (!spacenest_prodi_is_valid($prodi)) {
                    $errors[] = 'Pilih program studi dari daftar yang tersedia.';
                } elseif ($userTypeValid && !spacenest_access_code_matches($prodi, $accessCode, $userType)) {
                    $errors[] = $userType === 'dosen'
                        ? 'Kode akses Dosen harus berupa kode prodi diikuti DOSEN (contoh: S1INFDOSEN).'
                        : 'Kode akses prodi tidak cocok dengan program studi yang dipilih.';
                }
                $passwordError = spacenest_password_error($password);
                if ($passwordError !== '') {
                    $errors[] = $passwordError;
                }

                if ($errors) {
                    $error = implode(' ', $errors);
                } else {
                    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE npm = ? LIMIT 1');
                    $checkStmt->execute([$npm]);

                    if ($checkStmt->fetchColumn()) {
                        $error = $identityLabel . ' sudah terdaftar. Silakan masuk atau gunakan ' . $identityLabel . ' lain.';
                    } else {
                        try {
                            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare(
                                "INSERT INTO users (name, npm, user_type, email, password, role, prodi)
                                 VALUES (?, ?, ?, NULL, ?, 'pelapor', ?)"
                            );
                            $stmt->execute([$name, $npm, $userType, $hashedPassword, $prodi]);
                            $success = 'Pendaftaran berhasil! Silakan masuk menggunakan '
                                . ($userType === 'dosen' ? 'NIDN/nomor induk' : 'NPM')
                                . ' dan kata sandi Anda.';
                            spacenest_csrf_rotate();
                            $regName = '';
                            $regNpm = '';
                            $regProdi = '';
                            $regUserType = 'mahasiswa';
                        } catch (PDOException $e) {
                            if ((string) $e->getCode() === '23000') {
                                $error = $identityLabel . ' sudah terdaftar. Silakan masuk atau gunakan ' . $identityLabel . ' lain.';
                            } else {
                                throw $e;
                            }
                        }
                    }
                }
            } else {
                $identifier = trim((string) ($_POST['identifier'] ?? $_POST['email'] ?? ''));
                $password   = (string) ($_POST['password'] ?? '');
                $loginIdentifier = $identifier;

                if ($identifier === '' || $password === '') {
                    $error = 'Silakan isi NPM/NIDN/email dan kata sandi.';
                } else {
                    $rate = spacenest_auth_rate_status($pdo, 'login', $identifier);
                    if ($rate['blocked']) {
                        $error = spacenest_auth_cooldown_message((int) $rate['retry_after']);
                    } else {
                        $isEmail = strpos($identifier, '@') !== false;
                        $lookup = $isEmail ? strtolower($identifier) : $identifier;

                        $stmt = $pdo->prepare(
                            'SELECT id, name, email, password, role, prodi, user_type
                             FROM users
                             WHERE ' . ($isEmail ? 'email' : 'npm') . ' = ?
                             LIMIT 1'
                        );
                        $stmt->execute([$lookup]);
                        $user = $stmt->fetch();

                        $roleValid = $user && in_array($user['role'], ['pelapor', 'admin'], true);
                        if ($roleValid && password_verify($password, $user['password'])) {
                            spacenest_auth_clear_failures($pdo, 'login', $identifier);

                            // Perbarui hash lama bila algoritma password berubah.
                            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                                $rehash = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                                $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                            }

                            session_regenerate_id(true);
                            $_SESSION['user_id'] = (int) $user['id'];
                            $_SESSION['name'] = $user['name'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['prodi'] = $user['prodi'];
                            $_SESSION['user_type'] = $user['user_type'] ?? 'mahasiswa';
                            unset($_SESSION['avatar']);
                            spacenest_csrf_rotate();

                            header('Location: ' . ($user['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
                            exit;
                        }

                        spacenest_auth_record_failure($pdo, 'login', $identifier);
                        $after = spacenest_auth_rate_status($pdo, 'login', $identifier);
                        $error = 'NPM/NIDN/email atau kata sandi tidak valid.';
                        if ($after['blocked']) {
                            $error .= ' ' . spacenest_auth_cooldown_message((int) $after['retry_after']);
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            error_log('SPACENEST auth database error: ' . $e->getMessage());
            $error = 'Layanan database sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.';
        }
    }
}

$isRegister = $mode === 'register';
$escapedError = htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
$escapedSuccess = htmlspecialchars($success, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id" data-page="login.php">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/includes/theme.php'; ?>
    <title><?= $isRegister ? 'Daftar' : 'Login' ?> - SPACENEST FTST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 44 44' fill='none'%3E%3Ccircle cx='22' cy='22' r='22' fill='%231c1917'/%3E%3Cpath d='M9.5 22a12.5 12.5 0 0 0 25 0' stroke='white' stroke-width='3' stroke-linecap='round'/%3E%3Ccircle cx='22' cy='17.5' r='4.6' fill='%232fbf8f'/%3E%3C/svg%3E">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1c1917;
            background: #fafaf9;
        }

        .auth-card {
            min-height: 690px;
            isolation: isolate;
        }

        .auth-forms {
            position: absolute;
            inset: 0 auto 0 0;
            display: flex;
            width: 100%;
        }

        .auth-form {
            display: flex;
            width: 50%;
            flex: 0 0 50%;
            flex-direction: column;
            justify-content: center;
            padding: 2rem;
        }

        .auth-register {
            padding-top: 1.5rem;
            padding-bottom: 1.5rem;
            /* Lima field + pesan validasi bisa lebih tinggi dari kartu; mulai dari atas
               dan biarkan panel bergulir agar tidak terpotong. */
            justify-content: flex-start;
            overflow-y: auto;
        }

        .auth-overlay {
            position: absolute;
            z-index: 2;
            top: 0;
            right: 0;
            display: flex;
            width: 50%;
            height: 100%;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 5rem 0 0 5rem;
            background: #1c1917;
            color: white;
            transition: transform .75s cubic-bezier(.77, 0, .18, 1), border-radius .75s;
        }

        .auth-overlay-content {
            position: absolute;
            width: 100%;
            padding: 2rem;
            text-align: center;
            transition: opacity .3s ease, transform .5s ease;
        }

        .auth-overlay-register {
            transform: translateX(24px);
            opacity: 0;
            pointer-events: none;
        }

        .auth-card.is-register .auth-overlay {
            transform: translateX(-100%);
            border-radius: 0 5rem 5rem 0;
        }

        .auth-card.is-register .auth-overlay-login {
            transform: translateX(-24px);
            opacity: 0;
            pointer-events: none;
        }

        .auth-card.is-register .auth-overlay-register {
            transform: translateX(0);
            opacity: 1;
            pointer-events: auto;
        }

        @media (min-width: 768px) {
            .auth-form {
                padding-right: 4rem;
                padding-left: 4rem;
            }

            .auth-register {
                padding-right: 4.5rem;
                padding-left: 4.5rem;
            }
        }

        @media (max-width: 767px) {
            .auth-card {
                min-height: 650px;
            }

            .auth-form {
                padding: 1.5rem;
            }

            .auth-forms {
                width: 200%;
                transition: transform .75s cubic-bezier(.77, 0, .18, 1);
            }

            .auth-register {
                padding-top: 1.25rem;
                padding-bottom: 1.25rem;
            }

            .auth-card.is-register .auth-forms {
                transform: translateX(-50%);
            }

            .auth-overlay {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-x-hidden">
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-[#2fbf8f]/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-stone-400/10 rounded-full blur-3xl pointer-events-none"></div>

    <main id="auth-card" class="auth-card w-full max-w-5xl bg-white/90 backdrop-blur-xl rounded-3xl shadow-[0_24px_70px_-28px_rgba(28,25,23,.3)] overflow-hidden border border-stone-200 relative z-10 <?= $isRegister ? 'is-register' : '' ?>" aria-label="Autentikasi SPACENEST">
        <div class="auth-forms">
            <section id="login-panel" class="auth-form" aria-hidden="<?= $isRegister ? 'true' : 'false' ?>" <?= $isRegister ? 'inert' : '' ?>>
                <div class="mb-6">
                    <a href="index.php" class="inline-flex items-center gap-3 mb-5 rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]" aria-label="SPACENEST">
                        <svg class="h-11 w-11 shrink-0" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                            <circle cx="22" cy="22" r="22" fill="#1c1917"/>
                            <path d="M9.5 22a12.5 12.5 0 0 0 25 0" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                            <path d="M15 22.5a7 7 0 0 0 14 0" stroke="#fff" stroke-opacity=".4" stroke-width="2.4" stroke-linecap="round"/>
                            <circle cx="22" cy="17.5" r="4.6" fill="#2fbf8f"/>
                        </svg>
                        <span class="text-sm font-extrabold tracking-tight text-[#1c1917]">SPACENEST <span class="text-stone-500">FTST</span></span>
                    </a>
                    <h1 class="text-2xl md:text-3xl font-extrabold text-[#1c1917] tracking-tight">Masuk Sistem</h1>
                    <p class="text-xs text-stone-500 mt-1">Sistem Pelaporan dan Monitoring Fasilitas Kampus</p>
                </div>

                <?php if ($error && !$isRegister): ?>
                    <div class="p-3.5 mb-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2" role="alert">
                        <i class="fa-solid fa-circle-exclamation text-sm shrink-0"></i>
                        <span><?= $escapedError ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="space-y-4">
                    <?= spacenest_csrf_input() ?>
                    <input type="hidden" name="action" value="login">
                    <div>
                        <label for="login-identifier" class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wider">NPM / NIDN / Email Kampus</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-stone-400"><i class="fa-solid fa-id-card"></i></span>
                            <input id="login-identifier" type="text" name="identifier" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= htmlspecialchars($loginIdentifier, ENT_QUOTES, 'UTF-8') ?>" placeholder="NPM, NIDN, atau email kampus" class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-sm font-medium text-stone-800 placeholder:text-stone-400 transition shadow-sm">
                        </div>
                    </div>
                    <div>
                        <label for="login-password" class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wider">Kata Sandi</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-stone-400"><i class="fa-solid fa-lock"></i></span>
                            <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="w-full pl-11 pr-12 py-3.5 rounded-2xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-sm font-medium text-stone-800 placeholder:text-stone-400 transition shadow-sm">
                            <button type="button" data-toggle-password="login-password" aria-controls="login-password" aria-label="Tampilkan kata sandi" aria-pressed="false" class="absolute inset-y-0 right-0 pr-4 flex items-center text-stone-400 hover:text-stone-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f] rounded-r-2xl">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-[11px]">
                        <span class="text-stone-500">Pelapor memakai NPM/NIDN, admin memakai email.</span>
                        <a href="lupa_password.php" class="shrink-0 font-bold text-emerald-800 hover:underline">Lupa kata sandi?</a>
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-[#1c1917] hover:bg-stone-800 text-white font-bold text-sm transition shadow-lg hover:shadow-stone-900/20 flex items-center justify-center gap-2 mt-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]">
                        <span>Masuk Sekarang</span><i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </form>

                <div class="mt-6 text-center text-xs text-stone-500 md:hidden">
                    Belum punya akun?
                    <button type="button" data-switch-mode="register" class="font-bold text-stone-900 hover:text-[#159a70] hover:underline">Daftar di sini</button>
                </div>
            </section>

            <section id="register-panel" class="auth-form auth-register" aria-hidden="<?= $isRegister ? 'false' : 'true' ?>" <?= $isRegister ? '' : 'inert' ?>>
                <div class="mb-5">
                    <a href="index.php" class="inline-flex items-center gap-3 mb-4 rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]" aria-label="SPACENEST">
                        <svg class="h-10 w-10 shrink-0" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                            <circle cx="22" cy="22" r="22" fill="#1c1917"/>
                            <path d="M9.5 22a12.5 12.5 0 0 0 25 0" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                            <path d="M15 22.5a7 7 0 0 0 14 0" stroke="#fff" stroke-opacity=".4" stroke-width="2.4" stroke-linecap="round"/>
                            <circle cx="22" cy="17.5" r="4.6" fill="#2fbf8f"/>
                        </svg>
                        <span class="text-sm font-extrabold tracking-tight text-[#1c1917]">SPACENEST <span class="text-stone-500">FTST</span></span>
                    </a>
                    <h2 class="text-2xl font-extrabold text-[#1c1917] tracking-tight">Buat Akun Baru</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Daftarkan akun pelapor SPACENEST FTST.</p>
                </div>

                <?php if ($error && $isRegister): ?>
                    <div class="p-3 mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2" role="alert">
                        <i class="fa-solid fa-circle-exclamation text-sm shrink-0"></i>
                        <span><?= $escapedError ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="p-3 mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2" role="status">
                        <i class="fa-solid fa-circle-check text-sm shrink-0"></i>
                        <span><?= $escapedSuccess ?> <button type="button" data-switch-mode="login" class="underline font-bold ml-1 text-stone-900">Masuk di sini</button></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php?mode=register" class="space-y-3">
                    <?= spacenest_csrf_input() ?>
                    <input type="hidden" name="action" value="register">
                    <div>
                        <label for="register-name" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Nama Lengkap *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-user text-xs"></i></span>
                            <input id="register-name" type="text" name="name" required autocomplete="name" maxlength="100" value="<?= htmlspecialchars($regName, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama lengkap" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                        </div>
                    </div>
                    <div>
                        <label for="register-user-type" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Peran Pendaftar *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-users text-xs"></i></span>
                            <select id="register-user-type" name="user_type" required class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-xs font-medium text-stone-800 transition">
                                <?php foreach (spacenest_user_types() as $typeValue => $typeLabel): ?>
                                    <option value="<?= htmlspecialchars($typeValue, ENT_QUOTES, 'UTF-8') ?>" <?= $regUserType === $typeValue ? 'selected' : '' ?>><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="register-npm" id="register-npm-label" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider"><?= htmlspecialchars(spacenest_identity_label($regUserType), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-id-card text-xs"></i></span>
                            <input id="register-npm" type="text" name="npm" required inputmode="numeric" pattern="\d{14}" maxlength="14" autocomplete="username" value="<?= htmlspecialchars($regNpm, ENT_QUOTES, 'UTF-8') ?>" placeholder="NPM 14 digit" aria-describedby="register-npm-hint" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                        </div>
                        <p id="register-npm-hint" class="mt-1 text-[10px] leading-relaxed text-stone-500">NPM mahasiswa wajib tepat 14 digit angka.</p>
                    </div>
                    <div>
                        <label for="register-prodi" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Program Studi *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-graduation-cap text-xs"></i></span>
                            <select id="register-prodi" name="prodi" required class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-xs font-medium text-stone-800 transition">
                                <option value="" disabled <?= $regProdi === '' ? 'selected' : '' ?>>Pilih Program Studi</option>
                                <?php foreach (spacenest_prodi_catalog() as $prodiLabel => $prodiCode): ?>
                                    <option value="<?= htmlspecialchars($prodiLabel, ENT_QUOTES, 'UTF-8') ?>" <?= $regProdi === $prodiLabel ? 'selected' : '' ?>><?= htmlspecialchars($prodiLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="register-access-code" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Kode Akses Prodi *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-key text-xs"></i></span>
                            <input id="register-access-code" type="text" name="access_code" required autocomplete="off" spellcheck="false" autocapitalize="characters" maxlength="20" placeholder="Masukkan kode akses prodi" aria-describedby="register-access-code-hint" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-xs font-medium font-mono tracking-wide text-stone-800 placeholder:font-sans placeholder:tracking-normal placeholder:text-stone-400 transition">
                        </div>
                        <p id="register-access-code-hint" class="mt-1 text-[10px] leading-relaxed text-stone-500">Kode akses prodi untuk Mahasiswa, contoh S1INF.</p>
                    </div>
                    <div>
                        <label for="register-password" class="block text-[11px] font-bold text-stone-700 mb-1 uppercase tracking-wider">Kata Sandi *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400"><i class="fa-solid fa-lock text-xs"></i></span>
                            <input id="register-password" type="password" name="register_password" required minlength="8" autocomplete="new-password" placeholder="••••••••" aria-describedby="register-password-hint" class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-stone-50 border border-stone-200 focus:outline-none focus:ring-2 focus:ring-[#2fbf8f] focus:bg-white text-xs font-medium text-stone-800 placeholder:text-stone-400 transition">
                            <button type="button" data-toggle-password="register-password" aria-controls="register-password" aria-label="Tampilkan kata sandi" aria-pressed="false" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-400 hover:text-stone-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f] rounded-r-xl">
                                <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p id="register-password-hint" class="mt-1 text-[10px] leading-relaxed text-stone-500">Minimal 8 karakter, serta memuat huruf kapital, huruf kecil, angka, dan simbol.</p>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#1c1917] hover:bg-stone-800 text-white font-bold text-xs transition shadow-lg hover:shadow-stone-900/20 flex items-center justify-center gap-2 mt-1 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]">
                        <span>Daftar Sekarang</span><i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </button>
                </form>

                <div class="mt-4 text-center text-xs text-stone-500 md:hidden">
                    Sudah punya akun?
                    <button type="button" data-switch-mode="login" class="font-bold text-stone-900 hover:text-[#159a70] hover:underline">Masuk di sini</button>
                </div>
            </section>
        </div>

        <aside class="auth-overlay" aria-live="polite">
            <div class="absolute top-1/2 left-0 w-2.5 h-20 bg-[#2fbf8f] rounded-r-full -translate-y-1/2 shadow-lg shadow-[#2fbf8f]/30"></div>
            <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-[#2fbf8f]/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="auth-overlay-content auth-overlay-login" aria-hidden="<?= $isRegister ? 'true' : 'false' ?>">
                <div class="w-16 h-16 mx-auto mb-5 bg-white/10 rounded-2xl grid place-items-center border border-white/20">
                    <i class="fa-solid fa-building-columns text-2xl text-[#2fbf8f]"></i>
                </div>
                <h2 class="text-3xl font-extrabold tracking-tight">Selamat Datang Kembali</h2>
                <p class="mt-4 text-stone-300 text-sm max-w-xs mx-auto leading-relaxed">Pantau laporan dan fasilitas kampus dengan mudah dan transparan bersama SPACENEST FTST.</p>
                <button type="button" data-switch-mode="register" class="mt-8 px-7 py-3 rounded-full border border-white/40 hover:bg-white hover:text-[#1c1917] font-bold text-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]">Buat Akun</button>
            </div>

            <div class="auth-overlay-content auth-overlay-register" aria-hidden="<?= $isRegister ? 'false' : 'true' ?>">
                <div class="w-16 h-16 mx-auto mb-5 bg-white/10 rounded-2xl grid place-items-center border border-white/20">
                    <i class="fa-solid fa-user-plus text-2xl text-[#2fbf8f]"></i>
                </div>
                <h2 class="text-3xl font-extrabold tracking-tight">Sudah Punya Akun?</h2>
                <p class="mt-4 text-stone-300 text-sm max-w-xs mx-auto leading-relaxed">Masuk kembali untuk melanjutkan pemantauan laporan fasilitas kampus Anda.</p>
                <button type="button" data-switch-mode="login" class="mt-8 px-7 py-3 rounded-full border border-white/40 hover:bg-white hover:text-[#1c1917] font-bold text-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2fbf8f]">Masuk</button>
            </div>
        </aside>
    </main>

    <script>
        const authCard = document.getElementById('auth-card');
        const loginPanel = document.getElementById('login-panel');
        const registerPanel = document.getElementById('register-panel');

        function setAuthMode(mode, updateHistory = true) {
            const isRegister = mode === 'register';
            authCard.classList.toggle('is-register', isRegister);
            loginPanel.setAttribute('aria-hidden', String(isRegister));
            registerPanel.setAttribute('aria-hidden', String(!isRegister));
            loginPanel.toggleAttribute('inert', isRegister);
            registerPanel.toggleAttribute('inert', !isRegister);
            document.querySelector('.auth-overlay-login').setAttribute('aria-hidden', String(isRegister));
            document.querySelector('.auth-overlay-register').setAttribute('aria-hidden', String(!isRegister));
            document.title = `${isRegister ? 'Daftar' : 'Login'} - SPACENEST FTST`;

            if (updateHistory) {
                const url = new URL(window.location.href);
                if (isRegister) {
                    url.searchParams.set('mode', 'register');
                } else {
                    url.searchParams.delete('mode');
                }
                window.history.pushState({}, '', url);
            }
        }

        document.querySelectorAll('[data-switch-mode]').forEach((button) => {
            button.addEventListener('click', () => setAuthMode(button.dataset.switchMode));
        });

        window.addEventListener('popstate', () => {
            setAuthMode(new URLSearchParams(window.location.search).get('mode') === 'register' ? 'register' : 'login', false);
        });

        // Tombol lihat/sembunyikan kata sandi.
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

        // Sinkronkan label, pola, dan bantuan identitas dengan peran pendaftar.
        const userTypeSelect = document.getElementById('register-user-type');
        const identityInput = document.getElementById('register-npm');
        const identityLabel = document.getElementById('register-npm-label');
        const identityHint = document.getElementById('register-npm-hint');
        const accessCodeHint = document.getElementById('register-access-code-hint');

        function syncIdentityForRole() {
            const isDosen = userTypeSelect.value === 'dosen';
            identityLabel.textContent = (isDosen ? 'NIDN / Nomor Induk Dosen' : 'NPM') + ' *';
            identityInput.setAttribute('pattern', isDosen ? '\\d{8,20}' : '\\d{14}');
            identityInput.setAttribute('maxlength', isDosen ? '20' : '14');
            identityInput.setAttribute('placeholder', isDosen ? 'NIDN / nomor induk dosen' : 'NPM 14 digit');
            identityHint.textContent = isDosen
                ? 'NIDN/nomor induk dosen berupa angka 8–20 digit.'
                : 'NPM mahasiswa wajib tepat 14 digit angka.';
            accessCodeHint.textContent = isDosen
                ? 'Kode akses Dosen = kode prodi diikuti DOSEN, contoh S1INFDOSEN.'
                : 'Kode akses prodi untuk Mahasiswa, contoh S1INF.';
        }

        if (userTypeSelect && identityInput) {
            userTypeSelect.addEventListener('change', syncIdentityForRole);
            syncIdentityForRole();
        }
    </script>
</body>
</html>
