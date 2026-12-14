# Cloraamine — Sistem Informasi Penjualan

Aplikasi Sistem Informasi Penjualan berbasis Laravel untuk **Pembeli** dan **Admin Toko**, hasil transformasi dari baseline `iraweb`. Aplikasi mencakup katalog, stok, checkout, pemenuhan pesanan, dan panel operasional Admin Toko dengan tema **Hallmark Sticker**. Integrasi pembayaran Midtrans Snap **Sandbox** sudah tersedia dan tercakup dalam tes otomatis; `PAYMENT_DRIVER=manual` tetap menjadi konfigurasi default. Fase 5 (integrasi payment gateway) selesai, dan Fase 6 (perapihan dokumentasi) sedang berjalan. Verifikasi Pest pada pembaruan ini lulus dengan **198 tes**.

---

## Prasyarat

- **PHP** `^8.3` (ekstensi standar Laravel + `pdo_mysql` atau `pdo_sqlite`)
- **Composer**
- **Node.js** & **npm**
- **MySQL / MariaDB** (default konfigurasi di `.env.example` memakai MySQL dengan database `pwebf`) — atau SQLite jika ingin setup lokal tanpa server database

---

## Langkah Setup & Menjalankan Aplikasi

### 1. Clone Repository
```bash
git clone <url-repository>
cd PwebF
```

### 2. Instalasi Dependensi
```bash
composer install
npm install
```

### 3. Konfigurasi Environment (`.env`)
Salin `.env.example` menjadi `.env`, lalu buat `APP_KEY`:
```bash
cp .env.example .env
php artisan key:generate
```
*(Di Windows CMD gunakan `copy .env.example .env`.)*

Sesuaikan pengaturan database di `.env` (pastikan database `pwebf` sudah dibuat terlebih dahulu jika memakai MySQL/MariaDB):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pwebf
DB_USERNAME=root
DB_PASSWORD=
```

Konfigurasi toko dan pembayaran yang relevan di `.env`:
```env
APP_NAME=Cloraamine
STORE_ORDER_PREFIX=CL
STORE_WHATSAPP=6281341406649
REPORTING_TIMEZONE=Asia/Makassar
PAYMENT_EXPIRY_MINUTES=30
PAYMENT_DRIVER=manual
PAYMENT_WEBHOOK_SECRET=
```
> Untuk mengisi `PAYMENT_WEBHOOK_SECRET`, Anda bisa menghasilkan string acak dengan:
> `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`

### 4. Verifikasi Konfigurasi Inti
Pastikan koneksi database, `APP_KEY`, timezone (`UTC` untuk storage & `Asia/Makassar` untuk pelaporan), dan `PAYMENT_DRIVER` sudah valid:
```bash
php artisan store:check-config
```

### 5. Migrasi Database & Seed Data Awal
Jalankan migrasi skema database dan seeder:
```bash
php artisan migrate
php artisan db:seed
```
`php artisan db:seed` menjalankan `DatabaseSeeder` yang mengisi:
- 1 akun contoh pembeli (`test@example.com`, password default factory `password`)
- `CatalogSeeder`: kategori (`Photocard`, `Album`, `Merchandise`, `Stiker Custom`, `Pin Button Custom`), daftar produk contoh, dan catatan stok awal (`StockMovement`).

Jika hanya ingin mengisi data katalog tanpa akun `Test User`:
```bash
php artisan db:seed --class=CatalogSeeder
```

### 6. Seed / Provisioning Akun Admin Toko
Aplikasi ini **tidak** menyediakan halaman registrasi publik untuk admin, dan `DatabaseSeeder` tidak membuat akun admin secara otomatis. Buat akun `admin_toko` melalui perintah Artisan berikut:
```bash
php artisan store:provision-account admin_toko admin@cloraamine.test "Admin Toko"
```
- Kata sandi (minimal 8 karakter) akan diminta secara interaktif di terminal.
- Jika ingin langsung menyertakan password via flag:
  ```bash
  php artisan store:provision-account admin_toko admin@cloraamine.test "Admin Toko" --password="password-aman-minimal-8-karakter"
  ```
- Jika akun admin dengan email tersebut sudah ada dan Anda ingin memperbarui kata sandinya, tambahkan `--force`:
  ```bash
  php artisan store:provision-account admin_toko admin@cloraamine.test "Admin Toko" --force
  ```

### 7. Build Aset Frontend
Untuk kompilasi aset CSS/JS sekali jalan (misalnya sebelum menjalankan `php artisan serve` saja):
```bash
npm run build
```

### 8. Menjalankan Aplikasi

**Cara cepat (disarankan untuk development):**  
Menjalankan server Laravel, queue listener, dan Vite dev server secara bersamaan:
```bash
composer run dev
```

**Atau jalankan secara terpisah:**
```bash
php artisan serve
npm run dev
php artisan queue:listen --tries=1
```

**Opsional — Scheduler kedaluwarsa pesanan:**  
Untuk memproses pembatalan otomatis pesanan `menunggu_pembayaran` yang melewati batas waktu (`store:expire-overdue-orders` setiap menit sesuai `routes/console.php`), jalankan di terminal terpisah:
```bash
php artisan schedule:work
```

---

## Akses Aplikasi

Setelah server berjalan (default `http://localhost:8000`):
- **Storefront / Katalog:** `http://localhost:8000`
- **Registrasi Pembeli:** `http://localhost:8000/daftar`
- **Login Pembeli:** `http://localhost:8000/masuk`
- **Login Admin Toko:** `http://localhost:8000/admin/masuk` (gunakan akun yang dibuat pada langkah `store:provision-account`)

---

## Menjalankan Pengujian

```bash
composer test
```
atau:
```bash
php artisan test
```

---

## Peta Dokumentasi

- [docs/README.md](docs/README.md) — Indeks dokumentasi aktif dan arsip referensi baseline `iraweb`.
- [docs/database-baru.md](docs/database-baru.md) — Rancangan skema database baru.
- [docs/tema-sticker.md](docs/tema-sticker.md) — Ringkasan tema Sticker berdasarkan token dan layout yang digunakan aplikasi.
- [docs/roadmap-transformasi.md](docs/roadmap-transformasi.md) — Roadmap transformasi dari baseline `iraweb`.
- [docs/midtrans-sandbox.md](docs/midtrans-sandbox.md) — Konfigurasi dan perilaku integrasi Midtrans Snap Sandbox.
- [AGENTS.md](AGENTS.md) & [CLAUDE.md](CLAUDE.md) — Pedoman kerja agen AI (keduanya cermin identik).
