# Pembayaran Midtrans sandbox

Driver `midtrans` menggunakan SDK `midtrans/midtrans-php` dan halaman Snap yang dihosting Midtrans. Driver bawaan tetap `manual`; modul QRIS Dinamis tetap tersedia melalui driver `manual` dan `qris`.

Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` sandbox pada `.env` lokal. Pengaturan `MIDTRANS_IS_PRODUCTION=false`, `MIDTRANS_IS_SANITIZED=true`, dan `MIDTRANS_IS_3DS=true` tersedia di `config/midtrans.php`. Adapter menolak mode production. Nilai kunci tidak boleh dimasukkan ke repositori atau laporan.

Setelah pemilik toko memilih mengaktifkan sandbox, atur `PAYMENT_DRIVER=midtrans` secara lokal dan bersihkan cache konfigurasi jika digunakan. Pemilihan metode checkout tetap memakai katalog yang sama: QRIS, DANA, GoPay, VA BRI, VA BCA, dan VA BNI. Ketersediaan kanal pada Snap juga bergantung pada aktivasi kanal akun merchant sandbox.

Setiap percobaan pembayaran memakai ULID pembayaran sebagai `order_id` Midtrans, tersimpan pada `provider_payment_id`. `snap_token` dan `payment_url` disimpan pada kolom yang sudah ada. Batas waktu Snap mengikuti sisa batas waktu pesanan. Rute instruksi pembayaran memverifikasi kepemilikan dan mengarahkan pembeli ke URL Snap sandbox. Jalur tersebut tidak menggunakan QRIS toko asli.

Metode `qris` aplikasi dipetakan ke `other_qris` pada `enabled_payments` Snap, sesuai [referensi Other QRIS](https://docs.midtrans.com/reference/other-qris). Expiry memakai satuan menit dengan waktu mulai yang disesuaikan agar waktu akhir sama dengan tenggat pesanan; sisa waktu di bawah 20 detik ditolak sesuai batas minimum Snap pada [referensi Expiry Object](https://docs.midtrans.com/reference/json-objects#expiry-object).

Atur Payment Notification URL pada dashboard sandbox ke URL HTTPS publik aplikasi dengan path `/api/v1/webhooks/payments/midtrans`. Alamat localhost tidak dapat menerima notifikasi dari Midtrans; pengujian lokal memerlukan tunnel HTTPS yang diarahkan ke aplikasi. Tidak diperlukan endpoint baru atau perubahan pengecualian CSRF.

Notifikasi diverifikasi menggunakan `SHA512(order_id + status_code + gross_amount + ServerKey)` dan perbandingan waktu konstan. Secret kosong, signature tidak valid, identitas transaksi tidak cocok, nominal berbeda, dan status tidak dikenal ditolak. HMAC SHA256 untuk provider lama tetap berlaku.

Karena signature Midtrans tidak mencakup `transaction_status` dan `fraud_status`, adapter juga mengambil status dari API Midtrans menggunakan Server Key dan mencocokkannya sebelum memproses notifikasi. Kegagalan API tidak mengubah pembayaran; pengiriman ulang notifikasi dapat dicoba setelah layanan tersedia.

Pemetaan status:

| Midtrans | Pembayaran internal |
| --- | --- |
| `settlement` | `paid` |
| `capture` dengan `fraud_status=accept` | `paid` |
| `capture` selain accept, `pending` | `pending` |
| `deny` | `failed` |
| `cancel` | `cancelled` |
| `expire` | `expired` |

Perubahan pembayaran tetap melalui state machine. Kegagalan pembayaran mempertahankan pesanan menunggu agar dapat dibayar ulang; pembatalan dan kedaluwarsa memakai pelepasan stok yang sudah ada. Callback berulang tidak mengulang efek stok. Settlement yang tiba setelah tenggat mengikuti aturan aplikasi yang ada dan diproses sebagai kedaluwarsa.

Tes otomatis memakai hook HTTP stub SDK, tanpa menghubungi API pembayaran atau memakai kunci lokal. Jalankan `php artisan test`, `vendor/bin/pint --test`, dan `npm run build`. Pengujian interaktif Snap dan pengiriman notifikasi melalui URL publik dilakukan pemilik proyek dengan akun sandbox. Kartu tidak diaktifkan sebagai metode checkout dalam integrasi ini karena katalog metode yang diminta hanya QRIS, dompet elektronik, dan VA.
