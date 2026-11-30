<?php

namespace App\Payments\Qris;

// Perhitungan checksum CRC16-CCITT untuk standar EMVCo / QRIS.
// Porting dari verssache/qris-dinamis (src/core/crc16.ts): Polinomial 0x1021, Init 0xFFFF.
final class QrisCrc16
{
    public static function calculate(string $payload): string
    {
        $crc = 0xFFFF;
        $length = strlen($payload);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= (ord($payload[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc & 0xFFFF), 4, '0', STR_PAD_LEFT));
    }

    public static function verify(string $qrisString): bool
    {
        $trimmed = trim($qrisString);
        if (strlen($trimmed) < 20) {
            return false;
        }

        $dataWithoutCrc = substr($trimmed, 0, -4);
        $declaredCrc = strtoupper(substr($trimmed, -4));

        return hash_equals(self::calculate($dataWithoutCrc), $declaredCrc);
    }
}
