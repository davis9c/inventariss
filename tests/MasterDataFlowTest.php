<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Create-flow smoke test for the active master-data routes.
 *
 * @internal
 */
final class MasterDataFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate = true;

    protected $migrateOnce = true;

    protected $namespace = null;

    private int $adminId = 0;

    /** @var array<string, list<int>> */
    private array $createdIds = [
        'categories' => [],
        'units'      => [],
        'locations'  => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $db = db_connect('tests');
        $db->table('users')->insert([
            'username'  => 'TEST-MASTER-' . bin2hex(random_bytes(5)),
            'password'  => password_hash('secret', PASSWORD_DEFAULT),
            'name'      => 'Test Master Admin',
            'is_active' => 1,
        ]);
        $this->adminId = (int) $db->insertID();
    }

    protected function tearDown(): void
    {
        $db = db_connect('tests');

        foreach ($this->createdIds as $table => $ids) {
            if ($ids !== []) {
                $db->table($table)->whereIn('id', $ids)->delete();
            }
        }

        if ($this->adminId > 0) {
            $db->table('users')->where('id', $this->adminId)->delete();
        }

        parent::tearDown();
    }

    public function testMasterDataCreateRoutesPersistRecords(): void
    {
        $suffix = bin2hex(random_bytes(5));

        $this->loginAsAdmin();
        $categoryName = 'TEST-CATEGORY-' . $suffix;
        $categoryResponse = $this->post('/categories/store', [
            'name'        => $categoryName,
            'description' => 'Feature test',
            'is_active'   => '1',
        ]);
        $this->createdIds['categories'][] = $this->findId('categories', 'name', $categoryName);
        $categoryResponse->assertRedirectTo('/categories');

        $this->loginAsAdmin();
        $unitCode = 'TEST-' . strtoupper($suffix);
        $unitResponse = $this->post('/units/store', [
            'name'        => 'TEST-UNIT-' . $suffix,
            'code'        => $unitCode,
            'description' => 'Feature test',
            'is_active'   => '1',
        ]);
        $this->createdIds['units'][] = $this->findId('units', 'code', $unitCode);
        $unitResponse->assertRedirectTo('/units');

        $this->loginAsAdmin();
        $locationName = 'TEST-LOCATION-' . $suffix;
        $locationResponse = $this->post('/locations/store', [
            'name'        => $locationName,
            'building'    => 'Gedung Test',
            'floor'       => 'L1',
            'room'        => 'R1',
            'description' => 'Feature test',
            'is_active'   => '1',
        ]);
        $this->createdIds['locations'][] = $this->findId('locations', 'name', $locationName);
        $locationResponse->assertRedirectTo('/locations');
    }

    private function loginAsAdmin(): void
    {
        $this->withSession([
            'user_id'      => $this->adminId,
            'username'     => 'test-master-admin',
            'location_ids' => [],
            'name'         => 'Test Master Admin',
            'role_ids'     => [1],
            'roles'        => ['Super Admin'],
            'permissions'  => ['*'],
            'isLoggedIn'   => true,
            'token_expiry' => time() + 3600,
        ]);
    }

    private function findId(string $table, string $column, string $value): int
    {
        $row = db_connect('tests')->table($table)
            ->select('id')
            ->where($column, $value)
            ->get()
            ->getRowArray();

        $this->assertNotNull($row, 'Expected the new record to be persisted.');

        return (int) $row['id'];
    }
}
