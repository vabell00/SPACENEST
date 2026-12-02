<?php

declare(strict_types=1);

/**
 * SPACENEST helper - katalog prodi, validasi, CSRF/rate limit, dan utilitas auth.
 * Digunakan oleh modul autentikasi CodeIgniter 4.
 */

if (!defined('SPACENEST_AUTH_MAX_FAILURES')) {
    define('SPACENEST_AUTH_MAX_FAILURES', 3);
}
if (!defined('SPACENEST_AUTH_COOLDOWN_SECONDS')) {
    define('SPACENEST_AUTH_COOLDOWN_SECONDS', 300);
}
if (!defined('SPACENEST_PASSWORD_MIN_LENGTH')) {
    define('SPACENEST_PASSWORD_MIN_LENGTH', 8);
}
if (!defined('SPACENEST_PASSWORD_RESET_TTL')) {
    define('SPACENEST_PASSWORD_RESET_TTL', 600);
}

if (!function_exists('spacenest_strlen')) {
    function spacenest_strlen(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}

if (!function_exists('spacenest_prodi_catalog')) {
    /** @return array<string, string> */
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
    /** @return array<string, string> */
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
        return preg_match('/^[0-9]{14}$/', $npm) === 1;
    }
}

if (!function_exists('spacenest_identity_is_valid')) {
    function spacenest_identity_is_valid(string $userType, string $identity): bool
    {
        if (spacenest_normalize_user_type($userType) === 'dosen') {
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

if (!function_exists('spacenest_auth_client_ip')) {
    function spacenest_auth_client_ip(): string
    {
        $request = service('request');
        $ip = $request ? $request->getIPAddress() : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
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

if (!function_exists('spacenest_auth_db')) {
    function spacenest_auth_db()
    {
        return \Config\Database::connect();
    }
}

if (!function_exists('spacenest_auth_rate_status')) {
    /** @return array{blocked: bool, attempts: int, retry_after: int} */
    function spacenest_auth_rate_status(string $context, string $identifier): array
    {
        $db = spacenest_auth_db();
        $cutoff = date('Y-m-d H:i:s', time() - SPACENEST_AUTH_COOLDOWN_SECONDS);
        $row = $db->table('auth_attempts')
            ->select('COUNT(*) AS attempts, MIN(attempted_at) AS first_attempt')
            ->where('context', $context)
            ->where('identifier_hash', spacenest_auth_identifier_hash($context, $identifier))
            ->where('ip_hash', spacenest_auth_ip_hash())
            ->where('attempted_at >=', $cutoff)
            ->get()->getRowArray();

        $attempts = (int) ($row['attempts'] ?? 0);
        $retryAfter = 0;
        if ($attempts >= SPACENEST_AUTH_MAX_FAILURES && !empty($row['first_attempt'])) {
            $first = strtotime((string) $row['first_attempt']);
            $retryAfter = $first !== false
                ? max(1, ($first + SPACENEST_AUTH_COOLDOWN_SECONDS) - time())
                : SPACENEST_AUTH_COOLDOWN_SECONDS;
        }

        return [
            'blocked'     => $attempts >= SPACENEST_AUTH_MAX_FAILURES,
            'attempts'    => $attempts,
            'retry_after' => $retryAfter,
        ];
    }
}

if (!function_exists('spacenest_auth_record_failure')) {
    function spacenest_auth_record_failure(string $context, string $identifier): void
    {
        $db = spacenest_auth_db();
        $db->table('auth_attempts')->insert([
            'context'         => $context,
            'identifier_hash' => spacenest_auth_identifier_hash($context, $identifier),
            'ip_hash'         => spacenest_auth_ip_hash(),
            'attempted_at'    => date('Y-m-d H:i:s'),
        ]);

        if (mt_rand(1, 20) === 1) {
            try {
                $db->table('auth_attempts')
                    ->where('attempted_at <', date('Y-m-d H:i:s', time() - 86400))
                    ->delete();
            } catch (\Throwable $e) {
                log_message('error', 'SPACENEST auth_attempts prune failed: {msg}', ['msg' => $e->getMessage()]);
            }
        }
    }
}

if (!function_exists('spacenest_auth_clear_failures')) {
    function spacenest_auth_clear_failures(string $context, string $identifier): void
    {
        spacenest_auth_db()->table('auth_attempts')
            ->where('context', $context)
            ->where('identifier_hash', spacenest_auth_identifier_hash($context, $identifier))
            ->where('ip_hash', spacenest_auth_ip_hash())
            ->delete();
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
