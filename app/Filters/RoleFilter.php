<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    /**
     * @param array|string $arguments Comma-separated list of allowed roles, e.g. 'admin,user_manager'
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Skip role filter for admin register (invite-based registration)
        $uri = $request->getUri()->getPath();
        // Handle both /admin/register and /index.php/admin/register
        if (strpos($uri, '/admin/register') !== false) {
            return null;
        }

        $session = session();
        $userRole = (string) $session->get('role');

        if (empty($userRole)) {
            return redirect()->to(site_url('login'));
        }

        $allowedRoles = [];
        if (is_string($arguments)) {
            $allowedRoles = array_map('trim', explode(',', $arguments));
        } elseif (is_array($arguments)) {
            $allowedRoles = $arguments;
        }

        if (empty($allowedRoles)) {
            // No role restriction specified
            return null;
        }

        if (! in_array($userRole, $allowedRoles, true)) {
            // Log the unauthorized access attempt
            log_message('warning', 'Unauthorized access attempt: user {user_id} with role {role} tried to access {uri}', [
                'user_id' => $session->get('user_id'),
                'role'    => $userRole,
                'uri'     => $request->getUri()->getPath(),
            ]);

            // Redirect based on their actual role
            $redirect = match ($userRole) {
                'admin'         => redirect()->to(site_url('admin/dashboard')),
                'user_manager'  => redirect()->to(site_url('user-manager')),
                default         => redirect()->to(site_url('dashboard')),
            };
            return $redirect->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
    }
}