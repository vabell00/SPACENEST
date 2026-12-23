<?php

namespace App\Controllers;

class AdminRegister extends BaseController
{
    public function index()
    {
        $session = session();
        $invitePrefill = $this->getInvitePrefill();

        $isAdmin = $this->isAdminSession();
        if (! $isAdmin) {
            if ($invitePrefill === '') {
                return $this->forbiddenInvite();
            }
            $invite = $this->findValidInvite($invitePrefill);
            if (! $invite) {
                return $this->forbiddenInvite();
            }
            // mark that this session has passed invite gate for this request context
            $session->set('admin_invite_access', true);
        }

        return view('admin/register', $this->viewData([
            'inviteValue' => $invitePrefill,
            'nameValue'   => '',
            'emailValue'  => '',
        ], $isAdmin));
    }

    public function submit()
    {
        $session = session();
        $isAdmin = $this->isAdminSession();
        $invitePrefill = $this->getInvitePrefill();

        // Access gate: admin session or a currently valid invite code
        if (! $isAdmin) {
            $gateCode = $invitePrefill !== '' ? $invitePrefill : trim((string) $this->request->getPost('invite_code'));
            if ($gateCode === '' || ! $this->findValidInvite($gateCode)) {
                return $this->forbiddenInvite();
            }
            $session->set('admin_invite_access', true);
        }

        $name       = trim((string) $this->request->getPost('name'));
        $email      = trim((string) $this->request->getPost('email'));
        $password   = (string) $this->request->getPost('password'); // do not trim
        $inviteCode = trim((string) $this->request->getPost('invite_code'));

        $data = $this->viewData([
            'inviteValue' => '', // never re-display raw token after submit
            'nameValue'   => $name,
            'emailValue'  => $email,
            'error'       => '',
            'success'     => '',
        ], $isAdmin);

        $passwordLength = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);

        if ($name === '' || $email === '' || $inviteCode === '' || $password === '') {
            $data['error'] = 'Semua kolom wajib diisi.';
            return view('admin/register', $data);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $data['error'] = 'Format email tidak valid.';
            return view('admin/register', $data);
        }
        if ($passwordLength < 8) {
            $data['error'] = 'Kata sandi minimal 8 karakter.';
            return view('admin/register', $data);
        }

        $tokenHash = hash('sha256', trim($inviteCode));
        $db = \Config\Database::connect();

        $db->transBegin();
        try {
            // Lock invite row to prevent reuse race
            $now = date('Y-m-d H:i:s');
            $inviteRow = $db->query(
                "SELECT id FROM admin_invites WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? FOR UPDATE",
                [$tokenHash, $now]
            )->getRowArray();

            if (! $inviteRow) {
                $db->transRollback();
                $data['error'] = 'Kode undangan tidak valid, sudah terpakai, atau sudah kedaluwarsa.';
                return view('admin/register', $data);
            }

            // Lock/check duplicate email
            $existing = $db->query("SELECT id FROM users WHERE email = ? FOR UPDATE", [$email])->getRowArray();
            if ($existing) {
                $db->transRollback();
                $data['error'] = 'Email sudah terdaftar. Silakan gunakan email lain.';
                return view('admin/register', $data);
            }

            $now = date('Y-m-d H:i:s');
            $db->table('users')->insert([
                'name'          => $name,
                'email'         => $email,
                'password'      => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'admin',
                'prodi'         => null,
                'user_type'     => 'mahasiswa',
                'status'        => 'active',
                'token_version' => 0,
                'created_at'    => $now,
            ]);

            $db->table('admin_invites')->where('id', (int) $inviteRow['id'])->update([
                'used_at' => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                $data['error'] = 'Terjadi kesalahan saat mendaftar akun admin. Silakan coba lagi.';
                return view('admin/register', $data);
            }

            $db->transCommit();
            $session->remove('admin_invite_access');

            return redirect()->to(site_url('login'))->with('success', 'Pendaftaran Admin FTST berhasil. Silakan masuk.');
        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                // transBegin may still be active
            }
            try { $db->transRollback(); } catch (\Throwable $e2) { /* ignore */ }
            log_message('error', 'Admin register error: {msg}', ['msg' => $e->getMessage()]);
            $data['error'] = 'Terjadi kesalahan saat mendaftar akun admin. Silakan coba lagi.';
            return view('admin/register', $data);
        }
    }

    private function isAdminSession(): bool
    {
        $session = session();
        return ! empty($session->get('user_id')) && $session->get('role') === 'admin';
    }

    private function getInvitePrefill(): string
    {
        $invite = $this->request->getGet('invite');
        if (is_string($invite) && trim($invite) !== '') {
            return trim($invite);
        }
        $post = $this->request->getPost('invite_code');
        if (is_string($post) && trim($post) !== '') {
            return trim($post);
        }
        return '';
    }

    private function findValidInvite(string $rawToken): ?array
    {
        $tokenHash = hash('sha256', trim($rawToken));
        $now = date('Y-m-d H:i:s');
        $db = \Config\Database::connect();
        $row = $db->query(
            "SELECT id, expires_at FROM admin_invites WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? LIMIT 1",
            [$tokenHash, $now]
        )->getRowArray();
        return $row ?: null;
    }

    private function forbiddenInvite()
    {
        // Clear stale gate
        session()->remove('admin_invite_access');
        return service('response')
            ->setStatusCode(403)
            ->setBody(view('admin/register_forbidden', [
                'title' => 'Akses Ditolak - SPACENEST FTST',
            ]));
    }

    private function viewData(array $overrides = [], bool $isAdminSession = false): array
    {
        return array_merge([
            'title'          => 'Daftar Akun Admin FTST - SPACENEST FTST',
            'page'           => 'admin_register.php',
            'bodyClass'      => 'min-h-screen bg-stone-50',
            'name'           => (string) session()->get('name'),
            'role'           => (string) session()->get('role'),
            'isAdminSession' => $isAdminSession,
            'error'          => '',
            'success'        => '',
            'inviteValue'    => '',
            'nameValue'      => '',
            'emailValue'     => '',
        ], $overrides);
    }
}
