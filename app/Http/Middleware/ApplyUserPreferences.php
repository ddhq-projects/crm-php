<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Apply the user's language preference, falling back to the system default
 * from the Settings page and then to the application locale.
 */
final class ApplyUserPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Filament::auth()->user()?->locale
            ?: Settings::get('default_locale', config('app.locale'));

        if (is_string($locale) && in_array($locale, ['en', 'ru'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
