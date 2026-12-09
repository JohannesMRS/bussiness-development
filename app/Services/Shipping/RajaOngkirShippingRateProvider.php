<?php

namespace App\Services\Shipping;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * RajaOngkir by Komerce (https://rajaongkir.com/docs). The destination search response is documented; the cost
 * response field names are not, so rates are parsed defensively and malformed rows are skipped.
 */
class RajaOngkirShippingRateProvider implements ShippingRateProvider
{
    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private string $couriers,
    ) {}

    public function searchDestinations(string $query): array
    {
        $response = $this->send(fn (PendingRequest $http) => $http->get('destination/domestic-destination', [
            'search' => $query,
            'limit' => 10,
            'offset' => 0,
        ]), allowNotFound: true);

        return collect($response?->json('data') ?? [])
            ->filter(fn (mixed $row): bool => is_array($row) && isset($row['id'], $row['label']))
            ->map(fn (array $row): ShippingDestination => new ShippingDestination(
                (int) $row['id'],
                (string) $row['label'],
                isset($row['zip_code']) ? (string) $row['zip_code'] : null,
            ))
            ->values()
            ->all();
    }

    public function rates(int $originId, int $destinationId, int $weightGrams): array
    {
        $cacheKey = sprintf('rajaongkir:rates:%d:%d:%d:%s', $originId, $destinationId, $weightGrams, $this->couriers);

        $rows = Cache::remember($cacheKey, now()->addHours(6), function () use ($originId, $destinationId, $weightGrams): array {
            $response = $this->send(fn (PendingRequest $http) => $http->asForm()->post('calculate/domestic-cost', [
                'origin' => $originId,
                'destination' => $destinationId,
                'weight' => $weightGrams,
                'courier' => $this->couriers,
                'price' => 'lowest',
            ]));

            return $response->json('data') ?? [];
        });

        return collect(is_array($rows) ? $rows : [])
            ->filter(fn (mixed $row): bool => is_array($row)
                && isset($row['code'], $row['service'], $row['cost'])
                && is_numeric($row['cost']))
            ->map(fn (array $row): ShippingRate => new ShippingRate(
                courierCode: strtolower((string) $row['code']),
                courierName: (string) ($row['name'] ?? strtoupper((string) $row['code'])),
                service: (string) $row['service'],
                description: is_numeric($row['description'] ?? null) ? '' : (string) ($row['description'] ?? ''),
                cost: (int) $row['cost'],
                etd: isset($row['etd']) && $row['etd'] !== '' ? (string) $row['etd'] : null,
            ))
            ->values()
            ->all();
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     */
    private function send(callable $request, bool $allowNotFound = false): ?Response
    {
        try {
            $response = $request(Http::baseUrl($this->baseUrl)->withHeaders(['key' => $this->apiKey])->acceptJson()->timeout(10));
        } catch (ConnectionException $exception) {
            throw new ShippingUnavailableException('Layanan ongkir tidak dapat dihubungi.', previous: $exception);
        }

        if ($allowNotFound && $response->notFound()) {
            return null;
        }

        if ($response->failed()) {
            throw new ShippingUnavailableException('Layanan ongkir menolak permintaan (HTTP '.$response->status().').');
        }

        return $response;
    }
}
