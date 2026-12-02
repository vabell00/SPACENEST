<?php

namespace App\Controllers;

class AdminInvite extends BaseController
{
    public function index()
    {
        $guard = $this->guardAdmin();
        if ($guard !== null) return $guard;

        return view('admin/invite', [
            'title' => 'Kode Undangan Admin - SPACENEST FTST',
            'page'  => 'admin_invite.php',
            'bodyClass' => 'min-h-screen bg-stone-50',
            'name'  => (string) session()->get('name'),
            'error' => '',
            'generatedToken' => '',
            'generatedExp' => '',
            'registrationLink' => '',
        ]);
    }

    public function generate()
    {
        $guard = $this->guardAdmin();
        if ($guard !== null) return $guard;

        $data = [
            'title' => 'Kode Undangan Admin - SPACENEST FTST',
            'page'  => 'admin_invite.php',
            'bodyClass' => 'min-h-screen bg-stone-50',
            'name'  => (string) session()->get('name'),
            'error' => '',
            'generatedToken' => '',
            'generatedExp' => '',
            'registrationLink' => '',
        ];

        try {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = (new \DateTime('+15 minutes'))->format('Y-m-d H:i:s');
            $adminId = (int) session()->get('user_id');
            $db = \Config\Database::connect();
            $db->table('admin_invites')->insert([
                'token_hash' => $tokenHash,
                'created_by' => $adminId,
                'expires_at' => $expiresAt,
            ]);
            $data['generatedToken'] = $rawToken;
            $data['generatedExp'] = $expiresAt;
            $base = rtrim(base_url(), '/');
            $data['registrationLink'] = $base . '/admin/register?invite=' . rawurlencode($rawToken);
        } catch (\Throwable $e) {
            log_message('error', 'Invite generate error: {msg}', ['msg' => $e->getMessage()]);
            $data['error'] = 'Terjadi kesalahan sistem saat membuat kode undangan.';
        }

        return view('admin/invite', $data);
    }

    private function guardAdmin()
    {
        $session = session();
        if (! $session->get('user_id')) {
            return redirect()->to(site_url('login'));
        }
        if ($session->get('role') !== 'admin') {
            return redirect()->to(site_url('dashboard'));
        }
        return null;
    }
}
