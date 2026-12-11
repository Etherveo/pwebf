# Roadmap Transformasi Proyek Baru

Dokumen ini mencatat tahapan transformasi baseline clone `Etherveo/iraweb` menjadi Sistem Informasi Penjualan Cloraamine. **Status pada `main`: Fase 0–5 selesai; Fase 6, perapihan dokumentasi, sedang berjalan.** Tema aktif adalah Hallmark Sticker dan integrasi Midtrans Snap Sandbox sudah ada; [tema-sticker.md](tema-sticker.md) dan [midtrans-sandbox.md](midtrans-sandbox.md) mendokumentasikan implementasi saat ini.

---

## Ringkasan Tujuan Proyek dan Kebijakan Database

1. **Penyegaran UI:** Mengganti tampilan Light Neumorphism dengan tema Hallmark Sticker, memakai token dan font yang didokumentasikan di [tema-sticker.md](tema-sticker.md).
2. **Rebranding dari "Ira":** Mengganti identitas *Ira Stationery* / `iraweb` dengan merek Cloraamine yang dikelola terpusat.
3. **Hapus Role Developer & Seluruh Simulasi:** Menghapus guard `developer`, tabel `developers`, panel `/developer/*`, mesin generator simulasi (`app/Simulation/*`), skrip biodata Python, serta simulator pembayaran internal (`/pay/sim/*`, `SimulatorPaymentAdapter`, `InternalDispatcher`).
4. **Scope Sistem Informasi Penjualan + Payment Gateway:** Memusatkan aplikasi pada alur jual-beli inti dan menyediakan integrasi Midtrans Snap Sandbox melalui kontrak `PaymentAdapter`.
5. **Database Benar-Benar Baru:** Tidak mempertahankan data atau file database lama dari `iraweb`; skema baru dibangun bersih dari nol ([database-baru.md](database-baru.md)).

---

## Opsi Keputusan Awal (Catatan Historis Fase 0)

Tabel ini mencatat opsi yang dipertimbangkan saat perencanaan awal. Opsi tersebut bukan keputusan yang masih terbuka; status proyek saat ini diringkas di bagian atas dokumen dan implementasi aktif dirujuk dalam dokumentasi terkait.

| ID | Topik | Opsi yang Tersedia | Catatan Dampak Teknis |
| --- | --- | --- | --- |
| **DEC-01** | **Nama Merek Baru** | Nama final sedang didiskusikan (pengganti *Ira Stationery*). | Memengaruhi `APP_NAME`, file konfigurasi pengganti `config/ira.php`, prefix nomor pesanan (`OrderNumber`), prefix command Artisan, serta seluruh copy UI. |
| **DEC-02** | **Scope Analitik (`python/analytics/` + FR-01..FR-06)** | **Opsi A:** Hapus servis Python & analitik statistik lanjut (Mann-Kendall, Wilson, dll.), ganti dengan ringkasan penjualan/order sederhana berbasis SQL di dashboard Admin.<br>**Opsi B:** Pertahankan `python/analytics/` + `events` hanya untuk data transaksi nyata (tanpa filter `origin`). | Opsi A jauh lebih sesuai dengan tujuan *"scope yang lebih kecil"* dan menghilangkan kebutuhan menjalankan 2 server (`php artisan serve` + `python server.py`). |
| **DEC-03** | **Model Pemenuhan Pesanan** | **Opsi A:** Tetap *pickup* di toko (`pickup_at` / `picked_up_at`, seperti saat ini).<br>**Opsi B:** Pengiriman ke alamat (`addresses` sudah ada di kode, tambah status `dikirim` & opsi ongkir).<br>**Opsi C:** Sederhanakan tanpa jadwal pickup wajib. | Menentukan apakah form `pickup_date`/`pickup_time` di checkout tetap ada atau diganti pilihan pengiriman/alamat. |
| **DEC-04** | **Provider Payment Gateway Riil** | Midtrans (Snap / Core API), Xendit (Invoice / QRIS / VA), Tripay, atau Duitku. | Menentukan implementasi class `*PaymentAdapter` baru, format payload/signature di `WebhookController`, dan konfigurasi env/sandbox key. |
| **DEC-05** | **Mesin Database Proyek Baru** | **SQLite** (file baru `database/database.sqlite`, nol setup server) **vs** **MySQL / MariaDB** (mis. via XAMPP lokal). | Migrasi `iraweb` lama banyak memakai raw SQL khusus SQLite; di skema database baru disarankan memakai Laravel Schema Builder standar agar portabel. |
| **DEC-06** | **Remote Repository Git Baru** | URL repo baru di akun GitHub `Etherveo`. | Mengarahkan `git remote set-url origin <url-baru>` pada direktori kerja ini. |

---

## Tahapan Transformasi dan Status

Fase 0–5 sudah dilaksanakan. Daftar di bawah merangkum lingkup tiap fase sebagai rekam jejak, bukan daftar pekerjaan yang masih menunggu.

### Fase 0 — Penyelarasan Keputusan & Remote Git (Selesai)
- Tetapkan keputusan **DEC-01 s.d. DEC-06**.
- Arahkan remote git direktori ini ke repository baru di akun `Etherveo` (`git remote set-url origin ...`).
- Jalankan `composer install` dan `npm install` serta siapkan `.env` baru.

### Fase 1 — Database Baru & Migrasi Bersih (Selesai)
- Mengacu ke [database-baru.md](database-baru.md).
- Buat database lokal yang benar-benar baru (tanpa membawa file/data `iraweb`).
- Susun ulang `database/migrations/` agar bersih dari tabel `developers`, `simulation_runs`, `simulation_audit_logs`, serta bersih dari kolom `origin`, `simulation_run_id`, `is_simulated`, dan `CHECK (provider = 'simulator')`.
- Sesuaikan tabel `payments` (provider dinamis, `external_id` / `provider_payment_id`, `checkout_url` / `payment_payload`, dsb.) dan seed katalog awal sesuai domain merek baru.

### Fase 2 — Pembersihan Role Developer & Seluruh Simulasi (Selesai)
- Hapus guard `developer` di `config/auth.php` dan seluruh middleware/redirect `/developer`.
- Pindahkan `PeriodResolver` & `PeriodRange` ke `app/Support/` jika masih dipakai oleh fitur laporan/analitik (atau hapus jika memilih Opsi A pada DEC-02).
- Hapus `app/Simulation/`, `app/Http/Controllers/Developer/`, `app/Http/Controllers/Concerns/ExecutesSimulationPreview.php`, `app/Http/Controllers/Auth/DeveloperAuthController.php`, `app/Models/Developer.php`, `SimulationRun.php`, `SimulationAuditLog.php`, `python/biodata/`, `config/simulation.php`, `resources/views/developer/`, serta seluruh FormRequest dan test simulasi.
- Lepaskan union type `User|Developer` di `CatalogService` dan `StockService`.
- Hapus subsistem payment simulator (`SimulationPageController`, `SimulatorGatewayController`, `InternalDispatcher`, `SimulatorPaymentAdapter`, `SignatureVerifier` dummy, `TraceRecorder`, `PaymentTracePanel`, `_panel.blade.php`, `sim-show.blade.php`, `TextQrRenderer`).
- Sederhanakan form login `/masuk` menjadi 2 aktor saja (`Pembeli` | `Admin Toko`) atau pisahkan login admin bila diinginkan.

### Fase 3 — Rebranding & Penyederhanaan Domain (Selesai)
- Ganti `config/ira.php` menjadi nama konfigurasi netral (mis. `config/store.php` atau sesuai nama merek baru).
- Perbarui prefix `OrderNumber` (`IRA-` -> prefix merek baru), nama artisan commands (`ira:*` -> prefix baru), footer, title HTML, dan seluruh copy Blade menggunakan `config('app.name')`.
- Sesuaikan `CatalogSeeder` dengan produk nyata/contoh milik merek baru.
- Terapkan keputusan **DEC-02** (analitik sederhana vs Python) dan **DEC-03** (pickup vs pengiriman).

### Fase 4 — Pergantian Total UI ke Tema Sticker (Selesai)
- Terapkan token tema Sticker pada `resources/css/tokens.css` dan gaya komponen pada `resources/css/app.css`; ringkasan warna, font, dan bentuk ada di [tema-sticker.md](tema-sticker.md).
- Muat Bowlby One SC dan Sofia Sans dari layout aplikasi serta gunakan aksen hot pink dan lime sesuai token CSS.
- Terapkan tampilan pada storefront, autentikasi, halaman pembeli, dan panel Admin Toko.

### Fase 5 — Integrasi Midtrans Snap Sandbox (Selesai)
- Integrasikan `MidtransPaymentAdapter` melalui kontrak `PaymentAdapter` dan registry yang sudah ada; `manual` tetap menjadi driver default.
- Batasi integrasi Snap ke host Sandbox, verifikasi notifikasi, cocokkan status transaksi dari API, dan proses perubahan status melalui alur pembayaran aplikasi. Detail ada di [midtrans-sandbox.md](midtrans-sandbox.md).
- Tes otomatis menggunakan HTTP stub SDK; transaksi interaktif Snap dan notifikasi ke URL publik bukan cakupan tes otomatis.

### Fase 6 — Perapihan Dokumentasi (Sedang Berjalan)
- Selaraskan README, indeks dokumen, roadmap, dan penanda dokumen UI lama dengan implementasi di `main`.
- Dokumentasikan tema Sticker dari token dan layout aktual, serta sertakan panduan integrasi Midtrans Sandbox.
- Pertahankan dokumen berlabel arsip baseline `iraweb` sebagai catatan sejarah.
- Suite Pest yang dijalankan pada pembaruan ini lulus: 198 tes.
