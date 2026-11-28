# Supermarket API (Laravel)

REST API dan Web Dashboard berbasis **Laravel 13** & **PHP 8.3** untuk manajemen data transaksi supermarket (`supermarket_sales`) dengan keamanan berlapis, enkripsi data sensitif, kontrol akses berbasis role (**RBAC**), serta sistem monitoring **OpenTelemetry (Four Golden Signals)**.

---

## Fitur Utama

1. **Role-Based Access Control (RBAC)**:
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
7. **VoltTest Load Testing (Admin-Only)**:
   - Dashboard load testing terintegrasi dengan Scenario Runner, Quick URL Tester, dan Report Viewer. Mendukung Native Go Engine (Linux/WSL2) dan Windows `curl_multi` Fallback Engine.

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

# 4. Buka melalui Laragon VirtualHost (misal http://supermarket-api.test)
#    atau jalankan server lokal:
php artisan serve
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
| `GET` | `/api/admin/volttest/scenarios` | Bearer JWT (`admin`) | Daftar skenario VoltTest |
| `GET` | `/api/admin/volttest/reports` | Bearer JWT (`admin`) | Riwayat laporan load test |
| `POST` | `/api/admin/volttest/run` | Bearer JWT (`admin`) | Jalankan skenario VoltTest |
| `POST` | `/api/admin/volttest/run-url` | Bearer JWT (`admin`) | Quick URL load test |

---

## VoltTest Load Testing (Admin-Only)

Fitur **load testing** terintegrasi langsung di Dashboard Admin menggunakan package [`volt-test/laravel-performance-testing`](https://github.com/nicepkg/volttest).

### Akses
- **Web Dashboard**: Tab **VoltTest Load Test** pada `/admin/dashboard` (session auth, role `admin`).
- **API**: `GET/POST /api/admin/volttest/*` (Bearer JWT, role `admin`).

### Fitur Dashboard
| Fitur | Keterangan |
| :--- | :--- |
| **Scenario Runner** | Jalankan skenario class-based (`app/VoltTests/*.php`) dengan konfigurasi VU, durasi, dan debug mode |
| **Generate from Routes** | Auto-generate skenario VoltTest dari route API yang terdaftar |
| **Quick URL Tester** | Load test ad-hoc ke URL tertentu dengan preset (Guest GET Sales, Kasir Search, Admin Summary) |
| **Report Viewer** | Lihat detail metrik (RPS, Latency P50/P95/P99, Success Rate, Status Codes, Errors), download JSON, dan hapus laporan |

### Skenario Bawaan
- `GuestPublicApiVoltTest` — Generate guest API key → GET sales catalog
- `KasirWorkflowVoltTest` — Login → search → statistics → logout
- `AdminTelemetryVoltTest` — Login → telemetry summary → logs → logout

### Engine
- **Native Go Engine**: Tersedia di Linux/WSL2 (memerlukan `ext-pcntl`)
- **Windows Fallback**: `curl_multi` concurrent engine dengan format laporan JSON identik

> ⚠️ **Catatan**: Jangan menjalankan VoltTest dari `php artisan serve` yang menarget dirinya sendiri (single-thread deadlock). Gunakan Laragon Apache VirtualHost atau instance `php artisan serve` terpisah.

---

## Pengujian

- Jalankan automated feature tests:
  ```powershell
  php artisan test
  ```
- Panduan lengkap sistem monitoring OpenTelemetry dan cara melakukan load testing dengan **VoltTest** tersedia di [VOLTEST_MONITORING_GUIDE.md](VOLTEST_MONITORING_GUIDE.md).
- Catatan seluruh perubahan project terdokumentasi di [logs.md](logs.md).
