<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddScopesAndLimitsToApiKeys extends Migration
{
    public function up()
    {
        $this->db->query(<<<SQL
            ALTER TABLE `api_keys`
              ADD COLUMN `scopes` varchar(255) NOT NULL DEFAULT 'assets.read,assets.condition' AFTER `name`,
              ADD COLUMN `rate_limit_per_minute` int unsigned NOT NULL DEFAULT '60' AFTER `expires_at`,
              ADD COLUMN `request_quota` int unsigned DEFAULT NULL AFTER `rate_limit_per_minute`,
              ADD COLUMN `rate_window_start` datetime DEFAULT NULL AFTER `request_quota`,
              ADD COLUMN `rate_count` int unsigned NOT NULL DEFAULT '0' AFTER `rate_window_start`
            SQL);
    }

    public function down()
    {
        $this->db->query(<<<SQL
            ALTER TABLE `api_keys`
              DROP COLUMN `rate_count`,
              DROP COLUMN `rate_window_start`,
              DROP COLUMN `request_quota`,
              DROP COLUMN `rate_limit_per_minute`,
              DROP COLUMN `scopes`
            SQL);
    }
}
