<?php

namespace App\Services\Shipping;

/**
 * Offline provider used when no RajaOngkir key is configured (local development and tests).
 * Destinations are a small fixed list; prices depend only on weight and whether origin and destination match.
 */
class FlatShippingRateProvider implements ShippingRateProvider
{
    /** @var array<int, string> */
    public const DESTINATIONS = [
        1 => 'Medan Baru, Medan, Sumatera Utara',
        2 => 'Medan Kota, Medan, Sumatera Utara',
        3 => 'Gambir, Jakarta Pusat, DKI Jakarta',
        4 => 'Kebayoran Baru, Jakarta Selatan, DKI Jakarta',
        5 => 'Coblong, Bandung, Jawa Barat',
        6 => 'Gubeng, Surabaya, Jawa Timur',
        7 => 'Gondokusuman, Yogyakarta, DI Yogyakarta',
        8 => 'Denpasar Barat, Denpasar, Bali',
    ];

    public function searchDestinations(string $query): array
    {
        $needle = mb_strtolower(trim($query));

        return collect(self::DESTINATIONS)
            ->filter(fn (string $label): bool => $needle === '' || str_contains(mb_strtolower($label), $needle))
            ->map(fn (string $label, int $id): ShippingDestination => new ShippingDestination($id, $label))
            ->values()
            ->all();
    }

    public function rates(int $originId, int $destinationId, int $weightGrams): array
    {
        $kilograms = max(1, (int) ceil($weightGrams / 1000));
        $base = $originId === $destinationId ? 8000 : 15000;

        return [
            new ShippingRate('flat', 'Kurir Flat', 'REG', 'Reguler', $base * $kilograms, '2-4'),
            new ShippingRate('flat', 'Kurir Flat', 'EXP', 'Ekspres', ($base + 10000) * $kilograms, '1-2'),
        ];
    }
}
