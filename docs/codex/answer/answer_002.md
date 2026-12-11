Perbaikan callback Snap sudah selesai di branch feat/midtrans-gateway. Saya belum melakukan commit atau push.

Perubahan yang dibuat:

- MidtransPaymentAdapter.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/app/Payments/MidtransPaymentAdapter.php)
  - Menambahkan callbacks ke payload Snap::createTransaction.
  - finish diarahkan ke route('pembayaran.hasil', $payment).
  - unfinish diarahkan ke route('pesanan.bayar', $order).
  - error diarahkan ke route('pembayaran.show', $payment).

Dengan demikian, Snap tidak lagi memakai redirect default merchant seperti example.com. URL callback dibuat untuk payment dan order yang sedang dibuat.

- MidtransGatewayTest.php (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/tests/Feature/MidtransGatewayTest.php)
  - Memperluas tes checkout Snap yang sudah ada.
  - Memeriksa ketiga callback URL untuk seluruh enam metode pembayaran:
    - QRIS
    - DANA
    - GoPay
    - VA BRI
    - VA BCA
    - VA BNI
- midtrans-sandbox.md (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/docs/midtrans-sandbox.md)
  - Menambahkan dokumentasi tujuan callback Snap.

Verifikasi akhir:

- php artisan test --compact: 198 passed, 1.923 assertions, 0 failed
- vendor\bin\pint --test: lulus
- git diff --check: lulus
- Pemindaian dash pada dokumentasi: 0 temuan
- Tes regresi red/green:
  - Saat blok callback dilepas sementara, keenam dataset tes gagal karena key callbacks tidak tersedia.
  - Setelah blok callback dipulihkan, keenam dataset lulus dengan 102 assertions.

Working tree hanya berisi tiga berkas perubahan tersebut. UI, laporan, kunci, dan alur pembayaran lain tidak disentuh.