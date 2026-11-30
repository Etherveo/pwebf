<?php

namespace App\Payments\Qris;

// Struktur hasil urai payload QRIS yang ramah dibaca manusia & komponen UI.
final class QrisParsedData
{
    /**
     * @param  list<array{tag: string, globally_unique_id: string, merchant_id: ?string, merchant_criteria: ?string}>  $merchantAccounts
     * @param  list<QrisTlvNode>  $raw
     */
    public function __construct(
        public readonly string $version,
        public readonly string $method,
        public readonly array $merchantAccounts,
        public readonly ?string $nmid,
        public readonly ?string $acquirerDomain,
        public readonly string $merchantCategoryCode,
        public readonly string $currency,
        public readonly ?int $amountIdr,
        public readonly ?string $tipIndicator,
        public readonly ?string $tipFixed,
        public readonly ?string $tipPercentage,
        public readonly string $countryCode,
        public readonly string $merchantName,
        public readonly string $merchantCity,
        public readonly string $postalCode,
        public readonly string $crc,
        public readonly array $raw,
    ) {}

    public function isDynamic(): bool
    {
        return $this->method === 'dynamic';
    }

    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'method' => $this->method,
            'is_dynamic' => $this->isDynamic(),
            'nmid' => $this->nmid,
            'acquirer_domain' => $this->acquirerDomain,
            'merchant_category_code' => $this->merchantCategoryCode,
            'currency' => $this->currency,
            'amount_idr' => $this->amountIdr,
            'tip_indicator' => $this->tipIndicator,
            'tip_fixed' => $this->tipFixed,
            'tip_percentage' => $this->tipPercentage,
            'country_code' => $this->countryCode,
            'merchant_name' => $this->merchantName,
            'merchant_city' => $this->merchantCity,
            'postal_code' => $this->postalCode,
            'crc' => $this->crc,
        ];
    }
}
