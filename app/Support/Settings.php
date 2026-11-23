<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Small key/value store for system-wide options edited on the Settings page.
 *
 * The values are read once per request (and cached in the container): the
 * record names and the brand are looked up by navigation, widgets and forms
 * several times per page, and each lookup must not cost a query.
 */
final class Settings
{
    private const CACHE_KEY = 'crm.settings.values';

    /**
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        if (app()->bound(self::CACHE_KEY)) {
            /** @var array<string, string|null> */
            return app()->make(self::CACHE_KEY);
        }

        if (! Schema::hasTable('settings')) {
            return [];
        }

        /** @var array<string, string|null> */
        $values = Setting::query()->pluck('value', 'key')->all();

        app()->instance(self::CACHE_KEY, $values);

        return $values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::all()[$key] ?? null;

        return filled($value) ? $value : $default;
    }

    public static function set(string $key, ?string $value): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        self::forget();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::set($key, is_string($value) || $value === null ? $value : (string) $value);
        }
    }

    /**
     * Drop the per-request cache after a write.
     */
    public static function forget(): void
    {
        if (app()->bound(self::CACHE_KEY)) {
            app()->forgetInstance(self::CACHE_KEY);
        }
    }
}
