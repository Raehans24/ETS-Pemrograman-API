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
