<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (!Schema::hasTable('app_settings')) {
            return $default;
        }

        $setting = static::where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function getAll(): array
    {
        $defaults = [
            'app_name' => 'RPA Nusantara',
            'app_tagline' => 'Rumah Potong Ayam',
            'app_logo' => null,
            'company_phone' => '021-8890-1234',
            'company_address' => 'Jl. Raya Industri Unggas No. 10, Bekasi',
            'company_bank_name' => '',
            'company_bank_account' => '',
            'company_bank_holder' => '',
            'tax_mode' => 'omzet',
            'tax_rate' => '0.5',
        ];

        if (!Schema::hasTable('app_settings')) {
            return $defaults;
        }

        $stored = static::pluck('value', 'key')->toArray();

        return array_merge($defaults, $stored);
    }
}
