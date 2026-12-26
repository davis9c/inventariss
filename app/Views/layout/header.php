<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $title ?? 'Inventaris' ?></title>

    <?= view('layout/theme_init') ?>

    <?php
        $assetVer = max(
            filemtime(FCPATH . 'js/inventaris.js') ?: 0,
            filemtime(FCPATH . 'vendor/datatables.min.css') ?: 0,
            filemtime(FCPATH . 'vendor/datatables.min.js') ?: 0
        ) ?: time();
    ?>

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"
        integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">

    <!-- Bootstrap 6.0 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-MKn5NWVBEuQXJE7TSKSgPUmMiSCmVTfCsR+VSSeQpHnoyJQZZFn/kBn+Ht5jZDPQ"
        crossorigin="anonymous">

    <!-- DataTables (Bootstrap 5 build) -->
    <link href="<?= base_url('vendor/datatables.min.css') ?>?v=<?= $assetVer ?>" rel="stylesheet">

    <!-- Keep shared UI and DataTables helpers loaded before content scripts. -->
    <script src="<?= base_url('vendor/datatables.min.js') ?>?v=<?= $assetVer ?>"></script>

<!-- Combobox (single-input searchable select) -->

    <script>window.inventarisBaseUrl = '<?= base_url() ?>';</script>
    <script src="<?= base_url('js/inventaris.js') ?>?v=<?= $assetVer ?>"></script>
<script src="<?= base_url('js/combobox.js') ?>?v=<?= $assetVer ?>"></script>
    <style>
        .modal:not(.modal-sm) .modal-body {
            max-height: calc(100vh - 12rem);
            overflow-y: auto;
        }
        /* Fallback: BS6 navbar-expand uses container queries; this ensures desktop shows menu. */
        @media (min-width: 1280px) {
            .xl\:navbar-expand dialog.drawer { display: flex !important; position: static !important; transform: none !important; width: auto !important; height: auto !important; max-width: none !important; max-height: none !important; border: 0 !important; padding: 0 !important; margin: 0 !important; visibility: visible !important; background: transparent !important; overflow: visible !important; flex-grow: 1; }
            .xl\:navbar-expand dialog.drawer .drawer-header { display: none !important; }
            .xl\:navbar-expand dialog.drawer .drawer-body { display: flex !important; flex-direction: row; flex-grow: 1; align-items: center; padding: 0; overflow: visible; }
            .xl\:navbar-expand .navbar-toggler { display: none !important; }
        }
        /* Fallback posisi menu navbar jika JS Menu BS6 tidak menginisialisasi. */
        .navbar .nav-item { position: relative; }
        .navbar .nav-item > .menu:not(.show) { display: none; }
        .navbar .nav-item > .menu.show { display: flex; flex-direction: column; position: absolute; top: 100%; inset-inline-start: 0; z-index: var(--bs-z-menu, 1000); }
    </style>
</head>

<body>

<div class="d-flex flex-column min-vh-100">
