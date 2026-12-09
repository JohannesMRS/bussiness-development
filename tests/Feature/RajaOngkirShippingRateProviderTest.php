<?php

namespace Tests\Feature;

use App\Services\Shipping\RajaOngkirShippingRateProvider;
use App\Services\Shipping\ShippingUnavailableException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RajaOngkirShippingRateProviderTest extends TestCase
{
    private RajaOngkirShippingRateProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = new RajaOngkirShippingRateProvider('test-key', 'https://rajaongkir.test/api/v1', 'jne:sicepat');
    }

    public function test_destination_search_is_parsed_and_sends_the_api_key(): void
    {
        Http::fake(['rajaongkir.test/api/v1/destination/domestic-destination*' => Http::response([
            'meta' => ['message' => 'Success', 'code' => 200, 'status' => 'success'],
            'data' => [
                ['id' => 17473, 'label' => 'MEDAN BARU, MEDAN, SUMATERA UTARA, 20153', 'zip_code' => '20153'],
                ['label' => 'tanpa id'],
            ],
        ])]);

        $destinations = $this->provider->searchDestinations('medan baru');

        $this->assertCount(1, $destinations);
        $this->assertSame(17473, $destinations[0]->id);
        $this->assertSame('20153', $destinations[0]->postalCode);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('key', 'test-key') && $request['search'] === 'medan baru');
    }

    public function test_destination_search_not_found_returns_no_results(): void
    {
        Http::fake(['*' => Http::response(['meta' => ['code' => 404], 'data' => null], 404)]);

        $this->assertSame([], $this->provider->searchDestinations('xyz'));
    }

    public function test_rates_skip_malformed_rows_and_are_cached(): void
    {
        Http::fake(['rajaongkir.test/api/v1/calculate/domestic-cost' => Http::response([
            'meta' => ['code' => 200],
            'data' => [
                ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 18000, 'etd' => '2 day'],
                ['name' => 'SiCepat', 'code' => 'sicepat', 'service' => 'BEST', 'cost' => 'gratis'],
                ['code' => 'jne', 'service' => 'YES', 'cost' => 32000, 'etd' => ''],
            ],
        ])]);

        $rates = $this->provider->rates(17473, 31555, 1500);
        $this->provider->rates(17473, 31555, 1500);

        $this->assertCount(2, $rates);
        $this->assertSame(['jne:REG', 18000, '2 day'], [$rates[0]->key(), $rates[0]->cost, $rates[0]->etd]);
        $this->assertSame(['JNE', null], [$rates[1]->courierName, $rates[1]->etd]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request['weight'] === 1500 && $request['courier'] === 'jne:sicepat');
    }

    public function test_numeric_descriptions_and_empty_etd_from_the_live_api_are_cleaned(): void
    {
        // Seen with the real API (I-16): POS returns "240" as description, J&T returns an empty etd.
        Http::fake(['rajaongkir.test/api/v1/calculate/domestic-cost' => Http::response([
            'meta' => ['code' => 200],
            'data' => [
                ['code' => 'pos', 'name' => 'POS', 'service' => 'Pos Reguler', 'description' => '240', 'cost' => 7000, 'etd' => '2 day'],
                ['code' => 'jnt', 'name' => 'J&T', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 6000, 'etd' => ''],
            ],
        ])]);

        $rates = $this->provider->rates(1, 2, 7001);

        $this->assertSame('', $rates[0]->description);
        $this->assertSame('Reguler', $rates[1]->description);
        $this->assertNull($rates[1]->etd);
    }

    public function test_server_errors_become_shipping_unavailable(): void
    {
        Http::fake(['*' => Http::response(['meta' => ['code' => 500]], 500)]);

        $this->expectException(ShippingUnavailableException::class);

        $this->provider->rates(1, 2, 1000);
    }
}
