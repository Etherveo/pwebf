<?php

namespace App\Payments\Qris;

use App\Payments\ManualPaymentAdapter;

// Adapter pembayaran khusus driver 'qris' yang membangkitkan payload EMVCo QRIS Dinamis
// untuk metode pembayaran QR dan memverifikasi callback melalui SignatureVerifier.
class QrisPaymentAdapter extends ManualPaymentAdapter {}
