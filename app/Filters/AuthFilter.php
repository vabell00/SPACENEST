<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\RedirectResponse;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Skip auth filter for admin register (invite-based registration)
        $uri = $request->getUri()->getPath();
        // Handle both /admin/register and /index.php/admin/register
        if (strpos($uri, '/admin/register') !== false) {
            log_message('debug', 'AuthFilter SKIPPED for: ' . $uri);
            return null;
        }

        log_message('debug', 'AuthFilter RUNNING for: ' . $uri);
        $session = session();
        $userId = $session->get('user_id');

        if (empty($userId)) {
            return redirect()->to(site_url('login'))->with('redirect_url', current_url(true));
        }

        // Validate token_version against database
        $model = new \App\Models\UserModel();
        $user = $model->getForSessionValidation((int) $userId);

        if (! $user) {
            $session->destroy();
            return redirect()->to(site_url('login'))->with('error', 'Akun tidak ditemukan. Silakan login kembali.');
        }

        // Check account status
        if ($user['status'] !== 'active') {
            $session->destroy();
            $msg = match ($user['status']) {
                'pending'     => 'Akun Anda belum diverifikasi. Silakan tunggu persetujuan admin.',
                'suspended'   => 'Akun Anda telah dibekukan. Hubungi administrator.',
                'rejected'    => 'Akun Anda ditolak. Hubungi administrator untuk informasi lebih lanjut.',
                default       => 'Akun tidak aktif.',
            };
            return redirect()->to(site_url('login'))->with('error', $msg);
        }

        // Check token_version
        $sessionTokenVersion = (int) ($session->get('token_version') ?? 0);
        $dbTokenVersion = (int) ($user['token_version'] ?? 0);

        if ($sessionTokenVersion !== $dbTokenVersion) {
            $session->destroy();
            return redirect()->to(site_url('login'))->with('error', 'Sesi telah dicabut. Silakan login kembali.');
        }

        // All good - user data available in session
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
    }
}