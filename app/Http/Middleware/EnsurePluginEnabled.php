<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Plugins\PluginManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keep a disabled plugin's own routes unavailable, even if the route was
 * registered earlier in the same process.
 */
final class EnsurePluginEnabled
{
    public function __construct(private readonly PluginManager $plugins) {}

    public function handle(Request $request, Closure $next, string $slug): Response
    {
        abort_unless($this->plugins->enabled($slug), 404);

        return $next($request);
    }
}
