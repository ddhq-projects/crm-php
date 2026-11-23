<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticate the dedicated settings panel against the main panel's login
 * page, so it does not expose a second login form.
 */
final class AuthenticateSettingsPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Filament::auth();

        if (! $guard->check()) {
            return redirect()->route('filament.admin.auth.login');
        }

        abort_unless($guard->user()?->canAccessPanel(Filament::getCurrentOrDefaultPanel()), 403);

        return $next($request);
    }
}
