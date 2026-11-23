<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Plugins\PluginManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Persist new plugin rows and run first-time activation before a request
 * renders. The plugin manager is also booted earlier; this covers requests
 * made in the same process that ran the migrations.
 */
final class SynchronizePlugins
{
    public function __construct(private readonly PluginManager $plugins) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->plugins->synchronize();

        return $next($request);
    }
}
