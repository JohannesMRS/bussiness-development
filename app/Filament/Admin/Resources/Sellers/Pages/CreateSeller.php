<?php

namespace App\Filament\Admin\Resources\Sellers\Pages;

use App\Filament\Admin\Resources\Sellers\SellerResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Seller accounts made by an admin skip the application: approved, active and email-verified from the start. */
class CreateSeller extends CreateRecord
{
    protected static string $resource = SellerResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        $seller = new User(collect($data)->except('password')->all());
        $seller->password = $data['password'];
        $seller->role = User::ROLE_SELLER;
        $seller->seller_status = User::SELLER_APPROVED;
        $seller->seller_reviewed_at = now();
        $seller->is_active = true;
        $seller->email_verified_at = now();
        $seller->save();

        return $seller;
    }
}
