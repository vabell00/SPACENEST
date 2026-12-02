<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$role = $_SESSION['role'] ?? '';
if ($role === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}
if ($role !== 'pelapor') {
    header('Location: login.php');
    exit;
}

// Halaman ini khusus pelapor; variabel ini menjaga ekspresi wrapper sama persis
// dengan laporan_daftar.php tanpa mengubah pembatasan akses.
$is_admin = false;

$user_id = (int) $_SESSION['user_id'];

// Migrasi auth ringan: kolom npm, unique index NPM, email nullable, auth_attempts.
$npmReady = true;
try {
    spacenest_ensure_auth_schema($pdo);
} catch (Throwable $e) {
    $npmReady = false;
    error_log('SPACENEST auth schema migration failed: ' . $e->getMessage());
}

// Migrasi ringan: tambahkan kolom avatar bila database lama belum memilikinya.
$avatarReady = true;
try {
    if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch()) {
        $pdo->exec('ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL AFTER prodi');
    }
} catch (PDOException $e) {
    $avatarReady = false;
    error_log('SPACENEST avatar migration failed: ' . $e->getMessage());
}

$columns = 'id, name, email, role, prodi, created_at'
    . ($avatarReady ? ', avatar' : '')
    . ($npmReady ? ', npm, user_type' : '');
$stmt = $pdo->prepare("SELECT $columns FROM users WHERE id = ? AND role = ?");
$stmt->execute([$user_id, 'pelapor']);
$user = $stmt->fetch();
if (!$user) {
    header('Location: login.php');
    exit;
}

$userType = spacenest_normalize_user_type((string) ($user['user_type'] ?? 'mahasiswa'));
$identityLabel = spacenest_identity_short_label($userType);
$userTypeLabel = spacenest_user_type_label($userType);

$statusStmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM reports WHERE user_id = ? GROUP BY status');
$statusStmt->execute([$user_id]);
$counts = ['Dikirim' => 0, 'Diverifikasi' => 0, 'Diproses' => 0, 'Selesai' => 0];
foreach ($statusStmt->fetchAll() as $row) {
    if (array_key_exists($row['status'], $counts)) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
$totalReports = array_sum($counts);

$avatarDir = __DIR__ . '/uploads/avatars';
$avatarFile = null;
if ($avatarReady && !empty($user['avatar'])) {
    $candidate = basename((string) $user['avatar']);
    $candidatePath = $avatarDir . '/' . $candidate;
    if ($candidate !== '' && is_file($candidatePath) && @getimagesize($candidatePath) !== false) {
        $avatarFile = $candidate;
    }
}

$len = static fn($value) => function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
$feedback = '';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? 'save_profile';

    if ($action === 'upload_avatar') {
        if (!$avatarReady) {
            $errors[] = 'Fitur foto profil belum tersedia pada database.';
        } else {
            $upload = $_FILES['avatar'] ?? null;
            $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
            if (!$upload || $uploadError === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Pilih foto profil terlebih dahulu.';
            } elseif ($uploadError !== UPLOAD_ERR_OK) {
                $errors[] = 'Foto gagal diunggah. Pastikan ukuran tidak melebihi batas server.';
            } else {
                $ext = strtolower(pathinfo($upload['name'] ?? '', PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
                $info = @getimagesize($upload['tmp_name']);
                $mime = is_array($info) ? ($info['mime'] ?? '') : '';
                $detected = $mime;
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) {
                        $detected = finfo_file($finfo, $upload['tmp_name']);
                        finfo_close($finfo);
                    }
                }

                if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true) || !in_array($detected, $allowedMime, true)) {
                    $errors[] = 'Foto harus JPG, PNG, atau WEBP yang valid.';
                } elseif (($upload['size'] ?? 0) > 2 * 1024 * 1024) {
                    $errors[] = 'Ukuran foto maksimal 2 MB.';
                } elseif (!is_dir($avatarDir) && !mkdir($avatarDir, 0755, true) && !is_dir($avatarDir)) {
                    $errors[] = 'Folder penyimpanan foto tidak dapat dibuat.';
                } else {
                    $newFile = bin2hex(random_bytes(16)) . '.' . $ext;
                    if (!move_uploaded_file($upload['tmp_name'], $avatarDir . '/' . $newFile)) {
                        $errors[] = 'Foto gagal disimpan. Silakan coba lagi.';
                    } else {
                        $update = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ? AND role = ?');
                        $update->execute([$newFile, $user_id, 'pelapor']);
                        if (!empty($user['avatar'])) {
                            $oldPath = $avatarDir . '/' . basename((string) $user['avatar']);
                            if (is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                        $user['avatar'] = $newFile;
                        $avatarFile = $newFile;
                        $_SESSION['avatar'] = $newFile;
                        $feedback = 'Foto profil berhasil disimpan.';
                    }
                }
            }
        }
    } elseif ($action === 'delete_avatar') {
        if (!$avatarReady) {
            $errors[] = 'Fitur foto profil belum tersedia pada database.';
        } elseif (!empty($user['avatar'])) {
            $oldPath = $avatarDir . '/' . basename((string) $user['avatar']);
            $update = $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ? AND role = ?');
            $update->execute([$user_id, 'pelapor']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            $user['avatar'] = null;
            $avatarFile = null;
            unset($_SESSION['avatar']);
            $feedback = 'Foto profil berhasil dihapus.';
        } else {
            $feedback = 'Belum ada foto profil yang disimpan.';
        }
    } else {
        $newName  = trim($_POST['name'] ?? '');
        $newProdi = trim($_POST['prodi'] ?? '');

        if ($newName === '' || $len($newName) > 100) {
            $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
        }
        if (!spacenest_prodi_is_valid($newProdi)) {
            $errors[] = 'Pilih program studi dari daftar yang tersedia.';
        }

        if (!$errors) {
            $update = $pdo->prepare('UPDATE users SET name = ?, prodi = ? WHERE id = ? AND role = ?');
            $update->execute([$newName, $newProdi, $user_id, 'pelapor']);
            $_SESSION['name'] = $newName;
            $user['name'] = $newName;
            $user['prodi'] = $newProdi;
            $feedback = 'Profil berhasil diperbarui.';
        }
    }
}

$initials = '';
foreach (array_slice(preg_split('/\s+/', trim($user['name'])), 0, 2) as $word) {
    if (preg_match('/^./u', $word, $match)) {
        $initials .= function_exists('mb_strtoupper') ? mb_strtoupper($match[0]) : strtoupper($match[0]);
    }
}
if ($initials === '') {
    $initials = 'SN';
}

include __DIR__ . '/includes/header.php';
?>

<div class="<?= $is_admin ? 'mx-auto w-full max-w-[1280px] space-y-6' : 'content-shell space-y-6' ?>">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Profil pelapor</p>
            <h1 class="mt-2 text-3xl md:text-4xl font-extrabold">Profil Saya</h1>
            <p class="mt-2 text-stone-600">Kelola foto profil, informasi dasar akun, dan lihat aktivitas laporanmu.</p>
        </div>
        <a href="laporan_buat.php" class="self-start md:self-auto inline-flex items-center gap-2 rounded-full bg-[#1c1917] px-5 py-3 text-xs font-bold text-white shadow-xl transition hover:bg-black">
            <span class="w-5 h-5 rounded-full bg-[#2fbf8f] text-[#1c1917] grid place-items-center text-[10px]"><i class="fa-solid fa-plus"></i></span>
            Buat laporan
        </a>
    </div>

    <?php if ($feedback): ?>
        <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-800 text-xs font-semibold" role="status"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-700 text-xs font-semibold" role="alert">
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Identitas & aktivitas laporan -->
    <section class="glass-panel w-full p-7 rounded-3xl">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-200/70 pb-6">
            <div class="flex items-center gap-4">
                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl border border-stone-200 bg-stone-100">
                    <?php if ($avatarFile): ?>
                        <img src="uploads/avatars/<?= htmlspecialchars($avatarFile, ENT_QUOTES, 'UTF-8') ?>" alt="Foto profil <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>"
                             class="block h-full w-full object-cover object-center"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
                        <div class="grid h-full w-full place-items-center bg-[#1c1917] text-xl font-extrabold text-white" style="display:none;" aria-hidden="true"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php else: ?>
                        <div class="grid h-full w-full place-items-center bg-[#1c1917] text-xl font-extrabold text-white"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold"><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-800">Pelapor</span>
                        <span class="px-2.5 py-1 rounded-full <?= $userType === 'dosen' ? 'bg-sky-100 text-sky-800' : 'bg-stone-100 text-stone-700' ?> text-[10px] font-bold"><?= htmlspecialchars($userTypeLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="mt-1 text-xs text-stone-500">Akun FTST UM.ID &middot; Bergabung <?= date('d M Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>
        </div>

        <dl class="mt-6 grid w-full grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                <dt class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400">Email</dt>
                <dd class="mt-1.5 text-sm font-bold text-stone-900 break-all"><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?: '&mdash;' ?></dd>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                <dt class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400"><?= htmlspecialchars($identityLabel, ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="mt-1.5 font-mono text-sm font-bold text-stone-900"><?= !empty($user['npm']) ? htmlspecialchars($user['npm'], ENT_QUOTES, 'UTF-8') : '&mdash;' ?></dd>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                <dt class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400">Jenis pendaftar</dt>
                <dd class="mt-1.5 text-sm font-bold text-stone-900"><?= htmlspecialchars($userTypeLabel, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                <dt class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400">Program studi</dt>
                <dd class="mt-1.5 text-sm font-bold text-stone-900"><?= $user['prodi'] !== null && $user['prodi'] !== '' ? htmlspecialchars($user['prodi'], ENT_QUOTES, 'UTF-8') : '&mdash;' ?></dd>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                <dt class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400">ID akun</dt>
                <dd class="mt-1.5 font-mono text-sm font-bold text-stone-900">#<?= (int) $user['id'] ?></dd>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white/70 p-4">
                <dt class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400">Peran</dt>
                <dd class="mt-1.5 text-sm font-bold text-stone-900">Pelapor</dd>
            </div>
        </dl>

        <div class="mt-6 border-t border-stone-200/70 pt-5">
            <p class="text-[10px] font-bold uppercase tracking-[.14em] text-stone-400">Aktivitas laporan</p>
            <div class="mt-3 flex flex-wrap divide-x divide-stone-200/80">
                <div class="min-w-[6rem] flex-1 pr-4 first:pl-0">
                    <p class="text-[11px] text-stone-500">Total</p>
                    <p class="mt-0.5 text-xl font-extrabold tight text-stone-900"><?= $totalReports ?></p>
                </div>
                <div class="min-w-[6rem] flex-1 px-4">
                    <p class="text-[11px] text-stone-500">Dikirim</p>
                    <p class="mt-0.5 text-xl font-extrabold tight text-stone-900"><?= $counts['Dikirim'] ?></p>
                </div>
                <div class="min-w-[6rem] flex-1 px-4">
                    <p class="text-[11px] text-stone-500">Diverifikasi</p>
                    <p class="mt-0.5 text-xl font-extrabold tight text-stone-900"><?= $counts['Diverifikasi'] ?></p>
                </div>
                <div class="min-w-[6rem] flex-1 px-4">
                    <p class="text-[11px] text-stone-500">Diproses</p>
                    <p class="mt-0.5 text-xl font-extrabold tight text-stone-900"><?= $counts['Diproses'] ?></p>
                </div>
                <div class="min-w-[6rem] flex-1 px-4 last:pr-0">
                    <p class="text-[11px] text-stone-500">Selesai</p>
                    <p class="mt-0.5 text-xl font-extrabold tight text-emerald-700"><?= $counts['Selesai'] ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Pengaturan tampilan (satu-satunya tempat sakelar tema) -->
    <section class="glass-panel w-full p-7 rounded-3xl" aria-labelledby="tampilan-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Tampilan</p>
                <h2 id="tampilan-title" class="mt-2 text-xl font-bold">Pengaturan tampilan</h2>
                <p class="mt-1 text-sm text-stone-600">Preferensi ini berlaku di semua halaman dan tersimpan di perangkat ini.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-3 py-1.5 text-[10px] font-bold text-stone-500">
                <i class="fa-solid fa-laptop"></i> Perangkat ini
            </span>
        </div>

        <div class="mt-6 divide-y divide-stone-200/70">
            <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-stone-100 text-stone-700"><i class="fa-solid fa-moon"></i></span>
                    <div>
                        <p id="dark-title" class="text-sm font-bold text-stone-900">Dark Mode</p>
                        <p class="mt-0.5 text-xs text-stone-500">Palet gelap yang nyaman untuk malam hari atau ruangan minim cahaya.</p>
                    </div>
                </div>
                <button type="button" id="toggle-dark" class="sn-switch" role="switch" aria-checked="false" aria-labelledby="dark-title">
                    <span class="sn-switch-track" aria-hidden="true"><span class="sn-switch-knob"></span></span>
                    <span class="sn-switch-label" aria-hidden="true">Nonaktif</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-stone-100 text-stone-700"><i class="fa-solid fa-book-open-reader"></i></span>
                    <div>
                        <p id="reading-title" class="text-sm font-bold text-stone-900">Mode Baca</p>
                        <p class="mt-0.5 text-xs text-stone-500">Jarak baris lebih lega, lebar baca nyaman, dan kontras yang lebih lembut untuk teks panjang.</p>
                    </div>
                </div>
                <button type="button" id="toggle-reading" class="sn-switch" role="switch" aria-checked="false" aria-labelledby="reading-title">
                    <span class="sn-switch-track" aria-hidden="true"><span class="sn-switch-knob"></span></span>
                    <span class="sn-switch-label" aria-hidden="true">Nonaktif</span>
                </button>
            </div>
        </div>

        <p class="mt-4 rounded-xl border border-stone-200/70 bg-white/60 px-4 py-3 text-[11px] leading-relaxed text-stone-500">
            <i class="fa-solid fa-circle-info mr-1 text-emerald-700"></i>
            Pengaturan disimpan di browser ini. Jika memakai perangkat lain, aktifkan kembali dari halaman Profil.
        </p>
    </section>

    <!-- Foto profil -->
    <section class="glass-panel w-full p-7 rounded-3xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Foto profil</h2>
                <p class="mt-1 text-sm text-stone-600">JPG, PNG, atau WEBP maksimal 2 MB. Foto lama diganti otomatis saat unggah baru.</p>
            </div>
            <?php if ($avatarFile): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="delete_avatar">
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-white px-4 py-2 text-[10px] font-bold text-rose-700 transition hover:bg-rose-50">
                        <i class="fa-solid fa-trash"></i> Hapus foto
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <?php if (!$avatarReady): ?>
            <p class="mt-4 text-[11px] text-rose-700">Kolom foto profil belum dapat disiapkan pada database. Hubungi administrator.</p>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data" class="mt-5 w-full max-w-2xl space-y-4">
            <input type="hidden" name="action" value="upload_avatar">
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1" for="avatar">Pilih foto baru</label>
                <div class="sn-dropzone" data-upload-dropzone>
                    <input id="avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only">
                    <label for="avatar" class="sn-drop-inner flex cursor-pointer flex-col items-center gap-2 rounded-2xl border border-dashed border-stone-300 bg-white/70 px-5 py-6 text-center" tabindex="0">
                        <span class="grid h-10 w-10 place-items-center rounded-full bg-emerald-100 text-emerald-800"><i class="fa-solid fa-cloud-arrow-up"></i></span>
                        <span class="text-xs font-bold text-stone-800">Seret foto ke sini atau klik untuk memilih</span>
                        <span class="text-[11px] text-stone-500">JPG, PNG, atau WEBP · maksimal 2 MB</span>
                        <span data-upload-name class="max-w-full truncate text-[11px] font-semibold text-stone-500">Belum ada file dipilih</span>
                    </label>
                    <img data-upload-preview alt="Pratinjau foto profil yang dipilih" class="mt-3 hidden h-24 w-24 rounded-2xl border border-stone-200 object-cover object-center">
                </div>
            </div>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-full bg-[#1c1917] px-5 py-2.5 text-[10px] font-bold text-white transition hover:bg-black">
                <i class="fa-solid fa-upload"></i> Unggah / ganti foto
            </button>
        </form>
    </section>

    <!-- Ubah informasi dasar -->
    <section class="glass-panel w-full p-7 rounded-3xl">
        <div>
            <h2 class="text-xl font-bold">Ubah informasi dasar</h2>
            <p class="mt-1 text-sm text-stone-600">Perbarui nama dan program studi. Email dan peran akun tidak dapat diubah di sini.</p>
        </div>
        <form method="POST" class="mt-6 grid w-full max-w-3xl grid-cols-1 gap-4 md:grid-cols-2">
            <input type="hidden" name="action" value="save_profile">
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1" for="nama">Nama *</label>
                <input id="nama" type="text" name="name" required maxlength="100"
                       value="<?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>"
                       class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 focus:ring-2 focus:ring-emerald-500 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1" for="npm"><?= htmlspecialchars($identityLabel, ENT_QUOTES, 'UTF-8') ?></label>
                <input id="npm" type="text" readonly aria-readonly="true"
                       value="<?= !empty($user['npm']) ? htmlspecialchars($user['npm'], ENT_QUOTES, 'UTF-8') : '' ?>"
                       placeholder="Belum tersedia"
                       class="w-full px-4 py-2.5 rounded-xl bg-stone-100 border border-stone-300 text-xs font-mono text-stone-600 cursor-not-allowed">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1" for="prodi">Program studi</label>
                <select id="prodi" name="prodi" required
                        class="w-full px-4 py-2.5 rounded-xl bg-white/70 border border-stone-300 focus:ring-2 focus:ring-emerald-500 text-xs">
                    <?php if (!spacenest_prodi_is_valid((string) ($user['prodi'] ?? ''))): ?>
                        <option value="" disabled selected>Pilih program studi</option>
                    <?php endif; ?>
                    <?php foreach (spacenest_prodi_catalog() as $prodiLabel => $prodiCode): ?>
                        <option value="<?= htmlspecialchars($prodiLabel, ENT_QUOTES, 'UTF-8') ?>" <?= ($user['prodi'] ?? '') === $prodiLabel ? 'selected' : '' ?>>
                            <?= htmlspecialchars($prodiLabel, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2 flex flex-wrap justify-end gap-3 pt-2">
                <a href="profil.php" class="px-5 py-2.5 rounded-xl bg-white text-stone-700 text-xs font-semibold hover:bg-stone-100 transition">Batal</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1c1917] hover:bg-black text-white font-semibold text-xs transition shadow-md">Simpan perubahan</button>
            </div>
        </form>
    </section>
</div>

<script>
// Sakelar tema terpusat: perbarui atribut <html>, localStorage, dan cookie.
(function () {
    var root = document.documentElement;
    var THEME_KEY = 'spacenest_theme';
    var READING_KEY = 'spacenest_reading';
    var darkButton = document.getElementById('toggle-dark');
    var readingButton = document.getElementById('toggle-reading');

    function saveCookie(name, value) {
        try {
            document.cookie = name + '=' + encodeURIComponent(value) + '; path=/; max-age=31536000; SameSite=Lax';
        } catch (e) {}
    }

    function paint(button, active) {
        if (!button) { return; }
        button.setAttribute('aria-checked', active ? 'true' : 'false');
        var label = button.querySelector('.sn-switch-label');
        if (label) { label.textContent = active ? 'Aktif' : 'Nonaktif'; }
    }

    function sync() {
        paint(darkButton, root.getAttribute('data-theme') === 'dark');
        paint(readingButton, root.getAttribute('data-reading') === 'on');
    }

    function announce() {
        try {
            document.dispatchEvent(new CustomEvent('spacenest:themechange', {
                detail: {
                    theme: root.getAttribute('data-theme'),
                    reading: root.getAttribute('data-reading')
                }
            }));
        } catch (e) {}
    }

    if (darkButton) {
        darkButton.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            root.style.colorScheme = next === 'dark' ? 'dark' : 'light';
            try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
            saveCookie(THEME_KEY, next);
            sync();
            announce();
        });
    }

    if (readingButton) {
        readingButton.addEventListener('click', function () {
            var next = root.getAttribute('data-reading') === 'on' ? 'off' : 'on';
            root.setAttribute('data-reading', next);
            try { localStorage.setItem(READING_KEY, next); } catch (e) {}
            saveCookie(READING_KEY, next);
            sync();
            announce();
        });
    }

    sync();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
