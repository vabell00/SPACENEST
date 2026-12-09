<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name', 'npm', 'user_type', 'email', 'password', 'role', 'prodi', 'avatar', 'verification_doc_path',
        'status', 'email_verified_at', 'token_version', 'last_login_at',
    ];

    protected bool $allowEmptyInserts = false;

    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';

    public function findByIdentity(string $identifier): ?array
    {
        $isEmail = strpos($identifier, '@') !== false;
        $field = $isEmail ? 'email' : 'npm';
        $value = $isEmail ? strtolower($identifier) : $identifier;

        $user = $this->where($field, $value)->first();
        return $user ?: null;
    }

    public function findPelaporByNpmProdiType(string $npm, string $prodi, string $userType): ?array
    {
        $user = $this->where('npm', $npm)
            ->where('prodi', $prodi)
            ->where('user_type', $userType)
            ->where('role', 'pelapor')
            ->first();
        return $user ?: null;
    }

    /**
     * Get users for management UI with filters.
     */
    public function listForManagement(string $status = '', string $search = '', int $limit = 50, int $offset = 0): array
    {
        $builder = $this->select('id, name, npm, email, user_type, role, prodi, status, email_verified_at, verification_doc_path, created_at, last_login_at');

        $allowedStatuses = ['pending', 'active', 'suspended', 'rejected'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $builder->where('status', $status);
        }

        $search = trim($search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('npm', $search)
                ->orLike('email', $search)
                ->orLike('prodi', $search)
                ->groupEnd();
        }

        // Default: pelapor and user_manager first, then admin
        $builder->orderBy("FIELD(role,'pelapor','user_manager','admin') ASC", '', false)
            ->orderBy('created_at', 'DESC')
            ->limit($limit, $offset);

        return $builder->findAll();
    }

    /**
     * Count users for management with same filters.
     */
    public function countForManagement(string $status = '', string $search = ''): int
    {
        $builder = $this->select('id');

        $allowedStatuses = ['pending', 'active', 'suspended', 'rejected'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $builder->where('status', $status);
        }

        $search = trim($search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('npm', $search)
                ->orLike('email', $search)
                ->orLike('prodi', $search)
                ->groupEnd();
        }

        return $builder->countAllResults(false);
    }

    /**
     * Update user status and increment token_version if suspending/rejecting.
     */
    public function updateStatus(int $userId, string $newStatus, ?int $actorId = null): bool
    {
        $allowed = ['pending', 'active', 'suspended', 'rejected'];
        if (! in_array($newStatus, $allowed, true)) {
            return false;
        }

        $user = $this->find($userId);
        if (! $user) {
            return false;
        }

        $data = ['status' => $newStatus];

        // Increment token_version to invalidate existing sessions
        if (in_array($newStatus, ['suspended', 'rejected'], true)) {
            $data['token_version'] = ((int) ($user['token_version'] ?? 0)) + 1;
        }

        // Set email_verified_at when activating
        if ($newStatus === 'active' && empty($user['email_verified_at'])) {
            $data['email_verified_at'] = date('Y-m-d H:i:s');
        }

        return $this->update($userId, $data);
    }

    /**
     * Increment token_version to revoke all sessions.
     */
    public function revokeSessions(int $userId): bool
    {
        $user = $this->find($userId);
        if (! $user) {
            return false;
        }
        $newVersion = ((int) ($user['token_version'] ?? 0)) + 1;
        return $this->update($userId, ['token_version' => $newVersion]);
    }

    /**
     * Update last_login_at on successful login.
     */
    public function recordLogin(int $userId): bool
    {
        return $this->update($userId, ['last_login_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Get user with token_version for session validation.
     */
    public function getForSessionValidation(int $userId): ?array
    {
        return $this->select('id, name, npm, email, role, prodi, user_type, avatar, status, token_version')
            ->where('id', $userId)
            ->first();
    }

}