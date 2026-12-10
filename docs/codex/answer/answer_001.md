Integrasi Midtrans Snap sandbox sudah selesai di branch feat/midtrans-gateway dan siap direview. Semua pemeriksaan wajib lulus. Belum ada commit atau push.

Adapter memakai SDK midtrans/midtrans-php 2.6.2 dan menyimpan order_id Midtrans, Snap token, serta URL pembayaran pada kolom yang sudah tersedia. Tidak diperlukan migrasi database. Rute instruksi pembayaran memeriksa kepemilikan pesanan, lalu mengarahkan pembeli ke halaman Snap sandbox tanpa mengubah template, CSS, font, atau layout Sticker.

Webhook menggunakan endpoint yang sudah ada:

POST /api/v1/webhooks/payments/midtrans

Verifikasi mencakup SHA512 dengan perbandingan waktu konstan, identitas transaksi, provider, nominal pembayaran, dan status dari API Midtrans. Pemeriksaan API ditambahkan karena signature Midtrans tidak mencakup transaction_status maupun fraud_status. Status pembayaran diproses melalui layanan yang sudah ada, termasuk penanganan callback ganda dan settlement yang datang setelah tenggat.

Metode yang dipetakan adalah QRIS, DANA, GoPay, dan VA BRI/BCA/BNI. QRIS memakai identifier Snap other_qris, sesuai referensi resmi Midtrans (https://docs.midtrans.com/reference/other-qris). Mode production ditolak oleh adapter.

Hasil verifikasi terakhir:

| Pemeriksaan | Hasil |
|---|---|
| npm.cmd run build | Lulus |
| vendor\bin\pint --test | Lulus seluruh repo |
| php artisan test --compact | 192 passed, 1.886 assertions, 0 failed |
| composer validate --no-check-publish --no-interaction | Valid |
| git diff --check | Lulus |

Jumlah tes terdiri dari 168 tes lama dan 24 tes Midtrans baru. Tes baru mencakup enam metode pembayaran, penyimpanan transaksi Snap, akses pemilik, signature salah/hilang, nominal berbeda, pemetaan status, fraud challenge, pemalsuan status, kegagalan API, callback berulang, kedaluwarsa, penolakan production, dan rollback checkout.

Berkas integrasi yang dibuat atau diubah:

| Berkas | Perubahan |
|---|---|
| composer.json (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/composer.json) | Menambahkan SDK dengan constraint ~2.6.2. |
| composer.lock (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/composer.lock) | Mengunci SDK versi 2.6.2 tanpa memperbarui dependensi lain. |
| config/midtrans.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/config/midtrans.php) | Konfigurasi kunci dan flag melalui environment. |
| .env.example (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/.env.example) | Menambahkan nama variabel Midtrans dengan nilai kunci kosong. |
| MidtransPaymentAdapter.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Payments/MidtransPaymentAdapter.php) | Implementasi Snap, status, pembatalan, dan verifikasi notifikasi sandbox. |
| ProviderRegistry.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Payments/ProviderRegistry.php) | Mendaftarkan driver dan provider midtrans. |
| ManualPaymentAdapter.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Payments/ManualPaymentAdapter.php) | Membatasi callback manual/QRIS agar tidak memproses pembayaran Midtrans. HMAC tetap dipertahankan. |
| PaymentCallbackHandler.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Services/PaymentCallbackHandler.php) | Meneruskan status pembatalan gateway ke state machine. |
| PaymentService.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Services/PaymentService.php) | Menyediakan instruksi Midtrans tanpa fallback QRIS toko. |
| QrisDynamicService.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Services/QrisDynamicService.php) | Membatasi metadata QRIS lokal pada provider manual/QRIS. |
| PaymentInstructionController.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Http/Controllers/Shop/PaymentInstructionController.php) | Redirect ke URL Snap sandbox setelah pemeriksaan pemilik dan URL. |
| MidtransGatewayTest.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/tests/Feature/MidtransGatewayTest.php) | Suite regresi integrasi Midtrans. |
| MidtransHttpStub.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/tests/Support/MidtransHttpStub.php) | Stub HTTP melalui hook SDK untuk tes tanpa transaksi nyata. |
| midtrans-sandbox.md (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/docs/midtrans-sandbox.md) | Dokumentasi konfigurasi, endpoint notifikasi, pemetaan status, dan pengujian manual. |

Agar Pint seluruh repo lulus, saya juga memperbaiki format yang sudah bermasalah pada lima berkas berikut. Perubahannya hanya baris kosong, tanda kurung konstruktor, spasi, dan impor, tanpa perubahan perilaku:

- HomeController.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Http/Controllers/Shop/HomeController.php)
- CartService.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Services/CartService.php)
- CheckoutService.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Services/CheckoutService.php)
- bootstrap/app.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/bootstrap/app.php)
- UserFactory.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/database/factories/UserFactory.php)

Default konfigurasi tetap manual. Modul QRIS Dinamis tetap tersedia. Berkas tampilan Sticker, brand, dan laporan tidak diubah. .env lokal tidak diubah dan nilai kunci tidak ditampilkan.

Batas verifikasi: tes otomatis memakai stub HTTP SDK dan SQLite dalam memori. Pembayaran interaktif Snap, aktivasi kanal akun merchant, serta pengiriman webhook melalui URL HTTPS publik belum diuji langsung. Panduannya tersedia pada dokumentasi sandbox di atas. Build juga mengeluarkan peringatan paket opsional fontaine, tetapi selesai sukses.

Composer melaporkan 48 advisori pada tujuh dependensi lama; Midtrans tidak tercantum dalam temuan audit tersebut. Saya mempertahankan versi dependensi lain sesuai ruang lingkup tugas.

Seluruh perubahan masih lokal dan belum di-stage. HEAD tetap 401852b1f0ab68a49168fbc2899125f9677af844, sehingga belum ada hash commit baru. Direktori docs/codex/ yang sejak awal belum dilacak Git tetap dipertahankan.