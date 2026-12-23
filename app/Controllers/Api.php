<?php

namespace App\Controllers;

use App\Models\AssetModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * API publik untuk integrasi aplikasi lain (mis. APP Maintenance).
 * Autentikasi memakai header X-API-Key lewat filter `apikey`.
 */
class Api extends BaseController
{
    private const CONDITIONS = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

    private const ASSET_STATUSES = [
        'Aktif',
        'Dipinjam',
        'Maintenance',
        'Tidak Digunakan',
        'Keluar Perusahaan',
    ];

    protected AssetModel $assetModel;

    public function __construct()
    {
        $this->assetModel = new AssetModel();
    }

    /**
     * GET /api/v1/assets
     */
    public function assets(): ResponseInterface
    {
        $filters = $this->readAssetFilters();

        if (is_string($filters)) {
            return $this->fail($filters, 422);
        }

        [$where, $page, $perPage] = $filters;

        $countBuilder = $this->assetQuery();
        $this->applyWhere($countBuilder, $where);
        $total = $countBuilder->countAllResults();

        $builder = $this->assetQuery();
        $this->applyWhere($builder, $where);
        $rows = $builder
            ->orderBy('assets.id', 'ASC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        return $this->ok(
            'OK',
            array_map([$this, 'formatAsset'], $rows),
            [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
            ]
        );
    }

    /**
     * PATCH /api/v1/assets/{id}/condition
     */
    public function updateCondition($id): ResponseInterface
    {
        $asset = $this->assetQuery()
            ->where('assets.id', (int) $id)
            ->get()
            ->getRowArray();

        if (! $asset) {
            return $this->fail('Barang tidak ditemukan.', 404);
        }

        $body = json_decode((string) $this->request->getBody(), true);
        if (! is_array($body)) {
            $body = $this->request->getPost() ?? [];
        }

        $condition = $body['condition_status'] ?? null;

        if (! is_string($condition) || ! in_array($condition, self::CONDITIONS, true)) {
            return $this->fail('Data tidak valid.', 422, [
                'condition_status' => 'Nilai harus salah satu dari: ' . implode(', ', self::CONDITIONS) . '.',
            ]);
        }

        $this->assetModel->update((int) $id, [
            'condition_status' => $condition,
        ]);

        $updated = $this->assetQuery()
            ->where('assets.id', (int) $id)
            ->get()
            ->getRowArray();

        return $this->ok('Kondisi barang berhasil diperbarui.', $this->formatAsset($updated));
    }

    private function assetQuery()
    {
        return db_connect()->table('assets')
            ->select('assets.*, categories.name AS category_name, units.name AS unit_name, locations.name AS location_name')
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->join('units', 'units.id = assets.unit_id', 'left')
            ->join('locations', 'locations.id = assets.location_id', 'left');
    }

    /**
     * @return array{0:array<string,mixed>,1:int,2:int}|string Pesan error bila filter tidak valid.
     */
    private function readAssetFilters()
    {
        $where = [];

        $search = $this->getScalar('search');
        if ($search !== '') {
            $where['search'] = $search;
        }

        foreach (['category_id', 'location_id', 'unit_id'] as $field) {
            $raw = $this->request->getGet($field);
            if ($raw === null || $raw === '') {
                continue;
            }

            $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                return $field . ' harus berupa bilangan bulat positif.';
            }
            $where[$field] = $value;
        }

        $condition = $this->getScalar('condition_status');
        if ($condition !== '') {
            if (! in_array($condition, self::CONDITIONS, true)) {
                return 'condition_status harus salah satu dari: ' . implode(', ', self::CONDITIONS) . '.';
            }
            $where['condition_status'] = $condition;
        }

        $status = $this->getScalar('asset_status');
        if ($status !== '') {
            if (! in_array($status, self::ASSET_STATUSES, true)) {
                return 'asset_status harus salah satu dari: ' . implode(', ', self::ASSET_STATUSES) . '.';
            }
            $where['asset_status'] = $status;
        }

        $updatedSince = $this->getScalar('updated_since');
        if ($updatedSince !== '') {
            $ts = strtotime($updatedSince);
            if ($ts === false) {
                return 'updated_since tidak valid. Gunakan format YYYY-MM-DD atau YYYY-MM-DD HH:MM:SS.';
            }
            $where['updated_since'] = date('Y-m-d H:i:s', $ts);
        }

        $page = filter_var($this->request->getGet('page') ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false) {
            return 'page harus berupa bilangan bulat minimal 1.';
        }

        $perPage = filter_var($this->request->getGet('per_page') ?? 25, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($perPage === false || $perPage > 100) {
            return 'per_page harus berupa bilangan bulat antara 1 dan 100.';
        }

        return [$where, $page, $perPage];
    }

    private function applyWhere($builder, array $where): void
    {
        if (isset($where['search'])) {
            $term = $where['search'];
            $builder->groupStart()
                ->like('assets.asset_code', $term)
                ->orLike('assets.name', $term)
                ->orLike('assets.brand', $term)
                ->orLike('assets.model', $term)
                ->orLike('assets.serial_number', $term)
                ->groupEnd();
        }

        foreach (['category_id', 'location_id', 'unit_id', 'condition_status', 'asset_status'] as $field) {
            if (isset($where[$field])) {
                $builder->where('assets.' . $field, $where[$field]);
            }
        }

        if (isset($where['updated_since'])) {
            $builder->where('assets.updated_at >=', $where['updated_since']);
        }
    }

    private function getScalar(string $name): string
    {
        $value = $this->request->getGet($name);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function formatAsset(array $row): array
    {
        return [
            'id'                => (int) $row['id'],
            'asset_code'        => $row['asset_code'],
            'name'              => $row['name'],
            'category_id'       => (int) $row['category_id'],
            'category_name'     => $row['category_name'],
            'unit_id'           => (int) $row['unit_id'],
            'unit_name'         => $row['unit_name'],
            'location_id'       => (int) $row['location_id'],
            'location_name'     => $row['location_name'],
            'brand'             => $row['brand'],
            'model'             => $row['model'],
            'serial_number'     => $row['serial_number'],
            'acquisition_year'  => $row['acquisition_year'] !== null ? (int) $row['acquisition_year'] : null,
            'acquisition_price' => (float) $row['acquisition_price'],
            'condition_status'  => $row['condition_status'],
            'asset_status'      => $row['asset_status'],
            'description'       => $row['description'],
            'created_at'        => $row['created_at'],
            'updated_at'        => $row['updated_at'],
        ];
    }

    private function ok(string $message, $data, ?array $meta = null): ResponseInterface
    {
        $payload = [
            'status'  => true,
            'message' => $message,
            'data'    => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return $this->response->setJSON($payload);
    }

    private function fail(string $message, int $status, ?array $errors = null): ResponseInterface
    {
        $payload = [
            'status'  => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return $this->response->setStatusCode($status)->setJSON($payload);
    }
}
