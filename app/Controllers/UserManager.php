<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class UserManager extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        helper(['form', 'url', 'spacenest']);
        $this->userModel = new UserModel();
    }

    /**
     * User management page (pending/active/suspended/rejected).
     */
    public function index()
    {
        $status  = trim((string) $this->request->getGet('status'));
        $search  = trim((string) $this->request->getGet('q'));
        $page    = max(1, (int) $this->request->getGet('page'));
        $perPage = 25;
        $offset  = ($page - 1) * $perPage;

        $users = $this->userModel->listForManagement($status, $search, $perPage, $offset);
        $total = $this->userModel->countForManagement($status, $search);
        $pager = [
            'page'     => $page,
            'perPage'  => $perPage,
            'total'    => $total,
            'lastPage' => max(1, (int) ceil(max(0, $total) / $perPage)),
        ];

        $pendingCount = $this->userModel->where('status', 'pending')->countAllResults();

        return view('user_manager/index', [
            'title'        => 'Kelola Pengguna - SPACENEST FTST',
            'page'         => 'user_manager_index.php',
            'bodyClass'    => 'min-h-screen bg-stone-50',
            'name'         => (string) session()->get('name'),
            'role'         => (string) session()->get('role'),
            'users'        => $users,
            'status'       => $status,
            'search'       => $search,
            'pager'        => $pager,
            'pendingCount' => (int) $pendingCount,
            'msg'          => (string) $this->request->getGet('msg'),
            'error'        => (string) $this->request->getGet('error'),
        ]);
    }

    public function approve(int $userId = 0)
    {
        return $this->updateUserStatus($userId, 'active', 'approved');
    }

    public function reject(int $userId = 0)
    {
        return $this->updateUserStatus($userId, 'rejected', 'rejected');
    }

    public function suspend(int $userId = 0)
    {
        return $this->updateUserStatus($userId, 'suspended', 'suspended');
    }

    public function reactivate(int $userId = 0)
    {
        return $this->updateUserStatus($userId, 'active', 'reactivated');
    }

    public function revokeSessions(int $userId = 0)
    {
        $userId = $this->resolveUserId($userId);
        if ($userId <= 0) {
            return redirect()->to(site_url('user-manager?error=invalid_id'));
        }

        $ok = $this->userModel->revokeSessions($userId);
        return redirect()->to(site_url('user-manager?msg=' . ($ok ? 'revoked' : 'error')));
    }

    /**
     * View/download verification document for a user (admin/user_manager only, route-protected).
     */
    public function verificationDoc(int $userId = 0): ResponseInterface
    {
        $userId = $this->resolveUserId($userId);
        if ($userId <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID pengguna tidak valid.');
        }

        $user = $this->userModel->select('id, verification_doc_path')->find($userId);
        if (! $user) {
            return $this->response->setStatusCode(404)->setBody('Pengguna tidak ditemukan.');
        }

        $doc = (string) ($user['verification_doc_path'] ?? '');
        $resolved = $this->resolveVerificationDocPath($doc);
        if ($resolved === null || ! is_file($resolved)) {
            return $this->response->setStatusCode(404)->setBody('Dokumen verifikasi tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
        $mime = $ext === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

        // PDF: inline preview (safe for admin check). DOCX: inline hint + browser will download/open depending on support.
        $disposition = 'inline; filename="dokumen-verifikasi-user-' . $userId . '.' . $ext . '"';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', $disposition)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($resolved));
    }

    private function updateUserStatus(int $userId, string $status, string $msg): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = $this->resolveUserId($userId);
        if ($userId <= 0) {
            return redirect()->to(site_url('user-manager?error=invalid_id'));
        }

        $user = $this->userModel->find($userId);
        if (! $user) {
            return redirect()->to(site_url('user-manager?error=not_found'));
        }

        // Prevent accidental self-lock or removing admin account through this screen
        if ((string) ($user['role'] ?? '') === 'admin') {
            return redirect()->to(site_url('user-manager?error=admin_protected'));
        }

        $ok = $this->userModel->updateStatus($userId, $status);

        // Clean up verification document when rejected (per policy)
        if ($ok && $status === 'rejected') {
            $this->deleteVerificationDoc((string) ($user['verification_doc_path'] ?? ''));
            // clear path in DB so UI doesn't show dead link
            $this->userModel->update($userId, ['verification_doc_path' => null]);
        }

        return redirect()->to(site_url('user-manager?msg=' . ($ok ? $msg : 'error')));
    }

    private function resolveUserId(int $userId): int
    {
        $postId = (int) $this->request->getPost('user_id');
        if ($postId > 0) return $postId;
        return $userId > 0 ? $userId : 0;
    }

    /**
     * Resolve a stored verification doc filename to a safe absolute path inside writable/uploads/verification_docs.
     */
    private function resolveVerificationDocPath(string $doc): ?string
    {
        $doc = trim($doc);
        if ($doc === '') {
            return null;
        }

        // prevent path traversal: allow basename only
        $base = basename($doc);
        if ($base !== $doc) {
            return null;
        }
        if (! preg_match('/\A[a-zA-Z0-9._-]+\.(pdf|docx)\z/', $base)) {
            return null;
        }

        $storageDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'verification_docs';
        $dir = realpath($storageDir);
        if ($dir === false) {
            // directory might not exist yet; try to create
            if (! is_dir($storageDir)) {
                @mkdir($storageDir, 0755, true);
            }
            $dir = realpath($storageDir);
            if ($dir === false) {
                return null;
            }
        }

        // Normalize to use consistent separators for comparison
        $dirNorm = rtrim(str_replace('/', DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $full = $dirNorm . $base;

        // If file exists, get its realpath for containment check; otherwise use constructed path
        $real = realpath($full);
        if ($real === false) {
            $real = $full;
        }
        $realNorm = str_replace('/', DIRECTORY_SEPARATOR, $real);

        // Containment check: real path must be inside the storage directory
        if (strpos($realNorm, $dirNorm) !== 0) {
            return null;
        }

        return $full;
    }

    private function deleteVerificationDoc(string $doc): void
    {
        $path = $this->resolveVerificationDocPath($doc);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }
}
