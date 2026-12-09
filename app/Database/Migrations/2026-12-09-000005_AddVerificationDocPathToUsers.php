<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVerificationDocPathToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'verification_doc_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
                'after'      => 'avatar',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', ['verification_doc_path']);
    }
}
