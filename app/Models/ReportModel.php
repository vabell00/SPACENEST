<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportModel extends Model
{
    protected $table            = 'reports';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id', 'facility_name', 'category', 'priority', 'location',
        'description', 'image', 'status', 'created_at',
    ];
    protected $useTimestamps = false;

    public function getByUser(int $userId): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    public function getAllWithReporter(): array
    {
        return $this->select('reports.*, users.name AS reporter_name, users.prodi AS reporter_prodi, users.npm AS reporter_npm, users.user_type AS reporter_user_type')
            ->join('users', 'users.id = reports.user_id')
            ->orderBy('reports.created_at', 'DESC')
            ->findAll();
    }

    public function countByStatusForUser(int $userId): array
    {
        $rows = $this->select('status, COUNT(*) AS total')
            ->where('user_id', $userId)
            ->groupBy('status')
            ->findAll();
        return $this->mapStatusCounts($rows);
    }

    public function countByStatusAll(): array
    {
        $rows = $this->select('status, COUNT(*) AS total')
            ->groupBy('status')
            ->findAll();
        return $this->mapStatusCounts($rows);
    }

    private function mapStatusCounts(array $rows): array
    {
        $out = ['Dikirim' => 0, 'Diverifikasi' => 0, 'Diproses' => 0, 'Selesai' => 0];
        foreach ($rows as $r) {
            $s = (string) ($r['status'] ?? '');
            if (array_key_exists($s, $out)) {
                $out[$s] = (int) $r['total'];
            }
        }
        $out['total'] = array_sum($out);
        return $out;
    }

    public function monthlyTrendForUser(int $userId, int $months = 6): array
    {
        $start = (new \DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');
        $rows = $this->select("DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total", false)
            ->where('user_id', $userId)
            ->where('created_at >=', $start->format('Y-m-d 00:00:00'))
            ->groupBy('ym')
            ->orderBy('ym', 'ASC')
            ->findAll();
        $raw = [];
        foreach ($rows as $r) {
            $raw[(string) $r['ym']] = (int) $r['total'];
        }
        $shortMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $labels = [];
        $values = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->modify('+' . $i . ' months');
            $labels[] = $shortMonths[(int) $m->format('n')] . ' ' . $m->format('Y');
            $values[] = $raw[$m->format('Y-m')] ?? 0;
        }
        return ['labels' => $labels, 'values' => $values];
    }

    public function distribusiPelaporByProdi(): array
    {
        $rows = $this->db->table('reports r')
            ->select("COALESCE(NULLIF(TRIM(u.prodi),''), 'Lainnya') AS prodi, COUNT(r.id) AS total", false)
            ->join('users u', 'u.id = r.user_id')
            ->where('u.role', 'pelapor')
            ->groupBy('prodi')
            ->orderBy('total', 'DESC')
            ->orderBy('prodi', 'ASC')
            ->get()->getResultArray();

        $palette = $this->prodiPalette();
        $fallback = [
            ['#0EA5E9', '#0369A1'], // cyan
            ['#8B5CF6', '#6D28D9'], // violet
            ['#F97316', '#C2410C'], // orange
            ['#EC4899', '#BE185D'], // pink
            ['#78716C', '#57534E'], // stone
        ];
        $fb = 0;
        $labels = $full = $values = $colors = $borders = [];
        $total = 0;
        foreach ($rows as $r) {
            $name = (string) $r['prodi'];
            $key = strtolower(trim($name));
            $codeKey = strtoupper(trim($name));
            $pair = $palette[$key] ?? $palette[$codeKey] ?? $fallback[$fb++ % count($fallback)];
            $short = preg_replace('/^Teknik\s+/u', '', $name) ?: $name;
            $labels[] = $short;
            $full[] = $name;
            $values[] = (int) $r['total'];
            $colors[] = $pair[0];
            $borders[] = $pair[1];
            $total += (int) $r['total'];
        }
        return compact('labels', 'full', 'values', 'colors', 'borders', 'total');
    }

    public function prodiPalette(): array
    {
        // Key by full name lowercase and code uppercase
        $map = [
            // Required by prompt
            ['Teknik Informatika (S1)', 'S1INF', '#22C55E', '#15803D'], // Hijau
            ['Teknik Mesin (S1)',       'S1MSN', '#EF4444', '#B91C1C'], // Merah
            ['Teknik Elektro (S1)',     'S1EKTR','#3B82F6', '#1D4ED8'], // Biru
            ['Teknik Komputer (D3)',    'D3KOM', '#EAB308', '#A16207'], // Kuning
            ['Teknik Sipil (S1)',       'S1SPL', '#6B7280', '#4B5563'], // Abu-abu
            // Other FTST prodi - consistent complements
            ['Teknik Elektro (D3)',     'D3EKTR','#60A5FA', '#2563EB'], // light blue
            ['Teknik Mesin (D3)',       'D3MSN', '#F87171', '#DC2626'], // light red
            ['Teknik Industri (S1)',    'S1IND', '#8B5CF6', '#6D28D9'], // violet
        ];
        $out = [];
        foreach ($map as [$name, $code, $fill, $stroke]) {
            $out[strtolower($name)] = [$fill, $stroke];
            $out[$code] = [$fill, $stroke];
        }
        return $out;
    }

    public function categoryDistribution(): array
    {
        $rows = $this->select('category, COUNT(*) AS total')
            ->groupBy('category')->orderBy('total', 'DESC')->orderBy('category', 'ASC')->findAll();
        $palette = [
            'Hardware/Lab'      => '#1c1917',
            'Jaringan/Internet' => '#2fbf8f',
            'Mebel/Ruangan'     => '#e07a10',
            'Lainnya'           => '#3b82f6',
        ];
        $labels = $values = $colors = [];
        foreach ($rows as $r) {
            $l = (string) $r['category'];
            $labels[] = $l;
            $values[] = (int) $r['total'];
            $colors[] = $palette[$l] ?? '#78716c';
        }
        return ['labels' => $labels, 'values' => $values, 'colors' => $colors, 'total' => array_sum($values)];
    }

    public function hotspotLocations(int $limit = 8): array
    {
        $rows = $this->select('location, COUNT(*) AS total')
            ->where('location IS NOT NULL')
            ->where("TRIM(location) <> ''", null, false)
            ->groupBy('location')
            ->orderBy('total', 'DESC')
            ->orderBy('location', 'ASC')
            ->limit($limit)
            ->findAll();
        $labels = $values = [];
        foreach ($rows as $r) {
            $labels[] = (string) $r['location'];
            $values[] = (int) $r['total'];
        }
        return ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)];
    }

    public function prodiRoleDistribution(): array
    {
        $catalog = spacenest_prodi_catalog();
        $codes = array_values($catalog);
        $fullNames = array_keys($catalog);
        $index = [];
        foreach ($fullNames as $i => $name) { $index[$name] = $i; }
        $student = array_fill(0, count($codes), 0);
        $lecturer = array_fill(0, count($codes), 0);

        $rows = $this->db->table('users u')
            ->select('u.prodi, u.user_type, COUNT(r.id) AS total', false)
            ->join('reports r', 'r.user_id = u.id')
            ->where('u.role', 'pelapor')
            ->groupBy(['u.prodi', 'u.user_type'])
            ->get()->getResultArray();

        $legacyIdx = null;
        foreach ($rows as $r) {
            $prodi = (string) ($r['prodi'] ?? '');
            $idx = $index[$prodi] ?? null;
            if ($idx === null) {
                if ($legacyIdx === null) {
                    $legacyIdx = count($codes);
                    $codes[] = 'Lainnya';
                    $fullNames[] = 'Program studi di luar katalog / akun lama';
                    $student[] = 0; $lecturer[] = 0;
                }
                $idx = $legacyIdx;
            }
            $t = (int) $r['total'];
            if (spacenest_normalize_user_type((string) ($r['user_type'] ?? 'mahasiswa')) === 'dosen') {
                $lecturer[$idx] += $t;
            } else {
                $student[$idx] += $t;
            }
        }
        return [
            'labels' => $codes,
            'fullLabels' => $fullNames,
            'student' => $student,
            'lecturer' => $lecturer,
            'total' => array_sum($student) + array_sum($lecturer),
        ];
    }

    public function getDetailWithReporter(int $id): ?array
    {
        $row = $this->select('reports.*, users.name AS reporter_name, users.email AS reporter_email, users.npm AS reporter_npm, users.user_type AS reporter_user_type')
            ->join('users', 'users.id = reports.user_id')
            ->where('reports.id', $id)
            ->first();
        return $row ?: null;
    }

    public function getStatusLogs(int $reportId): array
    {
        return $this->db->table('status_logs')
            ->where('report_id', $reportId)
            ->orderBy('created_at', 'ASC')
            ->get()->getResultArray();
    }

    public function createWithInitialLog(array $data): int
    {
        $db = $this->db;
        $db->transStart();
        $db->table('reports')->insert($data);
        $reportId = (int) $db->insertID();
        $db->table('status_logs')->insert([
            'report_id'  => $reportId,
            'status'     => 'Dikirim',
            'notes'      => 'Laporan berhasil dibuat oleh pelapor.',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();
        if ($db->transStatus() === false) {
            throw new \RuntimeException('Gagal menyimpan laporan.');
        }
        return $reportId;
    }

    public function listForUser(int $userId, string $status = '', string $search = ''): array
    {
        $b = $this->select('reports.*')->where('user_id', $userId);
        return $this->applyListFilters($b, $status, $search)->orderBy('created_at', 'DESC')->findAll();
    }

    public function listForAdmin(string $status = '', string $search = ''): array
    {
        $b = $this->select('reports.*, users.name AS reporter_name, users.npm AS reporter_npm, users.user_type AS reporter_user_type')
            ->join('users', 'users.id = reports.user_id');
        return $this->applyListFilters($b, $status, $search, true)->orderBy('reports.created_at', 'DESC')->findAll();
    }

    private function applyListFilters($builder, string $status, string $search, bool $joined = false)
    {
        $allowed = ['Dikirim', 'Diverifikasi', 'Diproses', 'Selesai'];
        $statusCol = $joined ? 'reports.status' : 'status';
        if ($status !== '' && in_array($status, $allowed, true)) {
            $builder->where($statusCol, $status);
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $builder->db->escapeLikeString($search) . '%';
            $prefix = $joined ? 'reports.' : '';
            $builder->groupStart()
                ->like($prefix . 'facility_name', $search)
                ->orLike($prefix . 'location', $search)
                ->orLike($prefix . 'category', $search)
                ->orLike($statusCol, $search)
                ->groupEnd();
        }
        return $builder;
    }
}
