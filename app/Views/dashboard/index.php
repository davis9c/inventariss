<?= view('layout/header', ['title' => 'Dashboard']) ?>
<?= view('layout/navbar') ?>

<div class="mb-4">

    <div class="mb-4">
        <h3>Dashboard Inventaris</h3>

        <p class="fg-2 mb-0">
            Ringkasan kondisi dan jumlah barang inventaris.
        </p>
    </div>

    <!-- Statistik Utama -->
    <div class="row g-3 mb-4">

        <div class="md:col-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="fg-2">Total Aset</h6>
                    <h2><?= esc($totalAssets) ?></h2>
                </div>
            </div>
        </div>

        <div class="md:col-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="fg-2">Aset Digunakan</h6>
                    <h2><?= esc($usedAssets) ?></h2>
                </div>
            </div>
        </div>

        <div class="md:col-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="fg-2">Tidak Digunakan</h6>
                    <h2><?= esc($unusedAssets) ?></h2>
                </div>
            </div>
        </div>

        <div class="md:col-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="fg-2">Lokasi</h6>
                    <h2><?= esc($totalLocations) ?></h2>
                </div>
            </div>
        </div>

    </div>


    <!-- Kondisi Aset -->
    <div class="row g-3 mb-4">

        <div class="md:col-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h6 class="fg-2">
                        Kondisi Baik
                    </h6>

                    <h2>
                        <?= esc($goodAssets) ?>
                    </h2>

                </div>
            </div>
        </div>


        <div class="md:col-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h6 class="fg-2">
                        Rusak Ringan
                    </h6>

                    <h2>
                        <?= esc($lightDamageAssets) ?>
                    </h2>

                </div>
            </div>
        </div>


        <div class="md:col-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h6 class="fg-2">
                        Rusak Berat
                    </h6>

                    <h2>
                        <?= esc($heavyDamageAssets) ?>
                    </h2>

                </div>
            </div>
        </div>

    </div>


    <!-- Ringkasan Barang Stok -->
    <div class="row g-3 mb-4">

        <div class="md:col-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h6 class="fg-2">
                        Jenis Barang Stok
                    </h6>

                    <h2>
                        <?= esc($totalStockItems) ?>
                    </h2>

                </div>
            </div>
        </div>


        <div class="md:col-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h6 class="fg-2">
                        Total Kuantitas Stok
                    </h6>

                    <h2>
                        <?= esc($totalStockQuantity) ?>
                    </h2>

                </div>
            </div>
        </div>


        <div class="md:col-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h6 class="fg-2">
                        Stok Habis
                    </h6>

                    <h2>
                        <?= esc($emptyStockItems) ?>
                    </h2>

                </div>
            </div>
        </div>

    </div>


    <!-- Informasi Tambahan -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h5 class="mb-3">
                Informasi Inventaris
            </h5>

            <div class="row">

                <div class="md:col-6">

                    <p class="mb-2">
                        <strong>Total Aset:</strong>
                        <?= esc($totalAssets) ?>
                    </p>

                    <p class="mb-2">
                        <strong>Digunakan:</strong>
                        <?= esc($usedAssets) ?>
                    </p>

                    <p class="mb-2">
                        <strong>Tidak Digunakan:</strong>
                        <?= esc($unusedAssets) ?>
                    </p>

                </div>

                <div class="md:col-6">

                    <p class="mb-2">
                        <strong>Lokasi Aktif:</strong>
                        <?= esc($totalLocations) ?>
                    </p>

                    <p class="mb-2">
                        <strong>Kategori Aktif:</strong>
                        <?= esc($totalCategories) ?>
                    </p>

                    <p class="mb-2">
                        <strong>Jenis Barang Stok:</strong>
                        <?= esc($totalStockItems) ?>
                    </p>

                    <p class="mb-2">
                        <strong>Total Kuantitas Stok:</strong>
                        <?= esc($totalStockQuantity) ?>
                    </p>

                    <p class="mb-2">
                        <strong>Stok Habis:</strong>
                        <?= esc($emptyStockItems) ?>
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

<?= view('layout/footer') ?>