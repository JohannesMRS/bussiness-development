<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_SELLER = 'seller';

    public const ROLE_CUSTOMER = 'customer';

    public const SELLER_PENDING = 'pending';

    public const SELLER_APPROVED = 'approved';

    public const SELLER_REJECTED = 'rejected';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'whatsapp_number',
        'bussiness_name',
        'bussiness_description',
        'avatar_url',
        'origin_destination_id',
        'origin_label',
        'payout_bank_name',
        'payout_account_name',
        'payout_account_number',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'seller_reviewed_at' => 'datetime',
        ];
    }

    public static function normalizeWhatsappNumber(?string $number): ?string
    {
        if ($number === null) {
            return null;
        }

        if (! preg_match('/^\+?(?:62|0)[0-9\s().-]*$/', trim($number))) {
            return $number;
        }

        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Name of the route a user lands on after login, registration or email verification.
     */
    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'filament.admin.pages.dashboard',
            self::ROLE_SELLER => $this->seller_status === self::SELLER_APPROVED ? 'filament.seller.pages.dashboard' : 'seller.pending',
            default => 'home',
        };
    }

    /**
     * Name of the route behind the "My account" link in the public navigation.
     */
    public function accountRoute(): string
    {
        return $this->role === self::ROLE_CUSTOMER ? 'account.orders.index' : $this->homeRoute();
    }

    /** Store owners: seller accounts, plus customers who applied to open a store (they keep shopping with the same account). */
    public function scopeSellers(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('role', self::ROLE_SELLER)
            ->orWhere(fn (Builder $q) => $q->where('role', self::ROLE_CUSTOMER)->whereNotNull('seller_status')));
    }

    /** Approved store owners only (whatever their account role). */
    public function scopeApprovedSellers(Builder $query): Builder
    {
        return $query->sellers()->where('seller_status', self::SELLER_APPROVED);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->orderBy('id');
    }

    public function checkouts(): HasMany
    {
        return $this->hasMany(Checkout::class);
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    /** @var list<int>|null */
    private ?array $wishlistIdCache = null;

    /**
     * IDs of the saved products, loaded once per request so every product card can show its heart state.
     *
     * @return list<int>
     */
    public function wishlistIds(): array
    {
        return $this->wishlistIdCache ??= $this->wishlist()->pluck('products.id')->map(fn ($id): int => (int) $id)->all();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SellerLedgerEntry::class, 'seller_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class, 'seller_id');
    }

    public function hasShippingOrigin(): bool
    {
        return $this->origin_destination_id !== null;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        $number = self::normalizeWhatsappNumber($this->whatsapp_number);

        if ($number === null || $number === '') {
            return null;
        }

        $message = sprintf('Halo, saya ingin mengetahui informasi tentang %s.', $this->bussiness_name ?? $this->name);

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    /** Whether the seller has a default payout account (all three parts are always saved together). */
    public function hasPayoutAccount(): bool
    {
        return $this->payout_bank_name !== null && $this->payout_account_name !== null && $this->payout_account_number !== null;
    }

    /** A seller whose application an admin has approved (only these may use the seller dashboard). */
    /** A seller account, or a customer who has applied to open a store. */
    public function hasStoreApplication(): bool
    {
        return $this->role === self::ROLE_SELLER || ($this->role === self::ROLE_CUSTOMER && $this->seller_status !== null);
    }

    /** A customer may apply once, and again after a rejection. */
    public function canApplyForStore(): bool
    {
        return $this->role === self::ROLE_CUSTOMER && in_array($this->seller_status, [null, self::SELLER_REJECTED], true);
    }

    public function isApprovedSeller(): bool
    {
        return $this->hasStoreApplication() && $this->seller_status === self::SELLER_APPROVED;
    }

    /** Admins open the admin panel; only verified, approved and active sellers open the seller panel. */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->role === self::ROLE_ADMIN && $this->is_active,
            'seller' => $this->isApprovedSeller() && $this->is_active && $this->hasVerifiedEmail(),
            default => false,
        };
    }
}
