<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateApiKeys extends Migration
{
    public function up()
    {
        $this->db->query(<<<SQL
            CREATE TABLE IF NOT EXISTS `api_keys` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `name` varchar(100) NOT NULL,
              `key_prefix` varchar(20) NOT NULL,
              `key_hash` char(64) NOT NULL,
              `is_active` tinyint(1) NOT NULL DEFAULT '1',
              `expires_at` datetime NOT NULL,
              `request_count` int unsigned NOT NULL DEFAULT '0',
              `last_used_at` datetime DEFAULT NULL,
              `created_at` datetime DEFAULT NULL,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_api_keys_hash` (`key_hash`)
            )
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('api_keys', true);
    }
}
