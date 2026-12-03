<?php

namespace App\Http\Controllers;

use App\Services\Shipping\ShippingDestination;
use App\Services\Shipping\ShippingRateProvider;
use App\Services\Shipping\ShippingUnavailableException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Area lookup used by the address and shipping-origin forms.
 */
class DestinationSearchController extends Controller
{
    public function __invoke(Request $request, ShippingRateProvider $shipping): JsonResponse
    {
        $query = $request->query('q');

        if (! is_string($query) || mb_strlen(trim($query)) < 3 || mb_strlen($query) > 100) {
            return response()->json(['data' => []]);
        }

        try {
            $destinations = $shipping->searchDestinations(trim($query));
        } catch (ShippingUnavailableException) {
            return response()->json(['data' => [], 'message' => 'Pencarian wilayah sedang tidak tersedia.'], 503);
        }

        return response()->json([
            'data' => array_map(fn (ShippingDestination $destination): array => [
                'id' => $destination->id,
                'label' => $destination->label,
                'postal_code' => $destination->postalCode,
            ], $destinations),
        ]);
    }
}
