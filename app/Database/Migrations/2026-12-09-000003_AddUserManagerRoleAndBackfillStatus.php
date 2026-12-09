<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserManagerRoleAndBackfillStatus extends Migration
{
    public function up()
    {
        // Extend role enum to include user_manager
        $this->db->query("ALTER TABLE `users` MODIFY `role` ENUM('pelapor','admin','user_manager') NOT NULL DEFAULT 'pelapor'");

        // Backfill existing accounts as active so existing admin/pelapor flow remains unaffected.
        // New registrations created by the app will explicitly be set to pending.
        $this->db->query("UPDATE `users` SET `status` = 'active' WHERE `status` = 'pending' AND (`role` IN ('admin','user_manager') OR `created_at` < NOW())");
        $this->db->query("UPDATE `users` SET `token_version` = 0 WHERE `token_version` IS NULL");
    }

    public function down()
    {
        // Revert user_manager users to admin role safety is ambiguous; keep data but shrink enum.
        $this->db->query("UPDATE `users` SET `role` = 'admin' WHERE `role` = 'user_manager'");
        $this->db->query("ALTER TABLE `users` MODIFY `role` ENUM('pelapor','admin') NOT NULL DEFAULT 'pelapor'");
    }
}
