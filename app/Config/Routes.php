<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */


/*
|--------------------------------------------------------------------------
| Setup
|--------------------------------------------------------------------------
*/

$routes->get('/', 'Setup::index');
$routes->get('setup', 'Setup::index');
$routes->post('setup', 'Setup::create');


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');


/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

$routes->get(
    'dashboard',
    'Dashboard::index',
    ['filter' => 'auth']
);


/*
|--------------------------------------------------------------------------
| Categories
|--------------------------------------------------------------------------
*/

$routes->group(
    'categories',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'Category::index');
        $routes->get('create', 'Category::create');
        $routes->post('store', 'Category::store');
        $routes->get('edit/(:num)', 'Category::edit/$1');
        $routes->post('update/(:num)', 'Category::update/$1');
        $routes->post('delete/(:num)', 'Category::delete/$1');

        // Satu baris sebagai JSON, untuk mengisi modal edit dari ?edit=<id>
        $routes->get('data/(:num)', 'Category::data/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Locations
|--------------------------------------------------------------------------
*/

$routes->group(
    'locations',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'Location::index');
        $routes->get('create', 'Location::create');
        $routes->post('store', 'Location::store');
        $routes->get('edit/(:num)', 'Location::edit/$1');
        $routes->post('update/(:num)', 'Location::update/$1');
        $routes->post('delete/(:num)', 'Location::delete/$1');

        $routes->get('data/(:num)', 'Location::data/$1');

        // Foto ruangan. Satu foto utama per lokasi; upload baru
        // menggantikan foto lama.
        $routes->get('images/(:num)', 'Location::showPhoto/$1');
        $routes->post('(:num)/images', 'Location::uploadPhoto/$1');
        $routes->post('images/(:num)/delete', 'Location::deletePhoto/$1');

        // Detail lokasi
        $routes->get('(:num)', 'Location::show/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Units
|--------------------------------------------------------------------------
*/

$routes->group(
    'units',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'Unit::index');
        $routes->get('create', 'Unit::create');
        $routes->post('store', 'Unit::store');
        $routes->get('edit/(:num)', 'Unit::edit/$1');
        $routes->post('update/(:num)', 'Unit::update/$1');
        $routes->post('delete/(:num)', 'Unit::delete/$1');

        $routes->get('data/(:num)', 'Unit::data/$1');

        $routes->get('(:num)', 'Unit::show/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Assets
|--------------------------------------------------------------------------
*/

$routes->group(
    'assets',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'Asset::index');
        $routes->get('create', 'Asset::create');
        $routes->get('export', 'Asset::export');
        $routes->post('store', 'Asset::store');
        $routes->get('edit/(:num)', 'Asset::edit/$1');
        $routes->get('(:segment)', 'Asset::show/$1');
        $routes->get('(:segment)/report', 'Asset::report/$1');
        $routes->post('update/(:num)', 'Asset::update/$1');
        $routes->post('delete/(:num)', 'Asset::delete/$1');
        $routes->get('asset-out/(:num)', 'Asset::assetOut/$1');
        $routes->post('asset-out/(:num)', 'Asset::storeAssetOut/$1');
        $routes->get('asset-return/(:num)', 'Asset::assetReturn/$1');
        $routes->post('asset-return/(:num)', 'Asset::storeAssetReturn/$1');

        // Dokumen (garansi, bukti pembelian, sertifikat).
        // Berkas disimpan di writable/uploads, yaitu DI LUAR docroot,
        // jadi unduhan hanya bisa lewat downloadDocument() yang memeriksa
        // auth + can_access_location.
        $routes->get('documents/(:num)', 'Asset::downloadDocument/$1');
        $routes->post('(:num)/documents', 'Asset::uploadDocuments/$1');
        $routes->post('documents/(:num)/delete', 'Asset::deleteDocument/$1');

        // Gambar barang. Logikanya diberikan trait HandlesItemImages,
        // sama persis dengan dokumen: berkas di luar docroot, unduhan lewat
        // controller, dan setiap endpoint memeriksa can_access_location().
        $routes->get('images/(:num)', 'Asset::downloadItemImage/$1');
        $routes->post('(:num)/images', 'Asset::uploadItemImage/$1');
        $routes->post('images/(:num)/delete', 'Asset::deleteItemImage/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Asset Mutations
|--------------------------------------------------------------------------
*/

$routes->group(
    'asset-mutations',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'AssetMutation::index');
        $routes->get('create', 'AssetMutation::create');
        $routes->get('export', 'AssetMutation::export');
        $routes->post('store', 'AssetMutation::store');
        $routes->get(
            'units-by-location/(:num)',
            'AssetMutation::unitsByLocation/$1'
        );
    }
);

/*
|--------------------------------------------------------------------------
| Transfer Requests (permintaan mutasi)
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| Autocomplete (server-side search)
|--------------------------------------------------------------------------
*/
$routes->group(
    'autocomplete',
    ['filter' => 'auth'],
    static function ($routes) {
        $routes->get('assets', 'Autocomplete::assets');
        $routes->get('stock-items', 'Autocomplete::stockItems');
        $routes->get('locations', 'Autocomplete::locations');
        $routes->get('units', 'Autocomplete::units');
        $routes->get('categories', 'Autocomplete::categories');
    }
);

$routes->group(
    'transfer-requests',
    ['filter' => 'auth'],
    static function ($routes) {
        $routes->get('/', 'TransferRequest::index');
        $routes->get('create', 'TransferRequest::create');
        $routes->post('store', 'TransferRequest::storeRequest');
        $routes->post('confirm/(:num)', 'TransferRequest::confirm/$1');
        $routes->post('reject/(:num)', 'TransferRequest::reject/$1');
        $routes->post('cancel/(:num)', 'TransferRequest::cancel/$1');
        $routes->post('evidence/(:num)', 'TransferRequest::uploadEvidence/$1');
        $routes->get('evidence/(:num)', 'TransferRequest::viewEvidence/$1');
        $routes->get('assets-by-location/(:num)', 'TransferRequest::assetsByLocation/$1');
        $routes->get('stock-by-location/(:num)', 'TransferRequest::stockByLocation/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Stock Items
|--------------------------------------------------------------------------
*/

$routes->group(
    'stock-items',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'StockItem::index');
        $routes->get('create', 'StockItem::create');
        $routes->get('export', 'StockItem::export');
        $routes->post('store', 'StockItem::store');
        $routes->get('edit/(:num)', 'StockItem::edit/$1');
        $routes->post('update/(:num)', 'StockItem::update/$1');

        // Hapus lunak / pulihkan / hapus permanen — khusus Super Admin.
        $routes->post('soft-delete/(:num)', 'StockItem::softDelete/$1', ['filter' => ['auth', 'role:Super Admin']]);
        $routes->post('restore/(:num)', 'StockItem::restore/$1', ['filter' => ['auth', 'role:Super Admin']]);
        $routes->post('hard-delete/(:num)', 'StockItem::hardDelete/$1', ['filter' => ['auth', 'role:Super Admin']]);
        $routes->get('stock-in/(:num)', 'StockItem::stockIn/$1');
        $routes->post('stock-in/(:num)', 'StockItem::storeStockIn/$1');
        $routes->get('stock-out/(:num)', 'StockItem::stockOut/$1');
        $routes->post('stock-out/(:num)', 'StockItem::storeStockOut/$1');
        $routes->get('transfer/(:num)', 'StockItem::transfer/$1');
        $routes->post('transfer/(:num)', 'StockItem::storeTransfer/$1');
        $routes->get('adjustment/(:num)', 'StockItem::adjustment/$1');
        $routes->post('adjustment/(:num)', 'StockItem::storeAdjustment/$1');

        // Konversi barang stok menjadi aset (per unit, mendukung jumlah > 1).
        $routes->get('to-asset/(:num)', 'StockItem::toAsset/$1');
        $routes->post('to-asset/(:num)', 'StockItem::storeToAsset/$1');

        // Alias agar penamaan lama/alternatif tetap bisa dipakai.
        foreach ([
            'to-assets',
            'convert-to-asset',
            'convert-to-assets',
            'stock-to-asset',
            'stock-to-assets',
            'asset-from-stock',
        ] as $alias) {
            $routes->get($alias . '/(:num)', 'StockItem::toAsset/$1');
            $routes->post($alias . '/(:num)', 'StockItem::storeToAsset/$1');
        }

        // Gambar barang. Logikanya diberikan trait HandlesItemImages,
        // sama persis dengan gambar aset.
        $routes->get('images/(:num)', 'StockItem::downloadItemImage/$1');
        $routes->post('(:num)/images', 'StockItem::uploadItemImage/$1');
        $routes->post('images/(:num)/delete', 'StockItem::deleteItemImage/$1');

        $routes->get('(:segment)', 'StockItem::show/$1');
        $routes->get('(:segment)/report', 'StockItem::report/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Stock Opname
|--------------------------------------------------------------------------
*/

$routes->group(
    'stock-opnames',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'StockOpname::index');
        $routes->get('create', 'StockOpname::create');
        $routes->get('export', 'StockOpname::export');
        $routes->post('store', 'StockOpname::store');
        $routes->get('(:num)', 'StockOpname::show/$1');

        $routes->post(
            'detail/(:num)/update',
            'StockOpname::updateDetail/$1'
        );

        $routes->post(
            'stock-detail/(:num)/update',
            'StockOpname::updateStockDetail/$1'
        );

        $routes->post(
            '(:num)/finish',
            'StockOpname::finish/$1'
        );

        $routes->post(
            '(:num)/cancel',
            'StockOpname::cancel/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| Stock Movement
|--------------------------------------------------------------------------
*/

$routes->group(
    'stock-movements',
    ['filter' => 'auth'],
    static function ($routes) {

        $routes->get('/', 'InventoryTransaction::index');
        $routes->get('export', 'InventoryTransaction::export');
        $routes->get('data/(:num)', 'InventoryTransaction::data/$1');

        // Lampiran catatan pergerakan: dokumen (surat jalan, nota, berita
        // acara) dan gambar (bukti kondisi barang).
        //
        // Logikanya diberikan trait HandlesItemImages, sama persis dengan
        // lampiran barang. Bedanya hanya aturan hak akses: transaksi tidak
        // punya satu lokasi tunggal, jadi dipakai can_access_transaction().
        $routes->get('documents/(:num)', 'InventoryTransaction::downloadItemDocument/$1');
        $routes->post('(:num)/documents', 'InventoryTransaction::uploadItemDocument/$1');
        $routes->post('documents/(:num)/delete', 'InventoryTransaction::deleteItemDocument/$1');
        $routes->get('images/(:num)', 'InventoryTransaction::downloadItemImage/$1');
        $routes->post('(:num)/images', 'InventoryTransaction::uploadItemImage/$1');
        $routes->post('images/(:num)/delete', 'InventoryTransaction::deleteItemImage/$1');

        $routes->get('(:num)', 'InventoryTransaction::show/$1');
    }
);


/*
|--------------------------------------------------------------------------
| Access Profiles (Profile Akses)
|--------------------------------------------------------------------------
|
| Hanya Admin Inventaris (dan Super Admin).
|
*/
$routes->group(
    'access-profiles',
    [
        'filter' => [
            'auth',
            'role:Admin Inventaris,Super Admin',
        ],
    ],
    static function ($routes) {
        $routes->get('/', 'AccessProfile::index');
        $routes->get('create', 'AccessProfile::create');
        $routes->post('store', 'AccessProfile::store');
        $routes->get('edit/(:num)', 'AccessProfile::edit/$1');
        $routes->post('update/(:num)', 'AccessProfile::update/$1');
        $routes->post('delete/(:num)', 'AccessProfile::delete/$1');
        $routes->get('data/(:num)', 'AccessProfile::data/$1');
    }
);

/*
|--------------------------------------------------------------------------
| Users
|--------------------------------------------------------------------------
|
| Hanya Admin Inventaris (dan Super Admin).
|
*/

$routes->group(
    'users',
    [
        'filter' => [
            'auth',
            'role:Admin Inventaris,Super Admin',
        ],
    ],
    static function ($routes) {

        $routes->get('/', 'User::index');
        $routes->get('create', 'User::create');
        $routes->post('store', 'User::store');
        $routes->get('data/(:num)', 'User::data/$1');
        $routes->get('(:num)', 'User::show/$1');
        $routes->get('edit/(:num)', 'User::edit/$1');
        $routes->post('update/(:num)', 'User::update/$1');
        $routes->post('delete/(:num)', 'User::delete/$1');

        // Admin Inventaris BOLEH menetapkan role, tapi tidak boleh
        // memberikan atau mencabut role Super Admin. Batas itu ditegakkan
        // di dalam User::updateRoles(), bukan di sini — jadi jangan
        // andalkan filter route saja untuk aturan Super Admin.
        $routes->post('(:num)/roles', 'User::updateRoles/$1');
        $routes->post('(:num)/locations', 'User::updateLocations/$1');

        // Buat link registrasi akun UserGate (reg-link).
        $routes->post('reg-link', 'User::createRegistrationLink');
    }
);


/*
|--------------------------------------------------------------------------
| Roles
|--------------------------------------------------------------------------
|
| TIDAK ADA route /roles. Role dikelola statis lewat DatabaseSeeder (lihat
| konstanta ROLES di class itu) — tidak ada CRUD role di aplikasi.
| Tabel `roles` tetap dipakai User::updateRoles() untuk memvalidasi role_id
| dan menghitung hierarchy level.
|
| Kolom `roles.capabilities` berisi uraian fitur per role (niat, bukan
| enforcement). Halaman yang menampilkannya: /help.
|
*/

/*
|--------------------------------------------------------------------------
| API Key (khusus Super Admin)
|--------------------------------------------------------------------------
*/

$routes->group(
    'api-keys',
    [
        'filter' => [
            'auth',
            'role:Super Admin',
        ],
    ],
    static function ($routes) {
        $routes->get('/', 'ApiKey::index');
        $routes->post('store', 'ApiKey::store');
        $routes->get('data/(:num)', 'ApiKey::data/$1');
        $routes->post('update/(:num)', 'ApiKey::update/$1');
        $routes->post('toggle/(:num)', 'ApiKey::toggle/$1');
        $routes->post('delete/(:num)', 'ApiKey::delete/$1');
    }
);


/*
|--------------------------------------------------------------------------
| API publik untuk integrasi aplikasi lain (APP Maintenance)
|--------------------------------------------------------------------------
|
| Autentikasi pakai header X-API-Key lewat filter `apikey`, bukan session.
| Key dikelola Super Admin di /api-keys.
|
*/

$routes->group(
    'api/v1',
    static function ($routes) {
        $routes->get('assets', 'Api::assets', ['filter' => 'apikey:' . \App\Models\ApiKeyModel::SCOPE_ASSETS_READ]);
        $routes->patch(
            'assets/(:num)/condition',
            'Api::updateCondition/$1',
            ['filter' => 'apikey:' . \App\Models\ApiKeyModel::SCOPE_ASSETS_CONDITION]
        );
    }
);


/*
|--------------------------------------------------------------------------
| Help / Panduan Akses
|--------------------------------------------------------------------------
|
| Dokumentasi hak akses. Terbuka untuk semua user yang sudah login —
| isinya bukan rahasia, dan justru lebih berguna kalau yang impacted
| bisa membacanya.
|
*/

$routes->group(
    'help',
    ['filter' => 'auth'],
    static function ($routes) {
        $routes->get('/', 'Help::roles');
        $routes->get('dokumen', 'Help::documents');
    }
);


/*
| Reports
|--------------------------------------------------------------------------
|
| Wajib login. Pembatasan lokasi diterapkan di Report::assets() dan
| Report::export() lewat has_location_restriction().
|
*/

$routes->group(
    'reports',
    ['filter' => 'auth'],
    static function ($routes) {
        $routes->get('assets', 'Report::assets');
        $routes->get('assets/export', 'Report::export');
    }
);
