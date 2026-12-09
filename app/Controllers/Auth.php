<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class Auth extends BaseController
{
    protected UserModel $users;

    public function __construct()
    {
        helper(['form', 'url', 'spacenest']);
        $this->users = new UserModel();
    }

    public function login()
    {
        if (session()->get('user_id')) {
            // If session exists but is invalidated, force logout
            $userModel = new \App\Models\UserModel();
            $user = $userModel->getForSessionValidation((int) session()->get('user_id'));
            $sessionTokenVersion = (int) (session()->get('token_version') ?? 0);
            $dbTokenVersion = (int) ($user['token_version'] ?? 0);
            $isActive = $user && ($user['status'] ?? '') === 'active' && $sessionTokenVersion === $dbTokenVersion;
            if ($isActive) {
                return redirect()->to(site_url('/'));
            }
            session()->destroy();
        }

        $mode = $this->request->getGet('mode') === 'register' ? 'register' : 'login';
        $data = $this->loginViewData($mode);
        $flashError = session()->getFlashdata('error');
        $flashSuccess = session()->getFlashdata('success');
        if (is_string($flashError) && $flashError !== '') {
            $data['error'] = $flashError;
        }
        if (is_string($flashSuccess) && $flashSuccess !== '') {
            $data['success'] = $flashSuccess;
        }
        return view('auth/login', $data);
    }

    public function register()
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url('/'));
        }
        return redirect()->to(site_url('login?mode=register'));
    }

    public function attemptLogin(): RedirectResponse|string
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url('/'));
        }

        $identifier = trim((string) $this->request->getPost('identifier'));
        $password   = (string) $this->request->getPost('password');

        $data = $this->loginViewData('login');
        $data['loginIdentifier'] = $identifier;

        if ($identifier === '' || $password === '') {
            $data['error'] = 'Silakan isi NPM/NIDN/email dan kata sandi.';
            return view('auth/login', $data);
        }

        $rate = spacenest_auth_rate_status('login', $identifier);
        if ($rate['blocked']) {
            $data['error'] = spacenest_auth_cooldown_message((int) $rate['retry_after']);
            return view('auth/login', $data);
        }

        $user = $this->users->findByIdentity($identifier);
        $roleValid = $user && in_array($user['role'], ['pelapor', 'admin', 'user_manager'], true);

        if ($roleValid && password_verify($password, $user['password'])) {
            // Check account status for pelapor and user_manager
            if (in_array($user['role'], ['pelapor', 'user_manager'], true) && ($user['status'] ?? 'active') !== 'active') {
                $msg = match ($user['status'] ?? 'pending') {
                    'pending'     => 'Akun Anda belum diverifikasi. Silakan tunggu persetujuan user manager/admin.',
                    'suspended'   => 'Akun Anda telah dibekukan. Hubungi administrator.',
                    'rejected'    => 'Akun Anda ditolak. Hubungi administrator untuk informasi lebih lanjut.',
                    default       => 'Akun tidak aktif.',
                };
                $data['error'] = $msg;
                return view('auth/login', $data);
            }

            spacenest_auth_clear_failures('login', $identifier);

            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $this->users->update($user['id'], ['password' => password_hash($password, PASSWORD_DEFAULT)]);
            }

            // Update last_login_at
            $this->users->recordLogin((int) $user['id']);

            session()->regenerate();
            $avatar = '';
            if (!empty($user['avatar'])) {
                $candidate = basename((string) $user['avatar']);
                $avatarPath = FCPATH . 'uploads/avatars/' . $candidate;
                if ($candidate !== '' && is_file($avatarPath)) {
                    $avatar = $candidate;
                }
            }
            session()->set([
                'user_id'       => (int) $user['id'],
                'name'          => $user['name'],
                'role'          => $user['role'],
                'prodi'         => $user['prodi'],
                'user_type'     => $user['user_type'] ?? 'mahasiswa',
                'avatar'        => $avatar,
                'token_version' => (int) ($user['token_version'] ?? 0),
            ]);

            $target = match ($user['role']) {
                'admin'         => 'admin/dashboard',
                'user_manager'  => 'user-manager',
                default         => 'dashboard',
            };
            return redirect()->to(site_url($target));
        }

        spacenest_auth_record_failure('login', $identifier);
        $after = spacenest_auth_rate_status('login', $identifier);
        $error = 'NPM/NIDN/email atau kata sandi tidak valid.';
        if ($after['blocked']) {
            $error .= ' ' . spacenest_auth_cooldown_message((int) $after['retry_after']);
        }
        $data['error'] = $error;
        return view('auth/login', $data);
    }

    public function attemptRegister(): RedirectResponse|string
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url('/'));
        }

        $name     = trim((string) $this->request->getPost('name'));
        $userType = spacenest_normalize_user_type((string) $this->request->getPost('user_type'));
        $npm      = trim((string) $this->request->getPost('npm'));
        $prodi    = trim((string) $this->request->getPost('prodi'));
        $password = (string) $this->request->getPost('register_password');
        $confirm  = (string) $this->request->getPost('register_password_confirm');

        $data = $this->loginViewData('register');
        $data['regName'] = $name;
        $data['regUserType'] = $userType;
        $data['regNpm'] = $npm;
        $data['regProdi'] = $prodi;

        $userTypeValid = spacenest_user_type_is_valid($userType);
        $identityLabel = spacenest_identity_short_label($userType);
        $errors = [];

        if ($name === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (spacenest_strlen($name) > 100) {
            $errors[] = 'Nama lengkap maksimal 100 karakter.';
        }
        if (!$userTypeValid) {
            $errors[] = 'Pilih peran pendaftar Mahasiswa atau Dosen.';
        } elseif (!spacenest_identity_is_valid($userType, $npm)) {
            $errors[] = $userType === 'dosen'
                ? 'NIDN/nomor induk dosen wajib berupa angka 8-20 digit.'
                : 'NPM wajib tepat 14 digit angka.';
        }
        if (!spacenest_prodi_is_valid($prodi)) {
            $errors[] = 'Pilih program studi dari daftar yang tersedia.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi tidak sama.';
        }
        $passwordError = spacenest_password_error($password);
        if ($passwordError !== '') {
            $errors[] = $passwordError;
        }

        // Validate verification document (PDF/DOCX, max 2MB)
        $docFile = $this->request->getFile('verification_doc');
        $docError = $this->validateVerificationDoc($docFile);
        if ($docError !== '') {
            $errors[] = $docError;
        }

        if ($errors) {
            $data['error'] = implode(' ', $errors);
            return view('auth/login', $data);
        }

        // Check duplicate NPM
        $existing = $this->users->where('npm', $npm)->first();
        if ($existing) {
            $data['error'] = $identityLabel . ' sudah terdaftar. Silakan masuk atau gunakan ' . $identityLabel . ' lain.';
            return view('auth/login', $data);
        }

        $docPath = null;
        $storedDocFullPath = null;
        try {
            // Store verification document first (random name). Cleaned up if DB insert fails.
            $docStoreDir = WRITEPATH . 'uploads/verification_docs';
            if (! is_dir($docStoreDir)) {
                mkdir($docStoreDir, 0755, true);
            }

            $docPath = $docFile->getRandomName();
            if (! $docFile->move($docStoreDir, $docPath, true)) {
                throw new \RuntimeException('Gagal menyimpan dokumen verifikasi.');
            }
            $storedDocFullPath = $docStoreDir . DIRECTORY_SEPARATOR . $docPath;

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Self-register: create pending user (no active session until approved)
            $userId = $this->users->insert([
                'name'                  => $name,
                'npm'                   => $npm,
                'user_type'             => $userType,
                'email'                 => null,
                'password'              => $passwordHash,
                'role'                  => 'pelapor',
                'prodi'                 => $prodi,
                'avatar'                => '',
                'verification_doc_path' => $docPath,
                'status'                => 'pending',
                'token_version'         => 0,
            ], true);

            if (! $userId) {
                throw new \RuntimeException('Gagal membuat akun');
            }
        } catch (\Throwable $e) {
            if ($storedDocFullPath && is_file($storedDocFullPath)) {
                @unlink($storedDocFullPath);
            }
            if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062')) {
                $data['error'] = $identityLabel . ' sudah terdaftar. Silakan masuk atau gunakan ' . $identityLabel . ' lain.';
                return view('auth/login', $data);
            }
            log_message('error', 'Register failed: {msg}', ['msg' => $e->getMessage()]);
            $data['error'] = 'Layanan database sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.';
            return view('auth/login', $data);
        }

        $data['success'] = 'Pendaftaran berhasil! Akun Anda berstatus <strong>Menunggu Persetujuan (Pending)</strong>. '
            . 'Dokumen bukti keaktifan Anda akan diperiksa oleh user manager/admin sebelum akun diaktifkan.';
        $data['regName'] = '';
        $data['regNpm'] = '';
        $data['regProdi'] = '';
        $data['regUserType'] = 'mahasiswa';
        return view('auth/login', $data);
    }
    public function forgotPassword()
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url('/'));
        }

        $reset = session()->get('password_reset');
        if (!is_array($reset) || empty($reset['user_id']) || empty($reset['expires_at']) || (int) $reset['expires_at'] < time()) {
            session()->remove('password_reset');
            $reset = null;
        }

        if ($this->request->getGet('cancel')) {
            session()->remove('password_reset');
            return redirect()->to(site_url('lupa_password'));
        }

        $step = $reset ? 'reset' : 'verify';
        return view('auth/lupa_password', [
            'title'         => 'Lupa Kata Sandi - SPACENEST FTST',
            'page'          => 'lupa_password.php',
            'bodyClass'     => '',
            'step'          => $step,
            'error'         => '',
            'success'       => '',
            'npmValue'      => (string) ($reset['npm'] ?? ''),
            'prodiValue'    => '',
            'userTypeValue' => (string) ($reset['user_type'] ?? 'mahasiswa'),
        ]);
    }

    public function attemptForgotPassword(): RedirectResponse|string
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url('/'));
        }

        $action = (string) $this->request->getPost('action');
        $reset = session()->get('password_reset');
        if (!is_array($reset) || empty($reset['user_id']) || empty($reset['expires_at']) || (int) $reset['expires_at'] < time()) {
            session()->remove('password_reset');
            $reset = null;
        }

        $viewData = [
            'title'         => 'Lupa Kata Sandi - SPACENEST FTST',
            'page'          => 'lupa_password.php',
            'bodyClass'     => '',
            'step'          => $reset ? 'reset' : 'verify',
            'error'         => '',
            'success'       => '',
            'npmValue'      => (string) ($reset['npm'] ?? ''),
            'prodiValue'    => '',
            'userTypeValue' => (string) ($reset['user_type'] ?? 'mahasiswa'),
        ];

        try {
            if ($action === 'verify') {
                $npm = trim((string) $this->request->getPost('npm'));
                $userType = spacenest_normalize_user_type((string) $this->request->getPost('user_type'));
                $prodi = trim((string) $this->request->getPost('prodi'));
                $accessCode = (string) $this->request->getPost('access_code');

                $viewData['npmValue'] = $npm;
                $viewData['prodiValue'] = $prodi;
                $viewData['userTypeValue'] = $userType;
                $viewData['step'] = 'verify';

                $identityLabel = spacenest_identity_short_label($userType);
                $rateIdentifier = $userType . '|' . ($npm !== '' ? $npm : 'unknown');
                $rate = spacenest_auth_rate_status('password_reset', $rateIdentifier);

                if ($rate['blocked']) {
                    $viewData['error'] = spacenest_auth_cooldown_message((int) $rate['retry_after']);
                } elseif (!spacenest_user_type_is_valid($userType)
                    || !spacenest_identity_is_valid($userType, $npm)
                    || !spacenest_prodi_is_valid($prodi)
                    || !spacenest_access_code_matches($prodi, $accessCode, $userType)) {
                    spacenest_auth_record_failure('password_reset', $rateIdentifier);
                    $viewData['error'] = 'Data verifikasi tidak cocok. Periksa ' . $identityLabel . ', program studi, dan kode akses.';
                } else {
                    $user = $this->users->findPelaporByNpmProdiType($npm, $prodi, $userType);
                    if (!$user) {
                        spacenest_auth_record_failure('password_reset', $rateIdentifier);
                        $viewData['error'] = 'Data verifikasi tidak cocok. Periksa ' . $identityLabel . ', program studi, dan kode akses.';
                    } else {
                        spacenest_auth_clear_failures('password_reset', $rateIdentifier);
                        session()->regenerate();
                        $newReset = [
                            'user_id'    => (int) $user['id'],
                            'npm'        => $npm,
                            'user_type'  => $userType,
                            'expires_at' => time() + SPACENEST_PASSWORD_RESET_TTL,
                        ];
                        session()->set('password_reset', $newReset);
                        $viewData['step'] = 'reset';
                        $viewData['success'] = 'Identitas terverifikasi. Silakan buat kata sandi baru.';
                        $viewData['npmValue'] = $npm;
                        $viewData['userTypeValue'] = $userType;
                    }
                }

                if ($viewData['error'] !== '') {
                    $after = spacenest_auth_rate_status('password_reset', $rateIdentifier);
                    if ($after['blocked']) {
                        $viewData['error'] .= ' ' . spacenest_auth_cooldown_message((int) $after['retry_after']);
                    }
                }

                return view('auth/lupa_password', $viewData);
            }

            if ($action === 'reset') {
                if (!$reset) {
                    $viewData['step'] = 'verify';
                    $viewData['error'] = 'Sesi reset tidak valid atau sudah kedaluwarsa. Ulangi verifikasi identitas.';
                    return view('auth/lupa_password', $viewData);
                }

                $viewData['step'] = 'reset';
                $viewData['npmValue'] = (string) ($reset['npm'] ?? '');
                $viewData['userTypeValue'] = (string) ($reset['user_type'] ?? 'mahasiswa');

                $password = (string) $this->request->getPost('password');
                $confirm  = (string) $this->request->getPost('password_confirm');
                $passwordError = spacenest_password_error($password, 'Kata sandi baru');

                if ($passwordError !== '') {
                    $viewData['error'] = $passwordError;
                    return view('auth/lupa_password', $viewData);
                }
                if ($password !== $confirm) {
                    $viewData['error'] = 'Konfirmasi kata sandi baru tidak sama.';
                    return view('auth/lupa_password', $viewData);
                }

                $user = $this->users->where('id', (int) $reset['user_id'])
                    ->where('role', 'pelapor')
                    ->where('user_type', (string) ($reset['user_type'] ?? 'mahasiswa'))
                    ->first();

                if (!$user) {
                    session()->remove('password_reset');
                    $viewData['step'] = 'verify';
                    $viewData['error'] = 'Sesi reset tidak valid. Ulangi verifikasi identitas.';
                    return view('auth/lupa_password', $viewData);
                }

                // Update password and increment token_version to revoke sessions
                $this->users->update($user['id'], [
                    'password'      => password_hash($password, PASSWORD_DEFAULT),
                    'token_version' => ((int) ($user['token_version'] ?? 0)) + 1,
                ]);
                spacenest_auth_clear_failures('login', (string) $reset['npm']);
                session()->remove('password_reset');
                session()->regenerate();

                $viewData['step'] = 'done';
                $viewData['success'] = 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.';
                return view('auth/lupa_password', $viewData);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Password reset error: {msg}', ['msg' => $e->getMessage()]);
            $viewData['error'] = 'Layanan database sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.';
            return view('auth/lupa_password', $viewData);
        }

        $viewData['error'] = 'Permintaan tidak valid.';
        return view('auth/lupa_password', $viewData);
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();
        return redirect()->to(site_url('login'));
    }

    /**
     * Validate uploaded verification document (PDF or DOCX only, max 2MB).
     * Returns empty string when valid, or an error message.
     */
    private function validateVerificationDoc($file): string
    {
        if ($file === null || ! method_exists($file, 'isValid')) {
            return 'Dokumen bukti mahasiswa aktif wajib diunggah (PDF atau DOCX, maks. 2 MB).';
        }

        // UPLOAD_ERR_NO_FILE
        if ($file->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Dokumen bukti mahasiswa aktif wajib diunggah (PDF atau DOCX, maks. 2 MB).';
        }

        if (! $file->isValid()) {
            $err = $file->getError();
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                return 'Ukuran dokumen melebihi batas maksimal 2 MB.';
            }
            return 'Dokumen bukti mahasiswa aktif tidak valid. Pastikan file PDF/DOCX (maks. 2 MB) diunggah dengan benar.';
        }

        $maxBytes = 2 * 1024 * 1024;
        if ($file->getSizeByUnit('b') > $maxBytes) {
            return 'Ukuran dokumen melebihi batas maksimal 2 MB.';
        }

        $ext = strtolower((string) $file->getExtension());
        // Also check client extension as fallback
        $clientExt = strtolower((string) pathinfo((string) $file->getClientName(), PATHINFO_EXTENSION));
        if (! in_array($ext, ['pdf', 'docx'], true) || ! in_array($clientExt, ['pdf', 'docx'], true) || $ext !== $clientExt) {
            return 'Format dokumen tidak didukung. Gunakan hanya file PDF atau DOCX.';
        }

        // MIME / signature check (do not trust extension alone)
        $tmpPath = $file->getTempName();
        if (! is_string($tmpPath) || $tmpPath === '' || ! is_file($tmpPath)) {
            return 'Dokumen bukti mahasiswa aktif tidak dapat dibaca. Silakan unggah ulang.';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $mime = strtolower((string) $mime);

        $allowedMimes = [
            'pdf'  => ['application/pdf'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/octet-stream', // some servers report docx as octet-stream
            ],
        ];

        $handle = fopen($tmpPath, 'rb');
        $header = $handle ? fread($handle, 8) : '';
        if ($handle) {
            fclose($handle);
        }
        $header = is_string($header) ? $header : '';

        if ($ext === 'pdf') {
            $signatureOk = str_starts_with($header, '%PDF-');
            $mimeOk = in_array($mime, $allowedMimes['pdf'], true);
            if (! $signatureOk || ! $mimeOk) {
                return 'File PDF tidak valid. Pastikan dokumen adalah PDF asli (bukan file lain yang diganti ekstensinya).';
            }
        } elseif ($ext === 'docx') {
            $signatureOk = str_starts_with($header, "PK\x03\x04"); // ZIP container
            $mimeOk = in_array($mime, $allowedMimes['docx'], true);
            if (! $signatureOk || ! $mimeOk) {
                return 'File DOCX tidak valid. Pastikan dokumen adalah DOCX asli (bukan file lain yang diganti ekstensinya).';
            }
        }

        return '';
    }

    private function loginViewData(string $mode): array
    {
        return [
            'title'           => ($mode === 'register' ? 'Daftar' : 'Login') . ' - SPACENEST FTST',
            'page'            => 'login.php',
            'bodyClass'       => '',
            'mode'            => $mode,
            'error'           => '',
            'success'         => '',
            'loginIdentifier' => '',
            'regName'         => '',
            'regNpm'          => '',
            'regProdi'        => '',
            'regUserType'     => 'mahasiswa',
        ];
    }
}
