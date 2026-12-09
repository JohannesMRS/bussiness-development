<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSeederShippingIdsTest extends TestCase
{
    use RefreshDatabase;

    public function test_with_a_rajaongkir_key_demo_origins_and_address_use_real_district_ids(): void
    {
        config(['services.rajaongkir.key' => 'test-key']);

        $this->seed(UserSeeder::class);

        $this->assertSame(17601, User::where('email', 'kaliber@seller.test')->value('origin_destination_id'));
        $this->assertStringContainsString('GAMBIR', User::where('email', 'kaliber@seller.test')->value('origin_label'));
        $this->assertSame(41085, User::where('email', 'customer@bizdev.test')->first()->addresses()->value('destination_id'));
    }

    public function test_seeding_again_repairs_origins_left_over_from_the_flat_provider(): void
    {
        $this->seed(UserSeeder::class); // no key: flat ids (1, 3, 5, ...)
        $this->assertSame(3, User::where('email', 'kaliber@seller.test')->value('origin_destination_id'));

        config(['services.rajaongkir.key' => 'test-key']);
        $this->seed(UserSeeder::class);

        $this->assertSame(17601, User::where('email', 'kaliber@seller.test')->value('origin_destination_id'));
    }

    public function test_without_a_key_the_flat_provider_ids_stay(): void
    {
        config(['services.rajaongkir.key' => null]);

        $this->seed(UserSeeder::class);

        $this->assertSame(3, User::where('email', 'kaliber@seller.test')->value('origin_destination_id'));
        $this->assertSame(2, User::where('email', 'customer@bizdev.test')->first()->addresses()->value('destination_id'));
    }
}
