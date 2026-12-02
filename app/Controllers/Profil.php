<?php

namespace App\Controllers;

use App\Models\ReportModel;

class Profil extends BaseController
{
    public function index()
    {
        $guard = $this->guardPelapor();
        if ($guard !== null) return $guard;
        return view('profil/index', $this->buildData());
    }

    public function simpan()
    {
        $guard = $this->guardPelapor();
        if ($guard !== null) return $guard;
        $data = $this->buildData();
        $name = trim((string) $this->request->getPost('name'));
        $prodi = trim((string) $this->request->getPost('prodi'));

        $len = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($name === '' || $len > 100) {
            $data['errors'][] = 'Nama wajib diisi dan maksimal 100 karakter.';
        }
        if (! spacenest_prodi_is_valid($prodi)) {
            $data['errors'][] = 'Pilih program studi dari daftar yang tersedia.';
        }

        if (empty($data['errors'])) {
            $db = \Config\Database::connect();
            $db->table('users')->where('id', (int) session()->get('user_id'))->where('role', 'pelapor')->update([
                'name' => $name,
                'prodi' => $prodi,
            ]);
            session()->set('name', $name);
            session()->set('prodi', $prodi);
            $data = $this->buildData();
            $data['feedback'] = 'Profil berhasil diperbarui.';
        } else {
            $data['user']['name'] = $name;
            $data['user']['prodi'] = $prodi;
        }
        return view('profil/index', $data);
    }

    public function avatar()
    {
        $guard = $this->guardPelapor();
        if ($guard !== null) return $guard;
        $data = $this->buildData();

        if (! $data['avatarReady']) {
            $data['errors'][] = 'Fitur foto profil belum tersedia pada database.';
            return view('profil/index', $data);
        }

        $file = $this->request->getFile('avatar');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            $data['errors'][] = 'Pilih foto profil terlebih dahulu.';
            return view('profil/index', $data);
        }
        if (! $file->isValid()) {
            $data['errors'][] = 'Foto gagal diunggah. Pastikan ukuran tidak melebihi batas server.';
            return view('profil/index', $data);
        }

        $ext = strtolower($file->getExtension() ?: $file->getClientExtension());
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        $mime = (string) $file->getMimeType();
        $tmp = $file->getTempName();
        $isImage = @getimagesize($tmp) !== false;

        if (! in_array($ext, $allowedExt, true) || ! in_array($mime, $allowedMime, true) || ! $isImage) {
            $data['errors'][] = 'Foto harus JPG, PNG, atau WEBP yang valid.';
            return view('profil/index', $data);
        }
        if ($file->getSize() > 2 * 1024 * 1024) {
            $data['errors'][] = 'Ukuran foto maksimal 2 MB.';
            return view('profil/index', $data);
        }

        $avatarDir = FCPATH . 'uploads/avatars';
        if (! is_dir($avatarDir) && ! mkdir($avatarDir, 0755, true) && ! is_dir($avatarDir)) {
            $data['errors'][] = 'Folder penyimpanan foto tidak dapat dibuat.';
            return view('profil/index', $data);
        }

        $newFile = bin2hex(random_bytes(16)) . '.' . $ext;
        if (! $file->move($avatarDir, $newFile)) {
            $data['errors'][] = 'Foto gagal disimpan. Silakan coba lagi.';
            return view('profil/index', $data);
        }

        $db = \Config\Database::connect();
        $userId = (int) session()->get('user_id');
        $old = $db->table('users')->select('avatar')->where('id', $userId)->get()->getRowArray();
        $db->table('users')->where('id', $userId)->where('role', 'pelapor')->update(['avatar' => $newFile]);
        if (! empty($old['avatar'])) {
            $oldPath = $avatarDir . '/' . basename((string) $old['avatar']);
            if (is_file($oldPath)) @unlink($oldPath);
        }
        session()->set('avatar', $newFile);

        $data = $this->buildData();
        $data['feedback'] = 'Foto profil berhasil disimpan.';
        return view('profil/index', $data);
    }

    public function hapusAvatar()
    {
        $guard = $this->guardPelapor();
        if ($guard !== null) return $guard;
        $data = $this->buildData();
        if (! $data['avatarReady']) {
            $data['errors'][] = 'Fitur foto profil belum tersedia pada database.';
            return view('profil/index', $data);
        }

        $db = \Config\Database::connect();
        $userId = (int) session()->get('user_id');
        $row = $db->table('users')->select('avatar')->where('id', $userId)->get()->getRowArray();
        $avatar = (string) ($row['avatar'] ?? '');
        if ($avatar !== '') {
            $db->table('users')->where('id', $userId)->where('role', 'pelapor')->update(['avatar' => null]);
            $oldPath = FCPATH . 'uploads/avatars/' . basename($avatar);
            if (is_file($oldPath)) @unlink($oldPath);
            session()->remove('avatar');
            $data = $this->buildData();
            $data['feedback'] = 'Foto profil berhasil dihapus.';
        } else {
            $data['feedback'] = 'Belum ada foto profil yang disimpan.';
        }
        return view('profil/index', $data);
    }

    private function buildData(): array
    {
        $session = session();
        $userId = (int) $session->get('user_id');
        $db = \Config\Database::connect();

        $avatarReady = $this->ensureAvatarColumn($db);
        $columns = 'id, name, email, role, prodi, created_at, npm, user_type' . ($avatarReady ? ', avatar' : '');
        $user = $db->table('users')->select($columns)->where('id', $userId)->where('role', 'pelapor')->get()->getRowArray();
        if (! $user) {
            // should not happen due to guard, but be safe
            $user = ['id' => $userId, 'name' => $session->get('name'), 'email' => '', 'role' => 'pelapor', 'prodi' => $session->get('prodi'), 'created_at' => date('Y-m-d H:i:s'), 'npm' => '', 'user_type' => $session->get('user_type') ?: 'mahasiswa', 'avatar' => null];
        }

        $userType = spacenest_normalize_user_type((string) ($user['user_type'] ?? 'mahasiswa'));
        $counts = (new ReportModel())->countByStatusForUser($userId);

        $avatarFile = null;
        if ($avatarReady && ! empty($user['avatar'])) {
            $candidate = basename((string) $user['avatar']);
            $path = FCPATH . 'uploads/avatars/' . $candidate;
            if ($candidate !== '' && is_file($path) && @getimagesize($path) !== false) {
                $avatarFile = $candidate;
            }
        }
        session()->set('avatar', $avatarFile ?? '');

        return [
            'title'         => 'Profil Saya - SPACENEST FTST',
            'page'          => 'profil.php',
            'bodyClass'     => 'min-h-screen bg-stone-50',
            'name'          => (string) $session->get('name'),
            'role'          => (string) $session->get('role'),
            'user'          => $user,
            'userType'      => $userType,
            'userTypeLabel' => spacenest_user_type_label($userType),
            'identityLabel' => spacenest_identity_short_label($userType),
            'counts'        => $counts,
            'totalReports'  => (int) ($counts['total'] ?? 0),
            'avatarReady'   => $avatarReady,
            'avatarFile'    => $avatarFile,
            'feedback'      => '',
            'errors'        => [],
        ];
    }

    private function ensureAvatarColumn($db): bool
    {
        try {
            $fields = $db->getFieldNames('users');
            if (in_array('avatar', $fields, true)) return true;
            $db->query("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL AFTER prodi");
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Avatar column check failed: {msg}', ['msg' => $e->getMessage()]);
            return in_array('avatar', $db->getFieldNames('users'), true);
        }
    }

    private function guardPelapor()
    {
        $session = session();
        if (! $session->get('user_id')) return redirect()->to(site_url('login'));
        $role = $session->get('role');
        if ($role === 'admin') return redirect()->to(site_url('admin/dashboard'));
        if ($role !== 'pelapor') return redirect()->to(site_url('login'));
        return null;
    }
}
