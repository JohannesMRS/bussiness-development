<?php

namespace App\Services\Seller;

use App\Models\User;
use App\Notifications\SellerApplicationDecided;

/** An admin's decision on a seller application: status change plus the email telling the seller. */
class SellerApplicationService
{
    public function approve(User $seller): void
    {
        $seller->forceFill([
            'seller_status' => User::SELLER_APPROVED,
            'seller_reviewed_at' => now(),
            'seller_rejection_reason' => null,
        ])->save();

        $seller->notify(new SellerApplicationDecided(approved: true));
    }

    public function reject(User $seller, string $reason): void
    {
        $seller->forceFill([
            'seller_status' => User::SELLER_REJECTED,
            'seller_reviewed_at' => now(),
            'seller_rejection_reason' => $reason,
        ])->save();

        $seller->notify(new SellerApplicationDecided(approved: false, reason: $reason));
    }
}
