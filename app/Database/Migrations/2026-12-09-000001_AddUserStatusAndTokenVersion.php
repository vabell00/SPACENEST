<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserStatusAndTokenVersion extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'active', 'suspended', 'rejected'],
                'default'    => 'pending',
                'null'       => false,
                'after'      => 'role',
            ],
            'email_verified_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'after'   => 'status',
            ],
            'token_version' => [
                'type'       => 'INT UNSIGNED',
                'default'    => 0,
                'null'       => false,
                'after'      => 'email_verified_at',
            ],
            'last_login_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'after'   => 'token_version',
            ],
        ]);

        $this->forge->addKey('status', false, false, 'idx_status');
        $this->forge->addKey('token_version', false, false, 'idx_token_version');
        $this->forge->processIndexes('users');
    }

    public function down()
    {
        $this->forge->dropColumn('users', ['status', 'email_verified_at', 'token_version', 'last_login_at']);
    }
}