<?php

namespace App\Models;

use App\Libraries\PublicId;
use CodeIgniter\Model;

class StockItemModel extends Model
{
    protected $table = 'stock_items';
    protected $primaryKey = 'id';
    protected $beforeInsert = ['assignPublicId'];

    protected $allowedFields = [
        'item_code',
        'name',
        'category_id',
        'unit_id',
        'location_id',
        'satuan',
        'quantity',
        'description',
        'is_active',
    ];

    protected $useTimestamps = true;

    protected function assignPublicId(array $eventData): array
    {
        $eventData['data']['public_id'] = PublicId::stockItem();

        return $eventData;
    }
}
