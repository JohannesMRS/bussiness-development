<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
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
            [User::ROLE_ADMIN, 'Admin Marketplace', 'admin@bizdev.test', null, null, null],
            [User::ROLE_CUSTOMER, 'Customer Demo', 'customer@bizdev.test', null, null, null],
        ];

        foreach ($sellers as [$name, $email, $wa, $business, $description]) {
            $accounts[] = [User::ROLE_SELLER, $name, $email, $wa, $business, $description];
        }

        foreach ($accounts as [$role, $name, $email, $whatsappNumber, $businessName, $businessDescription]) {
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
            $user->save();
        }
    }
}
