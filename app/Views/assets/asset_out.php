<?= view('layout/header', ['title' => 'Barang Keluar Perusahaan']) ?>
<?= view('layout/navbar') ?>

<div class="mb-4">

    <h3>Barang Keluar Perusahaan</h3>

    <div class="card shadow-sm mt-4">
        <div class="card-body">

            <div class="alert theme-info">
                <strong><?= esc($asset['asset_code']) ?></strong>
                - <?= esc($asset['name']) ?>
            </div>

            <p class="fg-2">
                Barang yang dicatat keluar akan berada di luar tanggung jawab
                perusahaan (misal: dikirim ke vendor, diberikan, atau dikeluarkan).
                Lokasi tujuan eksternal tidak perlu dibuat sebagai lokasi internal.
            </p>

            <form method="post"
                action="<?= base_url('assets/asset-out/' . $asset['id']) ?>">

                <?= csrf_field() ?>

                <?php $errors = session()->getFlashdata('errors') ?? []; ?>

                <?php if (session()->getFlashdata('error')): ?>

                    <div class="alert theme-danger">
                        <?= esc(session()->getFlashdata('error')) ?>
                    </div>

                <?php endif; ?>

                <div class="row">

                    <!-- Tanggal -->
                    <div class="md:col-4 mb-3">
                        <label class="form-label">Tanggal Keluar</label>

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

                    <!-- Alasan -->
                    <div class="md:col-4 mb-3">
                        <label class="form-label">Alasan</label>

                        <input type="text"
                            name="reason"
                            class="form-control"
                            value="<?= esc(old('reason')) ?>"
                            placeholder="Contoh: Dikirim ke vendor">

                        <?php if (isset($errors['reason'])): ?>
                            <div class="invalid-feedback">
                                <?= esc($errors['reason']) ?>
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
                            placeholder="Tujuan eksternal, alamat, dll.">
                    </div>

                </div>

                <button type="submit"
                    class="btn-solid theme-danger">
                    Simpan Barang Keluar
                </button>

                <a href="<?= base_url('assets/' . $asset['public_id']) ?>"
                    class="btn-solid theme-secondary">
                    Batal
                </a>

            </form>

        </div>
    </div>

</div>

<?= view('layout/footer') ?>
