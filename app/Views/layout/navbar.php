<?php
$seg1 = current_url(true)->getSegment(1);

$roles = session()->get('roles') ?? [];
$isSuperAdmin = isSuperAdmin();
$canManageAsset = $isSuperAdmin || in_array('Admin Inventaris', $roles) || in_array('Petugas Inventaris', $roles);
$canManageLocation = $isSuperAdmin || in_array('Admin Inventaris', $roles) || in_array('Petugas Inventaris', $roles);
$canReport = $isSuperAdmin || in_array('Manajemen', $roles) || in_array('Auditor', $roles);

/**
 * Render satu grup menu sebagai menu Bootstrap 6.
 *
 * Toggle mendapat .active bila salah satu item di dalamnya sedang aktif,
 * supaya posisi menu tetap terbaca walau grupnya tertutup.
 *
 * @param string $label  Judul grup
 * @param array  $items  Daftar [segment, label, url]
 */
$navGroup = function (string $label, array $items) use ($seg1): void {
    if (empty($items)) {
        return;
    }

    $groupActive = false;
    foreach ($items as $item) {
        if ($seg1 === $item[0]) {
            $groupActive = true;
            break;
        }
    }

    echo '<li class="nav-item">'
        . '<button class="nav-link' . ($groupActive ? ' active' : '') . '"'
        . ' type="button" data-bs-toggle="menu" aria-expanded="false">'
        . esc($label)
        . '</button>'
        . '<div class="menu">';

    foreach ($items as [$segment, $itemLabel, $url]) {
        echo '<a class="menu-item' . ($seg1 === $segment ? ' active' : '') . '"'
            . ' href="' . esc($url) . '">' . esc($itemLabel) . '</a>';
    }

    echo '</div></li>';
};

// ─── Menu: Inventaris (top-level) + Transaksi (grup) ─────────────
$inventarisTop = [];
$transaksi = [];
if ($canManageAsset) {
    // Badge jumlah permintaan mutasi pending (masuk ke lokasi user)
    $pendingTransferCount = 0;
    try {
        $locIds = session()->get('location_ids') ?? [];
        if (!is_array($locIds) || empty($locIds)) {
            $locIds = array_column(
                (new \App\Models\LocationModel())->where('is_active', 1)->findAll(),
                'id'
            );
        }
        $pendingTransferCount = (new \App\Models\TransferRequestModel())->countPendingIncoming(array_map('intval', $locIds));
    } catch (\Throwable $e) {
        $pendingTransferCount = 0;
    }

    $transferLabel = 'Permintaan Mutasi';
    if ($pendingTransferCount > 0) {
        $transferLabel .= ' (' . $pendingTransferCount . ')';
    }

    $inventarisTop = [
        ['assets', 'Barang / Aset', base_url('assets')],
        ['stock-items', 'Barang Stok', base_url('stock-items')],
    ];
    $transaksi = [
        ['asset-mutations', 'Mutasi Aset', base_url('asset-mutations')],
        ['transfer-requests', $transferLabel, base_url('transfer-requests')],
        ['stock-movements', 'Stock Movement', base_url('stock-movements')],
        ['stock-opnames', 'Stock Opname', base_url('stock-opnames')],
    ];
}

// ─── Grup: Master Data ────────────────────────────────────────────
$masterData = [];
if ($canManageLocation) {
    $masterData = [
        ['categories', 'Kategori Barang', base_url('categories')],
        ['locations', 'Lokasi', base_url('locations')],
        ['units', 'Unit / Departemen', base_url('units')],
    ];
}

// ─── Grup: Laporan ────────────────────────────────────────────────
$laporan = [];
if ($canReport) {
    $laporan = [
        ['reports', 'Laporan Inventaris', base_url('reports/assets')],
    ];
}

// ─── Grup: Bantuan ───────────────────────────────────────────────
// Dokumentasi hak akses. Terbuka untuk semua user yang login.
$bantuan = [
    ['help', 'Panduan Akses', base_url('help')],
    // Label undergoes esc() when rendered, so it must stay plain text --
    // writing &amp; here would show up literally as "&amp;".
    ['help-dokumen', 'Panduan Dokumen & Gambar', base_url('help/dokumen')],
];

// ─── Grup: Administrasi ───────────────────────────────────────────
// Role dikelola lewat seed, jadi tidak ada Manajemen Role. Yang tersisa
// hanya User Management: memberikan role yang sudah ada ke user.
$administrasi = [];
if ($isSuperAdmin || in_array('Admin Inventaris', $roles)) {
    $administrasi = [
        ['users', 'User Management', base_url('users')],
        ['access-profiles', 'Profile Akses', base_url('access-profiles')],
    ];
}

if ($isSuperAdmin) {
    $administrasi[] = ['api-keys', 'API Key', base_url('api-keys')];
}
?>

<!-- Topbar: navbar Bootstrap 6 (drawer) -->
<nav class="navbar xl:navbar-expand bg-body border-bottom sticky-top">
    <div class="container-fluid">

        <a class="navbar-brand fw-bold" href="<?= base_url('dashboard') ?>">
            <i class="bi bi-box-seam me-2"></i>INVENTARIS
        </a>

        <button class="btn-icon navbar-toggler" type="button" data-app-drawer-toggle
            aria-controls="appNav" aria-expanded="false" aria-label="Tampilkan menu">
            <span class="navbar-toggler-icon" aria-hidden="true"></span>
        </button>

        <dialog class="drawer drawer-end" id="appNav" aria-labelledby="appNavLabel">
            <div class="drawer-header">
                <h5 class="drawer-title" id="appNavLabel">Menu</h5>
                <button type="button" class="btn-close" data-app-drawer-dismiss aria-label="Tutup"></button>
            </div>
            <div class="drawer-body mb-2 xl:mb-0">
                <ul class="nav navbar-nav me-auto">

                    <?php foreach ($inventarisTop as [$segment, $itemLabel, $url]): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $seg1 === $segment ? ' active' : '' ?>" href="<?= esc($url) ?>">
                                <?= esc($itemLabel) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php $navGroup('Transaksi', $transaksi); ?>
                    <?php $navGroup('Master Data', $masterData); ?>
                    <?php $navGroup('Laporan', $laporan); ?>
                    <?php $navGroup('Bantuan', $bantuan); ?>
                    <?php $navGroup('Administrasi', $administrasi); ?>

                </ul>

                <ul class="nav navbar-nav">
                    <li class="nav-item">
                        <button class="nav-link" type="button" id="themeDropdown"
                            data-bs-toggle="menu" data-bs-placement="bottom-end" aria-expanded="false" aria-label="Pilih tema tampilan">
                            <i class="bi bi-circle-half" id="themeIcon"></i>
                            <span class="d-none xl:d-inline ms-1 fg-2 small" id="themeLabel">Sistem</span>
                        </button>
                        <div class="menu" aria-labelledby="themeDropdown">
                            <button type="button" class="menu-item d-flex align-items-center"
                                data-theme-option="light">
                                <i class="bi bi-sun me-2"></i>
                                <span>Terang</span>
                                <i class="bi bi-check2 ms-auto theme-check invisible"></i>
                            </button>
                            <button type="button" class="menu-item d-flex align-items-center"
                                data-theme-option="dark">
                                <i class="bi bi-moon-stars me-2"></i>
                                <span>Gelap</span>
                                <i class="bi bi-check2 ms-auto theme-check invisible"></i>
                            </button>
                            <button type="button" class="menu-item d-flex align-items-center"
                                data-theme-option="auto">
                                <i class="bi bi-circle-half me-2"></i>
                                <span>Ikuti Sistem</span>
                                <i class="bi bi-check2 ms-auto theme-check invisible"></i>
                            </button>
                        </div>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" type="button" id="userDropdown"
                            data-bs-toggle="menu" data-bs-placement="bottom-end" aria-expanded="false">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none xl:d-inline ms-1 fg-2 small">
                                <?= esc(session()->get('name') ?? session()->get('username') ?? 'User') ?>
                            </span>
                        </button>
                        <div class="menu" aria-labelledby="userDropdown">
                            <a class="menu-item" href="#" data-bs-toggle="dialog" data-bs-target="#logoutModal">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                Logout
                            </a>
                        </div>
                    </li>
                </ul>
            </div>
        </dialog>

    </div>
</nav>

<!-- Begin Page Content -->
<main class="flex-grow-1 container-fluid py-4">
