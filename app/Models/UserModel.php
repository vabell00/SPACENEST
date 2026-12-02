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
        'name', 'npm', 'user_type', 'email', 'password', 'role', 'prodi', 'avatar',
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
}
