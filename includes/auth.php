<?php
/**
 * SPACENEST — helper autentikasi terpusat.
 *
 * File ini hanya mendefinisikan fungsi dan konstanta. Tidak ada output dan
 * tidak membuka koneksi database sendiri, sehingga aman di-include oleh
 * halaman yang ingin tetap ringan saat pertama dibuka.
 */

if (!defined('SPACENEST_AUTH_MAX_FAILURES')) {
    define('SPACENEST_AUTH_MAX_FAILURES', 3);
}
if (!defined('SPACENEST_AUTH_COOLDOWN_SECONDS')) {
    define('SPACENEST_AUTH_COOLDOWN_SECONDS', 300); // 5 menit
}
if (!defined('SPACENEST_PASSWORD_MIN_LENGTH')) {
    define('SPACENEST_PASSWORD_MIN_LENGTH', 8);
}
if (!defined('SPACENEST_PASSWORD_RESET_TTL')) {
    define('SPACENEST_PASSWORD_RESET_TTL', 600); // 10 menit
}

if (!function_exists('spacenest_strlen')) {
    function spacenest_strlen(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}

if (!function_exists('spacenest_prodi_catalog')) {
    /**
     * Katalog tunggal 8 program studi FTST beserta kode aksesnya.
     * Key = nilai yang disimpan di users.prodi, value = kode akses.
     *
     * @return array<string, string>
     */
    function spacenest_prodi_catalog(): array
    {
        return [
            'Teknik Informatika (S1)' => 'S1INF',
            'Teknik Elektro (S1)'      => 'S1EKTR',
            'Teknik Elektro (D3)'      => 'D3EKTR',
            'Teknik Mesin (S1)'        => 'S1MSN',
            'Teknik Mesin (D3)'        => 'D3MSN',
            'Teknik Sipil (S1)'        => 'S1SPL',
            'Teknik Komputer (D3)'     => 'D3KOM',
            'Teknik Industri (S1)'     => 'S1IND',
        ];
    }
}

if (!function_exists('spacenest_prodi_is_valid')) {
    function spacenest_prodi_is_valid(string $prodi): bool
    {
        return array_key_exists($prodi, spacenest_prodi_catalog());
    }
}

if (!function_exists('spacenest_user_types')) {
    /**
     * Jenis pendaftar pelapor. Dipisahkan dari kolom role (pelapor/admin).
     *
     * @return array<string, string>
     */
    function spacenest_user_types(): array
    {
        return [
            'mahasiswa' => 'Mahasiswa',
            'dosen'     => 'Dosen',
        ];
    }
}

if (!function_exists('spacenest_normalize_user_type')) {
    function spacenest_normalize_user_type(string $type): string
    {
        return strtolower(trim($type));
    }
}

if (!function_exists('spacenest_user_type_is_valid')) {
    function spacenest_user_type_is_valid(string $type): bool
    {
        return array_key_exists(spacenest_normalize_user_type($type), spacenest_user_types());
    }
}

if (!function_exists('spacenest_user_type_label')) {
    function spacenest_user_type_label(string $type): string
    {
        $types = spacenest_user_types();
        $normalized = spacenest_normalize_user_type($type);
        return $types[$normalized] ?? $types['mahasiswa'];
    }
}

if (!function_exists('spacenest_identity_label')) {
    function spacenest_identity_label(string $userType): string
    {
        return spacenest_normalize_user_type($userType) === 'dosen'
            ? 'NIDN / Nomor Induk Dosen'
            : 'NPM';
    }
}

if (!function_exists('spacenest_identity_short_label')) {
    function spacenest_identity_short_label(string $userType): string
    {
        return spacenest_normalize_user_type($userType) === 'dosen' ? 'NIDN' : 'NPM';
    }
}

if (!function_exists('spacenest_access_code_for')) {
    function spacenest_access_code_for(string $prodi, string $userType = 'mahasiswa'): ?string
    {
        $catalog = spacenest_prodi_catalog();
        if (!isset($catalog[$prodi])) {
            return null;
        }

        $code = $catalog[$prodi];
        return spacenest_normalize_user_type($userType) === 'dosen' ? $code . 'DOSEN' : $code;
    }
}

if (!function_exists('spacenest_normalize_access_code')) {
    function spacenest_normalize_access_code(string $code): string
    {
        return strtoupper(trim($code));
    }
}

if (!function_exists('spacenest_access_code_matches')) {
    function spacenest_access_code_matches(string $prodi, string $code, string $userType = 'mahasiswa'): bool
    {
        $expected = spacenest_access_code_for($prodi, $userType);
        if ($expected === null) {
            return false;
        }

        return hash_equals($expected, spacenest_normalize_access_code($code));
    }
}

if (!function_exists('spacenest_npm_is_valid')) {
    function spacenest_npm_is_valid(string $npm): bool
    {
        // NPM mahasiswa wajib tepat 14 digit angka.
        return preg_match('/^[0-9]{14}$/', $npm) === 1;
    }
}

if (!function_exists('spacenest_identity_is_valid')) {
    function spacenest_identity_is_valid(string $userType, string $identity): bool
    {
        if (spacenest_normalize_user_type($userType) === 'dosen') {
            // NIDN umumnya 10 digit; beri ruang untuk nomor induk lain yang wajar.
            return preg_match('/^[0-9]{8,20}$/', $identity) === 1;
        }

        return spacenest_npm_is_valid($identity);
    }
}

if (!function_exists('spacenest_password_error')) {
    function spacenest_password_error(string $password, string $label = 'Kata sandi'): string
    {
        if ($password === '' || trim($password) === '') {
            return $label . ' wajib diisi.';
        }

        $missing = [];
        if (spacenest_strlen($password) < SPACENEST_PASSWORD_MIN_LENGTH) {
            $missing[] = 'minimal ' . SPACENEST_PASSWORD_MIN_LENGTH . ' karakter';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $missing[] = 'huruf kapital';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $missing[] = 'huruf kecil';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $missing[] = 'angka';
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $missing[] = 'simbol/karakter khusus';
        }

        if ($missing) {
            return $label . ' belum memenuhi syarat: ' . implode(', ', $missing) . '.';
        }

        return '';
    }
}

/* -------------------------------------------------------------------------
 * CSRF
 * ---------------------------------------------------------------------- */

if (!function_exists('spacenest_csrf_token')) {
    function spacenest_csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('spacenest_csrf_verify')) {
    function spacenest_csrf_verify(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $expected = $_SESSION['csrf_token'] ?? '';
        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }
}

if (!function_exists('spacenest_csrf_input')) {
    function spacenest_csrf_input(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(spacenest_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('spacenest_csrf_rotate')) {
    function spacenest_csrf_rotate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['csrf_token']);
        }
    }
}

/* -------------------------------------------------------------------------
 * Rate limit (disimpan di tabel auth_attempts)
 * ---------------------------------------------------------------------- */

if (!function_exists('spacenest_auth_client_ip')) {
    function spacenest_auth_client_ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return is_string($ip) && $ip !== '' ? $ip : 'unknown';
    }
}

if (!function_exists('spacenest_auth_identifier_hash')) {
    function spacenest_auth_identifier_hash(string $context, string $identifier): string
    {
        $normalized = strtolower(trim($identifier));
        return hash('sha256', 'spacenest|' . $context . '|' . $normalized);
    }
}

if (!function_exists('spacenest_auth_ip_hash')) {
    function spacenest_auth_ip_hash(): string
    {
        return hash('sha256', 'spacenest|ip|' . spacenest_auth_client_ip());
    }
}

if (!function_exists('spacenest_auth_rate_status')) {
    /**
     * @return array{blocked: bool, attempts: int, retry_after: int}
     */
    function spacenest_auth_rate_status(PDO $pdo, string $context, string $identifier): array
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS attempts, MIN(attempted_at) AS first_attempt
             FROM auth_attempts
             WHERE context = ? AND identifier_hash = ? AND ip_hash = ?
               AND attempted_at >= (NOW() - INTERVAL ' . (int) SPACENEST_AUTH_COOLDOWN_SECONDS . ' SECOND)'
        );
        $stmt->execute([
            $context,
            spacenest_auth_identifier_hash($context, $identifier),
            spacenest_auth_ip_hash(),
        ]);
        $row = $stmt->fetch();
        $attempts = (int) ($row['attempts'] ?? 0);

        $retryAfter = 0;
        if ($attempts >= SPACENEST_AUTH_MAX_FAILURES && !empty($row['first_attempt'])) {
            $first = strtotime((string) $row['first_attempt']);
            if ($first !== false) {
                $retryAfter = max(1, ($first + SPACENEST_AUTH_COOLDOWN_SECONDS) - time());
            } else {
                $retryAfter = SPACENEST_AUTH_COOLDOWN_SECONDS;
            }
        }

        return [
            'blocked'     => $attempts >= SPACENEST_AUTH_MAX_FAILURES,
            'attempts'    => $attempts,
            'retry_after' => $retryAfter,
        ];
    }
}

if (!function_exists('spacenest_auth_record_failure')) {
    function spacenest_auth_record_failure(PDO $pdo, string $context, string $identifier): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO auth_attempts (context, identifier_hash, ip_hash, attempted_at)
             VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([
            $context,
            spacenest_auth_identifier_hash($context, $identifier),
            spacenest_auth_ip_hash(),
        ]);

        // Bersihkan riwayat lama sekali-sekali agar tabel tidak membengkak.
        if (mt_rand(1, 20) === 1) {
            try {
                $pdo->exec('DELETE FROM auth_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
            } catch (Throwable $e) {
                error_log('SPACENEST auth_attempts prune failed: ' . $e->getMessage());
            }
        }
    }
}

if (!function_exists('spacenest_auth_clear_failures')) {
    function spacenest_auth_clear_failures(PDO $pdo, string $context, string $identifier): void
    {
        $stmt = $pdo->prepare(
            'DELETE FROM auth_attempts
             WHERE context = ? AND identifier_hash = ? AND ip_hash = ?'
        );
        $stmt->execute([
            $context,
            spacenest_auth_identifier_hash($context, $identifier),
            spacenest_auth_ip_hash(),
        ]);
    }
}

if (!function_exists('spacenest_auth_cooldown_message')) {
    function spacenest_auth_cooldown_message(int $retryAfter): string
    {
        $retryAfter = max(1, $retryAfter);
        $minutes = max(1, (int) ceil($retryAfter / 60));
        return 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . $minutes . ' menit.';
    }
}

/* -------------------------------------------------------------------------
 * Migrasi skema auth ringan (idempoten)
 * ---------------------------------------------------------------------- */

if (!function_exists('spacenest_ensure_auth_schema')) {
    /**
     * Menyiapkan kolom npm, jenis pendaftar, unique index NPM, email nullable,
     * dan tabel auth_attempts pada database lama. Aman dipanggil berulang kali.
     */
    function spacenest_ensure_auth_schema(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS auth_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                context VARCHAR(40) NOT NULL,
                identifier_hash CHAR(64) NOT NULL,
                ip_hash CHAR(64) NOT NULL,
                attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_auth_attempts_lookup (context, identifier_hash, ip_hash, attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'npm'")->fetch()) {
            $pdo->exec("ALTER TABLE users ADD COLUMN npm VARCHAR(20) DEFAULT NULL AFTER name");
        }

        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'user_type'")->fetch()) {
            $pdo->exec(
                "ALTER TABLE users
                 ADD COLUMN user_type ENUM('mahasiswa', 'dosen') NOT NULL DEFAULT 'mahasiswa' AFTER npm"
            );
        }

        $indexStmt = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'uq_users_npm'");
        if (!$indexStmt->fetch()) {
            $duplicate = $pdo->query(
                'SELECT npm FROM users WHERE npm IS NOT NULL GROUP BY npm HAVING COUNT(*) > 1 LIMIT 1'
            )->fetchColumn();
            if ($duplicate === false) {
                $pdo->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_npm (npm)');
            } else {
                error_log('SPACENEST auth migration: unique NPM index dilewati karena ada NPM duplikat.');
            }
        }

        $emailColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch();
        if ($emailColumn && strtoupper((string) $emailColumn['Null']) !== 'YES') {
            $pdo->exec('ALTER TABLE users MODIFY email VARCHAR(100) NULL');
        }

        $done = true;
    }
}
