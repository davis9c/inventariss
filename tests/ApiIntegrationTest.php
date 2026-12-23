<?php

use App\Models\ApiKeyModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Regresi integrasi API aset untuk APP Maintenance:
 * autentikasi X-API-Key, counter, masa berlaku, filter, dan ubah kondisi.
 *
 * @internal
 */
final class ApiIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate = true;

    protected $migrateOnce = true;

    protected $namespace = null;

    private int $categoryId = 0;
    private int $unitId = 0;
    private int $locationId = 0;
    private int $assetBaikId = 0;
    private int $assetRusakId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $db = db_connect();

        $this->categoryId = (int) $this->insert('categories', [
            'name'      => 'Elektronik-' . uniqid(),
            'is_active' => 1,
        ]);
        $this->unitId = (int) $this->insert('units', [
            'name'      => 'IT-' . uniqid(),
            'code'      => 'IT-' . uniqid(),
            'is_active' => 1,
        ]);
        $this->locationId = (int) $this->insert('locations', [
            'name'      => 'Ruang Server-' . uniqid(),
            'is_active' => 1,
        ]);

        $this->assetBaikId = (int) $this->insert('assets', [
            'asset_code'       => 'API-ASET-BAIK-' . uniqid(),
            'name'             => 'Laptop Baik',
            'category_id'      => $this->categoryId,
            'unit_id'          => $this->unitId,
            'location_id'      => $this->locationId,
            'condition_status' => 'Baik',
            'asset_status'     => 'Aktif',
        ]);
        $this->assetRusakId = (int) $this->insert('assets', [
            'asset_code'       => 'API-ASET-RUSAK-' . uniqid(),
            'name'             => 'Laptop Rusak',
            'category_id'      => $this->categoryId,
            'unit_id'          => $this->unitId,
            'location_id'      => $this->locationId,
            'condition_status' => 'Rusak Ringan',
            'asset_status'     => 'Aktif',
        ]);
    }

    private function insert(string $table, array $data): int
    {
        $db = db_connect();
        $db->table($table)->insert($data);

        return (int) $db->insertID();
    }

    private function createKey(string $plain, array $overrides = []): int
    {
        return (int) (new ApiKeyModel())->insert(array_merge([
            'name'          => 'APP Maintenance',
            'key_prefix'    => substr($plain, 0, 12),
            'key_hash'      => ApiKeyModel::hashKey($plain),
            'is_active'     => 1,
            'expires_at'    => date('Y-m-d H:i:s', time() + 3600),
            'request_count' => 0,
        ], $overrides), true);
    }

    private function loginAs(array $roles): void
    {
        $this->withSession([
            'user_id'      => 1,
            'username'     => 'tester',
            'name'         => 'Tester',
            'role_ids'     => [1],
            'roles'        => $roles,
            'location_ids' => [],
            'isLoggedIn'   => true,
            'token_expiry' => time() + 3600,
        ]);
    }

    public function testMissingInvalidInactiveAndExpiredKeysAreRejected(): void
    {
        $this->get('/api/v1/assets')->assertStatus(401);

        $this->withHeaders(['X-API-Key' => 'wrong-key'])
            ->get('/api/v1/assets')
            ->assertStatus(401);

        $plain = 'inv_live_inactive';
        $this->createKey($plain, ['is_active' => 0]);
        $this->withHeaders(['X-API-Key' => $plain])
            ->get('/api/v1/assets')
            ->assertStatus(401);

        $expired = 'inv_live_expired';
        $this->createKey($expired, ['expires_at' => date('Y-m-d H:i:s', time() - 60)]);
        $this->withHeaders(['X-API-Key' => $expired])
            ->get('/api/v1/assets')
            ->assertStatus(401);

        $row = db_connect()->table('api_keys')->where('key_hash', ApiKeyModel::hashKey($plain))->get()->getRowArray();
        $this->assertSame(0, (int) $row['request_count']);
    }

    public function testListAssetsWithFiltersAndCounter(): void
    {
        $plain = 'inv_live_' . bin2hex(random_bytes(8));
        $keyId = $this->createKey($plain);

        $result = $this->withHeaders(['X-API-Key' => $plain])
            ->get('/api/v1/assets?condition_status=Baik&page=1&per_page=10');
        $result->assertStatus(200);

        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['status']);
        $this->assertSame(1, $json['meta']['total']);
        $this->assertSame($this->assetBaikId, $json['data'][0]['id']);
        $this->assertSame('Baik', $json['data'][0]['condition_status']);
        $this->assertSame(10, $json['meta']['per_page']);

        $row = db_connect()->table('api_keys')->where('id', $keyId)->get()->getRowArray();
        $this->assertSame(1, (int) $row['request_count']);
        $this->assertNotNull($row['last_used_at']);

        $this->withHeaders(['X-API-Key' => $plain])->get('/api/v1/assets');
        $row = db_connect()->table('api_keys')->where('id', $keyId)->get()->getRowArray();
        $this->assertSame(2, (int) $row['request_count']);

        $searchResult = $this->withHeaders(['X-API-Key' => $plain])
            ->get('/api/v1/assets?search=Laptop%20Rusak');
        $searchJson = json_decode($searchResult->getJSON(), true);
        $this->assertSame(1, $searchJson['meta']['total']);
        $this->assertSame($this->assetRusakId, $searchJson['data'][0]['id']);
    }

    public function testInvalidFilterIsRejected(): void
    {
        $plain = 'inv_live_' . bin2hex(random_bytes(8));
        $this->createKey($plain);

        $this->withHeaders(['X-API-Key' => $plain])
            ->get('/api/v1/assets?condition_status=Hilang')
            ->assertStatus(422);

        $this->withHeaders(['X-API-Key' => $plain])
            ->get('/api/v1/assets?per_page=500')
            ->assertStatus(422);
    }

    public function testUpdateConditionEndpoint(): void
    {
        $plain = 'inv_live_' . bin2hex(random_bytes(8));
        $this->createKey($plain);

        $result = $this->withHeaders(['X-API-Key' => $plain])
            ->withBodyFormat('json')
            ->patch('/api/v1/assets/' . $this->assetBaikId . '/condition', [
                'condition_status' => 'Rusak Berat',
            ]);

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['status']);
        $this->assertSame('Rusak Berat', $json['data']['condition_status']);

        $row = db_connect()->table('assets')->where('id', $this->assetBaikId)->get()->getRowArray();
        $this->assertSame('Rusak Berat', $row['condition_status']);
    }

    public function testUpdateConditionInvalidValueAndMissingAsset(): void
    {
        $plain = 'inv_live_' . bin2hex(random_bytes(8));
        $this->createKey($plain);

        $this->withHeaders(['X-API-Key' => $plain])
            ->withBodyFormat('json')
            ->patch('/api/v1/assets/' . $this->assetBaikId . '/condition', [
                'condition_status' => 'Hilang',
            ])
            ->assertStatus(422);

        $row = db_connect()->table('assets')->where('id', $this->assetBaikId)->get()->getRowArray();
        $this->assertSame('Baik', $row['condition_status']);

        $this->withHeaders(['X-API-Key' => $plain])
            ->withBodyFormat('json')
            ->patch('/api/v1/assets/999999/condition', [
                'condition_status' => 'Baik',
            ])
            ->assertStatus(404);
    }

    public function testKeyManagementIsSuperAdminOnly(): void
    {
        $this->loginAs(['Admin Inventaris']);
        $this->get('/api-keys')->assertRedirectTo('/dashboard');

        $this->loginAs(['Super Admin']);
        $result = $this->get('/api-keys');
        $result->assertStatus(200);
    }

    public function testSuperAdminCanCreateKeyWithExpiry(): void
    {
        $this->loginAs(['Super Admin']);

        $expires = date('Y-m-d\TH:i', time() + 86400);
        $result = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/api-keys/store', [
                'name'       => 'APP Maintenance',
                'expires_at' => $expires,
            ]);

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertStringStartsWith(ApiKeyModel::KEY_PREFIX, $json['data']['key']);

        $plain = $json['data']['key'];
        $row = db_connect()->table('api_keys')->where('id', $json['data']['id'])->get()->getRowArray();
        $this->assertSame(ApiKeyModel::hashKey($plain), $row['key_hash']);
        $this->assertNotSame($plain, $row['key_hash']);
        $this->assertSame(0, (int) $row['request_count']);
        $this->assertGreaterThan(time(), strtotime($row['expires_at']));

        // Key yang baru dibuat langsung bisa dipakai.
        $apiResult = $this->withHeaders(['X-API-Key' => $plain])->get('/api/v1/assets');
        $apiResult->assertStatus(200);
    }

    public function testExpiredDateInThePastIsRejected(): void
    {
        $this->loginAs(['Super Admin']);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/api-keys/store', [
                'name'       => 'APP Maintenance',
                'expires_at' => date('Y-m-d\TH:i', time() - 3600),
            ])
            ->assertStatus(422);
    }
}
