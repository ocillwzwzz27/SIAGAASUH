<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $all = Cache::remember('siagaasuh_settings_all', 300, function () {
                if (!Schema::hasTable('settings')) {
                    return [];
                }
                return static::pluck('value', 'key')->toArray();
            });

            return $all[$key] ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('siagaasuh_settings_all');
    }

    public static function logoUrl(string $key, string $fallbackAsset): string
    {
        $val = static::getValue($key);
        if ($val) {
            return asset('storage/' . $val);
        }
        return asset($fallbackAsset);
    }
}
