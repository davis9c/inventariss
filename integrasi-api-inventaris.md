# Integrasi API Inventaris — untuk Tim APP Maintenance

Dokumen ini menjelaskan cara integrasi aplikasi maintenance dengan aplikasi Inventaris untuk mengakses data barang/aset dan memperbarui kondisi barang.

API ini **server-to-server** (bukan untuk dipanggil langsung dari browser) dan menggunakan **API Key** pada header `X-API-Key`.

---

## 1. Base URL

| Lingkungan | Base URL |
|---|---|
| Development (contoh `.env`) | `http://localhost:8092` |
| Production | `https://<domain-inventaris>` |

Seluruh endpoint API berada di bawah prefix:

```text
/api/v1
```

---

## 2. Mendapatkan API Key

API Key dikelola oleh **Super Admin** di aplikasi Inventaris:

1. Login sebagai Super Admin.
2. Buka menu **Administrasi → API Key** (`/api-keys`).
3. Klik **+ Buat API Key**.
4. Isi:
   - **Nama / Aplikasi** (mis. `APP Maintenance`),
   - **Scope** (hak akses endpoint; minimal satu),
   - **Rate Limit / menit** (default `60`),
   - **Kuota Total Request** (opsional; kosongkan untuk tanpa batas),
   - **Masa Berlaku** (wajib, harus setelah waktu sekarang).
5. Klik **Buat Key**, lalu salin nilai key yang muncul di modal. **Nilai key hanya ditampilkan satu kali** dan tidak bisa dilihat lagi setelah modal ditutup.

Nilai **Scope**, **Rate Limit**, **Kuota**, dan **Masa Berlaku** dapat diubah kapan saja lewat tombol **Edit** di halaman API Key.

Contoh format key:

```text
inv_live_9f2c1a7b8e4d6c0a1b2c3d4e5f60718293a4b5c6
```

### Aturan API Key

- Setiap request wajib menyertakan header `X-API-Key: <key>`.
- Key memiliki **masa berlaku (`expires_at`)**. Setelah lewat waktu tersebut, key ditolak dengan HTTP `401`.
- Key memiliki **counter pemakaian (`request_count`)** yang bertambah setiap request valid, ditampilkan di halaman **API Key**.
- Key memiliki **scope** yang menentukan endpoint mana yang boleh diakses. Scope yang tersedia:

| Scope | Keterangan | Endpoint |
|---|---|---|
| `assets.read` | Lihat daftar aset | `GET /api/v1/assets` |
| `assets.condition` | Ubah kondisi aset | `PATCH /api/v1/assets/{id}/condition` |

- Key memiliki **rate limit per menit** (default `60`, fixed window 60 detik). Jika terlampaui → HTTP `429` dengan header `Retry-After` berisi sisa detik sampai window berikutnya.
- Key dapat memiliki **kuota total request** (opsional). Jika diisi, setelah jumlah request sukses mencapai kuota tersebut, request berikutnya ditolak HTTP `429` dengan pesan kuota habis. Kuota tidak reset otomatis; ubah masa berlaku key tidak mereset counter.
- **Counter pemakaian (`request_count`)** hanya bertambah untuk request yang lolos autentikasi, scope, kuota, dan rate limit. Request yang ditolak (`401`, `403`, `429`) tidak menambah counter maupun kuota. Counter juga dipakai sebagai penghitung pemakaian kuota.
- Key dapat **dinonaktifkan** (tanpa menghapus) atau **dihapus** kapan saja oleh Super Admin. Key nonaktif/terhapus langsung ditolak.
- Key hanya disimpan dalam bentuk hash di database. Jika key hilang, buat key baru lalu hapus key lama.

---

## 3. Format Response

### Sukses

```json
{
  "status": true,
  "message": "OK",
  "data": {},
  "meta": {}
}
```

`meta` hanya ada pada endpoint daftar (pagination).

### Error

```json
{
  "status": false,
  "message": "Pesan error"
}
```

Untuk error validasi (HTTP `422`), disertai detail per field:

```json
{
  "status": false,
  "message": "Data tidak valid.",
  "errors": {
    "condition_status": "Nilai harus salah satu dari: Baik, Rusak Ringan, Rusak Berat."
  }
}
```

### Kode Status

| HTTP | Arti |
|---|---|
| `200` | Berhasil |
| `401` | API Key tidak dikirim / tidak valid / nonaktif / kedaluwarsa |
| `403` | API Key tidak memiliki scope untuk endpoint yang dipanggil |
| `404` | Barang tidak ditemukan (update kondisi) |
| `422` | Parameter filter atau body tidak valid |
| `429` | Rate limit per menit terlampaui (`Retry-After` tersedia) atau kuota total request habis |

Contoh pesan `401`:
- `API Key wajib dikirim melalui header X-API-Key.`
- `API Key tidak valid.`
- `API Key tidak aktif.`
- `API Key sudah kedaluwarsa.`

Contoh pesan `403`:

```json
{
  "status": false,
  "message": "API Key tidak memiliki scope untuk endpoint ini."
}
```

Contoh pesan `429` rate limit (disertai header `Retry-After: 42`):

```json
{
  "status": false,
  "message": "Rate limit terlampaui. Maksimal 60 request per menit."
}
```

Contoh pesan `429` kuota habis:

```json
{
  "status": false,
  "message": "Kuota request API Key sudah habis."
}
```

Urutan pengecekan setiap request: key valid & aktif → belum kedaluwarsa → scope → kuota → rate limit.

---

## 4. Header Wajib

```http
X-API-Key: inv_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
Accept: application/json
```

Untuk request yang memiliki body:

```http
Content-Type: application/json
```

---

## 5. Daftar Barang / Aset

Mengambil seluruh barang aset, mendukung filter dan pagination.

```http
GET /api/v1/assets
```

**Scope wajib:** `assets.read`

### Query Parameter

| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `search` | string | Tidak | Cari di `asset_code`, `name`, `brand`, `model`, `serial_number` |
| `category_id` | integer > 0 | Tidak | Filter kategori |
| `location_id` | integer > 0 | Tidak | Filter lokasi |
| `unit_id` | integer > 0 | Tidak | Filter unit |
| `condition_status` | string | Tidak | `Baik`, `Rusak Ringan`, atau `Rusak Berat` |
| `asset_status` | string | Tidak | `Aktif`, `Dipinjam`, `Maintenance`, `Tidak Digunakan`, `Keluar Perusahaan` |
| `updated_since` | tanggal/waktu | Tidak | Hanya aset dengan `updated_at` ≥ nilai ini. Format `YYYY-MM-DD` atau `YYYY-MM-DD HH:MM:SS` |
| `page` | integer ≥ 1 | Tidak | Halaman, default `1` |
| `per_page` | integer 1–100 | Tidak | Jumlah per halaman, default `25`, maksimal `100` |

Urutan data selalu `id` menaik. Nilai enum atau angka yang tidak valid menghasilkan HTTP `422`.

### Contoh Request

```bash
curl -s "http://localhost:8092/api/v1/assets?condition_status=Rusak%20Ringan&page=1&per_page=25" \
  -H "X-API-Key: inv_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" \
  -H "Accept: application/json"
```

Sinkronisasi perubahan (hanya yang berubah sejak waktu tertentu):

```bash
curl -s "http://localhost:8092/api/v1/assets?updated_since=2026-01-01%2000:00:00" \
  -H "X-API-Key: inv_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" \
  -H "Accept: application/json"
```

### Contoh Response `200`

```json
{
  "status": true,
  "message": "OK",
  "data": [
    {
      "id": 12,
      "asset_code": "AST-2026-0001",
      "name": "Laptop Dell Latitude",
      "category_id": 3,
      "category_name": "Elektronik",
      "unit_id": 2,
      "unit_name": "IT",
      "location_id": 5,
      "location_name": "Ruang Server",
      "brand": "Dell",
      "model": "Latitude 5420",
      "serial_number": "SN-123456",
      "acquisition_year": 2024,
      "acquisition_price": 12500000,
      "condition_status": "Rusak Ringan",
      "asset_status": "Aktif",
      "description": null,
      "created_at": "2026-01-10 08:00:00",
      "updated_at": "2026-02-01 09:30:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 25,
    "total": 1,
    "total_pages": 1
  }
}
```

Keterangan `meta`:
- `total`: jumlah seluruh aset yang cocok dengan filter.
- `total_pages`: `ceil(total / per_page)`; bernilai `0` jika tidak ada data.

---

## 6. Ubah Kondisi Barang

Mengubah **hanya** `condition_status` milik satu barang aset. Field lain (nama, lokasi, status aset, dll.) tidak berubah.

```http
PATCH /api/v1/assets/{id}/condition
```

**Scope wajib:** `assets.condition`

| Path Parameter | Tipe | Keterangan |
|---|---|---|
| `id` | integer | `id` barang dari response daftar aset |

### Body (JSON)

| Field | Tipe | Wajib | Nilai yang diizinkan |
|---|---|---|---|
| `condition_status` | string | Ya | `Baik`, `Rusak Ringan`, `Rusak Berat` |

### Contoh Request

```bash
curl -s -X PATCH "http://localhost:8092/api/v1/assets/12/condition" \
  -H "X-API-Key: inv_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"condition_status":"Rusak Berat"}'
```

### Contoh Response `200`

```json
{
  "status": true,
  "message": "Kondisi barang berhasil diperbarui.",
  "data": {
    "id": 12,
    "asset_code": "AST-2026-0001",
    "name": "Laptop Dell Latitude",
    "category_id": 3,
    "category_name": "Elektronik",
    "unit_id": 2,
    "unit_name": "IT",
    "location_id": 5,
    "location_name": "Ruang Server",
    "brand": "Dell",
    "model": "Latitude 5420",
    "serial_number": "SN-123456",
    "acquisition_year": 2024,
    "acquisition_price": 12500000,
    "condition_status": "Rusak Berat",
    "asset_status": "Aktif",
    "description": null,
    "created_at": "2026-01-10 08:00:00",
    "updated_at": "2026-02-01 10:15:00"
  }
}
```

### Error

| HTTP | Kondisi | Contoh Body |
|---|---|---|
| `404` | `id` aset tidak ada | `{"status":false,"message":"Barang tidak ditemukan."}` |
| `422` | `condition_status` kosong/salah | `{"status":false,"message":"Data tidak valid.","errors":{"condition_status":"Nilai harus salah satu dari: Baik, Rusak Ringan, Rusak Berat."}}` |

---

## 7. Alur Integrasi yang Disarankan

1. Super Admin membuat API Key dengan nama `APP Maintenance` dan masa berlaku yang disepakati.
2. Tim APP Maintenance menyimpan key di secret/env aplikasinya (jangan di-commit ke repository).
3. Ambil data aset secara berkala atau saat dibutuhkan:
   - sinkronisasi penuh: `GET /api/v1/assets?page=1&per_page=100`, lanjutkan halaman sampai `total_pages`;
   - sinkronisasi inkremental: `GET /api/v1/assets?updated_since=<waktu sinkron terakhir>`.
4. Saat maintenance selesai, kirim `PATCH /api/v1/assets/{id}/condition` dengan kondisi terbaru.
5. Pantau **Counter** dan **Terakhir Dipakai** di halaman **API Key**. Jika key diduga bocor atau masa berlaku habis, nonaktifkan/hapus key lama dan buat key baru.

---

## 8. Catatan Keamanan & Batasan

- Jangan memanggil API langsung dari frontend/browser; key akan terlihat oleh pengguna. Panggil dari server APP Maintenance.
- Rate limit bersifat fixed window per 60 detik per key: hitungan dimulai pada request pertama di window tersebut. Di sekitar pergantian window, jumlah request efektif bisa melebihi batas hingga sekitar dua kali lipat; sesuaikan `rate_limit_per_minute` dengan pola trafik APP Maintenance.
- Kuota total request tidak reset otomatis. Untuk "mengisi ulang" kuota, buat key baru dengan kuota baru lalu hapus key lama (atau nonaktifkan).
- Perubahan kondisi lewat API langsung memperbarui data aset dan `updated_at`; tidak membuat catatan mutasi stok.
- Semua waktu menggunakan zona waktu aplikasi Inventaris (UTC secara default pada konfigurasi saat ini) dan dikirim dalam format `YYYY-MM-DD HH:MM:SS`.
