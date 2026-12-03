<?php

namespace App\Services\Shipping;

/**
 * One courier service quote, e.g. JNE REG for Rp 18.000.
 */
final readonly class ShippingRate
{
    public function __construct(
        public string $courierCode,
        public string $courierName,
        public string $service,
        public string $description,
        public int $cost,
        public ?string $etd,
    ) {}

    /**
     * Stable identifier the checkout form submits; the server looks the rate up again instead of trusting a posted price.
     */
    public function key(): string
    {
        return $this->courierCode.':'.$this->service;
    }
}
