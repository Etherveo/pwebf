Kamu adalah developer Laravel untuk proyek ini. Kamu 0 info soal proyek ini, jadi JANGAN langsung ngoding — baca dulu, baru kerjain langkah demi langkah, dan lapor tiap langkah selesai.

=== 0. PROYEK (baca ini dulu) ===
- Repo: https://github.com/Etherveo/pwebf, branch main (commit terakhir 401852b, 7 Des 2026). Clone/pull dulu, lalu buat branch BARU dari main: feat/midtrans-gateway. JANGAN kerja di main, JANGAN merge ke main.
- Ini e-commerce "Cloraamine" (nama default SEMENTARA, terpusat di config/store.php + .env, jangan ganti nama brand). Transformasi dari baseline iraweb (Ira Stationery). Lokasi lokal: C:\Users\Public\Downloads\nmpng\laravel\PwebF. Setup lokal: Laragon, PHP 8.3+, Laravel 13, MySQL 8.0.30 database `pwebf` (127.0.0.1:3306, root, password kosong), Vite 8 + Tailwind v4, Pest.
- 2 aktor saja: Pembeli + Admin Toko. TIDAK ADA role developer, TIDAK ADA simulasi, TIDAK ADA Python (sudah dihapus).
- UI sudah FINAL tema Hallmark "Sticker" (font Bowlby One SC + Sofia Sans, aksen hot pink + lime, die-cut) — JANGAN ubah UI, warna, font, atau layout apa pun. Laporan juga JANGAN disentuh (dikerjain orang lain dari 0).
- BACA DULU file ini sebelum ngoding: docs/README.md, docs/roadmap-transformasi.md, docs/database-baru.md, docs/DESIGN.md, AGENTS.md, CLAUDE.md, .env.example, config/store.php, config/payment.php, config/qris.php.

=== 1. ARSITEKTUR PEMBAYARAN SAAT INI (pelajari dulu, jangan tebak) ===
- config/payment.php: 'driver' dari env PAYMENT_DRIVER (default 'manual'), 'webhook_secret' dari PAYMENT_WEBHOOK_SECRET, 'poll_seconds' 3. Metode aktif: qris (qr), dana (qr), gopay (qr), va_bri (va, bank 01), va_bca (va, 02), va_bni (va, 03).
- app/Payments/: PaymentAdapter (kontrak), PaymentInstruction, PaymentStatus, QrPayload, QrRenderer, CallbackResult, SignatureVerifier (verifikasi HMAC-SHA256, fail-closed — JANGAN dihapus/dilemahkan), ManualPaymentAdapter, Qris/ (QrisPaymentAdapter, QrisDynamicService, QrisParser, QrisDynamicConverter, QrisCrc16), ProviderRegistry.
- ProviderRegistry: DRIVERS dan PROVIDERS saat ini hanya 'manual' dan 'qris'. Driver tidak dikenal = fail-fast (LogicException saat boot). Pelajari cara ManualPaymentAdapter + QrisPaymentAdapter mengimplementasikan PaymentAdapter, cara PaymentService + PaymentStateMachine + PaymentCallbackHandler + WebhookController bekerja, dan route webhook yang sudah ada — Midtrans harus mengikuti pola yang SAMA.
- QRIS Dinamis (commit e97b767) itu solusi SEMENTARA (QRIS statis Imayuno Sailox NMID ID1025420912582, diubah jadi dinamis Tag 54 + CRC16). JANGAN hapus modul QRIS Dinamis. Midtrans adalah gateway riil yang ditambahkan di sampingnya, bukan penggantinya — sampai saya bilang sebaliknya, keduanya hidup berdampingan.

=== 2. TUGAS: FASE 5 — INTEGRASI MIDTRANS (SANDBOX SAJA) ===
- Gateway: Midtrans, mode SANDBOX (bukan production). Metode yang diaktifkan lewat Snap: QRIS, VA (BRI/BCA/BNI), DANA, GoPay.
- Install midtrans/midtrans-php via Composer. Buat config/midtrans.php yang baca env: MIDTRANS_SERVER_KEY, MIDTRANS_CLIENT_KEY, MIDTRANS_IS_PRODUCTION=false, MIDTRANS_IS_SANITIZED=true, MIDTRANS_IS_3DS=true. JANGAN hardcode key apa pun di kode/config.
- Buat MidtransPaymentAdapter yang mengimplementasikan PaymentAdapter: buat transaksi Snap (Snap token / redirect URL), simpan order_id + snap token di Payment, dan tangani notifikasi webhook Midtrans (POST /midtrans/notification atau route webhook yang sudah ada — pakai pola yang sudah ada kalau memungkinkan).
- Verifikasi webhook WAJIB: signature_key = SHA512(order_id + status_code + gross_amount + ServerKey). Tolak notifikasi dengan signature salah (fail-closed, jangan ubah status pesanan).
- Pemetaan status Midtrans ke status internal (cek PaymentStatus + PaymentStateMachine dulu, ikuti yang sudah ada): capture/settlement = dibayar, pending = menunggu, deny/cancel/expire = gagal/batal. JANGAN ubah alur checkout, skema database (kalau butuh kolom baru, WAJIB lewat migration Laravel, JANGAN edit manual via phpMyAdmin), atau logika stok/pickup/ekspedisi.
- Daftarkan 'midtrans' di ProviderRegistry (DRIVERS + PROVIDERS). PAYMENT_DRIVER tetap 'manual' sebagai default sampai saya perintahkan ganti — jangan ubah default diam-diam.
- Tambah tes Pest baru (tests/Feature/MidtransGatewayTest.php atau nama setara): adapter terdaftar, Snap token dibuat (mock HTTP Midtrans), webhook signature benar diterima + signature salah ditolak, pemetaan status benar. Semua 168 tes lama harus tetap lolos.

=== 3. KUNCI SANDBOX (PENTING) ===
- Kamu TIDAK PUNYA kunci Midtrans. JANGAN karang/tulis key palsu. Setelah baca kode, BERHENTI dan minta ke saya: Server Key + Client Key sandbox Midtrans. Saya akan taruh di .env lokal (MIDTRANS_SERVER_KEY, MIDTRANS_CLIENT_KEY) — kamu baca dari env, JANGAN pernah tulis nilai key itu ke file, ke chat, ke commit, atau ke .env.example. JANGAN commit .env, database.sqlite, vendor/, node_modules/, atau file upload di storage/.

=== 4. VERIFIKASI (wajib, laporkan hasilnya) ===
- npm run build, vendor\bin\pint --test, php artisan test (168 tes lama + tes baru, semua harus passed, 0 failed).
- Laporkan: file yang diubah/dibuat (satu per satu), commit hash, dan hasil tiap verifikasi. JANGAN commit/push dulu sebelum saya bilang — laporkan dulu, saya review, baru commit/push ke origin/feat/midtrans-gateway (bukan main, tanpa force push).
- Tes manual (saya yang lakukan): checkout pakai Midtrans Snap sandbox, bayar pakai kartu tes / QRIS sandbox Midtrans (BUKAN QRIS Imayuno Sailox yang asli) — jadi di sini tidak ada uang beneran yang bergerak.