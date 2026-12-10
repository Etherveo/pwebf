Sudah saya baca dan pahami task_001-init.md (/C:/Users/Public/Downloads/nmpng/laravel/PwebF/docs/codex/task/task_001-init.md). Saya juga sudah membaca dokumentasi yang diminta, konfigurasi, kontrak adapter, layanan pembayaran, webhook, model dan migrasi pembayaran, serta tes terkait. AGENTS.md dan CLAUDE.md telah saya pastikan identik melalui hash.

Tugas saya adalah menambahkan integrasi Midtrans Snap khusus sandbox dengan ketentuan berikut:

- Implementasi dikerjakan di branch baru feat/midtrans-gateway dari main, setelah memeriksa pembaruan remote.
- Menambahkan midtrans/midtrans-php, konfigurasi berbasis environment, dan MidtransPaymentAdapter yang mengikuti kontrak pembayaran yang tersedia.
- Menyimpan identitas transaksi Midtrans, Snap token, dan URL pembayaran pada data pembayaran.
- Memverifikasi signature notifikasi menggunakan rumus SHA512 yang ditetapkan dalam tugas, memvalidasi transaksi dan nominal, lalu meneruskan perubahan status melalui layanan pembayaran yang ada.
- Menambahkan tes Pest untuk registrasi adapter, pembuatan transaksi dengan mock, signature valid dan tidak valid, serta pemetaan status. Verifikasi akhirnya mencakup build, Pint, dan seluruh tes.
- Mempertahankan default PAYMENT_DRIVER=manual, modul QRIS Dinamis, tema Hallmark Sticker, brand, laporan, serta aturan checkout, stok, pickup, dan ekspedisi. Commit dan push menunggu instruksi setelah hasil ditinjau.

Ada beberapa temuan dari kode yang perlu diperhitungkan saat implementasi:

1. Kolom pendukung sudah tersedia: provider_payment_id, payment_url, snap_token, dan metadata_json sudah ada pada model dan migrasi payments. Kebutuhan dasar integrasi tampaknya bisa memakai skema saat ini.
2. Webhook sudah mendukung pemilihan adapter per provider: endpoint /api/v1/webhooks/payments/{provider} dapat menjadi jalur notifikasi Midtrans. Verifikasi HMAC milik provider lama harus tetap dipertahankan.
3. Fallback QRIS lokal perlu dibatasi berdasarkan provider: PaymentService dan QrisDynamicService dapat membangkitkan QRIS toko saat payload QR kosong. Pembayaran Midtrans sandbox harus mengambil instruksi dari gateway agar tidak menampilkan QRIS toko asli.

Saat ini repo masih di main, commit 401852b. Ada direktori docs/codex/ yang belum dilacak Git sejak awal pemeriksaan. Saya belum mengubah file, memasang dependensi, melakukan fetch/pull, membuat branch, menjalankan tes, atau membuat commit.

Saya berhenti pada titik yang diwajibkan Bagian 3 dokumen tugas, yaitu setelah membaca kode dan sebelum implementasi. Silakan isi Server Key dan Client Key Midtrans sandbox ke .env lokal sebagai MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY, lalu beri tahu setelah siap. Cukup konfirmasikan bahwa keduanya sudah terisi; nilai kuncinya tidak perlu dikirim ke chat