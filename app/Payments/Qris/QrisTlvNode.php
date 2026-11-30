<?php

namespace App\Payments\Qris;

// Representasi satu elemen TLV (Tag-Length-Value) pada payload EMVCo QRIS.
final class QrisTlvNode
{
    /**
     * @param  list<QrisTlvNode>|null  $children
     */
    public function __construct(
        public readonly string $tag,
        public readonly string $name,
        public readonly int $length,
        public readonly string $value,
        public readonly ?array $children = null,
    ) {}

    public function toArray(): array
    {
        return [
            'tag' => $this->tag,
            'name' => $this->name,
            'length' => $this->length,
            'value' => $this->value,
            'children' => $this->children !== null
                ? array_map(fn (self $child) => $child->toArray(), $this->children)
                : null,
        ];
    }
}
