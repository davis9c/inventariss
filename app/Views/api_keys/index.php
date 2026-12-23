<?= view('layout/header', ['title' => 'API Key']) ?>
<?= view('layout/navbar') ?>

<div class="mb-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>API Key</h3>
            <p class="text-muted mb-0">Kelola kunci integrasi untuk aplikasi eksternal (APP Maintenance).</p>
        </div>

        <button type="button" class="btn btn-primary" id="btnCreateKey">
            + Buat API Key
        </button>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tabel-api-keys" class="table table-hover align-middle w-100">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Prefix Key</th>
                            <th>Status</th>
                            <th>Counter</th>
                            <th>Masa Berlaku</th>
                            <th>Terakhir Dipakai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

</div>

<div class="modal fade" id="createKeyModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="createKeyForm" method="post" action="<?= base_url('api-keys/store') ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Buat API Key</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama / Aplikasi</label>
                        <input type="text" name="name" class="form-control" maxlength="100"
                            placeholder="APP Maintenance" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Masa Berlaku</label>
                        <input type="datetime-local" name="expires_at" class="form-control" required>
                        <div class="form-text">Key tidak bisa dipakai setelah tanggal ini.</div>
                    </div>
                    <div class="alert alert-warning mb-0 small">
                        Nilai key hanya ditampilkan satu kali setelah dibuat. Simpan di tempat aman.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat Key</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editKeyModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editKeyForm" method="post" action="">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Edit API Key</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama / Aplikasi</label>
                        <input type="text" name="name" class="form-control" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Masa Berlaku</label>
                        <input type="datetime-local" name="expires_at" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="newKeyModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">API Key Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning small">
                    Salin key ini sekarang. Setelah modal ditutup, nilainya tidak bisa dilihat lagi.
                </div>
                <div class="input-group">
                    <input type="text" id="newKeyValue" class="form-control font-monospace" readonly>
                    <button type="button" class="btn btn-outline-secondary" id="btnCopyNewKey">Salin</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Selesai</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';
    var baseUrl = Inventaris.baseUrl;
    var serverNow = '<?= date('Y-m-d H:i:s') ?>';

    var createModal = null;
    var editModal = null;
    var createForm = document.getElementById('createKeyForm');
    var editForm = document.getElementById('editKeyForm');
    var newKeyModal = null;
    var newKeyValue = document.getElementById('newKeyValue');

    function badge(text, cls) {
        return '<span class="badge text-bg-' + cls + '">' + Inventaris.esc(text) + '</span>';
    }

    function statusBadge(row) {
        if (Number(row.is_active) !== 1) return badge('Nonaktif', 'secondary');
        if (row.expires_at && row.expires_at <= serverNow) return badge('Kedaluwarsa', 'danger');
        return badge('Aktif', 'success');
    }

    var dt = Inventaris.datatable('#tabel-api-keys', {
        url: baseUrl + 'api-keys?format=json',
        order: [[4, 'desc']],
        columns: [
            { data: 'name', render: function (d) { return Inventaris.esc(d); } },
            { data: 'key_prefix', render: function (d) { return '<code>' + Inventaris.esc(d) + '…</code>'; } },
            { data: 'is_active', render: function (d, type, row) { return statusBadge(row); } },
            { data: 'request_count', render: function (d) { return Number(d || 0).toLocaleString('id-ID'); } },
            { data: 'expires_at', render: function (d) { return Inventaris.esc(d || '-'); } },
            { data: 'last_used_at', render: function (d) { return Inventaris.esc(d || '-'); } },
            { data: null, orderable: false, searchable: false, render: function (d, type, row) {
                var active = Number(row.is_active) === 1;
                return '<button type="button" class="btn btn-sm btn-warning btn-edit" data-id="' + row.id + '">Edit</button> ' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary btn-toggle" data-id="' + row.id +
                    '" data-active="' + (active ? '1' : '0') + '">' + (active ? 'Nonaktifkan' : 'Aktifkan') + '</button> ' +
                    '<button type="button" class="btn btn-sm btn-danger btn-delete" data-id="' + row.id +
                    '" data-name="' + Inventaris.esc(row.name) + '">Hapus</button>';
            }}
        ]
    });

    function showNewKey(key) {
        newKeyValue.value = key;
        if (!newKeyModal) newKeyModal = Inventaris.openModal('newKeyModal');
        else newKeyModal.show();
        newKeyValue.focus();
        newKeyValue.select();
    }

    document.getElementById('btnCopyNewKey').addEventListener('click', function () {
        if (!newKeyValue.value) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(newKeyValue.value)
                .then(function () { Inventaris.toast('Key disalin.'); })
                .catch(function () { Inventaris.toast('Gagal menyalin. Salin manual.', 'danger'); });
        } else {
            newKeyValue.select();
            document.execCommand('copy');
            Inventaris.toast('Key disalin.');
        }
    });

    function showCreate() {
        createForm.reset();
        Inventaris.clearErrors(createForm);
        if (!createModal) createModal = Inventaris.openModal('createKeyModal');
        else createModal.show();
    }

    document.getElementById('btnCreateKey').addEventListener('click', showCreate);

    createForm.addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(createForm, {
            onSuccess: function (json) {
                Inventaris.hideModal('createKeyModal');
                createForm.reset();
                dt.ajax.reload();
                if (json && json.data && json.data.key) {
                    showNewKey(json.data.key);
                }
            }
        });
    });

    editForm.addEventListener('submit', function (e) {
        e.preventDefault();
        Inventaris.submitAjax(editForm, {
            onSuccess: function () {
                Inventaris.hideModal('editKeyModal');
                dt.ajax.reload();
            }
        });
    });

    function openEditById(id) {
        Inventaris.fetchJson(baseUrl + 'api-keys/data/' + encodeURIComponent(id))
            .then(function (row) {
                if (!row || !row.id) {
                    Inventaris.toast('API Key tidak ditemukan.', 'danger');
                    return;
                }
                editForm.action = baseUrl + 'api-keys/update/' + row.id;
                editForm.elements['name'].value = row.name == null ? '' : row.name;
                editForm.elements['expires_at'].value = row.expires_at_input || '';
                Inventaris.clearErrors(editForm);
                if (!editModal) editModal = Inventaris.openModal('editKeyModal');
                else editModal.show();
            })
            .catch(function () {
                Inventaris.toast('Gagal memuat data API Key.', 'danger');
            });
    }

    document.getElementById('tabel-api-keys').addEventListener('click', function (e) {
        var editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            openEditById(editBtn.getAttribute('data-id'));
            return;
        }

        var toggleBtn = e.target.closest('.btn-toggle');
        if (toggleBtn) {
            var isActive = toggleBtn.getAttribute('data-active') === '1';
            Inventaris.confirm({
                title: isActive ? 'Nonaktifkan API Key' : 'Aktifkan API Key',
                message: isActive
                    ? 'Key ini tidak bisa dipakai sampai diaktifkan kembali.'
                    : 'Key ini akan bisa dipakai lagi sampai masa berlakunya habis.',
                onConfirm: function () {
                    Inventaris.fetchJson(baseUrl + 'api-keys/toggle/' + toggleBtn.getAttribute('data-id'), {}, 'POST')
                        .then(function (json) {
                            if (json.success) {
                                Inventaris.toast(json.message);
                                dt.ajax.reload();
                            } else {
                                Inventaris.toast(json.message || 'Gagal mengubah status.', 'danger');
                            }
                        })
                        .catch(function () {
                            Inventaris.toast('Koneksi gagal. Silakan coba lagi.', 'danger');
                        });
                }
            });
            return;
        }

        var delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            Inventaris.confirm({
                title: 'Hapus API Key',
                message: 'Hapus API Key "' + delBtn.getAttribute('data-name') + '"? Aplikasi yang memakainya akan langsung ditolak.',
                onConfirm: function () {
                    Inventaris.fetchJson(baseUrl + 'api-keys/delete/' + delBtn.getAttribute('data-id'), {}, 'POST')
                        .then(function (json) {
                            if (json.success) {
                                Inventaris.toast(json.message);
                                dt.ajax.reload();
                            } else {
                                Inventaris.toast(json.message || 'Gagal menghapus.', 'danger');
                            }
                        })
                        .catch(function () {
                            Inventaris.toast('Koneksi gagal. Silakan coba lagi.', 'danger');
                        });
                }
            });
        }
    });

    var flashKey = <?= json_encode((string) session()->getFlashdata('new_api_key')) ?>;
    if (flashKey) {
        showNewKey(flashKey);
    }
})();
</script>
<?= view('layout/footer') ?>
