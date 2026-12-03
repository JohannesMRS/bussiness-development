<?php

namespace App\Services\Shipping;

interface ShippingRateProvider
{
    /**
     * @return list<ShippingDestination>
     *
     * @throws ShippingUnavailableException
     */
    public function searchDestinations(string $query): array;

    /**
     * @return list<ShippingRate>
     *
     * @throws ShippingUnavailableException
     */
    public function rates(int $originId, int $destinationId, int $weightGrams): array;
}
