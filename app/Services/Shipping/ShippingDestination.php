<?php

namespace App\Services\Shipping;

final readonly class ShippingDestination
{
    public function __construct(
        public int $id,
        public string $label,
        public ?string $postalCode = null,
    ) {}
}
