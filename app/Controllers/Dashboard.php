<?php

namespace App\Controllers;

use App\Models\ReportModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $session = session();
        if (! $session->get('user_id')) {
            return redirect()->to(site_url('login'));
        }
        if ($session->get('role') === 'admin') {
            return redirect()->to(site_url('admin/dashboard'));
        }

        $userId = (int) $session->get('user_id');
        $reportsModel = new ReportModel();
        $reports = $reportsModel->getByUser($userId);
        $status = $reportsModel->countByStatusForUser($userId);
        $trend = $reportsModel->monthlyTrendForUser($userId, 6);

        $total = (int) $status['total'];
        $selesai = (int) $status['Selesai'];
        $rate = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;

        $latest = array_slice($reports, 0, 6);

        return view('dashboard/pelapor', [
            'title'         => 'Dashboard Pelapor - SPACENEST FTST',
            'page'          => 'dashboard.php',
            'bodyClass'     => 'min-h-screen bg-stone-50',
            'name'          => (string) $session->get('name'),
            'userType'      => (string) $session->get('user_type'),
            'prodi'         => (string) $session->get('prodi'),
            'role'          => (string) $session->get('role'),
            'reports'       => $reports,
            'latestReports' => $latest,
            'status'        => $status,
            'rate'          => $rate,
            'trend'         => $trend,
        ]);
    }
}
