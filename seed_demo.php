<?php
/**
 * SPACENEST — seeder data demo (khusus CLI).
 *
 * Menyiapkan data contoh yang beragam untuk chart di dashboard pelapor dan
 * admin:
 *   - menghapus akun pelapor lama yang prodinya kosong / di luar 8 prodi FTST,
 *   - membuat 5 akun demo dengan prodi dan peran berbeda,
 *   - membuat laporan fasilitas contoh beserta riwayat statusnya.
 *
 * Jalankan dari folder proyek:
 *   php seed_demo.php
 *
 * Skrip ini idempoten: menjalankannya ulang akan menyegarkan data demo tanpa
 * membuat duplikat. Hanya boleh dijalankan dari CLI, bukan dari browser.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: skrip ini hanya boleh dijalankan dari CLI.\n");
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

const SPACENEST_DEMO_PASSWORD = 'Spacenest#2026';

$catalog = spacenest_prodi_catalog();
$validProdis = array_keys($catalog);
$prodiPlaceholders = implode(', ', array_fill(0, count($validProdis), '?'));

$demoAccounts = [
    ['name' => 'Alya Prameswari', 'npm' => '24010000000001', 'user_type' => 'mahasiswa', 'prodi' => 'Teknik Informatika (S1)'],
    ['name' => 'Bagas Herlambang', 'npm' => '24010000000002', 'user_type' => 'mahasiswa', 'prodi' => 'Teknik Mesin (S1)'],
    ['name' => 'Dr. Candra Wijaya, S.T., M.T.', 'npm' => '0712345678', 'user_type' => 'dosen', 'prodi' => 'Teknik Elektro (S1)'],
    ['name' => 'Dinda Ayu Lestari', 'npm' => '24010000000003', 'user_type' => 'mahasiswa', 'prodi' => 'Teknik Sipil (S1)'],
    ['name' => 'Eko Nurcahyo, S.Kom., M.Kom.', 'npm' => '1987654321', 'user_type' => 'dosen', 'prodi' => 'Teknik Komputer (D3)'],
];

// Validasi katalog agar seeder tidak pernah menulis prodi di luar FTST.
foreach ($demoAccounts as $account) {
    if (!spacenest_prodi_is_valid($account['prodi'])) {
        throw new RuntimeException('Prodi demo tidak ada di katalog FTST: ' . $account['prodi']);
    }
    if (!spacenest_identity_is_valid($account['user_type'], $account['npm'])) {
        throw new RuntimeException('Identitas demo tidak valid: ' . $account['npm']);
    }
}

$demoReports = [
    [
        'npm' => '24010000000001', 'facility_name' => 'Proyektor Lab AI tidak menyala',
        'category' => 'Hardware/Lab', 'priority' => 'Tinggi', 'location' => 'Lab AI',
        'description' => 'Proyektor utama di Lab AI tidak menyala saat praktik pagi. Kabel HDMI sudah diganti tetapi layar tetap tidak menampilkan gambar.',
        'status' => 'Selesai', 'created_at' => '2026-07-14 09:20:00',
    ],
    [
        'npm' => '24010000000001', 'facility_name' => 'Koneksi internet Lab AI terputus',
        'category' => 'Jaringan/Internet', 'priority' => 'Tinggi', 'location' => 'Lab AI',
        'description' => 'Koneksi internet di Lab AI terputus sejak pagi sehingga mahasiswa tidak bisa mengakses server praktikum.',
        'status' => 'Diproses', 'created_at' => '2026-10-21 13:45:00',
    ],
    [
        'npm' => '24010000000001', 'facility_name' => 'Stop kontak meja praktikum longgar',
        'category' => 'Hardware/Lab', 'priority' => 'Sedang', 'location' => 'Lab AI',
        'description' => 'Stop kontak pada meja praktikum nomor 4 longgar dan kadang tidak mengalirkan listrik.',
        'status' => 'Diverifikasi', 'created_at' => '2026-11-24 10:10:00',
    ],
    [
        'npm' => '24010000000002', 'facility_name' => 'Mesin bubut bengkel bergetar',
        'category' => 'Hardware/Lab', 'priority' => 'Tinggi', 'location' => 'Bengkel Teknik Mesin',
        'description' => 'Mesin bubut di bengkel bergetar tidak normal saat digunakan dan mengganggu presisi pengerjaan.',
        'status' => 'Diproses', 'created_at' => '2026-08-05 08:30:00',
    ],
    [
        'npm' => '24010000000002', 'facility_name' => 'Kursi kerja bengkel patah',
        'category' => 'Mebel/Ruangan', 'priority' => 'Sedang', 'location' => 'Bengkel Teknik Mesin',
        'description' => 'Salah satu kursi kerja di bengkel patah pada bagian rangka sehingga tidak aman digunakan.',
        'status' => 'Selesai', 'created_at' => '2026-11-15 14:05:00',
    ],
    [
        'npm' => '24010000000002', 'facility_name' => 'Lampu bengkel mati sebagian',
        'category' => 'Lainnya', 'priority' => 'Rendah', 'location' => 'Bengkel Teknik Mesin',
        'description' => 'Lampu di area bengkel bagian belakang mati sehingga pencahayaan kurang saat praktik sore.',
        'status' => 'Dikirim', 'created_at' => '2026-12-01 07:55:00',
    ],
    [
        'npm' => '0712345678', 'facility_name' => 'Osiloskop Lab Elektronika perlu kalibrasi',
        'category' => 'Hardware/Lab', 'priority' => 'Sedang', 'location' => 'Lab Elektronika',
        'description' => 'Hasil pengukuran osiloskop bergeser dari referensi. Perlu kalibrasi ulang sebelum praktikum berikutnya.',
        'status' => 'Diverifikasi', 'created_at' => '2026-09-18 11:00:00',
    ],
    [
        'npm' => '0712345678', 'facility_name' => 'Jaringan ruang dosen lambat',
        'category' => 'Jaringan/Internet', 'priority' => 'Sedang', 'location' => 'Ruang Dosen FTST',
        'description' => 'Akses jaringan di ruang dosen sangat lambat, terutama saat mengunggah dokumen akademik.',
        'status' => 'Selesai', 'created_at' => '2026-11-08 16:20:00',
    ],
    [
        'npm' => '24010000000003', 'facility_name' => 'Atap bocor ruang kelas 201',
        'category' => 'Lainnya', 'priority' => 'Tinggi', 'location' => 'Ruang Kelas FTST 201',
        'description' => 'Air menetes dari plafon ruang kelas 201 saat hujan dan membasahi sebagian meja kuliah.',
        'status' => 'Diproses', 'created_at' => '2026-10-02 10:40:00',
    ],
    [
        'npm' => '24010000000003', 'facility_name' => 'Meja gambar studio goyang',
        'category' => 'Mebel/Ruangan', 'priority' => 'Sedang', 'location' => 'Studio Gambar Teknik Sipil',
        'description' => 'Meja gambar di studio goyang dan sulit dipakai untuk menggambar garis lurus.',
        'status' => 'Dikirim', 'created_at' => '2026-11-28 09:15:00',
    ],
    [
        'npm' => '1987654321', 'facility_name' => 'Komputer Lab IoT tidak booting',
        'category' => 'Hardware/Lab', 'priority' => 'Tinggi', 'location' => 'Lab IoT',
        'description' => 'Tiga unit komputer di Lab IoT tidak bisa booting dan hanya menampilkan layar hitam.',
        'status' => 'Selesai', 'created_at' => '2026-08-22 13:10:00',
    ],
    [
        'npm' => '1987654321', 'facility_name' => 'Switch jaringan Lab IoT error',
        'category' => 'Jaringan/Internet', 'priority' => 'Tinggi', 'location' => 'Lab IoT',
        'description' => 'Lampu indikator switch jaringan Lab IoT berkedip merah dan koneksi perangkat terputus.',
        'status' => 'Diverifikasi', 'created_at' => '2026-11-24 15:30:00',
    ],
];

/**
 * Riwayat status yang wajar untuk setiap laporan demo.
 *
 * @return array<int, array{0:string,1:string,2:string}>
 */
function spacenest_demo_status_logs(string $finalStatus, string $createdAt): array
{
    $logs = [['Dikirim', 'Laporan berhasil dibuat oleh pelapor.', $createdAt]];
    $base = new DateTimeImmutable($createdAt);

    if (in_array($finalStatus, ['Diverifikasi', 'Diproses', 'Selesai'], true)) {
        $logs[] = ['Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', $base->modify('+1 day')->format('Y-m-d H:i:s')];
    }
    if (in_array($finalStatus, ['Diproses', 'Selesai'], true)) {
        $logs[] = ['Diproses', 'Tim teknis mulai menangani laporan.', $base->modify('+2 days')->format('Y-m-d H:i:s')];
    }
    if ($finalStatus === 'Selesai') {
        $logs[] = ['Selesai', 'Perbaikan selesai dan fasilitas siap digunakan.', $base->modify('+4 days')->format('Y-m-d H:i:s')];
    }

    return $logs;
}

$pdo->beginTransaction();
try {
    // Bersihkan akun pelapor lama yang tidak lagi masuk katalog 8 prodi FTST.
    $legacyStmt = $pdo->prepare(
        "SELECT id, name, npm, prodi FROM users
         WHERE role = 'pelapor'
           AND (prodi IS NULL OR TRIM(prodi) = '' OR prodi NOT IN ($prodiPlaceholders))
         ORDER BY id"
    );
    $legacyStmt->execute($validProdis);
    $legacyAccounts = $legacyStmt->fetchAll();

    if ($legacyAccounts) {
        $legacyIds = array_map(static fn(array $row): int => (int) $row['id'], $legacyAccounts);
        $legacyPlaceholders = implode(', ', array_fill(0, count($legacyIds), '?'));

        // Hapus anak dulu agar aman meskipun foreign key cascade dinonaktifkan.
        $pdo->prepare(
            "DELETE FROM status_logs
             WHERE report_id IN (SELECT id FROM reports WHERE user_id IN ($legacyPlaceholders))"
        )->execute($legacyIds);
        $pdo->prepare("DELETE FROM reports WHERE user_id IN ($legacyPlaceholders)")->execute($legacyIds);
        $pdo->prepare("DELETE FROM users WHERE id IN ($legacyPlaceholders)")->execute($legacyIds);
    }

    // Buat / segarkan 5 akun demo dengan password_hash().
    $passwordHash = password_hash(SPACENEST_DEMO_PASSWORD, PASSWORD_DEFAULT);
    $upsertUser = $pdo->prepare(
        "INSERT INTO users (name, npm, user_type, email, password, role, prodi)
         VALUES (?, ?, ?, NULL, ?, 'pelapor', ?)
         ON DUPLICATE KEY UPDATE
             name = VALUES(name),
             user_type = VALUES(user_type),
             password = VALUES(password),
             role = 'pelapor',
             prodi = VALUES(prodi)"
    );
    foreach ($demoAccounts as $account) {
        $upsertUser->execute([
            $account['name'],
            $account['npm'],
            $account['user_type'],
            $passwordHash,
            $account['prodi'],
        ]);
    }

    // Petakan NPM demo ke id user yang baru dibuat/diperbarui.
    $demoNpms = array_column($demoAccounts, 'npm');
    $npmPlaceholders = implode(', ', array_fill(0, count($demoNpms), '?'));
    $idStmt = $pdo->prepare("SELECT id, npm FROM users WHERE npm IN ($npmPlaceholders)");
    $idStmt->execute($demoNpms);
    $userIds = [];
    foreach ($idStmt->fetchAll() as $row) {
        $userIds[(string) $row['npm']] = (int) $row['id'];
    }
    if (count($userIds) !== count($demoNpms)) {
        throw new RuntimeException('Sebagian akun demo gagal dibuat.');
    }

    // Segarkan laporan demo (riwayat status ikut terhapus lewat ON DELETE CASCADE).
    $demoUserIds = array_values($userIds);
    $userPlaceholders = implode(', ', array_fill(0, count($demoUserIds), '?'));
    $pdo->prepare("DELETE FROM reports WHERE user_id IN ($userPlaceholders)")->execute($demoUserIds);

    $insertReport = $pdo->prepare(
        "INSERT INTO reports
            (user_id, facility_name, category, priority, location, description, image, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?)"
    );
    $insertLog = $pdo->prepare(
        "INSERT INTO status_logs (report_id, status, notes, created_at) VALUES (?, ?, ?, ?)"
    );

    foreach ($demoReports as $report) {
        $insertReport->execute([
            $userIds[$report['npm']],
            $report['facility_name'],
            $report['category'],
            $report['priority'],
            $report['location'],
            $report['description'],
            $report['status'],
            $report['created_at'],
        ]);
        $reportId = (int) $pdo->lastInsertId();
        foreach (spacenest_demo_status_logs($report['status'], $report['created_at']) as $log) {
            $insertLog->execute([$reportId, $log[0], $log[1], $log[2]]);
        }
    }

    $pdo->commit();

    echo "Seeder demo selesai.\n";
    echo '- Akun lama dihapus: ' . count($legacyAccounts) . "\n";
    foreach ($legacyAccounts as $legacy) {
        echo '  * #' . $legacy['id'] . ' ' . $legacy['name']
            . ' (prodi: ' . ($legacy['prodi'] === null || $legacy['prodi'] === '' ? 'kosong' : $legacy['prodi']) . ")\n";
    }
    echo '- Akun demo dibuat/diperbarui: ' . count($demoAccounts) . "\n";
    foreach ($demoAccounts as $account) {
        echo '  * ' . $account['name'] . ' — ' . $account['prodi'] . ' — ' . $account['user_type'] . "\n";
    }
    echo '- Laporan demo dibuat: ' . count($demoReports) . "\n";
    echo '- Password semua akun demo: ' . SPACENEST_DEMO_PASSWORD . "\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Seeder gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
