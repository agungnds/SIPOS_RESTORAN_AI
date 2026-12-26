<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'restaurant_name',
    'auto_print',
    'receipt_header',
    'receipt_footer',
])]
class Setting extends Model
{
    public const CACHE_KEY = 'app_settings';

    protected function casts(): array
    {
        return [
            'auto_print' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function defaults(): array
    {
        return [
            'restaurant_name' => 'Nusantara Resto',
            'auto_print' => false,
            'receipt_header' => "Jl. Merdeka Raya No. 88, Indonesia\nTelp: (021) 555-0199",
            'receipt_footer' => "Terima kasih atas kunjungan Anda!\nSelamat menikmati hidangan kami.",
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('settings')) {
            return new self(self::defaults());
        }

        return self::query()->first() ?? self::create(self::defaults());
    }
}
