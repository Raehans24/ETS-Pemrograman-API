# AI Change Logs (`supermarket-api`)

File ini mencatat seluruh perubahan yang dilakukan oleh AI pada repository **supermarket-api**.

---

## [2026-11-28] Implementasi Rate Limit, RBAC, Enkripsi Database, Activity Log, & Web View

### 1. Dokumentasi & Konfigurasi
- **Created** `PROJECT_UNDERSTANDING.md` — Ringkasan pemahaman awal arsitektur, database, autentikasi, dan endpoint API.
- **Created** `config/jwt.php` — Konfigurasi terpusat untuk `secret`, `ttl` (`3600`), `api_key_rate_limit` (`60`), dan `allowed_port` (`3111`).

### 2. Database (Migrations & Seeders)
- **Created** `database/migrations/2026_11_28_000001_create_roles_table.php` — Tabel `roles` (`guest`, `kasir`, `admin`).
- **Created** `database/migrations/2026_11_28_000002_add_role_and_status_to_users_table.php` — Penambahan kolom `role_id` dan `is_active` pada tabel `users`.
- **Created** `database/migrations/2026_11_28_000003_create_activity_logs_table.php` — Tabel `activity_logs` untuk mencatat aktivitas role `kasir` dan `admin` (tanpa `guest`).
- **Created** `database/migrations/2026_11_28_000004_alter_supermarket_sales_for_encryption.php` — Mengubah kolom `invoice` dan `customer_id` menjadi `text` agar menampung ciphertext enkripsi.
- **Created** `database/seeders/RoleSeeder.php` — Seeder untuk role `guest`, `kasir`, dan `admin`.
- **Created** `database/seeders/UserSeeder.php` — Seeder akun awal `admin@supermarket.test` dan `kasir@supermarket.test`.

### 3. Model, Enkripsi, & Console Command
- **Created** `app/Casts/SafeEncrypted.php` — Custom Eloquent cast menggunakan `Crypt::encryptString` / `Crypt::decryptString` dengan fallback aman untuk data eksisting yang belum terenkripsi.
- **Created** `app/Models/Role.php` — Model `Role` beserta konstanta `GUEST`, `KASIR`, `ADMIN`.
- **Created** `app/Models/ActivityLog.php` — Model `ActivityLog` dengan enkripsi otomatis pada kolom `details` (`encrypted:array`).
- **Modified** `app/Models/User.php` — Penambahan `role_id`, `is_active`, relasi `role()` dan `activityLogs()`, serta helper `roleName()` dan `hasRole()`.
- **Modified** `app/Models/SupermarketSale.php` — Penerapan `SafeEncrypted` pada `invoice` dan `customer_id`, serta cast `invoice_date`, `quantity`, dan `price`.
- **Created** `app/Console/Commands/EncryptExistingSales.php` — Artisan command `php artisan sales:encrypt-existing` untuk mengenkripsi data plain text yang sudah ada di `supermarket_sales`.

### 4. Middleware, Rate Limit, & Audit Logger
- **Created** `app/Services/AuditLogger.php` — Service pencatatan `activity_logs` khusus untuk role `kasir` dan `admin` (melewati `guest`).
- **Created** `app/Http/Middleware/PortRestrictionMiddleware.php` (`port.3111`) — Pembatasan seluruh endpoint API agar hanya dapat diakses melalui port `3111`.
- **Created** `app/Http/Middleware/RoleMiddleware.php` (`role`) — Validasi hak akses berdasarkan role (`guest`, `kasir`, `admin`).
- **Created** `app/Http/Middleware/ActivityLogMiddleware.php` (`activity.log`) — Middleware pencatatan aktivitas otomatis untuk request `kasir` dan `admin`.
- **Modified** `app/Http/Middleware/ApiKeyMiddleware.php` — Membaca secret dari `config('jwt.secret')`, menyisipkan role `guest` dan `api_key_hash` ke request.
- **Modified** `app/Http/Middleware/JwtMiddleware.php` — Membaca secret dari `config('jwt.secret')`, memvalidasi user aktif di database, menyisipkan user dan role ke request, serta memperbaiki pesan error.
- **Modified** `app/Providers/AppServiceProvider.php` — Mendaftarkan `RateLimiter::for('api-key-get')` berbasis hash `X-API-KEY` dengan respons JSON `429`.
- **Modified** `bootstrap/app.php` — Mendaftarkan alias middleware `port.3111`, `api.key`, `jwt.auth`, `role`, dan `activity.log`.

### 5. Controllers & Routing API
- **Modified** `app/Http/Controllers/AuthController.php` — Menggunakan HTTP Basic Auth khusus role `kasir` dan `admin` untuk generate `api_key` & `jwt_token`, mencatat ke `activity_logs`, serta memperbaiki typo key `'stastus'`.
- **Modified** `app/Http/Controllers/SupermarketSaleController.php` — Menghapus duplikasi `checkPort()` (digantikan middleware `port.3111`) dan menambahkan method `show`, `update`, serta `destroy`.
- **Created** `app/Http/Controllers/AdminUserController.php` — Endpoint khusus `admin` untuk melihat daftar user, membuat akun `kasir` baru (menolak pembuatan role `admin` via API), mengubah status aktif kasir, dan melihat `activity_logs`.
- **Modified** `routes/api.php` — Penataan ulang route `/api/sales/*` dan `/api/admin/*` dengan middleware `port.3111`, `throttle:api-key-get`, `role`, dan `activity.log`.

### 6. Web Views (Blade + Tailwind CSS)
- **Created** `app/Http/Controllers/WebDashboardController.php` — Controller untuk portal guest, login/logout session, dashboard kasir, dan dashboard admin.
- **Modified** `routes/web.php` — Routing halaman web (`/`), `/login`, `/logout`, `/kasir/*`, dan `/admin/*`.
- **Created** `resources/views/layouts/app.blade.php` — Layout utama dengan navigasi berbasis role dan dukungan Vite / Tailwind CDN fallback.
- **Created** `resources/views/portal.blade.php` — Halaman Portal Guest (read-only katalog publik & info API).
- **Created** `resources/views/auth/login.blade.php` — Halaman login Kasir & Admin.
- **Created** `resources/views/kasir/dashboard.blade.php` — Dashboard Kasir (generate kredensial, filter, statistik, input transaksi).
- **Created** `resources/views/admin/dashboard.blade.php` — Dashboard Admin (CRUD transaksi, manajemen user kasir, viewer `activity_logs`).

### 7. Pengujian
- **Created** `tests/Feature/SupermarketApiTest.php` — Feature test untuk pembatasan port `3111`, Basic Auth + logging, rate limit per API Key, RBAC (`guest`, `kasir`, `admin`), enkripsi kolom sensitif, dan akses web view.


---

## [2026-11-28] Tabel Stateful `api_credentials`, Endpoint Admin Logs/Credentials, & Rombak Web View

### 1. Database & Model Stateful Credentials
- **Created** `database/migrations/2026_11_28_000005_create_api_credentials_table.php` — Tabel `api_credentials` berelasi ke `users.id`, menyimpan `type` (`api_key`/`jwt`), `token_hash`, `token_preview`, `is_active`, `expires_at`, `rate_limit_max`, `rate_limit_hits`, `rate_limit_reset_at`, `last_used_at`, dan `revoked_at`.
- **Created** `app/Models/ApiCredential.php` — Model `ApiCredential` beserta relasi `user()` dan helper `isExpired()` / `isValid()`.
- **Modified** `app/Models/User.php` — Penambahan relasi `apiCredentials()`.
- **Modified** `config/jwt.php` — Penambahan `api_key_ttl` (`86400` detik / 24 jam).

### 2. Service, Middleware, & Endpoint Admin
- **Created** `app/Services/CredentialService.php` — Service terpusat untuk menerbitkan dan menyimpan `api_key` dan `jwt` ke tabel `api_credentials`.
- **Modified** `app/Http/Controllers/AuthController.php` — Menggunakan `CredentialService::issueForUser()`.
- **Modified** `app/Http/Middleware/ApiKeyMiddleware.php` — Validasi status aktif & `expires_at` serta penghitungan *rate limit* atomik langsung dari tabel `api_credentials`.
- **Modified** `app/Http/Middleware/JwtMiddleware.php` — Validasi `token_hash`, status aktif, `revoked_at`, dan `expires_at` pada tabel `api_credentials`.
- **Modified** `app/Http/Controllers/AdminUserController.php` — Mengubah pagination `logs()` menjadi **10 data per halaman** dan menambahkan `credentials()` serta `revokeCredential()`.
- **Modified** `routes/api.php` — Menambahkan `GET /api/admin/credentials` dan `PATCH /api/admin/credentials/{id}/revoke`, serta menghapus `throttle:api-key-get` karena rate limit sudah ditangani `ApiKeyMiddleware`.

### 3. Komponen UI & Rombak Tampilan Web
- **Created** `resources/views/components/ui/button.blade.php`, `card.blade.php`, `badge.blade.php`, `stat-card.blade.php`, `input.blade.php`, `alert.blade.php` — Komponen Blade reusable agar markup view lebih ringkas dan mudah dibaca.
- **Modified** `app/Http/Controllers/WebDashboardController.php` & `routes/web.php` — Menggunakan `simplePaginate(10)` pada `supermarket_sales` dan cache 60 detik untuk statistik global agar loading cepat, serta menambahkan `revokeCredentialWeb()`.
- **Modified** `resources/views/layouts/app.blade.php`, `portal.blade.php`, `auth/login.blade.php`, `kasir/dashboard.blade.php`, `admin/dashboard.blade.php` — Desain ulang interaktif dengan tab persisten, copy-to-clipboard + toast, modal edit transaksi, dan tampilan daftar kredensial aktif.

### 4. Pengujian
- **Modified** `tests/Feature/SupermarketApiTest.php` — Menambahkan pengujian penyimpanan `api_credentials`, expiry API Key/JWT, dan revoke kredensial oleh Admin.


---

## [2026-11-28] Refactoring View, Guest Self-Service API Key, Expiry 1 Jam, & Test Restriction/Load Time

### 1. Guest Self-Service API Key & Expiry 1 Jam
- **Created** `database/migrations/2026_11_28_000006_make_api_credentials_user_id_nullable.php` — Mengubah `api_credentials.user_id` menjadi `nullable` agar API Key Guest dapat disimpan.
- **Modified** `config/jwt.php` — Menyamakan `api_key_ttl` menjadi `3600` detik (1 jam), sejajar dengan `ttl` JWT Token.
- **Modified** `app/Services/CredentialService.php` & `app/Services/AuditLogger.php` — Menambahkan `issueGuestApiKey()` dan `logGuestKeyGeneration()` sehingga API Key Guest tercatat di `api_credentials` dan `activity_logs`.
- **Modified** `app/Http/Controllers/AuthController.php` & `routes/api.php` — Menambahkan endpoint `POST /api/sales/auth/guest-key` (dengan throttle `10,1`).

### 2. Refactoring Controller, Model, & Tampilan Web
- **Modified** `app/Models/SupermarketSale.php` — Menambahkan `scopeFilter()` dan `validationRules()` untuk menghilangkan duplikasi query/validasi.
- **Modified** `app/Http/Middleware/RoleMiddleware.php`, `routes/web.php`, & `app/Http/Controllers/WebDashboardController.php` — Memindahkan cek role ke route middleware (`role:kasir,admin` dan `role:admin`) serta menambahkan `generateGuestApiKeyWeb()`.
- **Created** `resources/views/components/ui/table.blade.php`, `credentials-banner.blade.php`, `tabs.blade.php` — Komponen UI tambahan.
- **Created** `resources/views/admin/partials/sales-tab.blade.php`, `users-tab.blade.php`, `credentials-tab.blade.php`, `logs-tab.blade.php`, `edit-modal.blade.php` — Memecah `admin/dashboard.blade.php` menjadi partial ringkas.
- **Modified** `resources/views/portal.blade.php`, `kasir/dashboard.blade.php`, `admin/dashboard.blade.php`, `components/ui/input.blade.php` — Penyederhanaan markup & tombol Generate Guest API Key di Portal.
- **Deleted** `resources/views/welcome.blade.php` — Menghapus view bawaan Laravel yang tidak terpakai.

### 3. Pengujian Restriction & Load Time
- **Modified** `tests/Feature/SupermarketApiTest.php` — Menambahkan test Guest generate API Key, expiry 1 jam API Key & JWT, reset rate limit setelah 1 menit, pembatasan lintas auth, dan test waktu loading halaman web (`< 500ms`).


---

## [2026-11-28] Auto-Nonaktifkan (`is_active = 0`) Kredensial Expired
- **Modified** `app/Models/ApiCredential.php` — Menambahkan helper `markAsInactive()`.
- **Modified** `app/Http/Middleware/ApiKeyMiddleware.php` & `app/Http/Middleware/JwtMiddleware.php` — Otomatis mengubah `is_active` menjadi `0` di tabel `api_credentials` saat API Key atau JWT terdeteksi kadaluarsa (`ExpiredException` / `isExpired()`).
- **Created** `app/Console/Commands/ExpireApiCredentials.php` & **Modified** `routes/console.php` — Artisan command `credentials:expire` dan jadwal `everyMinute()` untuk menonaktifkan kredensial kadaluarsa secara berkala.
- **Modified** `tests/Feature/SupermarketApiTest.php` — Memastikan `is_active` menjadi `false` (`0`) setelah API Key & JWT kadaluarsa digunakan.


---

## [2026-11-28] Sistem Monitoring API OpenTelemetry (4 Golden Signals), Update README, & Panduan VolTest

### 1. Konfigurasi, Migrasi, & Model Telemetri
- **Created** `config/opentelemetry.php` — Konfigurasi `enabled`, `service_name`, `otlp_endpoint`, `export_otlp`, dan `store_db`.
- **Created** `database/migrations/2026_11_28_000007_create_telemetry_logs_table.php` — Tabel `telemetry_logs` untuk menyimpan trace, latency, status, error, memory, jumlah query DB, dan concurrency.
- **Created** `app/Models/TelemetryLog.php` — Model `TelemetryLog`.

### 2. Instrumentasi OpenTelemetry & Endpoint Admin
- **Created** `app/Services/TelemetryService.php` — Mengukur **Latency**, **Traffic**, **Errors**, dan **Saturation** (in-flight concurrency, peak memory, DB query count/time) serta mendukung ekspor OTLP dan agregasi summary (Avg, P95, P99, RPS, Error Rate).
- **Created** `app/Http/Middleware/OpenTelemetryMiddleware.php` (`otel`) — Middleware terluar untuk `/api/*` yang menyematkan header `X-Trace-Id` pada setiap response.
- **Modified** `bootstrap/app.php` & `routes/api.php` — Mendaftarkan alias `otel` dan menerapkannya pada seluruh grup route API, serta menambahkan endpoint `GET /api/admin/telemetry/summary`, `GET /api/admin/telemetry/traces`, dan `DELETE /api/admin/telemetry/clear`.
- **Created** `app/Http/Controllers/TelemetryController.php` — Controller API monitoring untuk Admin.

### 3. Dashboard Monitoring & Dokumentasi
- **Modified** `app/Http/Controllers/WebDashboardController.php`, `routes/web.php`, & `resources/views/admin/dashboard.blade.php` — Menambahkan tab **Monitoring (4 Golden Signals)** dan aksi reset telemetri.
- **Created** `resources/views/admin/partials/monitoring-tab.blade.php` — Tampilan kartu 4 Golden Signals dan tabel trace terbaru.
- **Modified** `README.md` — Diperbarui dengan dokumentasi lengkap project Supermarket API.
- **Created** `VOLTEST_MONITORING_GUIDE.md` — Panduan load testing dengan VolTest dan penjelasan sistem monitoring API.
- **Created** `tests/Feature/TelemetryMonitoringTest.php` — Pengujian 4 Golden Signals, header `X-Trace-Id`, dan otorisasi endpoint telemetri admin.


---

## [2026-11-28] Perbaikan Bentrok Nama Route Web vs API
- **Modified** `routes/api.php` — Membungkus seluruh route API dengan `Route::name('api.')` agar tidak menimpa nama route Web (`admin.telemetry.clear`, `admin.users.store`, `admin.credentials.revoke`).
- **Modified** `tests/Feature/TelemetryMonitoringTest.php` — Menambahkan `test_web_admin_routes_do_not_collide_with_api_jwt_routes` untuk memastikan seluruh aksi web Admin berjalan dengan Session Auth.

## 2026-11-28 — Pemisahan Auth API Key vs Bearer JWT, Endpoint Login/Logout, OTel Activity Log, & View Modal Kasir
- **Modified** `app/Services/CredentialService.php` — Mengganti `issueForUser()` menjadi `issueJwtForUser()` sehingga Kasir & Admin hanya mendapatkan **Bearer JWT Token** (tanpa API Key). API Key kini eksklusif untuk Guest (`issueGuestApiKey()`).
- **Modified** `app/Http/Middleware/JwtMiddleware.php` — Menyimpan `jwt_user` dan `jwt_credential` pada `$request->attributes` untuk kebutuhan `logout`.
- **Modified** `app/Http/Controllers/AuthController.php` & `routes/api.php` — Mengganti `POST /api/sales/auth/token` menjadi `POST /api/sales/auth/login` (`api.auth.login`), serta menambahkan `POST /api/sales/auth/logout` (`api.auth.logout`) dengan RBAC (kasir hanya dapat mencabut token miliknya sendiri; admin dapat mencabut token siapa saja via `credential_id` atau `user_id`).
- **Created** `database/migrations/2026_11_28_000008_add_telemetry_fields_to_activity_logs_table.php` — Menambahkan kolom `trace_id`, `span_id`, `status_code`, dan `latency_ms` pada tabel `activity_logs`.
- **Modified** `app/Models/ActivityLog.php`, `app/Http/Middleware/OpenTelemetryMiddleware.php`, `app/Services/AuditLogger.php`, `app/Http/Middleware/ActivityLogMiddleware.php` — Mengintegrasikan `activity_logs` dengan konteks OpenTelemetry (menyimpan `trace_id`, `span_id`, `status_code`, `latency_ms`, dan event `audit.log` pada OTel Span).
- **Modified** `app/Http/Controllers/WebDashboardController.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/kasir/dashboard.blade.php` — Menyesuaikan generate kredensial web kasir/admin menjadi JWT Bearer Token saja.
- **Created** `resources/views/kasir/partials/view-modal.blade.php` & **Modified** `resources/views/kasir/dashboard.blade.php` — Menambahkan tombol **Lihat** dan pop-up modal detail transaksi (read-only) pada Dashboard Kasir.
- **Modified** `resources/views/admin/partials/logs-tab.blade.php` — Menampilkan kolom `Trace ID`, `Status`, dan `Latency` pada tab Activity Logs Admin.
- **Modified** `README.md`, `VOLTEST_MONITORING_GUIDE.md`, `tests/Feature/SupermarketApiTest.php`, `tests/Feature/TelemetryMonitoringTest.php` — Memperbarui dokumentasi dan test suite untuk endpoint `/auth/login`, `/auth/logout`, JWT-only bagi kasir/admin, serta `trace_id` pada `activity_logs`.
- **Modified** `resources/views/admin/partials/sales-tab.blade.php`, `resources/views/kasir/dashboard.blade.php`, `resources/views/admin/partials/edit-modal.blade.php`, `resources/views/kasir/partials/view-modal.blade.php` — Memperbaiki *quoting* JSON pada tombol Edit/Lihat menggunakan atribut `data-sale` + `JSON.parse(this.dataset.sale)` agar karakter tanda kutip tunggal pada deskripsi produk tidak memecah modal, serta menambah klik *backdrop* untuk menutup modal.
- **Modified** `routes/web.php` — Menambahkan middleware `otel` pada seluruh route web (kecuali `admin.telemetry.clear` agar reset telemetri tetap mengosongkan `telemetry_logs`) sehingga traffic web & `activity_logs` web juga tercatat di OpenTelemetry.

## 2026-11-28 — Integrasi VoltTest (Admin-Only) & Dashboard Load Testing
- **Installed** `volt-test/laravel-performance-testing` (v1.3.3) & `volt-test/php-sdk` (v1.2.2) dengan `--ignore-platform-req=ext-pcntl`, serta publish `config/volttest.php` (`base_url` diset ke `http://127.0.0.1:3111`).
- **Created** `app/VoltTests/GuestPublicApiVoltTest.php`, `app/VoltTests/KasirWorkflowVoltTest.php`, `app/VoltTests/AdminTelemetryVoltTest.php` — 3 skenario `VoltTestCase` siap pakai untuk seluruh alur auth & endpoint API.
- **Created** `app/Services/VoltTestRunnerService.php` & `app/Http/Controllers/AdminVoltTestController.php` — Mengelola eksekusi VoltTest (Native Go Engine di Linux/WSL2 dan `curl_multi` Fallback Engine di Windows dengan output JSON identik di `storage/volttest/reports/`), generate skenario dari routes, serta download/hapus laporan.
- **Modified** `routes/web.php`, `routes/api.php`, `app/Http/Controllers/WebDashboardController.php`, `resources/views/admin/dashboard.blade.php`, dan **Created** `resources/views/admin/partials/volttest-tab.blade.php` + `resources/views/admin/partials/volttest-report-modal.blade.php` — Menambahkan tab **VoltTest Load Test** khusus Admin (Scenario Runner, Generator dari Routes, Quick URL Tester dengan preset, dan Report Viewer modal).
- **Created** `tests/Feature/VoltTestAdminTest.php` & **Modified** `VOLTEST_MONITORING_GUIDE.md`.


## 2026-11-28 — Penghapusan Pembatasan Port (`port.3111`)
- **Deleted** `app/Http/Middleware/PortRestrictionMiddleware.php` — Menghapus pembatasan port `3111` agar API dapat langsung diakses melalui Laragon VirtualHost (`http://supermarket-api.test`) maupun port default tanpa deadlock saat menjalankan VoltTest dari Dashboard Admin.
- **Modified** `bootstrap/app.php`, `routes/api.php`, `config/jwt.php` — Menghapus alias `port.3111`, middleware pada grup route API, dan key konfigurasi `allowed_port`.
- **Modified** `config/volttest.php`, `app/Services/VoltTestRunnerService.php`, `resources/views/admin/partials/volttest-tab.blade.php` — Mengarahkan default Base URL & preset VoltTest ke `url('/')` / `APP_URL`.
- **Modified** `resources/views/layouts/app.blade.php`, `resources/views/portal.blade.php`, `tests/Feature/SupermarketApiTest.php`, `README.md` — Menghapus label/test port `3111`.


## 2026-11-28 — Optimasi Performa Database Query & Latency API
- **Created** `database/migrations/2026_11_28_000009_add_performance_indexes.php` — Menambahkan index pada `supermarket_sales` (`country`, `price`, `stock_code`, `(country, price)`), `activity_logs` (`action`), dan `telemetry_logs` (`(created_at, is_error)`).
- **Modified** `app/Http/Controllers/SupermarketSaleController.php` & `app/Http/Controllers/AdminUserController.php` — Mengganti `paginate()` menjadi `simplePaginate()` untuk menghilangkan `COUNT(*)` penuh; menggabungkan 3 query `statistics()` menjadi 1 query `selectRaw` dengan cache 30 detik (auto-invalidate saat `store`/`update`/`destroy`).
- **Modified** `app/Http/Middleware/ApiKeyMiddleware.php` & `app/Http/Middleware/JwtMiddleware.php` — Mengurangi write I/O dengan men-throttle pembaruan `last_used_at` maksimal 1 menit sekali.
- **Modified** `app/Http/Middleware/OpenTelemetryMiddleware.php` — Memindahkan pencatatan `TelemetryLog` ke method `terminate()` (Terminable Middleware).
- **Modified** `.env` (`CACHE_STORE=file`) & `VOLTEST_MONITORING_GUIDE.md` — Menghilangkan overhead query cache database di setiap request dan menambahkan panduan benchmarking.


## 2026-12-01 — Global Error Handler & Pencatatan Error ke OpenTelemetry
- **Created** `database/migrations/2026_11_28_000010_add_error_message_to_telemetry_logs_table.php` — Menambahkan kolom `error_message` pada tabel `telemetry_logs`.
- **Created** `app/Exceptions/ApiExceptionHandler.php` — Error handler terpusat untuk seluruh exception (`401`, `403`, `404` route/model, `405`, `422`, `429`, `500`, `QueryException`, dan `HttpExceptionInterface`) dengan format JSON seragam (`status`, `status_code`, `error_type`, `message`, `trace_id`).
- **Modified** `bootstrap/app.php`, `routes/api.php`, `routes/web.php` — Memasang `OpenTelemetryMiddleware` sebagai global middleware agar error `404`/`405` di luar route terdaftar juga tercatat, serta mendaftarkan `ApiExceptionHandler`.
- **Modified** `app/Models/TelemetryLog.php`, `app/Services/TelemetryService.php`, `app/Http/Middleware/OpenTelemetryMiddleware.php` — Menyimpan `error_type` dan `error_message` ke `telemetry_logs` dan OTel Span.
- **Modified** `resources/views/admin/partials/monitoring-tab.blade.php` & `tests/Feature/TelemetryMonitoringTest.php` — Menampilkan pesan error di tabel Monitoring dan menambahkan pengujian `404`, `405`, dan `422`.