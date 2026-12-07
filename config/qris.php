<?php

// Konfigurasi terpusat modul QRIS Dinamis (berbasis algoritma verssache/qris-dinamis).
// Mengonversi payload EMVCo QRIS Statis toko menjadi QRIS Dinamis dengan Tag 54 (nominal pesanan)
// serta menghitung ulang checksum CRC16-CCITT (0xFFFF, polinomial 0x1021).
return [
    // Payload EMVCo QRIS Statis sumber (hasil dekode dari cloraamine-qris-sementara.jpg:
    // Merchant: Imayuno Sailox, NMID: ID1025420912582, Kota Gorontalo, CRC: 690B).
    'static_payload' => env(
        'QRIS_STATIC_PAYLOAD',
        '00020101021126570011ID.DANA.WWW011893600915396237304902099623730490303UMI51440014ID.CO.QRIS.WWW0215ID10254209125820303UMI5204899953033605802ID5914Imayuno Sailox6014Kota Gorontalo6105961226304690B'
    ),

    // Path publik poster QRIS statis cadangan.
    'static_image_path' => env('QRIS_STATIC_IMAGE', '/images/qris/cloraamine-qris-sementara.jpg'),

    // Opsi biaya layanan / convenience fee tambahan pada payload QRIS (Tag 55/56/57).
    // Secara bawaan dinonaktifkan agar nominal di QRIS persis sama dengan total_idr pesanan.
    'fee' => [
        'enabled' => (bool) env('QRIS_FEE_ENABLED', false),
        'type' => (string) env('QRIS_FEE_TYPE', 'fixed'), // 'fixed' | 'percentage'
        'value' => (float) env('QRIS_FEE_VALUE', 0),
    ],
];
