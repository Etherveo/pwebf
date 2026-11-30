<?php

namespace App\Payments\Qris;

use InvalidArgumentException;

// Konverter QRIS Statis (Tag 01 = 11) menjadi QRIS Dinamis (Tag 01 = 12)
// dengan penyisipan Tag 54 (Transaction Amount), opsi fee (Tag 55/56/57),
// dan perhitungan ulang checksum CRC16-CCITT (Tag 63).
// Porting dari verssache/qris-dinamis (src/core/converter.ts).
final class QrisDynamicConverter
{
    private const MANAGED_TAGS = ['54', '55', '56', '57', '63'];

    public function __construct(
        private readonly QrisParser $parser = new QrisParser,
    ) {}

    /**
     * @param  array{type: 'fixed'|'percentage', value: int|float}|null  $fee
     */
    public function convert(string $qrisString, int $amountIdr, ?array $fee = null): string
    {
        if ($amountIdr <= 0) {
            throw new InvalidArgumentException('Nominal QRIS dinamis harus lebih besar dari 0.');
        }

        $validation = $this->parser->validate($qrisString);
        if (! $validation['valid']) {
            throw new InvalidArgumentException('Payload QRIS sumber tidak valid: '.implode(' ', $validation['errors']));
        }

        $elements = $this->parser->parseTlv(trim($qrisString));
        $result = [];
        $amountInserted = false;

        foreach ($elements as $el) {
            if (in_array($el->tag, self::MANAGED_TAGS, true)) {
                continue;
            }

            if ($el->tag === '01') {
                $result[] = self::makeTlv('01', '12', 'Point of Initiation Method');

                continue;
            }

            if ($el->tag === '58' && ! $amountInserted) {
                $result[] = self::makeTlv('54', (string) $amountIdr, 'Transaction Amount');

                if ($fee !== null && isset($fee['type'], $fee['value']) && (float) $fee['value'] > 0) {
                    if ($fee['type'] === 'fixed') {
                        $result[] = self::makeTlv('55', '02', 'Tip or Convenience Indicator');
                        $result[] = self::makeTlv('56', (string) (int) round((float) $fee['value']), 'Value of Convenience Fee (Fixed)');
                    } elseif ($fee['type'] === 'percentage') {
                        $result[] = self::makeTlv('55', '03', 'Tip or Convenience Indicator');
                        $result[] = self::makeTlv('57', rtrim(rtrim(number_format((float) $fee['value'], 2, '.', ''), '0'), '.'), 'Value of Convenience Fee (%)');
                    }
                }

                $amountInserted = true;
            }

            $result[] = $el;
        }

        if (! $amountInserted) {
            $result[] = self::makeTlv('54', (string) $amountIdr, 'Transaction Amount');
        }

        $withoutCrc = self::buildTlvString($result);
        $crcInput = $withoutCrc.'6304';
        $crc = QrisCrc16::calculate($crcInput);

        return $crcInput.$crc;
    }

    /**
     * @param  list<QrisTlvNode>  $elements
     */
    public static function buildTlvString(array $elements): string
    {
        $parts = [];
        foreach ($elements as $el) {
            $value = $el->children !== null ? self::buildTlvString($el->children) : $el->value;
            $length = str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT);
            $parts[] = $el->tag.$length.$value;
        }

        return implode('', $parts);
    }

    private static function makeTlv(string $tag, string $value, string $name = ''): QrisTlvNode
    {
        return new QrisTlvNode(
            tag: $tag,
            name: $name !== '' ? $name : QrisParser::tagName($tag),
            length: strlen($value),
            value: $value,
        );
    }
}
