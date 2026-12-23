<?php

namespace App\Controllers;

use App\Models\AssetModel;
use App\Models\CategoryModel;
use App\Models\LocationModel;

class Report extends BaseController
{
    protected AssetModel $assetModel;
    protected CategoryModel $categoryModel;
    protected LocationModel $locationModel;

    public function __construct()
    {
        $this->assetModel    = new AssetModel();
        $this->categoryModel = new CategoryModel();
        $this->locationModel = new LocationModel();
    }

    private function reportFilters(): array
    {
        return [
            'location_id'      => $this->request->getGet('location_id'),
            'category_id'      => $this->request->getGet('category_id'),
            'condition_status' => $this->request->getGet('condition_status'),
            'asset_status'     => $this->request->getGet('asset_status'),
        ];
    }

    private function configureReportQuery($builder, array $filters): void
    {
        $builder->select('
                assets.*,
                categories.name as category_name,
                units.name as unit_name,
                locations.name as location_name,
                locations.building,
                locations.room
            ')
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->join('units', 'units.id = assets.unit_id', 'left')
            ->join('locations', 'locations.id = assets.location_id', 'left');

        if (has_location_restriction()) {
            $builder->whereIn('assets.location_id', user_location_ids());
        }

        if ($filters['location_id']) {
            $builder->where('assets.location_id', $filters['location_id']);
        }

        if ($filters['category_id']) {
            $builder->where('assets.category_id', $filters['category_id']);
        }

        if ($filters['condition_status']) {
            $builder->where('assets.condition_status', $filters['condition_status']);
        }

        if ($filters['asset_status']) {
            $builder->where('assets.asset_status', $filters['asset_status']);
        }
    }

    public function assets()
    {
        $filters = $this->reportFilters();

        $builder = db_connect()->table('assets');
        $this->configureReportQuery($builder, $filters);

        $assets = $builder
            ->orderBy('assets.name', 'ASC')
            ->get()
            ->getResultArray();

        /*
         * Lokasi untuk filter
         */
        $locationBuilder = $this->locationModel
            ->where('is_active', 1)
            ->orderBy('name', 'ASC');

        if (has_location_restriction()) {
            $locationBuilder->whereIn('id', user_location_ids());
        }

        return view('reports/assets', [
            'title'      => 'Laporan Inventaris',
            'assets'     => $assets,
            'locations'  => $locationBuilder->findAll(),
            'categories' => $this->categoryModel
                ->where('is_active', 1)
                ->orderBy('name', 'ASC')
                ->findAll(),
            'filters'    => $filters,
        ]);
    }

    public function export()
    {
        $filters = $this->reportFilters();
        $search = $this->exportSearch();

        $builder = db_connect()->table('assets');
        $this->configureReportQuery($builder, $filters);
        $this->applyExportSearch($builder, [
            'assets.asset_code',
            'assets.name',
            'assets.serial_number',
            'categories.name',
            'units.name',
            'locations.name',
        ], $search);

        [$column, $dir] = $this->exportOrder([
            0 => 'assets.asset_code',
            1 => 'assets.name',
            2 => 'categories.name',
            3 => 'units.name',
            4 => 'locations.name',
            5 => 'assets.condition_status',
            6 => 'assets.asset_status',
            7 => 'assets.created_at',
        ], 'assets.asset_code', 'ASC');

        $assets = $builder->orderBy($column, $dir)->get()->getResultArray();

        $rows = array_map(static function (array $row): array {
            $location = implode(' - ', array_filter([
                $row['location_name'] ?? '',
                $row['building'] ?? '',
                $row['room'] ?? '',
            ]));

            return [
                $row['asset_code'],
                $row['name'],
                $row['category_name'] ?? '',
                $row['unit_name'] ?? '',
                $location,
                $row['condition_status'],
                $row['asset_status'],
                $row['created_at'] ?? '',
            ];
        }, $assets);

        return $this->sendTableExport('laporan-inventaris', [
            'Kode Aset',
            'Nama Barang',
            'Kategori',
            'Unit',
            'Lokasi',
            'Kondisi',
            'Status',
            'Tanggal Dibuat',
        ], $rows);
    }
}
