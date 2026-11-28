# Panduan Monitoring API (OpenTelemetry) & Load Testing dengan VolTest

Dokumen ini menjelaskan arsitektur singkat sistem monitoring API pada **supermarket-api** serta langkah-langkah pengujian beban (_load testing_) menggunakan **VolTest**.

---

## 1. Penjelasan Singkat Sistem Monitoring API

Sistem monitoring ini dibangun mengikuti standar **OpenTelemetry** dan berfokus pada **Four Golden Signals**:

1. **Latency**:
    - Waktu yang dibutuhkan API untuk memproses setiap request, diukur dengan presisi `hrtime(true)` dalam satuan milidetik (`ms`).
    - Metrik yang dihitung: **Average**, **P95**, **P99**, dan **Max Latency**.
2. **Traffic**:
    - Volume request yang masuk ke API, diukur sebagai **Total Requests** dan **RPS (Requests Per Second)** beserta rincian endpoint terpadat.
3. **Errors**:
    - Jumlah dan persentase request yang gagal (`status_code >= 400` untuk `4xx` / `5xx`, atau exception).
    - Dicatat beserta `error_type` serta di-record ke OTel Span (`StatusCode::STATUS_ERROR`).
4. **Saturation**:
    - Seberapa penuh sumber daya server saat melayani beban:
        - **Concurrency**: Jumlah request yang diproses secara bersamaan (_in-flight requests_).
        - **Memory**: Pemakaian memori puncak PHP per request (`MB`).
        - **Database Pressure**: Jumlah query SQL dan total waktu eksekusi DB per request (`db_queries`, `db_time_ms`).

### Cara Kerja di Project Ini

- Middleware `OpenTelemetryMiddleware` (`otel`) membungkus seluruh endpoint `/api/*`.
- Setiap response API menyertakan header **`X-Trace-Id`** sebagai identitas unik trace.
- Data telemetri disimpan di tabel `telemetry_logs` (agar langsung bisa dianalisis di Dashboard Admin tanpa wajib menyalakan server Collector eksternal).
- Jika ingin mengirim trace ke **OpenTelemetry Collector / Jaeger**, install paket SDK dan aktifkan di `.env`:
    ```env
    OTEL_ENABLED=true
    OTEL_EXPORT_OTLP=true
    OTEL_EXPORTER_OTLP_ENDPOINT=http://127.0.0.1:4318
    ```

---

## 2. Persiapan Sebelum Load Test di VolTest

1. **Jalankan Migrasi & Server di Port `3111`**:
    ```powershell
    php artisan migrate
    php artisan serve --port=3111
    ```
2. **Siapkan Kredensial**:
    - Untuk uji endpoint `GET` (`guest`), generate **API Key** melalui Portal (`http://127.0.0.1:3111`) atau `POST http://127.0.0.1:3111/api/sales/auth/guest-key`. _(API Key khusus untuk Guest saja.)_
    - Untuk uji endpoint `POST` (`kasir` / `admin`), login menggunakan Basic Auth `kasir@supermarket.test` / `password123` di `POST http://127.0.0.1:3111/api/sales/auth/login` untuk mendapatkan **Bearer JWT Token** (tanpa API Key).
    - Untuk mencabut Bearer Token via Postman, gunakan `POST http://127.0.0.1:3111/api/sales/auth/logout` dengan header `Authorization: Bearer <token>` (kasir hanya bisa mencabut tokennya sendiri; admin bisa menyertakan body `{"credential_id": ...}` atau `{"user_id": ...}` untuk mencabut token user lain).
3. **Sesuaikan Rate Limit (Opsional saat Stress Test)**:
    - Default rate limit per API Key adalah `60` request/menit. Jika ingin menguji beban ratusan request tanpa terkena `429 Too Many Requests`, naikkan sementara di `.env`:
        ```env
        API_KEY_RATE_LIMIT=10000
        ```
    - _(Sebaliknya, biarkan `60` jika memang ingin menguji sinyal **Errors** `429` saat rate limit tercapai.)_
4. **Reset Data Telemetri Lama (Opsional)**:
    - Buka Dashboard Admin → Tab **Monitoring (4 Golden Signals)** → klik **Reset Telemetri**, atau panggil `DELETE /api/admin/telemetry/clear`.

---

## 3. Skenario Pengujian di VolTest

Konfigurasikan target pengujian di **VolTest** dengan salah satu skenario berikut:

### Skenario A: Uji Traffic & Latency Endpoint Publik (`GET /api/sales`)

- **Method**: `GET`
- **URL**: `http://127.0.0.1:3111/api/sales`
- **Headers**:
    - `Accept: application/json`
    - `X-API-KEY: <api_key_kamu>`
- **Rekomendasi Beban VolTest**: misalnya 20–50 virtual users / concurrent requests selama 30 detik.

### Skenario B: Uji Saturation Database (`POST /api/sales/search`)

- **Method**: `POST`
- **URL**: `http://127.0.0.1:3111/api/sales/search`
- **Headers**:
    - `Accept: application/json`
    - `Content-Type: application/json`
    - `Authorization: Bearer <jwt_token_kasir>`
- **Body (JSON)**:
    ```json
    {
        "description": "WHITE",
        "country": "United Kingdom"
    }
    ```

### Skenario C: Uji Error Rate (Simulasi Request Invalid / Unauthorized)

- Jalankan request ke `http://127.0.0.1:3111/api/sales` tanpa header `X-API-KEY` atau dengan API Key invalid untuk memverifikasi sinyal **Errors** (`4xx`) naik dan tercatat di trace.

---

## 3B. Menjalankan VoltTest Langsung dari Dashboard Admin (Admin-Only)

Package resmi `volt-test/laravel-performance-testing` telah terintegrasi di project ini dan **hanya dapat diakses oleh role `admin`**:

1. Login sebagai **Admin** di `/login`, lalu buka tab **VoltTest Load Test** di `/admin/dashboard`.
2. **Scenario Runner (`app/VoltTests/`)**:
    - Tersedia 3 skenario siap pakai:
        - `GuestPublicApiVoltTest` (Generate Guest Key → `GET /api/sales`)
        - `KasirWorkflowVoltTest` (Login Basic Auth → `search` → `statistics` → `logout`)
        - `AdminTelemetryVoltTest` (Login Admin → `telemetry/summary` → `admin/logs` → `logout`)
    - Anda juga bisa membuat skenario baru otomatis dari route API menggunakan form **Generate Class** (`php artisan volttest:make ... --routes --filter="api/*"`).
3. **Quick URL Load Test (`--url`)**:
    - Uji endpoint tunggal beserta method, headers JSON, body JSON, expected status code, virtual users, dan durasi (tersedia tombol Preset cepat).
4. **Riwayat Laporan JSON (`storage/volttest/reports/*.json`)**:
    - Semua hasil load test tersimpan sebagai JSON dan bisa dilihat detailnya (RPS, Success Rate, Min/Avg/Median/P95/P99/Max Latency, Status Codes, Errors) atau diunduh langsung.
    - _Catatan Windows_: Karena package resmi `volt-test` mensyaratkan ekstensi `ext-pcntl` (khusus Linux/WSL2), pada lingkungan Windows (Laragon) dashboard otomatis menggunakan **Windows Fallback Engine (`curl_multi`)** dengan format laporan JSON yang identik. Di Linux/WSL2, engine Go bawaan VoltTest aktif otomatis.

---

## 4. Cara Membaca Hasil Monitoring

Setelah pengujian di VolTest selesai:

1. **Melalui Web Dashboard Admin**:
    - Login sebagai Admin (`admin@supermarket.test`) di `/login`.
    - Buka tab **Monitoring (4 Golden Signals)** untuk melihat kartu ringkasan **Latency (Avg/P95/Max)**, **Traffic (Total/RPS)**, **Errors (%)**, **Saturation (Peak Memory, Max Concurrency, Avg DB Queries)**, serta daftar **Trace ID** terbaru.
2. **Melalui API Endpoint Admin**:
    - `GET http://127.0.0.1:3111/api/admin/telemetry/summary?minutes=15` _(dengan Bearer JWT Admin)_
    - `GET http://127.0.0.1:3111/api/admin/telemetry/traces?is_error=1` _(filter khusus request yang error)_

---

## 5. Tips Benchmarking Optimal di Lokal (Laragon)

Agar hasil uji beban VoltTest mencerminkan performa optimal aplikasi (bukan overhead debug atau single-thread server):

1. Jalankan target melalui **Laragon Apache** (`http://supermarket-api.test`), bukan `php artisan serve` (single-threaded).
2. Pastikan `CACHE_STORE=file` di `.env` agar `Cache::increment/decrement` pada OpenTelemetry tidak menambah beban write ke MySQL.
3. Saat melakukan benchmark, set `APP_DEBUG=false` di `.env` dan jalankan cache konfigurasi/route:
    ```powershell
    php artisan optimize
    ```
    Setelah selesai benchmarking dan ingin kembali ke mode development:
    ```powershell
    php artisan optimize:clear
    ```
    _(Kembalikan `APP_DEBUG=true` bila diperlukan.)_

---

## 5. Tips Benchmarking Optimal di Lokal (Laragon)

Agar hasil uji beban VoltTest mencerminkan performa optimal aplikasi (bukan overhead debug atau single-thread server):

1. Jalankan target melalui **Laragon Apache** (`http://supermarket-api.test`), bukan `php artisan serve` (single-threaded).
2. Pastikan `CACHE_STORE=file` di `.env` agar `Cache::increment/decrement` pada OpenTelemetry tidak menambah beban write ke MySQL.
3. Saat melakukan benchmark, set `APP_DEBUG=false` di `.env` dan jalankan cache konfigurasi/route:
    ```powershell
    php artisan optimize
    ```
    Setelah selesai benchmarking dan ingin kembali ke mode development:
    ```powershell
    php artisan optimize:clear
    ```
    _(Kembalikan `APP_DEBUG=true` bila diperlukan.)_
