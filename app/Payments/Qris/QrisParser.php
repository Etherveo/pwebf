<?php

namespace App\Payments\Qris;

// Parser dan validator struktur TLV EMVCo QRIS.
// Porting dari verssache/qris-dinamis (src/core/parser.ts & src/core/validator.ts).
final class QrisParser
{
    /** @var array<string, string> */
    public const TAG_NAMES = [
        '00' => 'Payload Format Indicator',
        '01' => 'Point of Initiation Method',
        '02' => 'Visa',
        '03' => 'Mastercard',
        '04' => 'Mastercard',
        '15' => 'Visa',
        '52' => 'Merchant Category Code',
        '53' => 'Transaction Currency',
        '54' => 'Transaction Amount',
        '55' => 'Tip or Convenience Indicator',
        '56' => 'Value of Convenience Fee (Fixed)',
        '57' => 'Value of Convenience Fee (%)',
        '58' => 'Country Code',
        '59' => 'Merchant Name',
        '60' => 'Merchant City',
        '61' => 'Postal Code',
        '62' => 'Additional Data Field',
        '63' => 'CRC',
    ];

    /**
     * @return list<QrisTlvNode>
     */
    public function parseTlv(string $data): array
    {
        $elements = [];
        $pos = 0;
        $totalLength = strlen($data);

        while ($pos < $totalLength) {
            if ($pos + 4 > $totalLength) {
                break;
            }

            $tag = substr($data, $pos, 2);
            $lenStr = substr($data, $pos + 2, 2);

            if (! ctype_digit($lenStr)) {
                break;
            }

            $length = (int) $lenStr;
            if ($pos + 4 + $length > $totalLength) {
                break;
            }

            $value = substr($data, $pos + 4, $length);
            $name = self::tagName($tag);
            $children = self::isNestedTag($tag) ? $this->parseTlv($value) : null;

            $elements[] = new QrisTlvNode(
                tag: $tag,
                name: $name,
                length: $length,
                value: $value,
                children: $children,
            );

            $pos += 4 + $length;
        }

        return $elements;
    }

    public function parse(string $qrisString): QrisParsedData
    {
        $trimmed = trim($qrisString);
        $raw = $this->parseTlv($trimmed);

        $find = static function (array $nodes, string $tag): ?QrisTlvNode {
            foreach ($nodes as $node) {
                if ($node->tag === $tag) {
                    return $node;
                }
            }

            return null;
        };

        $methodValue = $find($raw, '01')?->value;
        $method = $methodValue === '12' ? 'dynamic' : 'static';

        $tipIndicatorVal = $find($raw, '55')?->value;
        $tipIndicator = match ($tipIndicatorVal) {
            '01' => 'prompt',
            '02' => 'fixed',
            '03' => 'percentage',
            default => null,
        };

        $merchantAccounts = [];
        $nmid = null;
        $acquirerDomain = null;

        foreach ($raw as $el) {
            if (! ctype_digit($el->tag)) {
                continue;
            }
            $tagNum = (int) $el->tag;
            if ($tagNum >= 26 && $tagNum <= 51 && $el->children !== null) {
                $gui = $find($el->children, '00')?->value ?? '';
                $merchantId = $find($el->children, '01')?->value ?? $find($el->children, '02')?->value;
                $criteria = $find($el->children, '03')?->value;

                if ($tagNum === 51 || str_contains(strtoupper($gui), 'QRIS')) {
                    $nmid = $find($el->children, '02')?->value ?? $merchantId ?? $nmid;
                } elseif ($acquirerDomain === null && $gui !== '') {
                    $acquirerDomain = $gui;
                }

                $merchantAccounts[] = [
                    'tag' => $el->tag,
                    'globally_unique_id' => $gui,
                    'merchant_id' => $merchantId,
                    'merchant_criteria' => $criteria,
                ];
            }
        }

        if ($nmid === null && $merchantAccounts !== []) {
            $nmid = $merchantAccounts[0]['merchant_id'] ?? null;
        }

        $amountRaw = $find($raw, '54')?->value;
        $amountIdr = ($amountRaw !== null && is_numeric($amountRaw)) ? (int) round((float) $amountRaw) : null;

        return new QrisParsedData(
            version: $find($raw, '00')?->value ?? '',
            method: $method,
            merchantAccounts: $merchantAccounts,
            nmid: $nmid,
            acquirerDomain: $acquirerDomain,
            merchantCategoryCode: $find($raw, '52')?->value ?? '',
            currency: $find($raw, '53')?->value ?? '',
            amountIdr: $amountIdr,
            tipIndicator: $tipIndicator,
            tipFixed: $find($raw, '56')?->value,
            tipPercentage: $find($raw, '57')?->value,
            countryCode: $find($raw, '58')?->value ?? '',
            merchantName: $find($raw, '59')?->value ?? '',
            merchantCity: $find($raw, '60')?->value ?? '',
            postalCode: $find($raw, '61')?->value ?? '',
            crc: $find($raw, '63')?->value ?? '',
            raw: $raw,
        );
    }

    /**
     * @return array{valid: bool, errors: list<string>}
     */
    public function validate(string $qrisString): array
    {
        $trimmed = trim($qrisString);
        if ($trimmed === '') {
            return ['valid' => false, 'errors' => ['String QRIS kosong.']];
        }

        $errors = [];

        if (! str_starts_with($trimmed, '000201')) {
            $errors[] = 'QRIS harus diawali Payload Format Indicator "000201".';
        }

        if (strlen($trimmed) < 20) {
            $errors[] = 'String QRIS terlalu pendek.';

            return ['valid' => false, 'errors' => $errors];
        }

        $dataWithoutCrc = substr($trimmed, 0, -4);
        $declaredCrc = strtoupper(substr($trimmed, -4));
        $calculatedCrc = QrisCrc16::calculate($dataWithoutCrc);

        if (! hash_equals($calculatedCrc, $declaredCrc)) {
            $errors[] = "Checksum CRC16 tidak cocok: seharusnya {$calculatedCrc}, tertulis {$declaredCrc}.";
        }

        $elements = $this->parseTlv($trimmed);
        if ($elements === []) {
            $errors[] = 'Gagal mengurai struktur TLV QRIS.';

            return ['valid' => false, 'errors' => $errors];
        }

        $tags = [];
        foreach ($elements as $el) {
            $tags[$el->tag] = $el;
        }

        $requiredTags = [
            '00' => 'Payload Format Indicator',
            '01' => 'Point of Initiation Method',
            '52' => 'Merchant Category Code',
            '53' => 'Transaction Currency',
            '58' => 'Country Code',
            '59' => 'Merchant Name',
            '60' => 'Merchant City',
            '63' => 'CRC',
        ];

        foreach ($requiredTags as $reqTag => $reqName) {
            if (! isset($tags[$reqTag])) {
                $errors[] = "Tag wajib {$reqTag} ({$reqName}) tidak ditemukan.";
            }
        }

        if (isset($tags['01']) && ! in_array($tags['01']->value, ['11', '12'], true)) {
            $errors[] = 'Point of Initiation Method (Tag 01) harus bernilai "11" atau "12".';
        }

        $hasMerchant = false;
        foreach ($elements as $el) {
            if (ctype_digit($el->tag) && (int) $el->tag >= 26 && (int) $el->tag <= 51) {
                $hasMerchant = true;
                break;
            }
        }

        if (! $hasMerchant) {
            $errors[] = 'Merchant Account Information (Tag 26–51) tidak ditemukan.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }

    public static function tagName(string $tag): string
    {
        if (isset(self::TAG_NAMES[$tag])) {
            return self::TAG_NAMES[$tag];
        }

        if (ctype_digit($tag) && (int) $tag >= 26 && (int) $tag <= 51) {
            return 'Merchant Account Information';
        }

        return "Unknown ({$tag})";
    }

    public static function isNestedTag(string $tag): bool
    {
        if ($tag === '62') {
            return true;
        }

        return ctype_digit($tag) && (int) $tag >= 26 && (int) $tag <= 51;
    }
}
