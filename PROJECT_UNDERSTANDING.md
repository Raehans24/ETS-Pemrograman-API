# Pemahaman Project: Supermarket API (Laravel)

Dokumen ini merangkum pemahaman terhadap struktur, arsitektur, alur autentikasi, endpoint, dan catatan teknis dari project **supermarket-api** sebelum pengerjaan tugas/fitur berikutnya.

---

## 1. Gambaran Umum & Tech Stack

- **Framework**: Laravel `^13.17` (`composer.json`)
- **PHP**: `^8.3`
- **Library Tambahan**:
  - `firebase/php-jwt` (`^7.2`) — digunakan untuk encode & decode JWT (`HS256`).
  - `laravel/sanctum` (`^4.0`) — terpasang di `composer.json` dan memiliki migrasi `personal_access_tokens`, namun belum digunakan pada routing API saat ini.
- **Database**: Default `.env.example` menggunakan `sqlite` (`database/database.sqlite`).

---

## 2. Struktur File Utama

- **Routing & Bootstrap**:
  - `bootstrap/app.php` — mendaftarkan routing (`web.php`, `api.php`, `console.php`, health `/up`), alias middleware (`api.key`, `jwt.auth`), serta memaksa response JSON untuk route `api/*`.
  - `routes/api.php` — mendefinisikan seluruh endpoint API di bawah prefix `sales` (`/api/sales/...`).
- **Controllers**:
  - `app/Http/Controllers/AuthController.php` — menghasilkan kredensial `api_key` dan `jwt_token`.
  - `app/Http/Controllers/SupermarketSaleController.php` — menangani pengambilan data, pencarian, statistik, dan penambahan transaksi.
- **Middleware**:
  - `app/Http/Middleware/ApiKeyMiddleware.php` — validasi header `X-API-KEY`.
  - `app/Http/Middleware/JwtMiddleware.php` — validasi header `Authorization: Bearer <token>`.
- **Model, Migration & Seeder**:
  - `app/Models/SupermarketSale.php` — model Eloquent untuk tabel `supermarket_sales`.
  - `database/migrations/2026_10_14_062224_create_supermarket_sales_table.php` — skema tabel `supermarket_sales`.
  - `database/seeders/SupermarketSaleSeeder.php` — mengimpor data dari `database/seeders/supermarket_data.csv` (±541.910 baris data) secara batch per 1.000 baris.

---

## 3. Skema Database (`supermarket_sales`)

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint` (PK) | Auto-increment |
| `invoice` | `string` (nullable) | Nomor faktur transaksi |
| `stock_code` | `string` (nullable) | Kode barang |
| `description` | `text` (nullable) | Deskripsi/nama produk |
| `quantity` | `integer` (nullable) | Jumlah barang |
| `invoice_date` | `dateTime` (nullable) | Tanggal & waktu transaksi |
| `price` | `decimal(10, 2)` (nullable) | Harga satuan |
| `customer_id` | `string` (nullable) | ID pelanggan |
| `country` | `string` (nullable) | Negara transaksi |
| `created_at` / `updated_at` | `timestamp` | Timestamps Laravel |

Semua kolom di atas (kecuali `id` dan timestamps) sudah masuk ke `$fillable` pada model `SupermarketSale`.

---

## 4. Mekanisme Autentikasi & Pembatasan Akses

1. **Pembatasan Port (`3111`)**:
   - `AuthController::generateCredentials()` dan method `search`, `statistics`, `store` di `SupermarketSaleController` mengecek `$request->getPort() != 3111`. Jika berbeda, API mengembalikan `403 Forbidden`.
   - Catatan: Endpoint `index` (`GET /api/sales`) saat ini tidak memanggil `checkPort()`.

2. **API Key (`api.key` → `ApiKeyMiddleware`)**:
   - Membaca header `X-API-KEY`.
   - Format yang diharapkan: `sk_live_<random_hex_48_char>_<checksum_8_char>`.
   - Validasi bersifat *stateless* (tanpa query database): checksum dihitung ulang menggunakan `hash_hmac('sha256', $randomBytes, $secretKey)` lalu dibandingkan dengan `hash_equals()`.

3. **JWT (`jwt.auth` → `JwtMiddleware`)**:
   - Membaca header `Authorization: Bearer <token>`.
   - Token di-decode dengan algoritma `HS256` menggunakan `JWT_SECRET`.
   - Masa berlaku token (`exp`) adalah **3600 detik (1 jam)** sejak diterbitkan.
   - Payload hasil decode di-merge ke request dengan key `jwt_payload`.

---

## 5. Daftar Endpoint API (`/api/sales`)

| Method | Endpoint | Middleware | Cek Port `3111` | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/sales/auth/token` | - | Ya | Generate `api_key` dan `jwt_token` |
| `GET` | `/api/sales` | `api.key` | Tidak | List data transaksi dengan pagination (15/halaman) |
| `POST` | `/api/sales/search` | `jwt.auth` | Ya | Pencarian dengan filter opsional (`description`, `country`, `min_price`, `max_price`) + pagination (15/halaman) |
| `POST` | `/api/sales/store` | `jwt.auth` | Ya | Tambah 1 data transaksi baru (validasi input, return HTTP `201`) |
| `POST` | `/api/sales/statistics` | `jwt.auth` | Ya | Ringkasan statistik (`total_transactions`, `average_price`, `total_quantity_sold`), bisa difilter per `country` |

---

## 6. Catatan Teknis Awal (Hal yang Terlihat di Kode)

1. **Typo pada response/payload di `AuthController.php`**:
   - Key JSON `'stastus' => 'success'` (baris 43) dan `'iss' => 'supermatket-api'` (baris 33).
2. **Pemanggilan `env('JWT_SECRET', ...)` langsung di Controller & Middleware**:
   - Jika suatu saat menjalankan `php artisan config:cache`, pemanggilan `env()` di luar folder `config/` akan mengembalikan `null` (sehingga memakai fallback default). Sebaiknya nanti dipindahkan ke file `config/` jika diperlukan.
3. **Pesan error di `JwtMiddleware.php`**:
   - Baris 38: `'Akses ditolak! Token JWT tidak valid atau kadalwarsa' . $e->getMessage()` (kurang spasi sebelum pesan exception dan typo "kadalwarsa").
4. **Cakupan CRUD & Pengujian**:
   - Saat ini belum ada endpoint detail (`show`), ubah (`update`), maupun hapus (`delete`), serta belum ada feature/unit test khusus untuk endpoint `sales` maupun autentikasi.
