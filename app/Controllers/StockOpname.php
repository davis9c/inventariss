<?php

namespace App\Controllers;

use App\Models\StockOpnameModel;
use App\Models\StockOpnameDetailModel;
use App\Models\StockOpnameStockDetailModel;
use App\Models\StockItemModel;
use App\Models\AssetModel;
use App\Models\LocationModel;
use App\Models\InventoryTransactionModel;

class StockOpname extends BaseController
{
    protected StockOpnameModel $opnameModel;
    protected StockOpnameDetailModel $detailModel;
    protected StockOpnameStockDetailModel $stockDetailModel;
    protected StockItemModel $stockItemModel;
    protected AssetModel $assetModel;
    protected LocationModel $locationModel;
    protected InventoryTransactionModel $transactionModel;

    public function __construct()
    {
        $this->opnameModel      = new StockOpnameModel();
        $this->detailModel      = new StockOpnameDetailModel();
        $this->stockDetailModel = new StockOpnameStockDetailModel();
        $this->stockItemModel   = new StockItemModel();
        $this->assetModel       = new AssetModel();
        $this->locationModel    = new LocationModel();
        $this->transactionModel = new InventoryTransactionModel();
    }

    public function index()
    {
        if ($this->request->getGet('format') === 'json') {
            return $this->respondAjax($this->datatableResponse(
                'stock_opnames',
                function ($b) {
                    $this->configureOpnameListQuery($b);
                },
                [
                    'stock_opnames.opname_code',
                    'locations.name',
                    'stock_opnames.status',
                    'stock_opnames.notes',
                ],
                [
                    0 => 'stock_opnames.opname_code',
                    1 => 'stock_opnames.opname_date',
                    2 => 'locations.name',
                    3 => 'stock_opnames.status',
                ],
                'stock_opnames.opname_date',
                'DESC'
            ));
        }

        // Halaman tidak lagi menyertakan baris opname (DataTables
        // server-side), jadi tidak perlu findAll() di sini.
        $locationBuilder = $this->locationModel
            ->where('is_active', 1)
            ->orderBy('name', 'ASC');

        // Sama seperti halaman create lama: user dengan pembatasan
        // lokasi hanya boleh memilih lokasi yang menjadi haknya.
        if (has_location_restriction()) {
            $locationBuilder->whereIn('id', user_location_ids());
        }

        return view('stock_opnames/index', [
            'title' => 'Stock Opname',
            // Dipakai oleh select lokasi di modal create.
            'locations' => $locationBuilder->findAll(),
        ]);
    }

    private function configureOpnameListQuery($builder): void
    {
        $builder->select('
                stock_opnames.*,
                locations.name as location_name,
                locations.building,
                locations.room
            ')
            ->join('locations', 'locations.id = stock_opnames.location_id', 'left');
    }

    private function opnameListSearchColumns(): array
    {
        return [
            'stock_opnames.opname_code',
            'locations.name',
            'stock_opnames.status',
            'stock_opnames.notes',
        ];
    }

    private function opnameListSortableColumns(): array
    {
        return [
            0 => 'stock_opnames.opname_code',
            1 => 'stock_opnames.opname_date',
            2 => 'locations.name',
            3 => 'stock_opnames.status',
        ];
    }

    public function export()
    {
        $search = $this->exportSearch();
        $builder = db_connect()->table('stock_opnames');
        $this->configureOpnameListQuery($builder);
        $this->applyExportSearch($builder, $this->opnameListSearchColumns(), $search);

        [$column, $dir] = $this->exportOrder(
            $this->opnameListSortableColumns(),
            'stock_opnames.opname_date',
            'DESC'
        );

        $opnames = $builder->orderBy($column, $dir)->get()->getResultArray();

        $rows = array_map(static function (array $row): array {
            $location = $row['location_id']
                ? implode(' - ', array_filter([
                    $row['location_name'] ?? '',
                    $row['building'] ?? '',
                    $row['room'] ?? '',
                ]))
                : 'Semua lokasi';

            return [
                $row['opname_code'],
                $row['opname_date'],
                $location,
                $row['status'],
            ];
        }, $opnames);

        return $this->sendTableExport('data-stock-opname', [
            'Kode Opname',
            'Tanggal',
            'Lokasi',
            'Status',
        ], $rows);
    }

    public function create()
    {
        // Form create berada di modal pada halaman index. Setelah dibuat,
        // alur opname berlanjut di halaman detail.
        return redirect()->to('/stock-opnames?create=1');
    }

    public function store()
    {
        $isAjax = $this->request->isAJAX();

        $locationId = $this->request->getPost('location_id');

        // Jika memilih lokasi tertentu, cek akses user
        if ($locationId && !can_access_location($locationId)) {
            if ($isAjax) {
                return $this->respondError(
                    'Anda tidak memiliki akses ke lokasi tersebut.',
                    403
                );
            }

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Anda tidak memiliki akses ke lokasi tersebut.'
                );
        }

        // Stok opname dibedakan: 'Aset' (barang aset saja) atau
        // 'Stok' (barang stok saja), tidak keduanya.
        $opnameType = $this->request->getPost('opname_type') === 'Stok'
            ? 'Stok'
            : 'Aset';

        $code = make_unique_code('stock_opnames', 'opname_code', 'SO-' . date('YmdHis'));

        $this->opnameModel->insert([
            'opname_code' => $code,
            'opname_date' => $this->request->getPost('opname_date'),
            'location_id' => $locationId ?: null,
            'opname_type' => $opnameType,
            'status'      => 'Draft',
            'notes'       => $this->request->getPost('notes'),
            'created_by'  => session()->get('user_id'),
        ]);

        $opnameId = $this->opnameModel->getInsertID();

        if ($opnameType === 'Aset') {
            /*
         * Ambil aset berdasarkan lokasi.
         * Scope sama persis dengan halaman /assets (tidak ada filter
         * status/tanggal tersembunyi), supaya jumlahnya sama.
         */
            $builder = $this->assetModel;

            if ($locationId) {
                $builder->where('location_id', $locationId);
            } elseif (has_location_restriction()) {
                // User dengan pembatasan lokasi hanya boleh opname
                // terhadap lokasi yang menjadi hak aksesnya.
                $builder->whereIn(
                    'location_id',
                    user_location_ids()
                );
            }

            $assets = $builder->findAll();

            foreach ($assets as $asset) {
                $this->detailModel->insert([
                    'stock_opname_id'  => $opnameId,
                    'asset_id'         => $asset['id'],
                    'is_found'         => true,
                    'condition_status' => $asset['condition_status'],
                ]);
            }
        } else {
            /*
             * Barang stok (non-identitas):
             * catat stok sistem saat opname dibuat untuk perhitungan fisik.
             */
            $stockBuilder = $this->stockItemModel
                ->where('is_active', 1);

            if ($locationId) {
                $stockBuilder->where('location_id', $locationId);
            } elseif (has_location_restriction()) {
                $stockBuilder->whereIn(
                    'location_id',
                    user_location_ids()
                );
            }

            $stockItems = $stockBuilder->findAll();

            foreach ($stockItems as $stockItem) {
                $this->stockDetailModel->insert([
                    'stock_opname_id' => $opnameId,
                    'stock_item_id'   => $stockItem['id'],
                    'system_qty'      => $stockItem['quantity'],
                    'physical_qty'    => null,
                ]);
            }
        }

        if ($isAjax) {
            return $this->respondSuccess('Stock opname berhasil dibuat.', [
                'id'   => $opnameId,
                'code' => $code,
            ]);
        }

        return redirect()
            ->to('/stock-opnames/' . $opnameId)
            ->with('success', 'Stock opname berhasil dibuat.');
    }

    public function show($id)
    {
        $opname = $this->opnameModel
            ->select('
            stock_opnames.*,
            locations.name as location_name,
            locations.building,
            locations.room
        ')
            ->join(
                'locations',
                'locations.id = stock_opnames.location_id',
                'left'
            )
            ->find($id);

        if (!$opname) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Cek akses lokasi
        if (
            $opname['location_id']
            && !can_access_location($opname['location_id'])
        ) {
            return redirect()
                ->to('/stock-opnames')
                ->with(
                    'error',
                    'Anda tidak memiliki akses ke stock opname tersebut.'
                );
        }

        /*
     * Jika opname mencakup semua lokasi,
     * user dengan pembatasan lokasi tetap hanya boleh
     * melihat detail aset dari lokasi yang menjadi haknya.
     */
        $builder = $this->detailModel
            ->select('
            stock_opname_details.*,
            assets.asset_code,
            assets.name as asset_name,
            assets.serial_number
        ')
            ->join(
                'assets',
                'assets.id = stock_opname_details.asset_id'
            )
            ->where(
                'stock_opname_id',
                $id
            );

        if (
            !$opname['location_id']
            && has_location_restriction()
        ) {
            $builder->whereIn(
                'assets.location_id',
                user_location_ids()
            );
        }

        $details = $builder
            ->orderBy('assets.name', 'ASC')
            ->findAll();

        /*
         * Detail barang stok (non-identitas)
         */
        $stockBuilder = $this->stockDetailModel
            ->select('
                stock_opname_stock_details.*,
                stock_items.item_code,
                stock_items.name as item_name,
                stock_items.satuan,
                stock_items.location_id as stock_item_location_id
            ')
            ->join(
                'stock_items',
                'stock_items.id = stock_opname_stock_details.stock_item_id'
            )
            ->where(
                'stock_opname_stock_details.stock_opname_id',
                $id
            );

        if (
            !$opname['location_id']
            && has_location_restriction()
        ) {
            $stockBuilder->whereIn(
                'stock_items.location_id',
                user_location_ids()
            );
        }

        $stockDetails = $stockBuilder
            ->orderBy('stock_items.name', 'ASC')
            ->findAll();

        return view('stock_opnames/show', [
            'title'        => 'Detail Stock Opname',
            'opname'       => $opname,
            'details'      => $details,
            'stockDetails' => $stockDetails,
        ]);
    }

    public function updateDetail($detailId)
    {
        $isAjax = $this->request->isAJAX();

        $detail = $this->detailModel->find($detailId);

        if (!$detail) {
            if ($isAjax) {
                return $this->respondError('Detail tidak ditemukan.', 404);
            }

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Opname yang sudah selesai/dibatalkan tidak boleh diubah
        $opname = $this->opnameModel->find($detail['stock_opname_id']);

        if ($opname['status'] !== 'Draft') {
            if ($isAjax) {
                return $this->respondError('Stock opname sudah tidak dapat diubah.', 409);
            }

            return redirect()->back()
                ->with(
                    'error',
                    'Stock opname sudah tidak dapat diubah.'
                );
        }

        $isFound = $this->request->getPost('is_found') ? true : false;

        $this->detailModel->update($detailId, [
            'is_found'         => $isFound,
            'condition_status' => $this->request->getPost('condition_status'),
            'notes'            => $this->request->getPost('notes'),
            'checked_at'       => date('Y-m-d H:i:s'),
        ]);

        if ($isAjax) {
            return $this->respondSuccess('Hasil pemeriksaan berhasil disimpan.', [
                'is_found'         => $isFound,
                'condition_status' => $this->request->getPost('condition_status'),
                'notes'            => $this->request->getPost('notes'),
                'checked_at'       => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->back()
            ->with('success', 'Hasil pemeriksaan berhasil disimpan.');
    }

    public function updateStockDetail($detailId)
    {
        $isAjax = $this->request->isAJAX();

        $detail = $this->stockDetailModel
            ->select('
                stock_opname_stock_details.*,
                stock_items.location_id as stock_item_location_id
            ')
            ->join(
                'stock_items',
                'stock_items.id = stock_opname_stock_details.stock_item_id'
            )
            ->where('stock_opname_stock_details.id', $detailId)
            ->first();

        if (!$detail) {
            if ($isAjax) {
                return $this->respondError('Detail tidak ditemukan.', 404);
            }

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Cek akses lokasi barang stok
        if (!can_access_location($detail['stock_item_location_id'])) {
            if ($isAjax) {
                return $this->respondError('Anda tidak memiliki akses ke barang stok tersebut.', 403);
            }

            return redirect()->back()
                ->with(
                    'error',
                    'Anda tidak memiliki akses ke barang stok tersebut.'
                );
        }

        // Opname yang sudah selesai/dibatalkan tidak boleh diubah
        $opname = $this->opnameModel->find($detail['stock_opname_id']);

        if ($opname['status'] !== 'Draft') {
            if ($isAjax) {
                return $this->respondError('Stock opname sudah tidak dapat diubah.', 409);
            }

            return redirect()->back()
                ->with(
                    'error',
                    'Stock opname sudah tidak dapat diubah.'
                );
        }

        if (!$this->validate([
            'physical_qty' => 'required|is_natural',
            'notes'        => 'permit_empty',
        ])) {
            if ($isAjax) {
                return $this->respondErrors('Data tidak valid.', $this->validator->getErrors());
            }

            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $physicalQty = (int) $this->request->getPost('physical_qty');

        $this->stockDetailModel->update($detailId, [
            'physical_qty' => $physicalQty,
            'notes'        => $this->request->getPost('notes'),
            'checked_at'   => date('Y-m-d H:i:s'),
        ]);

        if ($isAjax) {
            return $this->respondSuccess('Hasil hitung fisik berhasil disimpan.', [
                'physical_qty' => $physicalQty,
                'system_qty'   => (int) $detail['system_qty'],
                'diff'         => $physicalQty - (int) $detail['system_qty'],
                'notes'        => $this->request->getPost('notes'),
                'checked_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->back()
            ->with('success', 'Hasil hitung fisik berhasil disimpan.');
    }

    public function finish($id)
    {
        $isAjax = $this->request->isAJAX();

        $opname = $this->opnameModel->find($id);

        if (!$opname) {
            if ($isAjax) {
                return $this->respondError('Stock opname tidak ditemukan.', 404);
            }

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Hanya bisa diselesaikan dari Draft; dibatalkan/selesai tidak bisa.
        if ($opname['status'] !== 'Draft') {
            if ($isAjax) {
                return $this->respondError('Stock opname sudah tidak dapat diselesaikan.', 409);
            }

            return redirect()->back()
                ->with(
                    'error',
                    'Stock opname sudah tidak dapat diselesaikan.'
                );
        }

        $db = db_connect();
        $db->transStart();

        // Terapkan hasil opname secara atomik bersama status Selesai.
        $this->applyOpnameResults($db, $opname);

        $this->opnameModel->update($id, [
            'status' => 'Selesai',
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            if ($isAjax) {
                return $this->respondError('Gagal menyimpan hasil stock opname.', 500);
            }

            return redirect()->back()
                ->with('error', 'Gagal menyimpan hasil stock opname.');
        }

        if ($isAjax) {
            return $this->respondSuccess('Stock opname telah diselesaikan.', [
                'status' => 'Selesai',
            ]);
        }

        return redirect()->to('/stock-opnames/' . $id)
            ->with('success', 'Stock opname telah diselesaikan.');
    }

    /**
     * Terapkan hasil opname: stok final + mutasi, dan kondisi/status aset.
     */
    private function applyOpnameResults($db, array $opname): void
    {
        $opnameId   = (int) $opname['id'];
        $opnameDate = $opname['opname_date'] ?: date('Y-m-d');
        $reason     = 'Stok opname ' . $opname['opname_code'];
        $createdBy  = session()->get('user_id');
        $type       = $opname['opname_type'] ?? 'Aset';

        if ($type === 'Stok') {
            $rows = $db->table('stock_opname_stock_details s')
                ->select('s.*, i.location_id, i.satuan')
                ->join('stock_items i', 'i.id = s.stock_item_id')
                ->where('s.stock_opname_id', $opnameId)
                ->get()->getResultArray();

            foreach ($rows as $row) {
                // Barang yang tidak dihitung dilewati.
                if ($row['physical_qty'] === null) {
                    continue;
                }

                $physical = (int) $row['physical_qty'];
                $system   = (int) $row['system_qty'];
                $diff     = $physical - $system;

                // Stok final = hasil hitung fisik.
                $db->table('stock_items')
                    ->set('quantity', $physical)
                    ->where('id', (int) $row['stock_item_id'])
                    ->update();

                if ($diff === 0) {
                    continue;
                }

                $db->table('inventory_transactions')->insert([
                    'transaction_code' => $this->transactionModel->generateCode(),
                    'transaction_date' => $opnameDate,
                    'transaction_type' => $diff > 0 ? 'Penyesuaian Naik' : 'Penyesuaian Turun',
                    'item_type'        => 'Barang Stok',
                    'stock_item_id'    => (int) $row['stock_item_id'],
                    'quantity'         => abs($diff),
                    'from_location_id' => $diff < 0 ? $row['location_id'] : null,
                    'to_location_id'   => $diff > 0 ? $row['location_id'] : null,
                    'reference_type'   => 'stock_opname',
                    'reference_id'     => $opnameId,
                    'reason'           => $reason,
                    'created_by'       => $createdBy,
                    'created_at'       => date('Y-m-d H:i:s'),
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);
            }

            return;
        }

        // Barang aset: tulis balik kondisi + ditemukan ke tabel assets.
        $rows = $db->table('stock_opname_details d')
            ->select('d.*, a.asset_status')
            ->join('assets a', 'a.id = d.asset_id')
            ->where('d.stock_opname_id', $opnameId)
            ->get()->getResultArray();

        foreach ($rows as $row) {
            $data = [];

            if (!empty($row['condition_status'])) {
                $data['condition_status'] = $row['condition_status'];
            }

            if ((int) $row['is_found'] === 1) {
                // Ditemukan: pulihkan hanya bila sebelumnya ditandai tidak digunakan;
                // jangan menimpa Dipinjam/Maintenance.
                if (($row['asset_status'] ?? null) === 'Tidak Digunakan') {
                    $data['asset_status'] = 'Aktif';
                }
            } else {
                // Tidak ditemukan: tandai barang tidak digunakan.
                $data['asset_status'] = 'Tidak Digunakan';
            }

            if ($data !== []) {
                $db->table('assets')
                    ->set($data)
                    ->where('id', (int) $row['asset_id'])
                    ->update();
            }
        }
    }

    public function cancel($id)
    {
        $isAjax = $this->request->isAJAX();

        $opname = $this->opnameModel->find($id);

        if (!$opname) {
            if ($isAjax) {
                return $this->respondError('Stock opname tidak ditemukan.', 404);
            }

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Hanya stok opname Draft yang bisa dibatalkan.
        if ($opname['status'] !== 'Draft') {
            if ($isAjax) {
                return $this->respondError('Stock opname tidak dapat dibatalkan.', 409);
            }

            return redirect()->back()
                ->with(
                    'error',
                    'Stock opname tidak dapat dibatalkan.'
                );
        }

        // Hanya mengubah status; tidak ada stok yang perlu dikembalikan.
        $this->opnameModel->update($id, [
            'status' => 'Dibatalkan',
        ]);

        if ($isAjax) {
            return $this->respondSuccess('Stock opname telah dibatalkan.', [
                'status' => 'Dibatalkan',
            ]);
        }

        return redirect()->to('/stock-opnames/' . $id)
            ->with('success', 'Stock opname telah dibatalkan.');
    }
}
