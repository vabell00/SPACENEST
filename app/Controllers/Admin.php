<?php

namespace App\Controllers;

use App\Models\ReportModel;

class Admin extends BaseController
{
    public function dashboard()
    {
        $session = session();
        if (! $session->get('user_id')) {
            return redirect()->to(site_url('login'));
        }
        if ($session->get('role') !== 'admin') {
            return redirect()->to(site_url('dashboard'));
        }

        $model = new ReportModel();
        $reports = $model->getAllWithReporter();
        $status = $model->countByStatusAll();
        $total = (int) $status['total'];
        $rate = $total > 0 ? (int) round(((int) $status['Selesai'] / $total) * 100) : 0;

        $dist = $model->distribusiPelaporByProdi();
        $category = $model->categoryDistribution();
        $hotspot = $model->hotspotLocations(8);
        $prodiRole = $model->prodiRoleDistribution();

        return view('admin/dashboard', [
            'title'     => 'Dashboard Admin - SPACENEST FTST',
            'page'      => 'admin_dashboard.php',
            'bodyClass' => 'min-h-screen bg-stone-50',
            'name'      => (string) $session->get('name'),
            'role'      => (string) $session->get('role'),
            'reports'   => $reports,
            'status'    => $status,
            'rate'      => $rate,
            'dist'      => $dist,
            'category'  => $category,
            'hotspot'   => $hotspot,
            'prodiRole' => $prodiRole,
            'updated'   => $this->request->getGet('updated'),
            'error'     => $this->request->getGet('error'),
        ]);
    }

    public function updateStatus()
    {
        $session = session();
        if (! $session->get('user_id')) {
            return redirect()->to(site_url('login'));
        }
        if ($session->get('role') !== 'admin') {
            return redirect()->to(site_url('dashboard'));
        }

        $reportId = filter_var($this->request->getPost('report_id'), FILTER_VALIDATE_INT);
        $newStatus = (string) $this->request->getPost('status');
        $notes = trim((string) $this->request->getPost('notes'));
        $allowed = ['Dikirim', 'Diverifikasi', 'Diproses', 'Selesai'];

        if (! $reportId || ! in_array($newStatus, $allowed, true)) {
            return redirect()->to(site_url('admin/dashboard?error=invalid'));
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $row = $db->table('reports')->select('id')->where('id', $reportId)->get()->getRowArray();
        if (! $row) {
            $db->transComplete();
            return redirect()->to(site_url('admin/dashboard?error=missing'));
        }
        $db->table('reports')->where('id', $reportId)->update(['status' => $newStatus]);
        $db->table('status_logs')->insert([
            'report_id' => $reportId,
            'status'    => $newStatus,
            'notes'     => $notes,
            'created_at'=> date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to(site_url('admin/dashboard?error=invalid'));
        }
        return redirect()->to(site_url('admin/dashboard?updated=1'));
    }
}
