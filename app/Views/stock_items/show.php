<?= view('layout/header', ['title' => 'Detail Barang Stok']) ?>
<?= view('layout/navbar') ?>

<div class="mb-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3>Detail Barang Stok</h3>
            <p class="fg-2 mb-0">
                Informasi barang non-identitas dan riwayat transaksi stok.
            </p>
        </div>

        <div class="text-nowrap">
            <a href="<?= base_url('stock-items') ?>"
                class="btn-solid theme-secondary">
                Kembali
            </a>

            <a href="<?= base_url('stock-items/' . $item['public_id'] . '/report') ?>"
                class="btn-outline theme-danger">
                Report
            </a>

            <button type="button"
                    class="btn-solid theme-warning"
                    data-bs-toggle="dialog"
                    data-bs-target="#editStockModal">
                Edit
            </button>

            <button type="button"
                    class="btn-solid theme-success"
                    data-bs-toggle="dialog"
                    data-bs-target="#stockInModal">
                + Stok Masuk
            </button>

            <button type="button"
                    class="btn-solid theme-danger"
                    data-bs-toggle="dialog"
                    data-bs-target="#stockOutModal">
                - Stok Keluar
            </button>

            <button type="button"
                    class="btn-solid theme-primary"
                    data-bs-toggle="dialog"
                    data-bs-target="#transferModal">
                Pindah Lokasi
            </button>

            <button type="button"
                    class="btn-solid theme-warning"
                    data-bs-toggle="dialog"
                    data-bs-target="#adjustmentModal">
                Penyesuaian
            </button>

            <?php if ((int) $item['quantity'] > 0): ?>
                <a href="<?= base_url('stock-items/to-asset/' . $item['id']) ?>"
                    class="btn-solid theme-info">
                    Konversi ke Aset
                </a>
            <?php endif; ?>
        </div>

    </div>

    <!-- INFORMASI BARANG -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <strong>Informasi Barang</strong>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="md:col-6">

                    <table class="table table-borderless">

                        <tr>
                            <th width="40%">Kode Barang</th>
                            <td>
                                <span class="badge bg-secondary">
                                    <?= esc($item['item_code']) ?>
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <th>Nama Barang</th>
                            <td>
                                <?= esc($item['name']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>Kategori</th>
                            <td>
                                <?= esc($item['category_name']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>Unit / Departemen</th>
                            <td>
                                <?= esc($item['unit_name']) ?>
                            </td>
                        </tr>

                    </table>

                </div>

                <div class="md:col-6">

                    <table class="table table-borderless">

                        <tr>
                            <th width="40%">Lokasi</th>
                            <td id="stock-location">
                                <?= esc($item['location_name']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>Satuan</th>
                            <td>
                                <?= esc($item['satuan']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>Stok Tersedia</th>
                            <td id="stock-quantity"></td>
                        </tr>

                        <tr>
                            <th>Status</th>
                            <td>
                                <?php if ($item['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-aktif</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    </table>

                </div>

            </div>

            <?php if (!empty($item['description'])): ?>

                <hr>

                <strong>Deskripsi</strong>

                <p class="fg-2 mt-2 mb-0">
                    <?= nl2br(esc($item['description'])) ?>
                </p>

            <?php endif; ?>

        </div>

    </div>

    <!-- ===================================================== -->
    <!-- GAMBAR (untuk identifikasi cepat)                     -->
    <!-- ===================================================== -->

    <?= view('partials/image_gallery', [
        'images'      => $images,
        'imageConfig' => $imageConfig,
        'imageBase'   => 'stock-items',
        'imageOwner'  => 'Barang stok',
    ]) ?>

    <!-- RIWAYAT PERGERAKAN STOK -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <strong>Riwayat Pergerakan Stok</strong>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table id="tabel-riwayat"
                       class="table table-hover align-middle w-100">

                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Transaksi</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Saldo</th>
                            <th>Lokasi</th>
                            <th>Keterangan</th>
                            <th></th>
                        </tr>
                    </thead>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- MODAL EDIT -->
<div class="modal fade" id="editStockModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="editStockForm" method="post" action="<?= base_url('stock-items/update/' . $item['id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Barang Stok</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode Barang</label>
                        <input type="text" name="item_code" class="form-control" value="<?= esc($item['item_code']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="name" class="form-control" value="<?= esc($item['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="category_id" class="form-control" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" <?= $category['id'] == $item['category_id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Unit / Departemen</label>
                        <select name="unit_id" class="form-control" required>
                            <?php foreach ($units as $unit): ?>
                                <option value="<?= $unit['id'] ?>" <?= $unit['id'] == $item['unit_id'] ? 'selected' : '' ?>><?= esc($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi</label>
                        <select name="location_id" class="form-control" disabled>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= $location['id'] ?>" <?= $location['id'] == $item['location_id'] ? 'selected' : '' ?>><?= esc($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Lokasi diubah lewat Pindah Stok agar tercatat di pergerakan stok.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" class="form-control" value="<?= esc($item['satuan']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="2"><?= esc($item['description']) ?></textarea>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="editIsActive" <?= $item['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="editIsActive">Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
                    <button type="submit" class="btn-solid theme-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL STOK MASUK -->
<div class="modal fade" id="stockInModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="stockInForm" method="post" action="<?= base_url('stock-items/stock-in/' . $item['id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Stok Masuk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Jumlah</label>
                        <input type="number" name="quantity" min="1" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
                    <button type="submit" class="btn-solid theme-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL STOK KELUAR -->
<div class="modal fade" id="stockOutModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="stockOutForm" method="post" action="<?= base_url('stock-items/stock-out/' . $item['id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Stok Keluar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="alert theme-danger py-2 mb-3">
                        Stok tersedia: <strong><?= esc($item['quantity']) ?> <?= esc($item['satuan']) ?></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah</label>
                        <input type="number" name="quantity" min="1" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
                    <button type="submit" class="btn-solid theme-danger">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PINDAH LOKASI -->
<div class="modal fade" id="transferModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="transferForm" method="post" action="<?= base_url('stock-items/transfer/' . $item['id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Pindah Lokasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="alert theme-info py-2 mb-3">
                        Seluruh stok (<?= esc($item['quantity']) ?> <?= esc($item['satuan']) ?>) akan dipindahkan ke lokasi tujuan.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi Tujuan</label>
                        <select name="to_location_id" class="form-control" required>
                            <option value="">-- Pilih Lokasi --</option>
                            <?php foreach ($transferLocations as $location): ?>
                                <option value="<?= $location['id'] ?>"><?= esc($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan</label>
                        <input type="text" name="reason" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
                    <button type="submit" class="btn-solid theme-primary">Pindahkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PENYESUAIAN -->
<div class="modal fade" id="adjustmentModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="adjustmentForm" method="post" action="<?= base_url('stock-items/adjustment/' . $item['id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Penyesuaian Stok</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="alert theme-warning py-2 mb-3">
                        Stok tersedia: <strong><?= esc($item['quantity']) ?> <?= esc($item['satuan']) ?></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Penyesuaian</label>
                        <select name="adjustment_type" class="form-control" required>
                            <option value="Naik">Naik</option>
                            <option value="Turun">Turun</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah</label>
                        <input type="number" name="quantity" min="1" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan</label>
                        <input type="text" name="reason" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
                    <button type="submit" class="btn-solid theme-warning">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>



<script>
(function () {
    'use strict';

    var history = <?= json_encode($history, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var satuan = <?= json_encode($item['satuan']) ?>;
    var locationsMap = <?= json_encode(array_column($locations, 'name', 'id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var inTypes = ['Masuk', 'Penyesuaian Naik'];
    var outTypes = ['Keluar', 'Penyesuaian Turun'];

    function quantityBadge(value) {
        return value > 0
            ? '<span class="badge rounded-pill bg-success">' + Inventaris.esc(value) + ' ' + Inventaris.esc(satuan) + '</span>'
            : '<span class="badge rounded-pill bg-danger">' + Inventaris.esc(value) + ' ' + Inventaris.esc(satuan) + '</span>';
    }

    function setQuantity(value) {
        document.getElementById('stock-quantity').innerHTML = quantityBadge(value);
    }

    function txBadge(type) {
        var cls = inTypes.indexOf(type) !== -1 ? 'success'
            : (outTypes.indexOf(type) !== -1 ? 'danger' : 'primary');
        return '<span class="badge bg-' + cls + '">' + Inventaris.esc(type) + '</span>';
    }

    function locationHtml(row) {
        if (row.transaction_type === 'Pindah') {
            return Inventaris.esc(row.from_location_name || '-') + ' &rarr; ' + Inventaris.esc(row.to_location_name || '-');
        }
        if (inTypes.indexOf(row.transaction_type) !== -1) {
            return Inventaris.esc(row.to_location_name || '-');
        }
        return Inventaris.esc(row.from_location_name || '-');
    }

    // Kolom aksi membuka halaman detail transaksi, tempat dokumen dan
    // gambarnya dikelola. Tanpa ini, /stock-movements/{id} hampir tidak
    // terjangkau dari antarmuka.
    function movementActionHtml(row) {
        if (!row.id) { return ''; }

        return '<a href="' + Inventaris.esc(Inventaris.baseUrl
                + 'stock-movements/' + row.id) + '"'
            + ' class="btn btn-sm btn-outline theme-secondary">Detail</a>';
    }

    var dt = Inventaris.datatable('#tabel-riwayat', {
        serverSide: false,
        data: history,
        order: [[0, 'asc']],
        columns: [
            { data: 'transaction_date' },
            { data: 'transaction_type', render: function (data) { return txBadge(data); } },
            { data: null, render: function (data, type, row) {
                return inTypes.indexOf(row.transaction_type) !== -1
                    ? '<span class="badge bg-success">+' + Inventaris.esc(row.quantity) + ' ' + Inventaris.esc(satuan) + '</span>'
                    : '';
            } },
            { data: null, render: function (data, type, row) {
                return outTypes.indexOf(row.transaction_type) !== -1
                    ? '<span class="badge bg-danger">-' + Inventaris.esc(row.quantity) + ' ' + Inventaris.esc(satuan) + '</span>'
                    : '';
            } },
            { data: 'balance', render: function (data) { return '<strong>' + Inventaris.esc(data) + ' ' + Inventaris.esc(satuan) + '</strong>'; } },
            { data: null, render: function (data, type, row) { return locationHtml(row); } },
            { data: null, render: function (data, type, row) { return Inventaris.esc(row.reason || row.notes || '-'); } },
            { data: null, orderable: false, searchable: false, render: function (data, type, row) { return movementActionHtml(row); } }
        ]
    });

    setQuantity(<?= (int) $item['quantity'] ?>);

    function afterTransaction(json, modalId, form) {
        Inventaris.hideModal(modalId);
        if (form) form.reset();
        setQuantity(json.data.quantity);
        dt.row.add({
            id: json.data.transaction.id,
            transaction_code: json.data.transaction.transaction_code,
            transaction_date: json.data.transaction.transaction_date,
            transaction_type: json.data.transaction.transaction_type,
            quantity: json.data.transaction.quantity,
            balance: json.data.quantity,
            from_location_name: json.data.transaction.from_location_name,
            to_location_name: json.data.transaction.to_location_name,
            reason: json.data.transaction.reason,
            notes: json.data.transaction.notes,
            created_by_name: json.data.transaction.created_by_name
        }).draw();
    }

    document.getElementById('editStockForm').addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(this, {
            onSuccess: function () {
                Inventaris.hideModal('editStockModal');
                location.reload();
            }
        });
    });

    document.getElementById('stockInForm').addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(this, {
            onSuccess: function (json) { afterTransaction(json, 'stockInModal', e.target); }
        });
    });

    document.getElementById('stockOutForm').addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(this, {
            onSuccess: function (json) { afterTransaction(json, 'stockOutModal', e.target); }
        });
    });

    document.getElementById('transferForm').addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(this, {
            onSuccess: function (json) {
                Inventaris.hideModal('transferModal');
                e.target.reset();
                document.getElementById('stock-location').textContent = locationsMap[json.data.location_id] || '-';
                dt.row.add({
                    id: json.data.transaction.id,
                    transaction_code: json.data.transaction.transaction_code,
                    transaction_date: json.data.transaction.transaction_date,
                    transaction_type: json.data.transaction.transaction_type,
                    quantity: json.data.transaction.quantity,
                    balance: json.data.transaction.quantity,
                    from_location_name: json.data.transaction.from_location_name,
                    to_location_name: json.data.transaction.to_location_name,
                    reason: json.data.transaction.reason,
                    notes: json.data.transaction.notes,
                    created_by_name: json.data.transaction.created_by_name
                }).draw();
            }
        });
    });

    document.getElementById('adjustmentForm').addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(this, {
            onSuccess: function (json) { afterTransaction(json, 'adjustmentModal', e.target); }
        });
    });
})();
</script>
<?= view('partials/image_uploader', [
    'assetId'              => (int) $item['id'],
    'imageConfig'          => $imageConfig,
    'imageBase'            => 'stock-items',
    'imageOwner'           => 'Barang stok',
    'imageFormId'          => 'uploadGambarItemForm',
    'imageMaxOriginalBytes' => 15728640,
]) ?>

<?= view('layout/footer') ?>

