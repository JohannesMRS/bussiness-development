<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value settings the admin can change at runtime. Values are cached; put() refreshes the cache.
 */
class Setting extends Model
{
    public const COMMISSION_BP = 'commission_bp';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = Cache::rememberForever(self::cacheKey($key), fn (): string => (string) static::where('key', $key)->value('value'));

        return $value === '' ? $default : $value;
    }

    public static function put(string $key, string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::cacheKey($key));
    }

    /** Current commission in basis points (500 = 5%); new orders snapshot it. */
    public static function commissionBp(): int
    {
        return (int) static::get(self::COMMISSION_BP, (string) config('marketplace.commission_bp'));
    }

    private static function cacheKey(string $key): string
    {
        return 'setting:'.$key;
    }
}
