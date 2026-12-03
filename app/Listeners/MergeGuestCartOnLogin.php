<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;

/**
 * A guest who logs in (or registers) keeps what they put in the cart before signing in.
 */
class MergeGuestCartOnLogin
{
    public function __construct(private CartService $carts) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->carts->mergeGuestCartInto($event->user);
        }
    }
}
