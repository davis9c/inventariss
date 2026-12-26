<?= view('layout/header', ['title' => 'Stok Keluar']) ?>
<?= view('layout/navbar') ?>

<div class="mb-4">

    <h3>Stok Keluar</h3>

    <div class="card shadow-sm mt-4">
        <div class="card-body">

            <div class="alert theme-info">
                <strong><?= esc($item['item_code']) ?></strong>
                - <?= esc($item['name']) ?>
                (Stok saat ini:
                <?= esc($item['quantity']) ?> <?= esc($item['satuan']) ?>)
            </div>

            <form method="post"
                action="<?= base_url('stock-items/stock-out/' . $item['id']) ?>">

                <?= csrf_field() ?>

                <?php $errors = session()->getFlashdata('errors') ?? []; ?>

                <?php if (session()->getFlashdata('error')): ?>

                    <div class="alert theme-danger">
                        <?= esc(session()->getFlashdata('error')) ?>
                    </div>

                <?php endif; ?>

                <div class="row">

                    <!-- Jumlah -->
                    <div class="md:col-4 mb-3">
                        <label class="form-label">Jumlah Keluar</label>

                        <input type="number"
                            name="quantity"
                            min="1"
                            max="<?= esc($item['quantity']) ?>"
                            class="form-control <?= isset($errors['quantity']) ? 'is-invalid' : '' ?>"
                            value="<?= esc(old('quantity')) ?>"
                            placeholder="Contoh: 4"
                            required>

                        <?php if (isset($errors['quantity'])): ?>
                            <div class="invalid-feedback">
                                <?= esc($errors['quantity']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Tanggal -->
                    <div class="md:col-4 mb-3">
                        <label class="form-label">Tanggal Transaksi</label>

                        <input type="date"
                            name="transaction_date"
                            class="form-control <?= isset($errors['transaction_date']) ? 'is-invalid' : '' ?>"
                            value="<?= esc(old('transaction_date', date('Y-m-d'))) ?>"
                            required>

                        <?php if (isset($errors['transaction_date'])): ?>
                            <div class="invalid-feedback">
                                <?= esc($errors['transaction_date']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Keterangan -->
                    <div class="md:col-4 mb-3">
                        <label class="form-label">Keterangan</label>

                        <input type="text"
                            name="notes"
                            class="form-control"
                            value="<?= esc(old('notes')) ?>"
                            placeholder="Contoh: Dipakai rapat">
                    </div>

                </div>

                <button type="submit"
                    class="btn-solid theme-danger">
                    Simpan Stok Keluar
                </button>

                <a href="<?= base_url('stock-items/' . $item['public_id']) ?>"
                    class="btn-solid theme-secondary">
                    Batal
                </a>

            </form>

        </div>
    </div>

</div>

<?= view('layout/footer') ?>
