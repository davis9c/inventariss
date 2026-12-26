<?php

use App\Libraries\PublicId;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Verifikasi pembaruan UX: respons JSON/AJAX, protokol DataTables
 * server-side, dan jalur non-AJAX yang tetap dipertahankan.
 *
 * @internal
 */
final class UiAjaxTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate = true;

    protected $migrateOnce = true;

    protected $namespace = null;

    protected int $adminId = 0;
    protected array $ids = [
        'users'      => [],
        'categories' => [],
        'units'      => [],
        'locations'  => [],
        'assets'     => [],
        'stock_items' => [],
        'transactions' => [],
        'opnames'    => [],
        'item_images' => [],
    ];

    /** @var list<string> Berkas gambar test yang harus dibersihkan saat tearDown. */
    protected array $imageFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $db = db_connect();

        $this->insert('categories', [
            'name'      => 'TEST-CAT',
            'is_active' => 1,
        ]);

        $this->insert('units', [
            'name'      => 'TEST-UNIT',
            'code'      => 'TEST-UNIT-' . uniqid(),
            'is_active' => 1,
        ]);

        $this->insert('locations', [
            'name'      => 'TEST-LOK-1',
            'building'  => 'Gedung A',
            'room'      => 'Ruang 1',
            'is_active' => 1,
        ]);

        $this->insert('locations', [
            'name'      => 'TEST-LOK-2',
            'building'  => 'Gedung B',
            'room'      => 'Ruang 2',
            'is_active' => 1,
        ]);

        $this->insert('users', [
            'username'  => 'TEST-ADMIN-' . uniqid(),
            'password'  => password_hash('secret', PASSWORD_DEFAULT),
            'name'      => 'Test Admin',
            'is_active' => 1,
        ]);

        $this->adminId = $this->ids['users'][0];

        $this->insert('assets', [
            'asset_code'       => 'TEST-ASET-1-' . uniqid(),
            'name'             => 'TEST-ASET-NAMA',
            'category_id'      => $this->ids['categories'][0],
            'unit_id'          => $this->ids['units'][0],
            'location_id'      => $this->ids['locations'][0],
            'condition_status' => 'Baik',
            'asset_status'     => 'Aktif',
        ]);

        $this->insert('assets', [
            'asset_code'       => 'TEST-ASET-2-' . uniqid(),
            'name'             => 'TEST-ASET-HAPUS',
            'category_id'      => $this->ids['categories'][0],
            'unit_id'          => $this->ids['units'][0],
            'location_id'      => $this->ids['locations'][0],
            'condition_status' => 'Baik',
            'asset_status'     => 'Aktif',
        ]);

        $this->insert('stock_items', [
            'item_code'   => 'TEST-STK-1-' . uniqid(),
            'name'        => 'TEST-STK-NAMA',
            'category_id' => $this->ids['categories'][0],
            'unit_id'     => $this->ids['units'][0],
            'location_id' => $this->ids['locations'][0],
            'satuan'      => 'pcs',
            'quantity'    => 5,
            'is_active'   => 1,
        ]);

        $this->withSession([
            'user_id'      => $this->adminId,
            'username'     => 'testadmin',
            'location_ids' => [],
            'name'         => 'Test Admin',
            'role_ids'     => [1],
            'roles'        => ['Super Admin'],
            'permissions'  => ['*'],
            'isLoggedIn'   => true,
            // AuthFilter me-refresh token kalau token_expiry kosong/lewat.
            // Test ini tidak menguji alur refresh, jadi sesi dibuat valid.
            'token_expiry' => time() + 3600,
        ]);
    }

    private function insert(string $table, array $data): int
    {
        if ($table === 'assets') {
            $data['public_id'] = PublicId::asset();
        } elseif ($table === 'stock_items') {
            $data['public_id'] = PublicId::stockItem();
        }

        $db = db_connect();
        $db->table($table)->insert($data);
        $id = (int) $db->insertID();
        $this->ids[$table][] = $id;

        return $id;
    }

    /**
     * Baris foto lokasi untuk test. Kalau $contents diisi, berkas fisiknya
     * ikut dibuat di folder gambar supaya endpoint penyaji bisa diuji.
     */
    private function insertLocationImage(int $locationId, ?string $contents = null): int
    {
        $storedName = 'test-location-' . uniqid() . '.png';

        if ($contents !== null) {
            $path = \App\Libraries\AttachmentStorage::images()->dir()
                . DIRECTORY_SEPARATOR . $storedName;
            file_put_contents($path, $contents);
            $this->imageFiles[] = $path;
        }

        $imageId = (int) (new \App\Models\ItemImageModel())->insert([
            'item_type'     => \App\Models\ItemImageModel::TYPE_LOCATION,
            'item_id'       => $locationId,
            'title'         => 'Foto lokasi',
            'stored_name'   => $storedName,
            'original_name' => 'ruangan.png',
            'mime_type'     => 'image/png',
            'extension'     => 'png',
            'size_bytes'    => 10,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->ids['item_images'][] = $imageId;

        return $imageId;
    }

    protected function tearDown(): void
    {
        foreach ($this->imageFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        $db = db_connect();

        if (! empty($this->ids['opnames'])) {
            $db->table('stock_opname_stock_details')
                ->whereIn('stock_opname_id', $this->ids['opnames'])
                ->delete();
            $db->table('stock_opname_details')
                ->whereIn('stock_opname_id', $this->ids['opnames'])
                ->delete();
            $db->table('stock_opnames')
                ->whereIn('id', $this->ids['opnames'])
                ->delete();
        }

        // Hapus semua transaksi yang menyinggung aset/stok test
        // (termasuk yang dibuat oleh controller saat test berjalan)
        $tx = $db->table('inventory_transactions')->groupStart();
        $txCond = false;
        if (! empty($this->ids['assets'])) {
            $tx->whereIn('asset_id', $this->ids['assets']);
            $txCond = true;
        }
        if (! empty($this->ids['stock_items'])) {
            $tx->orWhereIn('stock_item_id', $this->ids['stock_items']);
            $txCond = true;
        }
        if (! empty($this->ids['transactions'])) {
            $tx->orWhereIn('id', $this->ids['transactions']);
            $txCond = true;
        }
        if ($txCond) {
            $tx->groupEnd()->delete();
        }

        if (! empty($this->ids['assets'])) {
            $db->table('asset_mutations')
                ->whereIn('asset_id', $this->ids['assets'])
                ->delete();
            $db->table('assets')
                ->whereIn('id', $this->ids['assets'])
                ->delete();
        }

        if (! empty($this->ids['stock_items'])) {
            $db->table('stock_items')
                ->whereIn('id', $this->ids['stock_items'])
                ->delete();
        }

        if (! empty($this->ids['item_images'])) {
            $db->table('item_images')
                ->whereIn('id', $this->ids['item_images'])
                ->delete();
        }

        if (! empty($this->ids['users'])) {
            $db->table('users')
                ->whereIn('id', $this->ids['users'])
                ->delete();
        }

        if (! empty($this->ids['locations'])) {
            $db->table('locations')
                ->whereIn('id', $this->ids['locations'])
                ->delete();
        }

        if (! empty($this->ids['units'])) {
            $db->table('units')
                ->whereIn('id', $this->ids['units'])
                ->delete();
        }

        if (! empty($this->ids['categories'])) {
            $db->table('categories')
                ->whereIn('id', $this->ids['categories'])
                ->delete();
        }

        parent::tearDown();
    }

    private function ajaxHeaders(): array
    {
        return ['X-Requested-With' => 'XMLHttpRequest'];
    }

    private function json(CodeIgniter\Test\TestResponse $result): ?array
    {
        $this->assertStatus($result, 200);
        $decoded = json_decode($result->getJSON(), true);

        $this->assertIsArray($decoded, 'Respons bukan JSON: ' . substr($result->response()->getBody(), 0, 200));

        return $decoded;
    }

    private function assertStatus(CodeIgniter\Test\TestResponse $result, int $status): void
    {
        $this->assertSame($status, $result->response()->getStatusCode(), 'Status tidak sesuai. Body: ' . substr($result->response()->getBody(), 0, 300));
    }

    /* =========================================================
     * DataTables server-side
     * ========================================================= */

    public function testAssetsIndexReturnsDataTablesJson(): void
    {
        $result = $this->get('/assets?format=json&draw=1&start=0&length=25');

        $json = $this->json($result);

        $this->assertSame(1, $json['draw']);
        $this->assertGreaterThanOrEqual(1, $json['recordsTotal']);
        $this->assertLessThanOrEqual(25, count($json['data']));
        $this->assertArrayHasKey('asset_code', $json['data'][0]);
        $this->assertArrayHasKey('id', $json['data'][0]);
        $this->assertArrayHasKey('public_id', $json['data'][0]);
    }

    public function testAssetDetailUsesOpaquePublicId(): void
    {
        $assetId = $this->ids['assets'][0];
        $asset = db_connect()->table('assets')
            ->select('public_id')
            ->where('id', $assetId)
            ->get()
            ->getRowArray();

        $this->assertMatchesRegularExpression('/^a[a-f0-9]{32}$/', $asset['public_id']);
        $this->get('/assets/' . $assetId)->assertRedirectTo('/assets/' . $asset['public_id']);

        $this->get('/assets/' . $asset['public_id'])->assertStatus(200);
        $this->get('/assets/' . $assetId . '?format=json')->assertStatus(200);
    }

    public function testAssetsIndexJsonSearchFilters(): void
    {
        $result = $this->get('/assets?format=json&search[value]=TEST-ASET-NAMA');

        $json = $this->json($result);

        $this->assertGreaterThanOrEqual(1, $json['recordsFiltered']);
    }

    public function testAssetStoreAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/store', [
                'asset_code'       => 'TEST-ASET-BARU-' . uniqid(),
                'name'             => 'TEST-ASET-BARU-NAMA',
                'category_id'      => $this->ids['categories'][0],
                'unit_id'          => $this->ids['units'][0],
                'location_id'      => $this->ids['locations'][0],
                'condition_status' => 'Baik',
                'asset_status'     => 'Aktif',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertIsInt((int) $json['data']['id']);
        $this->ids['assets'][] = (int) $json['data']['id'];

        $row = db_connect()->table('assets')->where('id', $json['data']['id'])->get()->getRowArray();
        $this->assertSame('TEST-ASET-BARU-NAMA', $row['name']);
        $this->assertMatchesRegularExpression('/^a[a-f0-9]{32}$/', $row['public_id']);
    }

    public function testAssetStoreAjaxValidationErrors(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/store', [
                'asset_code' => '',
                'name'       => '',
            ]);

        $this->assertStatus($result, 422);

        $json = json_decode($result->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertArrayHasKey('name', $json['errors']);
    }

    public function testStockItemsIndexReturnsDataTablesJson(): void
    {
        $result = $this->get('/stock-items?format=json&draw=1&start=0&length=25');

        $json = $this->json($result);

        $this->assertSame(1, $json['draw']);
        $this->assertGreaterThanOrEqual(1, $json['recordsTotal']);
        $this->assertArrayHasKey('item_code', $json['data'][0]);
        $this->assertArrayHasKey('quantity', $json['data'][0]);
        $this->assertArrayHasKey('public_id', $json['data'][0]);
    }

    public function testStockItemDetailUsesOpaquePublicId(): void
    {
        $itemId = $this->ids['stock_items'][0];
        $item = db_connect()->table('stock_items')
            ->select('public_id')
            ->where('id', $itemId)
            ->get()
            ->getRowArray();

        $this->assertMatchesRegularExpression('/^s[a-f0-9]{32}$/', $item['public_id']);
        $this->get('/stock-items/' . $itemId)->assertRedirectTo('/stock-items/' . $item['public_id']);

        $this->get('/stock-items/' . $item['public_id'])->assertStatus(200);
        $this->get('/stock-items/' . $itemId . '?format=json')->assertStatus(200);
    }

    public function testLocationDetailDataReturnsSummaryCounts(): void
    {
        $locationId = $this->ids['locations'][0];

        $json = $this->json($this->get('/locations/data/' . $locationId));

        $this->assertSame($locationId, (int) $json['id']);
        $this->assertSame(2, (int) $json['asset_count']);
        $this->assertSame(1, (int) $json['stock_item_count']);
        $this->assertArrayHasKey('image_id', $json);
        $this->assertNull($json['image_id']);

        // Lokasi kedua tidak punya aset maupun barang stok.
        $empty = $this->json($this->get('/locations/data/' . $this->ids['locations'][1]));
        $this->assertSame(0, (int) $empty['asset_count']);
        $this->assertSame(0, (int) $empty['stock_item_count']);
    }

    public function testLocationDetailDataReturnsPhotoId(): void
    {
        $locationId = $this->ids['locations'][0];
        $imageId    = $this->insertLocationImage($locationId);

        $this->assertGreaterThan(0, $imageId);

        $json = $this->json($this->get('/locations/data/' . $locationId));

        $this->assertSame($imageId, (int) $json['image_id']);

        // Kolom thumbnail di DataTable memakai subquery yang sama.
        $list = $this->json($this->get('/locations?format=json&draw=1&start=0&length=25'));
        $row  = null;

        foreach ($list['data'] as $candidate) {
            if ((int) $candidate['id'] === $locationId) {
                $row = $candidate;
                break;
            }
        }

        $this->assertNotNull($row);
        $this->assertSame($imageId, (int) $row['image_id']);
    }

    public function testLocationDeletePurgesItsPhoto(): void
    {
        $locationId = $this->ids['locations'][1];
        $imageId    = $this->insertLocationImage($locationId);

        $this->assertGreaterThan(0, $imageId);

        $json = $this->json(
            $this->withHeaders($this->ajaxHeaders())
                ->post('/locations/delete/' . $locationId)
        );

        $this->assertTrue($json['success']);

        $row = db_connect()
            ->table('item_images')
            ->where('id', $imageId)
            ->get()
            ->getRowArray();

        $this->assertNull($row, 'Foto lokasi harus ikut terhapus bersama lokasinya.');
    }

    public function testLocationPhotoIsServedAndDeletedAjax(): void
    {
        $locationId = $this->ids['locations'][0];

        // PNG 1x1 transparan, cukup untuk memastikan byte-nya disajikan apa adanya.
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        );

        $imageId = $this->insertLocationImage($locationId, $png);
        $file    = $this->imageFiles[0];

        $result = $this->get('/locations/images/' . $imageId);

        $this->assertStatus($result, 200);
        $this->assertSame('image/png', $result->response()->getHeaderLine('Content-Type'));
        $this->assertSame($png, $result->response()->getBody());

        $json = $this->json(
            $this->withHeaders($this->ajaxHeaders())
                ->post('/locations/images/' . $imageId . '/delete')
        );

        $this->assertTrue($json['success']);

        $row = db_connect()
            ->table('item_images')
            ->where('id', $imageId)
            ->get()
            ->getRowArray();

        $this->assertNull($row);
        $this->assertFileDoesNotExist($file);
    }

    public function testLocationPhotoEndpointRejectsNonLocationImage(): void
    {
        // Gambar milik aset tidak boleh bisa dibaca lewat endpoint foto ruangan.
        $imageId = (int) (new \App\Models\ItemImageModel())->insert([
            'item_type'     => \App\Models\ItemImageModel::TYPE_ASSET,
            'item_id'       => $this->ids['assets'][0],
            'title'         => 'Foto aset',
            'stored_name'   => 'test-asset-' . uniqid() . '.png',
            'original_name' => 'aset.png',
            'mime_type'     => 'image/png',
            'extension'     => 'png',
            'size_bytes'    => 10,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->ids['item_images'][] = $imageId;

        // FeatureTest melempar PageNotFoundException, bukan mengubahnya
        // menjadi respons 404 seperti pada server sungguhan.
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);

        $this->get('/locations/images/' . $imageId);
    }

    public function testLocationsIndexShowsSummaryAndPhotoControls(): void
    {
        $json = $this->json($this->get('/locations?format=json&draw=1&start=0&length=25'));

        $this->assertSame(1, $json['draw']);
        $this->assertArrayHasKey('image_id', $json['data'][0]);

        $result = $this->get('/locations');
        $this->assertStatus($result, 200);

        $body = $result->response()->getBody();
        $this->assertStringContainsString('detailLocationPhotoInput', $body);
        $this->assertStringContainsString('detailLocationStockCount', $body);
        $this->assertStringNotContainsString('detailLocationAssets', $body);
    }

    public function testStockMovementsIndexReturnsDataTablesJson(): void
    {
        $db = db_connect();
        $db->table('inventory_transactions')->insert([
            'transaction_code' => 'TRX-TEST-1',
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'Masuk',
            'item_type'        => 'Barang Stok',
            'stock_item_id'    => $this->ids['stock_items'][0],
            'quantity'         => 3,
            'to_location_id'   => $this->ids['locations'][0],
            'created_by'       => $this->adminId,
        ]);
        $this->ids['transactions'][] = $db->insertID();

        $result = $this->get('/stock-movements?format=json&draw=1&start=0&length=25');

        $json = $this->json($result);

        $this->assertGreaterThanOrEqual(1, $json['recordsTotal']);
        $this->assertSame(1, $json['draw']);
    }

    public function testStockMovementsJsonFilterByItemType(): void
    {
        $result = $this->get('/stock-movements?format=json&item_type=Aset');

        $json = $this->json($result);

        $this->assertIsArray($json['data']);
    }

    public function testAssetMutationsIndexReturnsDataTablesJson(): void
    {
        $db = db_connect();
        $db->table('inventory_transactions')->insert([
            'transaction_code' => 'TRX-TEST-2',
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'Mutasi',
            'item_type'        => 'Aset',
            'asset_id'         => $this->ids['assets'][0],
            'quantity'         => 1,
            'from_location_id' => $this->ids['locations'][0],
            'to_location_id'   => $this->ids['locations'][1],
            'created_by'       => $this->adminId,
        ]);
        $this->ids['transactions'][] = $db->insertID();

        $result = $this->get('/asset-mutations?format=json&draw=1&start=0&length=25');

        $json = $this->json($result);

        $this->assertGreaterThanOrEqual(1, $json['recordsTotal']);
        $this->assertArrayHasKey('asset_name', $json['data'][0]);
    }

    public function testStockOpnamesIndexReturnsDataTablesJson(): void
    {
        $result = $this->post('/stock-opnames/store', [
            'opname_date' => date('Y-m-d'),
            'location_id' => $this->ids['locations'][0],
        ]);
        $this->assertStatus($result, 302);

        $opname = db_connect()->table('stock_opnames')
            ->where('location_id', $this->ids['locations'][0])
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($opname);
        $this->ids['opnames'][] = $opname['id'];

        $result = $this->get('/stock-opnames?format=json&draw=1&start=0&length=25');

        $json = $this->json($result);

        $this->assertGreaterThanOrEqual(1, $json['recordsTotal']);
        $this->assertArrayHasKey('opname_code', $json['data'][0]);
    }

    /* =========================================================
     * AJAX: aset
     * ========================================================= */

    public function testAssetUpdateAjaxReturnsValidationErrors(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/update/' . $this->ids['assets'][0], [
                'asset_code'  => 'TEST-ASET-EDIT',
                'name'        => '',
                'category_id' => $this->ids['categories'][0],
                'unit_id'     => $this->ids['units'][0],
                'location_id' => $this->ids['locations'][0],
            ]);

        $this->assertStatus($result, 422);

        $json = json_decode($result->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertArrayHasKey('name', $json['errors']);
    }

    public function testAssetUpdateAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/update/' . $this->ids['assets'][0], [
                'asset_code'       => 'TEST-ASET-EDIT-2-' . uniqid(),
                'name'             => 'TEST-ASET-EDIT-NAMA',
                'category_id'      => $this->ids['categories'][0],
                'unit_id'          => $this->ids['units'][0],
                'location_id'      => $this->ids['locations'][0],
                'condition_status' => 'Rusak Ringan',
                'asset_status'     => 'Dipinjam',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);

        $row = db_connect()->table('assets')->where('id', $this->ids['assets'][0])->get()->getRowArray();
        $this->assertSame('TEST-ASET-EDIT-NAMA', $row['name']);
        $this->assertSame('Dipinjam', $row['asset_status']);
    }

    public function testAssetDeleteAjaxRejectedWhenHasHistory(): void
    {
        $db = db_connect();
        $db->table('inventory_transactions')->insert([
            'transaction_code' => 'TRX-TEST-3',
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'Perolehan',
            'item_type'        => 'Aset',
            'asset_id'         => $this->ids['assets'][0],
            'quantity'         => 1,
            'to_location_id'   => $this->ids['locations'][0],
            'created_by'       => $this->adminId,
        ]);
        $this->ids['transactions'][] = $db->insertID();

        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/delete/' . $this->ids['assets'][0]);

        $this->assertStatus($result, 409);

        $json = json_decode($result->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('riwayat', $json['message']);

        $this->assertNotNull(db_connect()->table('assets')->where('id', $this->ids['assets'][0])->get()->getRow());
    }

    public function testAssetDeleteAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/delete/' . $this->ids['assets'][1]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);

        $this->assertNull(db_connect()->table('assets')->where('id', $this->ids['assets'][1])->get()->getRow());
    }

    public function testAssetMutationAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/asset-mutations/store', [
                'asset_id'     => $this->ids['assets'][0],
                'to_location_id' => $this->ids['locations'][1],
                'to_unit_id'   => $this->ids['units'][0],
                'mutation_date' => date('Y-m-d'),
                'reason'       => 'TEST mutasi',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame((string) $this->ids['locations'][1], (string) $json['data']['location_id']);
        $this->assertSame('Mutasi', $json['data']['transaction']['transaction_type']);

        $row = db_connect()->table('assets')->where('id', $this->ids['assets'][0])->get()->getRowArray();
        $this->assertSame((string) $this->ids['locations'][1], (string) $row['location_id']);
    }

    public function testAssetOutAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/asset-out/' . $this->ids['assets'][0], [
                'transaction_date' => date('Y-m-d'),
                'reason'           => 'TEST keluar',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame('Keluar Perusahaan', $json['data']['asset_status']);
        $this->assertSame('Keluar Perusahaan', $json['data']['transaction']['transaction_type']);

        $row = db_connect()->table('assets')->where('id', $this->ids['assets'][0])->get()->getRowArray();
        $this->assertSame('Keluar Perusahaan', $row['asset_status']);
    }

    public function testAssetReturnAjaxSuccess(): void
    {
        db_connect()->table('assets')->where('id', $this->ids['assets'][0])->update([
            'asset_status' => 'Keluar Perusahaan',
        ]);

        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/assets/asset-return/' . $this->ids['assets'][0], [
                'transaction_date' => date('Y-m-d'),
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame('Aktif', $json['data']['asset_status']);
        $this->assertSame('Pengembalian', $json['data']['transaction']['transaction_type']);

        $row = db_connect()->table('assets')->where('id', $this->ids['assets'][0])->get()->getRowArray();
        $this->assertSame('Aktif', $row['asset_status']);
    }

    /* =========================================================
     * AJAX: barang stok
     * ========================================================= */

    public function testStockItemDetailEditModalPreselectsCurrentLocation(): void
    {
        $itemId     = $this->ids['stock_items'][0];
        $locationId = $this->ids['locations'][0];
        $publicId   = db_connect()->table('stock_items')
            ->where('id', $itemId)
            ->get()
            ->getRow('public_id');

        $result = $this->get('/stock-items/' . $publicId);

        $this->assertStatus($result, 200);

        $body = $result->response()->getBody();

        // Modal edit harus memuat lokasi barang saat ini dan memilihnya,
        // termasuk ketika hanya ada satu lokasi aktif.
        $this->assertMatchesRegularExpression(
            '/<select name="location_id"[^>]*>.*?<option value="' . $locationId . '" selected>/s',
            $body,
            'Lokasi barang saat ini harus tersedia dan terpilih pada modal edit.'
        );

        // Modal pindah lokasi tetap tidak boleh menawarkan lokasi asal.
        if (preg_match('/<select name="to_location_id"[^>]*>(.*?)<\/select>/s', $body, $matches) !== 1) {
            $this->fail('Select lokasi tujuan tidak ditemukan.');
        }

        $this->assertStringNotContainsString(
            '<option value="' . $locationId . '">',
            $matches[1],
            'Modal pindah lokasi tidak boleh menawarkan lokasi asal.'
        );
    }

    public function testStockItemStoreAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-items/store', [
                'item_code'   => 'TEST-STK-BARU-' . uniqid(),
                'name'        => 'TEST-STK-BARU-NAMA',
                'category_id' => $this->ids['categories'][0],
                'unit_id'     => $this->ids['units'][0],
                'location_id' => $this->ids['locations'][0],
                'satuan'      => 'box',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertIsInt((int) $json['data']['id']);

        $row = db_connect()->table('stock_items')->where('id', $json['data']['id'])->get()->getRowArray();
        $this->assertSame('TEST-STK-BARU-NAMA', $row['name']);
        $this->assertMatchesRegularExpression('/^s[a-f0-9]{32}$/', $row['public_id']);

        $this->ids['stock_items'][] = $row['id'];
    }

    public function testStockInAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-items/stock-in/' . $this->ids['stock_items'][0], [
                'quantity'         => 4,
                'transaction_date' => date('Y-m-d'),
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame(9, (int) $json['data']['quantity']);
        $this->assertSame('Masuk', $json['data']['transaction']['transaction_type']);

        $row = db_connect()->table('stock_items')->where('id', $this->ids['stock_items'][0])->get()->getRowArray();
        $this->assertSame(9, (int) $row['quantity']);
    }

    public function testStockOutAjaxInsufficientRejected(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-items/stock-out/' . $this->ids['stock_items'][0], [
                'quantity'         => 999,
                'transaction_date' => date('Y-m-d'),
            ]);

        $this->assertStatus($result, 409);

        $json = json_decode($result->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('tidak mencukupi', $json['message']);

        $row = db_connect()->table('stock_items')->where('id', $this->ids['stock_items'][0])->get()->getRowArray();
        $this->assertSame(5, (int) $row['quantity']);
    }

    public function testStockOutAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-items/stock-out/' . $this->ids['stock_items'][0], [
                'quantity'         => 2,
                'transaction_date' => date('Y-m-d'),
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame(3, (int) $json['data']['quantity']);
        $this->assertSame('Keluar', $json['data']['transaction']['transaction_type']);
    }

    public function testTransferAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-items/transfer/' . $this->ids['stock_items'][0], [
                'to_location_id'   => $this->ids['locations'][1],
                'transaction_date' => date('Y-m-d'),
                'reason'           => 'TEST pindah',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame((string) $this->ids['locations'][1], (string) $json['data']['location_id']);
        $this->assertSame('Pindah', $json['data']['transaction']['transaction_type']);

        $row = db_connect()->table('stock_items')->where('id', $this->ids['stock_items'][0])->get()->getRowArray();
        $this->assertSame((string) $this->ids['locations'][1], (string) $row['location_id']);
    }

    public function testAdjustmentDownAjaxSuccess(): void
    {
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-items/adjustment/' . $this->ids['stock_items'][0], [
                'adjustment_type'  => 'Turun',
                'quantity'         => 1,
                'transaction_date' => date('Y-m-d'),
                'reason'           => 'TEST selisih',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame(4, (int) $json['data']['quantity']);
        $this->assertSame('Penyesuaian Turun', $json['data']['transaction']['transaction_type']);
    }

    /* =========================================================
     * AJAX: stock opname
     * ========================================================= */

    public function testStockOpnameCheckAndFinishAjaxFlow(): void
    {
        $db = db_connect();

        // --- Stok opname BARANG STOK saja (opname_type=Stok) ---
        $result = $this->post('/stock-opnames/store', [
            'opname_date' => date('Y-m-d'),
            'location_id' => $this->ids['locations'][0],
            'opname_type' => 'Stok',
        ]);
        $this->assertStatus($result, 302);

        $stockOpname = $db->table('stock_opnames')
            ->where('location_id', $this->ids['locations'][0])
            ->where('opname_type', 'Stok')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($stockOpname);
        $this->ids['opnames'][] = $stockOpname['id'];

        // Tipe Stok tidak membawa baris aset.
        $this->assertNull(
            $db->table('stock_opname_details')->where('stock_opname_id', $stockOpname['id'])->get()->getRowArray()
        );

        $stockDetail = $db->table('stock_opname_stock_details')
            ->where('stock_opname_id', $stockOpname['id'])
            ->get()
            ->getRowArray();
        $this->assertNotNull($stockDetail);
        $this->assertSame(5, (int) $stockDetail['system_qty']);

        // Simpan hitung fisik via AJAX
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/stock-detail/' . $stockDetail['id'] . '/update', [
                'physical_qty' => 7,
                'notes'        => 'TEST hitung',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame(7, (int) $json['data']['physical_qty']);
        $this->assertSame(2, (int) $json['data']['diff']);

        // Selesaikan opname via AJAX
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/' . $stockOpname['id'] . '/finish');

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame('Selesai', $json['data']['status']);

        // Detail tidak boleh diubah setelah selesai
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/stock-detail/' . $stockDetail['id'] . '/update', [
                'physical_qty' => 8,
            ]);

        $this->assertStatus($result, 409);
        $json = json_decode($result->getJSON(), true);
        $this->assertFalse($json['success']);

        // --- Stok opname BARANG ASET saja (opname_type=Aset) ---
        $result = $this->withHeaders([])->post('/stock-opnames/store', [
            'opname_date' => date('Y-m-d'),
            'location_id' => $this->ids['locations'][0],
            'opname_type' => 'Aset',
        ]);
        $this->assertStatus($result, 302);

        $assetOpname = $db->table('stock_opnames')
            ->where('location_id', $this->ids['locations'][0])
            ->where('opname_type', 'Aset')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($assetOpname);
        $this->ids['opnames'][] = $assetOpname['id'];

        // Tipe Aset tidak membawa baris barang stok.
        $this->assertNull(
            $db->table('stock_opname_stock_details')->where('stock_opname_id', $assetOpname['id'])->get()->getRowArray()
        );

        // Jumlah aset sama persis dengan aset dalam lokasi (tidak disaring status/tanggal).
        $assetCount = $db->table('assets')->where('location_id', $this->ids['locations'][0])->countAllResults();
        $detailCount = $db->table('stock_opname_details')->where('stock_opname_id', $assetOpname['id'])->countAllResults();
        $this->assertSame($assetCount, $detailCount);

        // Periksa aset via AJAX
        $assetDetail = $db->table('stock_opname_details')
            ->where('stock_opname_id', $assetOpname['id'])
            ->where('asset_id', $this->ids['assets'][0])
            ->get()
            ->getRowArray();
        $this->assertNotNull($assetDetail);

        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/detail/' . $assetDetail['id'] . '/update', [
                'is_found'         => '1',
                'condition_status' => 'Baik',
                'notes'            => 'TEST ok',
            ]);

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertTrue((bool) $json['data']['is_found']);

        // Selesaikan stok opname barang aset via AJAX
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/' . $assetOpname['id'] . '/finish');

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame('Selesai', $json['data']['status']);

        // Detail aset tidak boleh diubah setelah selesai
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/detail/' . $assetDetail['id'] . '/update', [
                'is_found'         => '0',
                'condition_status' => 'Baik',
            ]);

        $this->assertStatus($result, 409);
    }


    public function testStokOpnameFinishUpdatesStock(): void
    {
        $db = db_connect();
        $itemId = $this->ids['stock_items'][0];

        // system 5, fisik 2 -> stok final 2 + Penyesuaian Turun 3
        $result = $this->withHeaders([])->post('/stock-opnames/store', [
            'opname_date' => date('Y-m-d'),
            'location_id' => $this->ids['locations'][0],
            'opname_type' => 'Stok',
        ]);
        $this->assertStatus($result, 302);

        $opname = $db->table('stock_opnames')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->ids['opnames'][] = $opname['id'];
        $detail = $db->table('stock_opname_stock_details')
            ->where('stock_opname_id', $opname['id'])->where('stock_item_id', $itemId)
            ->get()->getRowArray();
        $this->assertNotNull($detail);

        $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/stock-detail/' . $detail['id'] . '/update', ['physical_qty' => 2]);

        $this->withHeaders($this->ajaxHeaders())->post('/stock-opnames/' . $opname['id'] . '/finish');

        $qty = $db->table('stock_items')->where('id', $itemId)->get()->getRowArray()['quantity'];
        $this->assertSame(2, (int) $qty);

        $trx = $db->table('inventory_transactions')
            ->where('stock_item_id', $itemId)->where('reference_type', 'stock_opname')
            ->where('reference_id', $opname['id'])->get()->getRowArray();
        $this->assertNotNull($trx);
        $this->assertSame('Penyesuaian Turun', $trx['transaction_type']);
        $this->assertSame(3, (int) $trx['quantity']);
    }

    public function testAssetOpnameFinishUpdatesAsset(): void
    {
        $db = db_connect();
        $assetId = $this->ids['assets'][0];

        $result = $this->withHeaders([])->post('/stock-opnames/store', [
            'opname_date' => date('Y-m-d'),
            'location_id' => $this->ids['locations'][0],
            'opname_type' => 'Aset',
        ]);
        $this->assertStatus($result, 302);

        $opname = $db->table('stock_opnames')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->ids['opnames'][] = $opname['id'];
        $detail = $db->table('stock_opname_details')
            ->where('stock_opname_id', $opname['id'])->where('asset_id', $assetId)
            ->get()->getRowArray();
        $this->assertNotNull($detail);

        // kondisi lapangan + tidak ditemukan
        $this->withHeaders($this->ajaxHeaders())->post('/stock-opnames/detail/' . $detail['id'] . '/update', [
            'is_found' => '0', 'condition_status' => 'Rusak Berat',
        ]);
        $this->withHeaders($this->ajaxHeaders())->post('/stock-opnames/' . $opname['id'] . '/finish');

        $asset = $db->table('assets')->where('id', $assetId)->get()->getRowArray();
        $this->assertSame('Rusak Berat', $asset['condition_status']);
        $this->assertSame('Tidak Digunakan', $asset['asset_status']);
    }

    public function testStockOpnameCancelAjaxFlow(): void
    {
        $result = $this->post('/stock-opnames/store', [
            'opname_date' => date('Y-m-d'),
            'location_id' => $this->ids['locations'][0],
            'opname_type' => 'Aset',
        ]);
        $this->assertStatus($result, 302);

        $db = db_connect();
        $opname = $db->table('stock_opnames')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($opname);
        $this->ids['opnames'][] = $opname['id'];

        // Batalkan via AJAX
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/' . $opname['id'] . '/cancel');

        $json = $this->json($result);
        $this->assertTrue($json['success']);
        $this->assertSame('Dibatalkan', $json['data']['status']);

        $row = $db->table('stock_opnames')->where('id', $opname['id'])->get()->getRowArray();
        $this->assertSame('Dibatalkan', $row['status']);

        // Tidak bisa diselesaikan setelah dibatalkan
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/' . $opname['id'] . '/finish');
        $this->assertStatus($result, 409);

        // Detail tidak bisa diubah setelah dibatalkan
        $detail = $db->table('stock_opname_details')->where('stock_opname_id', $opname['id'])->get()->getRowArray();
        if ($detail) {
            $result = $this->withHeaders($this->ajaxHeaders())
                ->post('/stock-opnames/detail/' . $detail['id'] . '/update', [
                    'is_found'         => '1',
                    'condition_status' => 'Baik',
                ]);
            $this->assertStatus($result, 409);
        }

        // Tidak bisa dibatalkan dua kali
        $result = $this->withHeaders($this->ajaxHeaders())
            ->post('/stock-opnames/' . $opname['id'] . '/cancel');
        $this->assertStatus($result, 409);
    }

    /* =========================================================
     * Jalur non-AJAX tetap dipertahankan
     * ========================================================= */

    public function testNonAjaxAssetDeleteRedirects(): void
    {
        $result = $this->post('/assets/delete/' . $this->ids['assets'][1]);

        $this->assertStatus($result, 302);
        $result->assertHeader('Location', base_url('assets'));
    }

    public function testNonAjaxStockInRedirects(): void
    {
        $itemId   = $this->ids['stock_items'][0];
        $publicId = db_connect()->table('stock_items')
            ->where('id', $itemId)
            ->get()
            ->getRow('public_id');

        $result = $this->post('/stock-items/stock-in/' . $itemId, [
            'quantity'         => 1,
            'transaction_date' => date('Y-m-d'),
        ]);

        $this->assertStatus($result, 302);
        $result->assertHeader(
            'Location',
            base_url('stock-items/' . $publicId)
        );
    }

    public function testNonAjaxAssetUpdateRedirectsWithErrors(): void
    {
        $result = $this->post('/assets/update/' . $this->ids['assets'][0], [
            'asset_code'  => 'TEST-ASET-X',
            'name'        => '',
        ]);

        $this->assertStatus($result, 302);
        $result->assertSessionHas('errors');
    }
}
