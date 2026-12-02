<?php

namespace App\Controllers;

use App\Models\ReportModel;

class Laporan extends BaseController
{
    private array $categories = ['Hardware/Lab', 'Jaringan/Internet', 'Mebel/Ruangan', 'Lainnya'];
    private array $priorities = ['Rendah', 'Sedang', 'Tinggi'];
    private array $statuses   = ['Dikirim', 'Diverifikasi', 'Diproses', 'Selesai'];

    public function buat()
    {
        $guard = $this->guardPelapor();
        if ($guard !== null) return $guard;

        return view('laporan/buat', $this->buatData());
    }

    public function simpan()
    {
        $guard = $this->guardPelapor();
        if ($guard !== null) return $guard;

        $data = $this->buatData();
        $facilityName = trim((string) $this->request->getPost('facility_name'));
        $category     = (string) $this->request->getPost('category');
        $priority     = (string) $this->request->getPost('priority');
        $location     = trim((string) $this->request->getPost('location'));
        $description  = trim((string) $this->request->getPost('description'));

        $data['old'] = compact('facilityName', 'category', 'priority', 'location', 'description');

        $valid = $facilityName !== '' && $location !== '' && $description !== ''
            && in_array($category, $this->categories, true)
            && in_array($priority, $this->priorities, true);

        if (! $valid) {
            $data['error'] = 'Lengkapi semua kolom dan pilih kategori serta prioritas yang valid.';
            return view('laporan/buat', $data);
        }

        $imageName = null;
        $file = $this->request->getFile('image');
        $hasFile = $file && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE;
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE && ! $file->isValid()) {
            $data['error'] = 'Foto gagal diunggah. Pastikan ukuran file tidak melebihi batas server.';
            return view('laporan/buat', $data);
        }

        $uploadDir = FCPATH . 'uploads/reports';
        if ($hasFile) {
            $ext = strtolower($file->getExtension() ?: $file->getClientExtension());
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            $size = $file->getSizeByUnit('mb');
            $mime = (string) $file->getMimeType();
            $tmp = $file->getTempName();
            $isImage = @getimagesize($tmp) !== false;

            if (! in_array($ext, $allowedExt, true) || ! in_array($mime, $allowedMime, true) || ! $isImage || $file->getSize() > 5 * 1024 * 1024) {
                $data['error'] = 'Foto harus JPG, PNG, atau WEBP yang valid dan maksimal 5 MB.';
                return view('laporan/buat', $data);
            }

            if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
                $data['error'] = 'Folder upload tidak dapat dibuat.';
                return view('laporan/buat', $data);
            }

            $imageName = bin2hex(random_bytes(16)) . '.' . $ext;
            if (! $file->move($uploadDir, $imageName)) {
                $data['error'] = 'Foto laporan gagal disimpan.';
                return view('laporan/buat', $data);
            }
        }

        try {
            $model = new ReportModel();
            $reportId = $model->createWithInitialLog([
                'user_id'       => (int) session()->get('user_id'),
                'facility_name' => $facilityName,
                'category'      => $category,
                'priority'      => $priority,
                'location'      => $location,
                'description'   => $description,
                'image'         => $imageName,
                'status'        => 'Dikirim',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            return redirect()->to(site_url('laporan/daftar?msg=created'));
        } catch (\Throwable $e) {
            log_message('error', 'Report create failed: {msg}', ['msg' => $e->getMessage()]);
            if ($imageName && is_file($uploadDir . '/' . $imageName)) {
                @unlink($uploadDir . '/' . $imageName);
            }
            $data['error'] = 'Terjadi kesalahan saat menyimpan laporan. Silakan coba lagi.';
            return view('laporan/buat', $data);
        }
    }

    public function daftar()
    {
        $guard = $this->guardAuth();
        if ($guard !== null) return $guard;

        $session = session();
        $isAdmin = $session->get('role') === 'admin';
        $statusFilter = trim((string) $this->request->getGet('status'));
        if (! in_array($statusFilter, $this->statuses, true)) $statusFilter = '';
        $search = trim((string) $this->request->getGet('q'));

        $model = new ReportModel();
        $reports = $isAdmin
            ? $model->listForAdmin($statusFilter, $search)
            : $model->listForUser((int) $session->get('user_id'), $statusFilter, $search);

        return view('laporan/daftar', [
            'title'        => 'Daftar Laporan - SPACENEST FTST',
            'page'         => 'laporan_daftar.php',
            'bodyClass'    => 'min-h-screen bg-stone-50',
            'name'         => (string) $session->get('name'),
            'role'         => (string) $session->get('role'),
            'isAdmin'      => $isAdmin,
            'reports'      => $reports,
            'statusFilter' => $statusFilter,
            'search'       => $search,
            'statuses'     => $this->statuses,
            'msg'          => (string) $this->request->getGet('msg'),
        ]);
    }

    public function detail($id = null)
    {
        $guard = $this->guardAuth();
        if ($guard !== null) return $guard;

        $id = $id ?? $this->request->getGet('id');
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (! $id) {
            return redirect()->to(site_url('laporan/daftar'));
        }

        $model = new ReportModel();
        $report = $model->getDetailWithReporter((int) $id);
        if (! $report) {
            return redirect()->to(site_url('laporan/daftar'));
        }

        $session = session();
        $isAdmin = $session->get('role') === 'admin';
        $isOwner = (int) $report['user_id'] === (int) $session->get('user_id');
        if (! $isAdmin && ! $isOwner) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Akses ditolak.');
        }

        $logs = $model->getStatusLogs((int) $id);

        return view('laporan/detail', [
            'title'     => 'Detail Laporan - SPACENEST FTST',
            'page'      => 'laporan_detail.php',
            'bodyClass' => 'min-h-screen bg-stone-50',
            'name'      => (string) $session->get('name'),
            'role'      => (string) $session->get('role'),
            'isAdmin'   => $isAdmin,
            'report'    => $report,
            'logs'      => $logs,
        ]);
    }

    private function buatData(): array
    {
        $session = session();
        return [
            'title'      => 'Buat Laporan - SPACENEST FTST',
            'page'       => 'laporan_buat.php',
            'bodyClass'  => 'min-h-screen bg-stone-50',
            'name'       => (string) $session->get('name'),
            'role'       => (string) $session->get('role'),
            'categories' => $this->categories,
            'priorities' => $this->priorities,
            'error'      => '',
            'old'        => [
                'facilityName' => '',
                'category'     => 'Hardware/Lab',
                'priority'     => 'Sedang',
                'location'     => '',
                'description'  => '',
            ],
        ];
    }

    private function guardPelapor()
    {
        $session = session();
        if (! $session->get('user_id')) return redirect()->to(site_url('login'));
        if ($session->get('role') === 'admin') return redirect()->to(site_url('admin/dashboard'));
        if ($session->get('role') !== 'pelapor') return redirect()->to(site_url('login'));
        return null;
    }

    private function guardAuth()
    {
        $session = session();
        if (! $session->get('user_id')) return redirect()->to(site_url('login'));
        return null;
    }
}
