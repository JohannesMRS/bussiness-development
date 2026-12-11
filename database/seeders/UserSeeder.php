<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Shipping\FlatShippingRateProvider;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seller shipping origins and the demo address are written as FlatShippingRateProvider ids (1-8). When a
     * RajaOngkir key is configured those ids mean other places, so they are swapped for the real district ids
     * below (looked up on 2026-12-10). Running the seeder again repairs accounts that still hold the flat ids.
     */
    private const SELLER_ORIGINS = [1, 3, 5, 6, 7, 8];

    /** Flat id => [RajaOngkir district id, label as returned by the API]. */
    private const REAL_DISTRICTS = [
        1 => [41055, 'BABURA, MEDAN BARU, MEDAN, SUMATERA UTARA, 20154'],
        2 => [41085, 'KOTA MATSUM III, MEDAN KOTA, MEDAN, SUMATERA UTARA, 20215'],
        3 => [17601, 'GAMBIR, GAMBIR, JAKARTA PUSAT, DKI JAKARTA, 10110'],
        5 => [4916, 'CIPAGANTI, COBLONG, BANDUNG, JAWA BARAT, 40131'],
        6 => [69243, 'GUBENG, GUBENG, SURABAYA, JAWA TIMUR, 60281'],
        7 => [31409, 'BACIRO, GONDOKUSUMAN, YOGYAKARTA, DI YOGYAKARTA, 55225'],
        8 => [26027, 'DAUH PURI, DENPASAR BARAT, DENPASAR, BALI, 80113'],
    ];

    /** @return array{0: int, 1: string} destination id and label for a flat id, real when a RajaOngkir key is set. */
    private function destination(int $flatId): array
    {
        if (config('services.rajaongkir.key') && isset(self::REAL_DISTRICTS[$flatId])) {
            return self::REAL_DISTRICTS[$flatId];
        }

        return [$flatId, FlatShippingRateProvider::DESTINATIONS[$flatId]];
    }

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
                $this->repairDestinations($user, $origin);
                $this->approveDemoSeller($user);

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

            if ($role === User::ROLE_SELLER) {
                // Demo stores are approved from the start; without this their products stay hidden on a fresh database.
                $user->seller_status = User::SELLER_APPROVED;
                $user->seller_reviewed_at = now();
            }

            if ($origin !== null) {
                [$user->origin_destination_id, $user->origin_label] = $this->destination($origin);
            }

            $user->save();

            if ($role === User::ROLE_CUSTOMER) {
                $address = $user->addresses()->make([
                    'label' => 'Rumah',
                    'recipient_name' => $name,
                    'phone' => '6281234567999',
                    'destination_id' => $this->destination(2)[0],
                    'destination_label' => $this->destination(2)[1],
                    'street' => 'Jl. Contoh No. 1',
                    'postal_code' => '20212',
                ]);
                $address->is_default = true;
                $address->save();
            }
        }
    }

    /** A demo store seeded before seller approval existed has no status: approve it so its products are public. */
    private function approveDemoSeller(User $user): void
    {
        if ($user->role === User::ROLE_SELLER && $user->seller_status === null) {
            $user->forceFill(['seller_status' => User::SELLER_APPROVED, 'seller_reviewed_at' => now()])->save();
        }
    }

    /** Replace flat ids that an earlier run left on a demo account (only when RajaOngkir is configured). */
    private function repairDestinations(User $user, ?int $origin): void
    {
        if (! config('services.rajaongkir.key')) {
            return;
        }

        if ($origin !== null && (int) $user->origin_destination_id === $origin) {
            [$user->origin_destination_id, $user->origin_label] = $this->destination($origin);
            $user->save();
        }

        $user->addresses()->where('destination_id', 2)->where('destination_label', FlatShippingRateProvider::DESTINATIONS[2])
            ->update(['destination_id' => $this->destination(2)[0], 'destination_label' => $this->destination(2)[1]]);
    }
}
