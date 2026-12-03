<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Shipping\FlatShippingRateProvider;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seller shipping origins and the demo address use FlatShippingRateProvider ids. With a real RajaOngkir key
     * these ids mean other places, so sellers must pick their origin again from the profile page.
     */
    private const SELLER_ORIGINS = [1, 3, 5, 6, 7, 8];

    /** Password default semua akun dummy: "password" (ganti sebelum production). */
    public function run(): void
    {
        $sellers = [
            ['Raka Pratama', 'northlane@seller.test', '6281234567001', 'Northlane Store', 'Sneakers harian dan casual shoes dengan desain minimalis.'],
            ['Nadia Putri', 'kaliber@seller.test', '6281234567002', 'Kaliber Supply', 'Hoodie heavyweight dan crewneck cotton fleece produksi lokal.'],
            ['Bima Saputra', 'senja@seller.test', '6281234567003', 'Senja Footwear', 'Sepatu kanvas dan suede untuk gaya santai sehari-hari.'],
            ['Laras Wening', 'rupa@seller.test', '6281234567004', 'Rupa Studio', 'Zip hoodie dan crewneck dengan potongan boxy dan warna earthy.'],
            ['Dimas Hartono', 'monokrom@seller.test', '6281234567005', 'Monokrom Co.', 'Koleksi monokrom: hitam, putih, dan abu untuk semua musim.'],
            ['Sari Lubis', 'arah@seller.test', '6281234567006', 'Arah Goods', 'Sneakers retro dan hoodie oversized dengan bahan premium.'],
        ];

        $accounts = [
            [User::ROLE_ADMIN, 'Admin Marketplace', 'admin@bizdev.test', null, null, null, null],
            [User::ROLE_CUSTOMER, 'Customer Demo', 'customer@bizdev.test', null, null, null, null],
        ];

        foreach ($sellers as $index => [$name, $email, $wa, $business, $description]) {
            $accounts[] = [User::ROLE_SELLER, $name, $email, $wa, $business, $description, self::SELLER_ORIGINS[$index]];
        }

        foreach ($accounts as [$role, $name, $email, $whatsappNumber, $businessName, $businessDescription, $origin]) {
            $user = User::firstOrNew(['email' => $email]);

            if ($user->exists) {
                continue;
            }

            $user->fill([
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'whatsapp_number' => $whatsappNumber,
                'bussiness_name' => $businessName,
                'bussiness_description' => $businessDescription,
            ]);
            $user->role = $role;
            $user->is_active = true;
            $user->email_verified_at = now();

            if ($origin !== null) {
                $user->origin_destination_id = $origin;
                $user->origin_label = FlatShippingRateProvider::DESTINATIONS[$origin];
            }

            $user->save();

            if ($role === User::ROLE_CUSTOMER) {
                $address = $user->addresses()->make([
                    'label' => 'Rumah',
                    'recipient_name' => $name,
                    'phone' => '6281234567999',
                    'destination_id' => 2,
                    'destination_label' => FlatShippingRateProvider::DESTINATIONS[2],
                    'street' => 'Jl. Contoh No. 1',
                    'postal_code' => '20212',
                ]);
                $address->is_default = true;
                $address->save();
            }
        }
    }
}
