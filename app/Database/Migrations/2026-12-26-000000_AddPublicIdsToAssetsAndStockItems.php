<?php

namespace App\Database\Migrations;

use App\Libraries\PublicId;
use CodeIgniter\Database\Migration;

class AddPublicIdsToAssetsAndStockItems extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE assets ADD public_id CHAR(33) NULL');
        $this->db->query('ALTER TABLE stock_items ADD public_id CHAR(33) NULL');

        foreach ($this->db->table('assets')->select('id')->get()->getResultArray() as $asset) {
            $this->db->table('assets')
                ->where('id', (int) $asset['id'])
                ->update(['public_id' => PublicId::asset()]);
        }

        foreach ($this->db->table('stock_items')->select('id')->get()->getResultArray() as $item) {
            $this->db->table('stock_items')
                ->where('id', (int) $item['id'])
                ->update(['public_id' => PublicId::stockItem()]);
        }

        $this->db->query('ALTER TABLE assets MODIFY public_id CHAR(33) NOT NULL, ADD UNIQUE KEY assets_public_id_unique (public_id)');
        $this->db->query('ALTER TABLE stock_items MODIFY public_id CHAR(33) NOT NULL, ADD UNIQUE KEY stock_items_public_id_unique (public_id)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE assets DROP INDEX assets_public_id_unique, DROP COLUMN public_id');
        $this->db->query('ALTER TABLE stock_items DROP INDEX stock_items_public_id_unique, DROP COLUMN public_id');
    }
}
