<?php

namespace App\Controllers;

class Panduan extends BaseController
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

        return view('panduan/index', [
            'title'     => 'Panduan Laporan - SPACENEST FTST',
            'page'      => 'panduan_laporan.php',
            'bodyClass' => 'min-h-screen bg-stone-50',
            'name'      => (string) $session->get('name'),
            'role'      => (string) $session->get('role'),
        ]);
    }
}
