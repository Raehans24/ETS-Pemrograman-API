# Supermarket API (Laravel)

REST API dan Web Dashboard berbasis **Laravel 13** & **PHP 8.3** untuk manajemen data transaksi supermarket (`supermarket_sales`) dengan keamanan berlapis, enkripsi data sensitif, kontrol akses berbasis role (**RBAC**), serta sistem monitoring **OpenTelemetry (Four Golden Signals)**.

---

## Fitur Utama

1. **Pembatasan Port API (`3111`)**: Seluruh endpoint `/api/*` dilindungi oleh `PortRestrictionMiddleware` (`port.3111`).
2. **Role-Based Access Control (RBAC)**:
   - **`guest`**: Satu-satunya role yang menggunakan **API Key** (`X-API-KEY`) untuk mengakses endpoint `GET` (dapat men-generate API Key sendiri di Portal Guest atau `/api/sales/auth/guest-key`), dibatasi *rate limit* per API Key.
   - **`kasir`**: Login via **HTTP Basic Auth** (`/api/sales/auth/login`) untuk mendapatkan **JWT Bearer Token** (tanpa API Key), lalu menggunakan **Bearer JWT** untuk `search`, `store`, `statistics`, dan `logout` token miliknya sendiri.
   - **`admin`**: Login via **HTTP Basic Auth** untuk mendapatkan **JWT Bearer Token** (tanpa API Key). Akses penuh CRUD transaksi (`update`, `delete`), membuat & mengelola akun `kasir`, me-revoke kredensial siapa saja, `logout` token siapa saja, melihat `activity_logs` (terintegrasi OpenTelemetry), dan memantau dashboard monitoring. *(Akun admin hanya dibuat langsung dari backend.)*
3. **Stateful Credentials (`api_credentials`)**:
   - Semua API Key dan JWT Token tercatat di tabel `api_credentials` dengan masa berlaku **1 jam (`3600` detik)**, pelacakan *rate limit* per key, serta penonaktifan otomatis (`is_active = 0`) saat kadaluarsa.
4. **Selective Database Encryption**:
   - Kolom sensitif (`invoice`, `customer_id` pada `supermarket_sales` dan `details` pada `activity_logs`) dienkripsi menggunakan `APP_KEY`, sementara kolom pencarian & statistik tetap cepat di SQL.
5. **Web Dashboard (Blade + Tailwind CSS)**:
   - Portal Guest (`/`), Login (`/login`), Dashboard Kasir (`/kasir/dashboard`), dan Dashboard Admin (`/admin/dashboard`).
6. **OpenTelemetry API Monitoring (4 Golden Signals)**:
   - Mengukur **Latency**, **Traffic**, **Errors**, dan **Saturation** pada setiap request API serta menyematkan header `X-Trace-Id`.

---

## Setup & Menjalankan di Lokal (Laragon)

```powershell
# 1. Install dependencies (opsional: tambahkan OpenTelemetry SDK untuk ekspor OTLP)
composer install
composer require open-telemetry/sdk open-telemetry/exporter-otlp

# 2. Migrasi database & seeder awal
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan db:seed --class=UserSeeder

# 3. (Jika tabel supermarket_sales sudah berisi data CSV plain text)
php artisan sales:encrypt-existing

# 4. Jalankan server pada port 3111
php artisan serve --port=3111
```

### Akun Default (Seeder)
- **Admin**: `admin@supermarket.test` / `password123`
- **Kasir**: `kasir@supermarket.test` / `password123`

---

## Daftar Endpoint Utama (`/api`)

| Method | Endpoint | Auth / Role | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/sales/auth/guest-key` | Publik (Throttle) | Guest generate API Key (khusus Guest, 1 jam) |
| `POST` | `/api/sales/auth/login` | Basic Auth (`kasir`/`admin`) | Login & dapatkan Bearer JWT Token (1 jam) |
| `POST` | `/api/sales/auth/logout` | Bearer JWT (`kasir`/`admin`) | Logout / cabut Bearer Token (kasir: milik sendiri, admin: bebas) |
| `GET` | `/api/sales` & `/api/sales/{id}` | `X-API-KEY` (`guest`) | List & detail transaksi (rate limited) |
| `POST` | `/api/sales/search` | Bearer JWT (`kasir`/`admin`) | Pencarian transaksi |
| `POST` | `/api/sales/store` | Bearer JWT (`kasir`/`admin`) | Tambah transaksi baru |
| `POST` | `/api/sales/statistics` | Bearer JWT (`kasir`/`admin`) | Statistik transaksi |
| `PUT/PATCH/DELETE` | `/api/sales/{id}` | Bearer JWT (`admin`) | Ubah & hapus transaksi |
| `GET/POST/PATCH` | `/api/admin/users*` | Bearer JWT (`admin`) | Kelola akun `kasir` |
| `GET/PATCH` | `/api/admin/credentials*` | Bearer JWT (`admin`) | Lihat & revoke API Key / JWT |
| `GET` | `/api/admin/logs` | Bearer JWT (`admin`) | Audit log (10 data/halaman) |
| `GET/DELETE` | `/api/admin/telemetry/*` | Bearer JWT (`admin`) | Monitoring 4 Golden Signals |

---

## Pengujian & Monitoring VolTest

- Jalankan automated feature tests:
  ```powershell
  php artisan test
  ```
- Panduan lengkap sistem monitoring OpenTelemetry dan cara melakukan load testing dengan **VolTest** tersedia di [VOLTEST_MONITORING_GUIDE.md](VOLTEST_MONITORING_GUIDE.md).
- Catatan seluruh perubahan project terdokumentasi di [logs.md](logs.md).
