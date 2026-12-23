# UserGate Integration Guide

> **Cara Pakai Dokumen ini:**
> Upload file ini ke AI (ChatGPT, Claude, Copilot, dll.) lalu minta:
> "Bantu saya integrasikan aplikasi [nama aplikasi] dengan UserGate berdasarkan dokumentasi ini"
> AI akan memberikan panduan step-by-step sesuai kebutuhan Anda.

---

## Apa Itu UserGate?

UserGate adalah **pusat identitas dan autentikasi** untuk seluruh ekosistem aplikasi. UserGate menentukan **siapa user** dan **apakah user dapat login**. Setiap aplikasi yang terintegrasi tidak perlu membuat sistem autentikasi sendiri.

**Prinsip utama:**

> **UserGate = "Siapa Anda?"**
> **Aplikasi Anda = "Apa yang boleh Anda lakukan?"**

---

## Arsitektur

```
                          UserGate (Identity Provider)
                     ┌─────────────────────────────┐
                     │                             │
                     │  User Identity              │
                     │  Authentication (Login)     │
                     │  SSO (Single Sign-On)       │
                     │  Token Management           │
                     │  API Key Management         │
                     │  Application Registry       │
                     │  Audit Log                  │
                     │                             │
                     └──────────────┬──────────────┘
                                    │
                             Identity / Token
                                    │
                   ┌───────────────┼───────────────┐
                   ▼               ▼               ▼
                 HRIS           Finance         Inventory
                    │               │               │
                Role/Perm       Role/Perm       Role/Perm
                (milik app)    (milik app)     (milik app)
```

---

## Alur Integrasi Step-by-Step

### Step 1: Daftarkan Aplikasi Anda

1. Login ke dashboard UserGate sebagai **Super Admin**.
2. Buat **Application** baru.
3. Buat **API Key** untuk application tersebut.
4. Aktifkan permission API yang diperlukan.
5. Simpan API key — nilainya hanya ditampilkan sekali.

### Step 2: Dapatkan Kredensial

Anda akan mendapatkan:

| Keterangan | Nilai |
|-----------|-------|
| **Base URL** | `https://usergate.sandalgurun.web.id` |
| **API Endpoint** | `https://usergate.sandalgurun.web.id/api/v1` |
| **API Key** | `ug_xxxxxxxxxxxxxxxx` (dari dashboard) |

### Step 3: Implementasi Login

```bash
# Login menggunakan API key + username + password
curl -X POST "https://usergate.sandalgurun.web.id/api/v1/auth/login" \
  -H "X-API-Key: ug_xxxxxxxxxxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
    "username": "user_app",
    "password": "password_user"
  }'
```

Response:

```json
{
  "status": true,
  "message": "Authenticated successfully.",
  "data": {
    "access_token": "eyJ...",
    "token_type": "Bearer",
    "expires_in": 900,
    "refresh_token": "rt_...",
    "refresh_expires_in": 2592000,
    "user": {
      "id": "uuid-user",
      "username": "user_app",
      "email": "user@example.com",
      "full_name": "User App",
      "status": "ACTIVE",
      "roles": ["USER"],
      "is_super_admin": false
    }
  }
}
```

### Step 4: Gunakan Token untuk Request Lain

```bash
# Ambil data user yang sedang login
curl "https://usergate.sandalgurun.web.id/api/v1/auth/me" \
  -H "X-API-Key: ug_xxxxxxxxxxxxxxxx" \
  -H "Authorization: Bearer eyJ..."
```

### Step 5: Refresh Token Saat Kedaluwarsa

```bash
# Token baru menggunakan refresh token
curl -X POST "https://usergate.sandalgurun.web.id/api/v1/auth/refresh" \
  -H "X-API-Key: ug_xxxxxxxxxxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
    "refresh_token": "rt_..."
  }'
```

### Step 6: Logout

```bash
# Cabut sesi
curl -X POST "https://usergate.sandalgurun.web.id/api/v1/auth/logout" \
  -H "X-API-Key: ug_xxxxxxxxxxxxxxxx" \
  -H "Authorization: Bearer eyJ..."
```

---

## Endpoint Reference Cepat

| Endpoint | Method | Fungsi | Butuh Login |
|----------|--------|--------|-------------|
| `/api/v1/auth/login` | POST | Login | Tidak |
| `/api/v1/auth/refresh` | POST | Refresh token | Tidak |
| `/api/v1/auth/me` | GET | Ambil data user login | Ya |
| `/api/v1/auth/logout` | POST | Logout | Ya |
| `/api/v1/users` | GET | Daftar user | Ya |
| `/api/v1/users/{id}` | GET | Detail user | Ya |
| `/api/v1/users` | POST | Buat user | Ya |
| `/api/v1/users/{id}` | PUT | Ubah user | Ya |
| `/api/v1/users/{id}` | DELETE | Hapus user | Ya |
| `/api/v1/reg-link` | POST | Buat link registrasi akun baru | Ya |

---

## Permission API

| Permission | Fungsi | Endpoint |
|-----------|--------|----------|
| `user.read` | Membaca data user | `GET /users` |
| `user.create` | Membuat user baru | `POST /users` |
| `user.update` | Mengubah data user | `PUT /users/{id}` |
| `user.delete` | Menghapus user | `DELETE /users/{id}` |
| `user.create.link` | Membuat link registrasi akun | `POST /reg-link` |

API key harus memiliki permission yang sesuai. Jika tidak → response `403`.

---

## Status HTTP

| Status | Arti |
|--------|------|
| `200` | Request berhasil |
| `201` | Resource berhasil dibuat |
| `401` | API key atau token tidak valid |
| `403` | Tidak memiliki permission |
| `404` | Resource tidak ditemukan |
| `409` | Data bentrok (username/email sudah ada) |
| `422` | Validasi gagal |
| `429` | Rate limit terlampaui |
| `500` | Kesalahan internal server |

---

## Keamanan

- **Selalu gunakan HTTPS** di production.
- **Jangan commit** API key, token, atau password ke repository.
- **Simpan credential** di environment variable atau secret manager.
- **Jangan kirim** credential melalui URL atau query string.
- **Logout** saat sesi tidak digunakan.


---

## Pembuatan Link Akun dari App Local

Selain lewat dashboard UserGate, **app local juga bisa membuat link registrasi akun** menggunakan API key. App local hanya memanggil endpoint pembuatan link; user (bukan app local) yang melengkapi data akun dan menyetel password lewat link publik.

### Endpoint

```
POST /api/v1/reg-link
```

**Butuh login API key:** Ya — header `X-API-Key`. **Permission:** `user.create.link`. API key harus memiliki permission ini; jika tidak → response `403`.

### Request

```bash
curl -X POST "https://usergate.sandalgurun.web.id/api/v1/reg-link" \
  -H "X-API-Key: ug_xxxxxxxxxxxxxxxx"
```

Tidak ada body request. Tidak ada CSRF karena ini API key, bukan sesi browser.

### Response `201`

```json
{
  "status": true,
  "message": "Registration link created successfully.",
  "data": {
    "code": "a1b2c3d4e5f6a7b8",
    "url": "https://usergate.sandalgurun.web.id/register-link/accept?code=a1b2c3d4e5f6a7b8",
    "link_type": "REGISTRATION",
    "status": "ACTIVE",
    "expires_at": "2026-12-11 13:29:24",
    "user_id": "uuid-user-pending"
  }
}
```

### Aturan link

- **App local menghasilkan link; user menyelesaikan pendaftaran.** Saat link dibuat, UserGate langsung membuat user `INACTIVE` sementara (`username` placeholder `pending_<8hex>`, `email` placeholder). User membuka `url`, mengisi username/email/nama lengkap/password, lalu status menjadi `ACTIVE`. Password hanya disetel oleh user lewat link, **bukan** oleh app local.
- **Kadaluarsa:** link tidak dipakai berlaku **7 hari** (`expires_at`). Link kadaluarsa ditolak.
- **Sekali pakai:** setelah dipakai, link `USED` dan tidak bisa dipakai ulang. `EXPIRED` dan `USED` sama-sama ditolak.
- **Revoke:** pembatalan link registrasi hanya tersedia di dashboard UserGate (`POST /dashboard/users/reg-link/revoke`, sesi Super Admin), bukan API key. Mencabut link registrasi menghapus user pending beserta kredensialnya.
- **Tidak bisa bersamaan:** satu user hanya boleh punya **satu link `ACTIVE`**. Selama link registrasi `ACTIVE`, user pending tidak bisa dibuat link reset sandi; setelah user `ACTIVE`, link baru hanya bisa dibuat setelah link sebelumnya `USED`/`EXPIRED`.
- **Penyelesaian publik (tanpa API key):** `GET /register-link/accept?code=...`, lalu `POST /register-link/process` (CSRF form `csrf_test_name` + `password`, `password_confirmation`, dll.). App local cukup meneruskan `url` ke user.
- **Aktivasi lokal:** sesuai rekomendasi di bawah, user yang `ACTIVE` di UserGate **tetap perlu aktivasi role/aktivasi lokal** oleh superadmin local sebelum bisa melakukan action yang memerlukan role di aplikasi local.

### Link reset sandi dari app local

Link reset sandi memakai mekanisme link yang sama (`user_registration_links.link_type = PASSWORD_RESET`, berlaku 7 hari, sekali pakai, target user yang sudah ada, `ACTIVE` diperlukan, tidak bisa bersamaan dengan link registrasi). **Saat ini pembuatan link reset sandi hanya tersedia di dashboard UserGate** (`POST /dashboard/users/reset-link`, permission `user.update`, sesi Super Admin); app local bisa menerima link yang dibagikan, sedangkan penyelesaian publiknya `GET /password-reset/accept?code=...` + `POST /password-reset/process` tanpa API key. Tidak ada API key endpoint pembuatan link reset sandi; jika app local perlu membuatnya secara otomatis, hubungi tim UserGate.

---

## Rekomendasi default integrasi

1. **User yang pertama kali login akan menjadi superadmin local** — Akun pertama kali login ke aplikasi akan diberi role superadmin secara lokal di database aplikasi. Hal ini untuk memastikan ada pengelola awal yang memiliki akses penuh.

2. **User superadmin UserGate akan menjadi superadmin local** — Jika ada user yang memiliki status superadmin di UserGate, ia akan di-mapping menjadi superadmin lokal di aplikasi. Hak akses ini bersifat sinkron dengan role di UserGate.

3. **Penentuan sepenuhnya di local tergantung kebutuhan aplikasi local** — Apakah user dari UserGate otomatis mendapatkan role di aplikasi atau tidak ditetapkan tergantung konfigurasi kebutuhan masing-masing aplikasi. Ada aplikasi yang mengizinkan auto-mapping dan ada yang memerlukan aktivasi manual.

4. **Jika user ada di UserGate, login ke aplikasi local tapi tidak memiliki role harus di-aktivasi secara lokal dulu oleh superadmin local** — Jika user ter-autentikasi dari UserGate namun belum memiliki role di aplikasi lokal, maka user tersebut tidak bisa melakukan action yang memerlukan role hingga superadmin lokal mengaktifkannya di aplikasi. Jadi, selain ada role dari UserGate, juga harus ada aktivasi role lokal di aplikasi.

---

## Dokumentasi Lengkap

| Dokumentasi | Fungsi |
|-------------|--------|
| [API Reference](API_REFERENCE_COMPLETE.md) | Semua endpoint lengkap |
| [Quick Start Code](API_QUICK_START.md) | Contoh kode PHP, JS, Python |
| [OAuth/OIDC Guide](OAUTH_OIDC_GUIDE.md) | Panduan SSO & OAuth |
| [SDK Patterns](SDK_PATTERNS.md) | Pola integrasi umum |
| [Troubleshooting](TROUBLESHOOTING.md) | Debug & error handling |
| [PHP Example](EXAMPLES/php-integration.md) | Contoh lengkap PHP |
| [JavaScript Example](EXAMPLES/javascript-integration.md) | Contoh lengkap JS |
| [Python Example](EXAMPLES/python-integration.md) | Contoh lengkap Python |
