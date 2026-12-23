<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOpnameTypeAndCancel extends Migration
{
    public function up()
    {
        // Data stok opname lama dihapus (dataset kecil); anaknya dibersihkan
        // eksplisit agar aman tanpa bergantung pada FK cascade.
        $this->db->query('DELETE FROM `stock_opname_stock_details`');
        $this->db->query('DELETE FROM `stock_opname_details`');
        $this->db->query('DELETE FROM `stock_opnames`');

        // Stok opname dibedakan: barang aset saja atau barang stok saja.
        $this->db->query(
            "ALTER TABLE `stock_opnames` ADD `opname_type` ENUM('Aset','Stok') NOT NULL DEFAULT 'Aset'"
        );

        // Status pembatalan stok opname.
        $this->db->query(
            "ALTER TABLE `stock_opnames` MODIFY `status` ENUM('Draft','Selesai','Dibatalkan') NOT NULL DEFAULT 'Draft'"
        );
    }

    public function down()
    {
        // Stok opname dibatalkan dikembalikan ke Draft agar bisa dihapus manual.
        // Data stok opname yang dihapus di up() TIDAK dapat dipulihkan.
        $this->db->query("UPDATE `stock_opnames` SET `status` = 'Draft' WHERE `status` = 'Dibatalkan'");
        $this->db->query("ALTER TABLE `stock_opnames` MODIFY `status` ENUM('Draft','Selesai') NOT NULL DEFAULT 'Draft'");
        $this->db->query("ALTER TABLE `stock_opnames` DROP `opname_type`");
    }
}
